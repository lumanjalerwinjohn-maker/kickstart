<?php
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && in_array($_GET['action'] ?? '', ['call_poll', 'unread_count', 'fetch', 'group_fetch', 'contacts'], true) && !defined('KICKSTART_PASSIVE_POLL')) {
    define('KICKSTART_PASSIVE_POLL', true);
}
require_once __DIR__ . '/auth.php';

// Authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

$user = getCurrentUser($conn);
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Session expired']);
    exit();
}

$userId = (int)$user['id'];
$userRole = $user['role'] ?? 'player';

if (!$conn) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => kickstartDatabaseUnavailableMessage($isRailwayRuntime)]);
    exit();
}

// Helper for photo URL
function resolvePicUrl($pic) {
    if (!empty($pic)) {
        if (kickstartHasUpload($pic) || file_exists(__DIR__ . '/../uploads/' . $pic)) {
            $fullPath = defined('KICKSTART_UPLOADS_DIR') ? (KICKSTART_UPLOADS_DIR . '/' . $pic) : (__DIR__ . '/../uploads/' . $pic);
            $v = file_exists($fullPath) ? filemtime($fullPath) : time();
            return 'uploads/' . htmlspecialchars($pic) . '?v=' . $v;
        }
    }
    return null;
}

// Get action
$action = $_GET['action'] ?? ($_POST['action'] ?? '');
if (!$action && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $jsonData = json_decode($rawInput, true);
    if (is_array($jsonData) && isset($jsonData['action'])) {
        $action = $jsonData['action'];
        $_POST = array_merge($_POST, $jsonData);
    }
}

function ensureChatEnhancements($conn) {
    if (!empty($_SESSION['chat_schema_v3'])) return;
    if ($conn instanceof PgMysqliCompat) {
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS media_url VARCHAR(500) DEFAULT NULL");
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS media_type VARCHAR(20) DEFAULT NULL");
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS reply_to_id INTEGER DEFAULT NULL");
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS reply_preview VARCHAR(180) DEFAULT NULL");
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS reply_sender VARCHAR(100) DEFAULT NULL");
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS reactions TEXT DEFAULT NULL");
        @$conn->query("ALTER TABLE messages ADD COLUMN IF NOT EXISTS is_unsent SMALLINT NOT NULL DEFAULT 0");

        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS media_url VARCHAR(500) DEFAULT NULL");
        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS media_type VARCHAR(20) DEFAULT NULL");
        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS reply_to_id INTEGER DEFAULT NULL");
        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS reply_preview VARCHAR(180) DEFAULT NULL");
        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS reply_sender VARCHAR(100) DEFAULT NULL");
        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS reactions TEXT DEFAULT NULL");
        @$conn->query("ALTER TABLE chat_group_messages ADD COLUMN IF NOT EXISTS is_unsent SMALLINT NOT NULL DEFAULT 0");

        @$conn->query("CREATE TABLE IF NOT EXISTS chat_call_signals (
            id SERIAL PRIMARY KEY,
            caller_id INTEGER NOT NULL,
            callee_id INTEGER NOT NULL,
            call_type VARCHAR(20) NOT NULL DEFAULT 'video',
            signal_type VARCHAR(30) NOT NULL,
            payload TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        @$conn->query("CREATE TABLE IF NOT EXISTS chat_typing (
            user_id INTEGER NOT NULL,
            target_type VARCHAR(10) NOT NULL,
            target_id INTEGER NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, target_type, target_id)
        )");
    } else {
        foreach (['messages', 'chat_group_messages'] as $tbl) {
            foreach ([
                "media_url VARCHAR(500) DEFAULT NULL",
                "media_type VARCHAR(20) DEFAULT NULL",
                "reply_to_id INT DEFAULT NULL",
                "reply_preview VARCHAR(180) DEFAULT NULL",
                "reply_sender VARCHAR(100) DEFAULT NULL",
                "reactions TEXT DEFAULT NULL",
                "is_unsent TINYINT(1) NOT NULL DEFAULT 0"
            ] as $colDef) {
                $colName = explode(' ', $colDef)[0];
                $chk = @$conn->query("SHOW COLUMNS FROM $tbl LIKE '$colName'");
                if ($chk && $chk->num_rows == 0) {
                    @$conn->query("ALTER TABLE $tbl ADD COLUMN $colDef");
                }
            }
        }
        @$conn->query("CREATE TABLE IF NOT EXISTS chat_call_signals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            caller_id INT NOT NULL,
            callee_id INT NOT NULL,
            call_type VARCHAR(20) NOT NULL DEFAULT 'video',
            signal_type VARCHAR(30) NOT NULL,
            payload MEDIUMTEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        @$conn->query("CREATE TABLE IF NOT EXISTS chat_typing (
            user_id INT NOT NULL,
            target_type VARCHAR(10) NOT NULL,
            target_id INT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, target_type, target_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    $_SESSION['chat_schema_v3'] = true;
}
ensureChatEnhancements($conn);

function decodeReactions($raw) {
    if (empty($raw)) return new stdClass();
    $dec = json_decode($raw, true);
    if (!is_array($dec) || empty($dec)) return new stdClass();
    return $dec;
}

function touchUserSeen($conn, $uid) {
    $s = @$conn->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
    if ($s) {
        $s->bind_param("i", $uid);
        @$s->execute();
    }
}

// Group auto-enrollment for default groups removed — groups are user-created only

// ─────────────────────────────────────────────
// ACTION: SEND DIRECT MESSAGE (1-to-1)
// ─────────────────────────────────────────────
if ($action === 'send') {
    $receiverId = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $message    = trim($_POST['message'] ?? '');

    if ($receiverId <= 0 || $receiverId === $userId) {
        echo json_encode(['success' => false, 'error' => 'Invalid message recipient']);
        exit();
    }

    if ($message === '') {
        echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
        exit();
    }

    if (mb_strlen($message) > 3000) {
        echo json_encode(['success' => false, 'error' => 'Message is too long (max 3,000 characters)']);
        exit();
    }

    // Verify recipient exists
    $stmtChk = $conn->prepare("SELECT id, full_name, role FROM users WHERE id = ? LIMIT 1");
    $stmtChk->bind_param("i", $receiverId);
    $stmtChk->execute();
    $targetUser = $stmtChk->get_result()->fetch_assoc();
    if (!$targetUser) {
        echo json_encode(['success' => false, 'error' => 'Recipient user not found']);
        exit();
    }

    $replyToId    = isset($_POST['reply_to_id']) && (int)$_POST['reply_to_id'] > 0 ? (int)$_POST['reply_to_id'] : null;
    $replyPreview = $replyToId ? mb_substr(trim((string)($_POST['reply_preview'] ?? '')), 0, 180) : null;
    $replySender  = $replyToId ? mb_substr(trim((string)($_POST['reply_sender'] ?? '')), 0, 100) : null;

    // Insert message
    $stmtIns = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, reply_to_id, reply_preview, reply_sender, is_read, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
    $stmtIns->bind_param("iisiss", $userId, $receiverId, $message, $replyToId, $replyPreview, $replySender);

    if ($stmtIns->execute()) {
        $msgId = $stmtIns->insert_id;
        $now = date('Y-m-d H:i:s');
        $clrTyp = @$conn->prepare("DELETE FROM chat_typing WHERE user_id = ? AND target_type = 'dm' AND target_id = ?");
        if ($clrTyp) { $clrTyp->bind_param("ii", $userId, $receiverId); @$clrTyp->execute(); }
        touchUserSeen($conn, $userId);

        global $firestore;
        if (isset($firestore)) {
            try {
                $firestore->setDocument('messages', (string)$msgId, [
                    'sender_id' => $userId,
                    'receiver_id' => $receiverId,
                    'message' => $message,
                    'is_read' => 0,
                    'created_at' => $now
                ]);
            } catch (Throwable $e) {
                // Non-blocking sync error
            }
        }
        echo json_encode([
            'success' => true,
            'message' => [
                'id'            => $msgId,
                'sender_id'     => $userId,
                'receiver_id'   => $receiverId,
                'message'       => $message,
                'reply_to_id'   => $replyToId,
                'reply_preview' => $replyPreview,
                'reply_sender'  => $replySender,
                'reactions'     => new stdClass(),
                'is_unsent'     => 0,
                'is_read'       => 0,
                'created_at'    => $now,
                'time'          => date('g:i A', strtotime($now)),
                'date'          => date('M j, Y', strtotime($now)),
                'is_me'         => true
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error while saving message']);
    }
    exit();
}

// ─────────────────────────────────────────────
// ACTION: FETCH DIRECT MESSAGES (1-to-1)
// ─────────────────────────────────────────────
if ($action === 'fetch') {
    $withId  = isset($_GET['with_id']) ? (int)$_GET['with_id'] : 0;
    $afterId = isset($_GET['after_id']) ? (int)$_GET['after_id'] : 0;

    if ($withId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Missing target user ID']);
        exit();
    }

    touchUserSeen($conn, $userId);

    if ($afterId > 0) {
        $stmtM = $conn->prepare("
            SELECT id, sender_id, receiver_id, message, media_url, media_type, reply_to_id, reply_preview, reply_sender, reactions, is_unsent, is_read, created_at
            FROM messages
            WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
              AND id > ?
            ORDER BY id ASC
        ");
        $stmtM->bind_param("iiiii", $userId, $withId, $withId, $userId, $afterId);
    } else {
        $stmtM = $conn->prepare("
            SELECT id, sender_id, receiver_id, message, media_url, media_type, reply_to_id, reply_preview, reply_sender, reactions, is_unsent, is_read, created_at
            FROM messages
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY id ASC
            LIMIT 200
        ");
        $stmtM->bind_param("iiii", $userId, $withId, $withId, $userId);
    }

    $stmtM->execute();
    $res = $stmtM->get_result();

    $messages = [];
    $hasUnread = false;
    while ($row = $res->fetch_assoc()) {
        $isMe = ((int)$row['sender_id'] === $userId);
        if (!$isMe && (int)$row['is_read'] === 0) {
            $hasUnread = true;
        }

        $cTime = strtotime($row['created_at']);
        $messages[] = [
            'id'            => (int)$row['id'],
            'sender_id'     => (int)$row['sender_id'],
            'receiver_id'   => (int)$row['receiver_id'],
            'message'       => $row['message'],
            'media_url'     => $row['media_url'] ?? null,
            'media_type'    => $row['media_type'] ?? null,
            'reply_to_id'   => !empty($row['reply_to_id']) ? (int)$row['reply_to_id'] : null,
            'reply_preview' => $row['reply_preview'] ?? null,
            'reply_sender'  => $row['reply_sender'] ?? null,
            'reactions'     => decodeReactions($row['reactions'] ?? null),
            'is_unsent'     => (int)($row['is_unsent'] ?? 0),
            'is_read'       => (int)$row['is_read'],
            'created_at'    => $row['created_at'],
            'timestamp'     => $cTime,
            'time'          => date('g:i A', $cTime),
            'date'          => date('M j, Y', $cTime),
            'is_me'         => $isMe
        ];
    }

    // Mark incoming messages as read
    if ($hasUnread) {
        $stmtRead = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmtRead->bind_param("ii", $withId, $userId);
        $stmtRead->execute();
    }

    // Check last message read by partner (for live Seen indicator)
    $lastReadId = 0;
    $stmtLR = $conn->prepare("SELECT MAX(id) AS max_read_id FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 1");
    if ($stmtLR) {
        $stmtLR->bind_param("ii", $userId, $withId);
        $stmtLR->execute();
        $lrRow = $stmtLR->get_result()->fetch_assoc();
        $lastReadId = (int)($lrRow['max_read_id'] ?? 0);
    }

    // Check partner online & typing status
    $partnerOnline = false;
    $stmtPO = $conn->prepare("SELECT (last_seen >= DATE_SUB(NOW(), INTERVAL 75 SECOND)) AS is_online FROM users WHERE id = ? LIMIT 1");
    if ($stmtPO) {
        $stmtPO->bind_param("i", $withId);
        $stmtPO->execute();
        $poRow = $stmtPO->get_result()->fetch_assoc();
        $partnerOnline = !empty($poRow['is_online']);
    }

    $isTyping = false;
    $stmtTyp = $conn->prepare("SELECT 1 FROM chat_typing WHERE user_id = ? AND target_type = 'dm' AND target_id = ? AND updated_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND) LIMIT 1");
    if ($stmtTyp) {
        $stmtTyp->bind_param("ii", $withId, $userId);
        $stmtTyp->execute();
        $isTyping = ($stmtTyp->get_result()->num_rows > 0);
    }

    // Sync recent reactions & unsent states for incremental polls
    $recentStates = [];
    if ($afterId > 0) {
        $stmtSt = $conn->prepare("
            SELECT id, reactions, is_unsent
            FROM messages
            WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
              AND id <= ?
            ORDER BY id DESC
            LIMIT 60
        ");
        if ($stmtSt) {
            $stmtSt->bind_param("iiiii", $userId, $withId, $withId, $userId, $afterId);
            $stmtSt->execute();
            $stRes = $stmtSt->get_result();
            while ($st = $stRes->fetch_assoc()) {
                $recentStates[(int)$st['id']] = [
                    'reactions' => decodeReactions($st['reactions'] ?? null),
                    'is_unsent' => (int)($st['is_unsent'] ?? 0)
                ];
            }
        }
    }

    echo json_encode([
        'success'        => true,
        'messages'       => $messages,
        'count'          => count($messages),
        'last_read_id'   => $lastReadId,
        'partner_online' => $partnerOnline,
        'is_typing'      => $isTyping,
        'recent_states'  => empty($recentStates) ? new stdClass() : $recentStates
    ]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: SEND GROUP CHAT MESSAGE
// ─────────────────────────────────────────────
if ($action === 'group_send') {
    $groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
    $message = trim($_POST['message'] ?? '');

    if ($groupId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid group ID']);
        exit();
    }

    if ($message === '') {
        echo json_encode(['success' => false, 'error' => 'Message cannot be empty']);
        exit();
    }

    if (mb_strlen($message) > 3000) {
        echo json_encode(['success' => false, 'error' => 'Message is too long (max 3,000 characters)']);
        exit();
    }

    // Check if group exists
    $chkGrp = $conn->prepare("SELECT id, name FROM chat_groups WHERE id = ? LIMIT 1");
    $chkGrp->bind_param("i", $groupId);
    $chkGrp->execute();
    if ($chkGrp->get_result()->num_rows === 0) {
        echo json_encode(['success' => false, 'error' => 'Group not found']);
        exit();
    }

    // Ensure sender is a member of the group
    $chkMember = $conn->prepare("INSERT IGNORE INTO chat_group_members (group_id, user_id) VALUES (?, ?)");
    $chkMember->bind_param("ii", $groupId, $userId);
    $chkMember->execute();

    $replyToId    = isset($_POST['reply_to_id']) && (int)$_POST['reply_to_id'] > 0 ? (int)$_POST['reply_to_id'] : null;
    $replyPreview = $replyToId ? mb_substr(trim((string)($_POST['reply_preview'] ?? '')), 0, 180) : null;
    $replySender  = $replyToId ? mb_substr(trim((string)($_POST['reply_sender'] ?? '')), 0, 100) : null;

    // Insert message
    $stmtIns = $conn->prepare("INSERT INTO chat_group_messages (group_id, sender_id, message, reply_to_id, reply_preview, reply_sender, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmtIns->bind_param("iisiss", $groupId, $userId, $message, $replyToId, $replyPreview, $replySender);

    if ($stmtIns->execute()) {
        $msgId = $stmtIns->insert_id;
        $now = date('Y-m-d H:i:s');
        $clrTyp = @$conn->prepare("DELETE FROM chat_typing WHERE user_id = ? AND target_type = 'group' AND target_id = ?");
        if ($clrTyp) { $clrTyp->bind_param("ii", $userId, $groupId); @$clrTyp->execute(); }
        touchUserSeen($conn, $userId);

        global $firestore;
        if (isset($firestore)) {
            try {
                $firestore->setDocument('chat_group_messages', (string)$msgId, [
                    'group_id' => $groupId,
                    'sender_id' => $userId,
                    'message' => $message,
                    'created_at' => $now
                ]);
            } catch (Throwable $e) {
                // Non-blocking sync error
            }
        }

        echo json_encode([
            'success' => true,
            'message' => [
                'id'              => $msgId,
                'group_id'        => $groupId,
                'sender_id'       => $userId,
                'sender_name'     => $user['full_name'],
                'sender_role'     => $user['role'],
                'sender_avatar'   => $user['avatar'] ?: '⚽',
                'sender_picture'  => resolvePicUrl($user['profile_picture']),
                'sender_jersey'   => (int)($user['jersey_number'] ?? 10),
                'sender_position' => $user['position'] ?? 'Player',
                'message'         => $message,
                'reply_to_id'     => $replyToId,
                'reply_preview'   => $replyPreview,
                'reply_sender'    => $replySender,
                'reactions'       => new stdClass(),
                'is_unsent'       => 0,
                'created_at'      => $now,
                'timestamp'       => strtotime($now),
                'time'            => date('g:i A', strtotime($now)),
                'date'            => date('M j, Y', strtotime($now)),
                'is_me'           => true
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error while sending group message']);
    }
    exit();
}

// ─────────────────────────────────────────────
// ACTION: FETCH GROUP CHAT MESSAGES
// ─────────────────────────────────────────────
if ($action === 'group_fetch') {
    $groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
    $afterId = isset($_GET['after_id']) ? (int)$_GET['after_id'] : 0;

    if ($groupId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Missing group ID']);
        exit();
    }

    // Fetch group details
    $stmtG = $conn->prepare("
        SELECT g.id, g.name, g.description, g.avatar_emoji, g.created_by, g.created_at,
               (SELECT COUNT(*) FROM chat_group_members WHERE group_id = g.id) AS member_count
        FROM chat_groups g
        WHERE g.id = ? LIMIT 1
    ");
    $stmtG->bind_param("i", $groupId);
    $stmtG->execute();
    $groupData = $stmtG->get_result()->fetch_assoc();

    if (!$groupData) {
        echo json_encode(['success' => false, 'error' => 'Group not found']);
        exit();
    }

    // Auto-join member if not yet in members table
    $chkMember = $conn->prepare("INSERT IGNORE INTO chat_group_members (group_id, user_id) VALUES (?, ?)");
    $chkMember->bind_param("ii", $groupId, $userId);
    $chkMember->execute();

    // Fetch members list (name, role, avatar, picture)
    $stmtMem = $conn->prepare("
        SELECT u.id, u.full_name, u.role, u.avatar, u.profile_picture, u.jersey_number, u.position, u.phone, u.address, (u.last_seen >= DATE_SUB(NOW(), INTERVAL 75 SECOND)) AS is_online
        FROM chat_group_members gm
        JOIN users u ON gm.user_id = u.id
        WHERE gm.group_id = ?
        ORDER BY u.role = 'coach' DESC, u.full_name ASC
    ");
    $stmtMem->bind_param("i", $groupId);
    $stmtMem->execute();
    $memRes = $stmtMem->get_result();

    $members = [];
    while ($m = $memRes->fetch_assoc()) {
        $members[] = [
            'id'        => (int)$m['id'],
            'name'      => $m['full_name'],
            'role'      => $m['role'],
            'avatar'    => $m['avatar'] ?: '⚽',
            'picture'   => resolvePicUrl($m['profile_picture']),
            'jersey'    => (int)($m['jersey_number'] ?? 10),
            'position'  => $m['position'] ?? 'Player',
            'phone'     => $m['phone'] ?? '',
            'address'   => $m['address'] ?? '',
            'is_online' => (bool)$m['is_online']
        ];
    }
    $groupData['members'] = $members;
    $groupData['member_count'] = count($members);

    touchUserSeen($conn, $userId);

    // Fetch messages
    if ($afterId > 0) {
        $stmtM = $conn->prepare("
            SELECT m.id, m.group_id, m.sender_id, m.message, m.media_url, m.media_type, m.reply_to_id, m.reply_preview, m.reply_sender, m.reactions, m.is_unsent, m.created_at,
                   u.full_name AS sender_name, u.username AS sender_username, u.role AS sender_role,
                   u.avatar AS sender_avatar, u.profile_picture AS sender_picture,
                   u.jersey_number AS sender_jersey, u.position AS sender_position
            FROM chat_group_messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.group_id = ? AND m.id > ?
            ORDER BY m.id ASC
        ");
        $stmtM->bind_param("ii", $groupId, $afterId);
    } else {
        $stmtM = $conn->prepare("
            SELECT m.id, m.group_id, m.sender_id, m.message, m.media_url, m.media_type, m.reply_to_id, m.reply_preview, m.reply_sender, m.reactions, m.is_unsent, m.created_at,
                   u.full_name AS sender_name, u.username AS sender_username, u.role AS sender_role,
                   u.avatar AS sender_avatar, u.profile_picture AS sender_picture,
                   u.jersey_number AS sender_jersey, u.position AS sender_position
            FROM chat_group_messages m
            JOIN users u ON m.sender_id = u.id
            WHERE m.group_id = ?
            ORDER BY m.id ASC
            LIMIT 250
        ");
        $stmtM->bind_param("i", $groupId);
    }

    $stmtM->execute();
    $res = $stmtM->get_result();

    $messages = [];
    while ($row = $res->fetch_assoc()) {
        $isMe = ((int)$row['sender_id'] === $userId);
        $cTime = strtotime($row['created_at']);

        $messages[] = [
            'id'              => (int)$row['id'],
            'group_id'        => (int)$row['group_id'],
            'sender_id'       => (int)$row['sender_id'],
            'sender_name'     => $row['sender_name'],
            'sender_role'     => $row['sender_role'],
            'sender_avatar'   => $row['sender_avatar'] ?: '⚽',
            'sender_picture'  => resolvePicUrl($row['sender_picture']),
            'sender_jersey'   => (int)($row['sender_jersey'] ?? 10),
            'sender_position' => $row['sender_position'] ?? 'Player',
            'message'         => $row['message'],
            'media_url'       => $row['media_url'] ?? null,
            'media_type'      => $row['media_type'] ?? null,
            'reply_to_id'     => !empty($row['reply_to_id']) ? (int)$row['reply_to_id'] : null,
            'reply_preview'   => $row['reply_preview'] ?? null,
            'reply_sender'    => $row['reply_sender'] ?? null,
            'reactions'       => decodeReactions($row['reactions'] ?? null),
            'is_unsent'       => (int)($row['is_unsent'] ?? 0),
            'created_at'      => $row['created_at'],
            'timestamp'       => $cTime,
            'time'            => date('g:i A', $cTime),
            'date'            => date('M j, Y', $cTime),
            'is_me'           => $isMe
        ];
    }

    // Group typing names
    $typingNames = [];
    $stmtGT = $conn->prepare("
        SELECT u.full_name
        FROM chat_typing ct
        JOIN users u ON ct.user_id = u.id
        WHERE ct.target_type = 'group' AND ct.target_id = ? AND ct.user_id != ?
          AND ct.updated_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND)
    ");
    if ($stmtGT) {
        $stmtGT->bind_param("ii", $groupId, $userId);
        $stmtGT->execute();
        $gtRes = $stmtGT->get_result();
        while ($gt = $gtRes->fetch_assoc()) {
            $first = explode(' ', trim((string)$gt['full_name']))[0];
            if ($first !== '') $typingNames[] = $first;
        }
    }

    $recentStates = [];
    if ($afterId > 0) {
        $stmtSt = $conn->prepare("SELECT id, reactions, is_unsent FROM chat_group_messages WHERE group_id = ? AND id <= ? ORDER BY id DESC LIMIT 60");
        if ($stmtSt) {
            $stmtSt->bind_param("ii", $groupId, $afterId);
            $stmtSt->execute();
            $stRes = $stmtSt->get_result();
            while ($st = $stRes->fetch_assoc()) {
                $recentStates[(int)$st['id']] = [
                    'reactions' => decodeReactions($st['reactions'] ?? null),
                    'is_unsent' => (int)($st['is_unsent'] ?? 0)
                ];
            }
        }
    }

    echo json_encode([
        'success'       => true,
        'group'         => $groupData,
        'messages'      => $messages,
        'count'         => count($messages),
        'typing_names'  => $typingNames,
        'recent_states' => empty($recentStates) ? new stdClass() : $recentStates
    ]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: CREATE NEW GROUP CHAT
// ─────────────────────────────────────────────
if ($action === 'create_group') {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $emoji = trim($_POST['avatar_emoji'] ?? '⚽');
    $membersRaw = $_POST['members'] ?? [];

    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Please enter a group name']);
        exit();
    }

    if (mb_strlen($name) > 100) {
        echo json_encode(['success' => false, 'error' => 'Group name is too long (max 100 characters)']);
        exit();
    }

    if (empty($emoji)) {
        $emoji = '⚽';
    }

    // Insert group
    $stmtGrp = $conn->prepare("INSERT INTO chat_groups (name, description, avatar_emoji, created_by, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmtGrp->bind_param("sssi", $name, $desc, $emoji, $userId);

    if (!$stmtGrp->execute()) {
        echo json_encode(['success' => false, 'error' => 'Error creating group']);
        exit();
    }

    $newGroupId = (int)($stmtGrp->insert_id ?: $conn->insert_id);
    if ($newGroupId <= 0) {
        $stmtLastGrp = $conn->prepare("SELECT id FROM chat_groups WHERE created_by = ? ORDER BY id DESC LIMIT 1");
        if ($stmtLastGrp) {
            $stmtLastGrp->bind_param("i", $userId);
            $stmtLastGrp->execute();
            $lastRow = $stmtLastGrp->get_result()->fetch_assoc();
            if ($lastRow) $newGroupId = (int)$lastRow['id'];
        }
    }
    if ($newGroupId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Could not determine new group ID']);
        exit();
    }

    // Add creator to group
    $stmtAdd = $conn->prepare("INSERT IGNORE INTO chat_group_members (group_id, user_id) VALUES (?, ?)");
    $stmtAdd->bind_param("ii", $newGroupId, $userId);
    $stmtAdd->execute();

    // Parse member IDs
    $memberIds = [];
    if (is_array($membersRaw)) {
        $memberIds = $membersRaw;
    } elseif (is_string($membersRaw) && trim($membersRaw) !== '') {
        $memberIds = explode(',', $membersRaw);
    }

    foreach ($memberIds as $mId) {
        $cleanId = (int)trim($mId);
        if ($cleanId > 0 && $cleanId !== $userId) {
            $stmtAdd->bind_param("ii", $newGroupId, $cleanId);
            $stmtAdd->execute();
        }
    }

    // Post creation message
    $starterMsg = "Created by " . $user['full_name'] . " - Welcome to the '" . $name . "' group! ⚽🎉";
    $stmtInitMsg = $conn->prepare("INSERT INTO chat_group_messages (group_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())");
    $stmtInitMsg->bind_param("iis", $newGroupId, $userId, $starterMsg);
    $stmtInitMsg->execute();
    $initMsgId = $stmtInitMsg->insert_id;

    global $firestore;
    if (isset($firestore)) {
        try {
            $nowStr = date('Y-m-d H:i:s');
            $firestore->setDocument('chat_groups', (string)$newGroupId, [
                'name'         => $name,
                'description'  => $desc,
                'avatar_emoji' => $emoji,
                'created_by'   => $userId,
                'created_at'   => $nowStr
            ]);
            $firestore->setDocument('chat_group_members', $newGroupId . '_' . $userId, [
                'group_id' => $newGroupId,
                'user_id'  => $userId,
                'joined_at'=> $nowStr
            ]);
            foreach ($memberIds as $mId) {
                $cleanId = (int)trim($mId);
                if ($cleanId > 0 && $cleanId !== $userId) {
                    $firestore->setDocument('chat_group_members', $newGroupId . '_' . $cleanId, [
                        'group_id' => $newGroupId,
                        'user_id'  => $cleanId,
                        'joined_at'=> $nowStr
                    ]);
                }
            }
            if ($initMsgId) {
                $firestore->setDocument('chat_group_messages', (string)$initMsgId, [
                    'group_id'   => $newGroupId,
                    'sender_id'  => $userId,
                    'message'    => $starterMsg,
                    'created_at' => $nowStr
                ]);
            }
        } catch (Throwable $e) {
            // Non-blocking sync error
        }
    }

    echo json_encode([
        'success'  => true,
        'group_id' => $newGroupId,
        'group'    => [
            'id'           => $newGroupId,
            'name'         => $name,
            'description'  => $desc,
            'avatar_emoji' => $emoji,
            'created_by'   => $userId
        ]
    ]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: GET ALL USERS FOR MEMBER PICKER
// ─────────────────────────────────────────────
if ($action === 'all_users') {
    $stmtU = $conn->prepare("
        SELECT id, full_name, username, role, position, jersey_number, avatar, profile_picture, phone, address
        FROM users
        WHERE id != ?
        ORDER BY role = 'coach' DESC, full_name ASC
    ");
    $stmtU->bind_param("i", $userId);
    $stmtU->execute();
    $res = $stmtU->get_result();

    $users = [];
    while ($u = $res->fetch_assoc()) {
        $users[] = [
            'id'       => (int)$u['id'],
            'name'     => $u['full_name'],
            'username' => $u['username'],
            'role'     => $u['role'],
            'position' => $u['position'] ?? 'Player',
            'jersey'   => (int)($u['jersey_number'] ?? 10),
            'avatar'   => $u['avatar'] ?: '⚽',
            'picture'  => resolvePicUrl($u['profile_picture']),
            'phone'    => $u['phone'] ?? '',
            'address'  => $u['address'] ?? ''
        ];
    }

    echo json_encode(['success' => true, 'users' => $users]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: GET CONTACTS & GROUPS LIST (UNIVERSAL)
// ─────────────────────────────────────────────
if ($action === 'contacts') {
    // 1. Fetch ALL users (everyone can chat with everyone!)
    // Update current user's last_seen (heartbeat)
    $touchSeen = $conn->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
    $touchSeen->bind_param("i", $userId);
    $touchSeen->execute();

    $sqlUsers = "
        SELECT u.id, u.username, u.full_name, u.role, u.position, u.jersey_number, u.avatar, u.profile_picture, u.xp, u.level_name, u.phone, u.address,
               (u.last_seen >= DATE_SUB(NOW(), INTERVAL 75 SECOND)) AS is_online
        FROM users u
        WHERE u.id != ?
        ORDER BY u.role = 'coach' DESC, u.full_name ASC
    ";
    $stmtC = $conn->prepare($sqlUsers);
    $stmtC->bind_param("i", $userId);
    $stmtC->execute();
    $cRes = $stmtC->get_result();

    $contacts = [];
    while ($c = $cRes->fetch_assoc()) {
        $cId = (int)$c['id'];

        // Get unread count from this contact
        $stmtUnread = $conn->prepare("SELECT COUNT(*) as unread_cnt FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmtUnread->bind_param("ii", $cId, $userId);
        $stmtUnread->execute();
        $unreadCnt = (int)$stmtUnread->get_result()->fetch_assoc()['unread_cnt'];

        // Get latest message between user and contact
        $stmtLast = $conn->prepare("
            SELECT message, sender_id, created_at
            FROM messages
            WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
            ORDER BY id DESC LIMIT 1
        ");
        $stmtLast->bind_param("iiii", $userId, $cId, $cId, $userId);
        $stmtLast->execute();
        $lastRow = $stmtLast->get_result()->fetch_assoc();

        $lastMsgText = $lastRow ? $lastRow['message'] : '';
        $lastMsgTime = $lastRow ? date('g:i A', strtotime($lastRow['created_at'])) : '';
        $lastMsgTimestamp = $lastRow ? strtotime($lastRow['created_at']) : 0;
        $lastMsgIsMe = $lastRow ? ((int)$lastRow['sender_id'] === $userId) : false;

        $contacts[] = [
            'id'             => $cId,
            'name'           => $c['full_name'],
            'username'       => $c['username'],
            'role'           => $c['role'],
            'position'       => $c['position'] ?? 'Player',
            'jersey'         => (int)($c['jersey_number'] ?? 10),
            'avatar'         => $c['avatar'] ?: '⚽',
            'picture'        => resolvePicUrl($c['profile_picture']),
            'phone'          => $c['phone'] ?? '',
            'address'        => $c['address'] ?? '',
            'unread'         => $unreadCnt,
            'last_message'   => $lastMsgText,
            'last_time'      => $lastMsgTime,
            'last_timestamp' => $lastMsgTimestamp,
            'last_is_me'     => $lastMsgIsMe,
            'is_online'      => (bool)$c['is_online'],
            'is_group'       => false
        ];
    }

    // Sort contacts: unread first, then latest message timestamp, then name
    usort($contacts, function($a, $b) {
        if ($a['unread'] > 0 && $b['unread'] == 0) return -1;
        if ($b['unread'] > 0 && $a['unread'] == 0) return 1;
        if ($a['last_timestamp'] !== $b['last_timestamp']) {
            return $b['last_timestamp'] <=> $a['last_timestamp'];
        }
        return strcasecmp($a['name'], $b['name']);
    });

    // 2. Fetch User's Group Chats
    $sqlGroups = "
        SELECT g.id, g.name, g.description, g.avatar_emoji, g.created_by, g.created_at,
               (SELECT COUNT(*) FROM chat_group_members WHERE group_id = g.id) AS member_count,
               (SELECT message FROM chat_group_messages WHERE group_id = g.id ORDER BY id DESC LIMIT 1) AS last_message,
               (SELECT u2.full_name FROM chat_group_messages m2 JOIN users u2 ON m2.sender_id = u2.id WHERE m2.group_id = g.id ORDER BY m2.id DESC LIMIT 1) AS last_sender_name,
               (SELECT sender_id FROM chat_group_messages WHERE group_id = g.id ORDER BY id DESC LIMIT 1) AS last_sender_id,
               (SELECT created_at FROM chat_group_messages WHERE group_id = g.id ORDER BY id DESC LIMIT 1) AS last_created_at
        FROM chat_groups g
        JOIN chat_group_members gm ON g.id = gm.group_id
        WHERE gm.user_id = ?
        ORDER BY g.id DESC
    ";
    $stmtG = $conn->prepare($sqlGroups);
    $groups = [];
    if ($stmtG) {
        $stmtG->bind_param("i", $userId);
        $stmtG->execute();
        $gRes = $stmtG->get_result();

        while ($gRes && ($g = $gRes->fetch_assoc())) {
            $lastTime = !empty($g['last_created_at']) ? date('g:i A', strtotime($g['last_created_at'])) : '';
            $lastTimestamp = !empty($g['last_created_at']) ? strtotime($g['last_created_at']) : strtotime($g['created_at']);
            $lastIsMe = (!empty($g['last_sender_id']) && (int)$g['last_sender_id'] === $userId);

            $groups[] = [
                'id'               => (int)$g['id'],
                'name'             => $g['name'],
                'description'      => $g['description'],
                'avatar_emoji'     => $g['avatar_emoji'] ?: '⚽',
                'created_by'       => (int)$g['created_by'],
                'can_delete'       => ((int)$g['created_by'] === $userId),
                'member_count'     => (int)$g['member_count'],
                'last_message'     => $g['last_message'] ?: 'No messages yet',
                'last_sender_name' => $g['last_sender_name'] ?: '',
                'last_time'        => $lastTime,
                'last_timestamp'   => $lastTimestamp,
                'last_is_me'       => $lastIsMe,
                'is_group'         => true
            ];
        }
        usort($groups, function($a, $b) {
            if ($a['last_timestamp'] !== $b['last_timestamp']) {
                return $b['last_timestamp'] <=> $a['last_timestamp'];
            }
            return $b['id'] <=> $a['id'];
        });
    }

    echo json_encode([
        'success'  => true,
        'contacts' => $contacts,
        'groups'   => $groups
    ]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: UNREAD TOTAL COUNT
// ─────────────────────────────────────────────
if ($action === 'unread_count') {
    touchUserSeen($conn, $userId);
    $stmtU = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmtU->bind_param("i", $userId);
    $stmtU->execute();
    $cnt = (int)$stmtU->get_result()->fetch_assoc()['cnt'];

    echo json_encode(['success' => true, 'unread_count' => $cnt]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: SEND MEDIA (PICTURE / VIDEO) FOR DM OR GROUP
// ─────────────────────────────────────────────
if ($action === 'send_media') {
    $receiverId = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $groupId    = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
    $caption    = trim($_POST['caption'] ?? '');

    if (($receiverId <= 0 || $receiverId === $userId) && $groupId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid target']);
        exit();
    }

    if (empty($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'error' => 'Please select a valid image or video file']);
        exit();
    }

    $file = $_FILES['media'];
    if ($file['size'] > 25 * 1024 * 1024) {
        echo json_encode(['success' => false, 'error' => 'File too large (max 25 MB)']);
        exit();
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : ($file['type'] ?? '');
    if ($finfo) finfo_close($finfo);

    $allowedMimes = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/gif'       => 'gif',
        'image/webp'      => 'webp',
        'video/mp4'       => 'mp4',
        'video/webm'      => 'webm',
        'video/quicktime' => 'mov',
    ];
    if (!isset($allowedMimes[$mime])) {
        echo json_encode(['success' => false, 'error' => 'Unsupported format. Use JPG, PNG, GIF, WEBP, MP4, WEBM, or MOV.']);
        exit();
    }

    $ext = $allowedMimes[$mime];
    $mediaType = (strpos($mime, 'video/') === 0) ? 'video' : 'image';
    $chatDir = (defined('KICKSTART_UPLOADS_DIR') ? KICKSTART_UPLOADS_DIR : (__DIR__ . '/../uploads')) . DIRECTORY_SEPARATOR . 'chat';
    if (!is_dir($chatDir)) {
        @mkdir($chatDir, 0775, true);
    }

    $filename = 'chat_' . $userId . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $chatDir . DIRECTORY_SEPARATOR . $filename;
    if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode(['success' => false, 'error' => 'Failed to save uploaded media']);
        exit();
    }

    $mediaUrl = 'uploads/chat/' . $filename;
    $msgText  = $caption !== '' ? $caption : ($mediaType === 'video' ? '🎬 Video' : '📷 Photo');
    $now      = date('Y-m-d H:i:s');

    if ($groupId > 0) {
        $stmtIns = $conn->prepare("INSERT INTO chat_group_messages (group_id, sender_id, message, media_url, media_type, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmtIns->bind_param("iisss", $groupId, $userId, $msgText, $mediaUrl, $mediaType);
        if ($stmtIns->execute()) {
            echo json_encode([
                'success' => true,
                'message' => [
                    'id' => (int)$stmtIns->insert_id,
                    'group_id' => $groupId,
                    'sender_id' => $userId,
                    'sender_name' => $user['full_name'],
                    'sender_role' => $user['role'],
                    'sender_avatar' => $user['avatar'] ?: '⚽',
                    'sender_picture' => resolvePicUrl($user['profile_picture']),
                    'message' => $msgText,
                    'media_url' => $mediaUrl,
                    'media_type' => $mediaType,
                    'created_at' => $now,
                    'time' => date('g:i A', strtotime($now)),
                    'date' => date('M j, Y', strtotime($now)),
                    'is_me' => true,
                ]
            ]);
            exit();
        }
    } else {
        $stmtIns = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, media_url, media_type, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, NOW())");
        $stmtIns->bind_param("iisss", $userId, $receiverId, $msgText, $mediaUrl, $mediaType);
        if ($stmtIns->execute()) {
            echo json_encode([
                'success' => true,
                'message' => [
                    'id' => (int)$stmtIns->insert_id,
                    'sender_id' => $userId,
                    'receiver_id' => $receiverId,
                    'message' => $msgText,
                    'media_url' => $mediaUrl,
                    'media_type' => $mediaType,
                    'is_read' => 0,
                    'created_at' => $now,
                    'time' => date('g:i A', strtotime($now)),
                    'date' => date('M j, Y', strtotime($now)),
                    'is_me' => true,
                ]
            ]);
            exit();
        }
    }

    echo json_encode(['success' => false, 'error' => 'Failed to save media message']);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: WEBRTC CALL SIGNALING (SEND)
// ─────────────────────────────────────────────
if ($action === 'call_signal') {
    $calleeId   = isset($_POST['callee_id']) ? (int)$_POST['callee_id'] : 0;
    $callType   = ($_POST['call_type'] ?? 'video') === 'audio' ? 'audio' : 'video';
    $signalType = trim($_POST['signal_type'] ?? '');
    $payload    = $_POST['payload'] ?? '';

    if ($calleeId <= 0 || $calleeId === $userId || !in_array($signalType, ['ring', 'offer', 'answer', 'ice', 'accept', 'decline', 'hangup'], true)) {
        echo json_encode(['success' => false, 'error' => 'Invalid call signal']);
        exit();
    }

    if (in_array($signalType, ['decline', 'hangup'], true)) {
        $stmtEnd = $conn->prepare("UPDATE chat_call_signals SET status = 'ended' WHERE ((caller_id = ? AND callee_id = ?) OR (caller_id = ? AND callee_id = ?)) AND status = 'active'");
        $stmtEnd->bind_param("iiii", $userId, $calleeId, $calleeId, $userId);
        $stmtEnd->execute();
    }

    $stmtSig = $conn->prepare("INSERT INTO chat_call_signals (caller_id, callee_id, call_type, signal_type, payload, status, created_at) VALUES (?, ?, ?, ?, ?, 'active', NOW())");
    $stmtSig->bind_param("iisss", $userId, $calleeId, $callType, $signalType, $payload);
    if ($stmtSig->execute()) {
        echo json_encode(['success' => true, 'signal_id' => (int)$stmtSig->insert_id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to send signal']);
    }
    exit();
}

// ─────────────────────────────────────────────
// ACTION: WEBRTC CALL SIGNALING (POLL)
// ─────────────────────────────────────────────
if ($action === 'call_poll') {
    $afterId = isset($_GET['after_id']) ? (int)$_GET['after_id'] : 0;
    $stmtPoll = $conn->prepare("
        SELECT s.id, s.caller_id, s.callee_id, s.call_type, s.signal_type, s.payload, s.status, s.created_at,
               u.full_name AS caller_name, u.avatar AS caller_avatar, u.profile_picture AS caller_picture
        FROM chat_call_signals s
        JOIN users u ON s.caller_id = u.id
        WHERE s.callee_id = ? AND s.id > ? AND s.created_at >= DATE_SUB(NOW(), INTERVAL 90 SECOND)
        ORDER BY s.id ASC
    ");
    $stmtPoll->bind_param("ii", $userId, $afterId);
    $stmtPoll->execute();
    $res = $stmtPoll->get_result();

    $signals = [];
    $lastId = $afterId;
    while ($row = $res->fetch_assoc()) {
        $sid = (int)$row['id'];
        if ($sid > $lastId) $lastId = $sid;
        $signals[] = [
            'id'             => $sid,
            'caller_id'      => (int)$row['caller_id'],
            'caller_name'    => $row['caller_name'],
            'caller_avatar'  => $row['caller_avatar'] ?: '⚽',
            'caller_picture' => resolvePicUrl($row['caller_picture']),
            'call_type'      => $row['call_type'],
            'signal_type'    => $row['signal_type'],
            'payload'        => $row['payload'],
            'status'         => $row['status'],
        ];
    }

    echo json_encode(['success' => true, 'signals' => $signals, 'last_id' => $lastId]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: DELETE GROUP CHAT (CREATOR ONLY)
// ─────────────────────────────────────────────
if ($action === 'delete_group') {
    $groupId = isset($_POST['group_id']) ? (int)$_POST['group_id'] : 0;
    if ($groupId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid group ID']);
        exit();
    }

    $stmtChk = $conn->prepare("SELECT id, created_by FROM chat_groups WHERE id = ? LIMIT 1");
    $stmtChk->bind_param("i", $groupId);
    $stmtChk->execute();
    $grp = $stmtChk->get_result()->fetch_assoc();
    if (!$grp) {
        echo json_encode(['success' => false, 'error' => 'Group chat not found']);
        exit();
    }

    if ((int)$grp['created_by'] !== $userId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Only the player or coach who created this group chat can delete it']);
        exit();
    }

    $stmtDelMsgs = $conn->prepare("DELETE FROM chat_group_messages WHERE group_id = ?");
    $stmtDelMsgs->bind_param("i", $groupId);
    $stmtDelMsgs->execute();

    $stmtDelMem = $conn->prepare("DELETE FROM chat_group_members WHERE group_id = ?");
    $stmtDelMem->bind_param("i", $groupId);
    $stmtDelMem->execute();

    $stmtDelGrp = $conn->prepare("DELETE FROM chat_groups WHERE id = ?");
    $stmtDelGrp->bind_param("i", $groupId);
    if ($stmtDelGrp->execute()) {
        echo json_encode(['success' => true, 'deleted_group_id' => $groupId]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to delete group chat']);
    }
    exit();
}

// ─────────────────────────────────────────────
// ACTION: TYPING INDICATOR
// ─────────────────────────────────────────────
if ($action === 'typing') {
    $targetType = ($_POST['target_type'] ?? 'dm') === 'group' ? 'group' : 'dm';
    $targetId   = isset($_POST['target_id']) ? (int)$_POST['target_id'] : 0;
    $isTyping   = isset($_POST['is_typing']) ? (bool)$_POST['is_typing'] : true;

    if ($targetId <= 0) {
        echo json_encode(['success' => false]);
        exit();
    }

    if (!$isTyping) {
        $del = $conn->prepare("DELETE FROM chat_typing WHERE user_id = ? AND target_type = ? AND target_id = ?");
        if ($del) {
            $del->bind_param("isi", $userId, $targetType, $targetId);
            @$del->execute();
        }
    } else {
        if ($conn instanceof PgMysqliCompat) {
            $ins = $conn->prepare("INSERT INTO chat_typing (user_id, target_type, target_id, updated_at) VALUES (?, ?, ?, CURRENT_TIMESTAMP) ON CONFLICT (user_id, target_type, target_id) DO UPDATE SET updated_at = CURRENT_TIMESTAMP");
        } else {
            $ins = $conn->prepare("INSERT INTO chat_typing (user_id, target_type, target_id, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE updated_at = NOW()");
        }
        if ($ins) {
            $ins->bind_param("isi", $userId, $targetType, $targetId);
            @$ins->execute();
        }
    }
    echo json_encode(['success' => true]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: REACT TO MESSAGE (TOGGLE EMOJI)
// ─────────────────────────────────────────────
if ($action === 'react') {
    $targetType = ($_POST['target_type'] ?? 'dm') === 'group' ? 'group' : 'dm';
    $messageId  = isset($_POST['message_id']) ? (int)$_POST['message_id'] : 0;
    $emoji      = trim((string)($_POST['emoji'] ?? ''));

    $allowedEmojis = ['👍', '❤️', '😂', '😮', '😢', '🙏'];
    if ($messageId <= 0 || !in_array($emoji, $allowedEmojis, true)) {
        echo json_encode(['success' => false, 'error' => 'Invalid reaction']);
        exit();
    }

    $tbl = ($targetType === 'group') ? 'chat_group_messages' : 'messages';
    $stmtGet = $conn->prepare("SELECT id, reactions, is_unsent FROM $tbl WHERE id = ? LIMIT 1");
    $stmtGet->bind_param("i", $messageId);
    $stmtGet->execute();
    $row = $stmtGet->get_result()->fetch_assoc();
    if (!$row || !empty($row['is_unsent'])) {
        echo json_encode(['success' => false, 'error' => 'Message not available']);
        exit();
    }

    $map = [];
    if (!empty($row['reactions'])) {
        $dec = json_decode($row['reactions'], true);
        if (is_array($dec)) $map = $dec;
    }

    $hadThis = isset($map[$emoji]) && is_array($map[$emoji]) && in_array($userId, $map[$emoji], true);
    foreach ($map as $em => $uids) {
        if (!is_array($uids)) continue;
        $filtered = array_values(array_filter($uids, function($id) use ($userId) { return (int)$id !== $userId; }));
        if (empty($filtered)) {
            unset($map[$em]);
        } else {
            $map[$em] = $filtered;
        }
    }
    if (!$hadThis) {
        $map[$emoji] = $map[$emoji] ?? [];
        $map[$emoji][] = $userId;
    }

    $jsonOut = empty($map) ? null : json_encode($map, JSON_UNESCAPED_UNICODE);
    $stmtUp = $conn->prepare("UPDATE $tbl SET reactions = ? WHERE id = ?");
    $stmtUp->bind_param("si", $jsonOut, $messageId);
    $stmtUp->execute();

    echo json_encode([
        'success'   => true,
        'reactions' => empty($map) ? new stdClass() : $map
    ]);
    exit();
}

// ─────────────────────────────────────────────
// ACTION: UNSEND MESSAGE (SENDER ONLY)
// ─────────────────────────────────────────────
if ($action === 'unsend') {
    $targetType = ($_POST['target_type'] ?? 'dm') === 'group' ? 'group' : 'dm';
    $messageId  = isset($_POST['message_id']) ? (int)$_POST['message_id'] : 0;
    if ($messageId <= 0) {
        echo json_encode(['success' => false, 'error' => 'Invalid message ID']);
        exit();
    }

    $tbl = ($targetType === 'group') ? 'chat_group_messages' : 'messages';
    $stmtChk = $conn->prepare("SELECT id, sender_id FROM $tbl WHERE id = ? LIMIT 1");
    $stmtChk->bind_param("i", $messageId);
    $stmtChk->execute();
    $row = $stmtChk->get_result()->fetch_assoc();
    if (!$row) {
        echo json_encode(['success' => false, 'error' => 'Message not found']);
        exit();
    }
    if ((int)$row['sender_id'] !== $userId) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'You can only unsend your own messages']);
        exit();
    }

    $stmtUn = $conn->prepare("UPDATE $tbl SET is_unsent = 1, message = '', media_url = NULL, media_type = NULL, reactions = NULL WHERE id = ?");
    $stmtUn->bind_param("i", $messageId);
    $stmtUn->execute();

    echo json_encode(['success' => true, 'message_id' => $messageId]);
    exit();
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
