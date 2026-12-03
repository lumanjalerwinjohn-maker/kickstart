<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';
require_once file_exists(__DIR__ . '/../backend/tier_helper.php') ? __DIR__ . '/../backend/tier_helper.php' : __DIR__ . '/tier_helper.php';

$user = requireAuth($conn);

// Verify role - only admins can access admin panel
if ($user['role'] !== 'admin') {
    header("Location: " . ($user['role'] === 'coach' ? 'coach.php' : 'index.php'));
    exit();
}

$adminId = (int)$user['id'];
$notice = '';
$errorNotice = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['admin_action'] ?? '';

    // 1. ADD NEW USER (Player, Coach, or Admin)
    if ($action === 'add_user' && $conn) {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'player';
        $position = trim($_POST['position'] ?? 'Midfielder');

        if (!in_array($role, ['player', 'coach', 'admin'], true)) {
            $role = 'player';
        }

        if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
            $errorNotice = 'Please fill in all required fields (Full Name, Username, Email, Password).';
        } else {
            // Check username or email uniqueness
            $checkStmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $checkStmt->bind_param("ss", $username, $email);
            $checkStmt->execute();
            if ($checkStmt->get_result()->fetch_assoc()) {
                $errorNotice = 'Username or Email is already registered in Kickstart.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $avatar = strtoupper(substr($fullName, 0, 1));
                if ($role === 'admin') {
                    $level = 'Head Administrator';
                    $tier = 'Pro';
                    $xp = 0;
                } elseif ($role === 'coach') {
                    $level = 'UEFA Certified Coach';
                    $tier = 'Pro';
                    $xp = 0;
                } else {
                    $level = 'Level 1: First Touches';
                    $tier = 'Easy';
                    $xp = 450;
                }

                $insStmt = $conn->prepare("INSERT INTO users (full_name, username, email, password, position, avatar, role, level_name, xp, streak_days, unlocked_tier, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, NOW())");
                if ($insStmt) {
                    $insStmt->bind_param("ssssssssis", $fullName, $username, $email, $hashed, $position, $avatar, $role, $level, $xp, $tier);
                    if ($insStmt->execute()) {
                        $notice = "Successfully added new {$role}: " . htmlspecialchars($fullName) . " (@" . htmlspecialchars($username) . ")!";
                    } else {
                        $errorNotice = "Database error adding user: " . $conn->error;
                    }
                    $insStmt->close();
                }
            }
            $checkStmt->close();
        }
    }

    // 2. UPDATE USER ROLE
    elseif ($action === 'update_role' && $conn) {
        $targetId = (int)$_POST['target_user_id'];
        $newRole = $_POST['new_role'] ?? '';

        if (in_array($newRole, ['player', 'coach', 'admin'], true) && $targetId > 0) {
            // Protect current admin from locking out the system
            if ($targetId === $adminId && $newRole !== 'admin') {
                $admCheck = $conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND id != $adminId")->fetch_row();
                if ((int)($admCheck[0] ?? 0) === 0) {
                    $errorNotice = 'Cannot remove administrator role from yourself because you are the only administrator!';
                }
            }

            if (empty($errorNotice)) {
                $stmtR = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
                if ($stmtR) {
                    $stmtR->bind_param("si", $newRole, $targetId);
                    if ($stmtR->execute()) {
                        $notice = "User role successfully changed to " . ucfirst($newRole) . "!";
                    }
                    $stmtR->close();
                }
            }
        }
    }

    // 3. RESET USER PASSWORD
    elseif ($action === 'reset_password' && $conn) {
        $targetId = (int)$_POST['target_user_id'];
        $newPass = $_POST['new_password'] ?? '';

        if ($targetId > 0 && strlen($newPass) >= 6) {
            $hashed = password_hash($newPass, PASSWORD_DEFAULT);
            $stmtP = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmtP) {
                $stmtP->bind_param("si", $hashed, $targetId);
                if ($stmtP->execute()) {
                    $notice = "Password reset successfully for user ID #{$targetId}!";
                }
                $stmtP->close();
            }
        } else {
            $errorNotice = "New password must be at least 6 characters long.";
        }
    }

    // 4. DELETE USER
    elseif ($action === 'delete_user' && $conn) {
        $targetId = (int)$_POST['target_user_id'];
        if ($targetId === $adminId) {
            $errorNotice = "You cannot delete your own active administrator account!";
        } elseif ($targetId > 0) {
            // Remove associated progress and requests
            @$conn->query("DELETE FROM progress WHERE user_id = $targetId");
            @$conn->query("DELETE FROM level_requests WHERE user_id = $targetId");
            @$conn->query("DELETE FROM messages WHERE sender_id = $targetId OR receiver_id = $targetId");
            $delStmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            if ($delStmt) {
                $delStmt->bind_param("i", $targetId);
                if ($delStmt->execute()) {
                    $notice = "User ID #{$targetId} and all associated academy records deleted.";
                }
                $delStmt->close();
            }
        }
    }

    // 5. UPDATE TIER & XP
    elseif ($action === 'update_tier' && $conn) {
        $targetId = (int)$_POST['target_user_id'];
        $tier = trim($_POST['unlocked_tier'] ?? 'Easy');
        $level = trim($_POST['level_name'] ?? 'Level 1: First Touches');
        $xp = (int)($_POST['xp'] ?? 0);

        if ($targetId > 0) {
            $stmtT = $conn->prepare("UPDATE users SET unlocked_tier = ?, level_name = ?, xp = ? WHERE id = ?");
            if ($stmtT) {
                $stmtT->bind_param("ssii", $tier, $level, $xp, $targetId);
                if ($stmtT->execute()) {
                    $notice = "User tier & XP updated successfully!";
                }
                $stmtT->close();
            }
        }
    }
}

// Fetch System Statistics
$totalUsers = 0;
$totalPlayers = 0;
$totalCoaches = 0;
$totalAdmins = 0;
$pendingRequests = 0;
$usersList = [];

if ($conn) {
    $statRes = $conn->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN role = 'player' THEN 1 ELSE 0 END) as players,
        SUM(CASE WHEN role = 'coach' THEN 1 ELSE 0 END) as coaches,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins
        FROM users")->fetch_assoc();

    if ($statRes) {
        $totalUsers = (int)$statRes['total'];
        $totalPlayers = (int)$statRes['players'];
        $totalCoaches = (int)$statRes['coaches'];
        $totalAdmins = (int)$statRes['admins'];
    }

    $reqRes = $conn->query("SELECT COUNT(*) FROM level_requests WHERE status = 'pending'")->fetch_row();
    if ($reqRes) {
        $pendingRequests = (int)$reqRes[0];
    }

    // Fetch all users
    $uRes = $conn->query("
        SELECT u.*,
               (SELECT COUNT(*) FROM progress WHERE user_id = u.id) as lessons_completed
        FROM users u
        ORDER BY FIELD(u.role, 'admin', 'coach', 'player'), u.id ASC
    ");
    if ($uRes) {
        while ($r = $uRes->fetch_assoc()) {
            $usersList[] = $r;
        }
    }
}

$activeNav = 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academy Admin Portal — Kickstart</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="responsive.css">
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="apple-touch-icon" href="images/logo.svg">
    <style>
        .admin-main {
            flex: 1;
            margin-left: var(--sidebar-w);
            padding: 32px;
            max-width: calc(100vw - var(--sidebar-w));
            box-sizing: border-box;
        }
        @media (max-width: 900px) {
            .admin-main {
                margin-left: 0;
                padding: 16px;
                max-width: 100vw;
            }
        }
        .admin-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            gap: 16px;
            flex-wrap: wrap;
        }
        .admin-brand-chip {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(45, 12, 28, 0.75);
            border: 1px solid rgba(243, 178, 51, 0.3);
            padding: 8px 18px;
            border-radius: 40px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .admin-hero-card {
            background: radial-gradient(circle at top right, rgba(243, 178, 51, 0.18), transparent 70%),
                        linear-gradient(135deg, rgba(69, 12, 33, 0.88), rgba(26, 8, 18, 0.94));
            border: 1px solid rgba(243, 178, 51, 0.32);
            border-radius: 20px;
            padding: 28px 32px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.4);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 32px;
        }
        .stat-card {
            background: rgba(32, 12, 24, 0.78);
            border: 1px solid rgba(243, 178, 51, 0.2);
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.3);
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .stat-card-num {
            font-size: 32px;
            font-weight: 900;
            font-family: 'Outfit', sans-serif;
            color: #fff;
            line-height: 1;
        }
        .stat-card-label {
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: var(--gold);
        }
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 14px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .role-badge-admin {
            background: rgba(243, 178, 51, 0.2);
            border: 1px solid #f3b233;
            color: #fbbf24;
        }
        .role-badge-coach {
            background: rgba(13, 148, 136, 0.2);
            border: 1px solid #2dd4bf;
            color: #2dd4bf;
        }
        .role-badge-player {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #fff;
        }
        .user-table-wrap {
            background: rgba(26, 10, 20, 0.82);
            border: 1px solid rgba(243, 178, 51, 0.25);
            border-radius: 18px;
            overflow-x: auto;
            box-shadow: 0 8px 28px rgba(0,0,0,0.4);
            margin-bottom: 36px;
        }
        .user-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            min-width: 800px;
        }
        .user-table th {
            padding: 16px 20px;
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--gold);
            border-bottom: 1px solid rgba(243, 178, 51, 0.2);
            background: rgba(45, 12, 28, 0.6);
        }
        .user-table td {
            padding: 16px 20px;
            font-size: 13.5px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            vertical-align: middle;
        }
        .user-table tr:hover td {
            background: rgba(243, 178, 51, 0.04);
        }
        .user-avatar-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: rgba(243, 178, 51, 0.16);
            border: 2px solid var(--gold);
            color: var(--gold);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 15px;
            overflow: hidden;
            flex-shrink: 0;
        }
        .btn-gold {
            background: linear-gradient(90deg, #f3b233, #fbbf24);
            color: #0c0409;
            font-weight: 800;
            font-size: 13px;
            border: none;
            border-radius: 10px;
            padding: 9px 18px;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(243, 178, 51, 0.35);
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(243, 178, 51, 0.5);
        }
        .btn-ghost-sm {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #fff;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-ghost-sm:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.3);
        }
        .btn-danger-sm {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-danger-sm:hover {
            background: rgba(239, 68, 68, 0.3);
            color: #fff;
        }
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(10, 4, 8, 0.85);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            padding: 20px;
        }
        .modal-box {
            background: linear-gradient(145deg, rgba(69, 12, 33, 0.95), rgba(26, 8, 18, 0.98));
            border: 1px solid rgba(243, 178, 51, 0.4);
            border-radius: 20px;
            width: 100%;
            max-width: 520px;
            padding: 28px;
            box-shadow: 0 16px 40px rgba(0,0,0,0.6);
            position: relative;
        }
        .form-row {
            margin-bottom: 14px;
        }
        .form-row label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: var(--gold);
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .form-input {
            width: 100%;
            padding: 11px 14px;
            background: rgba(15, 5, 11, 0.85);
            border: 1px solid rgba(243, 178, 51, 0.3);
            border-radius: 10px;
            color: #fff;
            font-size: 14px;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .form-input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 10px rgba(243, 178, 51, 0.25);
        }
        .filter-pill {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #fff;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-pill.active {
            background: var(--gold);
            color: #0c0409;
            border-color: var(--gold);
        }
    </style>
</head>
<body>

<div class="app">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="admin-main">

        <!-- Topbar -->
        <div class="admin-topbar">
            <div>
                <span style="font-size:12px;font-weight:800;letter-spacing:1.5px;color:var(--gold);text-transform:uppercase;">
                    Kickstart &bull; Administrator Command
                </span>
                <h1 style="font-size:26px;font-weight:900;font-family:'Outfit',sans-serif;margin-top:4px;">
                    Admin Portal &amp; User Directory
                </h1>
            </div>

            <div class="admin-brand-chip">
                <img src="images/logo.svg" alt="Kickstart Logo" style="width:28px;height:28px;border-radius:8px;object-fit:contain;">
                <div style="font-size:13px;font-weight:700;">
                    <?= htmlspecialchars($user['full_name'] ?? 'Administrator') ?>
                    <span class="role-badge role-badge-admin" style="margin-left:6px;font-size:9.5px;padding:2px 7px;">🛡️ ADMIN</span>
                </div>
            </div>
        </div>

        <!-- Alert Notifications -->
        <?php if (!empty($notice)): ?>
            <div style="background:rgba(243,178,51,0.15);border:1px solid var(--gold);color:#fef08a;padding:14px 20px;border-radius:12px;font-weight:700;margin-bottom:24px;display:flex;align-items:center;gap:10px;">
                <span>✅</span>
                <span><?= $notice ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorNotice)): ?>
            <div style="background:rgba(239,68,68,0.18);border:1px solid #ef4444;color:#fca5a5;padding:14px 20px;border-radius:12px;font-weight:700;margin-bottom:24px;display:flex;align-items:center;gap:10px;">
                <span>⚠️</span>
                <span><?= $errorNotice ?></span>
            </div>
        <?php endif; ?>

        <!-- Hero Card -->
        <div class="admin-hero-card">
            <div>
                <span style="font-size:11.5px;font-weight:800;letter-spacing:1.5px;color:var(--gold);text-transform:uppercase;">
                    ADMINISTRATION CONTROL
                </span>
                <h2 style="font-size:24px;font-weight:900;font-family:'Outfit',sans-serif;margin:4px 0 8px;">
                    Manage Kickstart Academy Accounts &amp; Roles
                </h2>
                <p style="color:rgba(255,255,255,0.78);font-size:14px;max-width:620px;line-height:1.5;">
                    Add new administrators, coaches, or players. Manage roles, assign training levels, unlock difficulty tiers, or reset passwords instantly.
                </p>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap;">
                <button type="button" class="btn-gold" onclick="openAddModal()">
                    <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4"/></svg>
                    <span>+ Add Member / Admin</span>
                </button>
                <a href="coach.php" class="btn-ghost-sm" style="display:flex;align-items:center;gap:6px;padding:9px 16px;font-size:13px;text-decoration:none;">
                    <span>View Coach Roster &rarr;</span>
                </a>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-card-label">Total Accounts</span>
                <div class="stat-card-num"><?= $totalUsers ?></div>
                <span style="font-size:12px;color:rgba(255,255,255,0.6);">Registered academy members</span>
            </div>
            <div class="stat-card" style="border-color:rgba(45,212,191,0.3);">
                <span class="stat-card-label" style="color:#2dd4bf;">Academy Players</span>
                <div class="stat-card-num" style="color:#2dd4bf;"><?= $totalPlayers ?></div>
                <span style="font-size:12px;color:rgba(255,255,255,0.6);">Enrolled ballers in drills</span>
            </div>
            <div class="stat-card" style="border-color:rgba(243,178,51,0.3);">
                <span class="stat-card-label">Academy Coaches</span>
                <div class="stat-card-num" style="color:var(--gold);"><?= $totalCoaches ?></div>
                <span style="font-size:12px;color:rgba(255,255,255,0.6);">Staff &amp; certified trainers</span>
            </div>
            <div class="stat-card" style="border-color:rgba(243,178,51,0.5);background:rgba(45,12,28,0.75);">
                <span class="stat-card-label">Administrators</span>
                <div class="stat-card-num" style="color:#fbbf24;"><?= $totalAdmins ?></div>
                <span style="font-size:12px;color:rgba(255,255,255,0.6);">Head academy managers</span>
            </div>
            <div class="stat-card" style="border-color:rgba(239,68,68,0.3);">
                <span class="stat-card-label" style="color:#f87171;">Pending Assessments</span>
                <div class="stat-card-num" style="color:#f87171;"><?= $pendingRequests ?></div>
                <span style="font-size:12px;color:rgba(255,255,255,0.6);">Awaiting tier unlock</span>
            </div>
        </div>

        <!-- Directory Header with Search & Filters -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;gap:14px;flex-wrap:wrap;">
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button type="button" class="filter-pill active" onclick="filterRole('all', this)">All (<?= count($usersList) ?>)</button>
                <button type="button" class="filter-pill" onclick="filterRole('admin', this)">Admins (<?= $totalAdmins ?>)</button>
                <button type="button" class="filter-pill" onclick="filterRole('coach', this)">Coaches (<?= $totalCoaches ?>)</button>
                <button type="button" class="filter-pill" onclick="filterRole('player', this)">Players (<?= $totalPlayers ?>)</button>
            </div>
            <div>
                <input type="text" id="userSearchInput" onkeyup="searchUsers()" placeholder="Search by name, email or @username..." style="padding:8px 14px;background:rgba(15,5,11,0.85);border:1px solid rgba(243,178,51,0.3);border-radius:10px;color:#fff;font-size:13px;width:260px;outline:none;">
            </div>
        </div>

        <!-- Users Table -->
        <div class="user-table-wrap">
            <table class="user-table" id="usersTable">
                <thead>
                    <tr>
                        <th>User / Account</th>
                        <th>Role</th>
                        <th>Position / Level</th>
                        <th>Tier &amp; Progress</th>
                        <th>XP</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($usersList)): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:32px;color:rgba(255,255,255,0.5);">No users found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($usersList as $u): ?>
                            <?php 
                                $uRole = $u['role'] ?? 'player';
                                $uTier = $u['unlocked_tier'] ?? 'Easy';
                        $uAvatar = !empty($u['avatar']) ? $u['avatar'] : strtoupper(substr($u['full_name'] ?? 'U', 0, 1));
                        $rawPic = trim((string)($u['profile_picture'] ?? ''));
                        $picSrc = '';
                        if ($rawPic !== '') {
                            if (preg_match('#^https?://#i', $rawPic)) {
                                $picSrc = $rawPic;
                            } elseif (!function_exists('kickstartHasUpload') || kickstartHasUpload($rawPic)) {
                                $picSrc = preg_match('#^uploads/#i', $rawPic) ? $rawPic : ('uploads/' . ltrim($rawPic, '/'));
                            }
                        }
                        $hasPic = ($picSrc !== '');
                            ?>
                            <tr class="user-row" data-role="<?= htmlspecialchars($uRole) ?>" data-search="<?= strtolower(htmlspecialchars($u['full_name'] . ' ' . $u['username'] . ' ' . $u['email'])) ?>">
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <div class="user-avatar-circle" style="overflow:hidden;">
                                            <?php if ($hasPic): ?>
                                                <img src="<?= htmlspecialchars($picSrc) ?>" alt="<?= htmlspecialchars($uAvatar) ?>" style="width:100%;height:100%;object-fit:cover;" onerror="this.style.display='none';if(this.nextElementSibling)this.nextElementSibling.style.display='flex';">
                                                <span style="display:none;width:100%;height:100%;align-items:center;justify-content:center;"><?= htmlspecialchars($uAvatar) ?></span>
                                            <?php else: ?>
                                                <?= htmlspecialchars($uAvatar) ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:800;color:#fff;font-size:14px;display:flex;align-items:center;gap:6px;">
                                                <?= htmlspecialchars($u['full_name']) ?>
                                                <?php if ((int)$u['id'] === $adminId): ?>
                                                    <span style="font-size:10px;background:rgba(243,178,51,0.25);color:var(--gold);padding:1px 6px;border-radius:6px;">YOU</span>
                                                <?php endif; ?>
                                            </div>
                                            <div style="font-size:12px;color:rgba(255,255,255,0.55);">
                                                @<?= htmlspecialchars($u['username']) ?> &bull; <?= htmlspecialchars($u['email']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($uRole === 'admin'): ?>
                                        <span class="role-badge role-badge-admin">🛡️ Administrator</span>
                                    <?php elseif ($uRole === 'coach'): ?>
                                        <span class="role-badge role-badge-coach">📋 Coach</span>
                                    <?php else: ?>
                                        <span class="role-badge role-badge-player">⚽ Player</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div style="font-weight:700;color:var(--text);font-size:13px;">
                                        <?= htmlspecialchars($u['position'] ?? 'Player') ?>
                                    </div>
                                    <div style="font-size:11.5px;color:var(--gold);">
                                        <?= htmlspecialchars($u['level_name'] ?? 'Level 1: First Touches') ?>
                                    </div>
                                </td>

                                <td>
                                    <?php if ($uRole === 'player'): ?>
                                        <span style="font-weight:800;color:var(--gold);font-size:12px;background:rgba(243,178,51,0.14);border:1px solid rgba(243,178,51,0.3);padding:2px 8px;border-radius:10px;">
                                            <?= htmlspecialchars($uTier) ?> Tier
                                        </span>
                                        <div style="font-size:11px;color:rgba(255,255,255,0.5);margin-top:3px;">
                                            <?= (int)($u['lessons_completed'] ?? 0) ?> lessons done
                                        </div>
                                    <?php else: ?>
                                        <span style="font-size:12px;color:rgba(255,255,255,0.5);">N/A (Staff)</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span style="font-weight:800;color:#fff;">⭐ <?= (int)($u['xp'] ?? 0) ?></span>
                                </td>

                                <td>
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <!-- Change Role Dropdown Form -->
                                        <form method="POST" style="margin:0;">
                                            <input type="hidden" name="admin_action" value="update_role">
                                            <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                            <select name="new_role" onchange="this.form.submit()" style="background:rgba(15,5,11,0.85);border:1px solid rgba(243,178,51,0.3);color:var(--gold);font-size:11.5px;font-weight:700;padding:5px 8px;border-radius:8px;outline:none;cursor:pointer;">
                                                <option value="player" <?= $uRole === 'player' ? 'selected' : '' ?>>Player</option>
                                                <option value="coach" <?= $uRole === 'coach' ? 'selected' : '' ?>>Coach</option>
                                                <option value="admin" <?= $uRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                        </form>

                                        <!-- Reset Password Button -->
                                        <button type="button" class="btn-ghost-sm" onclick="openResetModal(<?= (int)$u['id'] ?>, '<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>')">
                                            🔑 Reset
                                        </button>

                                        <!-- Delete User Form -->
                                        <?php if ((int)$u['id'] !== $adminId): ?>
                                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete user @<?= htmlspecialchars($u['username'], ENT_QUOTES) ?>? All associated data will be removed.');" style="margin:0;">
                                                <input type="hidden" name="admin_action" value="delete_user">
                                                <input type="hidden" name="target_user_id" value="<?= (int)$u['id'] ?>">
                                                <button type="submit" class="btn-danger-sm">🗑️</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

<!-- Modal 1: Add User / Admin -->
<div class="modal-overlay" id="addUserModal" onclick="closeOnBackdrop(event, this)">
    <div class="modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
            <h3 style="font-size:18px;font-weight:900;font-family:'Outfit',sans-serif;color:var(--gold);">
                + Add Academy Member / Admin
            </h3>
            <button type="button" onclick="closeModal('addUserModal')" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer;">&times;</button>
        </div>

        <form method="POST">
            <input type="hidden" name="admin_action" value="add_user">

            <div class="form-row">
                <label>Account Role *</label>
                <select name="role" class="form-input" required>
                    <option value="admin">🛡️ Administrator (Academy Admin)</option>
                    <option value="coach">📋 Coach / Trainer</option>
                    <option value="player" selected>⚽ Player (Baller)</option>
                </select>
            </div>

            <div class="form-row">
                <label>Full Name *</label>
                <input type="text" name="full_name" class="form-input" placeholder="e.g. Edgyl Lumanjal" required>
            </div>

            <div class="form-row">
                <label>Username *</label>
                <input type="text" name="username" class="form-input" placeholder="e.g. edgyl_admin" required>
            </div>

            <div class="form-row">
                <label>Email Address *</label>
                <input type="email" name="email" class="form-input" placeholder="e.g. admin@msubuug.edu.ph" required>
            </div>

            <div class="form-row">
                <label>Password * (Minimum 6 characters)</label>
                <input type="password" name="password" class="form-input" placeholder="Temporary password" minlength="6" required>
            </div>

            <div class="form-row">
                <label>Position / Specialization</label>
                <input type="text" name="position" class="form-input" placeholder="e.g. Head Administrator, Coach, Midfielder">
            </div>

            <div style="display:flex;gap:12px;margin-top:20px;justify-content:flex-end;">
                <button type="button" class="btn-ghost-sm" onclick="closeModal('addUserModal')">Cancel</button>
                <button type="submit" class="btn-gold">Create Account</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Reset Password -->
<div class="modal-overlay" id="resetModal" onclick="closeOnBackdrop(event, this)">
    <div class="modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px;">
            <h3 style="font-size:18px;font-weight:900;font-family:'Outfit',sans-serif;color:var(--gold);">
                🔑 Reset User Password
            </h3>
            <button type="button" onclick="closeModal('resetModal')" style="background:none;border:none;color:#fff;font-size:22px;cursor:pointer;">&times;</button>
        </div>

        <form method="POST">
            <input type="hidden" name="admin_action" value="reset_password">
            <input type="hidden" name="target_user_id" id="resetUserId" value="">

            <p style="font-size:13px;color:rgba(255,255,255,0.7);margin-bottom:14px;">
                Resetting password for user: <strong id="resetTargetUsername" style="color:var(--gold);"></strong>
            </p>

            <div class="form-row">
                <label>New Password * (Min 6 characters)</label>
                <input type="password" name="new_password" class="form-input" placeholder="Enter new password" minlength="6" required>
            </div>

            <div style="display:flex;gap:12px;margin-top:20px;justify-content:flex-end;">
                <button type="button" class="btn-ghost-sm" onclick="closeModal('resetModal')">Cancel</button>
                <button type="submit" class="btn-gold">Confirm Password Reset</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('addUserModal').style.display = 'flex';
}
function openResetModal(id, username) {
    document.getElementById('resetUserId').value = id;
    document.getElementById('resetTargetUsername').textContent = '@' + username;
    document.getElementById('resetModal').style.display = 'flex';
}
function closeModal(id) {
    document.getElementById(id).style.display = 'none';
}
function closeOnBackdrop(event, el) {
    if (event.target === el) {
        el.style.display = 'none';
    }
}
function filterRole(role, btn) {
    document.querySelectorAll('.filter-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const rows = document.querySelectorAll('.user-row');
    rows.forEach(r => {
        if (role === 'all' || r.getAttribute('data-role') === role) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}
function searchUsers() {
    const q = document.getElementById('userSearchInput').value.toLowerCase().trim();
    const rows = document.querySelectorAll('.user-row');
    rows.forEach(r => {
        const text = r.getAttribute('data-search') || '';
        if (text.includes(q)) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}
</script>

</body>
</html>
