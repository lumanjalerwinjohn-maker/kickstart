<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
$firebaseWebConfig = require file_exists(__DIR__ . '/../backend/firebase_web_config.php') ? __DIR__ . '/../backend/firebase_web_config.php' : __DIR__ . '/firebase_web_config.php';

$error = '';
$activeForm = $_GET['form'] ?? 'signin';
$redirectParam = trim($_GET['redirect'] ?? ($_POST['redirect'] ?? ''));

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
    $defaultDest = (isset($_SESSION['role']) && in_array($_SESSION['role'], ['coach', 'admin'], true)) ? 'coach.php' : 'index.php';
    header('Location: ' . getSafeRedirectUrl($redirectParam, $defaultDest));
    exit;
}

/* =========================================================
   LOGIN AND REGISTRATION PROCESSING
========================================================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'signin';
    $activeForm = ($action === 'signup') ? 'signup' : 'signin';

    /* ---------------- SIGN IN ---------------- */
    if ($activeForm === 'signin') {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $error = 'Please enter your username/email and password.';
        } else {
            $user = null;
            if ($conn) {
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
            }

            // Cloud Firestore Fallback
            if (!$user && isset($firestore)) {
                $fUser = $firestore->findUserByIdentifier($identifier);
                if ($fUser) {
                    $user = $fUser;
                }
            }

            if ($user && !empty($user['password']) && password_verify($password, (string)$user['password'])) {
                session_regenerate_id(true);
                loginUser($user);
                $uRole = $user['role'] ?? 'player';
                $_SESSION['role'] = $uRole;

                $defaultDest = ($uRole === 'coach' || $uRole === 'admin') ? 'coach.php' : 'index.php';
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
                $level = ($role === 'coach') ? 'UEFA Certified Coach' : 'Level 1: First Touches';

                $registered = false;
                $newId = null;

                if ($conn) {
                    $stmt = @$conn->prepare(
                        "INSERT INTO users
                         (full_name, username, email, password, position, avatar, role, level_name)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    if ($stmt) {
                        $stmt->bind_param('ssssssss', $displayName, $username, $email, $hashedPassword, $position, $initial, $role, $level);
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
                    'xp' => ($role === 'coach') ? 0 : 450,
                    'streak_days' => 1,
                    'unlocked_tier' => 'Easy',
                    'created_at' => date('Y-m-d H:i:s')
                ];

                if (isset($firestore)) {
                    $firestore->setDocument('users', (string)$newId, $newUser);
                }

                session_regenerate_id(true);
                loginUser($newUser);
                $_SESSION['role'] = $role;

                if ($role === 'coach' || $role === 'admin') {
                    header('Location: coach.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#06130d">
<title>Kickstart | Football Training Platform</title>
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
    --neon-green: #78f526;
    --neon-glow: rgba(120, 245, 38, 0.45);
    --lime-gradient: linear-gradient(90deg, #78f526, #a6ff54);
    --card-bg: rgba(14, 30, 22, 0.72);
    --card-border: rgba(255, 255, 255, 0.18);
    --input-bg: rgba(255, 255, 255, 0.08);
    --input-border: rgba(255, 255, 255, 0.15);
}

html, body {
    width: 100%;
    min-height: 100vh;
    font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
    color: #ffffff;
    background-color: #06110a;
    overflow-x: hidden;
    position: relative;
}

/* =========================================================
   CLEAN FULL-BLEED BACKGROUND IMAGES WITH SMOOTH CROSSFADE
========================================================= */
.bg-layer {
    position: fixed;
    inset: 0;
    z-index: 0;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    transition: opacity 0.85s cubic-bezier(0.4, 0, 0.2, 1), transform 1.2s cubic-bezier(0.4, 0, 0.2, 1);
    transform: scale(1.02);
}

.bg-signin {
    background-image: url('images/login_clean_bg.jpg');
    opacity: 1;
}

.bg-signup {
    background-image: url('images/signup_kid10_bg.jpg');
    opacity: 0;
}

/* Cinematic dark vignette overlay */
.bg-overlay {
    position: fixed;
    inset: 0;
    z-index: 1;
    background: radial-gradient(circle at 50% 50%, rgba(0, 0, 0, 0.35) 0%, rgba(0, 0, 0, 0.7) 100%);
    pointer-events: none;
}

/* =========================================================
   CENTERED PAGE CONTAINER
========================================================= */
.page-container {
    position: relative;
    z-index: 3;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    min-height: 100dvh;
    align-items: center;
    justify-content: center;
    padding: 30px 20px;
    max-width: 490px;
    margin: 0 auto;
}

/* =========================================================
   CENTERED LOGO HEADER
========================================================= */
.brand-header-center {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    margin-bottom: 20px;
}

.brand-row {
    display: flex;
    align-items: center;
    gap: 12px;
}

.brand-icon-wrap {
    position: relative;
    width: 48px;
    height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.brand-icon-svg {
    width: 100%;
    height: 100%;
    filter: drop-shadow(0 0 16px rgba(20, 184, 166, 0.65));
}

.brand-title {
    font-family: 'Montserrat', sans-serif;
    font-size: 34px;
    font-weight: 900;
    font-style: italic;
    letter-spacing: 0.5px;
    line-height: 1;
}

.brand-title .brand-kick { color: #ffffff; }
.brand-title .brand-start { color: #2dd4bf; }

.brand-tagline {
    margin-top: 6px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 3px;
    color: rgba(255, 255, 255, 0.85);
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
    align-self: flex-end;
    font-family: 'Caveat', cursive;
    font-size: 24px;
    font-weight: 700;
    color: #ffffff;
    text-align: right;
    line-height: 1.1;
    margin-bottom: 8px;
    margin-right: 6px;
    text-shadow: 0 2px 8px rgba(0,0,0,0.8);
    transition: opacity 0.35s ease, transform 0.35s ease;
}

.cursive-top-tag .underline-svg {
    display: block;
    width: 95px;
    height: 7px;
    margin-left: auto;
    margin-top: 2px;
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
    background: radial-gradient(circle, rgba(120, 245, 38, 0.38) 0%, transparent 70%);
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
    background: radial-gradient(circle, rgba(120, 245, 38, 0.16) 0%, transparent 70%);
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
    animation: formEnterFromRight 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.form-view.view-active.enter-from-left {
    animation: formEnterFromLeft 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
}

.form-view.fading-out {
    display: block;
    animation: formFadeOut 0.22s cubic-bezier(0.4, 0, 1, 1) forwards;
    pointer-events: none;
}

.form-view.fading-out.exit-to-left {
    animation: formExitToLeft 0.2s cubic-bezier(0.4, 0, 1, 1) forwards;
}

.form-view.fading-out.exit-to-right {
    animation: formExitToRight 0.2s cubic-bezier(0.4, 0, 1, 1) forwards;
}

@keyframes formEnterFromRight {
    0% { opacity: 0; transform: translateX(28px) translateY(5px) scale(.985); filter: blur(3px); }
    72% { opacity: 1; transform: translateX(-3px) translateY(0) scale(1); filter: blur(0); }
    100% { opacity: 1; transform: translateX(0) translateY(0) scale(1); filter: blur(0); }
}

@keyframes formEnterFromLeft {
    0% { opacity: 0; transform: translateX(-28px) translateY(5px) scale(.985); filter: blur(3px); }
    72% { opacity: 1; transform: translateX(3px) translateY(0) scale(1); filter: blur(0); }
    100% { opacity: 1; transform: translateX(0) translateY(0) scale(1); filter: blur(0); }
}

@keyframes formExitToLeft {
    to { opacity: 0; transform: translateX(-22px) scale(.985); filter: blur(2px); }
}

@keyframes formExitToRight {
    to { opacity: 0; transform: translateX(22px) scale(.985); filter: blur(2px); }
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

@media (prefers-reduced-motion: reduce) {
    .glass-card.kick-to-signup,
    .glass-card.kick-to-signin,
    .glass-card.kick-to-signup .form-transition-ball,
    .glass-card.kick-to-signin .form-transition-ball {
        animation: none !important;
    }

    .form-transition-ball {
        display: none;
    }

    .form-view.view-active.enter-from-right,
    .form-view.view-active.enter-from-left,
    .form-view.fading-out.exit-to-left,
    .form-view.fading-out.exit-to-right {
        animation-duration: 0.01ms;
    }
}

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
    border: 1px solid rgba(120, 245, 38, 0.3);
    border-radius: 10px;
    background: rgba(120, 245, 38, 0.08);
    color: #b8ff65;
    font-size: 12px;
    font-weight: 800;
    text-align: center;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s, transform 0.2s;
}

.provider-recovery-links a:hover {
    background: rgba(120, 245, 38, 0.16);
    border-color: rgba(120, 245, 38, 0.6);
    transform: translateY(-1px);
}

.verification-status {
    margin: 14px 0;
    padding: 12px 14px;
    border: 1px solid rgba(120, 245, 38, 0.24);
    border-radius: 12px;
    background: rgba(120, 245, 38, 0.07);
    color: rgba(255, 255, 255, 0.82);
    font-size: 13px;
    line-height: 1.55;
}

.verification-email {
    display: block;
    margin-top: 5px;
    color: #b8ff65;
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
    width: 100%;
    min-height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(255, 255, 255, 0.14);
    color: rgba(255, 255, 255, 0.85);
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}

.btn-google-pill:hover {
    background: rgba(255, 255, 255, 0.1);
    border-color: rgba(255, 255, 255, 0.25);
}

.btn-google-pill svg {
    width: 17px;
    height: 17px;
}

.btn-facebook-pill {
    width: 100%;
    min-height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    border-radius: 999px;
    background: rgba(24, 119, 242, 0.12);
    border: 1px solid rgba(24, 119, 242, 0.35);
    color: rgba(255, 255, 255, 0.9);
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
    margin-top: 8px;
}

.btn-facebook-pill:hover {
    background: rgba(24, 119, 242, 0.22);
    border-color: rgba(24, 119, 242, 0.55);
    color: #ffffff;
}

.btn-facebook-pill svg {
    width: 17px;
    height: 17px;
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
@media (max-width: 520px) {
    .page-container {
        padding: 24px 14px;
    }

    .glass-card {
        padding: 26px 18px;
        border-radius: 20px;
    }

    .brand-title {
        font-size: 28px;
    }

    .brand-icon-wrap {
        width: 40px;
        height: 40px;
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
   NON-SCROLLABLE SIGN UP VIEW
   Maintains original full layout while preventing scrollbars
========================================================= */
body.is-signup {
    overflow-y: auto;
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
</style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>

<body class="<?= $activeForm === 'signup' ? 'is-signup' : '' ?>">

<!-- CLEAN FULL-BLEED BACKGROUND LAYERS (CROSSFADE ANIMATION) -->
<div class="bg-layer bg-signin" id="bgSignin"></div>
<div class="bg-layer bg-signup" id="bgSignup"></div>
<div class="bg-overlay"></div>

<div class="page-container">

    <!-- =========================================================
         CENTERED LOGO & BRANDING
    ========================================================== -->
    <div class="brand-header-center">
        <div class="brand-row">
            <div class="brand-icon-wrap">
                <img src="images/logo.svg" alt="Kickstart Logo" class="brand-icon-svg" style="width:48px;height:48px;border-radius:12px;object-fit:contain;">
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
            <path d="M2 5 C35 1, 85 8, 118 3" stroke="#78f526" stroke-width="3.5" stroke-linecap="round"/>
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
                    <svg viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                    </svg>
                    Continue with Google
                </a>

                <!-- Facebook Button -->
                <a href="javascript:void(0)" class="btn-facebook-pill" onclick="startKickstartOAuth('facebook', 'signin', this); return false;">
                    <svg viewBox="0 0 24 24" fill="#1877F2">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Continue with Facebook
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
                            <h2>Join <span class="green">Kickstart</span></h2>
                        </div>
                        <div class="signup-internal-cursive">
                            Better Players<br>Start Here.
                            <svg class="underline-svg" viewBox="0 0 100 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M2 4 C30 1, 70 7, 98 2" stroke="#78f526" stroke-width="3" stroke-linecap="round"/>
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
                            <select name="role" required>
                                <option value="player" selected>Player</option>
                                <option value="coach">Coach / Trainer</option>
                            </select>
                        </div>
                        <div class="pill-chevron">
                            <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                        </div>
                    </div>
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
                    <svg viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.66-5.17 3.66-9.17z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.1-6.72-4.93H1.25v3.15C3.26 21.36 7.33 24 12 24z"/>
                        <path fill="#FBBC05" d="M5.28 14.27c-.25-.72-.38-1.49-.38-2.27s.13-1.55.38-2.27V6.58H1.25C.45 8.18 0 9.99 0 12s.45 3.82 1.25 5.42l4.03-3.15z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.33 0 3.26 2.64 1.25 6.58l4.03 3.15c.95-2.83 3.6-4.98 6.72-4.98z"/>
                    </svg>
                    Continue with Google
                </a>
                <a href="javascript:void(0)" class="btn-facebook-pill" onclick="startKickstartOAuth('facebook', 'signup', this); return false;">
                    <svg viewBox="0 0 24 24" fill="#1877F2">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    Continue with Facebook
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
                    <p>Get help restoring access to your Kickstart account.</p>
                </div>

                <div class="reset-help-box" role="note">
                    <strong>Signed in with Google or Facebook?</strong>
                    Recover your account directly with the provider you used. Kickstart cannot reset a Google or Facebook password.
                    <div class="provider-recovery-links">
                        <a href="https://accounts.google.com/signin/recovery" target="_blank" rel="noopener noreferrer">Recover Google Account</a>
                        <a href="https://www.facebook.com/login/identify/" target="_blank" rel="noopener noreferrer">Recover Facebook Account</a>
                    </div>
                </div>

                <div class="reset-help-box" role="note">
                    <strong>Need help with a Kickstart password?</strong>
                    Contact your Kickstart Academy administrator or coach for assistance.
                </div>

                <button type="button" class="btn-primary-action" onclick="transitionToForm('signin')">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Back to Sign In
                </button>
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
    document.body.classList.toggle('is-signup', isSignup);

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
});

</script>
<script>
window.KICKSTART_FIREBASE_CONFIG = <?= json_encode($firebaseWebConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.startKickstartOAuth = function (provider, mode, button) {
    if (typeof window.kickstartFirebaseOAuth !== 'function') {
        window.alert('Google and Facebook sign-in is loading. Please try again.');
        return false;
    }
    window.kickstartFirebaseOAuth(provider, mode, button);
    return false;
};
</script>
<script type="module" src="firebase-auth.js?v=<?= time() ?>"></script>
<style>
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
