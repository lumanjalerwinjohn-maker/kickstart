<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
$user = getCurrentUser($conn);
$isLoggedIn = (bool)$user;
$activeNav = 'about';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Kickstart — Football Academy</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .about-hero {
            background: radial-gradient(circle at 15% 15%, rgba(243, 178, 51, 0.22), transparent 50%),
                        radial-gradient(circle at 85% 80%, rgba(45, 212, 191, 0.14), transparent 45%),
                        linear-gradient(135deg, rgba(104, 19, 51, 0.9), rgba(22, 7, 13, 0.96));
            border: 1px solid rgba(243, 178, 51, 0.3);
            border-radius: 22px;
            padding: 30px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        .about-hero img { width: 64px; height: 64px; border-radius: 14px; }
        .about-hero h1 { font-size: 26px; font-weight: 800; color: #fff; margin-bottom: 4px; }
        .about-hero p { font-size: 14px; color: rgba(255, 255, 255, 0.8); max-width: 680px; line-height: 1.55; }
        .about-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 18px;
        }
        .about-card {
            background: rgba(24, 9, 16, 0.86);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 22px;
            color: rgba(255, 255, 255, 0.82);
            font-size: 13.5px;
            line-height: 1.6;
        }
        .about-card h2 { font-size: 16px; font-weight: 800; color: #f3b233; margin-bottom: 8px; }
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

    <div class="about-hero">
        <img src="images/logo.svg" alt="Kickstart Logo">
        <div>
            <h1>⚽ About Kickstart Football Academy</h1>
            <p>Kickstart is an interactive football training, conditioning, and coaching platform built for MSU-ZS Football Academy players, coaches, and administrators.</p>
        </div>
    </div>

    <div class="about-grid">
        <div class="about-card">
            <h2>🎯 Our Mission</h2>
            <p>To make structured football education, physical conditioning (endurance, leg &amp; core strength), and role-specific skill mastery accessible anywhere—even with improvised backyard equipment.</p>
        </div>
        <div class="about-card">
            <h2>🏆 Coach-Verified Progression</h2>
            <p>Every lesson and drill completion is backed by real training video proof reviewed by academy coaches, ensuring genuine skill growth from Easy through Very Hard tiers.</p>
        </div>
        <div class="about-card">
            <h2>🤝 Connected Team Ecosystem</h2>
            <p>With built-in floating Messenger, media sharing, group chats, voice/video calls, tactical pitch boards, and live leaderboards, players and coaches stay connected on and off the pitch.</p>
        </div>
        <div class="about-card">
            <h2>👨‍💻 Developer</h2>
            <p><strong>EJ Lumanjal</strong><br>
            <span style="color:#2dd4bf;font-weight:600;">Lead Developer &amp; System Architect</span><br>
            <span style="font-size:12.5px;color:rgba(255,255,255,0.65);">lumanjalerwinjohn@gmail.com</span></p>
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
