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
            <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:#f3b233;text-transform:uppercase;padding:12px 14px 6px;display:flex;align-items:center;gap:6px;">
                <span>🛡️ ADMIN WORKSPACE</span>
            </div>

            <a href="admin.php" class="nav-link <?= ($activeNav === 'admin') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2L3 7v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-9-5z"/><circle cx="12" cy="11" r="2.5"/><path d="M8 17c0-1.8 1.8-2.8 4-2.8s4 1 4 2.8"/></svg>
                </span>
                <span>Admin Portal</span>
            </a>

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

            <a href="chat.php" class="nav-link <?= ($activeNav === 'chat') ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <span>Chat</span>
                </div>
                <?php if ($unreadMsgCount > 0): ?>
                    <span style="background:var(--gold);color:#071510;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $unreadMsgCount ?>
                    </span>
                <?php endif; ?>
            </a>

        <?php elseif ($isCoachRole): ?>
            <!-- ══════ COACH NAVIGATION ══════ -->
            <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:rgba(255,255,255,0.4);text-transform:uppercase;padding:12px 14px 6px;">
                COACH WORKSPACE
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

            <a href="chat.php" class="nav-link <?= ($activeNav === 'chat') ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <span>Chat</span>
                </div>
                <?php if ($unreadMsgCount > 0): ?>
                    <span style="background:var(--gold);color:#0c0409;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $unreadMsgCount ?>
                    </span>
                <?php endif; ?>
            </a>

        <?php else: ?>
            <!-- ══════ PLAYER NAVIGATION ══════ -->
            <div style="font-size:11px;font-weight:800;letter-spacing:1.2px;color:rgba(255,255,255,0.4);text-transform:uppercase;padding:12px 14px 6px;">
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
                <span>Drills</span>
            </a>

            <a href="progress.php" class="nav-link <?= ($activeNav === 'progress') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                </span>
                <span>My progress</span>
            </a>

            <a href="leaderboard.php" class="nav-link <?= ($activeNav === 'leaderboard') ? 'active' : '' ?>">
                <span class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M6 9H4a2 2 0 01-2-2V5a2 2 0 012-2h2M18 9h2a2 2 0 002-2V5a2 2 0 00-2-2h-2M4 22h16M10 14.66V17c0 .55-.45 1-1 1H7c-.55 0-1-.45-1-1v-2.34M18 14.66V17c0 .55-.45 1-1 1h-2c-.55 0-1-.45-1-1v-2.34M10 22v-5M14 22v-5M6 4h12v7a6 6 0 01-12 0V4z"/></svg>
                </span>
                <span>Leaderboard</span>
            </a>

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

            <a href="chat.php" class="nav-link <?= ($activeNav === 'chat') ? 'active' : '' ?>" style="display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="nav-icon">
                        <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <span>Chat</span>
                </div>
                <?php if ($unreadMsgCount > 0): ?>
                    <span style="background:var(--gold);color:#0c0409;font-size:10.5px;font-weight:800;padding:2px 7px;border-radius:10px;line-height:1.2;">
                        <?= $unreadMsgCount ?>
                    </span>
                <?php endif; ?>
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

        <a href="logout.php" class="nav-link" style="color:#f87171;">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </span>
            <span>Sign out</span>
        </a>

    </nav>

</aside>

<?php if (($activeNav ?? '') !== 'chat'): ?>
<!-- Floating Kickstart Chatbox Widget -->
<style>
.ks-float-chat-btn {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 1200;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    border: 1.5px solid rgba(243, 178, 51, 0.55);
    background: linear-gradient(135deg, #681333 0%, #3d091d 100%);
    color: #f3b233;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 10px 28px rgba(0, 0, 0, 0.45), 0 0 18px rgba(243, 178, 51, 0.22);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.ks-float-chat-btn:hover {
    transform: translateY(-2px) scale(1.04);
    box-shadow: 0 14px 32px rgba(0, 0, 0, 0.55), 0 0 24px rgba(243, 178, 51, 0.35);
}
.ks-float-chat-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 999px;
    background: #ef4444;
    color: #fff;
    font-size: 11px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #16060d;
}
.ks-float-chat-box {
    position: fixed;
    right: 20px;
    bottom: 86px;
    z-index: 1200;
    width: 360px;
    max-width: calc(100vw - 24px);
    height: 490px;
    max-height: calc(100vh - 110px);
    border-radius: 18px;
    background: rgba(24, 9, 16, 0.97);
    backdrop-filter: blur(18px);
    border: 1px solid rgba(243, 178, 51, 0.28);
    box-shadow: 0 22px 54px rgba(0, 0, 0, 0.65);
    display: none;
    flex-direction: column;
    overflow: hidden;
    font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    color: #f8fafc;
}
.ks-float-chat-box.open {
    display: flex;
    animation: ksFloatChatIn 0.18s ease-out;
}
@keyframes ksFloatChatIn {
    from { opacity: 0; transform: translateY(10px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.ks-fc-header {
    padding: 12px 14px;
    background: linear-gradient(135deg, rgba(104, 19, 51, 0.92), rgba(45, 7, 22, 0.95));
    border-bottom: 1px solid rgba(243, 178, 51, 0.2);
    display: flex;
    align-items: center;
    gap: 10px;
}
.ks-fc-back {
    background: rgba(255, 255, 255, 0.08);
    border: none;
    color: #f3b233;
    width: 30px;
    height: 30px;
    border-radius: 9px;
    cursor: pointer;
    display: none;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: 800;
}
.ks-fc-title {
    font-size: 14px;
    font-weight: 800;
    color: #fff;
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-sub {
    display: block;
    font-size: 11px;
    font-weight: 500;
    color: rgba(243, 178, 51, 0.85);
}
.ks-fc-full-link {
    font-size: 11px;
    font-weight: 700;
    color: #f3b233;
    text-decoration: none;
    padding: 4px 8px;
    border-radius: 8px;
    background: rgba(243, 178, 51, 0.12);
}
.ks-fc-close {
    background: transparent;
    border: none;
    color: rgba(255, 255, 255, 0.72);
    font-size: 20px;
    line-height: 1;
    cursor: pointer;
    padding: 2px 6px;
}
.ks-fc-search-wrap {
    padding: 10px 12px 6px;
}
.ks-fc-search {
    width: 100%;
    padding: 8px 12px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
    font-size: 12.5px;
    outline: none;
}
.ks-fc-search:focus {
    border-color: rgba(243, 178, 51, 0.55);
}
.ks-fc-list, .ks-fc-messages {
    flex: 1;
    overflow-y: auto;
    padding: 8px 10px 12px;
}
.ks-fc-section-label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: rgba(243, 178, 51, 0.75);
    padding: 6px 6px 4px;
}
.ks-fc-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.15s ease;
}
.ks-fc-item:hover {
    background: rgba(255, 255, 255, 0.07);
}
.ks-fc-avatar {
    position: relative;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c183d, #420b20);
    border: 1px solid rgba(243, 178, 51, 0.4);
    color: #f3b233;
    font-weight: 800;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}
.ks-fc-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.ks-fc-online-dot {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #2dd4bf;
    border: 2px solid #180910;
}
.ks-fc-item-body {
    flex: 1;
    min-width: 0;
}
.ks-fc-item-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
}
.ks-fc-item-name {
    font-size: 13px;
    font-weight: 700;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-item-time {
    font-size: 10px;
    color: rgba(255, 255, 255, 0.45);
    flex-shrink: 0;
}
.ks-fc-item-preview {
    font-size: 11.5px;
    color: rgba(255, 255, 255, 0.6);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-unread {
    min-width: 18px;
    height: 18px;
    padding: 0 5px;
    border-radius: 999px;
    background: #f3b233;
    color: #250814;
    font-size: 10.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.ks-fc-thread-wrap {
    display: none;
    flex: 1;
    flex-direction: column;
    min-height: 0;
}
.ks-fc-messages {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.ks-fc-msg {
    max-width: 80%;
    padding: 8px 12px;
    border-radius: 14px;
    font-size: 12.5px;
    line-height: 1.42;
    word-wrap: break-word;
}
.ks-fc-msg.me {
    align-self: flex-end;
    background: linear-gradient(135deg, #f3b233, #d99416);
    color: #230611;
    font-weight: 600;
    border-bottom-right-radius: 4px;
}
.ks-fc-msg.them {
    align-self: flex-start;
    background: rgba(255, 255, 255, 0.09);
    color: #f8fafc;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-bottom-left-radius: 4px;
}
.ks-fc-msg-sender {
    font-size: 10px;
    font-weight: 700;
    color: #2dd4bf;
    margin-bottom: 2px;
}
.ks-fc-msg-time {
    display: block;
    font-size: 9.5px;
    opacity: 0.65;
    margin-top: 3px;
    text-align: right;
}
.ks-fc-input-row {
    padding: 10px;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    background: rgba(15, 5, 10, 0.85);
    display: flex;
    gap: 8px;
}
.ks-fc-input {
    flex: 1;
    padding: 9px 12px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.07);
    color: #fff;
    font-size: 12.5px;
    outline: none;
}
.ks-fc-input:focus {
    border-color: rgba(243, 178, 51, 0.6);
}
.ks-fc-send {
    padding: 0 14px;
    border-radius: 999px;
    border: none;
    background: linear-gradient(135deg, #f3b233, #d99416);
    color: #230611;
    font-weight: 800;
    font-size: 12.5px;
    cursor: pointer;
}
.ks-fc-empty {
    text-align: center;
    padding: 28px 16px;
    font-size: 12.5px;
    color: rgba(255, 255, 255, 0.55);
}
@media (max-width: 520px) {
    .ks-float-chat-btn { right: 14px; bottom: 14px; width: 52px; height: 52px; }
    .ks-float-chat-box { right: 12px; left: 12px; width: auto; max-width: none; bottom: 76px; height: 68vh; }
}
</style>

<button type="button" id="ksFloatChatToggle" class="ks-float-chat-btn" aria-label="Open Team Chat" title="Team Chat">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
    <span id="ksFloatChatBadge" class="ks-float-chat-badge" style="<?= ($unreadMsgCount ?? 0) > 0 ? '' : 'display:none;' ?>">
        <?= ($unreadMsgCount ?? 0) > 99 ? '99+' : (int)($unreadMsgCount ?? 0) ?>
    </span>
</button>

<div id="ksFloatChatBox" class="ks-float-chat-box" role="dialog" aria-label="Kickstart Team Chat">
    <div class="ks-fc-header">
        <button type="button" id="ksFcBack" class="ks-fc-back" aria-label="Back to contacts">&#8592;</button>
        <div class="ks-fc-title">
            <span id="ksFcTitleText">Team &amp; Coach Chat</span>
            <span id="ksFcSubText" class="ks-fc-sub">Quick Messenger</span>
        </div>
        <a href="chat.php" class="ks-fc-full-link" title="Open full chat page">Full</a>
        <button type="button" id="ksFcClose" class="ks-fc-close" aria-label="Close chat">&times;</button>
    </div>

    <div id="ksFcListView" style="display:flex;flex-direction:column;flex:1;min-height:0;">
        <div class="ks-fc-search-wrap">
            <input type="text" id="ksFcSearch" class="ks-fc-search" placeholder="Search players, coaches, or groups...">
        </div>
        <div id="ksFcList" class="ks-fc-list">
            <div class="ks-fc-empty">Loading conversations...</div>
        </div>
    </div>

    <div id="ksFcThreadView" class="ks-fc-thread-wrap">
        <div id="ksFcMessages" class="ks-fc-messages"></div>
        <form id="ksFcForm" class="ks-fc-input-row">
            <input type="text" id="ksFcInput" class="ks-fc-input" placeholder="Type a message..." maxlength="3000" autocomplete="off">
            <button type="submit" class="ks-fc-send">Send</button>
        </form>
    </div>
</div>

<script>
(function initFloatingChatbox() {
    const toggleBtn = document.getElementById('ksFloatChatToggle');
    const chatBox = document.getElementById('ksFloatChatBox');
    const closeBtn = document.getElementById('ksFcClose');
    const backBtn = document.getElementById('ksFcBack');
    const badgeEl = document.getElementById('ksFloatChatBadge');
    const titleEl = document.getElementById('ksFcTitleText');
    const subEl = document.getElementById('ksFcSubText');
    const listView = document.getElementById('ksFcListView');
    const threadView = document.getElementById('ksFcThreadView');
    const searchInput = document.getElementById('ksFcSearch');
    const listEl = document.getElementById('ksFcList');
    const messagesEl = document.getElementById('ksFcMessages');
    const formEl = document.getElementById('ksFcForm');
    const msgInput = document.getElementById('ksFcInput');
    if (!toggleBtn || !chatBox) return;

    let isOpen = false;
    let allContacts = [];
    let allGroups = [];
    let activeTarget = null; // { id, name, sub, isGroup }
    let lastMsgId = 0;
    let pollTimer = null;

    function escHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fixPic(pic) {
        if (!pic) return '';
        if (pic.startsWith('http') || pic.startsWith('/') || pic.startsWith('../')) return pic;
        return '../' + pic;
    }

    function updateBadge(cnt) {
        const n = parseInt(cnt || 0, 10);
        if (n > 0) {
            badgeEl.textContent = n > 99 ? '99+' : String(n);
            badgeEl.style.display = 'inline-flex';
        } else {
            badgeEl.style.display = 'none';
        }
    }

    async function refreshUnread() {
        try {
            const res = await fetch('../backend/chat_api.php?action=unread_count');
            const data = await res.json();
            if (data && data.success) updateBadge(data.unread_count);
        } catch (e) {}
    }

    async function loadContacts() {
        try {
            const res = await fetch('../backend/chat_api.php?action=contacts');
            const data = await res.json();
            if (!data || !data.success) {
                listEl.innerHTML = '<div class="ks-fc-empty">Could not load contacts.</div>';
                return;
            }
            allContacts = data.contacts || [];
            allGroups = data.groups || [];
            renderList();
        } catch (e) {
            listEl.innerHTML = '<div class="ks-fc-empty">Network error loading chat.</div>';
        }
    }

    function renderList() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const groups = allGroups.filter(g => !q || g.name.toLowerCase().includes(q));
        const contacts = allContacts.filter(c => !q || c.name.toLowerCase().includes(q) || (c.role || '').toLowerCase().includes(q));

        let html = '';
        if (groups.length > 0) {
            html += '<div class="ks-fc-section-label">Group Chats</div>';
            groups.forEach(g => {
                html += `
                <div class="ks-fc-item" data-type="group" data-id="${g.id}" data-name="${escHtml(g.name)}" data-sub="${g.member_count} members">
                    <div class="ks-fc-avatar">${escHtml(g.avatar_emoji || '⚽')}</div>
                    <div class="ks-fc-item-body">
                        <div class="ks-fc-item-top">
                            <span class="ks-fc-item-name">${escHtml(g.name)}</span>
                            <span class="ks-fc-item-time">${escHtml(g.last_time || '')}</span>
                        </div>
                        <div class="ks-fc-item-preview">${escHtml(g.last_message || 'No messages yet')}</div>
                    </div>
                </div>`;
            });
        }

        html += '<div class="ks-fc-section-label">Direct Messages</div>';
        if (contacts.length === 0) {
            html += '<div class="ks-fc-empty">No matching contacts.</div>';
        } else {
            contacts.forEach(c => {
                const pic = fixPic(c.picture);
                const avatarHtml = pic
                    ? `<img src="${escHtml(pic)}" alt="">`
                    : escHtml(c.avatar || c.name.charAt(0).toUpperCase());
                const roleLabel = c.role ? (c.role.charAt(0).toUpperCase() + c.role.slice(1)) : 'Player';
                const preview = c.last_message ? ((c.last_is_me ? 'You: ' : '') + c.last_message) : `${roleLabel} • Start chatting`;
                html += `
                <div class="ks-fc-item" data-type="dm" data-id="${c.id}" data-name="${escHtml(c.name)}" data-sub="${escHtml(roleLabel)}">
                    <div class="ks-fc-avatar">
                        ${avatarHtml}
                        ${c.is_online ? '<span class="ks-fc-online-dot"></span>' : ''}
                    </div>
                    <div class="ks-fc-item-body">
                        <div class="ks-fc-item-top">
                            <span class="ks-fc-item-name">${escHtml(c.name)}</span>
                            <span class="ks-fc-item-time">${escHtml(c.last_time || '')}</span>
                        </div>
                        <div class="ks-fc-item-preview">${escHtml(preview)}</div>
                    </div>
                    ${c.unread > 0 ? `<span class="ks-fc-unread">${c.unread}</span>` : ''}
                </div>`;
            });
        }
        listEl.innerHTML = html;

        listEl.querySelectorAll('.ks-fc-item').forEach(item => {
            item.addEventListener('click', () => {
                openThread({
                    id: parseInt(item.dataset.id, 10),
                    name: item.dataset.name,
                    sub: item.dataset.sub,
                    isGroup: item.dataset.type === 'group'
                });
            });
        });
    }

    function appendMessages(msgs, reset) {
        if (reset) {
            messagesEl.innerHTML = '';
            lastMsgId = 0;
        }
        if (reset && (!msgs || msgs.length === 0)) {
            messagesEl.innerHTML = '<div class="ks-fc-empty">Say hello to start the conversation!</div>';
            return;
        }
        if (!msgs || msgs.length === 0) return;
        const emptyEl = messagesEl.querySelector('.ks-fc-empty');
        if (emptyEl) emptyEl.remove();

        msgs.forEach(m => {
            if (m.id <= lastMsgId) return;
            lastMsgId = m.id;
            const div = document.createElement('div');
            div.className = 'ks-fc-msg ' + (m.is_me ? 'me' : 'them');
            let inner = '';
            if (activeTarget && activeTarget.isGroup && !m.is_me && m.sender_name) {
                inner += `<div class="ks-fc-msg-sender">${escHtml(m.sender_name)}</div>`;
            }
            inner += `${escHtml(m.message).replace(/\n/g, '<br>')}<span class="ks-fc-msg-time">${escHtml(m.time || '')}</span>`;
            div.innerHTML = inner;
            messagesEl.appendChild(div);
        });
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    async function fetchMessages(reset) {
        if (!activeTarget) return;
        const afterParam = reset ? 0 : lastMsgId;
        const url = activeTarget.isGroup
            ? `../backend/chat_api.php?action=group_fetch&group_id=${activeTarget.id}&after_id=${afterParam}`
            : `../backend/chat_api.php?action=fetch&with_id=${activeTarget.id}&after_id=${afterParam}`;
        try {
            const res = await fetch(url);
            const data = await res.json();
            if (data && data.success) {
                appendMessages(data.messages || [], reset);
                if (!activeTarget.isGroup) refreshUnread();
            }
        } catch (e) {}
    }

    function openThread(target) {
        activeTarget = target;
        titleEl.textContent = target.name;
        subEl.textContent = target.sub || 'Chat';
        backBtn.style.display = 'inline-flex';
        listView.style.display = 'none';
        threadView.style.display = 'flex';
        messagesEl.innerHTML = '<div class="ks-fc-empty">Loading messages...</div>';
        fetchMessages(true);
        msgInput.focus();
    }

    function showListView() {
        activeTarget = null;
        titleEl.textContent = 'Team & Coach Chat';
        subEl.textContent = 'Quick Messenger';
        backBtn.style.display = 'none';
        threadView.style.display = 'none';
        listView.style.display = 'flex';
        loadContacts();
    }

    function setOpen(open) {
        isOpen = open;
        chatBox.classList.toggle('open', open);
        if (open) {
            if (activeTarget) {
                fetchMessages(false);
            } else {
                loadContacts();
            }
            if (!pollTimer) {
                pollTimer = setInterval(() => {
                    if (!isOpen) return;
                    if (activeTarget) fetchMessages(false);
                    else loadContacts();
                }, 4000);
            }
        }
    }

    toggleBtn.addEventListener('click', () => setOpen(!isOpen));
    closeBtn.addEventListener('click', () => setOpen(false));
    backBtn.addEventListener('click', showListView);
    searchInput.addEventListener('input', renderList);

    formEl.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeTarget) return;
        const text = msgInput.value.trim();
        if (!text) return;
        msgInput.value = '';
        const payload = activeTarget.isGroup
            ? { action: 'group_send', group_id: activeTarget.id, message: text }
            : { action: 'send', receiver_id: activeTarget.id, message: text };
        try {
            const res = await fetch('../backend/chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (data && data.success) {
                if (data.message && typeof data.message === 'object') {
                    appendMessages([data.message], false);
                } else {
                    fetchMessages(false);
                }
            }
        } catch (err) {}
    });

    setInterval(refreshUnread, 15000);
})();
</script>
<?php endif; ?>

<!-- Core Standalone Kickstart JavaScript -->
<script src="script.js"></script>
