<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$currentUser = requireAuth($conn);
$userId = (int)$currentUser['id'];
$viewProfileId = isset($_GET['id']) ? (int)$_GET['id'] : $userId;
$canEdit = ($viewProfileId === $userId);

if ($canEdit) {
    $user = $currentUser;
} else {
    // Public profile fields only. Password, email, phone, and address stay private.
    $user = null;
    if ($conn) {
        $stmtProfile = @$conn->prepare("SELECT id, username, full_name, position, preferred_foot, jersey_number, avatar, profile_picture, bio, age, height_cm, weight_kg, bmi, has_medical_condition, medical_notes, xp, streak_days, level_name, role, unlocked_tier, created_at FROM users WHERE id = ? LIMIT 1");
        if ($stmtProfile) {
            $stmtProfile->bind_param("i", $viewProfileId);
            $stmtProfile->execute();
            $user = $stmtProfile->get_result()->fetch_assoc();
        }
    }
    if (!$user) {
        http_response_code(404);
        exit('Profile not found.');
    }
}

$isCoach = in_array($user['role'], ['coach', 'admin'], true);
$isAdmin = (($user['role'] ?? 'player') === 'admin');

$userTier   = $user['unlocked_tier'] ?? 'Easy';
$userXp     = (int)($user['xp'] ?? 0);
$nextTier   = getNextTierToUnlock($userTier);
$nextTierXp = $nextTier ? getTierRequiredXp($nextTier) : 0;
$pendingReq = ($canEdit && !$isCoach) ? getPendingLevelRequest($conn, $userId) : null;
$rejectedReq = ($canEdit && !$isCoach) ? getLatestRejectedRequest($conn, $userId) : null;
$csrfToken = $_SESSION['profile_csrf'] ?? '';
if ($csrfToken === '') {
    $csrfToken = bin2hex(random_bytes(32));
    $_SESSION['profile_csrf'] = $csrfToken;
}
function validProfileCsrf($token) {
    return is_string($token) && hash_equals($_SESSION['profile_csrf'] ?? '', $token);
}

$saveMsg = $errMsg = '';

// Handle Profile Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!$canEdit) {
        http_response_code(403);
        exit('You may only edit your own profile.');
    }
    if (!validProfileCsrf($_POST['csrf_token'] ?? null)) {
        $errMsg = 'Your session expired. Reload the page and try again.';
    } else {
    $fullName  = trim($_POST['full_name'] ?? '');
    $position  = $isAdmin ? ($user['position'] ?? 'Head Administrator') : trim($_POST['position'] ?? 'Midfielder');
    $foot      = $isAdmin ? ($user['preferred_foot'] ?? 'Right') : ($_POST['preferred_foot'] ?? 'Right');
    $jersey    = $isAdmin ? (int)($user['jersey_number'] ?? 10) : max(1, min(99, (int)($_POST['jersey_number'] ?? 10)));
    $bio       = trim($_POST['bio'] ?? '');
    $age       = !empty($_POST['age']) ? max(6, min(99, (int)$_POST['age'])) : null;
    $heightCm  = (!$isAdmin && !$isCoach && isset($_POST['height_cm']) && $_POST['height_cm'] !== '') ? round(max(80, min(250, (float)$_POST['height_cm'])), 2) : ($user['height_cm'] ?? null);
    $weightKg  = (!$isAdmin && !$isCoach && isset($_POST['weight_kg']) && $_POST['weight_kg'] !== '') ? round(max(20, min(250, (float)$_POST['weight_kg'])), 2) : ($user['weight_kg'] ?? null);
    $bmiVal    = ($heightCm !== null && $weightKg !== null && (float)$heightCm > 0) ? round((float)$weightKg / (((float)$heightCm / 100.0) * ((float)$heightCm / 100.0)), 1) : ($user['bmi'] ?? null);
    $hasMedical = (!$isAdmin && !$isCoach && isset($_POST['has_medical_condition']) && in_array($_POST['has_medical_condition'], ['no', 'yes'], true)) ? $_POST['has_medical_condition'] : ($user['has_medical_condition'] ?? null);
    $medicalNotes = (!$isAdmin && !$isCoach && isset($_POST['medical_notes'])) ? trim($_POST['medical_notes']) : ($user['medical_notes'] ?? null);
    if (!$isAdmin && !$isCoach && $hasMedical === 'no') {
        $medicalNotes = 'None (Fit to play)';
    }
    $phone     = trim($_POST['phone'] ?? '');
    $address   = trim($_POST['address'] ?? '');

    if (!$fullName) {
        $errMsg = 'Full name cannot be blank.';
    } else {
        $avatar = strtoupper(substr($fullName, 0, 1)) ?: '⚽';
        $updated = false;

        if ($conn) {
            if ($conn instanceof PgMysqliCompat) {
                @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS height_cm NUMERIC(5,2) DEFAULT NULL");
                @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS weight_kg NUMERIC(5,2) DEFAULT NULL");
                @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS bmi NUMERIC(4,1) DEFAULT NULL");
                @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS has_medical_condition VARCHAR(10) DEFAULT NULL");
                @$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS medical_notes TEXT DEFAULT NULL");
            }
            $stmt = @$conn->prepare("UPDATE users SET full_name = ?, position = ?, preferred_foot = ?, jersey_number = ?, avatar = ?, bio = ?, age = ?, height_cm = ?, weight_kg = ?, bmi = ?, has_medical_condition = ?, medical_notes = ?, phone = ?, address = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param("sssissidddssssi", $fullName, $position, $foot, $jersey, $avatar, $bio, $age, $heightCm, $weightKg, $bmiVal, $hasMedical, $medicalNotes, $phone, $address, $userId);
                if ($stmt->execute()) {
                    $updated = true;
                }
            }
        }

        // Direct Cloud Firestore Sync
        global $firestore;
        if (isset($firestore)) {
            $firestoreData = [
                'full_name' => $fullName,
                'position' => $position,
                'preferred_foot' => $foot,
                'jersey_number' => $jersey,
                'avatar' => $avatar,
                'bio' => $bio,
                'age' => $age,
                'phone' => $phone,
                'address' => $address
            ];
            $fRes = $firestore->setDocument('users', (string)$userId, $firestoreData);
            if ($fRes['code'] >= 200 && $fRes['code'] < 300) {
                $updated = true;
            }
        }

        if ($updated) {
            $saveMsg = 'Profile updated successfully!';
            $_SESSION['full_name'] = $fullName;
            $_SESSION['avatar'] = $avatar;
            $user = getCurrentUser($conn);
        } else {
            $errMsg = 'Could not update profile. Please try again.';
        }
    }
    }
}

// Change password for the signed-in account only; never include a password in profile data.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!$canEdit) {
        http_response_code(403);
        exit('You may only change your own password.');
    }

    $currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

    if (!validProfileCsrf($_POST['csrf_token'] ?? null)) {
        $errMsg = 'Your session expired. Reload the page and try again.';
    } elseif (strlen($newPassword) < 8) {
        $errMsg = 'New password must be at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $errMsg = 'New passwords do not match.';
    } elseif (!$conn) {
        $errMsg = 'Database connection unavailable. Please ensure MySQL is running.';
    } else {
        $stmtPassword = @$conn->prepare("SELECT password, oauth_provider FROM users WHERE id = ? LIMIT 1");
        $stmtPassword->bind_param("i", $userId);
        $stmtPassword->execute();
        $passwordRow = $stmtPassword->get_result()->fetch_assoc();

        if (!$passwordRow || (empty($passwordRow['oauth_provider']) && !password_verify($currentPassword, $passwordRow['password']))) {
            $errMsg = 'Current password is incorrect.';
        } else {
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmtUpdatePassword = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtUpdatePassword->bind_param("si", $passwordHash, $userId);
            if ($stmtUpdatePassword->execute()) {
                $saveMsg = 'Password changed successfully.';
            } else {
                $errMsg = 'Could not change password. Please try again.';
            }
        }
    }
}

// Request Level Advancement (Requires exact/enough XP + Coach approval + Photo/Video evidence)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_level'])) {
    if (!$canEdit || $isCoach || !validProfileCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('This action is not allowed.');
    }
    $targetTier = trim($_POST['target_tier'] ?? '');
    $targetRank = getTierRank($targetTier);
    $userRank   = getTierRank($userTier);
    $reqXp      = getTierRequiredXp($targetTier);
    $playerNote = trim($_POST['player_note'] ?? '');

    if ($targetRank <= $userRank) {
        $errMsg = "You have already unlocked the " . htmlspecialchars($targetTier) . " tier!";
    } elseif ($userXp < $reqXp) {
        $errMsg = "You need at least {$reqXp} XP to request " . htmlspecialchars($targetTier) . " (You currently have {$userXp} XP).";
    } elseif ($pendingReq) {
        $errMsg = "You already have a pending assessment request awaiting coach review.";
    } elseif (!isset($_FILES['evidence_file']) || $_FILES['evidence_file']['error'] !== UPLOAD_ERR_OK) {
        $errMsg = "Please select a training picture or short video as evidence.";
    } else {
        $uploadRes = processEvidenceUpload($_FILES['evidence_file']);
        if (!$uploadRes['success']) {
            $errMsg = $uploadRes['error'];
        } elseif (!$conn) {
            $errMsg = 'Database connection unavailable. Please ensure MySQL is running.';
        } else {
            $stmtReq = @$conn->prepare("INSERT INTO level_requests (user_id, requested_level, status, evidence_file, evidence_type, player_note) VALUES (?, ?, 'pending', ?, ?, ?)");
            $stmtReq->bind_param("issss", $userId, $targetTier, $uploadRes['filename'], $uploadRes['type'], $playerNote);
            if ($stmtReq->execute()) {
                $saveMsg = "Level assessment request and training {$uploadRes['type']} evidence submitted to coach!";
                $pendingReq = getPendingLevelRequest($conn, $userId);
            } else {
                $errMsg = "Could not record request. Please try again.";
            }
        }
    }
}

// Check for profile picture
$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Profile — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .profile-layout {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            gap: 24px;
            margin-top: 6px;
        }
        @media(max-width: 900px){
            .profile-layout { grid-template-columns: 1fr; }
        }

        /* Kit & Identity Card */
        .kit-card {
            background: radial-gradient(circle at 50% 20%, rgba(243, 178, 51, 0.2), transparent 70%),
                        linear-gradient(155deg, rgba(104, 19, 51, 0.88) 0%, rgba(35, 10, 20, 0.94) 100%);
            border: 1px solid rgba(243, 178, 51, 0.32);
            border-radius: 24px;
            padding: 32px 24px;
            color: #fff;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.45);
            position: relative;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }

        /* Avatar / Picture Circle */
        .avatar-upload-wrap {
            position: relative;
            margin-bottom: 16px;
        }

        .profile-picture-circle {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            overflow: hidden;
            border: 3.5px solid var(--gold);
            background: linear-gradient(135deg, #450c21, #250713);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: 800;
            color: var(--gold);
            box-shadow: 0 0 30px rgba(243, 178, 51, 0.35);
        }

        .profile-picture-circle img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .btn-upload-pic {
            position: absolute;
            bottom: 2px;
            right: 2px;
            background: var(--gold);
            color: #0c0409;
            border: 2px solid #250713;
            border-radius: 50%;
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(0,0,0,0.5);
            transition: transform 0.2s;
        }
        .btn-upload-pic:hover {
            transform: scale(1.1);
        }

        .kit-name {
            font-family: 'Outfit', sans-serif;
            font-size: 24px;
            font-weight: 800;
            margin-bottom: 4px;
            letter-spacing: -0.5px;
        }
        .kit-username {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 12px;
        }
        .kit-pos {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(243, 178, 51, 0.16);
            color: var(--gold);
            font-size: 12px;
            font-weight: 800;
            padding: 4px 14px;
            border-radius: 20px;
            border: 1px solid rgba(243, 178, 51, 0.35);
            margin-bottom: 22px;
        }

        /* 3D Jersey Display */
        .kit-jersey-mock {
            width: 90px;
            height: 105px;
            background: linear-gradient(135deg, #681333, #3d091c);
            border: 2px solid var(--gold);
            border-radius: 12px 12px 20px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            margin-bottom: 20px;
            position: relative;
        }
        .kit-collar {
            position: absolute;
            top: 0;
            width: 32px;
            height: 8px;
            border-bottom: 2px solid var(--gold);
            border-radius: 0 0 14px 14px;
        }
        .kit-num-disp {
            font-size: 34px;
            font-weight: 900;
            color: #fff;
            text-shadow: 0 2px 8px rgba(0,0,0,0.5);
        }

        /* Stats Grid */
        .kit-meta {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 18px;
        }
        .km-box {
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 12px;
            padding: 10px;
            text-align: left;
        }
        .km-box small {
            font-size: 10.5px;
            color: var(--text-muted);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .km-box strong {
            display: block;
            font-size: 14px;
            color: #fff;
            margin-top: 3px;
        }

        /* Edit Form Card */
        .edit-card {
            background: rgba(26, 10, 20, 0.82);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.45);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }
        .edit-card h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 22px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 6px;
        }
        .edit-card p {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 22px;
        }

        .form-row {
            margin-bottom: 16px;
        }
        .form-row label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .form-field {
            width: 100%;
            min-height: 46px;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 14px;
            outline: none;
            background: rgba(255,255,255,0.04);
            color: #fff;
            font-family: inherit;
            transition: border-color .2s;
        }
        .form-field:focus {
            border-color: var(--gold);
            background: rgba(243, 178, 51, 0.05);
        }
        .form-field option {
            background: #250713;
            color: #fff;
        }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        @media(max-width: 500px){
            .form-row-2 { grid-template-columns: 1fr; }
        }

        .btn-save {
            background: linear-gradient(90deg, #f3b233, #fbbf24);
            color: #0c0409;
            border: none;
            font-size: 14px;
            font-weight: 800;
            padding: 13px 26px;
            border-radius: 12px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 8px 20px rgba(243, 178, 51, 0.3);
            transition: transform .15s, box-shadow .15s;
        }
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(243, 178, 51, 0.45);
        }

        .alert-ok {
            background: rgba(13, 148, 136, 0.2);
            border: 1px solid rgba(13, 148, 136, 0.5);
            color: #5eead4;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .alert-err {
            background: rgba(239, 68, 68, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.5);
            color: #fca5a5;
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        #uploadNotice {
            font-size: 12px;
            margin-top: 8px;
            font-weight: 600;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'profile';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--gold);margin-right:auto;">
                <?= $user['role'] === 'admin' ? '🛡️ Admin Profile' : ($isCoach ? '👤 Coach Profile' : '👤 Player Profile') ?>
            </span>
            <div class="topbar-user topbar-user-static">
                <div class="topbar-avatar">
                    <?php if ($profilePicSrc): ?>
                        <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($user['full_name']) ?>">
                    <?php else: ?>
                        <span><?= htmlspecialchars($user['avatar'] ?: ($isCoach ? 'C' : 'M')) ?></span>
                    <?php endif; ?>
                </div>
                <span class="topbar-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></span>
            </div>
        </header>

        <div class="content">

            <?php if ($saveMsg): ?><div class="alert-ok">✓ <?= htmlspecialchars($saveMsg) ?></div><?php endif; ?>
            <?php if ($errMsg): ?><div class="alert-err">⚠ <?= htmlspecialchars($errMsg) ?></div><?php endif; ?>

            <div class="profile-layout">

                <!-- LEFT COLUMN: Kit Card & Profile Picture -->
                <div class="kit-card">

                    <!-- Profile Picture Upload Area -->
                    <div class="avatar-upload-wrap">
                        <div class="profile-picture-circle" id="profilePicContainer">
                            <?php if ($profilePicSrc): ?>
                                <img src="<?= $profilePicSrc ?>" id="profileImgEl" alt="Profile Picture">
                            <?php else: ?>
                                <span id="profileInitialEl"><?= htmlspecialchars($user['avatar'] ?: 'M') ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- Camera upload trigger button -->
                        <?php if ($canEdit): ?>
                        <button type="button" class="btn-upload-pic" onclick="document.getElementById('profilePicInput').click()" title="Change profile picture" aria-label="Upload photo">
                            📷
                        </button>
                        <?php endif; ?>
                    </div>

                    <!-- Hidden File Input for Ajax Upload -->
                    <?php if ($canEdit): ?>
                    <input type="file" id="profilePicInput" accept="image/jpeg,image/png,image/gif,image/webp" style="display:none;" onchange="uploadProfilePhoto(this)">
                    <div id="uploadNotice"></div>
                    <?php endif; ?>

                    <div class="kit-name"><?= htmlspecialchars($user['full_name']) ?></div>
                    <div class="kit-username">@<?= htmlspecialchars($user['username']) ?> &bull; <?= htmlspecialchars($user['role']) ?></div>

                    <?php if ($isAdmin): ?>
                    <span class="kit-pos">
                        🛡️ Academy Administrator
                    </span>

                    <!-- Admin Meta Stats Grid -->
                    <div class="kit-meta" style="grid-template-columns: 1fr 1fr; margin-top: 16px;">
                        <div class="km-box">
                            <small>Role</small>
                            <strong style="color:var(--gold);">System Admin</strong>
                        </div>
                        <div class="km-box">
                            <small>Access Level</small>
                            <strong style="color:#2dd4bf;">Full Control</strong>
                        </div>
                        <div class="km-box">
                            <small>Account Status</small>
                            <strong>✅ Active</strong>
                        </div>
                        <div class="km-box">
                            <small>Portal</small>
                            <strong><a href="admin.php" style="color:var(--gold);text-decoration:none;">Admin Portal &rarr;</a></strong>
                        </div>
                    <?php else: ?>
                    <span class="kit-pos">
                        <?= $isCoach ? '📋' : '⚽' ?> <?= htmlspecialchars($user['position']) ?>
                        <?php if (!$isCoach): ?>
                            &bull; No. <?= (int)($user['jersey_number'] ?? 10) ?>
                        <?php endif; ?>
                    </span>

                    <!-- Mock Jersey -->
                    <div class="kit-jersey-mock">
                        <div class="kit-collar"></div>
                        <div class="kit-num-disp"><?= (int)($user['jersey_number'] ?? 10) ?></div>
                    </div>

                    <!-- Meta Stats Grid -->
                    <div class="kit-meta" style="grid-template-columns: 1fr 1fr 1fr;">
                        <div class="km-box">
                            <small>Preferred Foot</small>
                            <strong><?= htmlspecialchars($user['preferred_foot'] ?? 'Right') ?></strong>
                        </div>
                        <div class="km-box">
                            <small><?= $isCoach ? 'Role' : 'Unlocked Tier' ?></small>
                            <strong style="color:var(--gold);"><?= $isCoach ? 'Academy Coach' : htmlspecialchars($userTier) ?></strong>
                        </div>
                        <div class="km-box">
                            <small><?= $isCoach ? 'Level' : 'Player Level' ?></small>
                            <strong><?= htmlspecialchars($user['level_name'] ?? 'Academy Member') ?></strong>
                        </div>
                        <div class="km-box">
                            <small>Daily Streak</small>
                            <strong>🔥 <?= (int)($user['streak_days'] ?? 0) ?> Days</strong>
                        </div>
                        <div class="km-box" style="grid-column: span 2;">
                            <small><?= $isCoach ? 'Experience Level' : 'Total Player XP' ?></small>
                            <strong>⭐ <?= (int)$user['xp'] ?> XP</strong>
                        </div>
                    <?php endif; ?>

                        <?php if ($canEdit): ?>
                        <!-- Contact & Address Card Summary -->
                        <div class="km-box" style="grid-column: span 3; margin-top: 4px;">
                            <small>Personal Contact &amp; Location</small>
                            <div style="font-size:12.5px;color:#fff;margin-top:5px;display:flex;flex-direction:column;gap:5px;">
                                <span style="display:flex;align-items:center;gap:6px;">
                                    <span style="color:var(--gold);font-size:14px;">📱</span>
                                    <span><?= !empty($user['phone']) ? htmlspecialchars($user['phone']) : '<span style="color:var(--text-muted);font-style:italic;">No cellphone number available</span>' ?></span>
                                </span>
                                <span style="display:flex;align-items:center;gap:6px;">
                                    <span style="color:var(--gold);font-size:14px;">📍</span>
                                    <span><?= !empty($user['address']) ? htmlspecialchars($user['address']) : '<span style="color:var(--text-muted);font-style:italic;">No address available</span>' ?></span>
                                </span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- RIGHT COLUMN: Editable Information Form -->
                <div class="edit-card">
                    <?php if ($canEdit): ?>
                    <h3>Personal Information</h3>
                    <p>Update your profile details. Your password is managed separately below.</p>

                    <form method="POST" action="profile.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    
                        <input type="hidden" name="update_profile" value="1">

                        <div class="form-row">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" class="form-field"
                                   value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>

                        <!-- Contact Information Row: Cellphone & Address -->
                        <div class="form-row-2">
                            <div class="form-row">
                                <label for="phone">Cellphone Number</label>
                                <input type="tel" id="phone" name="phone" class="form-field"
                                       value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="e.g. 0917 123 4567 / +63 917 123 4567">
                            </div>

                            <div class="form-row">
                                <label for="address">Address</label>
                                <input type="text" id="address" name="address" class="form-field"
                                       value="<?= htmlspecialchars($user['address'] ?? '') ?>" placeholder="e.g. Brgy. Carmen, Cagayan de Oro City">
                            </div>
                        </div>

                        <div class="form-row">
                            <label for="bio"><?= $isCoach ? 'Coach Bio &amp; Coaching Philosophy' : 'Bio &amp; Football Goals' ?></label>
                            <textarea id="bio" name="bio" class="form-field" rows="3"
                                      placeholder="<?= $isCoach ? 'Describe your coaching experience, tactical philosophy, or a message for players...' : 'Describe your preferred play style, target skills, or favorite footballer...' ?>"><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        </div>

                        <?php if ($isAdmin): ?>
                        <div class="form-row">
                            <label for="age">Age</label>
                            <input type="number" id="age" name="age" class="form-field" min="6" max="99"
                                   value="<?= htmlspecialchars($user['age'] ?? '') ?>" placeholder="e.g. 28">
                        </div>
                        <?php else: ?>
                        <div class="form-row-2">
                            <div class="form-row">
                                <label for="age">Age</label>
                                <input type="number" id="age" name="age" class="form-field" min="6" max="99"
                                       value="<?= htmlspecialchars($user['age'] ?? '') ?>" placeholder="e.g. 16">
                            </div>

                            <div class="form-row">
                                <label for="jersey_number">Jersey Number (1–99)</label>
                                <input type="number" id="jersey_number" name="jersey_number" class="form-field" min="1" max="99"
                                       value="<?= (int)($user['jersey_number'] ?? 10) ?>" required>
                            </div>
                        </div>

                        <div class="form-row-2">
                            <div class="form-row">
                                <label for="position"><?= $isCoach ? 'Coaching Role / Position' : 'Playing Position' ?></label>
                                <select id="position" name="position" class="form-field">
                                    <?php
                                    $posOptions = $isCoach
                                        ? ['Head Coach', 'Academy Coach', 'Assistant Coach', 'Technical Director', 'Youth Coach', 'Goalkeeper', 'Defender', 'Midfielder', 'Striker']
                                        : ['Goalkeeper', 'Defender', 'Midfielder', 'Striker'];
                                    $curPos = $user['position'] ?? 'Midfielder';
                                    foreach ($posOptions as $pos): ?>
                                        <option value="<?= $pos ?>" <?= ($curPos === $pos) ? 'selected' : '' ?>>
                                            <?= $pos ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <label for="preferred_foot">Preferred Foot</label>
                                <?php $curFoot = $user['preferred_foot'] ?? 'Right'; ?>
                                <select id="preferred_foot" name="preferred_foot" class="form-field">
                                    <option value="Right" <?= ($curFoot === 'Right') ? 'selected' : '' ?>>Right Foot</option>
                                    <option value="Left" <?= ($curFoot === 'Left') ? 'selected' : '' ?>>Left Foot</option>
                                    <option value="Both" <?= ($curFoot === 'Both') ? 'selected' : '' ?>>Both (Ambidextrous)</option>
                                </select>
                            </div>
                        </div>

                        <?php if (!$isCoach): ?>
                        <?php
                            $curBmi = isset($user['bmi']) && $user['bmi'] !== null ? (float)$user['bmi'] : null;
                            $bmiCat = 'Not set';
                            if ($curBmi !== null) {
                                if ($curBmi < 18.5) $bmiCat = 'Underweight';
                                elseif ($curBmi < 25) $bmiCat = 'Normal';
                                elseif ($curBmi < 30) $bmiCat = 'Overweight';
                                else $bmiCat = 'Obese';
                            }
                        ?>
                        <div class="form-row-2">
                            <div class="form-row">
                                <label for="height_cm">Height (cm)</label>
                                <input type="number" id="height_cm" name="height_cm" class="form-field" min="80" max="250" step="0.1"
                                       value="<?= htmlspecialchars($user['height_cm'] ?? '') ?>" placeholder="e.g. 170" oninput="updateProfileBmi()">
                            </div>
                            <div class="form-row">
                                <label for="weight_kg">Weight (kg)</label>
                                <input type="number" id="weight_kg" name="weight_kg" class="form-field" min="20" max="250" step="0.1"
                                       value="<?= htmlspecialchars($user['weight_kg'] ?? '') ?>" placeholder="e.g. 62" oninput="updateProfileBmi()">
                            </div>
                        </div>
                        <div class="form-row">
                            <label>Body Mass Index (BMI)</label>
                            <div class="form-field" id="profileBmiReadout" aria-readonly="true" style="display:flex;align-items:center;justify-content:space-between;">
                                <span id="profileBmiVal" style="font-weight:800;color:var(--gold);"><?= $curBmi !== null ? number_format($curBmi, 1) : '--.-' ?></span>
                                <span id="profileBmiCat" style="font-size:12px;font-weight:700;color:var(--teal);"><?= htmlspecialchars($bmiCat) ?></span>
                            </div>
                        </div>
                        <div class="form-row-2">
                            <div class="form-row">
                                <label for="has_medical_condition">Medical / Health Status</label>
                                <?php $curMed = $user['has_medical_condition'] ?? ''; ?>
                                <select id="has_medical_condition" name="has_medical_condition" class="form-field" onchange="toggleProfileMedical()">
                                    <option value="no" <?= ($curMed === 'no' || $curMed === '') ? 'selected' : '' ?>>No illness (Fit to play)</option>
                                    <option value="yes" <?= ($curMed === 'yes') ? 'selected' : '' ?>>Yes, has medical condition</option>
                                </select>
                            </div>
                            <div class="form-row" id="profileMedicalNotesWrap" style="<?= ($curMed === 'yes') ? '' : 'display:none;' ?>">
                                <label for="medical_notes">Specify Illness / Condition</label>
                                <input type="text" id="medical_notes" name="medical_notes" class="form-field" maxlength="300"
                                       value="<?= htmlspecialchars($user['medical_notes'] ?? '') ?>" placeholder="e.g. Asthma, Knee injury">
                            </div>
                        </div>
                        <script>
                        function toggleProfileMedical() {
                            const sel = document.getElementById('has_medical_condition');
                            const wrap = document.getElementById('profileMedicalNotesWrap');
                            if (sel && wrap) wrap.style.display = (sel.value === 'yes') ? '' : 'none';
                        }
                        function updateProfileBmi() {
                            const h = parseFloat(document.getElementById('height_cm')?.value);
                            const w = parseFloat(document.getElementById('weight_kg')?.value);
                            const vEl = document.getElementById('profileBmiVal');
                            const cEl = document.getElementById('profileBmiCat');
                            if (!vEl || !cEl) return;
                            if (!Number.isFinite(h) || !Number.isFinite(w) || h < 80 || h > 250 || w < 20 || w > 250) {
                                vEl.textContent = '--.-';
                                cEl.textContent = 'Enter height & weight';
                                return;
                            }
                            const bmi = w / ((h / 100) * (h / 100));
                            vEl.textContent = bmi.toFixed(1);
                            cEl.textContent = bmi < 18.5 ? 'Underweight' : (bmi < 25 ? 'Normal' : (bmi < 30 ? 'Overweight' : 'Obese'));
                        }
                        </script>
                        <?php endif; ?>
                        <?php endif; ?>

                        <div class="form-row-2">
                            <div class="form-row">
                                <label>Username (Locked)</label>
                                <input type="text" class="form-field" value="@<?= htmlspecialchars($user['username']) ?>" disabled style="opacity:0.6;cursor:not-allowed;">
                            </div>
                            <div class="form-row">
                                <label>Email (Locked)</label>
                                <input type="email" class="form-field" value="<?= htmlspecialchars($user['email']) ?>" disabled style="opacity:0.6;cursor:not-allowed;">
                            </div>
                        </div>

                        <button type="submit" class="btn-save">
                            <span>Save Profile Changes</span>
                            <span>&rarr;</span>
                        </button>
                    </form>

                    <div style="margin-top:28px;padding-top:24px;border-top:1px solid rgba(255,255,255,0.1);">
                        <h3>Change Password</h3>
                        <p>Choose a new password with at least 8 characters. If you only sign in with Google or Facebook, leave the current password blank.</p>
                        <form method="POST" action="profile.php" style="display:flex;flex-direction:column;gap:12px;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="change_password" value="1">
                            <div class="form-row">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" class="form-field" autocomplete="current-password">
                            </div>
                            <div class="form-row-2">
                                <div class="form-row">
                                    <label for="new_password">New Password</label>
                                    <input type="password" id="new_password" name="new_password" class="form-field" minlength="8" autocomplete="new-password" required>
                                </div>
                                <div class="form-row">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-field" minlength="8" autocomplete="new-password" required>
                                </div>
                            </div>
                            <button type="submit" class="btn-save">Change Password</button>
                        </form>
                    </div>
                    <?php else: ?>
                        <h3><?= $isCoach ? 'Coach Profile' : 'Player Profile' ?></h3>
                        <p>This profile is view-only. Personal contact details and account credentials are private.</p>
                        <div class="form-row">
                            <label>Age</label>
                            <div class="form-field" aria-readonly="true"><?= !empty($user['age']) ? (int)$user['age'] . ' years old' : 'Not set' ?></div>
                        </div>
                        <div class="form-row">
                            <label>Bio</label>
                            <div class="form-field" aria-readonly="true" style="min-height:80px;"><?= !empty($user['bio']) ? nl2br(htmlspecialchars($user['bio'])) : 'No bio provided.' ?></div>
                        </div>
                        <div class="form-row-2">
                            <div class="form-row">
                                <label>Preferred Foot</label>
                                <div class="form-field" aria-readonly="true"><?= htmlspecialchars($user['preferred_foot'] ?? 'Not set') ?></div>
                            </div>
                            <div class="form-row">
                                <label>Jersey Number</label>
                                <div class="form-field" aria-readonly="true">#<?= (int)$user['jersey_number'] ?></div>
                            </div>
                        </div>
                        <?php if (!$isCoach): ?>
                        <div class="form-row-2">
                            <div class="form-row">
                                <label>Height / Weight</label>
                                <div class="form-field" aria-readonly="true">
                                    <?= (!empty($user['height_cm']) && !empty($user['weight_kg'])) ? htmlspecialchars($user['height_cm']) . ' cm / ' . htmlspecialchars($user['weight_kg']) . ' kg' : 'Not set' ?>
                                </div>
                            </div>
                            <div class="form-row">
                                <label>Player BMI</label>
                                <div class="form-field" aria-readonly="true">
                                    <?= !empty($user['bmi']) ? number_format((float)$user['bmi'], 1) : 'Not set' ?>
                                </div>
                            </div>
                        </div>
                        <div class="form-row">
                            <label>Medical / Health Status</label>
                            <div class="form-field" aria-readonly="true">
                                <?php
                                if (($user['has_medical_condition'] ?? '') === 'yes') {
                                    echo 'Has condition: ' . htmlspecialchars($user['medical_notes'] ?: 'Specified');
                                } elseif (($user['has_medical_condition'] ?? '') === 'no') {
                                    echo 'No illness (Fit to play)';
                                } else {
                                    echo 'Not declared';
                                }
                                ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($canEdit && $user['role'] !== 'coach' && $user['role'] !== 'admin'): ?>
                    <!-- Player Advancement Request Section -->
                    <div style="margin-top:34px;padding-top:24px;border-top:1px solid rgba(255,255,255,0.1);">
                        <h4 style="font-size:16px;font-weight:800;color:var(--gold);margin-bottom:6px;">
                            🏅 Request Difficulty Tier Unlock from Coach
                        </h4>
                        <p style="font-size:12.5px;color:var(--text-muted);margin-bottom:16px;line-height:1.5;">
                            To unlock Medium, Hard, or Very Hard lessons &amp; drills, earn the required XP and submit a photo or short video proving you performed your training routines.
                        </p>

                        <?php if ($pendingReq): ?>
                            <div style="background:rgba(245, 158, 11, 0.12);border:1px solid rgba(245, 158, 11, 0.35);border-radius:14px;padding:16px;color:#fcd34d;font-size:13px;line-height:1.5;">
                                <div style="display:flex;align-items:center;gap:8px;font-weight:800;margin-bottom:4px;">
                                    <span>⏳</span>
                                    <span>Assessment Request Pending Coach Approval</span>
                                </div>
                                <p style="color:#fef3c7;margin:0;">
                                    Target Tier: <strong><?= htmlspecialchars($pendingReq['requested_level']) ?></strong> &bull;
                                    Evidence: <strong><?= ucfirst(htmlspecialchars($pendingReq['evidence_type'])) ?></strong> submitted on <?= date('M j, Y g:i A', strtotime($pendingReq['created_at'])) ?>.
                                </p>
                                <?php if (!empty($pendingReq['player_note'])): ?>
                                    <p style="color:var(--text-muted);font-size:12px;margin-top:6px;font-style:italic;">
                                        "<?= htmlspecialchars($pendingReq['player_note']) ?>"
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <form method="POST" action="profile.php" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:14px;">
                                <input type="hidden" name="request_level" value="1">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                                <div class="form-row-2">
                                    <div class="form-row" style="margin-bottom:0;">
                                        <label for="prof_target_tier">Target Difficulty Tier</label>
                                        <select id="prof_target_tier" name="target_tier" class="form-field" required>
                                            <option value="Medium" <?= ($nextTier === 'Medium') ? 'selected' : '' ?>>Medium Tier (Requires 150 XP)</option>
                                            <option value="Hard" <?= ($nextTier === 'Hard') ? 'selected' : '' ?>>Hard Tier (Requires 350 XP)</option>
                                            <option value="Very Hard" <?= ($nextTier === 'Very Hard') ? 'selected' : '' ?>>Very Hard Tier (Requires 600 XP)</option>
                                        </select>
                                    </div>

                                    <div class="form-row" style="margin-bottom:0;">
                                        <label>Your Current XP</label>
                                        <input type="text" class="form-field" value="⭐ <?= $userXp ?> XP (Current Tier: <?= htmlspecialchars($userTier) ?>)" disabled style="opacity:0.8;cursor:default;">
                                    </div>
                                </div>

                                <div class="form-row" style="margin-bottom:0;">
                                    <label for="prof_evidence_file">Training Picture or Short Video Proof <span style="color:#ef4444;">*</span></label>
                                    <input type="file" id="prof_evidence_file" name="evidence_file"
                                           accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                                           class="form-field" style="padding:10px;height:auto;" required>
                                    <small style="color:var(--text-muted);font-size:11.5px;display:block;margin-top:4px;">
                                        Upload JPG, PNG, WEBP photo or MP4, WEBM, MOV video clip showing your physical drill execution.
                                    </small>
                                </div>

                                <div class="form-row" style="margin-bottom:0;">
                                    <label for="prof_player_note">Training Notes / Reflection</label>
                                    <textarea id="prof_player_note" name="player_note" class="form-field" rows="2"
                                              placeholder="What drills did you train? Mention reps, key skills practiced, or coach feedback needed..."></textarea>
                                </div>

                                <div>
                                    <button type="submit" class="btn-save" style="padding:12px 22px;font-size:13.5px;">
                                        <span>📤 Submit Training Proof &amp; Request Unlock</span>
                                        <span>&rarr;</span>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>

            </div>

        </div>
    </div>
</div>

<?php if ($canEdit): ?>
<div class="profile-crop-overlay" id="profileCropOverlay" role="dialog" aria-modal="true" aria-labelledby="profileCropTitle" aria-hidden="true">
    <div class="profile-crop-dialog">
        <div class="profile-crop-header">
            <div>
                <h2 id="profileCropTitle">Adjust profile photo</h2>
                <p>Drag the photo to position it, then adjust the zoom.</p>
            </div>
            <button type="button" class="profile-crop-close" onclick="closeProfileCrop()" aria-label="Close crop dialog">&times;</button>
        </div>
        <div class="profile-crop-stage">
            <canvas id="profileCropCanvas" width="480" height="480" aria-label="Profile photo crop area"></canvas>
        </div>
        <label class="profile-crop-zoom-label" for="profileCropZoom">
            <span>Zoom</span>
            <input type="range" id="profileCropZoom" min="1" max="3" step="0.01" value="1">
        </label>
        <div class="profile-crop-actions">
            <button type="button" class="profile-crop-cancel" onclick="closeProfileCrop()">Cancel</button>
            <button type="button" class="profile-crop-apply" id="profileCropApply" onclick="applyProfileCrop()">Use Photo</button>
        </div>
    </div>
</div>
<?php endif; ?>
<script>
/* â”€â”€â”€â”€â”€ Asynchronous Profile Photo Upload â”€â”€â”€â”€â”€ */
const profileCrop = {
    image: null,
    objectUrl: null,
    zoom: 1,
    x: 0,
    y: 0,
    width: 0,
    height: 0,
    dragging: false,
    pointerX: 0,
    pointerY: 0
};

function uploadProfilePhoto(input) {
    const file = input.files && input.files[0];
    if (!file) return;

    const notice = document.getElementById('uploadNotice');
    if (!file.type.startsWith('image/')) {
        notice.style.color = '#ef4444';
        notice.textContent = 'Please choose an image file.';
        input.value = '';
        return;
    }

    if (profileCrop.objectUrl) URL.revokeObjectURL(profileCrop.objectUrl);
    profileCrop.objectUrl = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => {
        profileCrop.image = image;
        profileCrop.zoom = 1;
        const canvas = document.getElementById('profileCropCanvas');
        const scale = Math.max(canvas.width / image.naturalWidth, canvas.height / image.naturalHeight);
        profileCrop.width = image.naturalWidth * scale;
        profileCrop.height = image.naturalHeight * scale;
        profileCrop.x = (canvas.width - profileCrop.width) / 2;
        profileCrop.y = (canvas.height - profileCrop.height) / 2;
        document.getElementById('profileCropZoom').value = '1';
        drawProfileCrop();
        const overlay = document.getElementById('profileCropOverlay');
        overlay.classList.add('active');
        overlay.setAttribute('aria-hidden', 'false');
        document.getElementById('profileCropApply').focus();
        input.value = '';
    };
    image.onerror = () => {
        notice.style.color = '#ef4444';
        notice.textContent = 'This image could not be opened. Please choose another photo.';
        releaseProfileCropImage();
        input.value = '';
    };
    image.src = profileCrop.objectUrl;
}

function drawProfileCrop() {
    if (!profileCrop.image) return;
    const canvas = document.getElementById('profileCropCanvas');
    const context = canvas.getContext('2d');
    context.clearRect(0, 0, canvas.width, canvas.height);
    context.drawImage(profileCrop.image, profileCrop.x, profileCrop.y, profileCrop.width, profileCrop.height);
}

function clampProfileCrop() {
    const canvas = document.getElementById('profileCropCanvas');
    profileCrop.x = Math.min(0, Math.max(canvas.width - profileCrop.width, profileCrop.x));
    profileCrop.y = Math.min(0, Math.max(canvas.height - profileCrop.height, profileCrop.y));
}

function profileCropPointerPosition(event) {
    const canvas = document.getElementById('profileCropCanvas');
    const bounds = canvas.getBoundingClientRect();
    return {
        x: (event.clientX - bounds.left) * canvas.width / bounds.width,
        y: (event.clientY - bounds.top) * canvas.height / bounds.height
    };
}

const profileCropCanvas = document.getElementById('profileCropCanvas');
if (profileCropCanvas) {
    profileCropCanvas.addEventListener('pointerdown', event => {
        if (!profileCrop.image) return;
        event.preventDefault();
        profileCrop.dragging = true;
        profileCropCanvas.setPointerCapture(event.pointerId);
        const point = profileCropPointerPosition(event);
        profileCrop.pointerX = point.x;
        profileCrop.pointerY = point.y;
        profileCropCanvas.classList.add('is-dragging');
    });
    profileCropCanvas.addEventListener('pointermove', event => {
        if (!profileCrop.dragging) return;
        const point = profileCropPointerPosition(event);
        profileCrop.x += point.x - profileCrop.pointerX;
        profileCrop.y += point.y - profileCrop.pointerY;
        profileCrop.pointerX = point.x;
        profileCrop.pointerY = point.y;
        clampProfileCrop();
        drawProfileCrop();
    });
    const stopProfileCropDrag = () => {
        profileCrop.dragging = false;
        profileCropCanvas.classList.remove('is-dragging');
    };
    profileCropCanvas.addEventListener('pointerup', stopProfileCropDrag);
    profileCropCanvas.addEventListener('pointercancel', stopProfileCropDrag);
    profileCropCanvas.addEventListener('lostpointercapture', stopProfileCropDrag);
}

const profileCropZoom = document.getElementById('profileCropZoom');
if (profileCropZoom) {
    profileCropZoom.addEventListener('input', () => {
        if (!profileCrop.image) return;
        const nextZoom = Number(profileCropZoom.value);
        const factor = nextZoom / profileCrop.zoom;
        const canvas = document.getElementById('profileCropCanvas');
        const centerX = canvas.width / 2;
        const centerY = canvas.height / 2;
        profileCrop.x = centerX + (profileCrop.x - centerX) * factor;
        profileCrop.y = centerY + (profileCrop.y - centerY) * factor;
        profileCrop.width *= factor;
        profileCrop.height *= factor;
        profileCrop.zoom = nextZoom;
        clampProfileCrop();
        drawProfileCrop();
    });
}

function closeProfileCrop() {
    const overlay = document.getElementById('profileCropOverlay');
    if (overlay) {
        overlay.classList.remove('active');
        overlay.setAttribute('aria-hidden', 'true');
    }
    const input = document.getElementById('profilePicInput');
    if (input) input.value = '';
    profileCrop.image = null;
    releaseProfileCropImage();
}

function releaseProfileCropImage() {
    if (profileCrop.objectUrl) {
        URL.revokeObjectURL(profileCrop.objectUrl);
        profileCrop.objectUrl = null;
    }
}

async function applyProfileCrop() {
    if (!profileCrop.image) return;
    const notice = document.getElementById('uploadNotice');
    const button = document.getElementById('profileCropApply');
    button.disabled = true;
    button.textContent = 'Saving...';
    notice.style.color = '#2dd4bf';
    notice.textContent = 'Uploading picture...';

    try {
        const canvas = document.getElementById('profileCropCanvas');
        const blob = await new Promise((resolve, reject) => {
            canvas.toBlob(result => result ? resolve(result) : reject(new Error('Could not prepare the cropped image.')), 'image/jpeg', 0.9);
        });
        const formData = new FormData();
        formData.append('profile_pic', blob, 'profile-photo.jpg');
        const response = await fetch('upload_avatar.php', { method: 'POST', body: formData });
        const data = await response.json();
        if (!data.success) throw new Error(data.error || 'Upload failed.');

        const container = document.getElementById('profilePicContainer');
        container.innerHTML = `<img src="${data.url}" id="profileImgEl" alt="Profile Picture">`;
        notice.style.color = '#2e9e5b';
        notice.textContent = 'Profile photo updated.';
        closeProfileCrop();
        setTimeout(() => { notice.textContent = ''; }, 3500);
    } catch (error) {
        notice.style.color = '#ef4444';
        notice.textContent = error.message || 'Network error uploading file.';
    } finally {
        button.disabled = false;
        button.textContent = 'Use Photo';
    }
}

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && document.getElementById('profileCropOverlay')?.classList.contains('active')) {
        closeProfileCrop();
    }
});

const profileCropOverlay = document.getElementById('profileCropOverlay');
if (profileCropOverlay) {
    profileCropOverlay.addEventListener('click', event => {
        if (event.target === profileCropOverlay) closeProfileCrop();
    });
}</script>

</body>
</html>

