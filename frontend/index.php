<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];

// Check user role - Coaches do not have player homepage
$isCoach = ($user['role'] === 'coach' || $user['role'] === 'admin');
if ($isCoach) {
    header('Location: coach.php');
    exit();
}

/* â”€â”€ Progress statistics â”€â”€ */
$totalLessons = 18;
$completed = 0;
$inReview = 0;

if ($conn) {
    $totRes = @$conn->query("SELECT COUNT(*) as cnt FROM lessons")->fetch_assoc();
    if ($totRes) $totalLessons = max(1, (int)$totRes['cnt']);

    $stmtC = @$conn->prepare("SELECT COUNT(*) FROM progress WHERE user_id = ?");
    if ($stmtC) {
        $stmtC->bind_param("i", $userId);
        $stmtC->execute();
        $completed = (int)$stmtC->get_result()->fetch_row()[0];
    }

    $stmtR = @$conn->prepare("SELECT COUNT(*) FROM level_requests WHERE user_id = ? AND status = 'pending'");
    if ($stmtR) {
        $stmtR->bind_param("i", $userId);
        $stmtR->execute();
        $inReview = (int)$stmtR->get_result()->fetch_row()[0];
    }
}
$pct = round(($completed / $totalLessons) * 100);

/* â”€â”€ Rank & Level Journey Calculation â”€â”€ */
$xp = (int)($user['xp'] ?? 0);
$rank = 'Rookie Baller';
$nextRank = 'Rising Playmaker';
$nextXP = 250;

if ($xp >= 800) {
    $rank = 'Academy Pro';
    $nextRank = 'Master Playmaker';
    $nextXP = 1500;
} elseif ($xp >= 500) {
    $rank = 'Team Starter';
    $nextRank = 'Academy Pro';
    $nextXP = 800;
} elseif ($xp >= 250) {
    $rank = 'Rising Playmaker';
    $nextRank = 'Team Starter';
    $nextXP = 500;
}
$xpPct = min(100, round(($xp / $nextXP) * 100));

/* â”€â”€ Lessons (First 3 for "Start with the basics") â”€â”€ */
$timeMap = [
    1 => "5 min", 2 => "7 min", 3 => "6 min", 4 => "8 min", 5 => "10 min",
    6 => "12 min", 7 => "10 min", 8 => "8 min", 9 => "9 min", 10 => "11 min"
];

$lessons = [];
$nextLesson = null;

if ($conn) {
    $stmtL = @$conn->prepare("
        SELECT l.*,
               CASE WHEN p.id IS NOT NULL THEN 1 ELSE 0 END AS done
        FROM lessons l
        LEFT JOIN progress p ON l.id = p.lesson_id AND p.user_id = ?
        ORDER BY l.id LIMIT 3
    ");
    if ($stmtL) {
        $stmtL->bind_param("i", $userId);
        $stmtL->execute();
        $lessonsRes = $stmtL->get_result();

        while ($r = $lessonsRes->fetch_assoc()) {
            $imgNum = (($r['id'] - 1) % 3) + 1;
            $r['img']  = "images/lesson" . $imgNum . ".jpg";
            $r['time'] = $timeMap[$r['id']] ?? "8 min";
            if (!$nextLesson && !$r['done']) {
                $nextLesson = $r;
            }
            $lessons[] = $r;
        }
    }
}

// Cloud Firestore Fallback if MySQL is unavailable
if (empty($lessons) && isset($firestore)) {
    $fLessons = array_slice($firestore->getAllLessons(), 0, 3);
    foreach ($fLessons as $r) {
        $id = (int)($r['id'] ?? 1);
        $imgNum = (($id - 1) % 3) + 1;
        $r['img'] = "images/lesson" . $imgNum . ".jpg";
        $r['time'] = $timeMap[$id] ?? "8 min";
        $r['done'] = 0;
        if (!$nextLesson) $nextLesson = $r;
        $lessons[] = $r;
    }
}
if (!$nextLesson && $lessons) {
    $nextLesson = $lessons[0];
}

$firstName = explode(' ', trim($user['full_name']))[0];
$todayDate = date('l, M j');

// Profile picture path resolution
$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
$userInitials = strtoupper(substr($firstName, 0, 1) . substr(explode(' ', trim($user['full_name']))[1] ?? '', 0, 1));
if (empty($userInitials)) $userInitials = 'AM';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kickstart — Overview</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        /* Breadcrumb and Topbar Additions */
        .topbar-custom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
        }
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13.5px;
            color: var(--text-muted);
            font-weight: 600;
        }
        .breadcrumb-curr {
            color: #fff;
            font-weight: 700;
        }
        .topbar-stats {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .topbar-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            color: #fff;
            backdrop-filter: blur(10px);
        }
        .topbar-pill .pill-icon {
            font-size: 14px;
        }

        /* Welcome Greeting Header */
        .welcome-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 24px;
        }
        .journey-tag {
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: var(--mint);
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .welcome-heading {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(26px, 3.2vw, 36px);
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.5px;
            margin-bottom: 6px;
        }
        .welcome-sub {
            font-size: 14px;
            color: var(--text-muted);
        }
        .welcome-date {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            padding: 8px 14px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            border-radius: 12px;
            white-space: nowrap;
        }
        .welcome-date svg {
            stroke: var(--text-muted);
        }

        /* Hero Card Banner */
        .hero-banner-new {
            background: radial-gradient(circle at 85% 30%, rgba(243, 178, 51, 0.25), transparent 60%),
                        linear-gradient(135deg, rgba(104, 19, 51, 0.82) 0%, rgba(35, 10, 20, 0.88) 100%);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid rgba(243, 178, 51, 0.32);
            border-radius: 24px;
            padding: 38px 42px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 24px;
            align-items: center;
            position: relative;
            overflow: hidden;
            margin-bottom: 24px;
            box-shadow: 0 16px 45px rgba(0, 0, 0, 0.45);
        }
        @media(max-width: 900px){
            .hero-banner-new {
                grid-template-columns: 1fr;
                padding: 28px 24px;
            }
        }
        .hero-touch-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--green);
            margin-bottom: 12px;
        }
        .hero-touch-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--green);
            box-shadow: 0 0 10px var(--green);
        }
        .hero-headline {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(28px, 3.4vw, 40px);
            font-weight: 800;
            line-height: 1.18;
            color: #fff;
            margin-bottom: 14px;
            letter-spacing: -0.5px;
        }
        .hero-desc {
            font-size: 14.5px;
            line-height: 1.55;
            color: var(--text-light);
            max-width: 520px;
            margin-bottom: 24px;
        }
        .hero-btn-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }
        .hero-btn-lime {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--green);
            color: #071510;
            font-weight: 800;
            font-size: 14px;
            padding: 12px 24px;
            border-radius: 24px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 8px 24px rgba(243, 178, 51, 0.35);
            border: none;
            cursor: pointer;
        }
        .hero-btn-lime:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(243, 178, 51, 0.5);
        }
        .hero-btn-ghost {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            padding: 12px 22px;
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.15);
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .hero-btn-ghost:hover {
            background: rgba(255, 255, 255, 0.14);
            border-color: rgba(255, 255, 255, 0.3);
        }

        /* 4 Quick Stat Cards */
        .stat-cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 26px;
        }
        @media(max-width: 992px){
            .stat-cards-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media(max-width: 540px){
            .stat-cards-grid { grid-template-columns: 1fr; }
        }
        .home-stat-card {
            background: var(--glass-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 16px;
            backdrop-filter: blur(15px);
            transition: transform 0.2s, border-color 0.2s;
        }
        .home-stat-card:hover {
            transform: translateY(-2px);
            border-color: rgba(243, 178, 51, 0.4);
        }
        .stat-icon-box {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .box-green {
            background: rgba(243, 178, 51, 0.16);
            color: var(--gold);
            border: 1px solid rgba(243, 178, 51, 0.35);
        }
        .box-blue {
            background: rgba(96, 165, 250, 0.16);
            color: #93c5fd;
            border: 1px solid rgba(96, 165, 250, 0.3);
        }
        .box-peach {
            background: rgba(251, 146, 60, 0.16);
            color: #fdba74;
            border: 1px solid rgba(251, 146, 60, 0.3);
        }
        .box-orange {
            background: rgba(245, 158, 11, 0.16);
            color: #fcd34d;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .stat-meta {
            min-width: 0;
        }
        .stat-title {
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            margin-bottom: 3px;
        }
        .stat-num-row {
            display: flex;
            align-items: baseline;
            gap: 6px;
            margin-bottom: 2px;
        }
        .stat-num {
            font-family: 'Outfit', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            line-height: 1.1;
        }
        .stat-unit {
            font-family: 'Outfit', sans-serif;
            font-size: 13px;
            font-weight: 700;
            color: var(--green);
        }
        .stat-subtext {
            font-family: 'DM Sans', sans-serif;
            font-size: 11.5px;
            font-weight: 500;
            color: var(--text-muted);
            line-height: 1.3;
        }

        /* Bottom Split Section */
        .bottom-split-section {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
        }
        @media(max-width: 960px){
            .bottom-split-section { grid-template-columns: 1fr; }
        }
        .feature-card {
            background: var(--glass-card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 24px;
            backdrop-filter: blur(15px);
        }
        .feature-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 14px;
            margin-bottom: 18px;
            padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }
        .feature-card-title {
            font-family: 'Outfit', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
        }
        .feature-card-sub {
            font-size: 12.5px;
            color: var(--text-muted);
        }
        .feature-card-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--green);
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
            transition: opacity 0.15s;
        }
        .feature-card-action:hover {
            text-decoration: underline;
        }
        .feature-trend-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            display: grid;
            place-items: center;
            color: var(--mint);
        }

        /* Basic Lessons Mini List */
        .basics-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .basic-lesson-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .basic-lesson-item:hover {
            background: rgba(255, 255, 255, 0.06);
            border-color: rgba(243, 178, 51, 0.4);
            transform: translateX(3px);
        }
        .basic-thumb {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            object-fit: cover;
            flex-shrink: 0;
        }
        .basic-info {
            flex: 1;
            min-width: 0;
        }
        .basic-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .basic-time {
            font-size: 11.5px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* Level Journey Detail Box */
        .level-journey-content {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .level-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 16px;
            background: rgba(243, 178, 51, 0.16);
            color: var(--gold);
            border: 1px solid rgba(243, 178, 51, 0.35);
            font-size: 12.5px;
            font-weight: 800;
            align-self: flex-start;
        }
        .level-bar-wrap {
            height: 9px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            overflow: hidden;
        }
        .level-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--gold), #fbbf24);
            border-radius: 12px;
            transition: width 0.6s ease;
        }
        .level-meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: var(--text-muted);
            font-weight: 600;
        }
        .level-meta-row strong {
            color: #fff;
        }
        .level-next-tip {
            font-size: 12.5px;
            color: var(--text-light);
            line-height: 1.5;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            padding: 12px 14px;
            border-radius: 12px;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'overview';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <!-- Topbar matching screenshot -->
        <header class="topbar">
            <div class="topbar-custom">
                <!-- Left: Breadcrumb -->
                <div class="breadcrumb">
                    <span>Kickstart</span>
                    <span style="opacity:0.4;">&rsaquo;</span>
                    <span class="breadcrumb-curr">Overview</span>
                </div>

                <!-- Right: Streak, XP, User Pill -->
                <div class="topbar-stats">
                    <div class="topbar-pill" title="Current streak">
                        <span class="pill-icon">🔥</span>
                        <span><?= (int)$user['streak_days'] ?> day streak</span>
                    </div>

                    <div class="topbar-pill" title="Total experience earned">
                        <span class="pill-icon">⚡</span>
                        <span><?= (int)$user['xp'] ?> XP</span>
                    </div>

                    <div class="topbar-user" id="topbarUser" tabindex="0" role="button" aria-haspopup="true" aria-expanded="false">
                        <div class="topbar-avatar">
                            <?php if ($profilePicSrc): ?>
                                <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($firstName) ?>">
                            <?php else: ?>
                                <span><?= htmlspecialchars($userInitials) ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="topbar-name"><?= htmlspecialchars($firstName) ?></span>

                        <div class="user-dropdown" id="userDropdown">
                            <a href="profile.php">👤 &nbsp;Player Profile</a>
                            <a href="progress.php">📈 &nbsp;My Progress</a>
                            <a href="leaderboard.php">🏆 &nbsp;Leaderboard</a>
                            <a href="pitch.php">🏟 &nbsp;Pitch &amp; Tactics</a>
                            <?php if ($isCoach): ?>
                                <a href="coach.php">📋 &nbsp;Coach Roster &amp; XP</a>
                            <?php endif; ?>
                            <hr>
                            <a href="logout.php" class="logout">🚪 &nbsp;Sign Out</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <div class="content">

            <?php if ($isCoach): ?>
                <div style="background:rgba(243,178,51,0.14);border:1px solid rgba(243,178,51,0.35);border-radius:14px;padding:12px 18px;margin-bottom:20px;display:flex;align-items:center;justify-content:space-between;color:#fff6f8;">
                    <div><strong>Coach Access Active:</strong> You can review and verify players' activities and promote levels.</div>
                    <a href="coach.php" style="color:var(--gold);font-weight:700;text-decoration:underline;">Coach Panel &rarr;</a>
                </div>
            <?php endif; ?>

            <!-- Greeting Header -->
            <div class="welcome-header">
                <div>
                    <div class="journey-tag">YOUR FOOTBALL JOURNEY</div>
                    <h1 class="welcome-heading">Hey, <?= htmlspecialchars($firstName) ?> 👋</h1>
                    <p class="welcome-sub">A little practice today goes a long way. Ready to get back on the pitch?</p>
                </div>
                <div class="welcome-date">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                        <line x1="16" y1="2" x2="16" y2="6"/>
                        <line x1="8" y1="2" x2="8" y2="6"/>
                        <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <span><?= $todayDate ?></span>
                </div>
            </div>

            <!-- Hero Banner -->
            <section class="hero-banner-new">
                <div class="hero-text-wrap">
                    <div class="hero-touch-tag">
                        <span class="hero-touch-dot"></span>
                        <span>YOUR NEXT TOUCH IS WAITING</span>
                    </div>

                    <h2 class="hero-headline">Build your game,<br>one lesson at a time.</h2>

                    <p class="hero-desc">Pick up a new skill, record your progress and earn XP as your coach checks in.</p>

                    <div class="hero-btn-row">
                        <a href="lessons.php" class="hero-btn-lime">
                            <span>Explore lessons</span>
                            <span>&rarr;</span>
                        </a>
                        <a href="drills.php" class="hero-btn-ghost">
                            <span>Browse drills</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- 4 Quick Stat Cards -->
            <section class="stat-cards-grid">
                <!-- Experience -->
                <div class="home-stat-card">
                    <div class="stat-icon-box box-green">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2">
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
                        </svg>
                    </div>
                    <div class="stat-meta">
                        <div class="stat-title">Experience</div>
                        <div class="stat-num-row">
                            <span class="stat-num"><?= number_format((int)$user['xp']) ?></span>
                            <span class="stat-unit">XP</span>
                        </div>
                        <div class="stat-subtext">Keep it growing</div>
                    </div>
                </div>

                <!-- Activities done -->
                <div class="home-stat-card">
                    <div class="stat-icon-box box-blue">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            <line x1="8" y1="9" x2="16" y2="9"/>
                            <line x1="8" y1="13" x2="13" y2="13"/>
                        </svg>
                    </div>
                    <div class="stat-meta">
                        <div class="stat-title">Activities done</div>
                        <div class="stat-num-row">
                            <span class="stat-num" id="statCompletedCount"><?= $completed ?></span>
                            <span class="stat-unit">/ <?= $totalLessons ?></span>
                        </div>
                        <div class="stat-subtext">Coach verified</div>
                    </div>
                </div>

                <!-- In review -->
                <div class="home-stat-card">
                    <div class="stat-icon-box box-peach">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                            <circle cx="12" cy="13" r="4"/>
                        </svg>
                    </div>
                    <div class="stat-meta">
                        <div class="stat-title">In review</div>
                        <div class="stat-num-row">
                            <span class="stat-num"><?= $inReview ?></span>
                            <span class="stat-unit">Pending</span>
                        </div>
                        <div class="stat-subtext">Awaiting your coach</div>
                    </div>
                </div>

                <!-- Practice streak -->
                <div class="home-stat-card">
                    <div class="stat-icon-box box-orange">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>
                        </svg>
                    </div>
                    <div class="stat-meta">
                        <div class="stat-title">Practice streak</div>
                        <div class="stat-num-row">
                            <span class="stat-num"><?= (int)$user['streak_days'] ?></span>
                            <span class="stat-unit">Days</span>
                        </div>
                        <div class="stat-subtext">One day at a time</div>
                    </div>
                </div>
            </section>

            <!-- Remote Coaching Messenger Banner -->
            <div style="background:linear-gradient(135deg, rgba(104,19,51,0.78), rgba(20,8,16,0.85));border:1px solid rgba(243,178,51,0.3);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-radius:18px;padding:16px 22px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;box-shadow:0 8px 24px rgba(0,0,0,0.35);">
                <div style="display:flex;align-items:center;gap:14px;">
                    <div style="width:44px;height:44px;border-radius:12px;background:rgba(243,178,51,0.15);border:1px solid rgba(243,178,51,0.35);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">
                        💬
                    </div>
                    <div>
                        <div style="font-family:'Outfit',sans-serif;font-weight:800;font-size:15px;color:#fff;">
                            Stay in touch with your Coach &amp; Teammates from anywhere
                        </div>
                        <div style="font-size:12.5px;color:var(--text-muted);margin-top:2px;">
                            Practicing far from the pitch? Join the Kickstart Groupchat, chat with fellow players, ask your coach questions, and receive tactical tips remotely.
                        </div>
                    </div>
                </div>
                <a href="chat.php" style="background:rgba(243,178,51,0.18);border:1px solid rgba(243,178,51,0.45);color:#f3b233;font-weight:800;font-size:13px;padding:9px 18px;border-radius:12px;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:all 0.2s ease;">
                    <span>Open Messenger</span>
                    <span>&rarr;</span>
                </a>
            </div>

            <!-- Bottom Split Row: Start with the basics & Level journey -->
            <div class="bottom-split-section">
                <!-- Left: Start with the basics -->
                <div class="feature-card">
                    <div class="feature-card-header">
                        <div>
                            <div class="feature-card-title">Start with the basics</div>
                            <div class="feature-card-sub">Easy lessons and drills are ready when you are</div>
                        </div>
                        <a href="lessons.php" class="feature-card-action">View all &rarr;</a>
                    </div>

                    <div class="basics-list">
                        <?php foreach ($lessons as $l):
                            $done = (bool)$l['done'];
                        ?>
                        <div class="basic-lesson-item"
                             tabindex="0"
                             role="button"
                             onclick="openModal(
                                 <?= (int)$l['id'] ?>,
                                 '<?= addslashes($l['title']) ?>',
                                 '<?= addslashes($l['category']) ?>',
                                 '<?= addslashes($l['difficulty']) ?>',
                                 '<?= addslashes($l['description']) ?>',
                                 '<?= $l['img'] ?>',
                                 '<?= addslashes($l['video_id'] ?? '') ?>',
                                 <?= $done ? 'true' : 'false' ?>
                             )">
                            <img src="<?= htmlspecialchars($l['img']) ?>" alt="<?= htmlspecialchars($l['title']) ?>" class="basic-thumb">
                            <div class="basic-info">
                                <div class="basic-title"><?= htmlspecialchars($l['title']) ?></div>
                                <div class="basic-time">
                                    <svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    <span><?= $l['time'] ?></span> &bull; <span><?= htmlspecialchars($l['category']) ?></span>
                                </div>
                            </div>
                            <span class="badge <?= $done ? 'badge-completed' : 'badge-not-started' ?>" id="badge-lesson-<?= $l['id'] ?>">
                                <?= $done ? '✓ Done' : 'Start' ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Right: Level journey -->
                <div class="feature-card">
                    <div class="feature-card-header">
                        <div>
                            <div class="feature-card-title">Level journey</div>
                            <div class="feature-card-sub">Earn XP to unlock new challenges</div>
                        </div>
                        <div class="feature-trend-icon" title="Progress chart">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2">
                                <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
                                <polyline points="17 6 23 6 23 12"/>
                            </svg>
                        </div>
                    </div>

                    <div class="level-journey-content">
                        <div class="level-badge-pill">
                            <span>🏆</span>
                            <span><?= htmlspecialchars($user['level_name']) ?></span>
                        </div>

                        <div class="level-meta-row">
                            <span>Next Tier: <strong><?= $nextRank ?></strong></span>
                            <span><strong><?= $xp ?></strong> / <?= $nextXP ?> XP</span>
                        </div>

                        <div class="level-bar-wrap" title="<?= $xpPct ?>% of next milestone">
                            <div class="level-bar-fill" id="dashboardProgressBar" style="width: <?= $xpPct ?>%"></div>
                        </div>

                        <div class="level-next-tip">
                            ⚡ Complete daily drills and mark lessons finished to boost your score and earn coach verification.
                        </div>

                        <a href="progress.php" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:var(--green);text-decoration:none;margin-top:4px;">
                            <span>View your complete skill log</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<!-- Lesson Modal Overlay -->
<div class="modal-overlay" id="lessonModal" role="dialog" aria-modal="true" aria-labelledby="mTitle">
    <div class="modal-box">
        <div class="modal-hero">
            <img id="mImg" src="" alt="">
            <button class="modal-close" onclick="closeModal()" aria-label="Close modal">&times;</button>
        </div>
        <div class="modal-body">
            <div class="modal-tags">
                <span class="badge badge-not-started" id="mCat">Basics</span>
                <span class="badge badge-progress" id="mDiff">Beginner</span>
            </div>
            <h3 class="modal-title" id="mTitle"></h3>
            <p class="modal-desc" id="mDesc"></p>

            <div id="mVideoWrap" style="margin-bottom:16px;display:none;">
                <div style="position:relative;padding-bottom:56.25%;height:0;overflow:hidden;border-radius:12px;background:#000;">
                    <iframe id="mIframe" style="position:absolute;top:0;left:0;width:100%;height:100%;border:0;" allowfullscreen></iframe>
                </div>
            </div>

            <h4 style="font-size:13px;font-weight:700;color:var(--green);text-transform:uppercase;margin-bottom:8px;letter-spacing:0.5px;">Key Coaching Steps</h4>
            <ol class="modal-steps" id="mSteps">
                <li>Plant your non-kicking foot alongside the ball pointing directly at target.</li>
                <li>Lock your ankle firmly and rotate foot out so the instep makes contact.</li>
                <li>Strike through the center of the ball with smooth follow-through.</li>
                <li>Keep your eyes on the ball and chest slightly forward.</li>
            </ol>

            <div class="modal-footer">
                <button class="btn-mark not-done" id="mCompleteBtn" onclick="toggleComplete()">Mark as Completed (+35 XP)</button>
                <button class="btn-close-text" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
/* â”€â”€â”€â”€â”€ Dropdown Handling â”€â”€â”€â”€â”€ */
const topbarUser = document.getElementById('topbarUser');
const userDropdown = document.getElementById('userDropdown');

if (topbarUser && userDropdown) {
    topbarUser.addEventListener('click', function(e) {
        e.stopPropagation();
        userDropdown.classList.toggle('open');
    });

    document.addEventListener('click', function(e) {
        if (!topbarUser.contains(e.target)) {
            userDropdown.classList.remove('open');
        }
    });
}

/* â”€â”€â”€â”€â”€ Lesson Modal â”€â”€â”€â”€â”€ */
let activeLessonId = null;
let activeDone = false;

function openModal(id, title, cat, diff, desc, img, videoId, done) {
    activeLessonId = id;
    activeDone = done;

    document.getElementById('mImg').src = img;
    document.getElementById('mImg').alt = title;
    document.getElementById('mTitle').textContent = title;
    document.getElementById('mCat').textContent = cat;
    document.getElementById('mDiff').textContent = diff;
    document.getElementById('mDesc').textContent = desc;

    const vWrap = document.getElementById('mVideoWrap');
    const vIframe = document.getElementById('mIframe');
    if (videoId && videoId.trim() !== '') {
        vIframe.src = 'https://www.youtube.com/embed/' + encodeURIComponent(videoId) + '?rel=0';
        vWrap.style.display = 'block';
    } else {
        vIframe.src = '';
        vWrap.style.display = 'none';
    }

    setModalBtn(done);
    document.getElementById('lessonModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    const modal = document.getElementById('lessonModal');
    modal.classList.remove('open');
    document.body.style.overflow = '';
    const vIframe = document.getElementById('mIframe');
    if (vIframe) vIframe.src = '';
}

document.getElementById('lessonModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});

function setModalBtn(done) {
    const btn = document.getElementById('mCompleteBtn');
    if (done) {
        btn.textContent = '✓ Completed (Click to undo)';
        btn.className = 'btn-mark done';
    } else {
        btn.textContent = '○ Mark as Completed (+35 XP)';
        btn.className = 'btn-mark not-done';
    }
}

function toggleComplete() {
    if (!activeLessonId) return;
    const btn = document.getElementById('mCompleteBtn');
    btn.disabled = true;

    fetch(`complete.php?id=${activeLessonId}&action=toggle`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(r => r.json())
    .then(data => {
        btn.disabled = false;
        if (!data.success) return;
        activeDone = data.completed;
        setModalBtn(activeDone);

        // Update progress bar
        const pb = document.getElementById('dashboardProgressBar');
        if (pb) pb.style.width = data.percentage + '%';

        // Update activities done counter
        const cnt = document.getElementById('statCompletedCount');
        if (cnt) cnt.textContent = data.doneCount;

        // Update badge on item if visible
        const badge = document.getElementById('badge-lesson-' + activeLessonId);
        if (badge) {
            badge.className = 'badge ' + (activeDone ? 'badge-completed' : 'badge-not-started');
            badge.textContent = activeDone ? '✓ Done' : 'Start';
        }
    })
    .catch(() => {
        btn.disabled = false;
        location.reload();
    });
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});
</script>

</body>
</html>