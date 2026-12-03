<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/password_reset_helper.php')
    ? __DIR__ . '/../backend/password_reset_helper.php'
    : __DIR__ . '/password_reset_helper.php';

$token = trim((string)($_GET['token'] ?? ($_POST['token'] ?? '')));
$error = '';
$success = '';
$tokenValid = false;
$resetRow = null;

if ($conn) {
    ensurePasswordResetsTable($conn);
}

if ($token === '' || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
    $error = 'Invalid or missing password reset link. Please request a new one.';
} elseif (!$conn) {
    $error = 'Database connection is currently unavailable. Please try again later.';
} else {
    $tokenHash = hash('sha256', $token);
    $now = date('Y-m-d H:i:s');
    $stmt = @$conn->prepare(
        "SELECT id, user_id, email, expires_at, used_at
         FROM password_resets
         WHERE token_hash = ?
         LIMIT 1"
    );
    if ($stmt) {
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $resetRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    if (!$resetRow) {
        $error = 'This password reset link is invalid. Please request a new one.';
    } elseif (!empty($resetRow['used_at'])) {
        $error = 'This password reset link has already been used. Please request a new one.';
    } elseif ($resetRow['expires_at'] < $now) {
        $error = 'This password reset link has expired (15-minute limit). Please request a new one.';
    } else {
        $tokenValid = true;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid && $resetRow && $conn) {
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    if (strlen($newPassword) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'Passwords do not match. Please check and try again.';
    } else {
        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $userId = (int)$resetRow['user_id'];
        $now = date('Y-m-d H:i:s');

        $upd = @$conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($upd) {
            $upd->bind_param('si', $hashed, $userId);
            if ($upd->execute()) {
                $upd->close();

                // Mark this token used and invalidate any remaining open tokens for this user
                $mark = @$conn->prepare("UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL");
                if ($mark) {
                    $mark->bind_param('si', $now, $userId);
                    $mark->execute();
                    $mark->close();
                }

                // Sync password hash to Firestore if available
                if (isset($firestore)) {
                    @$firestore->updateDocument('users', (string)$userId, ['password' => $hashed]);
                }

                $success = 'Your password has been updated! You can now sign in with your new password.';
                $tokenValid = false;
            } else {
                $upd->close();
                $error = 'Could not update your password. Please try again.';
            }
        } else {
            $error = 'Could not prepare password update. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#140710">
<title>Reset Password — Kickstart</title>
<link rel="icon" type="image/svg+xml" href="images/logo.svg">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Montserrat:ital,wght@0,800;1,900&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    min-height: 100vh;
    min-height: 100dvh;
    background:
        radial-gradient(circle at 18% 22%, rgba(104, 19, 51, 0.72) 0%, transparent 60%),
        radial-gradient(circle at 82% 78%, rgba(13, 148, 136, 0.45) 0%, transparent 55%),
        linear-gradient(180deg, #0c0409 0%, #140710 55%, #0a0308 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 28px 18px;
}
.reset-wrap {
    width: 100%;
    max-width: 450px;
}
.brand-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    margin-bottom: 22px;
}
.brand-logo {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    border: 2.5px solid #f3b233;
    overflow: hidden;
    flex-shrink: 0;
    box-shadow: 0 0 20px rgba(243, 178, 51, 0.3);
}
.brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: scale(1.04);
    display: block;
}
.brand-title {
    font-family: 'Montserrat', sans-serif;
    font-size: 22px;
    font-weight: 900;
    font-style: italic;
}
.brand-title span { color: #f3b233; }
.glass-card {
    background: rgba(24, 9, 18, 0.88);
    backdrop-filter: blur(22px);
    -webkit-backdrop-filter: blur(22px);
    border: 1px solid rgba(243, 178, 51, 0.28);
    border-radius: 24px;
    padding: 32px 28px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
}
.card-bar {
    width: 44px;
    height: 4px;
    border-radius: 999px;
    background: linear-gradient(90deg, #f3b233, #2dd4bf);
    margin-bottom: 14px;
}
h1 {
    font-size: 24px;
    font-weight: 800;
    margin-bottom: 6px;
}
h1 span { color: #f3b233; }
.subtitle {
    font-size: 13.5px;
    color: rgba(255, 255, 255, 0.7);
    line-height: 1.5;
    margin-bottom: 22px;
}
.alert {
    padding: 12px 15px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.5;
    margin-bottom: 18px;
}
.alert-error {
    background: rgba(255, 107, 107, 0.14);
    border: 1px solid rgba(255, 107, 107, 0.45);
    color: #ffb3b3;
}
.alert-success {
    background: rgba(45, 212, 191, 0.14);
    border: 1px solid rgba(45, 212, 191, 0.45);
    color: #99f6e4;
}
.field {
    margin-bottom: 16px;
}
.field label {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.7px;
    color: #f3b233;
    margin-bottom: 7px;
}
.input-wrap {
    position: relative;
}
.input-wrap input {
    width: 100%;
    padding: 13px 44px 13px 15px;
    border-radius: 14px;
    border: 1px solid rgba(255, 255, 255, 0.16);
    background: rgba(255, 255, 255, 0.06);
    color: #ffffff;
    font-family: inherit;
    font-size: 14.5px;
    outline: none;
    transition: border-color 0.2s, background 0.2s;
}
.input-wrap input:focus {
    border-color: #f3b233;
    background: rgba(255, 255, 255, 0.1);
}
.toggle-vis {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: rgba(255, 255, 255, 0.65);
    cursor: pointer;
    font-size: 12px;
    font-weight: 700;
}
.btn-primary {
    width: 100%;
    padding: 14px 20px;
    border: none;
    border-radius: 999px;
    background: linear-gradient(135deg, #f3b233 0%, #d99416 100%);
    color: #1a060e;
    font-family: inherit;
    font-size: 15px;
    font-weight: 800;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.15s, box-shadow 0.2s;
    box-shadow: 0 8px 24px rgba(243, 178, 51, 0.3);
}
.btn-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 12px 28px rgba(243, 178, 51, 0.42);
}
.back-link {
    display: block;
    text-align: center;
    margin-top: 18px;
    font-size: 13px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.72);
    text-decoration: none;
}
.back-link:hover { color: #f3b233; }
</style>
</head>
<body>
<div class="reset-wrap">
    <div class="brand-row">
        <div class="brand-logo" style="border:none;border-radius:12px;box-shadow:none;">
            <img src="images/logo.svg" alt="Kickstart Logo" style="object-fit:contain;transform:none;">
        </div>
        <div class="brand-title">Kickstart <span>Football Academy</span></div>
    </div>

    <div class="glass-card">
        <div class="card-bar"></div>
        <h1>Set New <span>Password</span></h1>
        <p class="subtitle">Choose a strong password (at least 8 characters) for your academy account.</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
            <a href="login.php" class="btn-primary">Continue to Sign In</a>
        <?php elseif ($tokenValid): ?>
            <form method="POST" action="reset_password.php">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                <div class="field">
                    <label for="new_password">New Password</label>
                    <div class="input-wrap">
                        <input type="password" id="new_password" name="new_password" minlength="8" required placeholder="At least 8 characters" autocomplete="new-password">
                        <button type="button" class="toggle-vis" onclick="togglePass('new_password', this)">Show</button>
                    </div>
                </div>
                <div class="field">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="input-wrap">
                        <input type="password" id="confirm_password" name="confirm_password" minlength="8" required placeholder="Re-enter your new password" autocomplete="new-password">
                        <button type="button" class="toggle-vis" onclick="togglePass('confirm_password', this)">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Update Password</button>
            </form>
        <?php else: ?>
            <a href="login.php?form=reset" class="btn-primary">Request a New Reset Link</a>
        <?php endif; ?>

        <a href="login.php" class="back-link">&larr; Back to Sign In</a>
    </div>
</div>
<script>
function togglePass(id, btn) {
    var input = document.getElementById(id);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Hide';
    } else {
        input.type = 'password';
        btn.textContent = 'Show';
    }
}
</script>
</body>
</html>
