<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';

if (isset($_SESSION['user_id']) && isset($conn) && $conn) {
    $logoutUserId = (int)$_SESSION['user_id'];
    // Set last_seen to NULL so user shows as offline
    $stmt = @$conn->prepare("UPDATE users SET last_seen = NULL WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $logoutUserId);
        $stmt->execute();
    }
}

logoutUser();
if (isset($_GET['quiet'])) {
    http_response_code(204);
    exit();
}
$finalLogin = isset($_GET['timeout']) ? 'login.php?timeout=1' : 'login.php?msg=logged_out';
$msg = isset($_GET['timeout']) ? 'Session timed out' : 'Signing out of Kickstart';
header("Location: loading.php?fast=1&msg=" . urlencode($msg) . "&redirect=" . urlencode($finalLogin));
exit();

