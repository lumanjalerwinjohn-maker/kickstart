<?php
require_once __DIR__ . '/auth.php';
global $conn;

function fbRedirectError(string $msg): never
{
    header('Location: ../frontend/login.php?oauth_error=' . urlencode($msg));
    exit;
}

function fbCallbackUrl(): string
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script = $_SERVER['SCRIPT_NAME'] ?? '/backend/facebook_oauth.php';
    return $scheme . '://' . $host . $script;
}

$cfgPath = __DIR__ . '/facebook_config.php';
$cfg = file_exists($cfgPath) ? (array)(require $cfgPath) : [];
$appId = trim((string)($cfg['app_id'] ?? ''));
$appSecret = trim((string)($cfg['app_secret'] ?? ''));

if ($appId === '' || $appSecret === '') {
    fbRedirectError('Facebook Sign-In is not configured yet. Set FACEBOOK_APP_ID and FACEBOOK_APP_SECRET.');
}

if (!function_exists('curl_init')) {
    fbRedirectError('PHP cURL extension is required for Facebook Sign-In.');
}

if (!$conn) {
    fbRedirectError('Database connection unavailable. Please try again.');
}

// Step 1: Redirect user to Facebook OAuth dialog
if (isset($_GET['start'])) {
    $role = strtolower(trim((string)($_GET['role'] ?? 'player')));
    if (!in_array($role, ['player', 'coach'], true)) {
        $role = 'player';
    }
    $state = bin2hex(random_bytes(16));
    $_SESSION['fb_oauth_state'] = $state;
    $_SESSION['fb_oauth_role'] = $role;

    $authUrl = 'https://www.facebook.com/v19.0/dialog/oauth?' . http_build_query([
        'client_id'     => $appId,
        'redirect_uri'  => fbCallbackUrl(),
        'state'         => $state,
        'scope'         => 'email,public_profile',
        'response_type' => 'code',
    ]);
    header('Location: ' . $authUrl);
    exit;
}

// Step 2: Handle Facebook OAuth callback
if (!empty($_GET['error'])) {
    fbRedirectError('Facebook login cancelled or failed: ' . ($_GET['error_description'] ?? $_GET['error']));
}

$code = trim((string)($_GET['code'] ?? ''));
$state = trim((string)($_GET['state'] ?? ''));
$expectedState = (string)($_SESSION['fb_oauth_state'] ?? '');
unset($_SESSION['fb_oauth_state']);

if ($code === '' || $state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
    fbRedirectError('Invalid Facebook login state. Please try again.');
}

// Exchange code for access token
$tokenUrl = 'https://graph.facebook.com/v19.0/oauth/access_token?' . http_build_query([
    'client_id'     => $appId,
    'redirect_uri'  => fbCallbackUrl(),
    'client_secret' => $appSecret,
    'code'          => $code,
]);

$ch = curl_init($tokenUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 6,
    CURLOPT_TIMEOUT        => 12,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);
$tokenResp = curl_exec($ch);
$tokenHttp = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

$tokenData = json_decode((string)$tokenResp, true);
$accessToken = trim((string)($tokenData['access_token'] ?? ''));
if ($tokenHttp !== 200 || $accessToken === '') {
    fbRedirectError('Failed to verify Facebook authorization code.');
}

// Fetch user profile from Graph API
$meUrl = 'https://graph.facebook.com/v19.0/me?' . http_build_query([
    'fields'       => 'id,name,email',
    'access_token' => $accessToken,
]);
$chMe = curl_init($meUrl);
curl_setopt_array($chMe, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 6,
    CURLOPT_TIMEOUT        => 12,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
]);
$meResp = curl_exec($chMe);
$meHttp = (int)curl_getinfo($chMe, CURLINFO_RESPONSE_CODE);
curl_close($chMe);

$profile = json_decode((string)$meResp, true);
$fbId = trim((string)($profile['id'] ?? ''));
$fullName = trim((string)($profile['name'] ?? 'Kickstart Player'));
$email = strtolower(trim((string)($profile['email'] ?? '')));

if ($meHttp !== 200 || $fbId === '') {
    fbRedirectError('Could not retrieve your Facebook profile.');
}
if ($email === '') {
    $email = 'fb_' . $fbId . '@facebook.kickstart.local';
}

// 1. Check existing Facebook-linked user
$linkedUser = null;
$stmtLinked = $conn->prepare("SELECT id, username, email, full_name, avatar, profile_picture, role FROM users WHERE oauth_provider = 'facebook' AND oauth_id = ? LIMIT 1");
if ($stmtLinked) {
    $stmtLinked->bind_param('s', $fbId);
    $stmtLinked->execute();
    $linkedUser = $stmtLinked->get_result()->fetch_assoc();
    $stmtLinked->close();
}

// 2. Link by matching email
if (!$linkedUser) {
    $stmtEmail = $conn->prepare("SELECT id, username, email, full_name, avatar, profile_picture, role FROM users WHERE email = ? LIMIT 1");
    if ($stmtEmail) {
        $stmtEmail->bind_param('s', $email);
        $stmtEmail->execute();
        $emailUser = $stmtEmail->get_result()->fetch_assoc();
        $stmtEmail->close();

        if ($emailUser) {
            $stmtLink = $conn->prepare("UPDATE users SET oauth_provider = 'facebook', oauth_id = ? WHERE id = ?");
            if ($stmtLink) {
                $uid = (int)$emailUser['id'];
                $stmtLink->bind_param('si', $fbId, $uid);
                $stmtLink->execute();
                $stmtLink->close();
            }
            $linkedUser = $emailUser;
        }
    }
}

// 3. Auto-register new Facebook user
if (!$linkedUser) {
    $role = $_SESSION['fb_oauth_role'] ?? 'player';
    if (!in_array($role, ['player', 'coach'], true)) {
        $role = 'player';
    }
    $emailParts = explode('@', $email, 2);
    $usernameBase = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $emailParts[0] ?? ''));
    if (strlen($usernameBase) < 3) {
        $usernameBase = 'fb_' . substr(preg_replace('/[^a-zA-Z0-9]/', '', $fbId), -8);
    }
    $usernameBase = substr($usernameBase, 0, 40);
    $username = $usernameBase;
    $suffix = 1;
    while (true) {
        $stmtU = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmtU->bind_param('s', $username);
        $stmtU->execute();
        $exists = $stmtU->get_result()->num_rows > 0;
        $stmtU->close();
        if (!$exists) break;
        $username = substr($usernameBase, 0, 35) . $suffix++;
    }

    $fullName = substr($fullName, 0, 100);
    $avatar = strtoupper(substr($fullName, 0, 1)) ?: '⚽';
    $position = $role === 'coach' ? 'Academy Coach' : 'Midfielder';
    $levelName = $role === 'coach' ? 'Academy Coach' : 'Level 1: First Touches';
    $unlockedTier = 'Easy';
    $passHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT);

    $stmtIns = $conn->prepare(
        "INSERT INTO users (full_name, username, email, password, position, avatar, role, level_name, unlocked_tier, oauth_provider, oauth_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'facebook', ?)"
    );
    if (!$stmtIns) {
        fbRedirectError('Could not register Facebook account.');
    }
    $stmtIns->bind_param('ssssssssss', $fullName, $username, $email, $passHash, $position, $avatar, $role, $levelName, $unlockedTier, $fbId);
    if (!$stmtIns->execute()) {
        $stmtIns->close();
        fbRedirectError('Could not save Facebook account.');
    }
    $newId = (int)$conn->insert_id;
    $stmtIns->close();

    $linkedUser = [
        'id'              => $newId,
        'username'        => $username,
        'email'           => $email,
        'full_name'       => $fullName,
        'avatar'          => $avatar,
        'profile_picture' => null,
        'role'            => $role,
    ];
}

unset($_SESSION['fb_oauth_role']);
loginUser($linkedUser);

$destRole = strtolower((string)($linkedUser['role'] ?? 'player'));
$redirect = $destRole === 'admin' ? '../frontend/admin.php' : ($destRole === 'coach' ? '../frontend/coach.php' : '../frontend/index.php');
header('Location: ' . $redirect);
exit;
