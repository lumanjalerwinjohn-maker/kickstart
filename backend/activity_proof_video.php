<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/activity_proof.php';

$user = requireAuth($conn);
$submissionId = (int)($_GET['id'] ?? 0);
if ($submissionId < 1 || !$conn) {
    http_response_code(404);
    exit;
}

$stmt = $conn->prepare('SELECT user_id, video_file FROM activity_submissions WHERE id = ? LIMIT 1');
if (!$stmt) {
    http_response_code(503);
    exit;
}
$stmt->bind_param('i', $submissionId);
if (!$stmt->execute()) {
    http_response_code(503);
    exit;
}
$submission = $stmt->get_result()->fetch_assoc();
$isReviewer = in_array($user['role'] ?? '', ['coach', 'admin'], true);
if (!$submission || (!$isReviewer && (int)$submission['user_id'] !== (int)$user['id'])) {
    http_response_code(404);
    exit;
}

$path = activityProofFilePath((string)$submission['video_file']);
if (!$path || !activityProofFileIsAvailable((string)$submission['video_file'])) {
    http_response_code(404);
    exit;
}

$size = filesize($path);
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$contentTypes = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime'];
$contentType = $contentTypes[$extension] ?? 'application/octet-stream';
$start = 0;
$end = max(0, $size - 1);
$range = $_SERVER['HTTP_RANGE'] ?? '';
if ($range !== '' && preg_match('/bytes=(\\d*)-(\\d*)/', $range, $matches)) {
    if ($matches[1] === '' && $matches[2] !== '') {
        $suffixLength = (int)$matches[2];
        $start = max(0, $size - $suffixLength);
    } else {
        $start = (int)$matches[1];
        if ($matches[2] !== '') $end = min($end, (int)$matches[2]);
    }
    if ($start > $end || $start >= $size) {
        header('Content-Range: bytes */' . $size);
        http_response_code(416);
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes {$start}-{$end}/{$size}");
}

header('Content-Type: ' . $contentType);
header('Content-Length: ' . ($end - $start + 1));
header('Accept-Ranges: bytes');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$handle = fopen($path, 'rb');
if ($handle === false) {
    http_response_code(404);
    exit;
}
fseek($handle, $start);
while (!feof($handle) && ftell($handle) <= $end) {
    $remaining = $end - ftell($handle) + 1;
    echo fread($handle, min(8192, $remaining));
    flush();
}
fclose($handle);
