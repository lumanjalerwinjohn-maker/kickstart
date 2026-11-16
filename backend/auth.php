<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (!defined('KICKSTART_ROOT')) {
    define('KICKSTART_ROOT', dirname(__DIR__));
    define('KICKSTART_UPLOADS_DIR', KICKSTART_ROOT . DIRECTORY_SEPARATOR . 'uploads');
}

/**
 * Check if an uploaded file exists in root uploads directory
 */
function kickstartHasUpload($filename) {
    if (empty($filename)) return false;
    $path = KICKSTART_UPLOADS_DIR . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($filename, '/\\'));
    return file_exists($path);
}

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/firestore_db.php';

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

/**
 * Get currently logged-in user array, or null if guest.
 */
function getCurrentUser($conn = null) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $userId = (int)$_SESSION['user_id'];
    
    // 1. Try MySQL if connection is available
    if ($conn) {
        $stmt = @$conn->prepare("SELECT id, username, email, full_name, position, preferred_foot, jersey_number, avatar, profile_picture, bio, age, phone, address, xp, streak_days, level_name, role, unlocked_tier, created_at, last_seen FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res && $row = $res->fetch_assoc()) {
                touchUserPresence($conn, $userId);
                return $row;
            }
        }
    }
    
    // 2. Direct Cloud Firestore Provider Fallback
    global $firestore;
    if (!$firestore && class_exists('FirestoreDB')) {
        $firestore = new FirestoreDB();
    }
    if ($firestore) {
        $doc = $firestore->getDocument('users', (string)$userId);
        if ($doc['code'] === 200 && !empty($doc['data']['fields'])) {
            return FirestoreDB::documentToAssoc($doc['data']);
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
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}
