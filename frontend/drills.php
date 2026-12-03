<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];

// Coaches do not have drills
if ($user['role'] === 'coach' || $user['role'] === 'admin') {
    header('Location: coach.php');
    exit();
}

$userTier   = $user['unlocked_tier'] ?? 'Easy';
$userXp     = (int)($user['xp'] ?? 0);
$nextTier   = getNextTierToUnlock($userTier);
$nextTierXp = $nextTier ? getTierRequiredXp($nextTier) : 0;
$pendingReq = getPendingLevelRequest($conn, $userId);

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
                $saveMsg = "Training evidence submitted for {$targetTier} tier! Coach has been notified to assess your drill execution.";
                $pendingReq = getPendingLevelRequest($conn, $userId);
            } else {
                $errMsg = "Could not record assessment request. Please try again.";
            }
        }
    }
}

$catFilter  = $_GET['cat'] ?? 'All';
$diffFilter = $_GET['diff'] ?? 'All';
$autoDrillId = isset($_GET['drill']) ? (int)$_GET['drill'] : 0;

$whereClauses = [];
$params = [];
$types = "";

if ($catFilter !== 'All') {
    $whereClauses[] = "category = ?";
    $params[] = $catFilter;
    $types .= "s";
}

if ($diffFilter !== 'All') {
    $whereClauses[] = "difficulty = ?";
    $params[] = $diffFilter;
    $types .= "s";
}

$whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";
$sql = "SELECT * FROM drills {$whereSql} ORDER BY FIELD(difficulty, 'Easy', 'Medium', 'Hard', 'Very Hard'), id";

$drillVideoMap = [
    1  => "RSZdIE1ivpo?start=35&end=130",
    2  => "LHSJbFE43Xg?start=25&end=135",
    3  => "e5RxAJM-oxc?start=18&end=110",
    4  => "qN3MG0FDydQ?start=20&end=125",
    5  => "S0STHSOPPSM?start=25&end=120",
    6  => "wCYi3MEmEoQ?start=35&end=150",
    7  => "y0CBWGghI64?start=30&end=145",
    8  => "jJnGQbhbU64?start=20&end=120",
    9  => "iNCCr7skVsg?start=25&end=150",
    10 => "LRSUw7mgqAY?start=35&end=145",
    11 => "RSZdIE1ivpo?start=35&end=130",
    12 => "e5RxAJM-oxc?start=18&end=110",
    13 => "LHSJbFE43Xg?start=25&end=135",
    14 => "wCYi3MEmEoQ?start=35&end=150",
    15 => "S0STHSOPPSM?start=25&end=120"
];

$drills = [];
$autoDrillData = null;

if ($conn) {
    $stmtD = @$conn->prepare($sql);
    if ($stmtD) {
        if (!empty($params)) {
            $stmtD->bind_param($types, ...$params);
        }
        $stmtD->execute();
        $res = $stmtD->get_result();
        while ($d = $res->fetch_assoc()) {
            if (empty($d['image_url']) || (!file_exists(__DIR__ . '/' . $d['image_url']) && !file_exists(KICKSTART_ROOT . '/' . $d['image_url']))) {
                $dNum = (($d['id'] - 1) % 3) + 1;
                $d['thumb'] = "images/drill" . $dNum . ".jpg";
            } else {
                $d['thumb'] = $d['image_url'];
            }
            $d['video'] = !empty($d['video_id']) ? $d['video_id'] : ($drillVideoMap[$d['id']] ?? "");
            if ($autoDrillId === (int)$d['id']) {
                $autoDrillData = $d;
            }
            $drills[] = $d;
        }
    }
}

// Cloud Firestore Fallback if MySQL is unavailable
if (empty($drills) && isset($firestore)) {
    $fDrills = $firestore->getAllDrills();
    foreach ($fDrills as $d) {
        if ($catFilter !== 'All' && ($d['category'] ?? '') !== $catFilter) continue;
        if ($diffFilter !== 'All' && ($d['difficulty'] ?? '') !== $diffFilter) continue;
        $id = (int)($d['id'] ?? 1);
        $dNum = (($id - 1) % 3) + 1;
        $d['thumb'] = "images/drill" . $dNum . ".jpg";
        $d['video'] = !empty($d['video_id']) ? $d['video_id'] : ($drillVideoMap[$id] ?? "");
        if ($autoDrillId === $id) {
            $autoDrillData = $d;
        }
        $drills[] = $d;
    }
}

$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Training Drills — Kickstart</title>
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

        .drills-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 22px;
        }

        .dcard {
            background: rgba(14, 33, 26, 0.7);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform .2s, box-shadow .2s, border-color .2s;
            backdrop-filter: blur(14px);
        }
        .dcard:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.4);
            border-color: rgba(184, 255, 101, 0.35);
        }
        .dcard.is-locked {
            opacity: 0.85;
            border-color: rgba(255, 255, 255, 0.08);
            position: relative;
        }
        .dcard-img-wrap {
            position: relative;
            width: 100%;
            height: 160px;
            overflow: hidden;
        }
        .dcard-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        .dcard:hover .dcard-img {
            transform: scale(1.03);
        }
        .dcard-lock-overlay {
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
        .dcard-body {
            padding: 18px 20px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .dcard-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            flex-wrap: wrap;
            gap: 6px;
        }
        .dcard-title {
            font-size: 17px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 6px;
            min-height: 44px;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .dcard-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.5;
            margin-bottom: 14px;
            min-height: 58px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .dcard-specs {
            background: rgba(255, 255, 255, 0.04);
            border-radius: 12px;
            padding: 10px 14px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            font-size: 12px;
            margin-bottom: 12px;
            border: 1px solid rgba(255,255,255,0.06);
        }
        .dcard-specs strong {
            display: block;
            color: #fff;
            margin-top: 1px;
        }
        .dcard-equip {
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
        .btn-view-drill, .btn-unlock-tier, .btn-locked, .btn-locked-pending {
            margin-top: auto;
        }
        .btn-view-drill {
            background: var(--green);
            color: #071510;
            border: none;
            font-size: 13.5px;
            font-weight: 800;
            padding: 10px 18px;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            box-shadow: 0 4px 15px rgba(184, 255, 101, 0.2);
            transition: transform .15s;
        }
        .btn-view-drill:hover {
            transform: translateY(-1px);
        }
        .btn-unlock-tier {
            background: rgba(184, 255, 101, 0.15);
            color: var(--green);
            border: 1px solid var(--green);
            font-size: 13px;
            font-weight: 800;
            padding: 10px 16px;
            border-radius: 12px;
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
            font-size: 12px;
            font-weight: 700;
            padding: 10px 14px;
            border-radius: 12px;
            cursor: not-allowed;
            width: 100%;
            text-align: center;
        }
        .btn-locked-pending {
            background: rgba(245, 158, 11, 0.15);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.35);
            font-size: 12px;
            font-weight: 700;
            padding: 10px 14px;
            border-radius: 12px;
            cursor: not-allowed;
            width: 100%;
            text-align: center;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'drills';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;">
                ⚽ Individual Practice Drills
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
                            Next unlock: <strong><?= $nextTier ?></strong> (Earn <?= ($nextTierXp - $userXp) ?> more XP by completing drills &amp; lessons, then submit training evidence to coach).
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
                    <h2>Beginner Practical Drills</h2>
                    <p style="font-size:13.5px;color:var(--text-muted);margin-top:4px;">
                        Step-by-step physical routines you can practice in your backyard, local pitch, or training ground.
                    </p>
                </div>
            </div>

            <!-- Difficulty Filter Tabs -->
            <div class="filter-tabs">
                <a href="drills.php?cat=<?= urlencode($catFilter) ?>&diff=All" class="ftab <?= ($diffFilter === 'All') ? 'active' : '' ?>">All Difficulties</a>
                <a href="drills.php?cat=<?= urlencode($catFilter) ?>&diff=Easy" class="ftab <?= ($diffFilter === 'Easy') ? 'active' : '' ?>">Easy (Default)</a>
                <a href="drills.php?cat=<?= urlencode($catFilter) ?>&diff=Medium" class="ftab <?= ($diffFilter === 'Medium') ? 'active' : '' ?>">Medium <?= isDifficultyUnlocked('Medium', $userTier) ? '✓' : '🔒' ?></a>
                <a href="drills.php?cat=<?= urlencode($catFilter) ?>&diff=Hard" class="ftab <?= ($diffFilter === 'Hard') ? 'active' : '' ?>">Hard <?= isDifficultyUnlocked('Hard', $userTier) ? '✓' : '🔒' ?></a>
                <a href="drills.php?cat=<?= urlencode($catFilter) ?>&diff=Very+Hard" class="ftab <?= ($diffFilter === 'Very Hard') ? 'active' : '' ?>">Very Hard <?= isDifficultyUnlocked('Very Hard', $userTier) ? '✓' : '🔒' ?></a>
            </div>

            <!-- Categories -->
            <div class="filter-tabs">
                <a href="drills.php?cat=All&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'All') ? 'active' : '' ?>">All Categories</a>
                <a href="drills.php?cat=DIY+Training&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'DIY Training') ? 'active' : '' ?>">🔨 DIY &amp; Improvised</a>
                <a href="drills.php?cat=Dribbling&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Dribbling') ? 'active' : '' ?>">🏃 Dribbling</a>
                <a href="drills.php?cat=Passing&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Passing') ? 'active' : '' ?>">🎯 Passing</a>
                <a href="drills.php?cat=Ball Control&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Ball Control') ? 'active' : '' ?>">⚽ Ball Control</a>
                <a href="drills.php?cat=Agility&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Agility') ? 'active' : '' ?>">🏋 Agility</a>
                <a href="drills.php?cat=Shooting&diff=<?= urlencode($diffFilter) ?>" class="ftab <?= ($catFilter === 'Shooting') ? 'active' : '' ?>">🔥 Shooting</a>
            </div>

            <!-- Drills Grid -->
            <div class="drills-grid">
                <?php foreach ($drills as $d):
                    $dc = strtolower($d['difficulty']);
                    $isUnlocked = isDifficultyUnlocked($d['difficulty'], $userTier);
                    $reqTierXp  = getTierRequiredXp($d['difficulty']);
                    $hasEnoughXp = ($userXp >= $reqTierXp);
                ?>
                <div class="dcard <?= !$isUnlocked ? 'is-locked' : '' ?>">
                    <div class="dcard-img-wrap">
                        <img class="dcard-img" src="<?= htmlspecialchars($d['thumb']) ?>" alt="<?= htmlspecialchars($d['name']) ?>" loading="lazy">
                        <?php if (!$isUnlocked): ?>
                        <div class="dcard-lock-overlay">
                            <span class="lock-chip">🔒 <?= htmlspecialchars($d['difficulty']) ?> Locked</span>
                            <span style="font-size:12px;color:var(--text-light);margin-top:2px;">Requires <?= $reqTierXp ?> XP &amp; Coach Approval</span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="dcard-body">
                        <div class="dcard-meta">
                            <span class="badge badge-not-started"><?= htmlspecialchars($d['category']) ?></span>
                            <span class="diff-badge diff-<?= $dc ?>"><?= htmlspecialchars($d['difficulty']) ?></span>
                            <span class="badge" style="background:rgba(184,255,101,0.12);color:var(--green);border:1px solid rgba(184,255,101,0.25);font-size:11px;">🎬 Video Tutorial</span>
                        </div>

                        <div class="dcard-title"><?= htmlspecialchars($d['name']) ?></div>
                        <div class="dcard-desc"><?= htmlspecialchars($d['description']) ?></div>

                        <div class="dcard-specs">
                            <div>
                                <span style="color:var(--text-muted);">Est. Time</span>
                                <strong>⏱ <?= htmlspecialchars($d['time_est']) ?></strong>
                            </div>
                            <div>
                                <span style="color:var(--text-muted);">Reps/Sets</span>
                                <strong>🔄 <?= htmlspecialchars($d['reps']) ?></strong>
                            </div>
                        </div>

                        <!-- Required Equipment Indicator -->
                        <div class="dcard-equip">
                            <span style="font-size:13px;flex-shrink:0;">🎒</span>
                            <span style="line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>Equipment:</strong> <?= htmlspecialchars($d['equipment']) ?></span>
                        </div>

                        <!-- Matched DIY Equipment Indicator on Card -->
                        <?php 
                        $diyList = getDiyEquipmentAlternatives($d['equipment']); 
                        $primaryDiy = $diyList[0] ?? null;
                        if ($primaryDiy):
                        ?>
                        <div class="dcard-diy" style="margin-top:5px;display:flex;align-items:center;gap:6px;background:rgba(45,212,191,0.08);border:1px dashed rgba(45,212,191,0.3);border-radius:8px;padding:4px 8px;font-size:11.5px;color:var(--mint);">
                            <span style="font-size:12px;flex-shrink:0;"><?= $primaryDiy['icon'] ?></span>
                            <span style="line-height:1.35;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><strong>DIY Alt:</strong> <?= htmlspecialchars($primaryDiy['name']) ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if ($isUnlocked): ?>
                            <button class="btn-view-drill"
                                    type="button"
                                    onclick="openDrillModal(
                                        '<?= addslashes($d['name']) ?>',
                                        '<?= addslashes($d['category']) ?>',
                                        '<?= addslashes($d['difficulty']) ?>',
                                        '<?= addslashes($d['time_est']) ?>',
                                        '<?= addslashes($d['reps']) ?>',
                                        '<?= addslashes($d['equipment']) ?>',
                                        '<?= addslashes($d['description']) ?>',
                                        '<?= addslashes($d['tips']) ?>',
                                        '<?= $d['thumb'] ?>',
                                        '<?= addslashes($d['video']) ?>'
                                    )">
                                <span>Watch Drill &amp; Practice</span>
                                <span>&rarr;</span>
                            </button>
                        <?php else: ?>
                            <?php if (!$hasEnoughXp): ?>
                                <button class="btn-locked" disabled title="Earn XP from Easy drills and lessons first">
                                    🔒 Need <?= ($reqTierXp - $userXp) ?> more XP
                                </button>
                            <?php elseif ($pendingReq && getTierRank($pendingReq['requested_level']) >= getTierRank($d['difficulty'])): ?>
                                <button class="btn-locked-pending" disabled>
                                    ⏳ Review Pending
                                </button>
                            <?php else: ?>
                                <button class="btn-unlock-tier"
                                        type="button"
                                        onclick="openEvidenceModal('<?= addslashes($d['difficulty']) ?>')">
                                    📤 Submit Evidence to Unlock &rarr;
                                </button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<!-- Drill Detail Modal -->
<div class="modal-overlay" id="drillModal">
    <div class="modal-box">
        <div class="modal-hero">
            <img id="dImg" src="" alt="">
            <button class="modal-close" onclick="closeDrillModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="modal-tags">
                <span class="badge badge-not-started" id="dCat">Ball Control</span>
                <span class="badge badge-progress" id="dDiff">Easy</span>
                <span style="font-size:12px;color:var(--green);font-weight:700;" id="dTime">10 min</span>
            </div>

            <h3 class="modal-title" id="dTitle"></h3>
            <p class="modal-desc" id="dDesc"></p>

            <!-- YouTube Video Embed for Drill Routine -->
            <div id="dVideoBox" style="margin-bottom:18px;display:none;">
                <div style="font-size:11.5px;color:var(--green);font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:6px;">
                    <span>🎬 Drill Execution Tutorial</span>
                    <span style="font-size:10.5px;color:var(--text-muted);">(Clipped to drill routine)</span>
                </div>
                <div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:12px;background:#000;box-shadow:0 6px 20px rgba(0,0,0,0.5);">
                    <iframe id="dIframe" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>

            <div style="background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:14px;padding:14px;margin-bottom:16px;">
                <div style="margin-bottom:8px;">
                    <span style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">🎒 Required Gear</span>
                    <strong style="display:block;color:#fff;font-size:13.5px;margin-top:2px;" id="dEquip"></strong>
                </div>
                <div>
                    <span style="font-size:11px;color:var(--text-muted);text-transform:uppercase;font-weight:700;">🔄 Target Reps &amp; Volume</span>
                    <strong style="display:block;color:#fff;font-size:13.5px;margin-top:2px;" id="dReps"></strong>
                </div>
            </div>

            <!-- Matched DIY Equipment Blueprint Box in Modal -->
            <div id="dDiyBox" style="background:linear-gradient(135deg,rgba(45,212,191,0.08),rgba(184,255,101,0.04));border:1px solid rgba(45,212,191,0.3);border-radius:14px;padding:14px;margin-bottom:16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;flex-wrap:wrap;gap:4px;">
                    <div style="display:flex;align-items:center;gap:6px;">
                        <span style="font-size:15px;">🔨</span>
                        <span style="font-size:11.5px;color:var(--mint);font-weight:800;text-transform:uppercase;letter-spacing:0.4px;">No Official Gear? Use DIY Alternatives:</span>
                    </div>
                    <a href="equipment.php" target="_blank" style="font-size:11px;color:var(--mint);text-decoration:none;font-weight:700;display:inline-flex;align-items:center;gap:3px;opacity:0.9;">
                        <span>View DIY Blueprint</span>
                        <span>&rarr;</span>
                    </a>
                </div>
                <div id="dDiyList" style="display:flex;flex-direction:column;gap:8px;"></div>
            </div>

            <h4 style="font-size:13px;font-weight:800;color:var(--green);text-transform:uppercase;margin-bottom:8px;">💡 Coach Pro Tips</h4>
            <p style="font-size:13.5px;color:#dcfce7;line-height:1.6;background:rgba(184,255,101,0.08);border:1px solid rgba(184,255,101,0.25);border-radius:12px;padding:12px 14px;" id="dTips"></p>

            <div class="modal-footer" style="margin-top:20px;">
                <button class="btn-mark not-done" onclick="alert('Session started! Practice and log your progress in My Progress.'); closeDrillModal();">Begin Training Routine</button>
                <button class="btn-close-text" onclick="closeDrillModal()">Close</button>
            </div>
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
                    Upload a picture or short video proving your drill execution to unlock higher difficulty levels.
                </p>
            </div>
            <button class="modal-close" type="button" onclick="closeEvidenceModal()" style="position:static;">&times;</button>
        </div>

        <form method="POST" action="drills.php" enctype="multipart/form-data" style="padding:22px 26px;">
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
                          placeholder="e.g. Practiced agility ladder sprints and first-touch drills for 30 minutes..."></textarea>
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

function openDrillModal(name, cat, diff, time, reps, equip, desc, tips, img, videoId) {
    document.getElementById('dTitle').textContent = name;
    document.getElementById('dCat').textContent = cat;
    document.getElementById('dDiff').textContent = diff;
    document.getElementById('dTime').textContent = '⏱ ' + time;
    document.getElementById('dReps').textContent = reps;
    document.getElementById('dEquip').textContent = equip;
    document.getElementById('dDesc').textContent = desc;
    document.getElementById('dTips').textContent = tips;
    document.getElementById('dImg').src = img;

    // Render Matched DIY Equipment Alternatives in Modal
    const diyItems = getDiyAlternatives(equip);
    const dDiyList = document.getElementById('dDiyList');
    if (dDiyList) {
        dDiyList.innerHTML = diyItems.map(item => `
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

    const vBox = document.getElementById('dVideoBox');
    const vIframe = document.getElementById('dIframe');
    if (videoId && videoId.trim() !== '') {
        vIframe.src = buildEmbedUrl(videoId);
        vBox.style.display = 'block';
    } else {
        vIframe.src = '';
        vBox.style.display = 'none';
    }

    document.getElementById('drillModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeDrillModal() {
    document.getElementById('drillModal').classList.remove('open');
    document.body.style.overflow = '';
    const vIframe = document.getElementById('dIframe');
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

document.getElementById('drillModal').addEventListener('click', function(e) {
    if (e.target === this) closeDrillModal();
});

document.getElementById('evidenceModal').addEventListener('click', function(e) {
    if (e.target === this) closeEvidenceModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeDrillModal();
        closeEvidenceModal();
    }
});

<?php if ($autoDrillData): ?>
window.addEventListener('DOMContentLoaded', () => {
    openDrillModal(
        '<?= addslashes($autoDrillData['name']) ?>',
        '<?= addslashes($autoDrillData['category']) ?>',
        '<?= addslashes($autoDrillData['difficulty']) ?>',
        '<?= addslashes($autoDrillData['time_est']) ?>',
        '<?= addslashes($autoDrillData['reps']) ?>',
        '<?= addslashes($autoDrillData['equipment']) ?>',
        '<?= addslashes($autoDrillData['description']) ?>',
        '<?= addslashes($autoDrillData['tips']) ?>',
        '<?= $autoDrillData['thumb'] ?>',
        '<?= addslashes($autoDrillData['video']) ?>'
    );
});
<?php endif; ?>
</script>

</body>
</html>

