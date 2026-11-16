<?php
/**
 * Kickstart - Tier & Training Evidence Helper
 */

function getTierRank($tier) {
    $t = strtolower(trim($tier ?? ''));
    if ($t === 'very hard' || strpos($t, 'very hard') !== false) return 4;
    if ($t === 'hard' || strpos($t, 'hard') !== false) return 3;
    if ($t === 'medium' || strpos($t, 'medium') !== false) return 2;
    return 1; // Easy
}

function getTierRequiredXp($tier) {
    $rank = getTierRank($tier);
    switch ($rank) {
        case 4: return 600; // Very Hard
        case 3: return 350; // Hard
        case 2: return 150; // Medium
        default: return 0;  // Easy
    }
}

function getTierCanonicalName($tier) {
    $rank = getTierRank($tier);
    switch ($rank) {
        case 4: return 'Very Hard';
        case 3: return 'Hard';
        case 2: return 'Medium';
        default: return 'Easy';
    }
}

function isDifficultyUnlocked($itemDifficulty, $userUnlockedTier) {
    return getTierRank($userUnlockedTier) >= getTierRank($itemDifficulty);
}

function getNextTierToUnlock($userUnlockedTier) {
    $rank = getTierRank($userUnlockedTier);
    switch ($rank) {
        case 1: return 'Medium';
        case 2: return 'Hard';
        case 3: return 'Very Hard';
        default: return null; // Already max tier
    }
}

function getPendingLevelRequest($conn, $userId) {
    if (!$conn || !$userId) return null;
    $stmt = @$conn->prepare("SELECT * FROM level_requests WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getLatestRejectedRequest($conn, $userId) {
    if (!$conn || !$userId) return null;
    $stmt = @$conn->prepare("SELECT * FROM level_requests WHERE user_id = ? AND status = 'rejected' ORDER BY reviewed_at DESC LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

/**
 * Handle upload of training evidence (photo or short video)
 * Allowed: JPG, PNG, WEBP, GIF, MP4, WEBM, MOV
 * Returns array: ['success' => bool, 'filename' => string, 'type' => 'image'|'video', 'error' => string]
 */
function processEvidenceUpload($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Please choose a picture or video file of your training.'];
    }

    $uploadDir = (defined('KICKSTART_UPLOADS_DIR') ? KICKSTART_UPLOADS_DIR : (file_exists(__DIR__ . '/../uploads') ? __DIR__ . '/../uploads' : __DIR__ . '/uploads')) . '/evidence/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $allowedImageExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $allowedVideoExts = ['mp4', 'webm', 'mov', 'ogg'];

    $fileName = $file['name'];
    $fileTmp  = $file['tmp_name'];
    $fileSize = $file['size'];
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

    $isImage = in_array($ext, $allowedImageExts, true);
    $isVideo = in_array($ext, $allowedVideoExts, true);

    if (!$isImage && !$isVideo) {
        return ['success' => false, 'error' => 'Invalid file format. Please upload an image (JPG, PNG, WEBP) or short video (MP4, WEBM, MOV).'];
    }

    // Max 40MB for video, 10MB for image
    $maxBytes = $isVideo ? (40 * 1024 * 1024) : (10 * 1024 * 1024);
    if ($fileSize > $maxBytes) {
        return ['success' => false, 'error' => 'File size exceeds limit (' . ($isVideo ? '40MB' : '10MB') . ').'];
    }

    $cleanName = 'evidence_' . uniqid() . '.' . $ext;
    $dest = $uploadDir . $cleanName;

    if (!move_uploaded_file($fileTmp, $dest)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file. Check folder write permissions.'];
    }

    return [
        'success'  => true,
        'filename' => $cleanName,
        'type'     => $isVideo ? 'video' : 'image',
        'error'    => null
    ];
}

