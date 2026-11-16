<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$user   = requireAuth($conn);
$userId = (int)$user['id'];
$isCoach = ($user['role'] === 'coach' || $user['role'] === 'admin');

// Filter parameters
$tierFilter = $_GET['tier'] ?? 'All';
$sortBy     = $_GET['sort'] ?? 'level_xp'; // 'level_xp', 'xp_only', 'lessons'
$searchQ    = trim($_GET['q'] ?? '');

// Base query for all players
$sql = "
    SELECT u.id, u.username, u.full_name, u.position, u.jersey_number, u.avatar, u.profile_picture,
           u.xp, u.unlocked_tier, u.level_name, u.streak_days, u.created_at,
           (SELECT COUNT(*) FROM progress WHERE user_id = u.id AND status = 'Completed') AS completed_lessons,
           (SELECT COUNT(*) FROM level_requests WHERE user_id = u.id AND status = 'approved') AS approved_advancements
    FROM users u
    WHERE u.role = 'player'
";

$where = [];
$params = [];
$types = "";

if ($tierFilter !== 'All') {
    $where[] = "u.unlocked_tier = ?";
    $params[] = $tierFilter;
    $types .= "s";
}

if ($searchQ !== '') {
    $where[] = "(u.full_name LIKE ? OR u.username LIKE ? OR u.position LIKE ?)";
    $like = "%{$searchQ}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if (!empty($where)) {
    $sql .= " AND " . implode(" AND ", $where);
}

// Sorting logic
if ($sortBy === 'xp_only') {
    $sql .= " ORDER BY u.xp DESC, FIELD(u.unlocked_tier, 'Very Hard', 'Hard', 'Medium', 'Easy'), completed_lessons DESC, u.id ASC";
} elseif ($sortBy === 'lessons') {
    $sql .= " ORDER BY completed_lessons DESC, FIELD(u.unlocked_tier, 'Very Hard', 'Hard', 'Medium', 'Easy'), u.xp DESC, u.id ASC";
} else {
    // Default: Level & Experience (Tier Rank -> XP -> Completed Lessons)
    $sql .= " ORDER BY FIELD(u.unlocked_tier, 'Very Hard', 'Hard', 'Medium', 'Easy'), u.xp DESC, completed_lessons DESC, u.id ASC";
}

$players = [];
$totalPlayersCount = 0;
$totalAcademyXp = 0;

if ($conn) {
    $stmtP = @$conn->prepare($sql);
    if ($stmtP) {
        if (!empty($params)) {
            $stmtP->bind_param($types, ...$params);
        }
        $stmtP->execute();
        $players = $stmtP->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    $totPlayersRes = @$conn->query("SELECT COUNT(*) as cnt, COALESCE(SUM(xp), 0) as total_xp FROM users WHERE role = 'player'")->fetch_assoc();
    $totalPlayersCount = (int)($totPlayersRes['cnt'] ?? 0);
    $totalAcademyXp    = (int)($totPlayersRes['total_xp'] ?? 0);
}

// Cloud Firestore Fallback
if (empty($players) && isset($firestore)) {
    $allU = $firestore->getAllUsers();
    foreach ($allU as $u) {
        if (($u['role'] ?? '') !== 'player') continue;
        if ($tierFilter !== 'All' && ($u['unlocked_tier'] ?? 'Easy') !== $tierFilter) continue;
        if ($searchQ !== '') {
            $match = (stripos($u['full_name'] ?? '', $searchQ) !== false) || (stripos($u['username'] ?? '', $searchQ) !== false);
            if (!$match) continue;
        }
        $u['completed_lessons'] = 0;
        $u['approved_advancements'] = 0;
        $players[] = $u;
        $totalPlayersCount++;
        $totalAcademyXp += (int)($u['xp'] ?? 0);
    }
    usort($players, function($a, $b) {
        return ((int)($b['xp'] ?? 0)) <=> ((int)($a['xp'] ?? 0));
    });
}

// Find current user's rank
$myRank = null;
$myPlayerObj = null;
foreach ($players as $idx => $p) {
    if ((int)$p['id'] === $userId) {
        $myRank = $idx + 1;
        $myPlayerObj = $p;
        break;
    }
}

// If filtered out, find user's global rank
if ($myRank === null && !$isCoach) {
    $allQuery = "
        SELECT u.id
        FROM users u
        WHERE u.role = 'player'
        ORDER BY FIELD(u.unlocked_tier, 'Very Hard', 'Hard', 'Medium', 'Easy'), u.xp DESC, u.id ASC
    ";
    $allRes = $conn->query($allQuery)->fetch_all(MYSQLI_ASSOC);
    foreach ($allRes as $idx => $p) {
        if ((int)$p['id'] === $userId) {
            $myRank = $idx + 1;
            break;
        }
    }
}

// Top 3 for Podium (from current filtered view or overall)
$podium1 = $players[0] ?? null;
$podium2 = $players[1] ?? null;
$podium3 = $players[2] ?? null;

// User profile photo helper
$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academy Leaderboard — Kickstart Football</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Hero Banner */
        .lb-hero {
            background: radial-gradient(circle at 10% 15%, rgba(184, 255, 101, 0.18), transparent 50%),
                        radial-gradient(circle at 90% 85%, rgba(116, 230, 189, 0.15), transparent 45%),
                        linear-gradient(135deg, rgba(20, 52, 38, 0.85), rgba(7, 21, 16, 0.95));
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 28px 32px;
            margin-bottom: 26px;
            backdrop-filter: blur(20px);
            box-shadow: 0 16px 45px rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        .lb-hero-title {
            font-family: 'Outfit', sans-serif;
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .lb-hero-desc {
            font-size: 13.5px;
            color: var(--text-muted);
            margin-top: 6px;
            max-width: 580px;
            line-height: 1.5;
        }

        /* Overview Stats Row */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }
        @media(max-width: 900px){
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media(max-width: 500px){
            .stats-grid { grid-template-columns: 1fr; }
        }
        .stat-card {
            background: rgba(14, 33, 26, 0.72);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 18px 22px;
            backdrop-filter: blur(14px);
            transition: transform .2s, border-color .2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            border-color: rgba(184, 255, 101, 0.35);
        }
        .stat-card small {
            display: block;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .stat-card strong {
            font-family: 'Outfit', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #fff;
        }

        /* Podium Section */
        .podium-container {
            display: grid;
            grid-template-columns: 1fr 1.15fr 1fr;
            gap: 16px;
            align-items: end;
            margin-bottom: 34px;
        }
        @media(max-width: 768px){
            .podium-container {
                grid-template-columns: 1fr;
                gap: 14px;
            }
        }
        .podium-card {
            background: rgba(14, 33, 26, 0.75);
            border: 1px solid var(--border);
            border-radius: 22px;
            padding: 24px 20px;
            text-align: center;
            backdrop-filter: blur(18px);
            position: relative;
            transition: all 0.25s ease;
        }
        .podium-card:hover {
            transform: translateY(-4px);
        }
        .podium-first {
            border-color: rgba(254, 240, 138, 0.5);
            background: radial-gradient(circle at 50% 10%, rgba(250, 204, 21, 0.16), transparent 70%),
                        linear-gradient(180deg, rgba(28, 54, 38, 0.9), rgba(10, 26, 18, 0.95));
            box-shadow: 0 14px 40px rgba(234, 179, 8, 0.15);
            padding-top: 32px;
            padding-bottom: 30px;
        }
        .podium-second {
            border-color: rgba(226, 232, 240, 0.4);
            background: radial-gradient(circle at 50% 10%, rgba(203, 213, 225, 0.12), transparent 70%),
                        linear-gradient(180deg, rgba(20, 42, 32, 0.85), rgba(8, 22, 16, 0.9));
        }
        .podium-third {
            border-color: rgba(251, 146, 60, 0.4);
            background: radial-gradient(circle at 50% 10%, rgba(249, 115, 22, 0.12), transparent 70%),
                        linear-gradient(180deg, rgba(20, 42, 32, 0.85), rgba(8, 22, 16, 0.9));
        }

        .podium-badge-rank {
            position: absolute;
            top: -14px;
            left: 50%;
            transform: translateX(-50%);
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.4);
        }
        .rank-gold {
            background: linear-gradient(135deg, #facc15, #ca8a04);
            color: #000;
        }
        .rank-silver {
            background: linear-gradient(135deg, #e2e8f0, #94a3b8);
            color: #0f172a;
        }
        .rank-bronze {
            background: linear-gradient(135deg, #fb923c, #c2410c);
            color: #fff;
        }

        .podium-avatar {
            width: 74px;
            height: 74px;
            border-radius: 50%;
            margin: 0 auto 12px;
            position: relative;
            background: #0d2a1f;
            border: 3px solid rgba(255, 255, 255, 0.2);
            overflow: hidden;
            display: grid;
            place-items: center;
            font-size: 26px;
            font-weight: 800;
            color: #fff;
        }
        .podium-first .podium-avatar {
            width: 86px;
            height: 86px;
            border-color: #facc15;
            box-shadow: 0 0 25px rgba(250, 204, 21, 0.4);
        }
        .podium-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .podium-name {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 2px;
        }
        .podium-user {
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 10px;
        }
        .podium-xp {
            font-family: 'Outfit', sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: var(--green);
            margin-top: 4px;
        }

        /* Tier Pill Badges */
        .tier-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .tier-easy {
            background: rgba(184, 255, 101, 0.15);
            color: var(--green);
            border: 1px solid rgba(184, 255, 101, 0.35);
        }
        .tier-medium {
            background: rgba(56, 189, 248, 0.16);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.35);
        }
        .tier-hard {
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        .tier-very-hard {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(168, 85, 247, 0.2));
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.4);
        }

        /* Filter Controls */
        .filter-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .filter-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .ftab {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: var(--text-light);
            text-decoration: none;
            transition: all .2s;
        }
        .ftab:hover {
            background: rgba(184, 255, 101, 0.12);
            color: var(--green);
        }
        .ftab.active {
            background: var(--green);
            color: #071510;
            border-color: var(--green);
            box-shadow: 0 4px 14px rgba(184, 255, 101, 0.25);
        }

        .filter-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .sort-select {
            background: #0d261d;
            border: 1px solid rgba(255,255,255,0.15);
            color: #fff;
            padding: 8px 14px;
            border-radius: 12px;
            font-size: 13px;
            font-family: inherit;
            font-weight: 700;
            outline: none;
            cursor: pointer;
        }

        /* Search Bar */
        .search-box {
            position: relative;
            min-width: 240px;
        }
        .search-box input {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 8px 14px 8px 36px;
            color: #fff;
            font-size: 13px;
            outline: none;
            transition: border-color .2s;
        }
        .search-box input:focus {
            border-color: var(--green);
        }
        .search-box svg {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            fill: none;
            stroke: var(--text-muted);
            stroke-width: 2;
        }

        /* Leaderboard Table */
        .lb-card {
            background: rgba(14, 33, 26, 0.72);
            border: 1px solid var(--border);
            border-radius: 22px;
            overflow: hidden;
            backdrop-filter: blur(16px);
            box-shadow: 0 16px 40px rgba(0,0,0,0.3);
        }
        .lb-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .lb-table th {
            background: rgba(0,0,0,0.3);
            color: var(--text-muted);
            font-size: 11.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            padding: 14px 20px;
            border-bottom: 1px solid var(--border);
        }
        .lb-table td {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: #fff;
            vertical-align: middle;
            font-size: 13.5px;
        }
        .lb-table tr:last-child td {
            border-bottom: none;
        }
        .lb-table tr {
            transition: background 0.15s;
        }
        .lb-table tr:hover {
            background: rgba(184, 255, 101, 0.04);
        }
        .lb-row-self {
            background: rgba(184, 255, 101, 0.08) !important;
            border-left: 3px solid var(--green);
        }

        .rank-cell {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            width: 70px;
        }
        .rank-num-1 { color: #facc15; }
        .rank-num-2 { color: #cbd5e1; }
        .rank-num-3 { color: #fb923c; }

        .player-cell {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .player-pfp {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: #0d2a1f;
            border: 1.5px solid rgba(255,255,255,0.15);
            display: grid;
            place-items: center;
            font-weight: 800;
            font-size: 15px;
            color: #fff;
            overflow: hidden;
            flex-shrink: 0;
        }
        .player-pfp img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .player-name-wrap {
            min-width: 0;
        }
        .player-fullname {
            font-weight: 800;
            font-size: 14.5px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .player-sub {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }
        .you-chip {
            background: var(--green);
            color: #071510;
            font-size: 10px;
            font-weight: 900;
            padding: 2px 7px;
            border-radius: 8px;
            letter-spacing: 0.5px;
        }

        .xp-cell-wrap {
            display: flex;
            flex-direction: column;
            gap: 5px;
            min-width: 140px;
        }
        .xp-val {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: 15px;
            color: var(--green);
        }
        .xp-mini-track {
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        .xp-mini-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--green), #fef08a);
            border-radius: 10px;
        }

        /* Empty State */
        .empty-leaderboard {
            text-align: center;
            padding: 50px 20px;
            color: var(--text-muted);
        }
        .empty-icon {
            font-size: 44px;
            margin-bottom: 12px;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'leaderboard';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <!-- Top Navigation Bar -->
        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;display:flex;align-items:center;gap:8px;">
                <span>🏆</span> Academy Rankings &amp; Baller Leaderboard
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

            <!-- Hero Banner -->
            <div class="lb-hero">
                <div>
                    <div class="lb-hero-title">
                        <span>🏆</span> Kickstart Academy Leaderboard
                    </div>
                    <p class="lb-hero-desc">
                        Official standings ranked by <strong>unlocked Difficulty Level</strong> and <strong>Total Experience Points (XP)</strong>. Earn XP through lessons and complete evidence assessments with your coach to climb to the top!
                    </p>
                </div>
                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <?php if (!$isCoach): ?>
                        <a href="lessons.php" style="background:var(--green);color:#071510;text-decoration:none;font-weight:800;font-size:13.5px;padding:12px 20px;border-radius:14px;box-shadow:0 6px 20px rgba(184,255,101,0.25);display:inline-flex;align-items:center;gap:6px;">
                            <span>⚽ Train &amp; Earn XP</span>
                            <span>&rarr;</span>
                        </a>
                    <?php else: ?>
                        <a href="coach.php" style="background:var(--green);color:#071510;text-decoration:none;font-weight:800;font-size:13.5px;padding:12px 20px;border-radius:14px;box-shadow:0 6px 20px rgba(184,255,101,0.25);display:inline-flex;align-items:center;gap:6px;">
                            <span>📋 Coach Assessment Hub</span>
                            <span>&rarr;</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <small>🥇 Top Baller</small>
                    <strong><?= $podium1 ? htmlspecialchars(explode(' ', $podium1['full_name'])[0]) : 'None yet' ?></strong>
                    <div style="font-size:12px;color:var(--green);margin-top:2px;">
                        <?= $podium1 ? ($podium1['xp'] . ' XP • ' . $podium1['unlocked_tier']) : 'Awaiting players' ?>
                    </div>
                </div>

                <div class="stat-card">
                    <small>⚡ Total Academy XP</small>
                    <strong><?= number_format($totalAcademyXp) ?> XP</strong>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
                        Accumulated by squad
                    </div>
                </div>

                <div class="stat-card">
                    <small>👥 Registered Players</small>
                    <strong><?= $totalPlayersCount ?> Ballers</strong>
                    <div style="font-size:12px;color:var(--mint);margin-top:2px;">
                        Competing in academy
                    </div>
                </div>

                <div class="stat-card">
                    <small>🎖 <?= $isCoach ? 'Your Coach Role' : 'Your Standing' ?></small>
                    <?php if (!$isCoach): ?>
                        <strong><?= $myRank ? ('#' . $myRank) : 'Unranked' ?></strong>
                        <div style="font-size:12px;color:var(--green);margin-top:2px;">
                            <?= htmlspecialchars($user['unlocked_tier'] ?? 'Easy') ?> Tier • <?= (int)$user['xp'] ?> XP
                        </div>
                    <?php else: ?>
                        <strong>Academy Coach</strong>
                        <div style="font-size:12px;color:var(--mint);margin-top:2px;">
                            Official Evaluator
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Top 3 Podium (Shown if players >= 1) -->
            <?php if (!empty($players)): ?>
            <div class="podium-container">

                <!-- 2nd Place -->
                <?php if ($podium2): 
                    $p2Pic = !empty($podium2['profile_picture']) && kickstartHasUpload($podium2['profile_picture']) ? 'uploads/' . htmlspecialchars($podium2['profile_picture']) : null;
                    $p2Init = strtoupper(substr($podium2['full_name'], 0, 1) . substr(explode(' ', $podium2['full_name'])[1] ?? '', 0, 1));
                ?>
                <div class="podium-card podium-second">
                    <div class="podium-badge-rank rank-silver">🥈 #2 Silver</div>
                    <div class="podium-avatar">
                        <?php if ($p2Pic): ?>
                            <img src="<?= $p2Pic ?>" alt="">
                        <?php else: ?>
                            <?= $p2Init ?>
                        <?php endif; ?>
                    </div>
                    <div class="podium-name"><?= htmlspecialchars($podium2['full_name']) ?></div>
                    <div class="podium-user">@<?= htmlspecialchars($podium2['username']) ?> &bull; <?= htmlspecialchars($podium2['position']) ?></div>
                    <div style="margin-bottom:8px;">
                        <span class="tier-pill tier-<?= strtolower(str_replace(' ', '-', $podium2['unlocked_tier'])) ?>">
                            <?= htmlspecialchars($podium2['unlocked_tier']) ?>
                        </span>
                    </div>
                    <div class="podium-xp"><?= $podium2['xp'] ?> XP</div>
                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:4px;">
                        <?= (int)$podium2['completed_lessons'] ?> lessons done
                    </div>
                </div>
                <?php else: ?>
                <div class="podium-card" style="opacity:0.4;border-style:dashed;">
                    <div class="podium-badge-rank rank-silver">🥈 #2 Spot</div>
                    <div class="podium-avatar">?</div>
                    <div class="podium-name">Empty Spot</div>
                    <div class="podium-user">Train to claim #2!</div>
                </div>
                <?php endif; ?>

                <!-- 1st Place (Champion) -->
                <?php if ($podium1): 
                    $p1Pic = !empty($podium1['profile_picture']) && kickstartHasUpload($podium1['profile_picture']) ? 'uploads/' . htmlspecialchars($podium1['profile_picture']) : null;
                    $p1Init = strtoupper(substr($podium1['full_name'], 0, 1) . substr(explode(' ', $podium1['full_name'])[1] ?? '', 0, 1));
                ?>
                <div class="podium-card podium-first">
                    <div class="podium-badge-rank rank-gold">👑 #1 Champion</div>
                    <div class="podium-avatar">
                        <?php if ($p1Pic): ?>
                            <img src="<?= $p1Pic ?>" alt="">
                        <?php else: ?>
                            <?= $p1Init ?>
                        <?php endif; ?>
                    </div>
                    <div class="podium-name" style="font-size:19px;"><?= htmlspecialchars($podium1['full_name']) ?></div>
                    <div class="podium-user">@<?= htmlspecialchars($podium1['username']) ?> &bull; <?= htmlspecialchars($podium1['position']) ?> #<?= (int)$podium1['jersey_number'] ?></div>
                    <div style="margin-bottom:8px;">
                        <span class="tier-pill tier-<?= strtolower(str_replace(' ', '-', $podium1['unlocked_tier'])) ?>" style="font-size:12.5px;padding:5px 14px;">
                            ⭐ <?= htmlspecialchars($podium1['unlocked_tier']) ?> Tier
                        </span>
                    </div>
                    <div class="podium-xp" style="font-size:24px;"><?= $podium1['xp'] ?> XP</div>
                    <div style="font-size:12px;color:var(--text-light);margin-top:4px;">
                        🔥 <?= (int)$podium1['streak_days'] ?> day streak &bull; <?= (int)$podium1['completed_lessons'] ?> lessons
                    </div>
                </div>
                <?php endif; ?>

                <!-- 3rd Place -->
                <?php if ($podium3): 
                    $p3Pic = !empty($podium3['profile_picture']) && kickstartHasUpload($podium3['profile_picture']) ? 'uploads/' . htmlspecialchars($podium3['profile_picture']) : null;
                    $p3Init = strtoupper(substr($podium3['full_name'], 0, 1) . substr(explode(' ', $podium3['full_name'])[1] ?? '', 0, 1));
                ?>
                <div class="podium-card podium-third">
                    <div class="podium-badge-rank rank-bronze">🥉 #3 Bronze</div>
                    <div class="podium-avatar">
                        <?php if ($p3Pic): ?>
                            <img src="<?= $p3Pic ?>" alt="">
                        <?php else: ?>
                            <?= $p3Init ?>
                        <?php endif; ?>
                    </div>
                    <div class="podium-name"><?= htmlspecialchars($podium3['full_name']) ?></div>
                    <div class="podium-user">@<?= htmlspecialchars($podium3['username']) ?> &bull; <?= htmlspecialchars($podium3['position']) ?></div>
                    <div style="margin-bottom:8px;">
                        <span class="tier-pill tier-<?= strtolower(str_replace(' ', '-', $podium3['unlocked_tier'])) ?>">
                            <?= htmlspecialchars($podium3['unlocked_tier']) ?>
                        </span>
                    </div>
                    <div class="podium-xp"><?= $podium3['xp'] ?> XP</div>
                    <div style="font-size:11.5px;color:var(--text-muted);margin-top:4px;">
                        <?= (int)$podium3['completed_lessons'] ?> lessons done
                    </div>
                </div>
                <?php else: ?>
                <div class="podium-card" style="opacity:0.4;border-style:dashed;">
                    <div class="podium-badge-rank rank-bronze">🥉 #3 Spot</div>
                    <div class="podium-avatar">?</div>
                    <div class="podium-name">Empty Spot</div>
                    <div class="podium-user">Train to claim #3!</div>
                </div>
                <?php endif; ?>

            </div>
            <?php endif; ?>

            <!-- Filter and Search Bar -->
            <div class="filter-bar">
                <div class="filter-tabs">
                    <a href="leaderboard.php?tier=All&sort=<?= urlencode($sortBy) ?>" class="ftab <?= ($tierFilter === 'All') ? 'active' : '' ?>">
                        🌐 All Tiers
                    </a>
                    <a href="leaderboard.php?tier=Very+Hard&sort=<?= urlencode($sortBy) ?>" class="ftab <?= ($tierFilter === 'Very Hard') ? 'active' : '' ?>">
                        🔥 Very Hard
                    </a>
                    <a href="leaderboard.php?tier=Hard&sort=<?= urlencode($sortBy) ?>" class="ftab <?= ($tierFilter === 'Hard') ? 'active' : '' ?>">
                        💎 Hard
                    </a>
                    <a href="leaderboard.php?tier=Medium&sort=<?= urlencode($sortBy) ?>" class="ftab <?= ($tierFilter === 'Medium') ? 'active' : '' ?>">
                        ⚡ Medium
                    </a>
                    <a href="leaderboard.php?tier=Easy&sort=<?= urlencode($sortBy) ?>" class="ftab <?= ($tierFilter === 'Easy') ? 'active' : '' ?>">
                        🌱 Easy
                    </a>
                </div>

                <div class="filter-actions">
                    <div class="search-box">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                        <input type="text" id="lbSearchInput" placeholder="Filter by player or position..." oninput="filterLeaderboardTable()">
                    </div>

                    <select class="sort-select" onchange="window.location='leaderboard.php?tier=<?= urlencode($tierFilter) ?>&sort=' + this.value">
                        <option value="level_xp" <?= ($sortBy === 'level_xp') ? 'selected' : '' ?>>Sort: Level &amp; XP</option>
                        <option value="xp_only" <?= ($sortBy === 'xp_only') ? 'selected' : '' ?>>Sort: Pure XP Points</option>
                        <option value="lessons" <?= ($sortBy === 'lessons') ? 'selected' : '' ?>>Sort: Completed Lessons</option>
                    </select>
                </div>
            </div>

            <!-- Leaderboard Rankings Table -->
            <div class="lb-card">
                <?php if (empty($players)): ?>
                    <div class="empty-leaderboard">
                        <div class="empty-icon">⚽</div>
                        <h3 style="font-family:'Outfit',sans-serif;font-size:18px;color:#fff;margin-bottom:6px;">No players found in this filter</h3>
                        <p style="font-size:13px;color:var(--text-muted);max-width:400px;margin:0 auto 16px;">
                            Try selecting "All Tiers" or clear your search term to see current academy players.
                        </p>
                        <a href="leaderboard.php" class="ftab active">View All Players</a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="lb-table" id="lbTable">
                            <thead>
                                <tr>
                                    <th style="width:70px;">Rank</th>
                                    <th>Player</th>
                                    <th>Difficulty Tier</th>
                                    <th>Journey Level</th>
                                    <th>Experience (XP)</th>
                                    <th>Completed</th>
                                    <th>Streak</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($players as $idx => $p): 
                                    $rankNum = $idx + 1;
                                    $isMe = ((int)$p['id'] === $userId);
                                    $pPic = !empty($p['profile_picture']) && kickstartHasUpload($p['profile_picture']) ? 'uploads/' . htmlspecialchars($p['profile_picture']) : null;
                                    $pInit = strtoupper(substr($p['full_name'], 0, 1) . substr(explode(' ', $p['full_name'])[1] ?? '', 0, 1));
                                    $tierClass = strtolower(str_replace(' ', '-', $p['unlocked_tier']));
                                    
                                    // Mini XP progress calculation toward next tier
                                    $reqXpForNext = 150;
                                    if ($p['unlocked_tier'] === 'Medium') $reqXpForNext = 350;
                                    elseif ($p['unlocked_tier'] === 'Hard') $reqXpForNext = 600;
                                    elseif ($p['unlocked_tier'] === 'Very Hard') $reqXpForNext = 1000;
                                    $xpProgressPct = min(100, round(($p['xp'] / max(1, $reqXpForNext)) * 100));
                                ?>
                                <tr class="lb-row-item <?= $isMe ? 'lb-row-self' : '' ?>"
                                    id="lb-row-<?= $p['id'] ?>"
                                    data-name="<?= strtolower(htmlspecialchars($p['full_name'])) ?>"
                                    data-user="<?= strtolower(htmlspecialchars($p['username'])) ?>"
                                    data-pos="<?= strtolower(htmlspecialchars($p['position'])) ?>">
                                    
                                    <!-- Rank Number -->
                                    <td class="rank-cell">
                                        <?php if ($rankNum === 1): ?>
                                            <span class="rank-num-1">🥇 #1</span>
                                        <?php elseif ($rankNum === 2): ?>
                                            <span class="rank-num-2">🥈 #2</span>
                                        <?php elseif ($rankNum === 3): ?>
                                            <span class="rank-num-3">🥉 #3</span>
                                        <?php else: ?>
                                            <span style="color:var(--text-muted);">#<?= $rankNum ?></span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Player Info -->
                                    <td>
                                        <div class="player-cell">
                                            <div class="player-pfp">
                                                <?php if ($pPic): ?>
                                                    <img src="<?= $pPic ?>" alt="">
                                                <?php else: ?>
                                                    <?= $pInit ?>
                                                <?php endif; ?>
                                            </div>
                                            <div class="player-name-wrap">
                                                <div class="player-fullname">
                                                    <span><?= htmlspecialchars($p['full_name']) ?></span>
                                                    <?php if ($isMe): ?>
                                                        <span class="you-chip">YOU</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="player-sub">
                                                    @<?= htmlspecialchars($p['username']) ?> &bull; <?= htmlspecialchars($p['position']) ?> #<?= (int)$p['jersey_number'] ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Tier Badge -->
                                    <td>
                                        <span class="tier-pill tier-<?= $tierClass ?>">
                                            <?= htmlspecialchars($p['unlocked_tier']) ?>
                                        </span>
                                    </td>

                                    <!-- Level Title -->
                                    <td>
                                        <span style="font-weight:700;color:var(--text-light);font-size:13px;">
                                            <?= htmlspecialchars($p['level_name'] ?: 'Level 1: First Touches') ?>
                                        </span>
                                    </td>

                                    <!-- Experience Points -->
                                    <td>
                                        <div class="xp-cell-wrap">
                                            <span class="xp-val"><?= number_format($p['xp']) ?> XP</span>
                                            <div class="xp-mini-track" title="<?= $p['xp'] ?> / <?= $reqXpForNext ?> XP to next milestone">
                                                <div class="xp-mini-fill" style="width: <?= $xpProgressPct ?>%;"></div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Completed Lessons -->
                                    <td>
                                        <span style="font-weight:700;color:#fff;">
                                            <?= (int)$p['completed_lessons'] ?>
                                        </span>
                                        <span style="color:var(--text-muted);font-size:11.5px;"> lessons</span>
                                    </td>

                                    <!-- Training Streak -->
                                    <td>
                                        <span style="font-weight:700;color:#fde047;">
                                            🔥 <?= (int)$p['streak_days'] ?>d
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Helpful Information Card -->
            <div style="margin-top:24px;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:18px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;">
                <div>
                    <h4 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:800;color:#fff;margin-bottom:4px;">
                        📈 How Ranking Works
                    </h4>
                    <p style="font-size:12.5px;color:var(--text-muted);max-width:640px;line-height:1.5;">
                        Players are ranked primarily by their <strong>Unlocked Difficulty Tier</strong> (Very Hard &gt; Hard &gt; Medium &gt; Easy), followed by <strong>Total Experience Points (XP)</strong> and verified lesson completions. Complete practice drills and submit video evidence to your coach to unlock higher tiers!
                    </p>
                </div>
                <a href="profile.php" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.15);color:#fff;padding:10px 18px;border-radius:12px;font-size:13px;font-weight:700;text-decoration:none;transition:background 0.2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.06)'">
                    View My Tier Status &rarr;
                </a>
            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<!-- ── Firebase Frontend SDK & Client ── -->
<script src="https://www.gstatic.com/firebasejs/10.8.0/firebase-app-compat.js"></script>
<script src="https://www.gstatic.com/firebasejs/10.8.0/firebase-firestore-compat.js"></script>
<script src="firebase_config.js"></script>

<script>
function filterLeaderboardTable() {
    const q = document.getElementById('lbSearchInput').value.toLowerCase().trim();
    const rows = document.querySelectorAll('.lb-row-item');

    rows.forEach(r => {
        const name = r.getAttribute('data-name') || '';
        const user = r.getAttribute('data-user') || '';
        const pos  = r.getAttribute('data-pos') || '';

        if (name.includes(q) || user.includes(q) || pos.includes(q)) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}

// Live Firestore Real-Time XP Sync
document.addEventListener('DOMContentLoaded', () => {
    if (window.KickstartFirebase && typeof window.KickstartFirebase.listenLeaderboard === 'function') {
        KickstartFirebase.listenLeaderboard((users) => {
            if (!Array.isArray(users)) return;
            users.forEach(u => {
                const row = document.getElementById(`lb-row-${u.id}`);
                if (row) {
                    const xpEl = row.querySelector('.xp-val');
                    if (xpEl && u.xp !== undefined) {
                        xpEl.textContent = parseInt(u.xp, 10).toLocaleString() + ' XP';
                    }
                }
            });
        });
    }
});
</script>

</body>
</html>

