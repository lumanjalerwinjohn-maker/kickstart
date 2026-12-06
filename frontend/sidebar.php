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
                    <span style="background:#ef4444;color:#fff;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $pendingReqCount ?>
                    </span>
                <?php endif; ?>
            </a>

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
                    <span style="background:#ef4444;color:#fff;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $pendingReqCount ?>
                    </span>
                <?php endif; ?>
            </a>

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

            <a href="certificate.php" class="nav-link <?= ($activeNav === 'certificate') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
                </span>
                <span>Certificates</span>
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

<?php if (($activeNav ?? '') !== 'chat') { include __DIR__ . '/floating_chat.php'; } ?>

<!-- Core Standalone Kickstart JavaScript -->
<script src="script.js"></script>
