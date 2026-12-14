<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/tier_helper.php';

function ensureActivityProofSchema($conn): bool
{
    if (!$conn) return false;
    $isPg = $conn instanceof PgMysqliCompat;
    $id = $isPg ? 'SERIAL PRIMARY KEY' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $integer = $isPg ? 'INTEGER' : 'INT';
    $text = $isPg ? 'TEXT' : 'TEXT';
    $created = $isPg ? 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP' : 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP';
    $sql = "CREATE TABLE IF NOT EXISTS activity_submissions (
        id $id, user_id $integer NOT NULL, activity_type VARCHAR(10) NOT NULL,
        activity_id $integer NOT NULL, video_file VARCHAR(255) NOT NULL,
        player_note $text NULL, status VARCHAR(20) NOT NULL DEFAULT 'pending',
        coach_feedback $text NULL, reviewed_by $integer NULL, created_at $created,
        reviewed_at TIMESTAMP NULL
    )";
    if (!$conn->query($sql)) return false;
    $progressSql = "CREATE TABLE IF NOT EXISTS drill_progress (
        id $id, user_id $integer NOT NULL, drill_id $integer NOT NULL,
        status VARCHAR(30) DEFAULT 'Completed', completed_at $created
    )";
    if (!$conn->query($progressSql)) return false;
    return true;
}

function activityProofRespond(array $data, int $status = 200): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function activityProofFilePath(string $filename): ?string
{
    $filename = basename(str_replace('\\', '/', $filename));
    if (!preg_match('/^[a-f0-9]{40}\\.(mp4|webm|mov)$/i', $filename)) return null;
    return KICKSTART_ACTIVITY_PROOFS_DIR . DIRECTORY_SEPARATOR . $filename;
}

function activityProofFileIsAvailable(string $filename): bool
{
    $path = activityProofFilePath($filename);
    if (!$path || !is_file($path) || !is_readable($path)) return false;
    $size = @filesize($path);
    return $size !== false && $size > 0;
}

function compressVideoProofWithFfmpeg(string $dir, string $filename): string
{
    $srcPath = $dir . DIRECTORY_SEPARATOR . $filename;
    $origSize = @filesize($srcPath);
    if ($origSize === false || $origSize <= 2500000) {
        return $filename;
    }
    if (!function_exists('exec')) {
        return $filename;
    }
    $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    if (in_array('exec', $disabled, true)) {
        return $filename;
    }

    $ffOut = [];
    $ffCode = 1;
    @exec('ffmpeg -version 2>&1', $ffOut, $ffCode);
    if ($ffCode !== 0) {
        return $filename;
    }

    $compressedFilename = bin2hex(random_bytes(20)) . '.mp4';
    $destPath = $dir . DIRECTORY_SEPARATOR . $compressedFilename;
    $cmd = 'ffmpeg -y -i ' . escapeshellarg($srcPath)
        . ' -vf ' . escapeshellarg("scale='min(720,iw)':-2")
        . ' -c:v libx264 -preset veryfast -crf 28 -c:a aac -b:a 96k -movflags +faststart '
        . escapeshellarg($destPath) . ' 2>&1';

    $out = [];
    $code = 1;
    @exec($cmd, $out, $code);
    if ($code === 0 && is_file($destPath)) {
        $newSize = @filesize($destPath);
        if ($newSize !== false && $newSize > 0 && $newSize < $origSize) {
            @unlink($srcPath);
            return $compressedFilename;
        }
        @unlink($destPath);
    }
    return $filename;
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    @ini_set('display_errors', '0');
    ob_start();
    if (!isset($_SESSION['user_id'])) {
        activityProofRespond(['success' => false, 'message' => 'Your session expired. Please refresh and log in again.'], 401);
    }
    $user = getCurrentUser($conn);
    if (!$user) {
        activityProofRespond(['success' => false, 'message' => 'Your session expired. Please refresh and log in again.'], 401);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        activityProofRespond(['success' => false, 'message' => 'The uploaded file exceeds the server upload limit. Please choose a smaller MP4, WEBM, or MOV video.'], 413);
    }
    $action = $_POST['action'] ?? '';
    if (!ensureActivityProofSchema($conn)) activityProofRespond(['success'=>false,'message'=>'Activity proof storage is unavailable.'],503);

    if ($action === 'submit') {
        if (($user['role'] ?? '') !== 'player') activityProofRespond(['success'=>false,'message'=>'Only players can submit activity proof.'],403);
        $type = $_POST['activity_type'] ?? '';
        $activityId = (int)($_POST['activity_id'] ?? 0);
        if (!in_array($type, ['lesson','drill'], true) || $activityId < 1) activityProofRespond(['success'=>false,'message'=>'Choose a valid lesson or drill.'],422);
        $table = $type === 'lesson' ? 'lessons' : 'drills';
        $stmt = $conn->prepare("SELECT id, difficulty FROM $table WHERE id = ? LIMIT 1");
        if (!$stmt) activityProofRespond(['success'=>false,'message'=>'Could not check this activity.'],500);
        $stmt->bind_param('i', $activityId); $stmt->execute(); $activity = $stmt->get_result()->fetch_assoc();
        if (!$activity) activityProofRespond(['success'=>false,'message'=>'Activity not found.'],404);
        if (!isDifficultyUnlocked($activity['difficulty'], $user['unlocked_tier'] ?? 'Easy')) activityProofRespond(['success'=>false,'message'=>'This activity is locked until your tier is unlocked.'],403);
        $completedTable = $type === 'lesson' ? 'progress' : 'drill_progress';
        $activityColumn = $type === 'lesson' ? 'lesson_id' : 'drill_id';
        $done = $conn->prepare("SELECT id FROM $completedTable WHERE user_id = ? AND $activityColumn = ? LIMIT 1");
        $done->bind_param('ii', $user['id'], $activityId); $done->execute();
        if ($done->get_result()->fetch_assoc()) activityProofRespond(['success'=>false,'message'=>'This activity is already approved and completed.'],409);
        $pending = $conn->prepare("SELECT id FROM activity_submissions WHERE user_id = ? AND activity_type = ? AND activity_id = ? AND status = 'pending' LIMIT 1");
        $pending->bind_param('isi', $user['id'], $type, $activityId); $pending->execute();
        if ($pending->get_result()->fetch_assoc()) activityProofRespond(['success'=>false,'message'=>'A proof for this activity is already awaiting coach review.'],409);
        if (empty($_FILES['video_proof']) || $_FILES['video_proof']['error'] !== UPLOAD_ERR_OK) activityProofRespond(['success'=>false,'message'=>'Choose a training video to submit.'],422);
        $file = $_FILES['video_proof'];
        if (!is_array($file) || !isset($file['tmp_name'], $file['name'], $file['size']) || !is_uploaded_file($file['tmp_name']) || (int)$file['size'] < 1) {
            activityProofRespond(['success'=>false,'message'=>'The uploaded video is invalid. Please choose the video again.'],422);
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['mp4','webm','mov'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $validMime = ['video/mp4','video/webm','video/quicktime','application/octet-stream'];
        if (!in_array($ext,$allowed,true) || !in_array($mime,$validMime,true) || $file['size'] > 40*1024*1024) activityProofRespond(['success'=>false,'message'=>'Upload an MP4, WEBM, or MOV video up to 40 MB.'],422);
        $dir = KICKSTART_ACTIVITY_PROOFS_DIR;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) activityProofRespond(['success'=>false,'message'=>'Could not create proof storage.'],500);
        if (!is_writable($dir)) activityProofRespond(['success'=>false,'message'=>'Proof storage is not writable. Check the Railway volume mount path and permissions.'],500);
        $filename = bin2hex(random_bytes(20)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . DIRECTORY_SEPARATOR . $filename)) activityProofRespond(['success'=>false,'message'=>'Could not save the video.'],500);
        $filename = compressVideoProofWithFfmpeg($dir, $filename);
        $note = trim((string)($_POST['player_note'] ?? ''));
        if (strlen($note) > 4000) {
            @unlink($dir . DIRECTORY_SEPARATOR . $filename);
            activityProofRespond(['success'=>false,'message'=>'Keep your coach note under 1,000 characters.'],422);
        }
        $insert = $conn->prepare("INSERT INTO activity_submissions (user_id, activity_type, activity_id, video_file, player_note) VALUES (?, ?, ?, ?, ?)");
        if (!$insert) { @unlink($dir . DIRECTORY_SEPARATOR . $filename); activityProofRespond(['success'=>false,'message'=>'Could not record proof.'],500); }
        $insert->bind_param('isiss', $user['id'], $type, $activityId, $filename, $note);
        if (!$insert->execute()) { @unlink($dir . DIRECTORY_SEPARATOR . $filename); activityProofRespond(['success'=>false,'message'=>'Could not record proof.'],500); }
        activityProofRespond(['success'=>true,'message'=>'Video proof sent to your coach for review.']);
    }

    if ($action === 'review') {
        if (!in_array($user['role'] ?? '', ['coach','admin'], true)) activityProofRespond(['success'=>false,'message'=>'Coach access required.'],403);
        $submissionId = (int)($_POST['submission_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        $feedback = trim((string)($_POST['feedback'] ?? ''));
        if (strlen($feedback) > 4000) activityProofRespond(['success'=>false,'message'=>'Keep coaching feedback under 1,000 characters.'],422);
        if ($submissionId < 1 || !in_array($status,['approved','rejected'],true)) activityProofRespond(['success'=>false,'message'=>'Invalid review.'],422);
        if (!$conn->query('START TRANSACTION')) activityProofRespond(['success'=>false,'message'=>'Could not start the review. Please try again.'],500);
        $s = $conn->prepare("SELECT * FROM activity_submissions WHERE id = ? AND status = 'pending' LIMIT 1 FOR UPDATE");
        if (!$s) {
            $conn->query('ROLLBACK');
            activityProofRespond(['success'=>false,'message'=>'Could not load this review. Please try again.'],500);
        }
        $s->bind_param('i',$submissionId); $s->execute(); $sub = $s->get_result()->fetch_assoc();
        if (!$sub) {
            $conn->query('ROLLBACK');
            activityProofRespond(['success'=>false,'message'=>'This proof has already been reviewed.'],409);
        }
        if ($status === 'approved') {
            if (!activityProofFileIsAvailable((string)($sub['video_file'] ?? ''))) {
                $conn->query('ROLLBACK');
                activityProofRespond(['success'=>false,'message'=>'This video proof is unavailable and cannot be approved. Ask the player to submit the video again.'],409);
            }
        }
        $tierUnlocked = null;
        try {
            if (!in_array($sub['activity_type'], ['lesson', 'drill'], true)) throw new RuntimeException('Invalid activity type.');
            $activityTable = $sub['activity_type'] === 'lesson' ? 'lessons' : 'drills';
            $activityLock = $conn->prepare("SELECT id FROM $activityTable WHERE id = ? LIMIT 1 FOR UPDATE");
            if (!$activityLock) throw new RuntimeException('Activity could not be loaded.');
            $activityId = (int)$sub['activity_id'];
            $activityLock->bind_param('i', $activityId);
            if (!$activityLock->execute() || !$activityLock->get_result()->fetch_assoc()) throw new RuntimeException('Activity no longer exists.');

            $u = $conn->prepare("UPDATE activity_submissions SET status = ?, coach_feedback = ?, reviewed_by = ?, reviewed_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'pending'");
            if (!$u) throw new RuntimeException('Review could not be prepared.');
            $coachId = (int)$user['id']; $u->bind_param('ssii',$status,$feedback,$coachId,$submissionId);
            if (!$u->execute() || $u->affected_rows !== 1) throw new RuntimeException('Review could not be saved.');
            if ($status === 'approved') {
                // Serialize approvals for this player before checking completion, so
                // two proofs for the same activity cannot award XP twice.
                $uid = (int)$sub['user_id'];
                $player = $conn->prepare('SELECT id FROM users WHERE id = ? LIMIT 1 FOR UPDATE');
                if (!$player) throw new RuntimeException('Player account could not be locked.');
                $player->bind_param('i', $uid);
                if (!$player->execute() || !$player->get_result()->fetch_assoc()) throw new RuntimeException('Player account could not be loaded.');

                $table = $sub['activity_type'] === 'lesson' ? 'progress' : 'drill_progress';
                $col = $sub['activity_type'] === 'lesson' ? 'lesson_id' : 'drill_id';
                $done = $conn->prepare("SELECT id FROM $table WHERE user_id = ? AND $col = ? LIMIT 1");
                if (!$done) throw new RuntimeException('Completion could not be checked.');
                $aid=(int)$sub['activity_id']; $done->bind_param('ii',$uid,$aid);
                if (!$done->execute()) throw new RuntimeException('Completion could not be checked.');
                if (!$done->get_result()->fetch_assoc()) {
                    $ins = $conn->prepare("INSERT INTO $table (user_id, $col, status) VALUES (?, ?, 'Completed')");
                    if (!$ins) throw new RuntimeException('Completion could not be prepared.');
                    $ins->bind_param('ii',$uid,$aid);
                    if (!$ins->execute()) throw new RuntimeException('Completion could not be saved.');
                    $xp = $conn->prepare("UPDATE users SET xp = xp + 35 WHERE id = ?");
                    if (!$xp) throw new RuntimeException('XP could not be prepared.');
                    $xp->bind_param('i',$uid); if (!$xp->execute()) throw new RuntimeException('XP could not be awarded.');

                    $userProgress = $conn->prepare("SELECT xp, unlocked_tier FROM users WHERE id = ? LIMIT 1");
                    if (!$userProgress) throw new RuntimeException('Player progress could not be loaded.');
                    $userProgress->bind_param('i', $uid);
                    if (!$userProgress->execute()) throw new RuntimeException('Player progress could not be loaded.');
                    $progress = $userProgress->get_result()->fetch_assoc();
                    $earnedTier = 'Easy';
                    if ($progress) {
                        foreach (['Medium', 'Hard', 'Very Hard'] as $tier) {
                            if ((int)$progress['xp'] >= getTierRequiredXp($tier)) $earnedTier = $tier;
                        }
                    }
                    if ($progress && getTierRank($earnedTier) > getTierRank($progress['unlocked_tier'] ?? 'Easy')) {
                        $unlock = $conn->prepare("UPDATE users SET unlocked_tier = ?, level_name = ? WHERE id = ?");
                        if (!$unlock) throw new RuntimeException('Tier unlock could not be prepared.');
                        $unlock->bind_param('ssi', $earnedTier, $earnedTier, $uid);
                        if (!$unlock->execute()) throw new RuntimeException('Tier unlock could not be saved.');
                        $tierUnlocked = $earnedTier;
                    }
                }
            }
            if (!$conn->query('COMMIT')) throw new RuntimeException('Review could not be committed.');
        } catch (Throwable $e) {
            $conn->query('ROLLBACK');
            error_log('Activity proof review failed: ' . $e->getMessage());
            activityProofRespond(['success'=>false,'message'=>'Could not complete the review. Please try again.'],500);
        }
        $approvalMessage = 'Approved. Activity completed; XP was awarded if this was its first approval.';
        if ($tierUnlocked !== null) $approvalMessage .= " {$tierUnlocked} tier unlocked.";
        activityProofRespond(['success'=>true,'message'=>$status === 'approved' ? $approvalMessage : 'Proof rejected. The player can submit a new video.', 'unlocked_tier'=>$tierUnlocked]);
    }
    activityProofRespond(['success'=>false,'message'=>'Invalid action.'],400);
}
