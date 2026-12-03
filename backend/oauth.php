<?php
require_once __DIR__ . '/auth.php';

global $conn;
header('Content-Type: application/json; charset=utf-8');

function oauthRespond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if (!$conn) {
    oauthRespond(503, ['success' => false, 'error' => 'Database connection is unavailable. Please try again later.']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    oauthRespond(405, ['success' => false, 'error' => 'Method not allowed.']);
}

$googleCfgPath = __DIR__ . '/google_config.php';
$googleCfg = file_exists($googleCfgPath) ? (array)(require $googleCfgPath) : [];
$googleClientId = trim((string)($googleCfg['client_id'] ?? ''));

if ($googleClientId === '') {
    oauthRespond(503, ['success' => false, 'error' => 'Google Sign-In is not configured yet. Set your Google Client ID in backend/google_config.php.']);
}

$rawBody = file_get_contents('php://input');
$input = json_decode($rawBody ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$idToken = trim((string)($input['idToken'] ?? ''));
$accessToken = trim((string)($input['accessToken'] ?? ''));
$role = strtolower(trim((string)($input['role'] ?? 'player')));
if ($idToken === '' && $accessToken === '') {
    oauthRespond(400, ['success' => false, 'error' => 'Missing Google token.']);
}

if (!function_exists('curl_init')) {
    oauthRespond(500, ['success' => false, 'error' => 'PHP cURL extension is required for Google Sign-In.']);
}

if ($accessToken !== '') {
    // Verify access token audience + fetch profile from Google UserInfo
    $tiCurl = curl_init('https://oauth2.googleapis.com/tokeninfo?access_token=' . urlencode($accessToken));
    curl_setopt_array($tiCurl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $tiResp = curl_exec($tiCurl);
    $tiStatus = (int)curl_getinfo($tiCurl, CURLINFO_RESPONSE_CODE);
    curl_close($tiCurl);
    $tiData = json_decode($tiResp ?: '', true);
    if ($tiStatus !== 200 || !is_array($tiData) || (($tiData['aud'] ?? '') !== $googleClientId)) {
        oauthRespond(401, ['success' => false, 'error' => 'Google access token verification failed.']);
    }

    $uiCurl = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
    curl_setopt_array($uiCurl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Accept: application/json'],
    ]);
    $resp = curl_exec($uiCurl);
    $status = (int)curl_getinfo($uiCurl, CURLINFO_RESPONSE_CODE);
    curl_close($uiCurl);

    if (!is_string($resp) || $status !== 200) {
        oauthRespond(401, ['success' => false, 'error' => 'Failed to fetch Google user profile.']);
    }
    $claims = json_decode($resp, true);
    if (!is_array($claims)) {
        oauthRespond(401, ['success' => false, 'error' => 'Invalid Google user profile response.']);
    }
    $googleSub = trim((string)($claims['sub'] ?? ''));
    $email = strtolower(trim((string)($claims['email'] ?? '')));
    $emailVerified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';
    $fullName = trim((string)($claims['name'] ?? ''));
} else {
    // Verify ID token via Google's official tokeninfo endpoint
    $verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
    $curl = curl_init($verifyUrl);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $resp = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if (!is_string($resp) || $status !== 200) {
        oauthRespond(401, ['success' => false, 'error' => 'Google sign-in token verification failed.']);
    }

    $claims = json_decode($resp, true);
    if (!is_array($claims)) {
        oauthRespond(401, ['success' => false, 'error' => 'Invalid Google verification response.']);
    }

    $aud = (string)($claims['aud'] ?? '');
    $iss = (string)($claims['iss'] ?? '');
    $exp = (int)($claims['exp'] ?? 0);
    $googleSub = trim((string)($claims['sub'] ?? ''));
    $email = strtolower(trim((string)($claims['email'] ?? '')));
    $emailVerified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';
    $fullName = trim((string)($claims['name'] ?? ''));

    if ($aud !== $googleClientId) {
        oauthRespond(401, ['success' => false, 'error' => 'Google Client ID mismatch.']);
    }
    if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)) {
        oauthRespond(401, ['success' => false, 'error' => 'Invalid Google token issuer.']);
    }
    if ($exp <= time() || $googleSub === '') {
        oauthRespond(401, ['success' => false, 'error' => 'Google sign-in session expired. Please try again.']);
    }
}

if ($googleSub === '' || !$emailVerified || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    oauthRespond(403, ['success' => false, 'error' => 'Please use a verified Google email address.']);
}

$linkedUser = null;

// 1. Check by Google oauth_id
$stmtLinked = $conn->prepare("SELECT id, username, email, full_name, avatar, profile_picture, role FROM users WHERE oauth_provider = 'google' AND oauth_id = ? LIMIT 1");
if ($stmtLinked) {
    $stmtLinked->bind_param('s', $googleSub);
    $stmtLinked->execute();
    $linkedUser = $stmtLinked->get_result()->fetch_assoc();
    $stmtLinked->close();
}

// 2. Link existing account with matching email
if (!$linkedUser) {
    $stmtEmail = $conn->prepare("SELECT id, username, email, full_name, avatar, profile_picture, role FROM users WHERE email = ? LIMIT 1");
    if ($stmtEmail) {
        $stmtEmail->bind_param('s', $email);
        $stmtEmail->execute();
        $emailUser = $stmtEmail->get_result()->fetch_assoc();
        $stmtEmail->close();

        if ($emailUser) {
            $stmtLink = $conn->prepare("UPDATE users SET oauth_provider = 'google', oauth_id = ? WHERE id = ?");
            if ($stmtLink) {
                $uid = (int)$emailUser['id'];
                $stmtLink->bind_param('si', $googleSub, $uid);
                $stmtLink->execute();
                $stmtLink->close();
            }
            $linkedUser = $emailUser;
        }
    }
}

// 3. Auto-register new Google user in Neon PostgreSQL
if (!$linkedUser) {
    if (!in_array($role, ['player', 'coach'], true)) {
        $role = 'player';
    }

    $emailParts = explode('@', $email, 2);
    $usernameBase = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $emailParts[0] ?? ''));
    if (strlen($usernameBase) < 3) {
        $usernameBase = 'player' . substr(preg_replace('/[^a-zA-Z0-9]/', '', $googleSub), -8);
    }
    $usernameBase = substr($usernameBase, 0, 40);
    $username = $usernameBase;
    $suffix = 1;
    while (true) {
        $stmtUsername = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        if (!$stmtUsername) {
            oauthRespond(500, ['success' => false, 'error' => 'Could not create a Kickstart username.']);
        }
        $stmtUsername->bind_param('s', $username);
        $stmtUsername->execute();
        $usernameExists = $stmtUsername->get_result()->num_rows > 0;
        $stmtUsername->close();
        if (!$usernameExists) {
            break;
        }
        $username = substr($usernameBase, 0, 35) . $suffix;
        $suffix++;
    }

    if ($fullName === '') {
        $fullName = $emailParts[0] ?? 'Kickstart Player';
    }
    $fullName = function_exists('mb_substr') ? mb_substr($fullName, 0, 100, 'UTF-8') : substr($fullName, 0, 100);
    $avatar = function_exists('mb_strtoupper')
        ? mb_strtoupper(function_exists('mb_substr') ? mb_substr($fullName, 0, 1, 'UTF-8') : substr($fullName, 0, 1), 'UTF-8')
        : strtoupper(substr($fullName, 0, 1));
    $position = $role === 'coach' ? 'Academy Coach' : 'Midfielder';
    $levelName = $role === 'coach' ? 'Academy Coach' : 'Level 1: First Touches';
    $unlockedTier = 'Easy';
    $passwordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $jersey = 10;
    $xp = $role === 'coach' ? 0 : 450;
    $streak = 1;
    $providerName = 'google';

    $stmtNew = $conn->prepare("INSERT INTO users (username, email, password, full_name, position, preferred_foot, jersey_number, avatar, xp, streak_days, level_name, unlocked_tier, oauth_provider, oauth_id, role, created_at) VALUES (?, ?, ?, ?, ?, 'Right', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    if (!$stmtNew) {
        oauthRespond(500, ['success' => false, 'error' => 'Could not create the Kickstart account.']);
    }
    $stmtNew->bind_param(
        'sssssisiisssss',
        $username,
        $email,
        $passwordHash,
        $fullName,
        $position,
        $jersey,
        $avatar,
        $xp,
        $streak,
        $levelName,
        $unlockedTier,
        $providerName,
        $googleSub,
        $role
    );

    if (!$stmtNew->execute()) {
        $execErr = $stmtNew->error ?: $conn->error;
        $stmtNew->close();
        error_log('Kickstart Google OAuth registration failed: ' . $execErr);
        oauthRespond(500, ['success' => false, 'error' => 'Could not create the Kickstart account.']);
    }

    $linkedUser = [
        'id' => (int)$stmtNew->insert_id,
        'username' => $username,
        'email' => $email,
        'full_name' => $fullName,
        'avatar' => $avatar,
        'profile_picture' => null,
        'role' => $role,
    ];
    $stmtNew->close();
}

session_regenerate_id(true);
loginUser($linkedUser);
$uRole = $linkedUser['role'] ?? 'player';
$_SESSION['role'] = $uRole;

$targetUrl = ($uRole === 'admin') ? 'admin.php' : (($uRole === 'coach') ? 'coach.php' : 'index.php');
oauthRespond(200, ['success' => true, 'redirect' => $targetUrl]);
