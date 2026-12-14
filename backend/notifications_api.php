<?php
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && !defined('KICKSTART_PASSIVE_POLL')) {
    define('KICKSTART_PASSIVE_POLL', true);
}
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications_helper.php';

$user = getCurrentUser($conn);
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if (!$conn) {
    http_response_code(503);
    echo json_encode(['success' => false, 'error' => 'Database unavailable']);
    exit();
}

ensureNotificationsSchema($conn);

$userId = (int)$user['id'];
$userRole = (string)($user['role'] ?? 'player');
$isCoachOrAdmin = in_array($userRole, ['coach', 'admin'], true);

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
if ($action === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true);
    if (is_array($json) && isset($json['action'])) {
        $action = (string)$json['action'];
        $_POST = array_merge($_POST, $json);
    }
}

if ($action === 'poll') {
    $unreadCount = 0;
    $stmtCnt = @$conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0");
    if ($stmtCnt) {
        $stmtCnt->bind_param("i", $userId);
        $stmtCnt->execute();
        $row = $stmtCnt->get_result()->fetch_assoc();
        $unreadCount = (int)($row['cnt'] ?? 0);
        $stmtCnt->close();
    }

    $pendingRequestsCount = 0;
    if ($isCoachOrAdmin) {
        $resPending = @$conn->query("SELECT COUNT(*) AS cnt FROM level_requests WHERE status = 'pending'");
        if ($resPending) {
            $pendingRow = $resPending->fetch_assoc();
            $pendingRequestsCount = (int)($pendingRow['cnt'] ?? 0);
        }
    }

    $items = [];
    $stmtList = @$conn->prepare("SELECT id, type, title, message, link, related_id, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 15");
    if ($stmtList) {
        $stmtList->bind_param("i", $userId);
        $stmtList->execute();
        $resList = $stmtList->get_result();
        while ($n = $resList->fetch_assoc()) {
            $items[] = [
                'id' => (int)$n['id'],
                'type' => (string)$n['type'],
                'title' => (string)$n['title'],
                'message' => (string)$n['message'],
                'link' => (string)$n['link'],
                'related_id' => $n['related_id'] !== null ? (int)$n['related_id'] : null,
                'is_read' => (int)$n['is_read'] === 1,
                'created_at' => (string)$n['created_at'],
            ];
        }
        $stmtList->close();
    }

    echo json_encode([
        'success' => true,
        'unread_count' => $unreadCount,
        'pending_requests_count' => $pendingRequestsCount,
        'notifications' => $items,
    ]);
    exit();
}

if ($action === 'mark_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $notifId = (int)($_POST['id'] ?? 0);
    if ($notifId > 0) {
        $stmt = @$conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        if ($stmt) {
            $stmt->bind_param("ii", $notifId, $userId);
            $stmt->execute();
            $stmt->close();
        }
    }
    echo json_encode(['success' => true]);
    exit();
}

if ($action === 'mark_all_read' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = @$conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->close();
    }
    echo json_encode(['success' => true]);
    exit();
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action']);
