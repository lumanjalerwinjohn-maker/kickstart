<?php
require_once __DIR__ . '/auth.php';

global $conn;
header('Content-Type: application/json; charset=utf-8');

if (!$conn) {
    oauthRespond(503, ['success' => false, 'error' => 'Database connection is unavailable. Please try again later.']);
}

function oauthRespond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function decodeJwtPart(string $part)
{
    $padded = strtr($part, '-_', '+/');
    $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);
    $decoded = base64_decode($padded, true);
    return $decoded === false ? null : $decoded;
}

function firebaseSigningCertificates(): ?array
{
    static $certificates = null;
    if ($certificates !== null) {
        return $certificates;
    }

    if (!function_exists('curl_init') || !function_exists('openssl_verify')) {
        return null;
    }

    $url = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    $curl = curl_init($url);
    if (!$curl) {
        return null;
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);

    $response = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if (!is_string($response) || $status !== 200) {
        return null;
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded) || !$decoded) {
        return null;
    }

    $certificates = $decoded;
    return $certificates;
}

function verifyFirebaseIdToken(string $token, string $projectId): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }

    $headerJson = decodeJwtPart($parts[0]);
    $payloadJson = decodeJwtPart($parts[1]);
    $signature = decodeJwtPart($parts[2]);
    if ($headerJson === null || $payloadJson === null || $signature === null) {
        return null;
    }

    $header = json_decode($headerJson, true);
    $claims = json_decode($payloadJson, true);
    if (!is_array($header) || !is_array($claims) || ($header['alg'] ?? '') !== 'RS256') {
        return null;
    }

    $certificates = firebaseSigningCertificates();
    $keyId = $header['kid'] ?? '';
    if (!$certificates || !is_string($keyId) || $keyId === '' || empty($certificates[$keyId])) {
        return null;
    }

    $signedContent = $parts[0] . '.' . $parts[1];
    if (openssl_verify($signedContent, $signature, $certificates[$keyId], OPENSSL_ALGO_SHA256) !== 1) {
        return null;
    }

    $now = time();
    if (($claims['aud'] ?? '') !== $projectId
        || ($claims['iss'] ?? '') !== 'https://securetoken.google.com/' . $projectId
        || !is_string($claims['sub'] ?? null)
        || ($claims['sub'] ?? '') === ''
        || (int)($claims['exp'] ?? 0) <= $now
        || (int)($claims['iat'] ?? 0) <= 0
        || (int)($claims['iat'] ?? 0) > $now + 60
        || (int)($claims['auth_time'] ?? 0) <= 0
        || (int)($claims['auth_time'] ?? 0) > $now + 60) {
        return null;
    }

    return $claims;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    oauthRespond(405, ['success' => false, 'error' => 'Use the Google or Facebook sign-in button.']);
}

$origin = trim($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $originHost = strtolower((string)parse_url($origin, PHP_URL_HOST));
    $requestHost = strtolower((string)preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    if ($originHost === '' || $requestHost === '' || $originHost !== $requestHost) {
        oauthRespond(403, ['success' => false, 'error' => 'This sign-in request is not allowed.']);
    }
}

$provider = strtolower(trim($_POST['provider'] ?? ''));
$expectedProvider = [
    'google' => 'google.com',
    'facebook' => 'facebook.com',
][$provider] ?? '';
$mode = strtolower(trim($_POST['mode'] ?? ''));
$role = strtolower(trim($_POST['role'] ?? 'player'));
$idToken = trim($_POST['id_token'] ?? '');
$projectId = 'kickstart-9a0c5';

if ($expectedProvider === '' || !in_array($mode, ['signin', 'signup'], true) || $idToken === '') {
    oauthRespond(400, ['success' => false, 'error' => 'The provider sign-in details are incomplete.']);
}

$claims = verifyFirebaseIdToken($idToken, $projectId);
if (!$claims) {
    oauthRespond(401, ['success' => false, 'error' => 'The provider sign-in could not be verified. Please try again.']);
}

$firebaseSignInProvider = $claims['firebase']['sign_in_provider'] ?? '';
if ($firebaseSignInProvider !== $expectedProvider) {
    oauthRespond(401, ['success' => false, 'error' => 'The selected sign-in provider does not match the account.']);
}

$firebaseUid = (string)$claims['sub'];
$email = strtolower(trim((string)($claims['email'] ?? '')));
if ($email === '' && $provider === 'facebook') {
    $email = 'fb_' . substr(preg_replace('/[^a-zA-Z0-9]/', '', $firebaseUid), -12) . '@facebook.kickstart.local';
}
$emailVerified = !empty($claims['email_verified']) || $provider === 'facebook';
if (!$emailVerified && $email !== '') {
    oauthRespond(403, [
        'success' => false,
        'code' => 'email_verification_required',
        'error' => 'Verify the email address with your provider before continuing.',
    ]);
}
$fullName = trim((string)($claims['name'] ?? ''));
$linkedUser = null;

$stmtLinked = $conn->prepare("SELECT id, username, email, full_name, avatar, profile_picture, role FROM users WHERE oauth_provider = 'firebase' AND oauth_id = ? LIMIT 1");
if (!$stmtLinked) {
    oauthRespond(500, ['success' => false, 'error' => 'Could not check the Kickstart account.']);
}
$stmtLinked->bind_param('s', $firebaseUid);
$stmtLinked->execute();
$linkedUser = $stmtLinked->get_result()->fetch_assoc();
$stmtLinked->close();

if (!$linkedUser && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $stmtEmail = $conn->prepare("SELECT id, username, email, full_name, avatar, profile_picture, role FROM users WHERE email = ? LIMIT 1");
    if (!$stmtEmail) {
        oauthRespond(500, ['success' => false, 'error' => 'Could not check the Kickstart account.']);
    }
    $stmtEmail->bind_param('s', $email);
    $stmtEmail->execute();
    $emailUser = $stmtEmail->get_result()->fetch_assoc();
    $stmtEmail->close();

    if ($emailUser && $emailVerified) {
        $stmtLink = $conn->prepare("UPDATE users SET oauth_provider = 'firebase', oauth_id = ? WHERE id = ?");
        if (!$stmtLink) {
            oauthRespond(500, ['success' => false, 'error' => 'Could not link this provider to the Kickstart account.']);
        }
        $userIdToLink = (int)$emailUser['id'];
        $stmtLink->bind_param('si', $firebaseUid, $userIdToLink);
        if (!$stmtLink->execute()) {
            $stmtLink->close();
            oauthRespond(500, ['success' => false, 'error' => 'Could not link this provider to the Kickstart account.']);
        }
        $stmtLink->close();
        $linkedUser = $emailUser;
    } elseif ($emailUser) {
        oauthRespond(403, ['success' => false, 'error' => 'This email is already registered. Verify it with your provider before linking it.']);
    }
}

// Auto-register new social user if no existing account is found (whether signin or signup)
if (!$linkedUser) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        oauthRespond(422, ['success' => false, 'error' => 'This provider did not share an email address. Allow email access in the provider and try again.']);
    }
    if (!in_array($role, ['player', 'coach'], true)) {
        $role = 'player';
    }

    $emailParts = explode('@', $email, 2);
    $usernameBase = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $emailParts[0] ?? ''));
    if (strlen($usernameBase) < 3) {
        $usernameBase = 'player' . substr(preg_replace('/[^a-zA-Z0-9]/', '', $firebaseUid), -8);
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
    $firebaseProviderName = 'firebase';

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
        $firebaseProviderName,
        $firebaseUid,
        $role
    );

    if (!$stmtNew->execute()) {
        $execErr = $stmtNew->error ?: $conn->error;
        $stmtNew->close();
        error_log('Kickstart OAuth registration failed: ' . $execErr);
        oauthRespond(500, ['success' => false, 'error' => 'Could not create the Kickstart account' . ($execErr ? ': ' . $execErr : '.')]);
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

    global $firestore;
    if ($firestore) {
        $firestore->setDocument('users', (string)$linkedUser['id'], $linkedUser);
    }
}

session_regenerate_id(true);
loginUser($linkedUser);
$_SESSION['role'] = $linkedUser['role'] ?? 'player';

$targetUrl = in_array($_SESSION['role'], ['coach', 'admin'], true) ? 'coach.php' : 'index.php';
oauthRespond(200, ['success' => true, 'redirect' => $targetUrl]);
