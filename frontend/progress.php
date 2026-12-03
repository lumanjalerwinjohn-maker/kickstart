<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';

$user   = requireAuth($conn);
$userId = (int)$user['id'];

/* â”€â”€ Calculations â”€â”€ */
$totalLessons = 18;
$completed = 0;
$pct = 0;
$history = [];
$myRequests = [];

if ($conn) {
    $totRes = @$conn->query("SELECT COUNT(*) as cnt FROM lessons");
    if ($totRes && $row = $totRes->fetch_assoc()) {
        $totalLessons = max(1, (int)$row['cnt']);
    }

    $stmtC = @$conn->prepare("SELECT COUNT(*) FROM progress WHERE user_id = ?");
    if ($stmtC) {
        $stmtC->bind_param("i", $userId);
        $stmtC->execute();
        $completed = (int)$stmtC->get_result()->fetch_row()[0];
        $stmtC->close();
    }
    $pct = round(($completed / $totalLessons) * 100);

    // Get completion history log
    $stmtH = @$conn->prepare("
        SELECT l.id, l.title, l.category, l.difficulty, p.completed_at
        FROM progress p
        JOIN lessons l ON p.lesson_id = l.id
        WHERE p.user_id = ?
        ORDER BY p.completed_at DESC
    ");
    if ($stmtH) {
        $stmtH->bind_param("i", $userId);
        $stmtH->execute();
        $history = $stmtH->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtH->close();
    }

    // Level Requests by this user
    $stmtR = @$conn->prepare("SELECT * FROM level_requests WHERE user_id = ? ORDER BY created_at DESC");
    if ($stmtR) {
        $stmtR->bind_param("i", $userId);
        $stmtR->execute();
        $myRequests = $stmtR->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtR->close();
    }
}

// Rank & XP Progression Calculations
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

$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress &amp; Level Milestones — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        @media(max-width: 800px){
            .stats-row { grid-template-columns: repeat(2, 1fr); }
        }
        @media(max-width: 440px){
            .stats-row { grid-template-columns: 1fr; }
        }

        .stat-card {
            background: var(--glass-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 18px 20px;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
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
            font-size: 26px;
            font-weight: 800;
            color: #fff;
        }

        /* Rank Progress Card */
        .rank-card {
            background: radial-gradient(circle at 80% 20%, rgba(243, 178, 51, 0.22), transparent 60%),
                        linear-gradient(135deg, rgba(104, 19, 51, 0.82), rgba(35, 10, 20, 0.9));
            border: 1px solid rgba(243, 178, 51, 0.3);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 20px;
            padding: 26px 30px;
            color: #fff;
            margin-bottom: 28px;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 24px;
            align-items: center;
            box-shadow: 0 20px 45px rgba(0,0,0,0.3);
        }
        @media(max-width: 700px){
            .rank-card { grid-template-columns: 1fr; }
        }

        .rank-badge {
            display: inline-block;
            background: var(--green);
            color: #071510;
            font-size: 11px;
            font-weight: 800;
            padding: 3px 12px;
            border-radius: 20px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        .rank-name {
            font-family: 'Outfit', sans-serif;
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 4px;
        }
        .xp-meta {
            display: flex;
            justify-content: space-between;
            font-size: 12.5px;
            font-weight: 700;
            color: rgba(255,255,255,0.8);
            margin-bottom: 8px;
        }
        .xp-bar {
            height: 12px;
            background: rgba(255,255,255,0.14);
            border-radius: 20px;
            overflow: hidden;
        }
        .xp-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--green), #fef08a);
            border-radius: 20px;
            transition: width 0.5s ease;
        }

        /* Badges Grid */
        .badges-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 30px;
        }
        .badge-card {
            background: rgba(14, 33, 26, 0.65);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 16px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            backdrop-filter: blur(10px);
            transition: transform 0.2s;
        }
        .badge-card.unlocked {
            border-color: rgba(184, 255, 101, 0.4);
            background: rgba(18, 44, 34, 0.75);
        }
        .badge-card.locked {
            opacity: 0.5;
            filter: grayscale(75%);
        }
        .badge-icon {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: rgba(184, 255, 101, 0.12);
            border: 1px solid rgba(184, 255, 101, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            flex-shrink: 0;
        }
        .badge-info strong {
            display: block;
            font-size: 14px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 2px;
        }
        .badge-info span {
            font-size: 11.5px;
            color: var(--text-muted);
        }

        /* Training History Table */
        .history-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(14, 33, 26, 0.65);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            backdrop-filter: blur(14px);
        }
        .history-table th {
            background: rgba(0,0,0,0.25);
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 800;
            text-align: left;
            padding: 13px 18px;
            border-bottom: 1px solid var(--border);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .history-table td {
            padding: 14px 18px;
            font-size: 13.5px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: #fff;
        }
        .history-table tr:last-child td {
            border-bottom: none;
        }
        .history-table tr:hover td {
            background: rgba(184, 255, 101, 0.04);
        }

        .req-status-pill {
            font-size: 11px;
            font-weight: 800;
            padding: 3px 10px;
            border-radius: 14px;
            text-transform: uppercase;
        }
        .req-pending { background: #fef08a; color: #854d0e; }
        .req-approved { background: #bbf7d0; color: #166534; }
        .req-rejected { background: #fecaca; color: #991b1b; }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'progress';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;">
                📈 Player Training Analytics &amp; Experience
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

            <!-- Overview Stat Cards -->
            <div class="stats-row">
                <div class="stat-card">
                    <small>Curriculum Completed</small>
                    <strong><?= $completed ?> / <?= $totalLessons ?></strong>
                </div>
                <div class="stat-card">
                    <small>Total Completion</small>
                    <strong><?= $pct ?>%</strong>
                </div>
                <div class="stat-card">
                    <small>Daily Consistency</small>
                    <strong>🔥 <?= (int)$user['streak_days'] ?> Days</strong>
                </div>
                <div class="stat-card">
                    <small>Accumulated XP</small>
                    <strong>⭐ <?= $xp ?> XP</strong>
                </div>
            </div>

            <!-- Rank Progression Card -->
            <section class="rank-card">
                <div>
                    <span class="rank-badge"><?= htmlspecialchars($rank) ?></span>
                    <div class="rank-name"><?= htmlspecialchars($user['full_name']) ?></div>
                    <div style="font-size:13.5px;color:rgba(255,255,255,0.75);">
                        <?= htmlspecialchars($user['position']) ?> (#<?= (int)$user['jersey_number'] ?>) &bull;
                        <?= htmlspecialchars($user['preferred_foot']) ?> Footed &bull;
                        <?= htmlspecialchars($user['level_name']) ?>
                    </div>
                    <div style="margin-top:10px;">
                        <a href="leaderboard.php" style="background:rgba(243,178,51,0.18);border:1px solid rgba(243,178,51,0.4);color:var(--gold);font-size:12px;font-weight:800;padding:6px 14px;border-radius:20px;text-decoration:none;display:inline-flex;align-items:center;gap:6px;">
                            <span>🏆 View Academy Leaderboard</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <div>
                    <div class="xp-meta">
                        <span>Target: <?= htmlspecialchars($nextRank) ?></span>
                        <span><?= $xp ?> / <?= $nextXP ?> XP</span>
                    </div>
                    <div class="xp-bar" title="<?= $xpPct ?>% of next rank">
                        <div class="xp-fill" style="width: <?= $xpPct ?>%"></div>
                    </div>
                </div>
            </section>

            <!-- Milestones & Badges -->
            <div class="section-header">
                <h2>Academy Achievement Badges</h2>
            </div>

            <div class="badges-grid">
                <div class="badge-card <?= ($completed >= 1) ? 'unlocked' : 'locked' ?>">
                    <div class="badge-icon">👟</div>
                    <div class="badge-info">
                        <strong>First Touch</strong>
                        <span>Finish 1 training lesson</span>
                    </div>
                </div>

                <div class="badge-card <?= ($completed >= 4) ? 'unlocked' : 'locked' ?>">
                    <div class="badge-icon">🛡️</div>
                    <div class="badge-info">
                        <strong>Field Apprentice</strong>
                        <span>Finish 4 training lessons</span>
                    </div>
                </div>

                <div class="badge-card <?= ((int)$user['streak_days'] >= 3) ? 'unlocked' : 'locked' ?>">
                    <div class="badge-icon">🔥</div>
                    <div class="badge-info">
                        <strong>Relentless Fire</strong>
                        <span>Maintain 3-day active streak</span>
                    </div>
                </div>

                <div class="badge-card <?= ($completed >= $totalLessons) ? 'unlocked' : 'locked' ?>">
                    <div class="badge-icon">🏆</div>
                    <div class="badge-info">
                        <strong>Pitch Ready</strong>
                        <span>Complete entire 10-lesson syllabus</span>
                    </div>
                </div>
            </div>

            <!-- Coach Level Review Requests -->
            <?php if (count($myRequests) > 0): ?>
            <div class="section-header" style="margin-top:20px;">
                <h2>Level Assessment Requests to Coach</h2>
            </div>
            <div class="table-responsive" style="margin-bottom:28px;">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Requested Tier</th>
                            <th>Evidence</th>
                            <th>Status</th>
                            <th>Coach Feedback</th>
                            <th>Submitted Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myRequests as $req): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($req['requested_level']) ?></strong></td>
                            <td>
                                <?php if (!empty($req['evidence_file'])): ?>
                                    <span style="font-size:12px;color:var(--mint);font-weight:700;">
                                        <?= ($req['evidence_type'] === 'video') ? '🎥 Video' : '📷 Photo' ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:12px;">None</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="req-status-pill req-<?= $req['status'] ?>">
                                    <?= htmlspecialchars($req['status']) ?>
                                </span>
                            </td>
                            <td style="color:#c9ded3;">
                                <?= htmlspecialchars($req['coach_feedback'] ?: 'Under review by coach') ?>
                            </td>
                            <td style="color:var(--text-muted);font-size:12.5px;">
                                <?= date('M d, Y', strtotime($req['created_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Complete Training Log -->
            <div class="section-header">
                <h2>Completed Training Activity Log</h2>
                <a href="lessons.php" class="view-all">Browse all lessons &rarr;</a>
            </div>

            <?php if (count($history) > 0): ?>
            <div class="table-responsive">
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Lesson Title</th>
                            <th>Category</th>
                            <th>Difficulty</th>
                            <th>Completed On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($h['title']) ?></strong></td>
                            <td><span class="badge badge-not-started"><?= htmlspecialchars($h['category']) ?></span></td>
                            <td><span class="diff-badge diff-<?= strtolower($h['difficulty']) ?>"><?= htmlspecialchars($h['difficulty']) ?></span></td>
                            <td style="color:var(--text-muted);font-size:12.5px;">
                                <?= date('F j, Y - g:i A', strtotime($h['completed_at'])) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div style="background:rgba(14,33,26,0.6);border:2px dashed var(--border);border-radius:18px;padding:48px 24px;text-align:center;color:var(--text-muted);">
                <div style="font-size:42px;margin-bottom:12px;">⚽</div>
                <h3 style="color:#fff;font-size:18px;font-weight:800;margin-bottom:6px;">No Lessons Logged Yet</h3>
                <p style="font-size:13.5px;margin-bottom:18px;">Start by exploring beginner lessons and checking off your first one!</p>
                <a href="lessons.php" class="btn-continue" style="display:inline-flex;">Start Lesson 1 &rarr;</a>
            </div>
            <?php endif; ?>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

</body>
</html>

