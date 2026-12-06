<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
$user = getCurrentUser($conn);
$isLoggedIn = (bool)$user;
$activeNav = 'user_guide';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Guide — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .info-hero {
            background: radial-gradient(circle at 15% 15%, rgba(243, 178, 51, 0.2), transparent 50%),
                        radial-gradient(circle at 90% 85%, rgba(45, 212, 191, 0.14), transparent 45%),
                        linear-gradient(135deg, rgba(104, 19, 51, 0.88), rgba(22, 7, 13, 0.96));
            border: 1px solid rgba(243, 178, 51, 0.28);
            border-radius: 22px;
            padding: 28px 30px;
            margin-bottom: 24px;
        }
        .info-hero h1 { font-size: 26px; font-weight: 800; color: #fff; margin-bottom: 6px; }
        .info-hero p { font-size: 14px; color: rgba(255, 255, 255, 0.78); line-height: 1.55; }
        .guide-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 18px;
        }
        .guide-card {
            background: rgba(24, 9, 16, 0.85);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 22px;
        }
        .guide-card h2 {
            font-size: 16.5px;
            font-weight: 800;
            color: #f3b233;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .guide-card ul {
            list-style: none;
            padding: 0;
            margin: 0;
            display: grid;
            gap: 9px;
            font-size: 13.5px;
            color: rgba(255, 255, 255, 0.82);
            line-height: 1.5;
        }
        .guide-card li strong { color: #2dd4bf; }
        .guest-wrap { max-width: 1020px; margin: 32px auto; padding: 0 18px; }
    </style>
</head>
<body>
<?php if ($isLoggedIn): ?>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="app">
    <div class="main">
        <div class="content">
<?php else: ?>
<div class="guest-wrap">
    <div style="margin-bottom:16px;">
        <a href="login.php" style="color:#f3b233;font-weight:700;text-decoration:none;">&larr; Back to Login</a>
    </div>
<?php endif; ?>

    <div class="info-hero">
        <h1>📖 Kickstart User Guide</h1>
        <p>Everything you need to know to train effectively, submit video proofs, level up your XP tiers, and communicate with coaches and teammates.</p>
    </div>

    <div class="guide-grid">
        <div class="guide-card">
            <h2>⚽ 1. Player Sign-Up &amp; Profile</h2>
            <ul>
                <li><strong>BMI &amp; Health Check:</strong> Players enter Height (cm), Weight (kg), and medical/health status during sign-up so coaches can tailor safe training intensity.</li>
                <li><strong>Profile Settings:</strong> Update your playing position, preferred foot, jersey number, height/weight, and profile photo anytime in <em>Profile &amp; settings</em>.</li>
            </ul>
        </div>

        <div class="guide-card">
            <h2>📚 2. Lessons, Drills &amp; Programs</h2>
            <ul>
                <li><strong>Exact Training Programs:</strong> Open <em>Drills &amp; Programs</em> to filter by <strong>Endurance</strong>, <strong>Leg Strengthening</strong>, <strong>Core Strengthening</strong>, or your exact role (<strong>Goalkeeper, Defender, Midfielder, Striker</strong>).</li>
                <li><strong>Tier Progression:</strong> Start at <em>Easy</em> (0 XP) and unlock <em>Medium</em> (200 XP), <em>Hard</em> (400 XP), and <em>Very Hard</em> (600 XP).</li>
            </ul>
        </div>

        <div class="guide-card">
            <h2>🎬 3. Video Proof &amp; Coach Approval</h2>
            <ul>
                <li><strong>Record &amp; Upload:</strong> Inside any Lesson or Drill modal, upload an <strong>MP4, WEBM, or MOV</strong> video (up to 40 MB) performing the routine.</li>
                <li><strong>Earn XP:</strong> Once your coach watches and approves your video, the activity is marked complete and awards <strong>+35 XP</strong>.</li>
            </ul>
        </div>

        <div class="guide-card">
            <h2>💬 4. Floating Messenger &amp; Calls</h2>
            <ul>
                <li><strong>Draggable Chat:</strong> Click the bottom-right <strong>K</strong> chat icon (or drag it anywhere on screen) to message coaches and teammates.</li>
                <li><strong>Media, Calls &amp; Groups:</strong> Send photos/videos, start 1-to-1 Voice or Video Calls, and create Group Chats (only the group creator can delete a group).</li>
            </ul>
        </div>

        <div class="guide-card">
            <h2>📋 5. Coach Workspace</h2>
            <ul>
                <li><strong>Video &amp; Tier Reviews:</strong> Coaches review submitted training videos, leave feedback, approve/reject proofs, and promote player tiers.</li>
                <li><strong>Pitch &amp; Tactics:</strong> Design formations and tactical setups on the interactive board.</li>
            </ul>
        </div>

        <div class="guide-card">
            <h2>🛡️ 6. Admin Workspace</h2>
            <ul>
                <li><strong>Academy Management:</strong> Admins manage player, coach, and admin accounts, add new lessons and drills, and oversee academy activity.</li>
            </ul>
        </div>
    </div>

<?php if ($isLoggedIn): ?>
        </div>
    </div>
</div>
<?php else: ?>
</div>
<?php endif; ?>
</body>
</html>
