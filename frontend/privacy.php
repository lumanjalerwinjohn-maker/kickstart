<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
$user = getCurrentUser($conn);
$isLoggedIn = (bool)$user;
$activeNav = 'privacy';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .info-hero {
            background: radial-gradient(circle at 15% 15%, rgba(243, 178, 51, 0.2), transparent 50%),
                        linear-gradient(135deg, rgba(104, 19, 51, 0.88), rgba(22, 7, 13, 0.96));
            border: 1px solid rgba(243, 178, 51, 0.28);
            border-radius: 22px;
            padding: 28px 30px;
            margin-bottom: 22px;
        }
        .info-hero h1 { font-size: 26px; font-weight: 800; color: #fff; margin-bottom: 6px; }
        .info-hero p { font-size: 13.5px; color: rgba(255, 255, 255, 0.78); }
        .privacy-card {
            background: rgba(24, 9, 16, 0.86);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 24px 26px;
            display: grid;
            gap: 18px;
            color: rgba(255, 255, 255, 0.84);
            font-size: 14px;
            line-height: 1.65;
        }
        .privacy-card h2 { font-size: 16.5px; font-weight: 800; color: #f3b233; margin-bottom: 6px; }
        .privacy-card ul { margin: 6px 0 0 18px; display: grid; gap: 6px; }
        .privacy-card a { color: #2dd4bf; }
        .guest-wrap { max-width: 920px; margin: 32px auto; padding: 0 18px; }
    </style>
</head>
<body>
<?php if ($isLoggedIn): ?>
<div class="app-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
<?php else: ?>
<div class="guest-wrap">
    <div style="margin-bottom:16px;">
        <a href="login.php" style="color:#f3b233;font-weight:700;text-decoration:none;">&larr; Back to Login</a>
    </div>
<?php endif; ?>

    <div class="info-hero">
        <h1>🔒 Data Privacy Policy (RA 10173)</h1>
        <p>Kickstart Football Academy &bull; Compliant with the Philippine Data Privacy Act of 2012 (Republic Act No. 10173)</p>
    </div>

    <div class="privacy-card">
        <div>
            <h2>1. Personal &amp; Health Information We Collect</h2>
            <p>When you register or use Kickstart, we collect only the information necessary to run your football training safely:</p>
            <ul>
                <li>Account details: full name, username, email address, role (player/coach/admin), and profile photo.</li>
                <li>Player athletic &amp; health data: height, weight, calculated BMI, and medical/illness declarations.</li>
                <li>Training activity: lesson/drill completions, XP, leaderboard rank, training video proofs, and team chat messages.</li>
            </ul>
        </div>

        <div>
            <h2>2. Purpose of Collection</h2>
            <ul>
                <li>Personalize your football training dashboard, conditioning programs, and tier progression.</li>
                <li>Enable coaches to verify training video proofs and ensure safe physical conditioning based on health status.</li>
                <li>Facilitate direct and group communication between players, coaches, and academy administrators.</li>
            </ul>
        </div>

        <div>
            <h2>3. Data Protection &amp; Confidentiality</h2>
            <p>We never sell or rent your personal or medical data. Passwords are encrypted, sessions use HttpOnly cookies, and private contact or health details are restricted to authorized academy staff.</p>
        </div>

        <div>
            <h2>4. Your Rights Under RA 10173</h2>
            <p>You have the right to access, correct, or request deletion of your personal data at any time. See our <a href="data-deletion.php">User Data Deletion Instructions</a> or contact your Academy Administrator.</p>
        </div>
    </div>

<?php if ($isLoggedIn): ?>
    </main>
</div>
<?php else: ?>
</div>
<?php endif; ?>
</body>
</html>
