<?php
require_once __DIR__ . '/auth.php';
requireAuth($conn);

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
    && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Submit a training video for coach approval before this lesson can be completed.',
    ]);
    exit();
}

http_response_code(403);
header('Location: ../frontend/lessons.php?proof_required=1');
exit();
