<?php
/**
 * Kickstart - Shared Sidebar Partial
 * Usage:
 *   $activeNav = 'dashboard'; // dashboard|lessons|drills|pitch|progress|profile|coach|requests
 *   include __DIR__ . '/sidebar.php';
 */
if (!isset($activeNav)) {
    $activeNav = '';
}

$currentUserRole = $_SESSION['role'] ?? ($user['role'] ?? 'player');
$isAdminRole = ($currentUserRole === 'admin');
$isCoachRole = in_array($currentUserRole, ['coach', 'admin'], true);

$sbFullName = $_SESSION['full_name'] ?? ($user['full_name'] ?? 'Alex Morgan');
if ($isAdminRole) {
    $sbSubtitle = 'Academy Administrator • staff';
} elseif ($isCoachRole) {
    $sbSubtitle = 'Academy Coach • staff';
} else {
    $sbSubtitle = 'Rising player';
}
$nameParts = explode(' ', trim($sbFullName));
$sbInitials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[1] ?? '', 0, 1));
if (empty($sbInitials)) $sbInitials = 'AM';

// Pending requests count for coach
$pendingReqCount = 0;
if ($isCoachRole && isset($conn)) {
    $cRes = $conn->query("SELECT COUNT(*) as cnt FROM level_requests WHERE status = 'pending'");
    if ($cRes) {
        $pendingReqCount = (int)$cRes->fetch_assoc()['cnt'];
    }
}

// Unread messages count for current user
$unreadMsgCount = 0;
$currentUserId = (int)($_SESSION['user_id'] ?? ($user['id'] ?? 0));
if ($currentUserId > 0 && isset($conn)) {
    $uRes = $conn->query("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = $currentUserId AND is_read = 0");
    if ($uRes) {
        $unreadMsgCount = (int)$uRes->fetch_assoc()['cnt'];
    }
}
?>

<!-- Mobile Sidebar Hamburger Toggle -->
<button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation menu" aria-expanded="false">&#9776;</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Sidebar Navigation -->
<aside class="sidebar" id="sidebar" aria-label="Kickstart Sidebar Navigation">

    <div class="brand">
        <a href="<?= $isAdminRole ? 'admin.php' : ($isCoachRole ? 'coach.php' : 'index.php') ?>" style="display:flex;align-items:center;gap:11px;text-decoration:none;color:inherit;">
            <img src="images/logo.svg" alt="Kickstart Logo" style="width:40px;height:40px;border-radius:10px;object-fit:contain;flex-shrink:0;">
            <div style="display:flex;flex-direction:column;line-height:1.15;">
                <span style="font-family:'Outfit',sans-serif;font-weight:900;letter-spacing:-0.2px;font-size:18px;color:#fff;">
                    Kick<span style="color:#f3b233;">start</span>
                </span>
                <span style="font-size:10px;font-weight:800;letter-spacing:1.2px;color:#2dd4bf;text-transform:uppercase;">Football Academy</span>
            </div>
        </a>
    </div>

    <nav class="navigation" style="gap:4px;">

        <?php if ($isAdminRole): ?>
            <!-- ══════ ADMIN NAVIGATION ══════ -->
            <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:#f3b233;text-transform:uppercase;padding:12px 14px 6px;">
                WORKSPACE
            </div>

            <a href="admin.php" class="nav-link <?= ($activeNav === 'admin') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2L3 7v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-9-5z"/><circle cx="12" cy="11" r="2.5"/><path d="M8 17c0-1.8 1.8-2.8 4-2.8s4 1 4 2.8"/></svg>
                </span>
                <span>Admin Portal</span>
            </a>

            <div style="font-size:10.5px;font-weight:800;letter-spacing:1.1px;color:rgba(255,255,255,0.42);text-transform:uppercase;padding:14px 14px 6px;">
                COACHING &amp; ROSTER
            </div>

            <a href="coach.php" class="nav-link <?= ($activeNav === 'coach' || $activeNav === 'players') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                </span>
                <span>Players &amp; Progress</span>
            </a>

            <a href="coach.php#pending-requests-section" class="nav-link <?= ($activeNav === 'requests') ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                    </span>
                    <span>Player Requests</span>
                </div>
                <?php if ($pendingReqCount > 0): ?>
                    <span data-pending-req-badge style="background:#ef4444;color:#fff;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $pendingReqCount ?>
                    </span>
                <?php else: ?>
                    <span data-pending-req-badge style="display:none;background:#ef4444;color:#fff;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">0</span>
                <?php endif; ?>
            </a>

            <button type="button" class="nav-link" id="ksNotifSidebarBtnAdmin" onclick="window.ksToggleNotifDrawer && window.ksToggleNotifDrawer()" style="width:100%;background:none;border:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;text-align:left;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                    </span>
                    <span>Notifications</span>
                </div>
                <span data-notif-unread-badge style="display:none;background:#f3b233;color:#1a060e;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">0</span>
            </button>

            <a href="coach.php#activity-proof-review-section" class="nav-link">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                </span>
                <span>Video Reviews</span>
            </a>

            <a href="pitch.php" class="nav-link <?= ($activeNav === 'pitch') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="12" x2="21" y2="12"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <span>Pitch &amp; Tactics</span>
            </a>

            <a href="leaderboard.php" class="nav-link <?= ($activeNav === 'leaderboard') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M6 9H4a2 2 0 01-2-2V5a2 2 0 012-2h2M18 9h2a2 2 0 002-2V5a2 2 0 00-2-2h-2M4 22h16M10 14.66V17c0 .55-.45 1-1 1H7c-.55 0-1-.45-1-1v-2.34M18 14.66V17c0 .55-.45 1-1 1h-2c-.55 0-1-.45-1-1v-2.34M10 22v-5M14 22v-5M6 4h12v7a6 6 0 01-12 0V4z"/></svg>
                </span>
                <span>Leaderboard</span>
            </a>

            <a href="certificate.php" class="nav-link <?= ($activeNav === 'certificate') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                </span>
                <span>Certificates</span>
            </a>

            <div style="font-size:10.5px;font-weight:800;letter-spacing:1.1px;color:rgba(255,255,255,0.42);text-transform:uppercase;padding:14px 14px 6px;">
                ACADEMY GUIDE
            </div>

            <a href="rules.php" class="nav-link <?= ($activeNav === 'rules') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </span>
                <span>Rules (11 &amp; 7v7)</span>
            </a>

            <a href="equipment.php" class="nav-link <?= ($activeNav === 'equipment') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M20.38 3.46L16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.23l.58 3.5a9 9 0 007.82 7.74L12 22l1.32-5.07a9 9 0 007.82-7.74l.58-3.5a2 2 0 00-1.34-2.23z"/></svg>
                </span>
                <span>Equipment &amp; Gear</span>
            </a>

        <?php elseif ($isCoachRole): ?>
            <!-- ══════ COACH NAVIGATION ══════ -->
            <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:#2dd4bf;text-transform:uppercase;padding:12px 14px 6px;">
                WORKSPACE
            </div>

            <a href="coach.php" class="nav-link <?= ($activeNav === 'coach' || $activeNav === 'players') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                </span>
                <span>Players &amp; Progress</span>
            </a>

            <a href="coach.php#pending-requests-section" class="nav-link <?= ($activeNav === 'requests') ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
                    </span>
                    <span>Player Requests</span>
                </div>
                <?php if ($pendingReqCount > 0): ?>
                    <span data-pending-req-badge style="background:#ef4444;color:#fff;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $pendingReqCount ?>
                    </span>
                <?php else: ?>
                    <span data-pending-req-badge style="display:none;background:#ef4444;color:#fff;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">0</span>
                <?php endif; ?>
            </a>

            <button type="button" class="nav-link" id="ksNotifSidebarBtnAdmin" onclick="window.ksToggleNotifDrawer && window.ksToggleNotifDrawer()" style="width:100%;background:none;border:none;cursor:pointer;display:flex;align-items:center;justify-content:space-between;text-align:left;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
                    </span>
                    <span>Notifications</span>
                </div>
                <span data-notif-unread-badge style="display:none;background:#f3b233;color:#1a060e;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">0</span>
            </button>

            <a href="coach.php#activity-proof-review-section" class="nav-link">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                </span>
                <span>Video Reviews</span>
            </a>

            <a href="pitch.php" class="nav-link <?= ($activeNav === 'pitch') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="12" x2="21" y2="12"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <span>Pitch &amp; Tactics</span>
            </a>

            <a href="leaderboard.php" class="nav-link <?= ($activeNav === 'leaderboard') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M6 9H4a2 2 0 01-2-2V5a2 2 0 012-2h2M18 9h2a2 2 0 002-2V5a2 2 0 00-2-2h-2M4 22h16M10 14.66V17c0 .55-.45 1-1 1H7c-.55 0-1-.45-1-1v-2.34M18 14.66V17c0 .55-.45 1-1 1h-2c-.55 0-1-.45-1-1v-2.34M10 22v-5M14 22v-5M6 4h12v7a6 6 0 01-12 0V4z"/></svg>
                </span>
                <span>Leaderboard</span>
            </a>

            <a href="certificate.php" class="nav-link <?= ($activeNav === 'certificate') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                </span>
                <span>Certificates</span>
            </a>

            <div style="font-size:10.5px;font-weight:800;letter-spacing:1.1px;color:rgba(255,255,255,0.42);text-transform:uppercase;padding:14px 14px 6px;">
                ACADEMY GUIDE
            </div>

            <a href="rules.php" class="nav-link <?= ($activeNav === 'rules') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </span>
                <span>Rules (11 &amp; 7v7)</span>
            </a>

            <a href="equipment.php" class="nav-link <?= ($activeNav === 'equipment') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M20.38 3.46L16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.23l.58 3.5a9 9 0 007.82 7.74L12 22l1.32-5.07a9 9 0 007.82-7.74l.58-3.5a2 2 0 00-1.34-2.23z"/></svg>
                </span>
                <span>Equipment &amp; Gear</span>
            </a>

        <?php else: ?>
            <!-- ══════ PLAYER NAVIGATION ══════ -->
            <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:#f3b233;text-transform:uppercase;padding:12px 14px 6px;">
                WORKSPACE
            </div>

            <a href="index.php" class="nav-link <?= in_array($activeNav, ['overview', 'dashboard'], true) ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M3 12L12 4l9 8v8a1 1 0 01-1 1h-5v-5h-6v5H4a1 1 0 01-1-1z"/></svg>
                </span>
                <span>Overview</span>
            </a>

            <a href="lessons.php" class="nav-link <?= ($activeNav === 'lessons') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M4 19V6a2 2 0 012-2h11a2 2 0 012 2v13"/><path d="M4 19a2 2 0 002 2h13"/><path d="M9 7h6M9 11h6"/></svg>
                </span>
                <span>Lessons</span>
            </a>

            <a href="drills.php" class="nav-link <?= ($activeNav === 'drills') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 3a4.5 4.5 0 010 9 4.5 4.5 0 010 9"/><path d="M3 12h18"/></svg>
                </span>
                <span>Drills &amp; Programs</span>
            </a>

            <a href="progress.php" class="nav-link <?= ($activeNav === 'progress') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                </span>
                <span>My Progress</span>
            </a>

            <a href="leaderboard.php" class="nav-link <?= ($activeNav === 'leaderboard') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M6 9H4a2 2 0 01-2-2V5a2 2 0 012-2h2M18 9h2a2 2 0 002-2V5a2 2 0 00-2-2h-2M4 22h16M10 14.66V17c0 .55-.45 1-1 1H7c-.55 0-1-.45-1-1v-2.34M18 14.66V17c0 .55-.45 1-1 1h-2c-.55 0-1-.45-1-1v-2.34M10 22v-5M14 22v-5M6 4h12v7a6 6 0 01-12 0V4z"/></svg>
                </span>
                <span>Leaderboard</span>
            </a>

            <div style="font-size:10.5px;font-weight:800;letter-spacing:1.1px;color:rgba(255,255,255,0.42);text-transform:uppercase;padding:14px 14px 6px;">
                FIELD &amp; GUIDE
            </div>

            <a href="pitch.php" class="nav-link <?= ($activeNav === 'pitch') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="12" x2="21" y2="12"/><circle cx="12" cy="12" r="3"/></svg>
                </span>
                <span>Pitch Guide</span>
            </a>

            <a href="rules.php" class="nav-link <?= ($activeNav === 'rules') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                </span>
                <span>Rules (11 &amp; 7v7)</span>
            </a>

            <a href="equipment.php" class="nav-link <?= ($activeNav === 'equipment') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M20.38 3.46L16 2a4 4 0 01-8 0L3.62 3.46a2 2 0 00-1.34 2.23l.58 3.5a9 9 0 007.82 7.74L12 22l1.32-5.07a9 9 0 007.82-7.74l.58-3.5a2 2 0 00-1.34-2.23z"/></svg>
                </span>
                <span>Equipment &amp; Gear</span>
            </a>
        <?php endif; ?>

        <!-- ══════ SHARED ACCOUNT NAVIGATION ══════ -->
        <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:rgba(255,255,255,0.4);text-transform:uppercase;padding:18px 14px 6px;">
            YOUR ACCOUNT
        </div>

        <a href="profile.php" class="nav-link <?= ($activeNav === 'profile') ? 'active' : '' ?>">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 20c.8-3.9 3.5-6 8-6s7.2 2.1 8 6"/></svg>
            </span>
            <span><?= $isAdminRole ? 'Admin Profile' : ($isCoachRole ? 'Coach Profile' : 'Profile & settings') ?></span>
        </a>

        <a href="user_guide.php" class="nav-link <?= ($activeNav === 'user_guide') ? 'active' : '' ?>">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </span>
            <span>User Guide</span>
        </a>

        <a href="privacy.php" class="nav-link <?= ($activeNav === 'privacy') ? 'active' : '' ?>">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            </span>
            <span>Privacy Policy</span>
        </a>

        <a href="about.php" class="nav-link <?= ($activeNav === 'about') ? 'active' : '' ?>">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            </span>
            <span>About Kickstart</span>
        </a>

        <a href="logout.php" class="nav-link" style="color:#f87171;">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </span>
            <span>Sign out</span>
        </a>

    </nav>

</aside>

<?php if ($isCoachRole && $currentUserId > 0): ?>
<!-- Coach Notification Drawer & Live Toast -->
<style>
.ks-float-notif-btn {
    position: fixed;
    right: 22px;
    bottom: <?= (($activeNav ?? '') !== 'chat') ? '90px' : '22px' ?>;
    z-index: 1210;
    width: 52px;
    height: 52px;
    border-radius: 50%;
    border: 1.5px solid rgba(243, 178, 51, 0.65);
    background: linear-gradient(135deg, #5b102c 0%, #2b0614 100%);
    color: #f3b233;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 10px 26px rgba(0, 0, 0, 0.5), 0 0 18px rgba(243, 178, 51, 0.25);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    -webkit-tap-highlight-color: transparent;
}
.ks-float-notif-btn:hover {
    transform: translateY(-2px) scale(1.06);
}
.ks-float-notif-btn.has-unread {
    animation: ksBellPulse 2s infinite;
}
@keyframes ksBellPulse {
    0%, 100% { box-shadow: 0 10px 26px rgba(0,0,0,0.5), 0 0 0 0 rgba(243,178,51,0.55); }
    50% { box-shadow: 0 10px 26px rgba(0,0,0,0.5), 0 0 0 10px rgba(243,178,51,0); }
}
.ks-float-notif-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 21px;
    height: 21px;
    padding: 0 6px;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    font-size: 11px;
    font-weight: 800;
    display: none;
    align-items: center;
    justify-content: center;
    border: 2px solid #16060d;
}
.ks-notif-toast-wrap {
    position: fixed;
    top: 18px;
    right: 20px;
    z-index: 1450;
    display: flex;
    flex-direction: column;
    gap: 10px;
    max-width: 360px;
    width: calc(100vw - 32px);
    pointer-events: none;
}
@media (max-width: 768px) {
    .ks-notif-toast-wrap {
        top: 12px;
        left: 12px;
        right: 12px;
        width: auto;
        max-width: none;
    }
    .ks-float-notif-btn {
        right: 16px;
        bottom: <?= (($activeNav ?? '') !== 'chat') ? '86px' : '18px' ?>;
        width: 48px;
        height: 48px;
    }
}
.ks-notif-toast {
    pointer-events: auto;
    background: linear-gradient(145deg, rgba(45, 10, 24, 0.97), rgba(20, 5, 12, 0.98));
    border: 1px solid rgba(243, 178, 51, 0.55);
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.55);
    color: #f8fafc;
    animation: ksNotifSlideIn 0.25s ease-out;
}
@keyframes ksNotifSlideIn {
    from { opacity: 0; transform: translateY(-10px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.ks-notif-drawer-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(8, 2, 5, 0.55);
    backdrop-filter: blur(3px);
    z-index: 1350;
    display: none;
}
.ks-notif-drawer-backdrop.open { display: block; }
.ks-notif-drawer {
    position: fixed;
    top: 16px;
    right: 16px;
    bottom: 16px;
    width: 380px;
    max-width: calc(100vw - 32px);
    background: linear-gradient(180deg, rgba(31, 10, 20, 0.99), rgba(16, 5, 10, 0.99));
    border: 1px solid rgba(243, 178, 51, 0.35);
    border-radius: 18px;
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.72);
    z-index: 1360;
    display: none;
    flex-direction: column;
    overflow: hidden;
    color: #f8fafc;
}
.ks-notif-drawer.open { display: flex; }
.ks-notif-item {
    padding: 12px 14px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    cursor: pointer;
    transition: background 0.15s ease;
    text-align: left;
    width: 100%;
    background: transparent;
    border-left: 3px solid transparent;
    color: inherit;
}
.ks-notif-item:hover { background: rgba(255, 255, 255, 0.05); }
.ks-notif-item.unread {
    background: rgba(243, 178, 51, 0.08);
    border-left-color: #f3b233;
}
</style>

<button type="button" class="ks-float-notif-btn" id="ksFloatNotifBtn" onclick="window.ksToggleNotifDrawer()" aria-label="Coach Notifications" title="Coach Notifications">
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg>
    <span class="ks-float-notif-badge" id="ksFloatNotifBadge" data-notif-unread-badge>0</span>
</button>

<div class="ks-notif-toast-wrap" id="ksNotifToastWrap" aria-live="polite"></div>

<div class="ks-notif-drawer-backdrop" id="ksNotifBackdrop" onclick="window.ksCloseNotifDrawer()"></div>
<aside class="ks-notif-drawer" id="ksNotifDrawer" aria-label="Coach Notifications">
    <div style="padding:14px 16px;background:linear-gradient(135deg,rgba(104,19,51,0.92),rgba(45,7,22,0.96));border-bottom:1px solid rgba(243,178,51,0.24);display:flex;align-items:center;justify-content:space-between;gap:10px;">
        <div>
            <div style="font-size:15px;font-weight:800;color:#fff;">🔔 Coach Notifications</div>
            <div style="font-size:11.5px;color:rgba(255,255,255,0.65);">Player level requests &amp; alerts</div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
            <button type="button" onclick="window.ksMarkAllNotifsRead()" style="background:rgba(243,178,51,0.16);border:1px solid rgba(243,178,51,0.35);color:#f3b233;font-size:11px;font-weight:700;padding:5px 9px;border-radius:8px;cursor:pointer;">Mark all read</button>
            <button type="button" onclick="window.ksCloseNotifDrawer()" style="background:rgba(255,255,255,0.08);border:none;color:#fff;width:28px;height:28px;border-radius:8px;cursor:pointer;font-size:16px;">&times;</button>
        </div>
    </div>
    <div id="ksNotifList" style="flex:1;overflow-y:auto;">
        <div style="padding:24px;text-align:center;color:rgba(255,255,255,0.5);font-size:13px;">Loading notifications...</div>
    </div>
</aside>

<script>
(function() {
    const CURRENT_COACH_ID = <?= (int)$currentUserId ?>;
    const LAST_TOAST_KEY = 'ks_last_notif_id_' + CURRENT_COACH_ID;
    let latestNotifications = [];

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    }

    function updateBadges(unreadCount, pendingReqCount) {
        document.querySelectorAll('[data-notif-unread-badge]').forEach(el => {
            if (unreadCount > 0) {
                el.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                el.style.display = el.classList.contains('ks-float-notif-badge') ? 'inline-flex' : 'inline-block';
            } else {
                el.style.display = 'none';
            }
        });
        const floatBtn = document.getElementById('ksFloatNotifBtn');
        if (floatBtn) {
            floatBtn.classList.toggle('has-unread', unreadCount > 0);
        }
        document.querySelectorAll('[data-pending-req-badge]').forEach(el => {
            if (pendingReqCount > 0) {
                el.textContent = String(pendingReqCount);
                el.style.display = 'inline-block';
            } else {
                el.style.display = 'none';
            }
        });
    }

    function renderDrawerList(items) {
        const listEl = document.getElementById('ksNotifList');
        if (!listEl) return;
        if (!items || items.length === 0) {
            listEl.innerHTML = '<div style="padding:32px 18px;text-align:center;color:rgba(255,255,255,0.5);font-size:13px;">No notifications yet. When a player requests the next level, you will see it here.</div>';
            return;
        }
        listEl.innerHTML = items.map(n => `
            <button type="button" class="ks-notif-item ${n.is_read ? '' : 'unread'}" onclick="window.ksOpenNotif(${n.id}, '${esc(n.link || 'coach.php#pending-requests-section')}')">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;">
                    <span style="font-size:13px;font-weight:800;color:${n.is_read ? '#e2d4dc' : '#f3b233'};">${esc(n.title)}</span>
                    ${n.is_read ? '' : '<span style="width:8px;height:8px;border-radius:50%;background:#f3b233;flex-shrink:0;"></span>'}
                </div>
                <div style="font-size:12.5px;line-height:1.45;color:rgba(255,255,255,0.82);margin-bottom:5px;">${esc(n.message)}</div>
                <div style="font-size:11px;color:rgba(255,255,255,0.45);">${esc(n.created_at)}</div>
            </button>
        `).join('');
    }

    function playNotifAlert(n) {
        try {
            if (navigator.vibrate) {
                navigator.vibrate([180, 80, 180]);
            }
        } catch (e) {}
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) {
                const ctx = new AudioCtx();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(880, ctx.currentTime);
                osc.frequency.setValueAtTime(1174.66, ctx.currentTime + 0.11);
                gain.gain.setValueAtTime(0.08, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.36);
            }
        } catch (e) {}
        try {
            if (typeof Notification !== 'undefined' && Notification.permission === 'granted' && n) {
                const sysNotif = new Notification(n.title || 'Kickstart Coach Alert', {
                    body: n.message || '',
                    icon: 'images/kickstart-app-icon-1024.png'
                });
                sysNotif.onclick = function() {
                    window.focus();
                    window.ksOpenNotif(n.id, n.link || 'coach.php#pending-requests-section');
                };
            }
        } catch (e) {}
    }

    function showToast(n) {
        const wrap = document.getElementById('ksNotifToastWrap');
        if (!wrap) return;
        const toast = document.createElement('div');
        toast.className = 'ks-notif-toast';
        const targetLink = n.link || 'coach.php#pending-requests-section';
        toast.innerHTML = `
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">
                <div style="font-size:13.5px;font-weight:800;color:#f3b233;">🔔 ${esc(n.title)}</div>
                <button type="button" aria-label="Dismiss" style="background:none;border:none;color:rgba(255,255,255,0.6);cursor:pointer;font-size:16px;line-height:1;">&times;</button>
            </div>
            <div style="font-size:12.5px;line-height:1.45;color:rgba(255,255,255,0.88);margin:6px 0 10px;">${esc(n.message)}</div>
            <div style="display:flex;gap:8px;align-items:center;">
                <button type="button" class="ks-toast-go" style="background:linear-gradient(135deg,#f3b233,#d99416);color:#1a060e;border:none;border-radius:8px;padding:6px 12px;font-size:12px;font-weight:800;cursor:pointer;">Review Request &rarr;</button>
            </div>
        `;
        const closeBtn = toast.querySelector('button[aria-label="Dismiss"]');
        closeBtn.addEventListener('click', () => toast.remove());
        toast.querySelector('.ks-toast-go').addEventListener('click', () => {
            window.ksOpenNotif(n.id, targetLink);
        });
        wrap.appendChild(toast);
        setTimeout(() => { if (toast.parentNode) toast.remove(); }, 20000);
    }

    async function pollNotifications() {
        try {
            const res = await fetch('../backend/notifications_api.php?action=poll&_t=' + Date.now(), {
                credentials: 'same-origin',
                cache: 'no-store'
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data || !data.success) return;

            latestNotifications = Array.isArray(data.notifications) ? data.notifications : [];
            const unreadCount = Number(data.unread_count || 0);
            updateBadges(unreadCount, Number(data.pending_requests_count || 0));
            renderDrawerList(latestNotifications);

            const lastSeenId = Number(localStorage.getItem(LAST_TOAST_KEY) || 0);
            const sessionKey = 'ks_notif_session_' + CURRENT_COACH_ID;
            const sessionShown = sessionStorage.getItem(sessionKey) === '1';

            const unreadNewest = latestNotifications.filter(n => !n.is_read && n.id > lastSeenId);
            if (unreadNewest.length > 0) {
                const maxId = Math.max(...unreadNewest.map(n => n.id));
                localStorage.setItem(LAST_TOAST_KEY, String(maxId));
                sessionStorage.setItem(sessionKey, '1');
                unreadNewest.slice(0, 2).reverse().forEach(showToast);
                playNotifAlert(unreadNewest[0]);
            } else if (!sessionShown && unreadCount > 0) {
                sessionStorage.setItem(sessionKey, '1');
                const firstUnread = latestNotifications.find(n => !n.is_read);
                if (firstUnread) {
                    showToast(firstUnread);
                }
            }
        } catch (e) {}
    }

    window.ksToggleNotifDrawer = function() {
        try {
            if (typeof Notification !== 'undefined' && Notification.permission === 'default') {
                Notification.requestPermission().catch(() => {});
            }
        } catch (e) {}
        const drawer = document.getElementById('ksNotifDrawer');
        const backdrop = document.getElementById('ksNotifBackdrop');
        if (!drawer || !backdrop) return;
        const willOpen = !drawer.classList.contains('open');
        drawer.classList.toggle('open', willOpen);
        backdrop.classList.toggle('open', willOpen);
        if (willOpen) pollNotifications();
    };

    window.ksCloseNotifDrawer = function() {
        const drawer = document.getElementById('ksNotifDrawer');
        const backdrop = document.getElementById('ksNotifBackdrop');
        if (drawer) drawer.classList.remove('open');
        if (backdrop) backdrop.classList.remove('open');
    };

    window.ksOpenNotif = async function(id, link) {
        try {
            await fetch('../backend/notifications_api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_read', id: id })
            });
        } catch (e) {}
        window.ksCloseNotifDrawer();
        window.location.href = link || 'coach.php#pending-requests-section';
    };

    window.ksMarkAllNotifsRead = async function() {
        try {
            await fetch('../backend/notifications_api.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all_read' })
            });
            pollNotifications();
        } catch (e) {}
    };

    pollNotifications();
    setInterval(pollNotifications, 5000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pollNotifications();
    });
    window.addEventListener('focus', pollNotifications);
})();
</script>
<?php endif; ?>

<?php if (($activeNav ?? '') !== 'chat') { include __DIR__ . '/floating_chat.php'; } ?>

<!-- Unique Kickstart Global Loading Overlay -->
<style>
.ks-global-loader {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: radial-gradient(ellipse at 50% 40%, rgba(104, 19, 51, 0.72), rgba(15, 5, 11, 0.96) 65%);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.2s ease, visibility 0s linear 0.2s;
}
.ks-global-loader.active {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transition: opacity 0.18s ease, visibility 0s;
}
.ks-gl-brand {
    font-family: 'Outfit', 'Plus Jakarta Sans', sans-serif;
    font-weight: 900;
    font-size: 32px;
    color: #fff;
    margin-bottom: 24px;
    letter-spacing: -0.4px;
}
.ks-gl-pitch {
    position: relative;
    width: min(300px, 78vw);
    height: 48px;
    margin-bottom: 16px;
}
.ks-gl-line {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 4px;
    height: 4px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    overflow: hidden;
}
.ks-gl-fill {
    height: 100%;
    width: 45%;
    border-radius: 999px;
    background: linear-gradient(90deg, transparent, #f3b233, #2dd4bf);
    animation: ksGlSweep 1.1s ease-in-out infinite;
}
.ks-gl-ball {
    position: absolute;
    bottom: 10px;
    left: 0;
    width: 34px;
    height: 34px;
    animation: ksGlRoll 1.1s ease-in-out infinite alternate;
}
.ks-gl-text {
    font-size: 13.5px;
    font-weight: 700;
    color: #f3b233;
    letter-spacing: 0.3px;
}
@keyframes ksGlSweep {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(260%); }
}
@keyframes ksGlRoll {
    0% { transform: translateX(0) rotate(0deg); }
    100% { transform: translateX(calc(min(300px, 78vw) - 34px)) rotate(360deg); }
}
</style>
<div id="ksGlobalLoader" class="ks-global-loader active" role="status" aria-live="polite" aria-hidden="false">
    <div class="ks-gl-brand">Kick<span style="color:#f3b233;">start</span></div>
    <div class="ks-gl-pitch" aria-hidden="true">
        <div class="ks-gl-ball">
            <svg viewBox="0 0 44 44" width="34" height="34">
                <circle cx="22" cy="22" r="21" fill="#fff" stroke="#e5d9de" stroke-width="1"/>
                <polygon points="22,12 31,18.5 27.5,29 16.5,29 13,18.5" fill="#250713"/>
                <g stroke="#250713" stroke-width="1.5" stroke-linecap="round">
                    <line x1="22" y1="12" x2="22" y2="3"/>
                    <line x1="31" y1="18.5" x2="40" y2="15"/>
                    <line x1="27.5" y1="29" x2="33" y2="38"/>
                    <line x1="16.5" y1="29" x2="11" y2="38"/>
                    <line x1="13" y1="18.5" x2="4" y2="15"/>
                </g>
            </svg>
        </div>
        <div class="ks-gl-line"><div class="ks-gl-fill"></div></div>
    </div>
    <div id="ksGlobalLoaderText" class="ks-gl-text">Preparing your pitch...</div>
</div>
<script>
// Smoothly fade out the unique refresh animation once page is ready
(function () {
    function dismissRefreshSplash() {
        var el = document.getElementById('ksGlobalLoader');
        if (!el) return;
        setTimeout(function () {
            el.classList.remove('active');
            el.setAttribute('aria-hidden', 'true');
        }, 420);
    }
    if (document.readyState === 'complete') dismissRefreshSplash();
    else window.addEventListener('load', dismissRefreshSplash);
})();
</script>

<!-- Core Standalone Kickstart JavaScript -->
<script src="script.js"></script>
<script>
(function initAwayOneMinuteLogout() {
    const AWAY_LIMIT_MS = 60 * 1000; // 1 minute or more away from browser
    const STORAGE_KEY = 'ks_away_since_' + <?= (int)$currentUserId ?>;
    let pickingFile = false;
    let navigatingInside = false;
    let redirecting = false;

    function forceTimeoutLogout() {
        if (redirecting) return;
        redirecting = true;
        try { localStorage.removeItem(STORAGE_KEY); } catch (e) {}
        if (window.ksShowLoader) window.ksShowLoader('Returning to login...');
        window.location.replace('logout.php?timeout=1');
    }

    function checkAwayElapsed() {
        if (document.hidden) return;
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                const awaySince = parseInt(raw, 10);
                if (awaySince > 0 && (Date.now() - awaySince) >= AWAY_LIMIT_MS) {
                    forceTimeoutLogout();
                    return;
                }
                localStorage.removeItem(STORAGE_KEY);
            }
        } catch (e) {}
    }

    // Check immediately on load/refresh in case user returned after >= 1 min away
    checkAwayElapsed();

    document.addEventListener('click', function (e) {
        const fileInp = e.target.closest('input[type="file"]');
        if (fileInp || e.target.id === 'ksFcAttachBtn' || (e.target.closest && e.target.closest('#ksFcAttachBtn'))) {
            pickingFile = true;
            setTimeout(function () { pickingFile = false; }, 15000);
            return;
        }
        const link = e.target.closest('a[href]');
        if (link && link.origin === window.location.origin) {
            navigatingInside = true;
            try { localStorage.removeItem(STORAGE_KEY); } catch (err) {}
            setTimeout(function () { navigatingInside = false; }, 4000);
        }
    }, true);

    document.addEventListener('submit', function () {
        navigatingInside = true;
        try { localStorage.removeItem(STORAGE_KEY); } catch (err) {}
        setTimeout(function () { navigatingInside = false; }, 6000);
    }, true);

    window.addEventListener('focus', function () {
        if (pickingFile) {
            setTimeout(function () { pickingFile = false; }, 800);
        }
        checkAwayElapsed();
    });

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            if (pickingFile || navigatingInside) return;
            try { localStorage.setItem(STORAGE_KEY, String(Date.now())); } catch (e) {}
        } else {
            checkAwayElapsed();
        }
    });

    window.addEventListener('pageshow', checkAwayElapsed);
})();
</script>
