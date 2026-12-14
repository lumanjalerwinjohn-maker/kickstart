<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$user = requireAuth($conn);
$isStaff = in_array($user['role'] ?? 'player', ['coach', 'admin'], true);
if (!$isStaff) {
    header("Location: index.php?error=unauthorized");
    exit();
}
$activeNav = 'certificate';

// Staff (Coach/Admin) can select a player to generate a certificate for; players view their own
$targetUser = $user;
$allPlayers = [];
if ($conn && $isStaff) {
    $pRes = @$conn->query("SELECT id, full_name, username, position, xp, unlocked_tier, level_name FROM users WHERE role = 'player' ORDER BY xp DESC, full_name ASC");
    if ($pRes) $allPlayers = $pRes->fetch_all(MYSQLI_ASSOC);

    $reqPid = isset($_GET['player_id']) ? (int)$_GET['player_id'] : 0;
    if ($reqPid > 0) {
        foreach ($allPlayers as $ap) {
            if ((int)$ap['id'] === $reqPid) {
                $targetUser = $ap;
                break;
            }
        }
    } elseif (!empty($allPlayers)) {
        $targetUser = $allPlayers[0];
    }
}

$targetId = (int)($targetUser['id'] ?? $user['id']);
$targetName = trim($targetUser['full_name'] ?: ($targetUser['username'] ?? 'Academy Player'));
$targetPos = $targetUser['position'] ?? 'Midfielder';
$targetXp = (int)($targetUser['xp'] ?? 0);
$targetTier = $targetUser['unlocked_tier'] ?? 'Easy';

$lessonsDone = 0;
$drillsDone = 0;
if ($conn && $targetId > 0) {
    $r1 = @$conn->query("SELECT COUNT(*) AS c FROM progress WHERE user_id = $targetId");
    if ($r1) $lessonsDone = (int)($r1->fetch_assoc()['c'] ?? 0);
    $r2 = @$conn->query("SELECT COUNT(*) AS c FROM drill_progress WHERE user_id = $targetId");
    if ($r2) $drillsDone = (int)($r2->fetch_assoc()['c'] ?? 0);
}

$certificates = [
    [
        'key' => 'easy',
        'tier' => 'Easy',
        'title' => 'Foundations of Football Certificate',
        'subtitle' => 'For completing foundational ball control, passing, and beginner conditioning',
        'unlocked' => ($lessonsDone + $drillsDone >= 1 || $targetXp >= 35 || getTierRank($targetTier) >= 1),
        'req' => 'Complete at least 1 lesson or drill (35+ XP)',
    ],
    [
        'key' => 'medium',
        'tier' => 'Medium',
        'title' => 'Intermediate Tactical & Conditioning Certificate',
        'subtitle' => 'For unlocking the Medium Tier and demonstrating match-tempo execution',
        'unlocked' => (getTierRank($targetTier) >= 2 || $targetXp >= 150),
        'req' => 'Unlock Medium Tier (150+ XP)',
    ],
    [
        'key' => 'hard',
        'tier' => 'Hard',
        'title' => 'Advanced Match Performance Certificate',
        'subtitle' => 'For unlocking the Hard Tier and mastering high-intensity football drills',
        'unlocked' => (getTierRank($targetTier) >= 3 || $targetXp >= 350),
        'req' => 'Unlock Hard Tier (350+ XP)',
    ],
    [
        'key' => 'very_hard',
        'tier' => 'Very Hard',
        'title' => 'Kickstart Elite Academy Graduate',
        'subtitle' => 'For conquering the Very Hard Tier and achieving peak academy mastery',
        'unlocked' => (getTierRank($targetTier) >= 4 || $targetXp >= 600),
        'req' => 'Unlock Very Hard Tier (600+ XP)',
    ],
];

$selectedKey = $_GET['cert'] ?? 'easy';
$selectedCert = $certificates[0];
foreach ($certificates as $c) {
    if ($c['key'] === $selectedKey) {
        $selectedCert = $c;
        break;
    }
}

$certCode = sprintf('KS-%s-%04d-%s', date('Y'), $targetId, strtoupper(substr($selectedCert['key'], 0, 3)));
$issueDate = date('F j, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Generator — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .cert-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .cert-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }
        .cert-tab {
            padding: 9px 15px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(26, 8, 16, 0.78);
            color: #e2e8f0;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .cert-tab.active {
            border-color: #f3b233;
            background: rgba(243, 178, 51, 0.18);
            color: #f3b233;
        }
        .cert-tab.locked { opacity: 0.55; }
        .cert-stage {
            display: flex;
            justify-content: center;
        }
        .cert-paper {
            width: 100%;
            max-width: 900px;
            aspect-ratio: 16 / 11;
            background: radial-gradient(circle at top right, rgba(243, 178, 51, 0.14), transparent 45%),
                        radial-gradient(circle at bottom left, rgba(45, 212, 191, 0.1), transparent 45%),
                        linear-gradient(135deg, #250814 0%, #12040a 55%, #2b0918 100%);
            border: 3px solid #f3b233;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 26px 65px rgba(0, 0, 0, 0.65);
            position: relative;
            box-sizing: border-box;
        }
        .cert-inner {
            height: 100%;
            border: 1.5px dashed rgba(243, 178, 51, 0.55);
            border-radius: 12px;
            padding: 28px 34px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
            box-sizing: border-box;
        }
        .cert-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .cert-brand img { width: 42px; height: 42px; }
        .cert-brand-text {
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #f3b233;
        }
        .cert-heading {
            font-size: clamp(22px, 3.2vw, 34px);
            font-weight: 900;
            letter-spacing: 1px;
            color: #fff;
            text-transform: uppercase;
            margin: 6px 0 4px;
        }
        .cert-presented {
            font-size: 13px;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.68);
        }
        .cert-recipient {
            font-size: clamp(26px, 4vw, 42px);
            font-weight: 900;
            color: #f3b233;
            margin: 8px 0 4px;
            border-bottom: 1.5px solid rgba(243, 178, 51, 0.45);
            display: inline-block;
            padding: 0 24px 6px;
        }
        .cert-desc {
            font-size: 14.5px;
            color: rgba(255, 255, 255, 0.86);
            max-width: 640px;
            margin: 10px auto 0;
            line-height: 1.55;
        }
        .cert-stats {
            display: flex;
            justify-content: center;
            gap: 24px;
            flex-wrap: wrap;
            margin-top: 10px;
            font-size: 12.5px;
            color: #2dd4bf;
            font-weight: 700;
        }
        .cert-footer {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-top: 14px;
            font-size: 12px;
            color: rgba(255, 255, 255, 0.72);
        }
        .cert-sig {
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            padding-top: 6px;
            min-width: 170px;
        }
        .cert-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .cert-btn {
            padding: 10px 18px;
            border-radius: 12px;
            border: none;
            font-weight: 800;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }
        .cert-btn-gold { background: linear-gradient(135deg, #f3b233, #d99416); color: #230611; }
        .cert-btn-teal { background: rgba(45, 212, 191, 0.16); color: #2dd4bf; border: 1px solid rgba(45, 212, 191, 0.4); }

        @media (max-width: 640px) {
            .cert-paper { aspect-ratio: auto; padding: 12px; }
            .cert-inner { padding: 18px 14px; }
            .cert-footer { flex-direction: column; align-items: center; text-align: center; }
        }
        @media print {
            body { background: #fff !important; margin: 0; }
            .sidebar, .sidebar-toggle, .sidebar-overlay, .ks-float-chat-btn, .ks-float-chat-box,
            .cert-toolbar, .cert-tabs, .cert-locked-banner { display: none !important; }
            .main { margin-left: 0 !important; }
            .content { padding: 0 !important; }
            .cert-paper {
                max-width: 100% !important;
                box-shadow: none !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="app">
    <div class="main">
        <div class="content">

            <div class="cert-toolbar">
                <div>
                    <h1 style="font-size:24px;font-weight:800;color:#fff;margin-bottom:4px;">🏆 Academy Certificate Generator</h1>
                    <p style="font-size:13px;color:var(--text-muted);">Generate, print (PDF), or download PNG certificates for your Kickstart Football Academy milestones.</p>
                </div>
                <div class="cert-actions">
                    <?php if ($isStaff && !empty($allPlayers)): ?>
                        <form method="GET" action="certificate.php" style="display:flex;gap:8px;align-items:center;">
                            <input type="hidden" name="cert" value="<?= htmlspecialchars($selectedCert['key']) ?>">
                            <select name="player_id" onchange="this.form.submit()" style="padding:9px 12px;border-radius:10px;background:rgba(255,255,255,0.08);color:#fff;border:1px solid rgba(255,255,255,0.16);font-size:12.5px;">
                                <?php foreach ($allPlayers as $ap): ?>
                                    <option value="<?= (int)$ap['id'] ?>" <?= ((int)$ap['id'] === $targetId) ? 'selected' : '' ?> style="background:#1c0710;">
                                        <?= htmlspecialchars($ap['full_name'] ?: $ap['username']) ?> (<?= (int)$ap['xp'] ?> XP)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php endif; ?>
                    <?php if ($selectedCert['unlocked'] || $isStaff): ?>
                        <button type="button" class="cert-btn cert-btn-teal" onclick="window.print()">🖨️ Print / Save PDF</button>
                        <button type="button" class="cert-btn cert-btn-gold" onclick="downloadCertificatePng()">⬇️ Download PNG</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="cert-tabs">
                <?php foreach ($certificates as $c):
                    $url = 'certificate.php?cert=' . urlencode($c['key']) . ($isStaff ? '&player_id=' . $targetId : '');
                ?>
                    <a href="<?= $url ?>" class="cert-tab <?= ($c['key'] === $selectedCert['key']) ? 'active' : '' ?> <?= (!$c['unlocked'] && !$isStaff) ? 'locked' : '' ?>">
                        <span><?= ($c['unlocked'] || $isStaff) ? '🏅' : '🔒' ?></span>
                        <span><?= htmlspecialchars($c['tier']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (!$selectedCert['unlocked'] && !$isStaff): ?>
                <div class="cert-locked-banner" style="background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.35);border-radius:16px;padding:24px;text-align:center;color:#fcd34d;">
                    <div style="font-size:28px;margin-bottom:8px;">🔒</div>
                    <h3 style="font-size:17px;font-weight:800;margin-bottom:6px;"><?= htmlspecialchars($selectedCert['title']) ?> is Locked</h3>
                    <p style="font-size:13.5px;color:#fef3c7;">Requirement: <strong><?= htmlspecialchars($selectedCert['req']) ?></strong>. Keep completing lessons and drills with coach approval!</p>
                </div>
            <?php else: ?>
                <div class="cert-stage">
                    <div class="cert-paper" id="ksCertPaper">
                        <div class="cert-inner">
                            <div>
                                <div class="cert-brand">
                                    <img src="images/logo.svg" alt="Kickstart">
                                    <span class="cert-brand-text">Kickstart Football Academy</span>
                                </div>
                                <div class="cert-heading">Certificate of Achievement</div>
                                <div class="cert-presented">This certificate is proudly presented to</div>
                            </div>

                            <div>
                                <div class="cert-recipient"><?= htmlspecialchars($targetName) ?></div>
                                <p class="cert-desc">
                                    <strong style="color:#f3b233;"><?= htmlspecialchars($selectedCert['title']) ?></strong><br>
                                    <?= htmlspecialchars($selectedCert['subtitle']) ?>.
                                </p>
                                <div class="cert-stats">
                                    <span>⚽ Position: <?= htmlspecialchars($targetPos) ?></span>
                                    <span>⭐ <?= $targetXp ?> Total XP</span>
                                    <span>📚 <?= $lessonsDone ?> Lessons &bull; 🏋 <?= $drillsDone ?> Drills</span>
                                </div>
                            </div>

                            <div class="cert-footer">
                                <div class="cert-sig">
                                    <strong><?= htmlspecialchars($issueDate) ?></strong><br>
                                    <span>Date Issued</span>
                                </div>
                                <div style="font-size:11px;color:rgba(243,178,51,0.8);font-weight:700;">
                                    ID: <?= htmlspecialchars($certCode) ?>
                                </div>
                                <div class="cert-sig">
                                    <strong>Kickstart Coaching Staff</strong><br>
                                    <span>MSU-ZS Football Academy</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function downloadCertificatePng() {
    const canvas = document.createElement('canvas');
    canvas.width = 1600;
    canvas.height = 1100;
    const ctx = canvas.getContext('2d');

    // Background gradient
    const grad = ctx.createLinearGradient(0, 0, 1600, 1100);
    grad.addColorStop(0, '#250814');
    grad.addColorStop(0.55, '#12040a');
    grad.addColorStop(1, '#2b0918');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, 1600, 1100);

    // Outer Gold Border
    ctx.strokeStyle = '#f3b233';
    ctx.lineWidth = 8;
    ctx.strokeRect(36, 36, 1528, 1028);

    // Inner Dashed Border
    ctx.setLineDash([12, 8]);
    ctx.strokeStyle = 'rgba(243, 178, 51, 0.55)';
    ctx.lineWidth = 3;
    ctx.strokeRect(64, 64, 1472, 972);
    ctx.setLineDash([]);

    ctx.textAlign = 'center';
    ctx.fillStyle = '#f3b233';
    ctx.font = 'bold 26px sans-serif';
    ctx.fillText('KICKSTART FOOTBALL ACADEMY', 800, 165);

    ctx.fillStyle = '#ffffff';
    ctx.font = '900 58px sans-serif';
    ctx.fillText('CERTIFICATE OF ACHIEVEMENT', 800, 255);

    ctx.fillStyle = 'rgba(255,255,255,0.7)';
    ctx.font = '600 22px sans-serif';
    ctx.fillText('THIS CERTIFICATE IS PROUDLY PRESENTED TO', 800, 325);

    ctx.fillStyle = '#f3b233';
    ctx.font = '900 72px sans-serif';
    ctx.fillText(<?= json_encode($targetName) ?>, 800, 445);

    ctx.strokeStyle = 'rgba(243,178,51,0.5)';
    ctx.lineWidth = 3;
    ctx.beginPath();
    ctx.moveTo(420, 472);
    ctx.lineTo(1180, 472);
    ctx.stroke();

    ctx.fillStyle = '#f3b233';
    ctx.font = 'bold 32px sans-serif';
    ctx.fillText(<?= json_encode($selectedCert['title']) ?>, 800, 555);

    ctx.fillStyle = 'rgba(255,255,255,0.86)';
    ctx.font = '24px sans-serif';
    ctx.fillText(<?= json_encode($selectedCert['subtitle']) ?>, 800, 610);

    ctx.fillStyle = '#2dd4bf';
    ctx.font = 'bold 24px sans-serif';
    ctx.fillText(<?= json_encode("Position: {$targetPos}   •   {$targetXp} Total XP   •   {$lessonsDone} Lessons & {$drillsDone} Drills") ?>, 800, 695);

    // Footer
    ctx.fillStyle = 'rgba(255,255,255,0.85)';
    ctx.font = 'bold 24px sans-serif';
    ctx.fillText(<?= json_encode($issueDate) ?>, 300, 885);
    ctx.fillText('Kickstart Coaching Staff', 1300, 885);

    ctx.fillStyle = 'rgba(255,255,255,0.6)';
    ctx.font = '20px sans-serif';
    ctx.fillText('Date Issued', 300, 922);
    ctx.fillText('MSU-ZS Football Academy', 1300, 922);

    ctx.fillStyle = 'rgba(243,178,51,0.85)';
    ctx.font = 'bold 20px sans-serif';
    ctx.fillText(<?= json_encode("ID: {$certCode}") ?>, 800, 910);

    const link = document.createElement('a');
    link.download = <?= json_encode('Kickstart-Certificate-' . $selectedCert['key'] . '.png') ?>;
    link.href = canvas.toDataURL('image/png');
    link.click();
}
</script>
</body>
</html>
