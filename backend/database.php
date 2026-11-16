<?php
// Database configuration
require_once __DIR__ . '/firestore_db.php';

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'kickstart';

// Initialize Cloud Firestore client
$firestore = new FirestoreDB();

// Connect to MySQL server safely without crashing if service is starting
$conn = null;
try {
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli($host, $user, $pass);
    if ($conn && !$conn->connect_error) {
        $conn->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $conn->select_db($db);
    } else {
        $conn = null;
    }
} catch (Throwable $e) {
    $conn = null;
}
