<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tier_helper.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];

$lessonId = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);
$action = isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : 'toggle');
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($lessonId <= 0) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid lesson ID']);
        exit();
    }
    header("Location: index.php");
    exit();
}

// Check if lesson is unlocked for this player
$stmtDiff = $conn->prepare("SELECT difficulty FROM lessons WHERE id = ?");
$stmtDiff->bind_param("i", $lessonId);
$stmtDiff->execute();
$lessonMeta = $stmtDiff->get_result()->fetch_assoc();
if ($lessonMeta && !isDifficultyUnlocked($lessonMeta['difficulty'], $user['unlocked_tier'] ?? 'Easy')) {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'This lesson requires ' . $lessonMeta['difficulty'] . ' tier. Submit training evidence to unlock.'
        ]);
        exit();
    }
    header("Location: lessons.php");
    exit();
}

// Check current progress status for this user & lesson
$stmt = $conn->prepare("SELECT id FROM progress WHERE user_id = ? AND lesson_id = ?");
$stmt->bind_param("ii", $userId, $lessonId);
$stmt->execute();
$res = $stmt->get_result();
$existing = $res->fetch_assoc();

$completedNow = false;

if ($existing) {
    if ($action === 'uncomplete' || $action === 'toggle') {
        // Remove completion
        if ($conn) {
            $del = $conn->prepare("DELETE FROM progress WHERE id = ?");
            if ($del) {
                $del->bind_param("i", $existing['id']);
                $del->execute();
            }
            $upd = $conn->prepare("UPDATE users SET xp = GREATEST(0, xp - 35) WHERE id = ?");
            if ($upd) {
                $upd->bind_param("i", $userId);
                $upd->execute();
            }
        }
        $completedNow = false;
    } else {
        $completedNow = true;
    }
} else {
    // Add completion
    if ($conn) {
        $ins = $conn->prepare("INSERT INTO progress (user_id, lesson_id, status) VALUES (?, ?, 'Completed')");
        if ($ins) {
            $ins->bind_param("ii", $userId, $lessonId);
            $ins->execute();
        }
        $upd = $conn->prepare("UPDATE users SET xp = xp + 35 WHERE id = ?");
        if ($upd) {
            $upd->bind_param("i", $userId);
            $upd->execute();
        }
    }
    $completedNow = true;
}

// Sync XP and progress to Cloud Firestore
global $firestore;
if (isset($firestore)) {
    $progId = "{$userId}_{$lessonId}";
    if ($completedNow) {
        $firestore->setDocument('progress', $progId, [
            'user_id' => $userId,
            'lesson_id' => $lessonId,
            'status' => 'Completed',
            'completed_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        $firestore->deleteDocument('progress', $progId);
    }
    $userDoc = $firestore->getDocument('users', (string)$userId);
    if ($userDoc['code'] === 200 && isset($userDoc['data']['fields'])) {
        $xpField = $userDoc['data']['fields']['xp'] ?? null;
        $curXp = (int)($xpField['integerValue'] ?? ($xpField['stringValue'] ?? 0));
        $newXp = $completedNow ? ($curXp + 35) : max(0, $curXp - 35);
        $firestore->setDocument('users', (string)$userId, ['xp' => $newXp]);
    }
}

// Calculate updated progress percentage for this user
$totalLessons = 18;
$doneCount = 0;
$percentage = 0;

if ($conn) {
    $totRes = @$conn->query("SELECT COUNT(*) as tot FROM lessons");
    if ($totRes && $row = $totRes->fetch_assoc()) {
        $totalLessons = max(1, (int)$row['tot']);
    }

    $doneStmt = @$conn->prepare("SELECT COUNT(*) as done FROM progress WHERE user_id = ?");
    if ($doneStmt) {
        $doneStmt->bind_param("i", $userId);
        $doneStmt->execute();
        $doneCount = (int)$doneStmt->get_result()->fetch_assoc()['done'];
        $doneStmt->close();
    }
    $percentage = round(($doneCount / $totalLessons) * 100);
}

if ($isAjax) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'completed' => $completedNow,
        'doneCount' => $doneCount,
        'totalLessons' => $totalLessons,
        'percentage' => $percentage
    ]);
    exit();
}

$referer = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
header("Location: " . $referer);
exit();

