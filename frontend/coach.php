<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$user = requireAuth($conn);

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

// Handle Level Request Approval or Rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_request'])) {
    $reqId = (int)$_POST['request_id'];
    $status = $_POST['status']; // 'approved' or 'rejected'
    $feedback = trim($_POST['feedback'] ?? '');

    if (in_array($status, ['approved', 'rejected'], true) && $conn) {
        // Fetch target request
        $stmtF = $conn->prepare("SELECT * FROM level_requests WHERE id = ?");
        if ($stmtF) {
            $stmtF->bind_param("i", $reqId);
            $stmtF->execute();
            $targetReq = $stmtF->get_result()->fetch_assoc();
            $stmtF->close();

            if ($targetReq) {
                $updReq = $conn->prepare("UPDATE level_requests SET status = ?, coach_feedback = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP WHERE id = ?");
                if ($updReq) {
                    $updReq->bind_param("ssii", $status, $feedback, $coachId, $reqId);
                    $updReq->execute();
                    $updReq->close();
                }

                if ($status === 'approved') {
                    // Advance player's unlocked_tier, level_name, and grant bonus XP
                    $targetLevel = $targetReq['requested_level'];
                    $tier = getTierCanonicalName($targetLevel);
                    $updUser = $conn->prepare("UPDATE users SET unlocked_tier = ?, level_name = ?, xp = xp + 150 WHERE id = ?");
                    if ($updUser) {
                        $updUser->bind_param("ssi", $tier, $targetLevel, $targetReq['user_id']);
                        $updUser->execute();
                        $updUser->close();
                    }
                    $notice = "Tier '{$tier}' successfully approved and unlocked for player! +150 XP granted.";
                } else {
                    $notice = "Assessment feedback sent to player (marked as Needs More Practice).";
                }
            }
        }
    }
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

// Total Lessons in Database
$totalLessonsCount = 18;
$players = [];
$playerProgressMap = [];
$pendingRequests = [];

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

    // Fetch Pending Level Requests
    $requestsRes = @$conn->query("
        SELECT r.*, u.full_name, u.username, u.position, u.level_name as current_level, u.unlocked_tier, u.xp, u.phone, u.address
        FROM level_requests r
        JOIN users u ON r.user_id = u.id
        WHERE r.status = 'pending'
        ORDER BY r.created_at ASC
    ");
    if ($requestsRes) $pendingRequests = $requestsRes->fetch_all(MYSQLI_ASSOC);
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

            <!-- Pending Level Assessment Requests -->
            <div class="section-header" id="pending-requests-section">
                <div>
                    <h2>Pending Player Approvals (<?= count($pendingRequests) ?>)</h2>
                    <p style="font-size:13px;color:var(--text-muted);margin-top:2px;">
                        Evaluate players requesting tier upgrades, add coaching remarks, and grant official certifications.
                    </p>
                </div>
            </div>

            <?php if (count($pendingRequests) > 0): ?>
                <?php foreach ($pendingRequests as $req):
                    $reqTier = getTierCanonicalName($req['requested_level']);
                    $hasEvidence = !empty($req['evidence_file']) && kickstartHasUpload('evidence/' . $req['evidence_file']);
                ?>
                <div class="req-card" style="align-items:flex-start;">
                    <div>
                        <div style="font-size:16px;font-weight:800;color:#fff;margin-bottom:4px;display:flex;align-items:center;flex-wrap:wrap;gap:6px;">
                            <span><?= htmlspecialchars($req['full_name']) ?></span>
                            <span style="font-size:13px;color:var(--gold);font-weight:600;">(@<?= htmlspecialchars($req['username']) ?>)</span>
                            <a href="chat.php?user=<?= $req['user_id'] ?>" style="color:#2dd4bf;font-size:11.5px;font-weight:700;text-decoration:none;background:rgba(13,148,136,0.18);border:1px solid rgba(13,148,136,0.4);padding:2px 8px;border-radius:12px;display:inline-flex;align-items:center;gap:3px;" title="Chat with player remotely">
                                💬 Chat
                            </a>
                        </div>
                        <div style="font-size:13px;color:var(--text-muted);margin-bottom:8px;">
                            Position: <?= htmlspecialchars($req['position']) ?> &bull; Current Tier: <span style="color:var(--gold);font-weight:700;"><?= htmlspecialchars($req['unlocked_tier'] ?? 'Easy') ?></span> &bull; XP: <?= (int)$req['xp'] ?>
                            <?php if (!empty($req['phone'])): ?> &bull; 📱 <span style="color:#fff;"><?= htmlspecialchars($req['phone']) ?></span><?php endif; ?>
                            <?php if (!empty($req['address'])): ?> &bull; 📍 <span style="color:#fff;"><?= htmlspecialchars($req['address']) ?></span><?php endif; ?>
                        </div>
                        <div style="background:rgba(243,178,51,0.14);padding:6px 12px;border-radius:8px;font-size:13px;display:inline-block;color:#fef08a;border:1px solid rgba(243,178,51,0.3);margin-bottom:10px;">
                            Requested Unlock: <strong><?= htmlspecialchars($req['requested_level']) ?> (<?= $reqTier ?>)</strong>
                        </div>

                        <!-- Training Proof Evidence Viewer -->
                        <?php if ($hasEvidence): ?>
                            <div style="margin-top:8px;">
                                <div style="font-size:11.5px;font-weight:800;letter-spacing:0.8px;color:var(--mint);text-transform:uppercase;margin-bottom:6px;">
                                    <?= ($req['evidence_type'] === 'video') ? '🎥 Training Video Proof' : '📷 Training Photo Proof' ?>
                                </div>
                                <?php if ($req['evidence_type'] === 'video'): ?>
                                    <div style="border-radius:12px;overflow:hidden;background:#000;border:1px solid var(--border);max-width:320px;">
                                        <video controls style="width:100%;max-height:180px;display:block;">
                                            <source src="uploads/evidence/<?= htmlspecialchars($req['evidence_file']) ?>">
                                            Video preview not supported in this browser.
                                        </video>
                                    </div>
                                <?php else: ?>
                                    <div>
                                        <a href="uploads/evidence/<?= htmlspecialchars($req['evidence_file']) ?>" target="_blank" title="Click to view full photo">
                                            <img src="uploads/evidence/<?= htmlspecialchars($req['evidence_file']) ?>" style="max-height:160px;max-width:100%;border-radius:12px;border:1px solid var(--border);object-fit:cover;display:block;">
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div style="font-size:12px;color:var(--text-muted);margin-top:6px;font-style:italic;">
                                â„¹ No media evidence attached.
                            </div>
                        <?php endif; ?>

                        <!-- Player Training Note -->
                        <?php if (!empty($req['player_note'])): ?>
                            <div style="font-size:12.5px;color:var(--text-light);background:rgba(255,255,255,0.03);border:1px solid var(--border);padding:8px 12px;border-radius:8px;margin-top:10px;">
                                💬 <strong>Player note:</strong> "<?= htmlspecialchars($req['player_note']) ?>"
                            </div>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="coach.php" style="background:rgba(255,255,255,0.02);border:1px solid var(--border);padding:16px;border-radius:14px;width:100%;">
                        <input type="hidden" name="action_request" value="1">
                        <input type="hidden" name="request_id" value="<?= $req['id'] ?>">

                        <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:6px;">Coach Feedback &amp; Verification</label>
                        <textarea name="feedback" rows="3" placeholder="Provide coaching feedback or tips based on their video/picture..."
                                  style="width:100%;margin-bottom:12px;padding:8px 12px;border-radius:8px;border:1px solid var(--border);background:rgba(255,255,255,0.06);color:#fff;font-size:13px;font-family:inherit;"></textarea>

                        <div style="display:flex;gap:10px;flex-wrap:wrap;">
                            <button type="submit" name="status" value="approved" class="btn-approve">
                                ✓ Approve &amp; Unlock Tier (+150 XP)
                            </button>
                            <button type="submit" name="status" value="rejected" class="btn-reject">
                                Needs More Practice
                            </button>
                        </div>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="background:rgba(14,33,26,0.5);border:1px solid var(--border);border-radius:14px;padding:20px;color:var(--text-muted);font-size:13px;margin-bottom:28px;">
                    ✓ All caught up! No pending level requests awaiting your review.
                </div>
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
                                        <strong style="display:block;"><?= htmlspecialchars($p['full_name']) ?></strong>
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
                                    <a href="chat.php?user=<?= $p['id'] ?>" class="tool-btn" style="padding:6px 10px;font-size:11.5px;text-decoration:none;display:inline-flex;align-items:center;gap:4px;background:rgba(45,212,191,0.15);border-color:rgba(45,212,191,0.3);color:#2dd4bf;" title="Chat remotely with <?= htmlspecialchars($p['full_name']) ?>">
                                        💬 Chat
                                    </a>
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
