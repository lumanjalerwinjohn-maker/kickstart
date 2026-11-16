<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/tier_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function mobileRespond($success, $data = [], $status = 200) {
    http_response_code($status);
    echo json_encode(array_merge(['success' => $success], $data), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit();
}

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) $body = $_POST;
$action = $_GET['action'] ?? ($body['action'] ?? '');

function mobileSafeUser($conn, $userId) {
    if (!$conn || !$userId) return null;
    $stmt = $conn->prepare("SELECT id, username, email, full_name, position, preferred_foot, jersey_number, avatar, profile_picture, bio, age, phone, address, xp, streak_days, level_name, role, unlocked_tier, created_at FROM users WHERE id = ? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $user ?: null;
}

function mobileIssueToken($conn, $userId) {
    if (!$conn || !$userId) return null;
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $conn->query("DELETE FROM mobile_api_tokens WHERE expires_at <= NOW()");
    $stmt = $conn->prepare("INSERT INTO mobile_api_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))");
    if (!$stmt) return null;
    $stmt->bind_param('is', $userId, $tokenHash);
    $ok = $stmt->execute();
    $stmt->close();
    return $ok ? $rawToken : null;
}

function mobileAuthorizationHeader() {
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($header === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strtolower($name) === 'authorization') {
                $header = $value;
                break;
            }
        }
    }
    return $header;
}

function mobileRequireUser($conn) {
    $header = mobileAuthorizationHeader();
    if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($header), $matches)) {
        mobileRespond(false, ['error' => 'Sign in to continue.'], 401);
    }
    $tokenHash = hash('sha256', strtolower($matches[1]));
    $stmt = $conn->prepare("SELECT t.id AS token_id, t.token_hash, u.id, u.username, u.email, u.full_name, u.position, u.preferred_foot, u.jersey_number, u.avatar, u.profile_picture, u.bio, u.age, u.phone, u.address, u.xp, u.streak_days, u.level_name, u.role, u.unlocked_tier, u.created_at FROM mobile_api_tokens t INNER JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.expires_at > NOW() LIMIT 1");
    if (!$stmt) mobileRespond(false, ['error' => 'Mobile API is not initialized. Run setup_db.php once.'], 503);
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$user) mobileRespond(false, ['error' => 'Your sign-in expired. Please sign in again.'], 401);
    $touch = $conn->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
    if ($touch) {
        $touch->bind_param('i', $user['id']);
        $touch->execute();
        $touch->close();
    }
    return $user;
}

function mobileDashboard($conn, $user) {
    if (!$conn) {
        return [
            'completed_lessons' => 0,
            'total_lessons' => 18,
            'completion_percent' => 0
        ];
    }
    $totals = $conn->query("SELECT COUNT(*) AS total_lessons FROM lessons");
    $totalLessons = $totals ? (int)$totals->fetch_assoc()['total_lessons'] : 0;
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT lesson_id) AS completed FROM progress WHERE user_id = ?");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $completed = (int)$stmt->get_result()->fetch_assoc()['completed'];
    $stmt->close();
    $dashboard = [
        'completed_lessons' => $completed,
        'total_lessons' => $totalLessons,
        'completion_percent' => $totalLessons > 0 ? (int)round(($completed / $totalLessons) * 100) : 0
    ];
    if (in_array($user['role'], ['coach', 'admin'], true)) {
        $playersResult = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'player'");
        $requestResult = $conn->query("SELECT COUNT(*) AS total FROM level_requests WHERE status = 'pending'");
        $dashboard['total_players'] = $playersResult ? (int)$playersResult->fetch_assoc()['total'] : 0;
        $dashboard['pending_reviews'] = $requestResult ? (int)$requestResult->fetch_assoc()['total'] : 0;
    }
    return $dashboard;
}

if ($action === 'health') {
    mobileRespond(true, ['service' => 'Kickstart mobile API']);
}

if ($action === 'login' || $action === 'register') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mobileRespond(false, ['error' => 'Use POST for this action.'], 405);

    if ($action === 'login') {
        $identifier = trim((string)($body['identifier'] ?? ''));
        $password = (string)($body['password'] ?? '');
        if ($identifier === '' || $password === '') mobileRespond(false, ['error' => 'Enter your username or email and password.'], 422);
        $stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ? OR email = ? LIMIT 1");
        if (!$stmt) mobileRespond(false, ['error' => 'Could not process sign in.'], 503);
        $stmt->bind_param('ss', $identifier, $identifier);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$account || !password_verify($password, $account['password'])) {
            mobileRespond(false, ['error' => 'Incorrect username/email or password.'], 401);
        }
        $userId = (int)$account['id'];
    } else {
        $fullName = trim((string)($body['full_name'] ?? ''));
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $role = (string)($body['role'] ?? 'player');
        $position = (string)($body['position'] ?? 'Midfielder');
        $allowedPositions = ['Striker', 'Midfielder', 'Defender', 'Goalkeeper'];

        if ($fullName === '' || $username === '' || $email === '' || $password === '') {
            mobileRespond(false, ['error' => 'Complete all required fields.'], 422);
        }
        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) mobileRespond(false, ['error' => 'Username must be 3–30 characters using letters, numbers, or underscores.'], 422);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) mobileRespond(false, ['error' => 'Enter a valid email address.'], 422);
        if (strlen($password) < 8) mobileRespond(false, ['error' => 'Password must contain at least 8 characters.'], 422);
        if (!in_array($role, ['player', 'coach'], true)) mobileRespond(false, ['error' => 'Choose player or coach.'], 422);
        if (!in_array($position, $allowedPositions, true)) mobileRespond(false, ['error' => 'Choose a valid position.'], 422);

        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
        if (!$check) mobileRespond(false, ['error' => 'Could not verify account availability.'], 503);
        $check->bind_param('ss', $username, $email);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();
        if ($exists) mobileRespond(false, ['error' => 'Username or email is already registered.'], 409);

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $initial = strtoupper(substr($fullName, 0, 1));
        $levelName = $role === 'coach' ? 'UEFA Certified Coach' : 'Level 1: First Touches';
        $insert = $conn->prepare("INSERT INTO users (full_name, username, email, password, position, avatar, role, level_name) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$insert) mobileRespond(false, ['error' => 'Could not create your account.'], 503);
        $insert->bind_param('ssssssss', $fullName, $username, $email, $hashedPassword, $position, $initial, $role, $levelName);
        if (!$insert->execute()) {
            $insert->close();
            mobileRespond(false, ['error' => 'Registration failed. Please try again.'], 409);
        }
        $userId = (int)$conn->insert_id;
        $insert->close();
    }

    $token = mobileIssueToken($conn, $userId);
    $safeUser = mobileSafeUser($conn, $userId);
    if (!$token || !$safeUser) mobileRespond(false, ['error' => 'Your account was created but sign-in could not be completed. Please sign in.'], 500);
    mobileRespond(true, ['token' => $token, 'user' => $safeUser]);
}

$user = mobileRequireUser($conn);
$userId = (int)$user['id'];
$tokenHash = $user['token_hash'];

switch ($action) {
    case 'me':
        mobileRespond(true, ['user' => mobileSafeUser($conn, $userId)]);

    case 'dashboard':
        mobileRespond(true, ['user' => mobileSafeUser($conn, $userId), 'dashboard' => mobileDashboard($conn, $user)]);

    case 'lessons':
        $stmt = $conn->prepare("SELECT l.id, l.title, l.category, l.difficulty, l.description, l.video_id, l.image_url, EXISTS(SELECT 1 FROM progress p WHERE p.user_id = ? AND p.lesson_id = l.id) AS completed FROM lessons l ORDER BY l.id ASC");
        if (!$stmt) mobileRespond(false, ['error' => 'Could not load training lessons.'], 503);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $lessons = [];
        while ($row = $result->fetch_assoc()) {
            $row['id'] = (int)$row['id'];
            $row['completed'] = (bool)$row['completed'];
            $row['unlocked'] = isDifficultyUnlocked($row['difficulty'], $user['unlocked_tier'] ?? 'Easy');
            $lessons[] = $row;
        }
        $stmt->close();
        mobileRespond(true, ['lessons' => $lessons]);

    case 'complete_lesson':
    case 'uncomplete_lesson':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mobileRespond(false, ['error' => 'Use POST for this action.'], 405);
        if ($user['role'] !== 'player') mobileRespond(false, ['error' => 'Only player accounts can update lesson progress.'], 403);
        $lessonId = (int)($body['lesson_id'] ?? 0);
        if ($lessonId < 1) mobileRespond(false, ['error' => 'Choose a valid lesson.'], 422);
        $metaStmt = $conn->prepare("SELECT difficulty FROM lessons WHERE id = ? LIMIT 1");
        $metaStmt->bind_param('i', $lessonId);
        $metaStmt->execute();
        $lesson = $metaStmt->get_result()->fetch_assoc();
        $metaStmt->close();
        if (!$lesson) mobileRespond(false, ['error' => 'Lesson not found.'], 404);
        if ($action === 'complete_lesson' && !isDifficultyUnlocked($lesson['difficulty'], $user['unlocked_tier'] ?? 'Easy')) {
            mobileRespond(false, ['error' => 'This lesson is locked. Complete the required training evidence first.'], 403);
        }
        $existsStmt = $conn->prepare("SELECT id FROM progress WHERE user_id = ? AND lesson_id = ? LIMIT 1");
        $existsStmt->bind_param('ii', $userId, $lessonId);
        $existsStmt->execute();
        $existing = $existsStmt->get_result()->fetch_assoc();
        $existsStmt->close();
        if ($action === 'complete_lesson' && !$existing) {
            $add = $conn->prepare("INSERT INTO progress (user_id, lesson_id, status) VALUES (?, ?, 'Completed')");
            $add->bind_param('ii', $userId, $lessonId);
            if (!$add->execute()) mobileRespond(false, ['error' => 'Could not save lesson progress.'], 500);
            $add->close();
            $award = $conn->prepare("UPDATE users SET xp = xp + 35 WHERE id = ?");
            $award->bind_param('i', $userId);
            $award->execute();
            $award->close();
        } elseif ($action === 'uncomplete_lesson' && $existing) {
            $remove = $conn->prepare("DELETE FROM progress WHERE user_id = ? AND lesson_id = ?");
            $remove->bind_param('ii', $userId, $lessonId);
            $remove->execute();
            $removed = $remove->affected_rows;
            $remove->close();
            if ($removed > 0) {
                $deduct = $conn->prepare("UPDATE users SET xp = GREATEST(0, xp - 35) WHERE id = ?");
                $deduct->bind_param('i', $userId);
                $deduct->execute();
                $deduct->close();
            }
        }
        $safeUser = mobileSafeUser($conn, $userId);
        mobileRespond(true, ['user' => $safeUser, 'dashboard' => mobileDashboard($conn, $safeUser)]);

    case 'update_profile':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mobileRespond(false, ['error' => 'Use POST for this action.'], 405);
        $ageText = trim((string)($body['age'] ?? ''));
        $age = $ageText === '' ? 0 : (int)$ageText;
        $phone = trim((string)($body['phone'] ?? ''));
        $address = trim((string)($body['address'] ?? ''));
        if ($ageText !== '' && ($age < 1 || $age > 120)) mobileRespond(false, ['error' => 'Enter an age between 1 and 120.'], 422);
        if (strlen($phone) > 50 || strlen($address) > 255) mobileRespond(false, ['error' => 'Phone or address is too long.'], 422);
        $stmt = $conn->prepare("UPDATE users SET age = NULLIF(?, 0), phone = NULLIF(?, ''), address = NULLIF(?, '') WHERE id = ?");
        if (!$stmt) mobileRespond(false, ['error' => 'Could not save profile.'], 503);
        $stmt->bind_param('issi', $age, $phone, $address, $userId);
        $ok = $stmt->execute();
        $stmt->close();
        if (!$ok) mobileRespond(false, ['error' => 'Could not save profile.'], 500);
        mobileRespond(true, ['user' => mobileSafeUser($conn, $userId)]);

    case 'change_password':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mobileRespond(false, ['error' => 'Use POST for this action.'], 405);
        $currentPassword = (string)($body['current_password'] ?? '');
        $newPassword = (string)($body['new_password'] ?? '');
        $passwordStmt = $conn->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
        $passwordStmt->bind_param('i', $userId);
        $passwordStmt->execute();
        $account = $passwordStmt->get_result()->fetch_assoc();
        $passwordStmt->close();
        if (!$account || !password_verify($currentPassword, $account['password'])) mobileRespond(false, ['error' => 'Current password is incorrect.'], 401);
        if (strlen($newPassword) < 8) mobileRespond(false, ['error' => 'New password must contain at least 8 characters.'], 422);
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param('si', $hash, $userId);
        $ok = $update->execute();
        $update->close();
        if (!$ok) mobileRespond(false, ['error' => 'Could not change password.'], 500);
        $revoke = $conn->prepare("DELETE FROM mobile_api_tokens WHERE user_id = ? AND token_hash <> ?");
        $revoke->bind_param('is', $userId, $tokenHash);
        $revoke->execute();
        $revoke->close();
        mobileRespond(true, ['message' => 'Password changed. Other mobile sessions have been signed out.']);

    case 'players':
        if (!in_array($user['role'], ['coach', 'admin'], true)) mobileRespond(false, ['error' => 'Coach access is required.'], 403);
        $result = $conn->query("SELECT u.id, u.full_name, u.username, u.avatar, u.profile_picture, u.position, u.jersey_number, u.xp, u.unlocked_tier, (SELECT COUNT(DISTINCT p.lesson_id) FROM progress p WHERE p.user_id = u.id) AS completed_lessons FROM users u WHERE u.role = 'player' ORDER BY u.full_name ASC LIMIT 200");
        $players = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $row['id'] = (int)$row['id'];
                $row['xp'] = (int)$row['xp'];
                $row['completed_lessons'] = (int)$row['completed_lessons'];
                $players[] = $row;
            }
        }
        mobileRespond(true, ['players' => $players]);

    case 'drills':
        $res = $conn->query("SELECT id, name, category, difficulty, time_est, reps, equipment, description, tips, video_id, image_url FROM drills ORDER BY id ASC");
        $drills = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $row['id'] = (int)$row['id'];
                $row['unlocked'] = isDifficultyUnlocked($row['difficulty'], $user['unlocked_tier'] ?? 'Easy');
                $drills[] = $row;
            }
        }
        mobileRespond(true, ['drills' => $drills]);

    case 'leaderboard':
        $res = $conn->query("
            SELECT u.id, u.full_name, u.username, u.avatar, u.profile_picture, u.position, u.jersey_number, u.xp, u.streak_days, u.unlocked_tier,
                   (SELECT COUNT(DISTINCT p.lesson_id) FROM progress p WHERE p.user_id = u.id) AS completed_lessons
            FROM users u
            WHERE u.role = 'player'
            ORDER BY u.xp DESC, completed_lessons DESC
            LIMIT 100
        ");
        $lb = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $row['id'] = (int)$row['id'];
                $row['xp'] = (int)$row['xp'];
                $row['streak_days'] = (int)$row['streak_days'];
                $row['jersey_number'] = (int)($row['jersey_number'] ?? 10);
                $row['completed_lessons'] = (int)$row['completed_lessons'];
                $lb[] = $row;
            }
        }
        mobileRespond(true, ['leaderboard' => $lb]);

    case 'chat_contacts':
        $stmtC = $conn->prepare("
            SELECT u.id, u.full_name, u.username, u.role, u.position, u.jersey_number, u.avatar, u.profile_picture,
                   (u.last_seen >= DATE_SUB(NOW(), INTERVAL 75 SECOND)) AS is_online
            FROM users u
            WHERE u.id != ?
            ORDER BY u.role = 'coach' DESC, u.full_name ASC
        ");
        $stmtC->bind_param('i', $userId);
        $stmtC->execute();
        $cRes = $stmtC->get_result();
        $contacts = [];
        while ($c = $cRes->fetch_assoc()) {
            $cId = (int)$c['id'];
            $stmtUnread = $conn->prepare("SELECT COUNT(*) as unread_cnt FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
            $stmtUnread->bind_param("ii", $cId, $userId);
            $stmtUnread->execute();
            $unread = (int)$stmtUnread->get_result()->fetch_assoc()['unread_cnt'];
            $stmtUnread->close();

            $stmtLast = $conn->prepare("SELECT message, created_at FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY id DESC LIMIT 1");
            $stmtLast->bind_param("iiii", $userId, $cId, $cId, $userId);
            $stmtLast->execute();
            $lastRow = $stmtLast->get_result()->fetch_assoc();
            $stmtLast->close();

            $contacts[] = [
                'id' => $cId,
                'name' => $c['full_name'],
                'username' => $c['username'],
                'role' => $c['role'],
                'position' => $c['position'] ?? 'Player',
                'jersey' => (int)($c['jersey_number'] ?? 10),
                'avatar' => $c['avatar'] ?: '⚽',
                'picture' => $c['profile_picture'],
                'is_online' => (bool)$c['is_online'],
                'unread' => $unread,
                'last_message' => $lastRow ? $lastRow['message'] : '',
                'last_time' => $lastRow ? date('g:i A', strtotime($lastRow['created_at'])) : ''
            ];
        }
        $stmtC->close();

        $gRes = $conn->query("
            SELECT g.id, g.name, g.description, g.avatar_emoji,
                   (SELECT COUNT(*) FROM chat_group_members WHERE group_id = g.id) AS member_count
            FROM chat_groups g
            ORDER BY g.id ASC
        ");
        $groups = [];
        if ($gRes) {
            while ($g = $gRes->fetch_assoc()) {
                $gId = (int)$g['id'];
                $stmtLastG = $conn->prepare("SELECT message, created_at FROM chat_group_messages WHERE group_id = ? ORDER BY id DESC LIMIT 1");
                $stmtLastG->bind_param("i", $gId);
                $stmtLastG->execute();
                $lastGRow = $stmtLastG->get_result()->fetch_assoc();
                $stmtLastG->close();

                $groups[] = [
                    'id' => $gId,
                    'name' => $g['name'],
                    'description' => $g['description'] ?? '',
                    'avatar_emoji' => $g['avatar_emoji'] ?: '⚽',
                    'member_count' => (int)$g['member_count'],
                    'last_message' => $lastGRow ? $lastGRow['message'] : '',
                    'last_time' => $lastGRow ? date('g:i A', strtotime($lastGRow['created_at'])) : ''
                ];
            }
        }
        mobileRespond(true, ['contacts' => $contacts, 'groups' => $groups]);

    case 'chat_messages':
        $withId = (int)($_GET['with_id'] ?? 0);
        $groupId = (int)($_GET['group_id'] ?? 0);
        $afterId = (int)($_GET['after_id'] ?? 0);

        if ($groupId > 0) {
            if ($afterId > 0) {
                $stmtM = $conn->prepare("
                    SELECT m.id, m.sender_id, m.message, m.created_at, u.full_name AS sender_name, u.avatar AS sender_avatar, u.profile_picture AS sender_picture, u.role AS sender_role
                    FROM chat_group_messages m
                    JOIN users u ON m.sender_id = u.id
                    WHERE m.group_id = ? AND m.id > ?
                    ORDER BY m.id ASC
                ");
                $stmtM->bind_param("ii", $groupId, $afterId);
            } else {
                $stmtM = $conn->prepare("
                    SELECT m.id, m.sender_id, m.message, m.created_at, u.full_name AS sender_name, u.avatar AS sender_avatar, u.profile_picture AS sender_picture, u.role AS sender_role
                    FROM chat_group_messages m
                    JOIN users u ON m.sender_id = u.id
                    WHERE m.group_id = ?
                    ORDER BY m.id ASC
                    LIMIT 200
                ");
                $stmtM->bind_param("i", $groupId);
            }
            $stmtM->execute();
            $mRes = $stmtM->get_result();
            $messages = [];
            while ($m = $mRes->fetch_assoc()) {
                $messages[] = [
                    'id' => (int)$m['id'],
                    'sender_id' => (int)$m['sender_id'],
                    'sender_name' => $m['sender_name'],
                    'sender_avatar' => $m['sender_avatar'] ?: '⚽',
                    'sender_picture' => $m['sender_picture'],
                    'sender_role' => $m['sender_role'],
                    'message' => $m['message'],
                    'is_me' => ((int)$m['sender_id'] === $userId),
                    'time' => date('g:i A', strtotime($m['created_at'])),
                    'date' => date('M j, Y', strtotime($m['created_at']))
                ];
            }
            $stmtM->close();
            mobileRespond(true, ['messages' => $messages]);
        } elseif ($withId > 0) {
            $stmtRead = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
            $stmtRead->bind_param("ii", $withId, $userId);
            $stmtRead->execute();
            $stmtRead->close();

            if ($afterId > 0) {
                $stmtM = $conn->prepare("
                    SELECT id, sender_id, receiver_id, message, created_at
                    FROM messages
                    WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND id > ?
                    ORDER BY id ASC
                ");
                $stmtM->bind_param("iiiii", $userId, $withId, $withId, $userId, $afterId);
            } else {
                $stmtM = $conn->prepare("
                    SELECT id, sender_id, receiver_id, message, created_at
                    FROM messages
                    WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
                    ORDER BY id ASC
                    LIMIT 200
                ");
                $stmtM->bind_param("iiii", $userId, $withId, $withId, $userId);
            }
            $stmtM->execute();
            $mRes = $stmtM->get_result();
            $messages = [];
            while ($m = $mRes->fetch_assoc()) {
                $messages[] = [
                    'id' => (int)$m['id'],
                    'sender_id' => (int)$m['sender_id'],
                    'message' => $m['message'],
                    'is_me' => ((int)$m['sender_id'] === $userId),
                    'time' => date('g:i A', strtotime($m['created_at'])),
                    'date' => date('M j, Y', strtotime($m['created_at']))
                ];
            }
            $stmtM->close();
            mobileRespond(true, ['messages' => $messages]);
        } else {
            mobileRespond(false, ['error' => 'Specify target recipient.'], 422);
        }

    case 'chat_send':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mobileRespond(false, ['error' => 'Use POST for this action.'], 405);
        $text = trim((string)($body['message'] ?? ''));
        $withId = (int)($body['with_id'] ?? 0);
        $groupId = (int)($body['group_id'] ?? 0);
        if ($text === '') mobileRespond(false, ['error' => 'Message cannot be empty.'], 422);

        if ($groupId > 0) {
            $stmtS = $conn->prepare("INSERT INTO chat_group_messages (group_id, sender_id, message, created_at) VALUES (?, ?, ?, NOW())");
            $stmtS->bind_param("iis", $groupId, $userId, $text);
            $stmtS->execute();
            $newId = $conn->insert_id;
            $stmtS->close();
            mobileRespond(true, ['message_id' => $newId]);
        } elseif ($withId > 0) {
            $stmtS = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())");
            $stmtS->bind_param("iis", $userId, $withId, $text);
            $stmtS->execute();
            $newId = $conn->insert_id;
            $stmtS->close();
            mobileRespond(true, ['message_id' => $newId]);
        } else {
            mobileRespond(false, ['error' => 'Specify target recipient.'], 422);
        }

    case 'logout':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') mobileRespond(false, ['error' => 'Use POST for this action.'], 405);
        $stmt = $conn->prepare("DELETE FROM mobile_api_tokens WHERE token_hash = ?");
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $stmt->close();
        mobileRespond(true, ['message' => 'Signed out.']);

    default:
        mobileRespond(false, ['error' => 'Unknown mobile API action.'], 404);
}
