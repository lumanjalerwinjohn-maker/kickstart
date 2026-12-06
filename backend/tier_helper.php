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

function getEvidenceUploadErrorMessage($errorCode) {
    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return 'The video is larger than the server upload limit. Please use a video under 40MB.';
    }
    if ($errorCode === UPLOAD_ERR_PARTIAL) {
        return 'The video upload was interrupted. Please try again.';
    }
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return 'Please select a training picture or short video as evidence.';
    }
    return 'The video could not be uploaded. Please try again.';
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

/**
 * Match required official football training gear to household DIY equipment alternatives
 */
function getDiyEquipmentAlternatives($equipmentString) {
    $eq = strtolower($equipmentString ?? '');
    $matches = [];

    // 1. Cones / Markers / Slalom
    if (strpos($eq, 'cone') !== false || strpos($eq, 'slalom') !== false || strpos($eq, 'marker') !== false) {
        $matches[] = [
            'icon'        => '🧴',
            'name'        => '5x Water Bottle Cones (1.0m Slalom)',
            'official'    => 'Training Disc Cones',
            'diy_desc'    => 'Recycle 5 plastic water bottles (500ml or 1L) filled 1/3 with sand or water for ballast so they do not blow away.',
            'drill_ref'   => 'Drill #11: Bottle Slalom',
            'blueprint'   => '1.0m (3.3ft) spacing in straight line'
        ];
    }

    // 2. Agility Ladder
    if (strpos($eq, 'ladder') !== false || strpos($eq, 'agility') !== false) {
        $matches[] = [
            'icon'        => '🪜',
            'name'        => 'Chalk / Tape Agility Ladder',
            'official'    => 'Speed & Agility Ladder',
            'diy_desc'    => 'Draw 8-10 squares (40cm x 40cm each) using sidewalk chalk on pavement/driveway or lay bamboo sticks on grass.',
            'drill_ref'   => 'Drill #12: Chalk Ladder Quick-Feet',
            'blueprint'   => '40cm (16in) squares x 3.2m total length'
        ];
    }

    // 3. Rebounder Wall / Passing Partner / Bench
    if (strpos($eq, 'rebound') !== false || strpos($eq, 'wall') !== false || strpos($eq, 'bench') !== false || strpos($eq, 'partner') !== false) {
        $matches[] = [
            'icon'        => '🧱',
            'name'        => 'Backyard Brick/Concrete Wall',
            'official'    => 'Rebounder Net / Partner',
            'diy_desc'    => 'Any outdoor solid wall or heavy wood bench. Stand 3 meters back and mark a 60cm x 30cm target zone at ankle level.',
            'drill_ref'   => 'Drill #13: Wall Rebound & Cushion',
            'blueprint'   => 'Stand 3.0m (10ft) back, 60x30cm chalk box'
        ];
    }

    // 4. Goal / Mini-Goal / Target Box
    if (strpos($eq, 'goal') !== false || strpos($eq, 'target') !== false || strpos($eq, 'gate') !== false) {
        $matches[] = [
            'icon'        => '🎒',
            'name'        => '2 Backpacks / Gallon Jugs Gate',
            'official'    => 'Mini Training Goal / Target Gate',
            'diy_desc'    => 'Set 2 school backpacks, gallon containers, or stones 1.5 meters (5 feet) apart to create precision target posts.',
            'drill_ref'   => 'Drill #14: Backpack Gate Accuracy',
            'blueprint'   => '1.5m (5ft) gate width, shoot from 10-12m'
        ];
    }

    // 5. Box / Grid / Square
    if (strpos($eq, 'grid') !== false || strpos($eq, 'box') !== false || strpos($eq, 'square') !== false || strpos($eq, 'channel') !== false) {
        $matches[] = [
            'icon'        => '🔲',
            'name'        => '4-Shoe Turning Corner Box',
            'official'    => 'Grid Training Cones',
            'diy_desc'    => 'Place 4 shoes, socks, or clean rocks at the 4 corners of a 2.0m x 2.0m square for agile turns, cuts, and drag-backs.',
            'drill_ref'   => 'Drill #15: 4-Shoe Turning Box',
            'blueprint'   => '2.0m x 2.0m (6.5ft x 6.5ft) square'
        ];
    }

    // 6. Ball / Solo Trainer Fallback
    if (empty($matches)) {
        if (strpos($eq, 'ball') !== false || strpos($eq, 'football') !== false) {
            $matches[] = [
                'icon'        => '🎾',
                'name'        => 'Tennis Ball & Mesh Bag Tether',
                'official'    => 'Touch & Juggling Trainer',
                'diy_desc'    => 'Place a football inside a mesh laundry bag with a 1m waist string, or use a tennis ball to build elite coordination.',
                'drill_ref'   => 'Lesson #17: Improvised Setup',
                'blueprint'   => '1.0m tether string or 6.7cm tennis ball'
            ];
        } else {
            $matches[] = [
                'icon'        => '🧴',
                'name'        => 'Water Bottles & Flat Ground',
                'official'    => 'Standard Football Gear',
                'diy_desc'    => 'Use weighted plastic bottles and household markers anywhere with flat grass, pavement, or backyard.',
                'drill_ref'   => 'Equipment Blueprint',
                'blueprint'   => 'Household items'
            ];
        }
    }

    return $matches;
}

