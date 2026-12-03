<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];

// Coaches do not have lessons
if ($user['role'] === 'coach' || $user['role'] === 'admin') {
    header('Location: coach.php');
    exit();
}

$userTier   = $user['unlocked_tier'] ?? 'Easy';
$userXp     = (int)($user['xp'] ?? 0);
$nextTier   = getNextTierToUnlock($userTier);
$nextTierXp = $nextTier ? getTierRequiredXp($nextTier) : 0;
$pendingReq = getPendingLevelRequest($conn, $userId);
$rejectedReq = getLatestRejectedRequest($conn, $userId);

$saveMsg = '';
$errMsg  = '';

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
   HANDLE TRAINING EVIDENCE SUBMISSION
â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_evidence'])) {
    $targetTier = trim($_POST['target_tier'] ?? '');
    $targetRank = getTierRank($targetTier);
    $userRank   = getTierRank($userTier);
    $reqXp      = getTierRequiredXp($targetTier);
    $playerNote = trim($_POST['player_note'] ?? '');

    if ($targetRank <= $userRank) {
        $errMsg = "You have already unlocked the " . htmlspecialchars($targetTier) . " tier!";
    } elseif ($userXp < $reqXp) {
        $errMsg = "You need at least {$reqXp} XP to request " . htmlspecialchars($targetTier) . " (You currently have {$userXp} XP).";
    } elseif ($pendingReq) {
        $errMsg = "You already have a pending assessment request awaiting coach review.";
    } elseif (!isset($_FILES['evidence_file']) || $_FILES['evidence_file']['error'] !== UPLOAD_ERR_OK) {
        $errMsg = "Please select a training picture or short video as evidence.";
    } else {
        $uploadRes = processEvidenceUpload($_FILES['evidence_file']);
        if (!$uploadRes['success']) {
            $errMsg = $uploadRes['error'];
        } elseif (!$conn) {
            $errMsg = "Database connection unavailable. Please try again later.";
        } else {
            $stmtSub = @$conn->prepare("INSERT INTO level_requests (user_id, requested_level, status, evidence_file, evidence_type, player_note) VALUES (?, ?, 'pending', ?, ?, ?)");
            $stmtSub->bind_param("issss", $userId, $targetTier, $uploadRes['filename'], $uploadRes['type'], $playerNote);
            if ($stmtSub->execute()) {
                $saveMsg = "Training evidence submitted for {$targetTier} tier! Your coach will review your footage and verify your reps.";
                $pendingReq = getPendingLevelRequest($conn, $userId);
            } else {
                $errMsg = "Could not record assessment request. Please try again.";
            }
        }
    }
}

$catFilter  = $_GET['category'] ?? 'All';
$diffFilter = $_GET['difficulty'] ?? 'All';

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
   TIME & VIDEO CONFIGURATION
â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$timeMap = [
    1 => "5 min", 2 => "7 min", 3 => "6 min", 4 => "8 min", 5 => "10 min",
    6 => "12 min", 7 => "10 min", 8 => "8 min", 9 => "9 min", 10 => "11 min",
    11 => "12 min", 12 => "15 min", 13 => "14 min", 14 => "16 min", 15 => "18 min", 16 => "20 min",
    17 => "10 min", 18 => "12 min"
];

$videoMap = [
    1  => "yk5Gku_Ojas?start=28&end=115",
    2  => "wSy5GvMTVvk?start=20&end=110",
    3  => "lDtl9gjFvj0?start=45&end=165",
    4  => "naEccnjzLxM?start=25&end=120",
    5  => "hZx_ZjzhqBE?start=38&end=150",
    6  => "y1UJrlWu7J8?start=30&end=140",
    7  => "enYvjqmanY4?start=22&end=110",
    8  => "J4ELj1nqdHQ?start=35&end=155",
    9  => "CIVceNlkh4A?start=40&end=165",
    10 => "a5voToLyoMI?start=35&end=145",
    11 => "nvajn6BYJog?start=42&end=170",
    12 => "gcS2Ng71B3o?start=35&end=160",
    13 => "KMQWMccF83U?start=25&end=180",
    14 => "1_D_U-T8b_M?start=32&end=145",
    15 => "EW4N16-0obw?start=45&end=175",
    16 => "ENgKv5KvV1o?start=30&end=160",
    17 => "naEccnjzLxM?start=25&end=120",
    18 => "LHSJbFE43Xg?start=25&end=135"
];

$equipmentMap = [
    1  => "1 Football, 2-4 Cones, Partner or Wall",
    2  => "1 Football, Training Partner or Rebounder",
    3  => "1-2 Footballs, 4 Cones, Open Pitch",
    4  => "1 Football, 6-8 Cones, Flat Surface",
    5  => "1 Football, 4 Cones, Speed Markers",
    6  => "1 Football, 2 Cones or Marker Dummy",
    7  => "1 Football, Rebound Wall or Partner",
    8  => "1 Football, 4 Cones (Square Box), Partner",
    9  => "1 Football, Training Partner (or Self-Toss)",
    10 => "4 Cones (Channel), Training Partner",
    11 => "2-4 Footballs, 6 Cones, Goal / Target Box",
    12 => "2-5 Footballs, Goal, 2 Cones",
    13 => "8 Cones (Grid), 1 Football, 2+ Partners",
    14 => "1 Football, 3 Cones, Flat Pitch",
    15 => "2-4 Footballs, 6 Cones, Open Pitch",
    16 => "4-6 Footballs, Goal, 4 Cones, Defender/GK",
    17 => "5 Water Bottles (1m gaps), Chalk Ladder (40x40cm), 1 Ball",
    18 => "Solid Wall (3m distance), Chalk/Tape Target (60x30cm), 1 Ball"
];

/* â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€
   QUERY LESSONS
â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ */
$whereClauses = [];
$params = [$userId];
$types = "i";

if ($catFilter !== 'All') {
    $whereClauses[] = "l.category = ?";
    $params[] = $catFilter;
    $types .= "s";
}

if ($diffFilter !== 'All') {
    $whereClauses[] = "l.difficulty = ?";
    $params[] = $diffFilter;
    $types .= "s";
}

$whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

$lessons = [];
$completedCount = 0;

if ($conn) {
    $stmtL = @$conn->prepare("
        SELECT l.*,
               CASE WHEN p.id IS NOT NULL THEN 1 ELSE 0 END AS done
        FROM lessons l
        LEFT JOIN progress p ON l.id = p.lesson_id AND p.user_id = ?
        {$whereSql}
        ORDER BY FIELD(l.difficulty, 'Easy', 'Medium', 'Hard', 'Very Hard'), l.id
    ");

    if ($stmtL) {
        if (count($params) > 1) {
            $stmtL->bind_param($types, ...$params);
        } else {
            $stmtL->bind_param("i", $userId);
        }
        $stmtL->execute();
        $res = $stmtL->get_result();
        while ($r = $res->fetch_assoc()) {
            $imgNum = (($r['id'] - 1) % 3) + 1;
            $r['img']       = "images/lesson" . $imgNum . ".jpg";
            $r['time']      = $timeMap[$r['id']] ?? "8 min";
            $r['video']     = $r['video_id'] ?: ($videoMap[$r['id']] ?? "");
            $r['equipment'] = !empty($r['equipment']) ? $r['equipment'] : ($equipmentMap[$r['id']] ?? "1 Football, Flat Pitch");

            if ($r['done']) {
                $completedCount++;
            }
            $lessons[] = $r;
        }
    }
}

// Cloud Firestore Fallback if MySQL is unavailable
if (empty($lessons) && isset($firestore)) {
    $fLessons = $firestore->getAllLessons();
    foreach ($fLessons as $r) {
        if ($catFilter !== 'All' && ($r['category'] ?? '') !== $catFilter) continue;
        if ($diffFilter !== 'All' && ($r['difficulty'] ?? '') !== $diffFilter) continue;
        $id = (int)($r['id'] ?? 1);
        $imgNum = (($id - 1) % 3) + 1;
        $r['img'] = "images/lesson" . $imgNum . ".jpg";
        $r['time'] = $timeMap[$id] ?? "8 min";
        $r['video'] = ($r['video_id'] ?? '') ?: ($videoMap[$id] ?? "");
        $r['equipment'] = !empty($r['equipment']) ? $r['equipment'] : ($equipmentMap[$id] ?? "1 Football, Flat Pitch");
        $r['done'] = 0;
        $lessons[] = $r;
    }
}

$totalLessons = count($lessons);

$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beginner Football Lessons — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .ftab {
            padding: 8px 18px;
            border-radius: 20px;
            font-size: 13.5px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: var(--text-light);
            text-decoration: none;
            transition: all .2s;
        }
        .ftab:hover {
            background: rgba(184, 255, 101, 0.1);
            color: var(--green);
        }
        .ftab.active {
            background: var(--green);
            color: #071510;
            border-color: var(--green);
            box-shadow: 0 4px 14px rgba(184, 255, 101, 0.25);
        }

        /* Tier Status Banner */
        .tier-status-banner {
            background: radial-gradient(circle at 10% 20%, rgba(184, 255, 101, 0.16), transparent 60%),
                        linear-gradient(135deg, rgba(20, 52, 38, 0.8), rgba(8, 24, 18, 0.9));
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 22px 26px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            backdrop-filter: blur(18px);
            box-shadow: 0 14px 40px rgba(0,0,0,0.3);
        }
        .tier-meta {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .tier-badge-current {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 800;
            color: var(--green);
            background: rgba(184, 255, 101, 0.15);
            border: 1px solid rgba(184, 255, 101, 0.35);
            padding: 4px 12px;
            border-radius: 14px;
            width: fit-content;
        }
        .tier-pill-row {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 6px;
        }
        .tier-pill {
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .tier-pill.unlocked {
            background: rgba(184, 255, 101, 0.15);
            color: var(--green);
            border: 1px solid rgba(184, 255, 101, 0.3);
        }
        .tier-pill.locked {
            background: rgba(255, 255, 255, 0.04);
            color: var(--text-muted);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .btn-submit-evidence {
            background: var(--green);
            color: #071510;
            font-size: 13.5px;
            font-weight: 800;
            padding: 11px 22px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 6px 20px rgba(184, 255, 101, 0.25);
            transition: transform .15s, box-shadow .15s;
            text-decoration: none;
        }
        .btn-submit-evidence:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(184, 255, 101, 0.35);
        }

        .alert-ok {
            background: rgba(46, 158, 91, 0.2);
            border: 1px solid rgba(46, 158, 91, 0.5);
            color: #6ee7b7;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .search-wrap {
            position: relative;
            margin-bottom: 24px;
        }
        .search-wrap svg {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            fill: none;
            stroke: var(--text-muted);
            stroke-width: 2;
        }
        .search-input {
            width: 100%;
            height: 48px;
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 0 16px 0 46px;
            font-size: 14px;
            outline: none;
            background: rgba(255, 255, 255, 0.04);
            color: #fff;
            transition: border-color .2s;
        }
        .search-input:focus {
            border-color: var(--green);
        }

        .lessons-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }
        .lcard {
            background: rgba(14, 33, 26, 0.7);
            border: 1px solid var(--border);
            border-radius: 18px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform .2s, box-shadow .2s;
            backdrop-filter: blur(14px);
        }
        .lcard:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            border-color: rgba(184, 255, 101, 0.35);
        }
        .lcard-img-wrap {
            position: relative;
            width: 100%;
            height: 150px;
        }
        .lcard-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .lcard-lock-overlay {
            position: absolute;
            inset: 0;
            background: rgba(6, 21, 16, 0.78);
            backdrop-filter: blur(3px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: #fff;
            padding: 12px;
            text-align: center;
        }
        .lock-chip {
            background: rgba(239, 68, 68, 0.25);
            border: 1px solid rgba(239, 68, 68, 0.6);
            color: #fca5a5;
            font-size: 11px;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 12px;
            letter-spacing: 0.5px;
        }
        .lcard-body {
            padding: 16px 18px 18px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .cat-chip {
            display: inline-block;
            background: rgba(184, 255, 101, 0.12);
            color: var(--green);
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 12px;
            margin-bottom: 8px;
            align-self: flex-start;
        }
        .lcard-title {
            font-size: 16px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 8px;
            min-height: 44px;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .lcard-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 12px;
            min-height: 58px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .lcard-equip {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            color: #a7f3d0;
            background: rgba(20, 184, 166, 0.1);
            border: 1px solid rgba(20, 184, 166, 0.25);
            border-radius: 8px;
            padding: 6px 10px;
            margin-bottom: 14px;
            min-height: 38px;
        }
        .lcard-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 14px;
            margin-top: auto;
        }
        .btn-learn {
            background: var(--green);
            color: #071510;
            border: none;
            font-size: 12.5px;
            font-weight: 800;
            padding: 8px 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: opacity .15s;
        }
        .btn-learn:hover {
            opacity: 0.9;
        }
        .btn-unlock-tier {
            background: rgba(184, 255, 101, 0.15);
            color: var(--green);
            border: 1px solid var(--green);
            font-size: 12px;
            font-weight: 800;
            padding: 8px 14px;
            border-radius: 10px;
            cursor: pointer;
            transition: all .15s;
            text-align: center;
            width: 100%;
        }
        .btn-unlock-tier:hover {
            background: var(--green);
            color: #071510;
        }
        .btn-locked {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-muted);
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 11.5px;
            font-weight: 700;
            padding: 8px 12px;
            border-radius: 10px;
            cursor: not-allowed;
            width: 100%;
            text-align: center;
        }
        .btn-locked-pending {
            background: rgba(245, 158, 11, 0.15);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.35);
            font-size: 11.5px;
            font-weight: 700;
            padding: 8px 12px;
            border-radius: 10px;
            cursor: not-allowed;
            width: 100%;
            text-align: center;
        }
        .mark-done-toggle {
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: color .15s;
        }
        .mark-done-toggle.is-done {
            color: var(--green);
        }
        .mark-done-toggle.not-done {
            color: var(--text-muted);
        }
        .mark-done-toggle:hover {
            color: #fff;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'lessons';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;">
                📚 Football Lessons Curriculum
            </span>

            <div class="topbar-user topbar-user-static">
                <div class="topbar-avatar">
                    <?php if ($profilePicSrc): ?>
                        <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($user['full_name']) ?>">
                    <?php else: ?>
                        <span><?= htmlspecialchars($user['avatar'] ?: 'M') ?></span>
                    <?php endif; ?>
                </div>
                <span class="topbar-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></span>
            </div>
        </header>

        <div class="content">

            <?php if ($saveMsg): ?><div class="alert-ok">✓ <?= htmlspecialchars($saveMsg) ?></div><?php endif; ?>
            <?php if ($errMsg): ?><div class="alert-err">⚠ <?= htmlspecialchars($errMsg) ?></div><?php endif; ?>

            <!-- Tier Status & Assessment Banner -->
            <div class="tier-status-banner">
                <div class="tier-meta">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <span class="tier-badge-current">
                            🏆 Current Tier: <?= htmlspecialchars($userTier) ?>
                        </span>
                        <span style="font-size:13px;font-weight:700;color:#fff;">
                            ⭐ <?= $userXp ?> Player XP
                        </span>
                    </div>

                    <div class="tier-pill-row">
                        <span class="tier-pill unlocked">🥉 Easy &bull; 0 XP (Unlocked)</span>
                        <span class="tier-pill <?= isDifficultyUnlocked('Medium', $userTier) ? 'unlocked' : 'locked' ?>">
                            <?= isDifficultyUnlocked('Medium', $userTier) ? '✓' : '🔒' ?> Medium &bull; 150 XP
                        </span>
                        <span class="tier-pill <?= isDifficultyUnlocked('Hard', $userTier) ? 'unlocked' : 'locked' ?>">
                            <?= isDifficultyUnlocked('Hard', $userTier) ? '✓' : '🔒' ?> Hard &bull; 350 XP
                        </span>
                        <span class="tier-pill <?= isDifficultyUnlocked('Very Hard', $userTier) ? 'unlocked' : 'locked' ?>">
                            <?= isDifficultyUnlocked('Very Hard', $userTier) ? '✓' : '🔒' ?> Very Hard &bull; 600 XP
                        </span>
                    </div>

                    <?php if ($pendingReq): ?>
                        <div style="font-size:13px;color:#fcd34d;margin-top:6px;display:flex;align-items:center;gap:6px;">
                            <span>⏳</span>
                            <span>Assessment request for <strong><?= htmlspecialchars($pendingReq['requested_level']) ?></strong> is pending Coach approval. Training <?= htmlspecialchars($pendingReq['evidence_type']) ?> submitted!</span>
                        </div>
                    <?php elseif ($nextTier && $userXp >= $nextTierXp): ?>
                        <div style="font-size:13px;color:var(--mint);margin-top:6px;display:flex;align-items:center;gap:6px;">
                            <span>🚀</span>
                            <span>You have reached <?= $userXp ?> XP! Submit a photo or short video of your practice to unlock <strong><?= $nextTier ?></strong> tier!</span>
                        </div>
                    <?php elseif ($nextTier): ?>
                        <div style="font-size:12.5px;color:var(--text-muted);margin-top:6px;">
                            Next unlock: <strong><?= $nextTier ?></strong> (Earn <?= ($nextTierXp - $userXp) ?> more XP by completing lessons &amp; drills, then submit training evidence to coach).
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($nextTier && !$pendingReq): ?>
                    <button type="button" class="btn-submit-evidence" onclick="openEvidenceModal('<?= addslashes($nextTier) ?>')">
                        <span>📤 Submit Training Evidence</span>
                        <span>&rarr;</span>
                    </button>
                <?php endif; ?>
            </div>

            <div class="section-header">
                <div>
                    <h2>Curated Football Lessons</h2>
                    <p style="font-size:13.5px;color:var(--text-muted);margin-top:4px;">
                        Master the core fundamentals of football: touch, passing, directional movement, and matchplay.
                    </p>
                </div>
                <span style="font-size:13px;font-weight:700;color:var(--green);">
                    <?= $completedCount ?> of <?= $totalLessons ?> Completed
                </span>
            </div>

            <!-- Difficulty Filter Tabs -->
            <div class="filter-tabs">
                <a href="lessons.php?category=<?= urlencode($catFilter) ?>&difficulty=All" class="ftab <?= ($diffFilter === 'All') ? 'active' : '' ?>">All Difficulties</a>
                <a href="lessons.php?category=<?= urlencode($catFilter) ?>&difficulty=Easy" class="ftab <?= ($diffFilter === 'Easy') ? 'active' : '' ?>">Easy (Default)</a>
                <a href="lessons.php?category=<?= urlencode($catFilter) ?>&difficulty=Medium" class="ftab <?= ($diffFilter === 'Medium') ? 'active' : '' ?>">Medium <?= isDifficultyUnlocked('Medium', $userTier) ? '✓' : '🔒' ?></a>
                <a href="lessons.php?category=<?= urlencode($catFilter) ?>&difficulty=Hard" class="ftab <?= ($diffFilter === 'Hard') ? 'active' : '' ?>">Hard <?= isDifficultyUnlocked('Hard', $userTier) ? '✓' : '🔒' ?></a>
                <a href="lessons.php?category=<?= urlencode($catFilter) ?>&difficulty=Very+Hard" class="ftab <?= ($diffFilter === 'Very Hard') ? 'active' : '' ?>">Very Hard <?= isDifficultyUnlocked('Very Hard', $userTier) ? '✓' : '🔒' ?></a>
            </div>

            <!-- Category Filter Tabs -->
            <div class="filter-tabs">
                <a href="lessons.php?category=All&difficulty=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'All') ? 'active' : '' ?>">All Topics</a>
                <a href="lessons.php?category=Basics&difficulty=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Basics') ? 'active' : '' ?>">📖 Basics</a>
                <a href="lessons.php?category=Training&difficulty=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Training') ? 'active' : '' ?>">⚽ Training</a>
                <a href="lessons.php?category=Tutorial&difficulty=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Tutorial') ? 'active' : '' ?>">🎯 Skill Tutorials</a>
                <a href="lessons.php?category=DIY&difficulty=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'DIY') ? 'active' : '' ?>">🔨 DIY &amp; At-Home</a>
            </div>

            <!-- Search Field -->
            <div class="search-wrap">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input type="text" class="search-input" id="srchInput" placeholder="Search lessons by skill, topic, or keyword..." oninput="filterLessons()">
            </div>

            <!-- Lessons Grid -->
            <div class="lessons-grid" id="lessonsGrid">
                <?php foreach ($lessons as $l):
                    $done = (bool)$l['done'];
                    $isUnlocked = isDifficultyUnlocked($l['difficulty'], $userTier);
                    $reqTierXp  = getTierRequiredXp($l['difficulty']);
                    $hasEnoughXp = ($userXp >= $reqTierXp);
                ?>
                <div class="lcard lesson-card-item <?= !$isUnlocked ? 'is-locked' : '' ?>"
                     data-title="<?= strtolower(htmlspecialchars($l['title'])) ?>"
                     data-desc="<?= strtolower(htmlspecialchars($l['description'])) ?>"
                     data-equip="<?= strtolower(htmlspecialchars($l['equipment'])) ?>">
                    
                    <div class="lcard-img-wrap">
                        <img class="lcard-img" src="<?= htmlspecialchars($l['img']) ?>" alt="<?= htmlspecialchars($l['title']) ?>" loading="lazy">
                        <?php if (!$isUnlocked): ?>
                        <div class="lcard-lock-overlay">
                            <span class="lock-chip">🔒 <?= htmlspecialchars($l['difficulty']) ?> Locked</span>
                            <span style="font-size:12px;color:var(--text-light);margin-top:2px;">Requires <?= $reqTierXp ?> XP &amp; Coach Approval</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="lcard-body">
                        <span class="cat-chip"><?= htmlspecialchars($l['category']) ?> &bull; <?= htmlspecialchars($l['difficulty']) ?></span>
                        <div class="lcard-title"><?= htmlspecialchars($l['title']) ?></div>
                        <div class="lcard-desc"><?= htmlspecialchars($l['description']) ?></div>

                        <!-- Required Equipment Indicator -->
                        <div class="lcard-equip">
                            <span style="font-size:13px;flex-shrink:0;">🎒</span>
                            <span style="line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>Equipment:</strong> <?= htmlspecialchars($l['equipment']) ?></span>
                        </div>

                        <!-- Matched DIY Equipment Indicator on Card -->
                        <?php 
                        $diyList = getDiyEquipmentAlternatives($l['equipment']); 
                        $primaryDiy = $diyList[0] ?? null;
                        if ($primaryDiy):
                        ?>
                        <div class="lcard-diy" style="margin-top:5px;display:flex;align-items:center;gap:6px;background:rgba(45,212,191,0.08);border:1px dashed rgba(45,212,191,0.3);border-radius:8px;padding:4px 8px;font-size:11.5px;color:var(--mint);">
                            <span style="font-size:12px;flex-shrink:0;"><?= $primaryDiy['icon'] ?></span>
                            <span style="line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>DIY Alt:</strong> <?= htmlspecialchars($primaryDiy['name']) ?></span>
                        </div>
                        <?php endif; ?>

                        <div class="lcard-footer">
                            <?php if ($isUnlocked): ?>
                                <button class="btn-learn"
                                        type="button"
                                        onclick="openModal(
                                            <?= (int)$l['id'] ?>,
                                            '<?= addslashes($l['title']) ?>',
                                            '<?= addslashes($l['category']) ?>',
                                            '<?= addslashes($l['difficulty']) ?>',
                                            '<?= addslashes($l['description']) ?>',
                                            '<?= addslashes($l['equipment']) ?>',
                                            '<?= $l['img'] ?>',
                                            '<?= addslashes($l['video']) ?>',
                                            <?= $done ? 'true' : 'false' ?>
                                        )">
                                    Learn &amp; Watch &rarr;
                                </button>

                                <a href="complete.php?id=<?= $l['id'] ?>&action=toggle"
                                   class="mark-done-toggle <?= $done ? 'is-done' : 'not-done' ?>"
                                   id="lesson-link-<?= $l['id'] ?>">
                                   <?= $done ? '✓ Done' : '○ Mark Done' ?>
                                </a>
                            <?php else: ?>
                                <?php if (!$hasEnoughXp): ?>
                                    <button class="btn-locked" disabled title="Earn XP from Easy lessons and drills first">
                                        🔒 Need <?= ($reqTierXp - $userXp) ?> more XP
                                    </button>
                                <?php elseif ($pendingReq && getTierRank($pendingReq['requested_level']) >= getTierRank($l['difficulty'])): ?>
                                    <button class="btn-locked-pending" disabled>
                                        ⏳ Review Pending
                                    </button>
                                <?php else: ?>
                                    <button class="btn-unlock-tier"
                                            type="button"
                                            onclick="openEvidenceModal('<?= addslashes($l['difficulty']) ?>')">
                                        📤 Submit Evidence to Unlock &rarr;
                                    </button>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<!-- Interactive Lesson & Video Modal -->
<div class="modal-overlay" id="lessonModal">
    <div class="modal-box">
        <div class="modal-hero">
            <img id="mImg" src="" alt="">
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="modal-tags">
                <span class="badge badge-not-started" id="mCat">Basics</span>
                <span class="badge badge-progress" id="mDiff">Beginner</span>
            </div>
            <h3 class="modal-title" id="mTitle"></h3>
            <p class="modal-desc" id="mDesc"></p>

            <!-- YouTube Video Embed -->
            <div id="mVideoBox" style="margin-bottom:18px;display:none;">
                <div style="font-size:11.5px;color:var(--green);font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:6px;">
                    <span>🎬 Technique Execution Tutorial</span>
                    <span style="font-size:10.5px;color:var(--text-muted);">(Clipped to skill execution)</span>
                </div>
                <div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:12px;background:#000;box-shadow:0 6px 20px rgba(0,0,0,0.5);">
                    <iframe id="mIframe" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>

            <!-- Required Equipment in Modal -->
            <div style="background:rgba(20,184,166,0.08);border:1px solid rgba(20,184,166,0.22);border-radius:12px;padding:12px 14px;margin-bottom:14px;display:flex;align-items:center;gap:12px;">
                <span style="font-size:22px;line-height:1;">🎒</span>
                <div>
                    <span style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;display:block;letter-spacing:0.5px;">Required Equipment</span>
                    <strong style="color:#a7f3d0;font-size:13.5px;display:block;margin-top:2px;" id="mEquip">1 Football, Flat Pitch</strong>
                </div>
            </div>

            <!-- Matched DIY Equipment Blueprint Box in Modal -->
            <div id="mDiyBox" style="background:linear-gradient(135deg,rgba(45,212,191,0.08),rgba(184,255,101,0.04));border:1px solid rgba(45,212,191,0.3);border-radius:12px;padding:12px 14px;margin-bottom:16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;flex-wrap:wrap;gap:4px;">
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span style="font-size:15px;">🔨</span>
                        <span style="font-size:11px;color:var(--mint);font-weight:800;text-transform:uppercase;letter-spacing:0.4px;">No Official Gear? Use DIY Alternatives:</span>
                    </div>
                    <a href="equipment.php" target="_blank" style="font-size:11px;color:var(--mint);text-decoration:none;font-weight:700;display:inline-flex;align-items:center;gap:3px;opacity:0.9;">
                        <span>View DIY Blueprint</span>
                        <span>&rarr;</span>
                    </a>
                </div>
                <div id="mDiyList" style="display:flex;flex-direction:column;gap:8px;"></div>
            </div>

            <h4 style="font-size:13px;font-weight:800;color:var(--green);text-transform:uppercase;margin-bottom:8px;">Training Guidelines</h4>
            <ol class="modal-steps" id="mSteps">
                <li>Plant your standing foot pointing in the direction you want the ball to travel.</li>
                <li>Keep your core engaged, knees slightly bent for balance and agility.</li>
                <li>Lock your ankle firmly at the moment of contact with the ball.</li>
                <li>Follow through smoothly toward your target to ensure precision.</li>
            </ol>

            <div class="modal-footer">
                <button class="btn-mark not-done" id="mCompleteBtn" onclick="toggleModalLesson()">Mark as Completed (+35 XP)</button>
                <button class="btn-close-text" onclick="closeModal()">Close</button>
            </div>
</div>
</div>

<!-- Training Evidence Submission Modal -->
<div class="modal-overlay" id="evidenceModal">
    <div class="modal-box" style="max-width:540px;">
        <div style="padding:22px 26px 14px;border-bottom:1px solid rgba(255,255,255,0.08);display:flex;justify-content:space-between;align-items:center;">
            <div>
                <h3 style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:800;color:#fff;">📤 Submit Training Evidence</h3>
                <p style="font-size:12.5px;color:var(--text-muted);margin-top:2px;">
                    Upload a picture or short video proving your practice to unlock the next difficulty level.
                </p>
            </div>
            <button class="modal-close" type="button" onclick="closeEvidenceModal()" style="position:static;">&times;</button>
        </div>

        <form method="POST" action="lessons.php" enctype="multipart/form-data" style="padding:22px 26px;">
            <input type="hidden" name="submit_evidence" value="1">

            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">
                    Target Difficulty Level
                </label>
                <select name="target_tier" id="evTargetTier" style="width:100%;height:44px;background:#0d261d;border:1px solid rgba(255,255,255,0.15);border-radius:12px;padding:0 14px;color:#fff;font-size:14px;font-family:inherit;outline:none;" required>
                    <option value="Medium">Medium Tier (Requires 150 XP)</option>
                    <option value="Hard">Hard Tier (Requires 350 XP)</option>
                    <option value="Very Hard">Very Hard Tier (Requires 600 XP)</option>
                </select>
                <div style="font-size:12px;color:var(--mint);margin-top:4px;">
                    ⭐ Your current player XP: <strong><?= $userXp ?> XP</strong>
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">
                    Upload Training Photo or Short Video <span style="color:#ef4444;">*</span>
                </label>
                <input type="file" name="evidence_file" id="evFileInput"
                       accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                       style="width:100%;background:rgba(255,255,255,0.04);border:1px dashed rgba(184,255,101,0.4);border-radius:12px;padding:12px;color:#fff;font-size:13px;" required>
                <p style="font-size:11.5px;color:var(--text-muted);margin-top:5px;">
                    Supported: JPG, PNG, WEBP (max 10MB) or MP4, WEBM, MOV (max 40MB).
                </p>
            </div>

            <div style="margin-bottom:20px;">
                <label style="display:block;font-size:12px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">
                    Training Reflection &amp; Drills Practiced (Optional)
                </label>
                <textarea name="player_note" rows="3" style="width:100%;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.12);border-radius:12px;padding:10px 14px;color:#fff;font-size:13.5px;font-family:inherit;outline:none;"
                          placeholder="e.g. Practiced 50 reps of inside-foot passing and cone weaves at the park today..."></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:12px;">
                <button type="button" onclick="closeEvidenceModal()" style="background:transparent;border:1px solid rgba(255,255,255,0.15);color:var(--text-muted);padding:10px 18px;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;">
                    Cancel
                </button>
                <button type="submit" style="background:var(--green);border:none;color:#071510;padding:10px 22px;border-radius:10px;font-size:13.5px;font-weight:800;cursor:pointer;box-shadow:0 4px 15px rgba(184,255,101,0.25);">
                    Submit to Coach &rarr;
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let activeLessonId = null;
let activeDone = false;

function buildEmbedUrl(videoVal) {
    if (!videoVal || !videoVal.trim()) return '';
    videoVal = videoVal.trim();
    if (videoVal.includes('youtube.com/embed/')) return videoVal;
    let id = videoVal;
    let query = 'rel=0';
    if (videoVal.includes('?')) {
        const parts = videoVal.split('?');
        id = parts[0];
        query = parts[1] + '&rel=0';
    }
    return 'https://www.youtube.com/embed/' + encodeURIComponent(id) + '?' + query;
}

function getDiyAlternatives(equipStr) {
    const eq = (equipStr || '').toLowerCase();
    const list = [];
    if (eq.includes('cone') || eq.includes('slalom') || eq.includes('marker')) {
        list.push({
            icon: '🧴',
            name: '5x Plastic Water Bottles (1.0m Slalom)',
            official: 'Training Cones',
            desc: 'Fill 500ml or 1L water bottles 1/3 with sand/water for weight so they do not tip in the wind. Space in a straight line for weaves.',
            blueprint: '1.0m (3.3ft) spacing in straight line'
        });
    }
    if (eq.includes('ladder') || eq.includes('agility')) {
        list.push({
            icon: '🪜',
            name: 'Chalk / Tape Agility Ladder',
            official: 'Speed & Agility Ladder',
            desc: 'Draw 8-10 squares (40x40cm each) using sidewalk chalk on pavement or driveway, or lay bamboo sticks/tape on grass.',
            blueprint: '40cm (16in) squares x 3.2m total'
        });
    }
    if (eq.includes('rebound') || eq.includes('wall') || eq.includes('bench') || eq.includes('partner')) {
        list.push({
            icon: '🧱',
            name: 'Backyard Brick / Concrete Wall',
            official: 'Rebounder Net / Partner',
            desc: 'Any outdoor solid wall or heavy wooden bench. Stand 3 meters back and mark a 60cm x 30cm target zone at ankle level.',
            blueprint: 'Stand 3.0m back, 60x30cm chalk box'
        });
    }
    if (eq.includes('goal') || eq.includes('target') || eq.includes('gate')) {
        list.push({
            icon: '🎒',
            name: '2 Backpacks / Gallon Containers Gate',
            official: 'Mini Training Goal / Target Gate',
            desc: 'Set 2 school backpacks, gallon water jugs, or stones 1.5m (5ft) apart to create precision target posts.',
            blueprint: '1.5m (5ft) gate width, shoot from 10-12m'
        });
    }
    if (eq.includes('grid') || eq.includes('box') || eq.includes('square') || eq.includes('channel')) {
        list.push({
            icon: '🔲',
            name: '4-Shoe Turning Corner Box',
            official: 'Grid Training Cones',
            desc: 'Place 4 shoes, socks, or clean rocks at the 4 corners of a 2x2m square to practice Cruyff turns, step-overs, and quick cuts.',
            blueprint: '2.0m x 2.0m (6.5ft x 6.5ft) square'
        });
    }
    if (list.length === 0) {
        list.push({
            icon: '🎾',
            name: 'Tennis Ball & Mesh Bag Tether',
            official: 'Solo Touch Trainer',
            desc: 'Put a football inside a mesh laundry bag with a 1m waist string, or use a tennis ball to build rapid first touch.',
            blueprint: 'Household items'
        });
    }
    return list;
}

function openModal(id, title, cat, diff, desc, equip, img, videoId, done) {
    activeLessonId = id;
    activeDone = done;

    document.getElementById('mImg').src = img;
    document.getElementById('mImg').alt = title;
    document.getElementById('mTitle').textContent = title;
    document.getElementById('mCat').textContent = cat;
    document.getElementById('mDiff').textContent = diff;
    document.getElementById('mDesc').textContent = desc;
    document.getElementById('mEquip').textContent = equip || '1 Football, Flat Pitch';

    // Render Matched DIY Equipment Alternatives in Modal
    const diyItems = getDiyAlternatives(equip);
    const mDiyList = document.getElementById('mDiyList');
    if (mDiyList) {
        mDiyList.innerHTML = diyItems.map(item => `
            <div style="background:rgba(0,0,0,0.3);border:1px solid rgba(45,212,191,0.25);border-radius:10px;padding:9px 12px;display:flex;align-items:flex-start;gap:10px;">
                <span style="font-size:20px;flex-shrink:0;margin-top:2px;">${item.icon}</span>
                <div style="flex:1;min-width:0;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;">
                        <strong style="color:#fff;font-size:13px;">${item.name}</strong>
                        <span style="font-size:10px;color:var(--mint);background:rgba(45,212,191,0.15);padding:1px 6px;border-radius:4px;font-weight:700;">Replaces: ${item.official}</span>
                    </div>
                    <p style="font-size:12px;color:#cbd5e1;line-height:1.45;margin-top:3px;margin-bottom:3px;">${item.desc}</p>
                    <span style="font-size:11px;color:var(--green);font-weight:700;">📐 Setup: ${item.blueprint}</span>
                </div>
            </div>
        `).join('');
    }

    const vBox = document.getElementById('mVideoBox');
    const vIframe = document.getElementById('mIframe');
    if (videoId && videoId.trim() !== '') {
        vIframe.src = buildEmbedUrl(videoId);
        vBox.style.display = 'block';
    } else {
        vIframe.src = '';
        vBox.style.display = 'none';
    }

    setModalBtn(done);
    document.getElementById('lessonModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('lessonModal').classList.remove('open');
    document.body.style.overflow = '';
    const vIframe = document.getElementById('mIframe');
    if (vIframe) vIframe.src = '';
}

function openEvidenceModal(targetTier) {
    if (targetTier) {
        const sel = document.getElementById('evTargetTier');
        for (let i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value.toLowerCase() === targetTier.toLowerCase()) {
                sel.selectedIndex = i;
                break;
            }
        }
    }
    document.getElementById('evidenceModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeEvidenceModal() {
    document.getElementById('evidenceModal').classList.remove('open');
    document.body.style.overflow = '';
}

document.getElementById('lessonModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

document.getElementById('evidenceModal').addEventListener('click', function(e) {
    if (e.target === this) closeEvidenceModal();
});

function setModalBtn(done) {
    const btn = document.getElementById('mCompleteBtn');
    if (done) {
        btn.textContent = '✓ Completed (Tap to undo)';
        btn.className = 'btn-mark done';
    } else {
        btn.textContent = 'â—‹ Mark as Completed (+35 XP)';
        btn.className = 'btn-mark not-done';
    }
}

function toggleModalLesson() {
    if (!activeLessonId) return;
    const btn = document.getElementById('mCompleteBtn');
    btn.disabled = true;

    fetch(`complete.php?id=${activeLessonId}&action=toggle`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (!data.success) {
            alert(data.message || 'Could not complete lesson.');
            return;
        }
        activeDone = data.completed;
        setModalBtn(activeDone);

        const linkEl = document.getElementById('lesson-link-' + activeLessonId);
        if (linkEl) {
            linkEl.className = 'mark-done-toggle ' + (activeDone ? 'is-done' : 'not-done');
            linkEl.textContent = activeDone ? '✓ Done' : '○ Mark Done';
        }
    })
    .catch(() => {
        btn.disabled = false;
        location.reload();
    });
}

function filterLessons() {
    const q = document.getElementById('srchInput').value.toLowerCase().trim();
    const items = document.querySelectorAll('.lesson-card-item');

    items.forEach(item => {
        const title = item.getAttribute('data-title') || '';
        const desc  = item.getAttribute('data-desc') || '';
        const equip = item.getAttribute('data-equip') || '';
        if (title.includes(q) || desc.includes(q) || equip.includes(q)) {
            item.style.display = '';
        } else {
            item.style.display = 'none';
        }
    });
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
        closeEvidenceModal();
    }
});
</script>

</body>
</html>

