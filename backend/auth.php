<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    @session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 30,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
    @session_start();
}

if (!defined('KICKSTART_ROOT')) {
    define('KICKSTART_ROOT', dirname(__DIR__));
    define('KICKSTART_UPLOADS_DIR', KICKSTART_ROOT . DIRECTORY_SEPARATOR . 'uploads');
}

if (!defined('KICKSTART_ACTIVITY_PROOFS_DIR')) {
    $proofsDir = getenv('KICKSTART_ACTIVITY_PROOFS_DIR');
    if ($proofsDir === false || trim($proofsDir) === '') {
        $railwayVolumePath = getenv('RAILWAY_VOLUME_MOUNT_PATH');
        if ($railwayVolumePath !== false && trim($railwayVolumePath) !== '') {
            $proofsDir = rtrim($railwayVolumePath, DIRECTORY_SEPARATOR . '/\\') . DIRECTORY_SEPARATOR . 'activity_proofs';
        } else {
            $proofsDir = KICKSTART_UPLOADS_DIR . DIRECTORY_SEPARATOR . 'activity_proofs';
        }
    }
    define('KICKSTART_ACTIVITY_PROOFS_DIR', rtrim($proofsDir, DIRECTORY_SEPARATOR . '/\\'));
}

/**
 * Check if an uploaded file exists in root uploads directory
 */
function kickstartHasUpload($filename) {
    if (empty($filename)) return false;
    $clean = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($filename, '/\\')), DIRECTORY_SEPARATOR);
    if (stripos($clean, 'uploads' . DIRECTORY_SEPARATOR) === 0) {
        $clean = substr($clean, strlen('uploads' . DIRECTORY_SEPARATOR));
    }
    $path = KICKSTART_UPLOADS_DIR . DIRECTORY_SEPARATOR . $clean;
    if (file_exists($path)) {
        return true;
    }

    // Auto-restore persisted avatar from database (e.g. after Railway container redeploy)
    global $conn;
    static $checkedMissing = [];
    if ($conn && !isset($checkedMissing[$clean])) {
        $checkedMissing[$clean] = true;
        try {
            $stmt = @$conn->prepare("SELECT avatar_data FROM users WHERE profile_picture = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $clean);
                if (@$stmt->execute()) {
                    $row = $stmt->get_result()->fetch_assoc();
                    $stmt->close();
                    if (!empty($row['avatar_data'])) {
                        $bin = base64_decode((string)$row['avatar_data'], true);
                        if ($bin !== false && $bin !== '') {
                            $dir = dirname($path);
                            if (!is_dir($dir)) {
                                @mkdir($dir, 0775, true);
                            }
                            if (@file_put_contents($path, $bin) !== false) {
                                return true;
                            }
                        }
                    }
                } else {
                    $stmt->close();
                }
            }
        } catch (Throwable $ignored) {
            // avatar_data column may not exist yet on older schemas
        }
    }

    return false;
}

/**
 * Resolve the public URL of an uploaded profile picture.
 *
 * Returns null when there is no picture, or when the file referenced in the
 * database is missing on disk. Accepts a bare filename ("avatar_2_x.jpg"), a
 * path that already contains the uploads prefix, or an absolute http(s) URL.
 * The returned URL is cache-busted with the file's modification time, so a
 * freshly uploaded photo never shows the previous cached image.
 */
function kickstartAvatarUrl($filename, $versioned = true) {
    if (empty($filename) || !is_string($filename)) {
        return null;
    }

    $clean = trim(str_replace('\\', '/', $filename));
    if ($clean === '') {
        return null;
    }

    // Already an absolute URL (e.g. Google/Facebook avatar) - use as-is.
    if (preg_match('#^https?://#i', $clean)) {
        return htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
    }

    $clean = ltrim($clean, '/');
    if (stripos($clean, 'uploads/') === 0) {
        $clean = substr($clean, strlen('uploads/'));
    }
    $clean = ltrim($clean, '/');

    if ($clean === '' || !kickstartHasUpload($clean)) {
        return null;
    }

    $url = 'uploads/' . $clean;
    if ($versioned) {
        $fullPath = KICKSTART_UPLOADS_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $stamp = @filemtime($fullPath);
        if ($stamp) {
            $url .= '?v=' . $stamp;
        }
    }

    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}

require_once __DIR__ . '/database.php';

/**
 * Update user's last_seen timestamp in database (online presence)
 */
function touchUserPresence($conn, $userId) {
    if (!$conn || !$userId) return false;
    $stmt = @$conn->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $userId);
        return $stmt->execute();
    }
    return false;
}

function kickstartAuthSecret(): string {
    $envSecret = getenv('APP_SECRET') ?: getenv('RAILWAY_SERVICE_ID') ?: getenv('DATABASE_URL') ?: '';
    return hash('sha256', 'kickstart_session_v1_' . $envSecret . '_' . __DIR__);
}

function kickstartSetRememberCookie(int $userId): void {
    if ($userId <= 0 || headers_sent()) return;
    $exp = time() + (60 * 60 * 24 * 30);
    $payload = $userId . '|' . $exp;
    $sig = hash_hmac('sha256', $payload, kickstartAuthSecret());
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    @setcookie('kickstart_auth', $payload . '|' . $sig, [
        'expires'  => $exp,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function kickstartClearRememberCookie(): void {
    if (headers_sent()) return;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    @setcookie('kickstart_auth', '', [
        'expires'  => time() - 42000,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Get currently logged-in user array, or null if guest.
 */
function getCurrentUser($conn = null) {
    if (!isset($_SESSION['user_id']) && !empty($_COOKIE['kickstart_auth'])) {
        $parts = explode('|', (string)$_COOKIE['kickstart_auth']);
        if (count($parts) === 3) {
            [$uidStr, $expStr, $sig] = $parts;
            $uid = (int)$uidStr;
            $exp = (int)$expStr;
            $expected = hash_hmac('sha256', $uid . '|' . $exp, kickstartAuthSecret());
            if ($uid > 0 && $exp > time() && hash_equals($expected, $sig)) {
                $_SESSION['user_id'] = $uid;
            } else {
                kickstartClearRememberCookie();
            }
        }
    }

    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $userId = (int)$_SESSION['user_id'];
    
    // 1. Try MySQL/PostgreSQL if connection is available
    if ($conn) {
        $stmt = @$conn->prepare("SELECT id, username, email, full_name, position, preferred_foot, jersey_number, avatar, profile_picture, bio, age, phone, address, xp, streak_days, level_name, role, unlocked_tier, created_at, last_seen FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                $_SESSION['username'] = $row['username'];
                $_SESSION['full_name'] = $row['full_name'];
                $_SESSION['avatar'] = $row['avatar'] ?? '⚽';
                $_SESSION['profile_picture'] = $row['profile_picture'] ?? null;
                $_SESSION['role'] = $row['role'] ?? 'player';
                touchUserPresence($conn, $userId);
                return $row;
            }
        }
    }
    
    return null;
}

/**
 * Ensure user is logged in, otherwise redirect to login.php
 */
function requireAuth($conn = null) {
    $user = getCurrentUser($conn);
    if (!$user) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? 'index.php');
        header("Location: login.php?redirect=" . $redirect);
        exit();
    }
    return $user;
}

/**
 * Establish authenticated user session
 */
function loginUser($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['avatar'] = $user['avatar'] ?? '⚽';
    $_SESSION['profile_picture'] = $user['profile_picture'] ?? null;
    $_SESSION['role'] = $user['role'] ?? 'player';
    kickstartSetRememberCookie((int)$user['id']);

    global $conn;
    if ($conn) {
        touchUserPresence($conn, (int)$user['id']);
    }
}

/**
 * Log out user
 */
function logoutUser() {
    $_SESSION = [];
    kickstartClearRememberCookie();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
