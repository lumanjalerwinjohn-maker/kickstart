<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';
require_once file_exists(__DIR__ . '/../backend/activity_proof.php') ? __DIR__ . '/../backend/activity_proof.php' : __DIR__ . '/activity_proof.php';
if (file_exists(__DIR__ . '/../backend/notifications_helper.php')) {
    require_once __DIR__ . '/../backend/notifications_helper.php';
} else {
    require_once __DIR__ . '/notifications_helper.php';
}

$user = requireAuth($conn);
ensureActivityProofSchema($conn);

// Verify role - only coaches or admins can access coach dashboard
if ($user['role'] !== 'coach' && $user['role'] !== 'admin') {
    header("Location: index.php?error=unauthorized");
    exit();
}

$coachId = (int)$user['id'];
$notice = '';

$coachFullName = trim($user['full_name'] ?? '');
if (empty($coachFullName)) {
    $coachFullName = trim($user['username'] ?? 'Coach');
}
if (stripos($coachFullName, 'coach') === 0) {
    $welcomeCoachTitle = 'Welcome, ' . htmlspecialchars($coachFullName);
} else {
    $welcomeCoachTitle = 'Welcome, Coach ' . htmlspecialchars($coachFullName);
}

// Handle Direct Coach Manual Level & XP adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_player_direct']) && $conn) {
    $pId = (int)$_POST['player_id'];
    $newLevel = trim($_POST['new_level']);
    $newTier = trim($_POST['new_tier'] ?? 'Easy');
    $addXp = (int)($_POST['add_xp'] ?? 0);

    $stmtUp = $conn->prepare("UPDATE users SET level_name = ?, unlocked_tier = ?, xp = xp + ? WHERE id = ?");
    if ($stmtUp) {
        $stmtUp->bind_param("ssii", $newLevel, $newTier, $addXp, $pId);
        if ($stmtUp->execute()) {
            $notice = "Player tier and XP updated successfully!";
        }
        $stmtUp->close();
    }
}

// Handle Player Tier Unlock Request (Approve / Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_level_request']) && $conn) {
    $reqId = (int)($_POST['request_id'] ?? 0);
    $decision = ($_POST['decision'] ?? '') === 'approved' ? 'approved' : (($_POST['decision'] ?? '') === 'rejected' ? 'rejected' : '');
    $coachNote = trim($_POST['coach_feedback'] ?? '');

    if ($reqId > 0 && $decision !== '') {
        $stmtChkReq = $conn->prepare("SELECT id, user_id, requested_level FROM level_requests WHERE id = ? AND status = 'pending' LIMIT 1");
        if ($stmtChkReq) {
            $stmtChkReq->bind_param("i", $reqId);
            $stmtChkReq->execute();
            $reqRow = $stmtChkReq->get_result()->fetch_assoc();
            if ($reqRow) {
                $stmtUpdReq = $conn->prepare("UPDATE level_requests SET status = ?, coach_feedback = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP WHERE id = ?");
                if ($stmtUpdReq) {
                    $stmtUpdReq->bind_param("ssii", $decision, $coachNote, $coachId, $reqId);
                    $stmtUpdReq->execute();
                }
                markLevelRequestNotificationsRead($conn, $reqId);
                if ($decision === 'approved') {
                    $targetTier = $reqRow['requested_level'];
                    $targetUserId = (int)$reqRow['user_id'];
                    $stmtUnlock = $conn->prepare("UPDATE users SET unlocked_tier = ?, level_name = ? WHERE id = ?");
                    if ($stmtUnlock) {
                        $stmtUnlock->bind_param("ssi", $targetTier, $targetTier, $targetUserId);
                        $stmtUnlock->execute();
                    }
                    $notice = "Player tier request approved! Unlocked " . htmlspecialchars($targetTier) . " tier.";
                } else {
                    $notice = "Player tier request rejected.";
                }
            }
        }
    }
}

// Total Lessons in Database
$totalLessonsCount = 18;
$players = [];
$playerProgressMap = [];
$pendingLevelRequests = [];
$pendingActivityProofs = [];

if ($conn) {
    $totLessonsRes = @$conn->query("SELECT COUNT(*) FROM lessons")->fetch_row();
    if ($totLessonsRes) $totalLessonsCount = max(1, (int)$totLessonsRes[0]);

    // Fetch All Players (role = player)
    $playersRes = @$conn->query("
        SELECT u.*,
               (SELECT COUNT(*) FROM progress WHERE user_id = u.id) as lessons_completed
        FROM users u
        WHERE u.role = 'player'
        ORDER BY u.xp DESC
    ");
    if ($playersRes) $players = $playersRes->fetch_all(MYSQLI_ASSOC);

    // Fetch Completed Lessons breakdown for each player
    $progressRes = @$conn->query("
        SELECT p.user_id, l.title, l.category, p.completed_at
        FROM progress p
        JOIN lessons l ON p.lesson_id = l.id
        ORDER BY p.completed_at DESC
    ");
    if ($progressRes) {
        while ($row = $progressRes->fetch_assoc()) {
            $playerProgressMap[$row['user_id']][] = $row;
        }
    }

    $proofRes = @$conn->query("SELECT s.id, s.user_id, s.activity_type, s.activity_id, s.video_file, s.player_note, s.created_at,
                                      u.full_name, u.username, l.title AS lesson_title, d.name AS drill_name
                               FROM activity_submissions s
                               JOIN users u ON u.id = s.user_id
                               LEFT JOIN lessons l ON s.activity_type = 'lesson' AND l.id = s.activity_id
                               LEFT JOIN drills d ON s.activity_type = 'drill' AND d.id = s.activity_id
                               WHERE s.status = 'pending'
                               ORDER BY s.created_at ASC");
    if ($proofRes) $pendingActivityProofs = $proofRes->fetch_all(MYSQLI_ASSOC);

    $reqRes = @$conn->query("SELECT lr.id, lr.user_id, lr.requested_level, lr.player_note, lr.created_at,
                                    u.full_name, u.username, u.position, u.xp, u.unlocked_tier
                             FROM level_requests lr
                             JOIN users u ON u.id = lr.user_id
                             WHERE lr.status = 'pending'
                             ORDER BY lr.created_at ASC");
    if ($reqRes) $pendingLevelRequests = $reqRes->fetch_all(MYSQLI_ASSOC);
}

// Cloud Firestore Fallback if MySQL is unavailable
if (empty($players) && isset($firestore)) {
    $allU = $firestore->getAllUsers();
    foreach ($allU as $u) {
        if (($u['role'] ?? '') === 'player') {
            $u['lessons_completed'] = 0;
            $players[] = $u;
        }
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
    <title>Coach Roster &amp; Player Tracking — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .coach-welcome-card {
            background: radial-gradient(circle at 85% 50%, rgba(243, 178, 51, 0.22), transparent 55%),
                        linear-gradient(135deg, rgba(104, 19, 51, 0.82) 0%, rgba(35, 10, 20, 0.9) 100%);
            border: 1px solid rgba(243, 178, 51, 0.35);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-radius: 24px;
            padding: 30px 34px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
            box-shadow: 0 16px 45px rgba(0, 0, 0, 0.45);
        }

        .coach-welcome-title {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(22px, 2.5vw, 28px);
            font-weight: 800;
            color: #fff;
            margin-bottom: 6px;
        }

        .coach-action-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(90deg, #f3b233, #fbbf24);
            color: #0c0409;
            font-weight: 800;
            font-size: 13.5px;
            padding: 12px 22px;
            border-radius: 20px;
            text-decoration: none;
            box-shadow: 0 8px 24px rgba(243, 178, 51, 0.35);
            transition: all 0.2s ease;
        }
        .coach-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 28px rgba(243, 178, 51, 0.5);
        }

        .roster-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(26, 10, 20, 0.78);
            border: 1px solid rgba(243, 178, 51, 0.2);
            border-radius: 18px;
            overflow: hidden;
            backdrop-filter: blur(14px);
        }
        .roster-table th {
            background: rgba(45, 12, 28, 0.6);
            color: var(--gold);
            font-size: 11.5px;
            font-weight: 800;
            text-align: left;
            padding: 14px 18px;
            border-bottom: 1px solid rgba(243, 178, 51, 0.2);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .roster-table td {
            padding: 14px 18px;
            font-size: 13.5px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: #fff;
            vertical-align: middle;
        }
        .roster-table tr:hover td {
            background: rgba(243, 178, 51, 0.04);
        }

        .player-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .player-thumb {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            overflow: hidden;
            background: rgba(243, 178, 51, 0.16);
            border: 2px solid var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 800;
            color: var(--gold);
            flex-shrink: 0;
        }
        .player-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .req-card {
            background: rgba(26, 10, 20, 0.8);
            border: 1px solid rgba(243, 178, 51, 0.35);
            border-radius: 18px;
            padding: 22px;
            margin-bottom: 16px;
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 20px;
            align-items: center;
        }
        @media(max-width: 768px){
            .req-card { grid-template-columns: 1fr; }
        }

        .btn-approve {
            background: linear-gradient(90deg, #f3b233, #fbbf24);
            color: #0c0409;
            border: none;
            font-size: 12.5px;
            font-weight: 800;
            padding: 8px 18px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-approve:hover {
            box-shadow: 0 4px 14px rgba(243, 178, 51, 0.45);
        }
        .btn-reject {
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.4);
            font-size: 12.5px;
            font-weight: 800;
            padding: 8px 18px;
            border-radius: 10px;
            cursor: pointer;
        }
        .proof-review-card {
            display: grid;
            grid-template-columns: minmax(220px, 360px) minmax(240px, 1fr);
            gap: 18px;
            align-items: start;
            background: rgba(26, 8, 16, 0.72);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 14px;
        }
        @media (max-width: 720px) {
            .proof-review-card {
                grid-template-columns: 1fr;
            }
        }

        .mini-progress-wrap {
            width: 110px;
            height: 7px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 4px;
        }
        .mini-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #f3b233, #fbbf24);
            border-radius: 10px;
        }

        .modal-form-row {
            margin-bottom: 12px;
        }
        .modal-form-row label {
            display: block;
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .modal-form-row input, .modal-form-row select {
            width: 100%;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.06);
            color: #fff;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'coach';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <header class="topbar">
            <span style="font-size:14px;font-weight:800;color:var(--gold);margin-right:auto;">
                🏆 Coach Control Room &bull; Academy Roster &amp; Progression
            </span>

            <div class="topbar-user topbar-user-static">
                <div class="topbar-avatar">
                    <?php if ($profilePicSrc): ?>
                        <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($coachFullName) ?>">
                    <?php else: ?>
                        <span><?= htmlspecialchars($user['avatar'] ?: 'C') ?></span>
                    <?php endif; ?>
                </div>
                <span class="topbar-name"><?= htmlspecialchars($coachFullName) ?></span>
            </div>
        </header>

        <div class="content">

            <?php if ($notice): ?>
                <div style="background:rgba(46,158,91,0.2);border:1px solid rgba(46,158,91,0.4);color:#6ee7b7;padding:12px 18px;border-radius:12px;margin-bottom:20px;font-weight:600;">
                    ✓ <?= htmlspecialchars($notice) ?>
                </div>
            <?php endif; ?>

            <!-- Coach Welcome & Interactive Pitch Banner -->
            <div class="coach-welcome-card">
                <div>
                    <div style="font-size:11px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase;color:var(--gold);margin-bottom:4px;">
                        TACTICAL PLAYBOOK &amp; TEAM MANAGEMENT
                    </div>
                    <div class="coach-welcome-title"><?= $welcomeCoachTitle ?></div>
                    <p style="font-size:13.5px;color:var(--text-light);max-width:540px;">
                        Review academy players' completed drills, evaluate level requests, and design matchday strategies on the interactive pitch.
                    </p>
                </div>

                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="pitch.php" class="coach-action-btn">
                        <span>🏟 Interactive Pitch &amp; Tactics Board</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Pending lesson and drill video proofs -->
            <!-- Player Tier Unlock Requests Section -->
            <div class="section-header" id="pending-requests-section" style="margin-top:22px;">
                <div>
                    <h2>Player Tier Requests (<?= count($pendingLevelRequests) ?>)</h2>
                    <p style="font-size:13px;color:var(--text-muted);margin-top:2px;">Players who reached the required XP and requested coach approval to unlock their next difficulty tier.</p>
                </div>
            </div>
            <?php if ($pendingLevelRequests): ?>
                <?php foreach ($pendingLevelRequests as $lr): ?>
                <article class="proof-review-card" style="grid-template-columns:1fr;">
                    <div>
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:8px;">
                            <div>
                                <div style="font-size:16px;font-weight:800;color:#fff;">
                                    <?= htmlspecialchars($lr['full_name'] ?: $lr['username']) ?>
                                    <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">(@<?= htmlspecialchars($lr['username']) ?> &bull; <?= htmlspecialchars($lr['position'] ?: 'Player') ?>)</span>
                                </div>
                                <div style="font-size:12.5px;color:var(--text-muted);margin-top:3px;">
                                    Current Tier: <strong style="color:#fff;"><?= htmlspecialchars($lr['unlocked_tier'] ?: 'Easy') ?></strong>
                                    &rarr; Requested: <strong style="color:var(--gold);"><?= htmlspecialchars($lr['requested_level']) ?></strong>
                                    &bull; ⭐ <?= (int)$lr['xp'] ?> XP
                                    &bull; <?= htmlspecialchars((string)$lr['created_at']) ?>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($lr['player_note'])): ?>
                            <p style="font-size:13px;color:var(--text-light);background:rgba(255,255,255,.05);padding:10px 12px;border-radius:10px;margin-bottom:12px;">
                                Player note: <?= nl2br(htmlspecialchars($lr['player_note'])) ?>
                            </p>
                        <?php endif; ?>
                        <form method="POST" action="coach.php#pending-requests-section" style="display:grid;gap:10px;">
                            <input type="hidden" name="review_level_request" value="1">
                            <input type="hidden" name="request_id" value="<?= (int)$lr['id'] ?>">
                            <input type="text" name="coach_feedback" maxlength="500" placeholder="Optional coaching note..." style="width:100%;box-sizing:border-box;padding:10px;border-radius:10px;background:rgba(255,255,255,0.06);color:#fff;border:1px solid rgba(255,255,255,.15);">
                            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                <button class="btn-approve" type="submit" name="decision" value="approved">✓ Approve &amp; Unlock <?= htmlspecialchars($lr['requested_level']) ?></button>
                                <button class="btn-reject" type="submit" name="decision" value="rejected">✕ Reject Request</button>
                            </div>
                        </form>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background:rgba(26,8,16,.55);border:1px solid var(--border);border-radius:14px;padding:18px;color:var(--text-muted);font-size:13px;margin-bottom:18px;">No player tier unlock requests are waiting for review.</div>
            <?php endif; ?>

            <div class="section-header" id="activity-proof-review-section" style="margin-top:22px;">
                <div>
                    <h2>Training Video Reviews (<?= count($pendingActivityProofs) ?>)</h2>
                    <p style="font-size:13px;color:var(--text-muted);margin-top:2px;">Watch each player's activity video. Approval completes the activity; its first completion awards 35 XP once.</p>
                </div>
            </div>
            <?php if ($pendingActivityProofs): ?>
                <?php foreach ($pendingActivityProofs as $proof):
                    $proofPath = activityProofFilePath((string)$proof['video_file']);
                    $proofTitle = $proof['activity_type'] === 'lesson' ? ($proof['lesson_title'] ?? 'Lesson') : ($proof['drill_name'] ?? 'Drill');
                ?>
                <article class="proof-review-card">
                    <div>
                        <?php if ($proofPath && is_file($proofPath)): ?>
                            <video controls playsinline preload="metadata" style="width:100%;max-height:260px;background:#000;border-radius:10px;display:block;">
                                <source src="../backend/activity_proof_video.php?id=<?= (int)$proof['id'] ?>">
                                Your browser cannot play this video.
                            </video>
                        <?php else: ?>
                            <p style="color:#fca5a5;font-size:13px;">The submitted video file is missing from this server.</p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div style="font-size:16px;font-weight:800;color:#fff;"><?= htmlspecialchars($proofTitle) ?></div>
                        <div style="font-size:13px;color:var(--text-muted);margin:4px 0 12px;">
                            <?= htmlspecialchars($proof['full_name'] ?: $proof['username']) ?> (@<?= htmlspecialchars($proof['username']) ?>)
                            &bull; <?= ucfirst(htmlspecialchars($proof['activity_type'])) ?>
                            &bull; <?= htmlspecialchars((string)$proof['created_at']) ?>
                        </div>
                        <?php if (!empty($proof['player_note'])): ?>
                            <p style="font-size:13px;color:var(--text-light);background:rgba(255,255,255,.04);padding:10px;border-radius:8px;margin-bottom:12px;">Player note: <?= nl2br(htmlspecialchars($proof['player_note'])) ?></p>
                        <?php endif; ?>
                        <form class="activity-proof-review-form" style="display:grid;gap:10px;">
                            <input type="hidden" name="action" value="review">
                            <input type="hidden" name="submission_id" value="<?= (int)$proof['id'] ?>">
                            <textarea name="feedback" rows="2" maxlength="1000" placeholder="Optional coaching feedback" style="width:100%;box-sizing:border-box;padding:10px;border-radius:10px;background:rgba(255,255,255,0.06);color:#fff;border:1px solid rgba(255,255,255,.15);"></textarea>
                            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                                <button class="btn-approve" type="submit" name="status" value="approved">Approve &amp; Complete</button>
                                <button class="btn-reject" type="submit" name="status" value="rejected">Reject &amp; Request New Video</button>
                            </div>
                            <p class="activity-proof-review-feedback" role="status" style="font-size:12px;"></p>
                        </form>
                    </div>
                </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background:rgba(14,33,26,.5);border:1px solid var(--border);border-radius:14px;padding:18px;color:var(--text-muted);font-size:13px;margin-bottom:24px;">No lesson or drill videos are waiting for review.</div>
            <?php endif; ?>

            <!-- Complete Academy Player Roster -->
            <div class="section-header" style="margin-top:28px;">
                <div>
                    <h2>Academy Player Roster &amp; Progression (<?= count($players) ?> Players)</h2>
                    <p style="font-size:13px;color:var(--text-muted);margin-top:2px;">
                        Live overview of all registered players, active skill levels, and completed lesson milestones.
                    </p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="roster-table">
                    <thead>
                        <tr>
                            <th>Player Name</th>
                            <th>Position &amp; Kit</th>
                            <th>Current Tier Level</th>
                            <th>XP Rank</th>
                            <th>Lessons Progress</th>
                            <th>Coach Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($players as $p):
                            $pPic = (!empty($p['profile_picture']) && kickstartHasUpload($p['profile_picture']))
                                ? 'uploads/' . htmlspecialchars($p['profile_picture'])
                                : null;
                            $pLessonsDone = (int)$p['lessons_completed'];
                            $pPct = round(($pLessonsDone / $totalLessonsCount) * 100);
                            $pHistory = $playerProgressMap[$p['id']] ?? [];
                        ?>
                        <tr>
                            <td>
                                <div class="player-cell">
                                    <div class="player-thumb">
                                        <?php if ($pPic): ?>
                                            <img src="<?= $pPic ?>" alt="<?= htmlspecialchars($p['full_name']) ?>">
                                        <?php else: ?>
                                            <span><?= htmlspecialchars($p['avatar'] ?: strtoupper(substr($p['full_name'], 0, 1))) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <strong style="display:block;"><?= htmlspecialchars($p['full_name']) ?>
                                            <?php if ((int)($p['coach_id'] ?? 0) === $coachId): ?>
                                                <span style="margin-left:6px;padding:2px 7px;border-radius:999px;background:rgba(45,212,191,0.16);border:1px solid rgba(45,212,191,0.4);color:#2dd4bf;font-size:10px;font-weight:800;">Your Player</span>
                                            <?php endif; ?>
                                        </strong>
                                        <small style="color:var(--text-muted);">@<?= htmlspecialchars($p['username']) ?></small>
                                        <?php if (!empty($p['phone']) || !empty($p['address'])): ?>
                                            <div style="font-size:11px;color:rgba(255,255,255,0.7);margin-top:3px;display:flex;flex-direction:column;gap:1px;">
                                                <?php if (!empty($p['phone'])): ?>
                                                    <span>📱 <?= htmlspecialchars($p['phone']) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($p['address'])): ?>
                                                    <span title="<?= htmlspecialchars($p['address']) ?>">📍 <?= htmlspecialchars(mb_strimwidth($p['address'], 0, 30, '...')) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge badge-not-started"><?= htmlspecialchars($p['position'] ?? 'Midfielder') ?> (#<?= (int)($p['jersey_number'] ?? 0) ?>)</span>
                            </td>
                            <td style="color:#fef3c7;font-weight:600;">
                                <?= htmlspecialchars($p['level_name'] ?? 'Level 1: First Touches') ?>
                                <span class="badge badge-completed" style="font-size:10px;margin-left:6px;padding:2px 8px;">
                                    Tier: <?= htmlspecialchars($p['unlocked_tier'] ?? 'Easy') ?>
                                </span>
                            </td>
                            <td>
                                <strong style="color:var(--gold);">⭐ <?= (int)($p['xp'] ?? 0) ?> XP</strong>
                                <small style="display:block;color:var(--text-muted);font-size:11px;">🔥 <?= (int)($p['streak_days'] ?? 0) ?>d streak</small>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;justify-content:space-between;width:110px;">
                                    <strong><?= $pLessonsDone ?> / <?= $totalLessonsCount ?></strong>
                                    <small style="color:var(--mint);font-size:11px;font-weight:700;"><?= $pPct ?>%</small>
                                </div>
                                <div class="mini-progress-wrap" title="<?= $pPct ?>% completed">
                                    <div class="mini-progress-bar" style="width: <?= $pPct ?>%;"></div>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                    <button type="button" class="btn-learn"
                                            onclick='openProgressModal(<?= json_encode($p['full_name']) ?>, <?= json_encode($pHistory) ?>)'
                                            title="View completed lessons">
                                        Inspect
                                    </button>
                                    <button type="button" class="tool-btn" style="padding:6px 10px;font-size:11.5px;"
                                            onclick="openPlayerModal(<?= (int)$p['id'] ?>, '<?= addslashes($p['full_name'] ?? '') ?>', '<?= addslashes($p['level_name'] ?? 'Level 1: First Touches') ?>', '<?= addslashes($p['unlocked_tier'] ?? 'Easy') ?>')">
                                        Promote &rarr;
                                    </button>
                                    <button type="button" onclick="window.openKickstartMessenger && window.openKickstartMessenger(<?= (int)$p['id'] ?>)" class="tool-btn" style="padding:6px 10px;font-size:11.5px;display:inline-flex;align-items:center;gap:4px;background:rgba(45,212,191,0.15);border-color:rgba(45,212,191,0.3);color:#2dd4bf;cursor:pointer;" title="Chat remotely with <?= htmlspecialchars($p['full_name']) ?>">
                                        💬 Chat
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<!-- Inspect Player Progress Modal -->
<div class="modal-overlay" id="progressModal">
    <div class="modal-box" style="max-width:500px;">
        <div class="modal-body">
            <h3 class="modal-title" id="pmTitle" style="font-size:19px;">Player Progress Breakdown</h3>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
                Verified completed lessons and activities log.
            </p>

            <div id="pmHistoryList" style="max-height: 280px; overflow-y: auto; display:flex; flex-direction:column; gap:8px;">
                <!-- Populated via JS -->
            </div>

            <div class="modal-footer" style="margin-top:20px;">
                <button type="button" class="btn-close-text" onclick="closeProgressModal()">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Direct Modify Player Modal -->
<div class="modal-overlay" id="coachModal">
    <div class="modal-box" style="max-width:440px;">
        <div class="modal-body">
            <h3 class="modal-title" id="cmTitle" style="font-size:18px;">Modify Player Level</h3>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
                Directly promote player or assign bonus coaching XP.
            </p>

            <form method="POST" action="coach.php">
                <input type="hidden" name="update_player_direct" value="1">
                <input type="hidden" name="player_id" id="cmPlayerId" value="">

                <div class="modal-form-row">
                    <label>Skill Tier Level</label>
                    <select name="new_level" id="cmLevelSelect" required>
                        <option value="Level 1: First Touches">Level 1: First Touches</option>
                        <option value="Level 2: Passing & Distribution">Level 2: Passing &amp; Distribution</option>
                        <option value="Level 3: Pace & Dribbling Mastery">Level 3: Pace &amp; Dribbling Mastery</option>
                        <option value="Level 4: Precision Finishing">Level 4: Precision Finishing</option>
                        <option value="Level 5: Tactical Matchplay">Level 5: Tactical Matchplay</option>
                    </select>
                </div>

                <div class="modal-form-row">
                    <label>Unlocked Difficulty Tier</label>
                    <select name="new_tier" id="cmTierSelect" required>
                        <option value="Easy">Easy</option>
                        <option value="Medium">Medium</option>
                        <option value="Hard">Hard</option>
                        <option value="Very Hard">Very Hard</option>
                    </select>
                </div>

                <div class="modal-form-row">
                    <label>Bonus Coach XP</label>
                    <input type="number" name="add_xp" value="50" min="0" max="500">
                </div>

                <div class="modal-footer" style="margin-top:20px;">
                    <button type="submit" class="btn-mark not-done">Save Changes</button>
                    <button type="button" class="btn-close-text" onclick="closePlayerModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.activity-proof-review-form').forEach(form => {
    let clickedStatus = 'approved';
    form.querySelectorAll('button[name="status"]').forEach(btn => {
        btn.addEventListener('click', () => { clickedStatus = btn.value || 'approved'; });
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = event.submitter;
        const feedback = form.querySelector('.activity-proof-review-feedback');
        const data = new FormData(form);
        data.set('status', (button && button.value) ? button.value : clickedStatus);
        form.querySelectorAll('button').forEach(item => item.disabled = true);
        feedback.textContent = 'Saving review...';
        try {
            const response = await fetch('../backend/activity_proof.php', { method: 'POST', body: data });
            const rawText = await response.text();
            let result = null;
            try { result = JSON.parse(rawText); } catch (parseErr) {}
            if (!result) throw new Error('Server returned an unexpected response. Please refresh and try again.');
            if (!response.ok || !result.success) throw new Error(result.message || 'Could not save review.');
            feedback.textContent = result.message;
            form.closest('article').style.opacity = '0.55';
            window.setTimeout(() => window.location.reload(), 900);
        } catch (error) {
            feedback.textContent = error.message || 'Could not save review.';
            form.querySelectorAll('button').forEach(item => item.disabled = false);
        }
    });
});

function openPlayerModal(id, name, level, tier = 'Easy') {
    document.getElementById('cmPlayerId').value = id;
    document.getElementById('cmTitle').textContent = 'Promote / Reward: ' + name;
    document.getElementById('cmLevelSelect').value = level;
    document.getElementById('cmTierSelect').value = tier;
    document.getElementById('coachModal').classList.add('open');
}

function closePlayerModal() {
    document.getElementById('coachModal').classList.remove('open');
}

function openProgressModal(name, history) {
    document.getElementById('pmTitle').textContent = name + ' — Progress';
    const list = document.getElementById('pmHistoryList');
    list.innerHTML = '';

    if (!history || history.length === 0) {
        list.innerHTML = '<div style="color:var(--text-muted);font-size:13px;padding:14px;text-align:center;background:rgba(255,255,255,0.02);border-radius:10px;">Player has not completed any lessons yet.</div>';
    } else {
        history.forEach(item => {
            const row = document.createElement('div');
            row.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:10px 12px;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:10px;font-size:13px;';
            row.innerHTML = `
                <div>
                    <strong style="color:#fff;display:block;">${item.title}</strong>
                    <span style="color:var(--text-muted);font-size:11px;">Category: ${item.category}</span>
                </div>
                <span class="badge badge-completed">✓ Completed</span>
            `;
            list.appendChild(row);
        });
    }

    document.getElementById('progressModal').classList.add('open');
}

function closeProgressModal() {
    document.getElementById('progressModal').classList.remove('open');
}

document.querySelectorAll('.modal-overlay').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('open');
        }
    });
});
</script>

</body>
</html>
