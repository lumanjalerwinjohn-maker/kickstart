<?php
/**
 * Kickstart Football Academy - Firebase Cloud Firestore Full Database Sync Utility
 * Synchronizes all MySQL tables to Cloud Firestore collections with proper data types.
 */

$isCli = (php_sapi_name() === 'cli');

if (!$isCli && session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/firebase_web_config.php';

$config = @include __DIR__ . '/firebase_web_config.php';
if (!is_array($config)) {
    $config = [
        'apiKey' => 'AIzaSyDhX4GHkuch6oc9CLEZccLshelKyshAUM8',
        'projectId' => 'kickstart-9a0c5'
    ];
}

$apiKey = $config['apiKey'] ?? '';
$projectId = $config['projectId'] ?? '';

if (empty($apiKey) || empty($projectId)) {
    $msg = "Error: Firebase configuration missing in firebase_web_config.php";
    if ($isCli) {
        fwrite(STDERR, $msg . PHP_EOL);
        exit(1);
    } else {
        die("<h1>$msg</h1>");
    }
}

if (!$conn) {
    $dbMsg = "Database Connection Error: Could not connect to MySQL. Please verify MySQL service is running in XAMPP.";
    if ($isCli) {
        echo "=== Kickstart Firebase Cloud Firestore Sync ===" . PHP_EOL;
        echo $dbMsg . PHP_EOL;
        exit(1);
    }
}

/**
 * Format PHP value into Firestore REST API value object
 */
function toFirestoreField($val) {
    if (is_null($val)) {
        return ['nullValue' => null];
    }
    if (is_bool($val)) {
        return ['booleanValue' => $val];
    }
    if (is_int($val) || (is_string($val) && ctype_digit($val) && strlen($val) < 15 && $val[0] !== '0')) {
        return ['integerValue' => (string)$val];
    }
    if (is_float($val) || (is_numeric($val) && strpos((string)$val, '.') !== false)) {
        return ['doubleValue' => (float)$val];
    }
    return ['stringValue' => (string)$val];
}

/**
 * Upload single document to Firestore
 */
function uploadToFirestore($projectId, $apiKey, $collection, $docId, array $row) {
    $fields = [];
    foreach ($row as $col => $val) {
        $fields[$col] = toFirestoreField($val);
    }
    $body = json_encode(['fields' => $fields]);
    $url = "https://firestore.googleapis.com/v1/projects/{$projectId}/databases/(default)/documents/{$collection}/{$docId}?key={$apiKey}";

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($body)
    ]);

    $res = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    return [
        'success' => ($httpCode >= 200 && $httpCode < 300),
        'code'    => $httpCode,
        'error'   => $err
    ];
}

$action = $_GET['action'] ?? ($isCli ? 'sync' : '');

$syncResults = [];
$totalSynced = 0;
$totalErrors = 0;

if ($action === 'sync') {
    // 1. Sync Users
    $userRows = @$conn->query("SELECT id, username, email, full_name, position, preferred_foot, jersey_number, avatar, profile_picture, bio, age, phone, address, xp, streak_days, level_name, role, unlocked_tier, created_at, last_seen FROM users");
    $uCount = 0;
    if ($userRows) {
        while ($u = $userRows->fetch_assoc()) {
            $res = uploadToFirestore($projectId, $apiKey, 'users', (string)$u['id'], $u);
            if ($res['success']) {
                $uCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['users'] = $uCount;

    // 2. Sync Lessons
    $lessonRows = @$conn->query("SELECT * FROM lessons");
    $lCount = 0;
    if ($lessonRows) {
        while ($l = $lessonRows->fetch_assoc()) {
            $res = uploadToFirestore($projectId, $apiKey, 'lessons', (string)$l['id'], $l);
            if ($res['success']) {
                $lCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['lessons'] = $lCount;

    // 3. Sync Drills
    $drillRows = @$conn->query("SELECT * FROM drills");
    $dCount = 0;
    if ($drillRows) {
        while ($d = $drillRows->fetch_assoc()) {
            $res = uploadToFirestore($projectId, $apiKey, 'drills', (string)$d['id'], $d);
            if ($res['success']) {
                $dCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['drills'] = $dCount;

    // 4. Sync Chat Groups
    $grpRows = @$conn->query("SELECT * FROM chat_groups");
    $gCount = 0;
    if ($grpRows) {
        while ($g = $grpRows->fetch_assoc()) {
            $res = uploadToFirestore($projectId, $apiKey, 'chat_groups', (string)$g['id'], $g);
            if ($res['success']) {
                $gCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['chat_groups'] = $gCount;

    // 5. Sync Chat Group Members
    $memRows = @$conn->query("SELECT * FROM chat_group_members");
    $mCount = 0;
    if ($memRows) {
        while ($m = $memRows->fetch_assoc()) {
            $docId = $m['group_id'] . '_' . $m['user_id'];
            $res = uploadToFirestore($projectId, $apiKey, 'chat_group_members', $docId, $m);
            if ($res['success']) {
                $mCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['chat_group_members'] = $mCount;

    // 6. Sync Direct Messages
    $msgRows = @$conn->query("SELECT * FROM messages ORDER BY id DESC LIMIT 500");
    $dmCount = 0;
    if ($msgRows) {
        while ($msg = $msgRows->fetch_assoc()) {
            $res = uploadToFirestore($projectId, $apiKey, 'messages', (string)$msg['id'], $msg);
            if ($res['success']) {
                $dmCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['messages'] = $dmCount;

    // 7. Sync Group Messages
    $gmsgRows = @$conn->query("SELECT * FROM chat_group_messages ORDER BY id DESC LIMIT 500");
    $gmCount = 0;
    if ($gmsgRows) {
        while ($gm = $gmsgRows->fetch_assoc()) {
            $res = uploadToFirestore($projectId, $apiKey, 'chat_group_messages', (string)$gm['id'], $gm);
            if ($res['success']) {
                $gmCount++;
                $totalSynced++;
            } else {
                $totalErrors++;
            }
        }
    }
    $syncResults['chat_group_messages'] = $gmCount;
}

if ($isCli) {
    echo "=== Kickstart Firebase Cloud Firestore Sync ===" . PHP_EOL;
    echo "Project ID: {$projectId}" . PHP_EOL;
    foreach ($syncResults as $coll => $cnt) {
        echo "- {$coll}: {$cnt} synced" . PHP_EOL;
    }
    echo "Total Synced: {$totalSynced} | Errors: {$totalErrors}" . PHP_EOL;
    exit(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firebase Sync Utility — Kickstart Academy</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #071510;
            --card: rgba(14, 33, 26, 0.85);
            --green: #b8ff65;
            --border: rgba(223, 255, 235, 0.15);
            --text: #f5fff8;
            --text-muted: #8fa89b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .container {
            max-width: 650px;
            width: 100%;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 32px;
            backdrop-filter: blur(14px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }
        .header {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }
        .logo {
            width: 48px;
            height: 48px;
            background: var(--green);
            color: var(--bg);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 800;
            font-family: 'Outfit', sans-serif;
        }
        h1 {
            font-family: 'Outfit', sans-serif;
            font-size: 22px;
            font-weight: 800;
        }
        .meta {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        .results-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin: 20px 0;
        }
        .result-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 14px;
        }
        .result-title {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
        }
        .result-count {
            font-family: 'Outfit', sans-serif;
            font-size: 24px;
            font-weight: 800;
            color: var(--green);
            margin-top: 4px;
        }
        .btn-sync {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 14px;
            background: var(--green);
            color: var(--bg);
            font-weight: 800;
            font-size: 15px;
            border-radius: 12px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-sync:hover {
            filter: brightness(1.1);
            transform: translateY(-2px);
        }
        .nav-back {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }
        .nav-back:hover { color: var(--green); }
        .alert-success {
            background: rgba(184, 255, 101, 0.12);
            border: 1px solid rgba(184, 255, 101, 0.3);
            color: var(--green);
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="logo">⚡</div>
        <div>
            <h1>Firebase Cloud Firestore Sync</h1>
            <div class="meta">Project: <strong><?= htmlspecialchars($projectId) ?></strong></div>
        </div>
    </div>

    <?php if (!$conn): ?>
        <div style="background:rgba(239, 68, 68, 0.15); border:1px solid rgba(239, 68, 68, 0.35); color:#fca5a5; padding:14px; border-radius:12px; margin-bottom:20px; font-size:14px;">
            ⚠️ MySQL is currently not reachable. Please ensure the MySQL module in the XAMPP Control Panel is started before initiating synchronization.
        </div>
    <?php elseif ($action === 'sync'): ?>
        <div class="alert-success">
            ✓ Synchronization Complete! Synced <?= (int)$totalSynced ?> documents to Cloud Firestore.
            <?php if ($totalErrors > 0): ?>
                <span style="color:#f87171;">(<?= (int)$totalErrors ?> errors / skipped)</span>
            <?php endif; ?>
        </div>

        <div class="results-grid">
            <?php foreach ($syncResults as $coll => $count): ?>
                <div class="result-card">
                    <div class="result-title"><?= htmlspecialchars($coll) ?></div>
                    <div class="result-count"><?= (int)$count ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p style="font-size:14px; color:var(--text-muted); line-height:1.6; margin-bottom:24px;">
            This utility synchronizes your local MySQL database (users, lessons, drills, chat groups, messages) directly to Google Cloud Firestore via REST API.
        </p>
    <?php endif; ?>

    <a href="sync_to_firestore.php?action=sync" class="btn-sync">
        ⚽ <?= $action === 'sync' ? 'Sync Again' : 'Start Full Sync to Firestore' ?>
    </a>

    <a href="index.php" class="nav-back">← Back to Kickstart Dashboard</a>
</div>

</body>
</html>
