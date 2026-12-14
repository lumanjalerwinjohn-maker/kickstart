<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/mailer.php') ? __DIR__ . '/../backend/mailer.php' : __DIR__ . '/mailer.php';
require_once file_exists(__DIR__ . '/../backend/password_reset_helper.php') ? __DIR__ . '/../backend/password_reset_helper.php' : __DIR__ . '/password_reset_helper.php';
$googleCfgPath = file_exists(__DIR__ . '/../backend/google_config.php') ? __DIR__ . '/../backend/google_config.php' : __DIR__ . '/google_config.php';
$googleCfg = file_exists($googleCfgPath) ? (array)(require $googleCfgPath) : [];
$googleClientId = trim((string)($googleCfg['client_id'] ?? ''));

$error = '';
$resetError = '';
$resetSuccess = '';
$activeForm = $_GET['form'] ?? 'signin';
$redirectParam = trim($_GET['redirect'] ?? ($_POST['redirect'] ?? ''));

$availableCoaches = [];
if ($conn) {
    $cRes = @$conn->query("SELECT id, full_name, username, position FROM users WHERE role = 'coach' ORDER BY full_name ASC");
    if ($cRes) {
        while ($cRow = $cRes->fetch_assoc()) {
            $availableCoaches[] = $cRow;
        }
    }
}

function getSafeRedirectUrl(string $target, string $default): string {
    if (!empty($target)) {
        if (preg_match('#^/kickstart/([a-zA-Z0-9_\-\./]+\.php(?:\?[a-zA-Z0-9_\-\.=&%]*)?)$#', $target)) {
            return $target;
        }
        if (preg_match('#^[a-zA-Z0-9_\-]+\.php(?:\?[a-zA-Z0-9_\-\.=&%]*)?$#', $target)) {
            return $target;
        }
    }
    return $default;
}

if (!in_array($activeForm, ['signin', 'signup', 'reset'], true)) {
    $activeForm = 'signin';
}

if (isset($_SESSION['user_id'])) {
    $uRole = $_SESSION['role'] ?? 'player';
    $defaultDest = ($uRole === 'admin') ? 'admin.php' : (($uRole === 'coach') ? 'coach.php' : 'index.php');
    header('Location: ' . getSafeRedirectUrl($redirectParam, $defaultDest));
    exit;
}

if (($_GET['timeout'] ?? '') === '1') {
    $error = 'You were automatically logged out after 1 minute of inactivity. Please log in again.';
}

/* =========================================================
   LOGIN AND REGISTRATION PROCESSING
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'signin';
    if ($action === 'signup') {
        $activeForm = 'signup';
    } elseif ($action === 'forgot_password') {
        $activeForm = 'reset';
    } else {
        $activeForm = 'signin';
    }

    /* ---------------- SIGN IN ---------------- */
    if ($activeForm === 'signin') {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $error = 'Please enter your username/email and password.';
        } elseif (!$conn) {
            $error = kickstartDatabaseUnavailableMessage($isRailwayRuntime);
        } else {
            $user = null;
            $stmt = @$conn->prepare(
                "SELECT id, username, email, full_name, avatar, profile_picture, password, role
                 FROM users
                 WHERE username = ? OR email = ?
                 LIMIT 1"
            );
            if ($stmt) {
                $stmt->bind_param('ss', $identifier, $identifier);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }

            if ($user && !empty($user['password']) && password_verify($password, (string)$user['password'])) {
                session_regenerate_id(true);
                loginUser($user);
                $uRole = $user['role'] ?? 'player';
                $_SESSION['role'] = $uRole;

                $defaultDest = ($uRole === 'admin') ? 'admin.php' : (($uRole === 'coach') ? 'coach.php' : 'index.php');
                header('Location: ' . getSafeRedirectUrl($redirectParam, $defaultDest));
                exit;
            }

            $error = 'Incorrect username/email or password.';
        }
    }

    /* ---------------- SIGN UP ---------------- */
    elseif ($activeForm === 'signup') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $position = $_POST['position'] ?? 'Midfielder';
        $role = $_POST['role'] ?? 'player';

        // Public sign-up is restricted to player and coach; admin accounts are created inside admin.php
        if (!in_array($role, ['player', 'coach'], true)) {
            $role = 'player';
        }

        // Auto-generate username from email or full name if not supplied
        if (empty($username)) {
            $baseUser = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower(explode('@', $email)[0] ?? ''));
            if (strlen($baseUser) < 3) {
                $baseUser = preg_replace('/[^a-zA-Z0-9_]/', '', strtolower(str_replace(' ', '_', $fullName)));
            }
            if (strlen($baseUser) < 3) {
                $baseUser = 'player_' . substr(uniqid(), -5);
            }
            $username = substr($baseUser, 0, 24);
        }

        $allowedPositions = ['Striker', 'Midfielder', 'Defender', 'Goalkeeper'];
        $heightCm = ($role === 'player' && isset($_POST['height_cm']) && $_POST['height_cm'] !== '') ? round((float)$_POST['height_cm'], 2) : null;
        $weightKg = ($role === 'player' && isset($_POST['weight_kg']) && $_POST['weight_kg'] !== '') ? round((float)$_POST['weight_kg'], 2) : null;
        $bmiVal = null;
        if ($role === 'player' && $heightCm !== null && $weightKg !== null && $heightCm >= 80 && $heightCm <= 250 && $weightKg >= 20 && $weightKg <= 250) {
            $heightM = $heightCm / 100.0;
            $bmiVal = round($weightKg / ($heightM * $heightM), 1);
        }
        $hasMedical = ($role === 'player') ? trim($_POST['has_medical_condition'] ?? '') : null;
        $medicalNotes = ($role === 'player') ? trim($_POST['medical_notes'] ?? '') : null;
        if ($role === 'player' && $hasMedical === 'no') {
            $medicalNotes = 'None (Fit to play)';
        }
        $medicalSeverity = ($role === 'player' && $hasMedical === 'yes') ? trim($_POST['medical_severity'] ?? '') : ($role === 'player' && $hasMedical === 'no' ? 'none' : null);
        $selectedCoachId = ($role === 'player' && !empty($_POST['coach_id'])) ? (int)$_POST['coach_id'] : null;
        if ($selectedCoachId !== null && $selectedCoachId <= 0) {
            $selectedCoachId = null;
        }
        $privacyConsent = isset($_POST['privacy_consent']) && $_POST['privacy_consent'] === '1';

        if ($email === '' || $password === '' || $fullName === '') {
            $error = 'Please complete all required fields.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            $error = 'Username must be 3–30 characters using letters, numbers, or underscores.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must contain at least 8 characters.';
        } elseif (!in_array($position, $allowedPositions, true)) {
            $error = 'Please select a valid playing position.';
        } elseif ($role === 'player' && $bmiVal === null) {
            $error = 'Please enter a valid Height (80–250 cm) and Weight (20–250 kg) for your player BMI.';
        } elseif ($role === 'player' && !in_array($hasMedical, ['no', 'yes'], true)) {
            $error = 'Please indicate whether you have any medical condition or illness.';
        } elseif ($role === 'player' && $hasMedical === 'yes' && $medicalNotes === '') {
            $error = 'Please specify your medical condition or illness.';
        } elseif ($role === 'player' && $hasMedical === 'yes' && !in_array($medicalSeverity, ['mild', 'moderate', 'severe'], true)) {
            $error = 'Please select the severity of your medical condition.';
        } elseif ($role === 'player' && $hasMedical === 'yes' && $medicalSeverity === 'severe') {
            $error = 'For your safety, players with severe or serious medical conditions are not allowed to use this web app for physical training. Please consult a physician first.';
        } elseif (!$privacyConsent) {
            $error = 'You must agree to the Data Privacy Policy (RA 10173) before creating an account.';
        } else {
            $exists = false;
            if ($conn) {
                $check = @$conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
                if ($check) {
                    $check->bind_param('ss', $username, $email);
                    $check->execute();
                    $exists = $check->get_result()->fetch_assoc();
                    $check->close();
                }
            }
            if (!$exists && isset($firestore)) {
                $exists = $firestore->findUserByIdentifier($username) || $firestore->findUserByIdentifier($email);
            }

            if ($exists) {
                $error = 'Username or email is already registered.';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $displayName = !empty($fullName) ? $fullName : $username;
                $initial = strtoupper(substr($displayName, 0, 1));
                $level = ($role === 'coach') ? 'UEFA Certified Coach' : (($role === 'admin') ? 'Head Administrator' : 'Level 1: First Touches');

                $registered = false;
                $newId = null;

                if ($conn) {
                    if ($conn instanceof PgMysqliCompat) {
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS height_cm NUMERIC(5,2) DEFAULT NULL");
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS weight_kg NUMERIC(5,2) DEFAULT NULL");
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS bmi NUMERIC(4,1) DEFAULT NULL");
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS has_medical_condition VARCHAR(10) DEFAULT NULL");
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS medical_notes TEXT DEFAULT NULL");
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS medical_severity VARCHAR(20) DEFAULT NULL");
                        @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS coach_id INTEGER DEFAULT NULL");
                    } else {
                        foreach ([
                            "height_cm DECIMAL(5,2) DEFAULT NULL",
                            "weight_kg DECIMAL(5,2) DEFAULT NULL",
                            "bmi DECIMAL(4,1) DEFAULT NULL",
                            "has_medical_condition VARCHAR(10) DEFAULT NULL",
                            "medical_notes TEXT DEFAULT NULL",
                            "medical_severity VARCHAR(20) DEFAULT NULL",
                            "coach_id INT DEFAULT NULL",
                        ] as $colDef) {
                            $colName = explode(' ', $colDef)[0];
                            $chkCol = @$conn->query("SHOW COLUMNS FROM users LIKE '$colName'");
                            if ($chkCol && $chkCol->num_rows == 0) {
                                @$conn->query("ALTER TABLE users ADD COLUMN $colDef");
                            }
                        }
                    }
                    $stmt = @$conn->prepare(
                        "INSERT INTO users
                         (full_name, username, email, password, position, avatar, role, level_name, height_cm, weight_kg, bmi, has_medical_condition, medical_notes, medical_severity, coach_id)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    if ($stmt) {
                        $stmt->bind_param('ssssssssdddsssi', $displayName, $username, $email, $hashedPassword, $position, $initial, $role, $level, $heightCm, $weightKg, $bmiVal, $hasMedical, $medicalNotes, $medicalSeverity, $selectedCoachId);
                        if ($stmt->execute()) {
                            $newId = $conn->insert_id;
                            $registered = true;
                            $stmt->close();
                        }
                    }
                }

                if (!$registered) {
                    $newId = time();
                    $registered = true;
                }

                $newUser = [
                    'id' => $newId,
                    'username' => $username,
                    'email' => $email,
                    'password' => $hashedPassword,
                    'full_name' => $displayName,
                    'position' => $position,
                    'avatar' => $initial,
                    'profile_picture' => null,
                    'role' => $role,
                    'level_name' => $level,
                    'xp' => ($role === 'coach' || $role === 'admin') ? 0 : 450,
                    'streak_days' => 1,
                    'unlocked_tier' => ($role === 'admin') ? 'Pro' : 'Easy',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if (isset($firestore)) {
                    $firestore->setDocument('users', (string)$newId, $newUser);
                }

                session_regenerate_id(true);
                loginUser($newUser);
                $_SESSION['role'] = $role;

                if ($role === 'admin') {
                    header('Location: admin.php');
                } elseif ($role === 'coach') {
                    header('Location: coach.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        }
    }

    /* ---------------- FORGOT PASSWORD (EMAIL TOKEN) ---------------- */
    elseif ($action === 'forgot_password') {
        $identifier = trim($_POST['reset_identifier'] ?? '');
        if ($identifier === '') {
            $resetError = 'Please enter your registered email address or username.';
        } elseif (!$conn) {
            $resetError = 'Database connection is unavailable right now. Please try again later.';
        } elseif (!isSmtpConfigured()) {
            $resetError = 'Email delivery is not configured yet. Please set your SMTP credentials in backend/mail_config.php before deploying.';
        } else {
            ensurePasswordResetsTable($conn);

            $stmt = @$conn->prepare("SELECT id, username, email, full_name FROM users WHERE email = ? OR username = ? LIMIT 1");
            $foundUser = null;
            if ($stmt) {
                $stmt->bind_param('ss', $identifier, $identifier);
                $stmt->execute();
                $foundUser = $stmt->get_result()->fetch_assoc();
                $stmt->close();
            }

            if ($foundUser && filter_var($foundUser['email'], FILTER_VALIDATE_EMAIL)) {
                $userId = (int)$foundUser['id'];
                $rawToken = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $rawToken);
                $expiresAt = date('Y-m-d H:i:s', time() + 900); // 15 minutes
                $now = date('Y-m-d H:i:s');

                // Invalidate any previous unused reset tokens for this user
                $inv = @$conn->prepare("UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL");
                if ($inv) {
                    $inv->bind_param('si', $now, $userId);
                    $inv->execute();
                    $inv->close();
                }

                $ins = @$conn->prepare(
                    "INSERT INTO password_resets (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?)"
                );
                if ($ins) {
                    $ins->bind_param('isss', $userId, $foundUser['email'], $tokenHash, $expiresAt);
                    if ($ins->execute()) {
                        $ins->close();
                        $resetUrl = buildPasswordResetUrl($rawToken);
                        $displayName = !empty($foundUser['full_name']) ? $foundUser['full_name'] : $foundUser['username'];
                        $mailRes = sendPasswordResetEmail($foundUser['email'], $displayName, $resetUrl);
                        if (!$mailRes['sent']) {
                            error_log('Password reset email failed: ' . ($mailRes['error'] ?? 'unknown'));
                            $resetError = 'Unable to send reset email right now. Please verify your SMTP configuration.';
                        }
                    } else {
                        $ins->close();
                    }
                }
            }

            if ($resetError === '') {
                $resetSuccess = 'If an account matching that email or username exists, a password reset link has been sent. Please check your inbox and spam folder.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="<?= $activeForm === 'signup' ? 'is-signup' : '' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#06130d">
<title>Kickstart — Football Training Platform</title>
<link rel="icon" type="image/svg+xml" href="images/logo.svg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=Montserrat:ital,wght@0,800;0,900;1,800;1,900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* =========================================================
   RESET & SYSTEM VARIABLES
========================================================= */
*, *::before, *::after {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

:root {
    --neon-green: #f3b233;
    --neon-glow: rgba(243, 178, 51, 0.45);
    --lime-gradient: linear-gradient(90deg, #f3b233, #fbbf24);
    --card-bg: rgba(26, 9, 20, 0.82);
    --card-border: rgba(243, 178, 51, 0.28);
    --input-bg: rgba(255, 255, 255, 0.08);
    --input-border: rgba(243, 178, 51, 0.22);
}

html, body {
    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    color: #ffffff;
    background-color: #0c0409;
    overflow-x: hidden;
    position: relative;
}

/* =========================================================
   CINEMATIC LIVE FOOTBALL BACKGROUND VIDEO WITH AMBIENT GLOW
========================================================= */
.video-bg-container {
    position: fixed;
    inset: 0;
    z-index: 0;
    overflow: hidden;
    background-color: #0c0409;
}

.bg-video {
    position: absolute;
    top: 50%;
    left: 50%;
    min-width: 100%;
    min-height: 100%;
    width: auto;
    height: auto;
    transform: translate(-50%, -50%) scale(1.05);
    object-fit: cover;
    filter: brightness(0.55) contrast(1.18) saturate(0.88);
    pointer-events: none;
    transition: filter 0.8s ease, transform 1.2s ease;
}

body.is-signup .bg-video {
    filter: brightness(0.48) contrast(1.22) saturate(0.84);
    transform: translate(-50%, -50%) scale(1.08);
}

/* Atmospheric MSU Maroon & Gold Gradient Overlays */
.video-overlay {
    position: absolute;
    inset: 0;
    z-index: 1;
    background:
        radial-gradient(circle at 50% 45%, rgba(104, 19, 51, 0.35) 0%, rgba(12, 4, 9, 0.78) 78%),
        radial-gradient(circle at 18% 22%, rgba(104, 19, 51, 0.76) 0%, transparent 58%),
        radial-gradient(circle at 82% 78%, rgba(13, 148, 136, 0.45) 0%, transparent 52%),
        radial-gradient(circle at 50% 15%, rgba(243, 178, 51, 0.16) 0%, transparent 48%),
        linear-gradient(180deg, rgba(12, 4, 9, 0.58) 0%, rgba(20, 7, 16, 0.64) 50%, rgba(10, 3, 8, 0.86) 100%);
    pointer-events: none;
}

/* Discreet Video Control Pill (Bottom Right) */
.video-control-pill {
    position: fixed;
    bottom: 20px;
    right: 22px;
    z-index: 25;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(20, 7, 16, 0.75);
    border: 1px solid rgba(243, 178, 51, 0.35);
    color: #fff;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.5px;
    padding: 8px 16px;
    border-radius: 24px;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    cursor: pointer;
    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.55);
    transition: all 0.25s ease;
    user-select: none;
    -webkit-tap-highlight-color: transparent;
}

.video-control-pill:hover {
    background: rgba(104, 19, 51, 0.9);
    border-color: rgba(243, 178, 51, 0.6);
    color: #f3b233;
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(104, 19, 51, 0.55);
}

.video-control-pill.is-paused {
    border-color: rgba(255, 255, 255, 0.2);
    color: rgba(255, 255, 255, 0.75);
}

.video-control-icon {
    font-size: 11px;
    line-height: 1;
}

@media (max-width: 600px) {
    .video-control-pill {
        bottom: 12px;
        right: 14px;
        padding: 6px 12px;
        font-size: 10.5px;
    }
}

/* =========================================================
   CENTERED PAGE CONTAINER
========================================================= */
.page-container {
    position: relative;
    z-index: 3;
    display: flex;
    flex-direction: column;
    width: 100%;
    min-height: 100vh;
    min-height: 100dvh;
    align-items: center;
    justify-content: center;
    padding: 24px 20px;
    max-width: 460px;
    margin: 0 auto;
}

/* =========================================================
   CENTERED LOGO HEADER
========================================================= */
.brand-header-center {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    margin-bottom: 16px;
}

.brand-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 14px;
}

.brand-icon-wrap {
    position: relative;
    width: 48px;
    height: 48px;
    flex-shrink: 0;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    filter: drop-shadow(0 0 16px rgba(243, 178, 51, 0.35));
}

.brand-icon-svg {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
}

.brand-title {
    font-family: 'Montserrat', sans-serif;
    font-size: 24px;
    font-weight: 900;
    font-style: italic;
    letter-spacing: 0.3px;
    line-height: 1.1;
    white-space: nowrap;
}

.brand-title .brand-kick { color: #ffffff; }
.brand-title .brand-start { color: #f3b233; }

.brand-tagline {
    margin-top: 8px;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 1.8px;
    color: #2dd4bf;
    text-transform: uppercase;
}

.brand-tagline span {
    color: var(--neon-green);
    margin: 0 4px;
}

/* =========================================================
   CURSIVE TAGLINE ON TOP OF CARD
========================================================= */
.cursive-top-tag {
    align-self: center;
    font-family: 'Caveat', cursive;
    font-size: 23px;
    font-weight: 700;
    color: #ffffff;
    text-align: center;
    line-height: 1.1;
    margin-bottom: 8px;
    margin-right: 0;
    text-shadow: 0 2px 8px rgba(0,0,0,0.8);
    transition: opacity 0.35s ease, transform 0.35s ease;
}

.cursive-top-tag .underline-svg {
    display: block;
    width: 95px;
    height: 7px;
    margin: 2px auto 0;
}

/* =========================================================
   CENTERED GLASSMORPHISM CARD
========================================================= */
.glass-card {
    position: relative;
    width: 100%;
    border-radius: 26px;
    background: var(--card-bg);
    border: 1.5px solid var(--card-border);
    backdrop-filter: blur(28px) saturate(140%);
    -webkit-backdrop-filter: blur(28px) saturate(140%);
    box-shadow:
        0 24px 60px rgba(0, 0, 0, 0.6),
        inset 0 1px 1px rgba(255, 255, 255, 0.22);
    padding: 34px 30px;
    overflow: hidden;
}

/* Glow Accents on Card Edge */
.glass-card::before {
    content: '';
    position: absolute;
    top: -40px;
    right: -40px;
    width: 160px;
    height: 160px;
    background: radial-gradient(circle, rgba(243, 178, 51, 0.35) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}

.glass-card::after {
    content: '';
    position: absolute;
    bottom: -50px;
    left: -40px;
    width: 140px;
    height: 140px;
    background: radial-gradient(circle, rgba(104, 19, 51, 0.45) 0%, transparent 70%);
    pointer-events: none;
    z-index: 0;
}

.glass-card > * {
    position: relative;
    z-index: 1;
}

/* =========================================================
   CARD HEADINGS
========================================================= */
/* Sign In Card Header */
.signin-card-header {
    margin-bottom: 20px;
}

.signin-card-bar {
    width: 44px;
    height: 3px;
    background: var(--neon-green);
    border-radius: 2px;
    margin-bottom: 14px;
    box-shadow: 0 0 8px var(--neon-glow);
}

.signin-card-header h2 {
    font-size: 28px;
    font-weight: 800;
    line-height: 1.15;
}

.signin-card-header h2 .green {
    color: var(--neon-green);
}

.signin-card-header p {
    margin-top: 6px;
    font-size: 13.5px;
    color: rgba(255, 255, 255, 0.65);
    line-height: 1.45;
}

/* Sign Up Card Header */
.signup-card-header {
    margin-bottom: 18px;
}

.signup-top-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
}

.signup-eyebrow {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    color: var(--neon-green);
    text-transform: uppercase;
    margin-bottom: 6px;
}

.signup-card-header h2 {
    font-size: 28px;
    font-weight: 800;
    line-height: 1.15;
}

.signup-card-header h2 .green {
    color: var(--neon-green);
}

.signup-card-header p {
    margin-top: 6px;
    font-size: 13.5px;
    color: rgba(255, 255, 255, 0.65);
    line-height: 1.45;
}

.signup-internal-cursive {
    font-family: 'Caveat', cursive;
    font-size: 20px;
    font-weight: 700;
    color: #ffffff;
    text-align: right;
    line-height: 1.1;
    text-shadow: 0 2px 6px rgba(0,0,0,0.6);
    flex-shrink: 0;
}

.signup-internal-cursive .underline-svg {
    display: block;
    width: 85px;
    height: 6px;
    margin-left: auto;
    margin-top: 2px;
}

/* =========================================================
   FORM SWITCHING ANIMATIONS
========================================================= */
.form-stage {
    position: relative;
    width: 100%;
}

.form-transition-ball {
    position: absolute;
    top: 48%;
    left: -38px;
    z-index: 4;
    width: 36px;
    height: 36px;
    opacity: 0;
    pointer-events: none;
    filter: drop-shadow(0 0 9px rgba(120, 245, 38, 0.7));
}

.form-transition-ball svg {
    display: block;
    width: 100%;
    height: 100%;
}

.football-symbol-defs {
    position: absolute;
    width: 0;
    height: 0;
    overflow: hidden;
    pointer-events: none;
}

.glass-card.kick-to-signup {
    animation: cardKickForward 0.62s cubic-bezier(0.22, 0.75, 0.25, 1);
}

.glass-card.kick-to-signin {
    animation: cardKickBackward 0.62s cubic-bezier(0.22, 0.75, 0.25, 1);
}

.glass-card.kick-to-signup .form-transition-ball {
    animation: footballKickForward 0.62s cubic-bezier(0.22, 0.75, 0.25, 1) both;
}

.glass-card.kick-to-signin .form-transition-ball {
    animation: footballKickBackward 0.62s cubic-bezier(0.22, 0.75, 0.25, 1) both;
}

@keyframes footballKickForward {
    0% { left: -38px; top: 54%; opacity: 0; transform: rotate(-100deg) scale(.55); }
    14% { opacity: 1; }
    52% { left: calc(50% - 18px); top: 43%; transform: rotate(330deg) scale(1.08); }
    100% { left: calc(100% + 4px); top: 49%; opacity: 0; transform: rotate(740deg) scale(.72); }
}

@keyframes footballKickBackward {
    0% { left: calc(100% + 4px); top: 49%; opacity: 0; transform: rotate(100deg) scale(.55); }
    14% { opacity: 1; }
    52% { left: calc(50% - 18px); top: 43%; transform: rotate(-330deg) scale(1.08); }
    100% { left: -38px; top: 54%; opacity: 0; transform: rotate(-740deg) scale(.72); }
}

@keyframes cardKickForward {
    0%, 100% { transform: translateX(0) rotate(0); box-shadow: 0 24px 60px rgba(0,0,0,.6), inset 0 1px 1px rgba(255,255,255,.22); }
    22% { transform: translateX(-5px) rotate(-.45deg); }
    48% { transform: translateX(4px) rotate(.3deg); box-shadow: 0 24px 64px rgba(0,0,0,.62), 0 0 24px rgba(120,245,38,.2), inset 0 1px 1px rgba(255,255,255,.22); }
    76% { transform: translateX(-2px) rotate(-.12deg); }
}

@keyframes cardKickBackward {
    0%, 100% { transform: translateX(0) rotate(0); box-shadow: 0 24px 60px rgba(0,0,0,.6), inset 0 1px 1px rgba(255,255,255,.22); }
    22% { transform: translateX(5px) rotate(.45deg); }
    48% { transform: translateX(-4px) rotate(-.3deg); box-shadow: 0 24px 64px rgba(0,0,0,.62), 0 0 24px rgba(120,245,38,.2), inset 0 1px 1px rgba(255,255,255,.22); }
    76% { transform: translateX(2px) rotate(.12deg); }
}

.form-view {
    width: 100%;
}

.form-view.view-hidden {
    display: none;
    opacity: 0;
    pointer-events: none;
}

.form-view.view-active {
    display: block;
    opacity: 1;
    pointer-events: auto;
    animation: formFadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

.form-view.view-active.enter-from-right {
    will-change: transform, opacity;
    animation: formEnterFromRight 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.form-view.view-active.enter-from-left {
    will-change: transform, opacity;
    animation: formEnterFromLeft 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.form-view.fading-out {
    display: block;
    will-change: transform, opacity;
    animation: formFadeOut 0.18s cubic-bezier(0.4, 0, 1, 1) forwards;
    pointer-events: none;
}

.form-view.fading-out.exit-to-left {
    will-change: transform, opacity;
    animation: formExitToLeft 0.18s cubic-bezier(0.4, 0, 1, 1) forwards;
}

.form-view.fading-out.exit-to-right {
    will-change: transform, opacity;
    animation: formExitToRight 0.18s cubic-bezier(0.4, 0, 1, 1) forwards;
}

@keyframes formEnterFromRight {
    0% { opacity: 0; transform: translate3d(24px, 4px, 0) scale(0.985); }
    100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
}

@keyframes formEnterFromLeft {
    0% { opacity: 0; transform: translate3d(-24px, 4px, 0) scale(0.985); }
    100% { opacity: 1; transform: translate3d(0, 0, 0) scale(1); }
}

@keyframes formExitToLeft {
    to { opacity: 0; transform: translate3d(-18px, 0, 0) scale(0.985); }
}

@keyframes formExitToRight {
    to { opacity: 0; transform: translate3d(18px, 0, 0) scale(0.985); }
}

@keyframes formFadeIn {
    0% {
        opacity: 0;
        transform: translateY(12px) scale(0.98);
    }
    100% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@keyframes formFadeOut {
    0% {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translateY(-10px) scale(0.98);
    }
}

/* Keep Sign In / Sign Up slide & kick-ball transition active */

/* =========================================================
   INPUT CONTROLS (PILL-SHAPED GLASS FIELDS)
========================================================= */
.input-group {
    margin-bottom: 12px;
}

.pill-input {
    position: relative;
    display: flex;
    align-items: center;
    background: var(--input-bg);
    border: 1px solid var(--input-border);
    border-radius: 16px;
    padding: 8px 16px;
    min-height: 52px;
    transition: border-color 0.25s, background-color 0.25s, box-shadow 0.25s;
}

.pill-input:focus-within {
    border-color: rgba(120, 245, 38, 0.6);
    background: rgba(120, 245, 38, 0.05);
    box-shadow: 0 0 0 3px rgba(120, 245, 38, 0.12);
}

.pill-icon {
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    margin-right: 12px;
    color: rgba(255, 255, 255, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
}

.pill-icon svg {
    width: 18px;
    height: 18px;
    stroke: currentColor;
    stroke-width: 1.8;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.pill-body {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.pill-label {
    font-size: 9.5px;
    font-weight: 700;
    color: rgba(255, 255, 255, 0.55);
    letter-spacing: 0.4px;
    line-height: 1.1;
    margin-bottom: 2px;
}

.pill-body input,
.pill-body select {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    color: #ffffff;
    font-family: inherit;
    font-size: 13.5px;
    line-height: 1.3;
    padding: 0;
}

.pill-body input::placeholder {
    color: rgba(255, 255, 255, 0.35);
}

.pill-body select {
    cursor: pointer;
    -webkit-appearance: none;
    -moz-appearance: none;
    appearance: none;
    color: #ffffff;
}

.pill-body select option {
    background: #0f241a;
    color: #ffffff;
}

/* Eye Toggle & Select Chevron */
.pill-btn-toggle {
    flex-shrink: 0;
    background: none;
    border: none;
    color: rgba(255, 255, 255, 0.4);
    cursor: pointer;
    padding: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: color 0.2s;
}

.pill-btn-toggle:hover {
    color: rgba(255, 255, 255, 0.85);
}

.pill-btn-toggle svg {
    width: 18px;
    height: 18px;
    stroke: currentColor;
    stroke-width: 1.8;
    fill: none;
}

.pill-chevron {
    flex-shrink: 0;
    color: rgba(255, 255, 255, 0.45);
    display: flex;
    align-items: center;
    pointer-events: none;
}

.pill-chevron svg {
    width: 16px;
    height: 16px;
    stroke: currentColor;
    stroke-width: 2;
    fill: none;
}

/* =========================================================
   OPTIONS ROW (REMEMBER ME & FORGOT PASSWORD)
========================================================= */
.options-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 6px 0 16px;
    font-size: 12px;
}

.custom-checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
    user-select: none;
    color: rgba(255, 255, 255, 0.7);
}

.custom-checkbox-wrap input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    cursor: pointer;
}

.custom-box {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    background: rgba(255, 255, 255, 0.1);
    border: 1.5px solid rgba(255, 255, 255, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.custom-checkbox-wrap input[type="checkbox"]:checked ~ .custom-box {
    background: var(--neon-green);
    border-color: var(--neon-green);
    box-shadow: 0 0 8px rgba(120, 245, 38, 0.4);
}

.custom-box svg {
    width: 11px;
    height: 11px;
    stroke: #0a1a12;
    stroke-width: 2.8;
    fill: none;
    display: none;
}

.custom-checkbox-wrap input[type="checkbox"]:checked ~ .custom-box svg {
    display: block;
}

.forgot-password-btn {
    color: var(--neon-green);
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    transition: opacity 0.2s;
}

.forgot-password-btn:hover {
    text-decoration: underline;
    opacity: 0.85;
}

.reset-help-box {
    margin: 18px 0 22px;
    padding: 15px 16px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    border-radius: 16px;
    background: rgba(255, 255, 255, 0.055);
    color: rgba(255, 255, 255, 0.76);
    font-size: 13px;
    line-height: 1.6;
}

.alert-error {
    margin: 0 0 16px;
    padding: 12px 15px;
    border-radius: 14px;
    background: rgba(255, 107, 107, 0.12);
    border: 1px solid rgba(255, 107, 107, 0.4);
    color: #ffb3b3;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.5;
}

.reset-help-box strong {
    display: block;
    margin-bottom: 4px;
    color: #fff;
    font-size: 13.5px;
}

.provider-recovery-links {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 12px;
}

.provider-recovery-links a {
    flex: 1 1 145px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 40px;
    padding: 8px 12px;
    border: 1px solid rgba(243, 178, 51, 0.3);
    border-radius: 10px;
    background: rgba(243, 178, 51, 0.08);
    color: #f3b233;
    font-size: 12px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s, transform 0.2s;
}

.provider-recovery-links a:hover {
    background: rgba(243, 178, 51, 0.16);
    border-color: rgba(243, 178, 51, 0.6);
    transform: translateY(-1px);
}

.verification-status {
    margin: 14px 0;
    padding: 12px 14px;
    border: 1px solid rgba(243, 178, 51, 0.24);
    border-radius: 12px;
    background: rgba(243, 178, 51, 0.07);
    color: rgba(255, 255, 255, 0.82);
    font-size: 13px;
    line-height: 1.55;
}

.verification-email {
    display: block;
    margin-top: 5px;
    color: #f3b233;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.auth-secondary-action {
    width: 100%;
    min-height: 48px;
    margin-top: 10px;
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
    font: inherit;
    font-size: 13px;
    font-weight: 800;
    cursor: pointer;
    transition: background 0.2s, border-color 0.2s;
}

.auth-secondary-action:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.32);
}

/* =========================================================
   SUBMIT BUTTONS (BRIGHT LIME PILL)
========================================================= */
.btn-primary-action {
    position: relative;
    width: 100%;
    min-height: 58px;
    border: none;
    border-radius: 999px;
    background: var(--lime-gradient);
    color: #08170f;
    font-family: inherit;
    font-size: 16px;
    font-weight: 800;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 8px 24px rgba(120, 245, 38, 0.35);
    transition: transform 0.2s, box-shadow 0.2s;
}

.btn-primary-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(120, 245, 38, 0.45);
}

.btn-primary-action:active {
    transform: translateY(0);
}

.btn-primary-action svg {
    width: 19px;
    height: 19px;
    stroke: currentColor;
    stroke-width: 2.5;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.submit-button-content {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: opacity 0.14s ease;
}

.submit-button-loading {
    position: absolute;
    inset: 0;
    display: none;
    align-items: center;
    justify-content: center;
    gap: 9px;
    font-size: 13px;
}

.btn-primary-action.is-loading .submit-button-content {
    opacity: 0;
}

.btn-primary-action.is-loading .submit-button-loading {
    display: inline-flex;
}

.btn-primary-action.is-loading,
.btn-primary-action.is-loading:hover,
.btn-primary-action.is-loading:active {
    cursor: progress;
    transform: none;
    box-shadow: 0 8px 24px rgba(120, 245, 38, 0.35);
}

.btn-primary-action.is-loading:disabled {
    opacity: 1;
}

.btn-primary-action .submit-loading-football {
    width: 25px;
    height: 25px;
    flex: 0 0 25px;
    animation: submitFootballSpin 0.9s linear infinite;
}

@keyframes submitFootballSpin {
    to { transform: rotate(360deg); }
}

@media (prefers-reduced-motion: reduce) {
    .btn-primary-action .submit-loading-football {
        animation: none;
    }
}

/* =========================================================
   DIVIDER & GOOGLE BUTTON
========================================================= */
.divider-row {
    display: flex;
    align-items: center;
    gap: 14px;
    margin: 14px 0;
    color: rgba(255, 255, 255, 0.35);
    font-size: 11px;
    font-weight: 700;
}

.divider-row::before,
.divider-row::after {
    content: "";
    flex: 1;
    height: 1px;
    background: rgba(255, 255, 255, 0.12);
}

.btn-google-pill {
    position: relative;
    width: 100%;
    min-height: 46px;
    padding: 0 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: #131314;
    border: 1px solid #5f6368;
    color: #e3e3e3;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 0.2px;
    cursor: pointer;
    text-decoration: none;
    margin-bottom: 12px;
    transition: background 0.2s, border-color 0.2s, transform 0.2s;
}

.btn-google-pill:hover {
    background: #1e1f20;
    border-color: #8e918f;
    transform: translateY(-1px);
}

.btn-google-pill .g-circle {
    position: absolute;
    left: 6px;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
}

.btn-google-pill .g-circle svg {
    width: 18px;
    height: 18px;
}

/* =========================================================
   BOTTOM SWITCH LINK
========================================================= */
.footer-switch-text {
    margin-top: 16px;
    text-align: center;
    font-size: 12.5px;
    color: rgba(255, 255, 255, 0.6);
}

.footer-switch-text button {
    border: none;
    background: none;
    color: var(--neon-green);
    font-family: inherit;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    margin-left: 4px;
    transition: opacity 0.2s;
}

.footer-switch-text button:hover {
    text-decoration: underline;
    opacity: 0.85;
}

/* =========================================================
   ERROR NOTIFICATION
========================================================= */
.error-banner {
    margin-bottom: 14px;
    padding: 10px 14px;
    border-radius: 12px;
    background: rgba(255, 60, 60, 0.15);
    border: 1px solid rgba(255, 80, 80, 0.35);
    color: #ffb8b8;
    font-size: 12px;
    line-height: 1.45;
}

/* =========================================================
   BOTTOM BADGES (CENTERED BELOW CARD)
========================================================= */
.badges-container-center {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 22px;
    margin-top: 24px;
    padding: 12px 18px;
    background: rgba(10, 22, 16, 0.5);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
}

.badge-item {
    display: flex;
    align-items: center;
    gap: 8px;
}

.badge-icon-box {
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.badge-icon-box svg {
    width: 22px;
    height: 22px;
    stroke: var(--neon-green);
    filter: drop-shadow(0 0 6px rgba(120, 245, 38, 0.3));
}

.badge-text-box {
    display: flex;
    flex-direction: column;
}

.badge-title {
    font-size: 11px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.2;
}

.badge-subtitle {
    font-size: 11px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.2;
}

/* Quick Demo Tooltip */
.demo-quick-bar {
    margin-top: 14px;
    text-align: center;
    font-size: 11.5px;
    color: rgba(255, 255, 255, 0.5);
}

.demo-quick-bar code {
    color: var(--neon-green);
    background: rgba(255, 255, 255, 0.08);
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
}

/* =========================================================
   RESPONSIVE DESIGN
========================================================= */
@media (max-width: 768px) {
    .glass-card {
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        background: rgba(20, 7, 15, 0.88);
    }
}

@media (max-width: 520px) {
    .page-container {
        padding: 24px 14px;
    }

    .glass-card {
        padding: 26px 18px;
        border-radius: 20px;
    }

    .brand-title {
        font-size: 19px;
    }

    .brand-icon-wrap {
        width: 44px;
        height: 44px;
    }

    .brand-tagline {
        font-size: 9.5px;
        letter-spacing: 1.2px;
    }

    .badges-container-center {
        gap: 12px;
        padding: 10px 12px;
    }

    .badge-icon-box svg {
        width: 18px;
        height: 18px;
    }

    .badge-title, .badge-subtitle {
        font-size: 10px;
    }

    .btn-primary-action {
        min-height: 55px;
        font-size: 15px;
    }
}

/* =========================================================
   NON-SCROLLABLE LOGIN VIEW & COMPACT SIGN UP VIEW
========================================================= */
html:not(.is-signup),
body:not(.is-signup) {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100vh;
    height: 100dvh;
    min-height: 100dvh;
    max-height: 100dvh;
    overflow: hidden;
    overscroll-behavior: none;
    touch-action: manipulation;
}
body:not(.is-signup) .page-container {
    height: 100vh;
    height: 100dvh;
    min-height: 100dvh;
    max-height: 100dvh;
    padding: clamp(6px, 1.5vh, 18px) clamp(12px, 3vw, 20px);
    justify-content: center;
    overflow: hidden;
}
body:not(.is-signup) .brand-header-center {
    margin-bottom: clamp(4px, 1vh, 12px);
}
body:not(.is-signup) .cursive-top-tag {
    font-size: clamp(17px, 2.4vh, 23px);
    margin-bottom: clamp(4px, 0.8vh, 8px);
}
body:not(.is-signup) .glass-card {
    padding: clamp(12px, 2vh, 22px) clamp(14px, 4vw, 26px);
}
body:not(.is-signup) .signin-card-header {
    margin-bottom: clamp(4px, 1vh, 10px);
}
body:not(.is-signup) .signin-card-header h2 {
    font-size: clamp(19px, 2.6vh, 25px);
}
body:not(.is-signup) .alert-box {
    padding: 7px 12px;
    margin-bottom: 6px;
    font-size: 12px;
}
body:not(.is-signup) .input-group {
    margin-bottom: clamp(5px, 0.9vh, 10px);
}
body:not(.is-signup) .pill-input {
    min-height: clamp(38px, 5vh, 46px);
}
body:not(.is-signup) .options-line {
    margin-bottom: clamp(6px, 1vh, 12px);
    font-size: 12px;
}
body:not(.is-signup) .btn-primary-action {
    min-height: clamp(40px, 5.2vh, 48px);
}
body:not(.is-signup) .divider-row {
    margin: clamp(5px, 0.9vh, 10px) 0;
}
body:not(.is-signup) .btn-google-pill {
    min-height: clamp(38px, 4.8vh, 44px);
    margin-bottom: clamp(4px, 0.8vh, 8px);
}
body:not(.is-signup) .btn-google-pill .g-circle {
    width: 26px;
    height: 26px;
}
body:not(.is-signup) .footer-switch-text {
    margin-top: clamp(4px, 0.9vh, 10px);
}
body:not(.is-signup) .trust-strip {
    margin-top: clamp(4px, 1vh, 10px);
}
@media (max-width: 520px) {
    body:not(.is-signup) .page-container {
        padding: 8px 14px;
        justify-content: center;
    }
    body:not(.is-signup) .brand-icon-wrap {
        width: 36px;
        height: 36px;
    }
    body:not(.is-signup) .brand-title {
        font-size: 17px;
    }
    body:not(.is-signup) .brand-tagline {
        font-size: 8.5px;
    }
    body:not(.is-signup) .cursive-top-tag {
        font-size: 16px;
        margin-bottom: 2px;
    }
    body:not(.is-signup) .cursive-top-tag .underline-svg {
        width: 68px;
        height: 5px;
    }
    body:not(.is-signup) .glass-card {
        padding: 14px 16px;
        border-radius: 20px;
    }
    body:not(.is-signup) .signin-card-header h2 {
        font-size: 20px;
    }
    body:not(.is-signup) .signin-card-header p {
        font-size: 11.5px;
        margin-top: 2px;
    }
    body:not(.is-signup) .pill-input {
        min-height: 42px;
    }
    body:not(.is-signup) .btn-primary-action {
        min-height: 43px;
        font-size: 14px;
    }
    body:not(.is-signup) .btn-google-pill {
        min-height: 40px;
        font-size: 13px;
    }
    body:not(.is-signup) .badges-container-center {
        padding: 6px 10px;
        gap: 8px;
    }
    body:not(.is-signup) .video-control-pill {
        display: none;
    }
}
@media (max-height: 380px) {
    html:not(.is-signup),
    body:not(.is-signup) {
        position: static;
        height: auto;
        max-height: none;
        overflow-y: auto;
    }
    body:not(.is-signup) .page-container {
        height: auto;
        max-height: none;
        overflow: visible;
    }
}

html.is-signup,
body.is-signup {
    height: auto;
    min-height: 100dvh;
    max-height: none;
    overflow-y: auto;
    overflow-x: hidden;
}

body.is-signup .page-container {
    padding: clamp(10px, 2vh, 22px) 20px;
    justify-content: center;
}

body.is-signup .glass-card {
    padding: clamp(22px, 2.8vh, 30px) 30px;
}

body.is-signup .input-group {
    margin-bottom: 9px;
}

body.is-signup .pill-input {
    min-height: 48px;
}

body.is-signup .signup-card-header {
    margin-bottom: 12px;
}

body.is-signup .divider-row {
    margin: 10px 0;
}
/* Smooth, tactile feedback for sign-in and sign-up actions */
.btn-primary-action {
    isolation: isolate;
    overflow: hidden;
    transition: transform 0.22s cubic-bezier(0.2, 0.75, 0.25, 1), box-shadow 0.24s ease, filter 0.24s ease;
}

.btn-primary-action::before {
    content: '';
    position: absolute;
    z-index: 0;
    top: -35%;
    bottom: -35%;
    left: -42%;
    width: 34%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.42), transparent);
    transform: translateX(-220%) skewX(-18deg);
    transition: transform 0.68s cubic-bezier(0.2, 0.75, 0.25, 1);
    pointer-events: none;
}

.btn-primary-action:hover {
    transform: translateY(-2px) scale(1.012);
    filter: brightness(1.04);
}

.btn-primary-action:hover::before {
    transform: translateX(560%) skewX(-18deg);
}

.btn-primary-action:active {
    transform: translateY(0) scale(0.985);
    filter: brightness(0.98);
}

.btn-primary-action:focus-visible {
    outline: 3px solid rgba(184, 255, 101, 0.72);
    outline-offset: 4px;
}

.btn-primary-action .submit-button-content,
.btn-primary-action .submit-button-loading {
    z-index: 1;
}

.btn-primary-action.is-loading::before {
    opacity: 0;
    transition: none;
}

@media (prefers-reduced-motion: reduce) {
    .btn-primary-action,
    .btn-primary-action::before {
        transition: none !important;
    }

    .btn-primary-action:hover,
    .btn-primary-action:active {
        transform: none;
        filter: none;
    }
}
</style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>

<body class="<?= $activeForm === 'signup' ? 'is-signup' : '' ?>">

<!-- CINEMATIC LIVE FOOTBALL BACKGROUND VIDEO WITH AMBIENT GLOW -->
<div class="video-bg-container" id="videoBgContainer">
    <video id="bgVideo" class="bg-video" autoplay loop muted playsinline poster="images/highlights_poster.jpg" preload="metadata">
        <source src="videos/cinematic_penalty.mp4" type="video/mp4">
        <source src="videos/aesthetic_football.mp4" type="video/mp4">
    </video>
    <div class="video-overlay"></div>
</div>

<div class="page-container">

    <!-- =========================================================
         CENTERED LOGO & BRANDING (Kickstart)
    ========================================================== -->
    <div class="brand-header-center">
        <div class="brand-row">
            <div class="brand-icon-wrap">
                <img src="images/logo.svg" alt="Kickstart Logo" class="brand-icon-svg">
            </div>
            <div class="brand-title">
                <span class="brand-kick">Kick</span><span class="brand-start">start</span>
            </div>
        </div>
        <div class="brand-tagline">
            LEARN <span>/</span> PRACTICE <span>/</span> IMPROVE
        </div>
    </div>

    <!-- Cursive tagline right above the card -->
    <div class="cursive-top-tag" id="topCursiveTag" style="<?= $activeForm === 'signup' ? 'opacity:0; pointer-events:none;' : '' ?>">
        Better Players<br>Start Here.
        <svg class="underline-svg" viewBox="0 0 120 10" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M2 5 C35 1, 85 8, 118 3" stroke="#f3b233" stroke-width="3.5" stroke-linecap="round"/>
        </svg>
    </div>

    <!-- =========================================================
         CENTERED GLASSMORPHISM CARD
    ========================================================== -->
    <div class="glass-card">

        <div class="form-stage">
            <svg class="football-symbol-defs" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">
                <symbol id="kickstartFootball" viewBox="0 0 48 48">
                    <defs>
                        <radialGradient id="kickstartBallShell" cx="32%" cy="25%" r="82%">
                            <stop offset="0" stop-color="#fff"/>
                            <stop offset=".42" stop-color="#f0f2ef"/>
                            <stop offset=".76" stop-color="#c5cacc"/>
                            <stop offset="1" stop-color="#747b7e"/>
                        </radialGradient>
                    <radialGradient id="kickstartBallPanel" cx="28%" cy="22%" r="88%">
                        <stop offset="0" stop-color="#52585c"/>
                        <stop offset=".48" stop-color="#1b1e21"/>
                        <stop offset="1" stop-color="#030405"/>
                    </radialGradient>
                    <radialGradient id="kickstartBallVolume" cx="31%" cy="24%" r="78%">
                        <stop offset="0" stop-color="#fff" stop-opacity=".16"/>
                        <stop offset=".48" stop-color="#fff" stop-opacity=".04"/>
                        <stop offset=".76" stop-color="#101416" stop-opacity=".08"/>
                        <stop offset="1" stop-color="#030507" stop-opacity=".58"/>
                    </radialGradient>
                    <filter id="kickstartBallPanelDepth" x="-25%" y="-25%" width="150%" height="150%">
                        <feDropShadow dx=".45" dy=".7" stdDeviation=".65" flood-color="#000" flood-opacity=".7"/>
                    </filter>
                    </defs>
                    <circle cx="24" cy="24" r="21.6" fill="url(#kickstartBallShell)" stroke="#565d60" stroke-width="1.1"/>
                    <g fill="url(#kickstartBallPanel)" stroke="#5d6467" stroke-width=".65" stroke-linejoin="round" filter="url(#kickstartBallPanelDepth)">
                        <path d="m19.7 5.2 8.6 0 3.2 7-7.5 5.1-7.5-5.1z"/>
                        <path d="m24 16 7.1 5.1-2.7 8.3h-8.8l-2.7-8.3z"/>
                        <path d="m39 12.4 4 7.7-3.9 7.5-8 1.8-0.1-8.3z"/>
                        <path d="m35.2 41.4-7.7 3.8-7.4-4.2-.5-11.6h8.8z"/>
                        <path d="m6 35.2-3.2-7.5 4-7.4 10.1.8 2.7 8.3z"/>
                        <path d="m8.4 10.1 7.6-5.3 3.6 7.3-2.7 9.0-10.1-.8z"/>
                    </g>
                    <path d="m17 12.2-.1 8.9m14.4-8.9-.2 8.9m-14 8.3-3.3 8.6m14.5-8.6 6.9 10m-21-21.9-9.3-1.2" fill="none" stroke="#8a9092" stroke-width=".55" stroke-linecap="round" opacity=".68"/>
                    <circle cx="24" cy="24" r="21.6" fill="url(#kickstartBallVolume)"/>
                    <ellipse cx="15.2" cy="10.8" rx="7.4" ry="3.1" fill="#fff" opacity=".32" transform="rotate(-34 15.2 10.8)"/>
                    <ellipse cx="14.7" cy="10.3" rx="3.2" ry="1.1" fill="#fff" opacity=".5" transform="rotate(-34 14.7 10.3)"/>
                    <circle cx="24" cy="24" r="20.8" fill="none" stroke="#fff" stroke-width=".6" opacity=".55"/>
                </symbol>
            </svg>
            <div class="form-transition-ball" aria-hidden="true">
                <svg viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg"><use href="#kickstartFootball"/></svg>
            </div>

            <!-- ==============================================
                 SIGN IN FORM VIEW
            =============================================== -->
            <form
                action="login.php"
                method="POST"
                id="signinForm"
                class="form-view <?= $activeForm === 'signin' ? 'view-active' : 'view-hidden' ?>">

                <input type="hidden" name="action" value="signin">
                <?php if (!empty($redirectParam)): ?>
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectParam) ?>">
                <?php endif; ?>

                <div class="signin-card-header">
                    <div class="signin-card-bar"></div>
                    <h2>Welcome <span class="green">Back</span></h2>
                    <p>Log in to continue your Kickstart journey.</p>
                </div>

                <?php if ($error !== '' && $activeForm === 'signin'): ?>
                    <div class="error-banner" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <!-- Email or Username Input -->
                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div class="pill-body">
                            <input
                                type="text"
                                name="identifier"
                                placeholder="Email or Username"
                                autocomplete="username"
                                required>
                        </div>
                    </div>
                </div>

                <!-- Password Input -->
                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </div>
                        <div class="pill-body">
                            <input
                                type="password"
                                name="password"
                                id="signinPassword"
                                placeholder="Password"
                                autocomplete="current-password"
                                required>
                        </div>
                        <button type="button" class="pill-btn-toggle" onclick="togglePasswordVisibility('signinPassword', this)">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Remember me / Forgot password -->
                <div class="options-line">
                    <label class="custom-checkbox-wrap">
                        <input type="checkbox" name="remember" checked>
                        <span class="custom-box">
                            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        Remember me
                    </label>
                    <a href="javascript:void(0)" class="forgot-password-btn" onclick="transitionToForm('reset')">Forgot password?</a>
                </div>

                <!-- Log In Button -->
                <button class="btn-primary-action" type="submit">
                    <span class="submit-button-content">
                        <svg viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                        Log In
                    </span>
                    <span class="submit-button-loading" aria-hidden="true">
                        <svg class="submit-loading-football" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg"><use href="#kickstartFootball"/></svg>
                        <span>Signing in...</span>
                    </span>
                </button>

                <!-- OR Divider -->
                <div class="divider-row">OR</div>

                <!-- Google Button -->
                <a href="javascript:void(0)" class="btn-google-pill" onclick="startKickstartOAuth('google', 'signin', this); return false;">
                    <span class="g-circle" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                        </svg>
                    </span>
                    <span>Sign in with Google</span>
                </a>

                <!-- Switch to Signup -->
                <p class="footer-switch-text">
                    Don't have an account?
                    <button type="button" onclick="transitionToForm('signup')">Sign Up</button>
                </p>

            </form>

            <!-- ==============================================
                 SIGN UP FORM VIEW
            =============================================== -->
            <form
                action="login.php"
                method="POST"
                id="signupForm"
                class="form-view <?= $activeForm === 'signup' ? 'view-active' : 'view-hidden' ?>">

                <input type="hidden" name="action" value="signup">

                <div class="signup-card-header">
                    <div class="signup-top-row">
                        <div>
                            <div class="signup-eyebrow">CREATE YOUR ACCOUNT</div>
                            <h2>Join <span class="green" style="color:#f3b233;">Kickstart</span></h2>
                        </div>
                        <div class="signup-internal-cursive">
                            Better Players<br>Start Here.
                            <svg class="underline-svg" viewBox="0 0 100 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M2 4 C30 1, 70 7, 98 2" stroke="#f3b233" stroke-width="3" stroke-linecap="round"/>
                            </svg>
                        </div>
                    </div>
                    <p>Take the first step towards becoming a better football player.</p>
                </div>

                <?php if ($error !== '' && $activeForm === 'signup'): ?>
                    <div class="error-banner" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>



                <!-- Full Name -->
                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </div>
                        <div class="pill-body">
                            <span class="pill-label">Full Name</span>
                            <input
                                type="text"
                                name="full_name"
                                id="signupFullName"
                                placeholder="Enter your full name"
                                required>
                        </div>
                    </div>
                </div>

                <!-- Hidden auto-generated username field -->
                <input type="hidden" name="username" id="signupUsername" value="">

                <!-- Email Address -->
                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        </div>
                        <div class="pill-body">
                            <span class="pill-label">Email Address</span>
                            <input
                                type="email"
                                name="email"
                                id="signupEmail"
                                placeholder="you@example.com"
                                required>
                        </div>
                    </div>
                </div>

                <!-- Password -->
                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </div>
                        <div class="pill-body">
                            <span class="pill-label">Password</span>
                            <input
                                type="password"
                                name="password"
                                id="signupPassword"
                                placeholder="Create a password"
                                minlength="8"
                                required>
                        </div>
                        <button type="button" class="pill-btn-toggle" onclick="togglePasswordVisibility('signupPassword', this)">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </div>
                        <div class="pill-body">
                            <span class="pill-label">Confirm Password</span>
                            <input
                                type="password"
                                id="signupPasswordConfirm"
                                placeholder="Re-enter your password"
                                minlength="8"
                                required>
                        </div>
                        <button type="button" class="pill-btn-toggle" onclick="togglePasswordVisibility('signupPasswordConfirm', this)">
                            <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <input type="hidden" name="position" value="Midfielder">

                <div class="input-group">
                    <div class="pill-input">
                        <div class="pill-icon">
                            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <div class="pill-body">
                            <span class="pill-label">Account Type</span>
                            <select name="role" id="signupRoleSelect" required>
                                <option value="player" selected>Player</option>
                                <option value="coach">Coach / Trainer</option>
                            </select>
                        </div>
                        <div class="pill-chevron">
                            <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                        </div>
                    </div>
                </div>

                <!-- Player Body Mass Index (BMI) -->
                <div id="playerBmiGroup" class="bmi-signup-group">
                    <!-- Choose Your Coach -->
                    <div class="input-group" style="margin-bottom:10px;">
                        <div class="pill-input">
                            <div class="pill-icon">
                                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </div>
                            <div class="pill-body">
                                <span class="pill-label">Choose Your Coach</span>
                                <select name="coach_id" id="signupCoachId">
                                    <option value=""><?= empty($availableCoaches) ? 'Academy Coaching Staff (Default)' : '-- Choose your Coach (Optional) --' ?></option>
                                    <?php foreach ($availableCoaches as $ac): ?>
                                        <option value="<?= (int)$ac['id'] ?>" <?= ((string)($_POST['coach_id'] ?? '') === (string)$ac['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($ac['full_name'] ?: $ac['username']) ?><?= !empty($ac['position']) ? ' (' . htmlspecialchars($ac['position']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="pill-chevron">
                                <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                        </div>
                    </div>

                    <div class="bmi-signup-grid">
                        <div class="input-group" style="margin-bottom:0;">
                            <div class="pill-input">
                                <div class="pill-icon">
                                    <svg viewBox="0 0 24 24"><path d="M12 2v20M8 6h4M8 10h2M8 14h4M8 18h2"/></svg>
                                </div>
                                <div class="pill-body">
                                    <span class="pill-label">Height (cm)</span>
                                    <input type="number" id="signupHeightCm" name="height_cm" min="80" max="250" step="0.1"
                                           value="<?= htmlspecialchars($_POST['height_cm'] ?? '') ?>"
                                           placeholder="e.g. 170" required>
                                </div>
                            </div>
                        </div>
                        <div class="input-group" style="margin-bottom:0;">
                            <div class="pill-input">
                                <div class="pill-icon">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="3"/><path d="M5 21h14l-1.5-10h-11z"/></svg>
                                </div>
                                <div class="pill-body">
                                    <span class="pill-label">Weight (kg)</span>
                                    <input type="number" id="signupWeightKg" name="weight_kg" min="20" max="250" step="0.1"
                                           value="<?= htmlspecialchars($_POST['weight_kg'] ?? '') ?>"
                                           placeholder="e.g. 62" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bmi-preview-bar" id="signupBmiPreview">
                        <span class="bmi-preview-title">Player BMI</span>
                        <span class="bmi-preview-value" id="signupBmiValue">--.-</span>
                        <span class="bmi-preview-badge" id="signupBmiBadge">Enter height &amp; weight</span>
                    </div>

                    <!-- Player Health / Medical Condition Declaration -->
                    <div class="input-group" style="margin-top:12px;margin-bottom:0;">
                        <div class="pill-input">
                            <div class="pill-icon">
                                <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                            </div>
                            <div class="pill-body">
                                <span class="pill-label">Medical / Health Status</span>
                                <select name="has_medical_condition" id="signupMedicalStatus" required>
                                    <option value="" <?= empty($_POST['has_medical_condition']) ? 'selected' : '' ?>>-- Do you have any illness / condition? --</option>
                                    <option value="no" <?= (($_POST['has_medical_condition'] ?? '') === 'no') ? 'selected' : '' ?>>No, I have no illness (Fit to play)</option>
                                    <option value="yes" <?= (($_POST['has_medical_condition'] ?? '') === 'yes') ? 'selected' : '' ?>>Yes, I have a medical condition</option>
                                </select>
                            </div>
                            <div class="pill-chevron">
                                <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                            </div>
                        </div>
                    </div>

                    <div id="signupMedicalNotesWrap" style="margin-top:10px;display:none;">
                        <div class="input-group" style="margin-bottom:10px;">
                            <div class="pill-input">
                                <div class="pill-icon">
                                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                                </div>
                                <div class="pill-body">
                                    <span class="pill-label">Specify Illness / Condition</span>
                                    <input type="text" id="signupMedicalNotes" name="medical_notes" maxlength="300"
                                           value="<?= htmlspecialchars($_POST['medical_notes'] ?? '') ?>"
                                           placeholder="e.g. Asthma, Heart condition, Knee injury">
                                </div>
                            </div>
                        </div>

                        <div class="input-group" style="margin-bottom:0;">
                            <div class="pill-input">
                                <div class="pill-icon">
                                    <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                </div>
                                <div class="pill-body">
                                    <span class="pill-label">Condition Severity</span>
                                    <select name="medical_severity" id="signupMedicalSeverity">
                                        <option value="" <?= empty($_POST['medical_severity']) ? 'selected' : '' ?>>-- Select severity --</option>
                                        <option value="mild" <?= (($_POST['medical_severity'] ?? '') === 'mild') ? 'selected' : '' ?>>Mild (Manageable for light drills)</option>
                                        <option value="moderate" <?= (($_POST['medical_severity'] ?? '') === 'moderate') ? 'selected' : '' ?>>Moderate (Needs coach monitoring)</option>
                                        <option value="severe" <?= (($_POST['medical_severity'] ?? '') === 'severe') ? 'selected' : '' ?>>Severe / Serious (Not safe for training)</option>
                                    </select>
                                </div>
                                <div class="pill-chevron">
                                    <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                                </div>
                            </div>
                        </div>

                        <div id="signupMedicalSevereAlert" style="display:none;margin-top:8px;padding:10px 13px;border-radius:12px;background:rgba(239,68,68,0.16);border:1px solid rgba(239,68,68,0.45);color:#fca5a5;font-size:12px;line-height:1.45;">
                            <strong>⚠️ Training Restricted:</strong> Players with severe or serious medical conditions are not allowed to use this web app for physical training. Please consult a physician first.
                        </div>
                    </div>
                </div>

                <div class="options-line" style="margin: 12px 0 6px; align-items: flex-start;">
                    <label class="custom-checkbox-wrap" style="align-items: flex-start; line-height: 1.4; font-size: 11.5px;">
                        <input type="checkbox" name="privacy_consent" id="privacyConsent" value="1" <?= !empty($_POST['privacy_consent']) ? 'checked' : '' ?> required>
                        <span class="custom-box" style="margin-top: 2px; flex-shrink: 0;">
                            <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        </span>
                        <span>
                            I agree to the <a href="privacy.php" target="_blank" style="color: var(--neon-green); text-decoration: underline;">Data Privacy Policy</a>
                            and consent to the collection of my personal and health/medical information in accordance with RA 10173 (Data Privacy Act of 2012).
                        </span>
                    </label>
                </div>

                <!-- Sign Up Submit Button -->
                <button class="btn-primary-action" type="submit" style="margin-top: 14px;">
                    <span class="submit-button-content">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                        Sign Up
                        <svg viewBox="0 0 24 24" style="width:16px;height:16px;"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                    </span>
                    <span class="submit-button-loading" aria-hidden="true">
                        <svg class="submit-loading-football" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg"><use href="#kickstartFootball"/></svg>
                        <span>Creating account...</span>
                    </span>
                </button>

                <div class="divider-row">OR CONTINUE WITH A SOCIAL ACCOUNT</div>
                <a href="javascript:void(0)" class="btn-google-pill" onclick="startKickstartOAuth('google', 'signup', this); return false;">
                    <span class="g-circle" aria-hidden="true">
                        <svg viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                            <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                        </svg>
                    </span>
                    <span>Sign up with Google</span>
                </a>

                <!-- Switch to Login -->
                <p class="footer-switch-text">
                    Already have an account?
                    <button type="button" onclick="transitionToForm('signin')">Log In</button>
                </p>

            </form>

            <!-- ==============================================
                 PASSWORD RESET HELP VIEW
            =============================================== -->
            <section
                id="passwordResetView"
                class="form-view <?= $activeForm === 'reset' ? 'view-active' : 'view-hidden' ?>"
                aria-labelledby="passwordResetTitle">
                <div class="signin-card-header">
                    <div class="signin-card-bar"></div>
                    <h2 id="passwordResetTitle">Reset Your <span class="green">Password</span></h2>
                    <p>Enter your registered email or username and we'll send you a secure reset link.</p>
                </div>

                <?php if ($resetError !== ''): ?>
                    <div class="alert-error" role="alert"><?= htmlspecialchars($resetError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($resetSuccess !== ''): ?>
                    <div class="reset-help-box" role="status" style="border-color: rgba(45,212,191,0.5); background: rgba(45,212,191,0.12); color: #99f6e4;">
                        <strong>Check your email</strong>
                        <?= htmlspecialchars($resetSuccess, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php?form=reset" autocomplete="on" style="margin-bottom: 14px;">
                    <input type="hidden" name="action" value="forgot_password">
                    <div class="pill-field-group">
                        <div class="pill-input">
                            <div class="pill-icon">
                                <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            </div>
                            <div class="pill-body">
                                <span class="pill-label">Email or Username</span>
                                <input type="text" name="reset_identifier" required placeholder="player@msuzs.edu.ph or username" value="<?= htmlspecialchars($_POST['reset_identifier'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary-action" style="margin-bottom: 12px;">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2L11 13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        Send Reset Link
                    </button>
                </form>

                <div class="reset-help-box" role="note">
                    <strong>Signed in with Google?</strong>
                    Recover your account directly with Google. The system cannot reset a Google password.
                    <div class="provider-recovery-links">
                        <a href="https://accounts.google.com/signin/recovery" target="_blank" rel="noopener noreferrer">Recover Google Account</a>
                    </div>
                </div>

                <p class="bottom-switch" style="margin-top: 8px;">
                    Remembered your password?
                    <button type="button" onclick="transitionToForm('signin')">Back to Sign In</button>
                </p>
            </section>

            <!-- ==============================================
                 PROVIDER EMAIL VERIFICATION VIEW
            =============================================== -->
            <section
                id="providerVerificationView"
                class="form-view view-hidden"
                aria-labelledby="providerVerificationTitle"
                aria-live="polite">
                <div class="signin-card-header">
                    <div class="signin-card-bar"></div>
                    <h2 id="providerVerificationTitle">Verify Your <span class="green">Email</span></h2>
                    <p>Verify the email address connected to your social sign-in to continue.</p>
                </div>

                <div class="verification-status" id="providerVerificationStatus" role="status">
                    <span id="providerVerificationMessage">A verification email will be sent to:</span>
                    <span class="verification-email" id="providerVerificationEmail"></span>
                </div>

                <button type="button" class="btn-primary-action" id="checkProviderVerificationButton">
                    I've Verified My Email
                </button>
                <button type="button" class="auth-secondary-action" id="resendProviderVerificationButton">
                    Resend Verification Email
                </button>
                <button type="button" class="auth-secondary-action" onclick="transitionToForm('signin')">
                    Back to Sign In
                </button>
            </section>

        </div>
    </div>

    <!-- =========================================================
         CENTERED BOTTOM BADGES
    ========================================================== -->
    <div class="badges-container-center">
        <div class="badge-item">
            <div class="badge-icon-box">
                <svg viewBox="0 0 24 24">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <div class="badge-text-box">
                <span class="badge-title">Step-by-Step</span>
                <span class="badge-subtitle">Lessons</span>
            </div>
        </div>

        <div class="badge-item">
            <div class="badge-icon-box">
                <svg viewBox="0 0 24 24">
                    <path d="M18 20V10M12 20V4M6 20v-6"/>
                </svg>
            </div>
            <div class="badge-text-box">
                <span class="badge-title">Track</span>
                <span class="badge-subtitle">Progress</span>
            </div>
        </div>

        <div class="badge-item">
            <div class="badge-icon-box">
                <svg viewBox="0 0 24 24">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </div>
            <div class="badge-text-box">
                <span class="badge-title">Build</span>
                <span class="badge-subtitle">Confidence</span>
            </div>
        </div>
    </div>

<!-- =========================================================
     JAVASCRIPT: SMOOTH SWITCHING & FORM UTILITIES
========================================================== -->
<script src="script.js"></script>
<script>
/**
 * Directional form transition with a spinning football accent
 */
let loginTransitionBusy = false;

function transitionToForm(target) {
    if (loginTransitionBusy) return;
    const views = {
        signin: document.getElementById('signinForm'),
        signup: document.getElementById('signupForm'),
        reset: document.getElementById('passwordResetView'),
        verify: document.getElementById('providerVerificationView')
    };
    const currentForm = document.querySelector('.form-view.view-active');
    const nextForm = views[target];
    const isSignup = target === 'signup';
    const isReturningToSignin = target === 'signin';
    const bgSignin = document.getElementById('bgSignin');
    const bgSignup = document.getElementById('bgSignup');
    const topCursiveTag = document.getElementById('topCursiveTag');
    const card = document.querySelector('.glass-card');

    if (!currentForm || !nextForm || currentForm === nextForm) return;

    loginTransitionBusy = true;
    document.documentElement.classList.toggle('is-signup', isSignup);
    document.body.classList.toggle('is-signup', isSignup);
    if (!isSignup) window.scrollTo(0, 0);

    const enteringClass = isReturningToSignin ? 'enter-from-left' : 'enter-from-right';
    const exitingClass = isReturningToSignin ? 'exit-to-right' : 'exit-to-left';

    if (card) {
        card.classList.remove('kick-to-signin', 'kick-to-signup');
        void card.offsetWidth;
        card.classList.add(isReturningToSignin ? 'kick-to-signin' : 'kick-to-signup');
    }

    // Crossfade clean background photos
    if (bgSignin && bgSignup) {
        if (!isSignup) {
            bgSignin.style.opacity = '1';
            bgSignup.style.opacity = '0';
        } else {
            bgSignin.style.opacity = '0';
            bgSignup.style.opacity = '1';
        }
    }

    // Top Cursive Tagline
    if (topCursiveTag) {
        if (!isSignup) {
            topCursiveTag.style.opacity = '1';
            topCursiveTag.style.pointerEvents = 'auto';
            topCursiveTag.style.transform = 'translateY(0)';
        } else {
            topCursiveTag.style.opacity = '0';
            topCursiveTag.style.pointerEvents = 'none';
            topCursiveTag.style.transform = 'translateY(-8px)';
        }
    }

    // Move the current form out, then bring the next form in from the opposite side.
    currentForm.classList.remove('view-active');
    currentForm.classList.remove('exit-to-left', 'exit-to-right');
    currentForm.classList.add('fading-out', exitingClass);

    setTimeout(() => {
        currentForm.classList.remove('fading-out', 'exit-to-left', 'exit-to-right');
        currentForm.classList.add('view-hidden');

        nextForm.classList.remove('view-hidden');
        nextForm.classList.remove('enter-from-left', 'enter-from-right');
        nextForm.classList.add('view-active', enteringClass);

        window.setTimeout(() => {
            nextForm.classList.remove('enter-from-left', 'enter-from-right');
            card?.classList.remove('kick-to-signin', 'kick-to-signup');
            loginTransitionBusy = false;
        }, 520);
    }, 210);

    // Update browser URL without reload
    const newUrl = window.location.pathname + '?form=' + target;
    window.history.replaceState({ form: target }, '', newUrl);
}

/**
 * Toggle Password Field Visibility
 */
function togglePasswordVisibility(inputId, button) {
    const field = document.getElementById(inputId);
    if (!field) return;

    const isPassword = field.type === 'password';
    field.type = isPassword ? 'text' : 'password';

    // Toggle eye vs eye-off icon
    if (isPassword) {
        button.innerHTML = `
            <svg viewBox="0 0 24 24">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
        `;
    } else {
        button.innerHTML = `
            <svg viewBox="0 0 24 24">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        `;
    }
}

/**
 * Auto-sync username from Full Name and Email
 */
const fullNameInput = document.getElementById('signupFullName');
const emailInput = document.getElementById('signupEmail');
const usernameField = document.getElementById('signupUsername');

function autoPopulateUsername() {
    let candidate = '';
    if (emailInput && emailInput.value.includes('@')) {
        candidate = emailInput.value.split('@')[0];
    } else if (fullNameInput && fullNameInput.value.trim().length > 0) {
        candidate = fullNameInput.value.trim().replace(/\s+/g, '_');
    }
    candidate = candidate.toLowerCase().replace(/[^a-z0-9_]/g, '');
    if (candidate.length < 3) {
        candidate = 'user_' + Math.floor(1000 + Math.random() * 9000);
    }
    usernameField.value = candidate.substring(0, 24);
}

if (fullNameInput) fullNameInput.addEventListener('input', autoPopulateUsername);
if (emailInput) emailInput.addEventListener('input', autoPopulateUsername);

/**
 * Validate Signup Form on Submit
 */
function showSubmittingState(form) {
    const button = form?.querySelector('.btn-primary-action[type="submit"]');
    if (!button || button.disabled) return;

    button.classList.add('is-loading');
    button.setAttribute('aria-busy', 'true');
    button.disabled = true;
}

const signinFormElem = document.getElementById('signinForm');
if (signinFormElem) {
    signinFormElem.addEventListener('submit', function() {
        showSubmittingState(signinFormElem);
    });
}

const signupFormElem = document.getElementById('signupForm');
if (signupFormElem) {
    signupFormElem.addEventListener('submit', function(e) {
        autoPopulateUsername();
        const pwd = document.getElementById('signupPassword').value;
        const confirm = document.getElementById('signupPasswordConfirm').value;

        if (pwd !== confirm) {
            e.preventDefault();
            alert('Passwords do not match. Please verify your password confirmation.');
            return false;
        }

        showSubmittingState(signupFormElem);
    });
}

// Initial state sync based on PHP activeForm
document.addEventListener('DOMContentLoaded', function() {
    const isSignup = <?= $activeForm === 'signup' ? 'true' : 'false' ?>;
    if (isSignup) {
        const bgSignin = document.getElementById('bgSignin');
        const bgSignup = document.getElementById('bgSignup');
        const topCursiveTag = document.getElementById('topCursiveTag');
        if (bgSignin) bgSignin.style.opacity = '0';
        if (bgSignup) bgSignup.style.opacity = '1';
        if (topCursiveTag) {
            topCursiveTag.style.opacity = '0';
            topCursiveTag.style.pointerEvents = 'none';
        }
    }

    // Live Background Video Control
    const bgVideo = document.getElementById('bgVideo');
    const videoToggleBtn = document.getElementById('videoToggleBtn');
    const videoIcon = document.getElementById('videoIcon');
    const videoText = document.getElementById('videoText');
    if (bgVideo && videoToggleBtn) {
        videoToggleBtn.addEventListener('click', function() {
            if (bgVideo.paused) {
                bgVideo.play().then(function() {
                    if (videoIcon) videoIcon.textContent = '⏸';
                    if (videoText) videoText.textContent = 'Academy Pitch';
                    videoToggleBtn.classList.remove('is-paused');
                }).catch(function(err) {
                    console.log('Video play prevented:', err);
                });
            } else {
                bgVideo.pause();
                if (videoIcon) videoIcon.textContent = '▶';
                if (videoText) videoText.textContent = 'Paused';
                videoToggleBtn.classList.add('is-paused');
            }
        });

        // Autoplay fallback for mobile browsers that require a first gesture
        const resumeOnFirstTouch = function() {
            if (bgVideo.paused) {
                bgVideo.play().catch(function(){});
            }
            window.removeEventListener('touchstart', resumeOnFirstTouch);
            window.removeEventListener('click', resumeOnFirstTouch);
        };
        window.addEventListener('touchstart', resumeOnFirstTouch, { passive: true, once: true });
        window.addEventListener('click', resumeOnFirstTouch, { once: true });
    }
});

</script>
<?php if ($googleClientId !== ''): ?>
<script src="https://accounts.google.com/gsi/client" async defer></script>
<?php endif; ?>
<script>
window.KICKSTART_GOOGLE_CLIENT_ID = <?= json_encode($googleClientId) ?>;
window.startKickstartOAuth = function (provider, mode, button) {
    if (provider !== 'google') return false;
    if (!window.KICKSTART_GOOGLE_CLIENT_ID) {
        window.alert('Google Sign-In is not configured yet. Add your Google Client ID in backend/google_config.php.');
        return false;
    }
    if (!window.google || !google.accounts || !google.accounts.oauth2) {
        window.alert('Google Sign-In is still loading. Please try again in a moment.');
        return false;
    }

    const origHtml = button ? button.innerHTML : '';
    const setBtnLoading = function (loading) {
        if (!button) return;
        button.style.pointerEvents = loading ? 'none' : '';
        button.style.opacity = loading ? '0.7' : '';
        if (loading) {
            button.innerHTML = '<span class="oauth-loading-dot"></span> Connecting to Google...';
        } else {
            button.innerHTML = origHtml;
        }
    };

    const tokenClient = google.accounts.oauth2.initTokenClient({
        client_id: window.KICKSTART_GOOGLE_CLIENT_ID,
        scope: 'openid email profile',
        callback: async function (tokenResponse) {
            if (!tokenResponse || !tokenResponse.access_token) {
                setBtnLoading(false);
                return;
            }
            setBtnLoading(true);
            try {
                const roleSelect = document.querySelector('#signupForm select[name="role"]');
                const selectedRole = (mode === 'signup' && roleSelect) ? roleSelect.value : 'player';
                const res = await fetch('../backend/oauth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        accessToken: tokenResponse.access_token,
                        mode: mode || 'signin',
                        role: selectedRole
                    })
                });
                const data = await res.json();
                if (data && data.success) {
                    window.location.href = data.redirect || 'index.php';
                } else {
                    setBtnLoading(false);
                    window.alert((data && data.error) ? data.error : 'Google sign-in failed.');
                }
            } catch (err) {
                setBtnLoading(false);
                window.alert('Network error during Google sign-in.');
            }
        }
    });

    tokenClient.requestAccessToken({ prompt: 'select_account' });
    return false;
};

// Player BMI live calculator & role toggle on Sign Up
(function initSignupBmi() {
    const roleSelect = document.getElementById('signupRoleSelect');
    const bmiGroup = document.getElementById('playerBmiGroup');
    const heightInput = document.getElementById('signupHeightCm');
    const weightInput = document.getElementById('signupWeightKg');
    const bmiValueEl = document.getElementById('signupBmiValue');
    const bmiBadgeEl = document.getElementById('signupBmiBadge');
    const medStatus = document.getElementById('signupMedicalStatus');
    const medNotesWrap = document.getElementById('signupMedicalNotesWrap');
    const medNotesInput = document.getElementById('signupMedicalNotes');
    const medSeverity = document.getElementById('signupMedicalSeverity');
    const medSevereAlert = document.getElementById('signupMedicalSevereAlert');
    const signupSubmitBtn = document.querySelector('#signupForm button[type="submit"]');
    if (!roleSelect || !bmiGroup || !heightInput || !weightInput) return;

    function updateBmiPreview() {
        const h = parseFloat(heightInput.value);
        const w = parseFloat(weightInput.value);
        if (!Number.isFinite(h) || !Number.isFinite(w) || h < 80 || h > 250 || w < 20 || w > 250) {
            bmiValueEl.textContent = '--.-';
            bmiBadgeEl.textContent = 'Enter height & weight';
            bmiBadgeEl.className = 'bmi-preview-badge';
            return;
        }
        const hm = h / 100;
        const bmi = w / (hm * hm);
        bmiValueEl.textContent = bmi.toFixed(1);
        let label = 'Normal';
        let cls = 'bmi-normal';
        if (bmi < 18.5) {
            label = 'Underweight';
            cls = 'bmi-under';
        } else if (bmi < 25) {
            label = 'Normal';
            cls = 'bmi-normal';
        } else if (bmi < 30) {
            label = 'Overweight';
            cls = 'bmi-over';
        } else {
            label = 'Obese';
            cls = 'bmi-obese';
        }
        bmiBadgeEl.textContent = label;
        bmiBadgeEl.className = 'bmi-preview-badge ' + cls;
    }

    function toggleMedicalNotes() {
        if (!medStatus || !medNotesWrap || !medNotesInput) return;
        const isPlayer = roleSelect.value === 'player';
        const showNotes = isPlayer && medStatus.value === 'yes';
        medNotesWrap.style.display = showNotes ? 'block' : 'none';
        medNotesInput.required = showNotes;
        if (medSeverity) medSeverity.required = showNotes;
        const isSevere = showNotes && medSeverity && medSeverity.value === 'severe';
        if (medSevereAlert) medSevereAlert.style.display = isSevere ? 'block' : 'none';
        if (signupSubmitBtn) {
            signupSubmitBtn.disabled = isSevere;
            signupSubmitBtn.style.opacity = isSevere ? '0.45' : '';
            signupSubmitBtn.style.cursor = isSevere ? 'not-allowed' : '';
        }
    }

    function togglePlayerBmi() {
        const isPlayer = roleSelect.value === 'player';
        bmiGroup.style.display = isPlayer ? 'block' : 'none';
        heightInput.required = isPlayer;
        weightInput.required = isPlayer;
        if (medStatus) medStatus.required = isPlayer;
        toggleMedicalNotes();
    }

    roleSelect.addEventListener('change', togglePlayerBmi);
    if (medStatus) medStatus.addEventListener('change', toggleMedicalNotes);
    if (medSeverity) medSeverity.addEventListener('change', toggleMedicalNotes);
    heightInput.addEventListener('input', updateBmiPreview);
    weightInput.addEventListener('input', updateBmiPreview);
    togglePlayerBmi();
    updateBmiPreview();
})();
</script>
<style>
.bmi-signup-group {
    margin-bottom: 14px;
}
.bmi-signup-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.bmi-preview-bar {
    margin-top: 8px;
    padding: 9px 14px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.12);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12.5px;
}
.bmi-preview-title {
    color: rgba(255, 255, 255, 0.7);
    font-weight: 600;
}
.bmi-preview-value {
    color: #f3b233;
    font-weight: 800;
    font-size: 14px;
    margin-left: auto;
}
.bmi-preview-badge {
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    background: rgba(255, 255, 255, 0.1);
    color: rgba(255, 255, 255, 0.78);
}
.bmi-preview-badge.bmi-normal { background: rgba(45, 212, 191, 0.18); color: #2dd4bf; }
.bmi-preview-badge.bmi-under  { background: rgba(56, 189, 248, 0.18); color: #38bdf8; }
.bmi-preview-badge.bmi-over   { background: rgba(243, 178, 51, 0.2); color: #f3b233; }
.bmi-preview-badge.bmi-obese  { background: rgba(248, 113, 113, 0.2); color: #f87171; }
@media (max-width: 480px) {
    .bmi-signup-grid { grid-template-columns: 1fr; }
}
.oauth-loading-dot {
    display: inline-block;
    width: 11px;
    height: 11px;
    margin-right: 7px;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    vertical-align: -1px;
    animation: oauthButtonSpin 0.7s linear infinite;
}
@keyframes oauthButtonSpin { to { transform: rotate(360deg); } }
</style>

</body>
</html>
