<?php
require_once __DIR__ . '/auth.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method.']);
    exit();
}

if (!isset($_FILES['profile_pic']) || $_FILES['profile_pic']['error'] !== UPLOAD_ERR_OK) {
    $errCode = $_FILES['profile_pic']['error'] ?? 'missing';
    echo json_encode(['success' => false, 'error' => 'No file uploaded or upload error (code: ' . $errCode . ').']);
    exit();
}

$file = $_FILES['profile_pic'];
$maxSize = 2 * 1024 * 1024; // 2MB

if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'error' => 'File size exceeds limit of 2MB.']);
    exit();
}

// Validate file type
$allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, $allowedTypes, true)) {
    echo json_encode(['success' => false, 'error' => 'Invalid image format. Supported formats: JPG, PNG, GIF, WEBP.']);
    exit();
}

// Determine extension
$extensions = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp'
];
$ext = $extensions[$mimeType] ?? 'jpg';

$targetDir = defined('KICKSTART_UPLOADS_DIR') ? KICKSTART_UPLOADS_DIR : (file_exists(__DIR__ . '/../uploads') ? __DIR__ . '/../uploads' : __DIR__ . '/uploads');
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

// Remove old uploaded picture if exists
if (!empty($user['profile_picture'])) {
    $oldFile = $targetDir . '/' . basename($user['profile_picture']);
    if (file_exists($oldFile) && is_file($oldFile)) {
        @unlink($oldFile);
    }
}

// Generate new unique filename
$newFileName = 'avatar_' . $userId . '_' . time() . '.' . $ext;
$targetPath = $targetDir . '/' . $newFileName;

if (move_uploaded_file($file['tmp_name'], $targetPath)) {
    if ($conn) {
        $stmt = @$conn->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("si", $newFileName, $userId);
            $stmt->execute();
        }
    }

    global $firestore;
    if (isset($firestore)) {
        $firestore->setDocument('users', (string)$userId, ['profile_picture' => $newFileName]);
    }

    $_SESSION['profile_picture'] = $newFileName;
    echo json_encode([
        'success' => true,
        'filename' => $newFileName,
        'url' => 'uploads/' . $newFileName . '?t=' . time()
    ]);
    exit();
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file. Check folder permissions.']);
    exit();
}

