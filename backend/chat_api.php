<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/firestore_db.php';

$firestore = new FirestoreDB();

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
    echo json_encode(['success' => false, 'error' => 'Database connection unavailable. Please ensure MySQL is running in XAMPP.']);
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

    // Insert message
    $stmtIns = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
    $stmtIns->bind_param("iis", $userId, $receiverId, $message);

    if ($stmtIns->execute()) {
        $msgId = $stmtIns->insert_id;
        $now = date('Y-m-d H:i:s');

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
                'id'          => $msgId,
                'sender_id'   => $userId,
                'receiver_id' => $receiverId,
                'message'     => $message,
                'is_read'     => 0,
                'created_at'  => $now,
                'time'        => date('g:i A', strtotime($now)),
                'date'        => date('M j, Y', strtotime($now)),
                'is_me'       => true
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

    if ($afterId > 0) {
        $stmtM = $conn->prepare("
            SELECT id, sender_id, receiver_id, message, is_read, created_at
            FROM messages
            WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?))
              AND id > ?
            ORDER BY id ASC
        ");
        $stmtM->bind_param("iiiii", $userId, $withId, $withId, $userId, $afterId);
    } else {
        $stmtM = $conn->prepare("
            SELECT id, sender_id, receiver_id, message, is_read, created_at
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
            'id'          => (int)$row['id'],
            'sender_id'   => (int)$row['sender_id'],
            'receiver_id' => (int)$row['receiver_id'],
            'message'     => $row['message'],
            'is_read'     => (int)$row['is_read'],
            'created_at'  => $row['created_at'],
            'time'        => date('g:i A', $cTime),
            'date'        => date('M j, Y', $cTime),
            'is_me'       => $isMe
        ];
    }

    // Mark incoming messages as read
    if ($hasUnread) {
        $stmtRead = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
        $stmtRead->bind_param("ii", $withId, $userId);
        $stmtRead->execute();
    }

    echo json_encode([
        'success'  => true,
        'messages' => $messages,
        'count'    => count($messages)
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

    // Insert message
    $stmtIns = $conn->prepare("INSERT INTO chat_group_messages (group_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())");
    $stmtIns->bind_param("iis", $groupId, $userId, $message);

    if ($stmtIns->execute()) {
        $msgId = $stmtIns->insert_id;
        $now = date('Y-m-d H:i:s');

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
                'created_at'      => $now,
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

    // Fetch messages
    if ($afterId > 0) {
        $stmtM = $conn->prepare("
            SELECT m.id, m.group_id, m.sender_id, m.message, m.created_at,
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
            SELECT m.id, m.group_id, m.sender_id, m.message, m.created_at,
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
            'created_at'      => $row['created_at'],
            'time'            => date('g:i A', $cTime),
            'date'            => date('M j, Y', $cTime),
            'is_me'           => $isMe
        ];
    }

    echo json_encode([
        'success'  => true,
        'group'    => $groupData,
        'messages' => $messages,
        'count'    => count($messages)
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

    $newGroupId = $stmtGrp->insert_id;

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
        ORDER BY (last_created_at IS NOT NULL) DESC, last_created_at DESC, g.id DESC
    ";
    $stmtG = $conn->prepare($sqlGroups);
    $stmtG->bind_param("i", $userId);
    $stmtG->execute();
    $gRes = $stmtG->get_result();

    $groups = [];
    while ($g = $gRes->fetch_assoc()) {
        $lastTime = !empty($g['last_created_at']) ? date('g:i A', strtotime($g['last_created_at'])) : '';
        $lastTimestamp = !empty($g['last_created_at']) ? strtotime($g['last_created_at']) : strtotime($g['created_at']);
        $lastIsMe = (!empty($g['last_sender_id']) && (int)$g['last_sender_id'] === $userId);

        $groups[] = [
            'id'               => (int)$g['id'],
            'name'             => $g['name'],
            'description'      => $g['description'],
            'avatar_emoji'     => $g['avatar_emoji'] ?: '⚽',
            'member_count'     => (int)$g['member_count'],
            'last_message'     => $g['last_message'] ?: 'No messages yet',
            'last_sender_name' => $g['last_sender_name'] ?: '',
            'last_time'        => $lastTime,
            'last_timestamp'   => $lastTimestamp,
            'last_is_me'       => $lastIsMe,
            'is_group'         => true
        ];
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
    $stmtU = $conn->prepare("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmtU->bind_param("i", $userId);
    $stmtU->execute();
    $cnt = (int)$stmtU->get_result()->fetch_assoc()['cnt'];

    echo json_encode(['success' => true, 'unread_count' => $cnt]);
    exit();
}

echo json_encode(['success' => false, 'error' => 'Unknown action']);
