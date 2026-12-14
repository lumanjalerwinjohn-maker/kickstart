<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];
$userRole = $user['role'];
$isCoach = ($userRole === 'coach' || $userRole === 'admin');

// Preselected target user or group from query parameters
$selectedUserId = isset($_GET['user']) ? (int)$_GET['user'] : 0;
$selectedGroupId = isset($_GET['group']) ? (int)$_GET['group'] : 0;

// Resolve user's profile pic and avatar
$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$picVersion = ($hasCustomPic && defined('KICKSTART_UPLOADS_DIR') && file_exists(KICKSTART_UPLOADS_DIR . '/' . $user['profile_picture'])) ? filemtime(KICKSTART_UPLOADS_DIR . '/' . $user['profile_picture']) : time();
$profilePicSrc = $hasCustomPic ? ('uploads/' . htmlspecialchars($user['profile_picture']) . '?v=' . $picVersion) : null;
$firstName = explode(' ', trim($user['full_name']))[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messenger — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <link rel="stylesheet" href="responsive.css?v=1">
    <style>
        .chat-app-container {
            display: grid;
            grid-template-columns: 340px 1fr;
            height: calc(100vh - 120px);
            min-height: 600px;
            background: rgba(14, 33, 26, 0.75);
            border: 1px solid var(--border);
            border-radius: 20px;
            overflow: hidden;
            backdrop-filter: blur(16px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.45);
            margin-top: 10px;
        }

        /* â”€â”€â”€â”€ Left Panel: Messenger Sidebar â”€â”€â”€â”€ */
        .chat-contacts-panel {
            display: flex;
            flex-direction: column;
            border-right: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(7, 21, 16, 0.65);
        }

        .contacts-header {
            padding: 16px 18px 12px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }
        .contacts-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 12px;
        }
        .contacts-title {
            font-family: 'Outfit', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-new-gc {
            background: rgba(184, 255, 101, 0.15);
            border: 1px solid rgba(184, 255, 101, 0.35);
            color: var(--green);
            font-size: 11.5px;
            font-weight: 800;
            padding: 5px 10px;
            border-radius: 10px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s ease;
        }
        .btn-new-gc:hover {
            background: var(--green);
            color: #071510;
            box-shadow: 0 4px 12px rgba(184, 255, 101, 0.3);
            transform: translateY(-1px);
        }
        .btn-new-gc:active {
            transform: translateY(0);
        }

        .chat-filter-tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 12px;
            background: rgba(255, 255, 255, 0.04);
            padding: 3px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.06);
        }
        .chat-filter-btn {
            flex: 1;
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 11.5px;
            font-weight: 700;
            padding: 6px 4px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: center;
        }
        .chat-filter-btn:hover {
            color: #fff;
        }
        .chat-filter-btn:active {
            transform: scale(0.97);
        }
        .chat-filter-btn.active {
            background: rgba(184, 255, 101, 0.18);
            color: var(--green);
            font-weight: 800;
        }

        .contacts-search-wrap {
            position: relative;
        }
        .contacts-search-input {
            width: 100%;
            height: 38px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 10px;
            padding: 0 12px 0 34px;
            font-size: 13px;
            color: #fff;
            outline: none;
            transition: all 0.2s ease;
        }
        .contacts-search-input:focus {
            border-color: var(--green);
            background: rgba(255, 255, 255, 0.08);
        }
        .contacts-search-icon {
            position: absolute;
            left: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            pointer-events: none;
        }

        .contacts-list {
            flex: 1;
            overflow-y: auto;
            padding: 8px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 14px;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            margin-bottom: 4px;
            border: 1px solid transparent;
        }
        .contact-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        .contact-item.active {
            background: rgba(184, 255, 101, 0.12);
            border-color: rgba(184, 255, 101, 0.3);
        }

        .contact-avatar-wrap {
            position: relative;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            flex-shrink: 0;
            background: linear-gradient(135deg, #1e3a2f, #10261e);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1.5px solid rgba(184, 255, 101, 0.3);
            font-size: 16px;
            font-weight: 800;
            color: var(--green);
        }
        .contact-avatar-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }
        .contact-avatar-wrap.group-avatar {
            background: linear-gradient(135deg, #1d4ed8, #0f766e);
            border-color: rgba(45, 212, 191, 0.4);
            font-size: 18px;
        }
        .group-badge-icon {
            position: absolute;
            bottom: -1px;
            right: -1px;
            width: 16px;
            height: 16px;
            background: #2dd4bf;
            color: #071510;
            border: 2px solid #071510;
            border-radius: 50%;
            font-size: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }
        .online-dot {
            position: absolute;
            bottom: 1px;
            right: 1px;
            width: 10px;
            height: 10px;
            background: #22c55e;
            border: 2px solid #071510;
            border-radius: 50%;
        }

        .online-dot.offline { background: #64748b; }
        .header-online-dot {
            position: absolute;
            bottom: -1px;
            right: -1px;
            width: 13px;
            height: 13px;
            background: #22c55e;
            border: 2.5px solid #071510;
            border-radius: 50%;
            box-shadow: 0 0 8px rgba(34, 197, 94, 0.7);
            z-index: 10;
        }
        .header-online-dot.offline {
            background: #64748b;
            box-shadow: none;
        }
        .msg-online-dot {
            position: absolute;
            bottom: -2px;
            right: -2px;
            width: 10px;
            height: 10px;
            background: #22c55e;
            border: 2px solid #071510;
            border-radius: 50%;
            z-index: 4;
        }
        .msg-online-dot.offline {
            background: #64748b;
        }
        .contact-presence {
            font-size: 10px;
            font-weight: 700;
            margin-left: 4px;
        }
        .contact-presence.online { color: #22c55e; }
        .contact-presence.offline { color: #94a3b8; }

        .contact-info {
            flex: 1;
            min-width: 0;
        }
        .contact-name-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .contact-name {
            font-size: 13.5px;
            font-weight: 700;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .contact-time {
            font-size: 11px;
            color: var(--text-muted);
            white-space: nowrap;
        }
        .contact-preview-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }
        .contact-preview {
            font-size: 12px;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 170px;
        }
        .contact-badge-role {
            font-size: 9.5px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 2px 6px;
            border-radius: 6px;
            letter-spacing: 0.3px;
        }
        .role-coach { background: rgba(184, 255, 101, 0.2); color: var(--green); }
        .role-player { background: rgba(45, 212, 191, 0.2); color: #2dd4bf; }
        .role-group { background: rgba(59, 130, 246, 0.25); color: #60a5fa; }

        .unread-pill {
            background: var(--green);
            color: #071510;
            font-size: 10.5px;
            font-weight: 800;
            padding: 1px 6px;
            border-radius: 10px;
            min-width: 18px;
            text-align: center;
        }

        /* â”€â”€â”€â”€ Right Panel: Chat Arena â”€â”€â”€â”€ */
        .chat-arena-panel {
            display: flex;
            flex-direction: column;
            background: rgba(10, 26, 20, 0.4);
            height: 100%;
            overflow: hidden;
        }

        .chat-arena-header {
            padding: 10px 18px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(7, 21, 16, 0.85);
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 10px !important;
            min-width: 0;
            flex-wrap: nowrap !important;
            min-height: 56px;
        }
        .chat-target-meta {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            flex: 1 1 auto !important;
            min-width: 0;
            overflow: hidden;
        }
        .contact-avatar-wrap {
            width: 38px;
            height: 38px;
            min-width: 38px;
            min-height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            position: relative;
            flex: 0 0 38px;
            background: rgba(255, 255, 255, 0.06);
            border: 1.5px solid rgba(255, 255, 255, 0.12);
        }
        .chat-target-info {
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            min-width: 0;
            flex: 1 1 auto;
            overflow: hidden;
            line-height: 1.25;
        }
        .chat-target-title-row {
            display: flex !important;
            align-items: center !important;
            gap: 6px !important;
            min-width: 0;
            line-height: 1.2;
        }
        .chat-target-name {
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            font-weight: 800;
            color: #fff;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            line-height: 1.2;
        }
        #headerRoleBadge {
            display: inline-block;
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 1.5px 5px;
            border-radius: 4px;
            letter-spacing: 0.3px;
            white-space: nowrap;
            flex: 0 0 auto;
            line-height: 1;
        }
        .chat-target-status {
            font-size: 11px;
            font-weight: 600;
            color: #22c55e;
            display: flex !important;
            align-items: center !important;
            gap: 5px;
            margin-top: 2px;
            line-height: 1.2;
            white-space: nowrap;
        }
        .chat-target-status.offline { color: #94a3b8 !important; }
        .chat-target-status::before {
            content: '';
            display: inline-block;
            width: 7px;
            height: 7px;
            min-width: 7px;
            min-height: 7px;
            background: currentColor;
            border-radius: 50%;
            flex: 0 0 7px;
        }

        .chat-header-controls {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end;
            flex: 0 0 auto !important;
            min-width: 0;
            gap: 6px;
        }

        /* â”€â”€ Standardized Header Buttons (Back & Refresh & Members) â”€â”€ */
        .mobile-back-btn,
        .chat-header-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            height: 34px;
            min-height: 34px;
            padding: 0 10px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            white-space: nowrap;
            cursor: pointer;
            box-sizing: border-box;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
            transition: all 0.2s ease;
            vertical-align: middle;
            flex: 0 0 auto;
        }
        .mobile-back-btn {
            display: none !important;
            margin-right: 0;
            flex: 0 0 auto;
        }
        #headerGroupInfoBtn.is-hidden,
        #headerGroupInfoBtn[style*="display: none"],
        #headerGroupInfoBtn[style*="display:none"] {
            display: none !important;
        }
        .mobile-back-btn:hover,
        .chat-header-action:hover {
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.28);
            transform: translateY(-1px);
        }
        .mobile-back-btn:active,
        .chat-header-action:active {
            transform: translateY(0);
            background: rgba(255, 255, 255, 0.1);
        }

        #headerRefreshBtn {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.14);
            color: #ffffff;
        }
        #headerRefreshBtn:hover {
            background: rgba(184, 255, 101, 0.12);
            border-color: rgba(184, 255, 101, 0.35);
            color: var(--green);
        }
        #headerGroupInfoBtn {
            background: rgba(59, 130, 246, 0.18);
            border-color: rgba(59, 130, 246, 0.35);
            color: #60a5fa;
        }
        #headerGroupInfoBtn:hover {
            background: rgba(59, 130, 246, 0.28);
            border-color: rgba(59, 130, 246, 0.5);
            color: #93c5fd;
        }

        .chat-stream {
            flex: 1;
            overflow-y: auto;
            padding: 20px 24px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        /* Message Bubbles (Messenger Style) */
        .msg-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            max-width: 75%;
            animation: fadeInMsg 0.22s ease-out;
        }
        @keyframes fadeInMsg {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .msg-row.outgoing {
            align-self: flex-end;
            flex-direction: row-reverse;
        }
        .msg-row.incoming {
            align-self: flex-start;
        }

        .msg-sender-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: #19382b;
            border: 1px solid rgba(184, 255, 101, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            font-weight: 800;
            color: var(--green);
            flex-shrink: 0;
            overflow: hidden;
            margin-bottom: 2px;
        }
        .msg-sender-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .msg-content-wrap {
            display: flex;
            flex-direction: column;
        }
        .msg-row.outgoing .msg-content-wrap {
            align-items: flex-end;
        }
        .msg-row.incoming .msg-content-wrap {
            align-items: flex-start;
        }

        .msg-sender-name {
            font-size: 11px;
            font-weight: 700;
            margin-bottom: 3px;
            margin-left: 4px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .msg-sender-name.coach { color: var(--green); }
        .msg-sender-name.player { color: #2dd4bf; }

        .msg-bubble {
            padding: 10px 15px;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
            line-height: 1.45;
            font-size: 13.5px;
        }
        .msg-row.incoming .msg-bubble {
            background: rgba(22, 48, 38, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #f1f5f9;
            border-bottom-left-radius: 4px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.25);
        }
        .msg-row.outgoing .msg-bubble {
            background: linear-gradient(135deg, rgba(45, 212, 191, 0.4), rgba(184, 255, 101, 0.45));
            border: 1px solid rgba(184, 255, 101, 0.45);
            color: #ffffff;
            border-bottom-right-radius: 4px;
            box-shadow: 0 4px 16px rgba(184, 255, 101, 0.18);
        }

        .msg-meta {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            margin-top: 3px;
            font-size: 10px;
            color: rgba(255, 255, 255, 0.55);
        }
        .msg-row.incoming .msg-meta {
            justify-content: flex-start;
        }

        .date-divider {
            align-self: center;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-muted);
            font-size: 10.5px;
            font-weight: 700;
            padding: 3px 12px;
            border-radius: 12px;
            margin: 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Empty State */
        .chat-empty-state {
            margin: auto;
            text-align: center;
            padding: 30px;
            max-width: 380px;
        }
        .chat-empty-icon {
            font-size: 44px;
            margin-bottom: 12px;
        }
        .chat-empty-title {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 6px;
        }
        .chat-empty-desc {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.5;
        }

        /* Quick Prompt Bar */
        .chat-quick-bar {
            padding: 8px 22px;
            display: flex;
            gap: 8px;
            overflow-x: auto;
            background: rgba(7, 21, 16, 0.4);
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            scrollbar-width: none;
        }
        .chat-quick-bar::-webkit-scrollbar {
            display: none;
        }
        .quick-chip {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: rgba(255, 255, 255, 0.85);
            padding: 5px 12px;
            border-radius: 14px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .quick-chip:hover {
            background: rgba(184, 255, 101, 0.15);
            border-color: var(--green);
            color: var(--green);
        }

        /* Input Bar */
        .chat-input-bar {
            padding: 12px 22px 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(7, 21, 16, 0.85);
        }
        .chat-form {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .chat-input-box {
            flex: 1;
            min-height: 44px;
            max-height: 100px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 14px;
            padding: 11px 16px;
            color: #fff;
            font-size: 13.5px;
            font-family: inherit;
            outline: none;
            resize: none;
            line-height: 1.4;
            transition: all 0.2s ease;
        }
        .chat-input-box:focus {
            border-color: var(--green);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(184, 255, 101, 0.1);
        }

        .btn-send {
            height: 44px;
            padding: 0 20px;
            background: var(--green);
            border: none;
            border-radius: 14px;
            color: #071510;
            font-weight: 800;
            font-size: 13.5px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(184, 255, 101, 0.25);
            transition: all 0.2s ease;
            flex-shrink: 0;
        }
        .btn-send:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(184, 255, 101, 0.4);
        }
        .btn-send:active {
            transform: translateY(1px);
            box-shadow: 0 2px 8px rgba(184, 255, 101, 0.2);
        }
        .btn-send:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Quick reactions toolbar */
        .chat-quick-reactions {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
            padding: 0 2px;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .chat-quick-reactions::-webkit-scrollbar {
            display: none;
        }
        .quick-reaction-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--text-muted);
            margin-right: 2px;
            user-select: none;
        }
        .btn-quick-reaction {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 4px 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.15s ease;
            line-height: 1.2;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .btn-quick-reaction:hover {
            background: rgba(184, 255, 101, 0.2);
            border-color: var(--green);
            transform: scale(1.15);
        }
        .btn-quick-reaction:active {
            transform: scale(0.95);
        }

        .btn-member-chat {
            background: rgba(184, 255, 101, 0.15);
            border: 1px solid rgba(184, 255, 101, 0.35);
            color: var(--green);
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .btn-member-chat:hover {
            background: var(--green);
            color: #071510;
            box-shadow: 0 2px 8px rgba(184, 255, 101, 0.3);
            transform: translateY(-1px);
        }
        .btn-member-chat:active {
            transform: translateY(0);
        }

        @keyframes headerSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .chat-header-action.spinning span:first-child {
            display: inline-block;
            animation: headerSpin 0.6s ease-in-out;
        }

        /* Modal Dialogs */
        .chat-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.75);
            backdrop-filter: blur(8px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .chat-modal-overlay.active {
            display: flex;
        }
        .chat-modal-box {
            background: #0c1d16;
            border: 1px solid rgba(184, 255, 101, 0.3);
            border-radius: 20px;
            width: 100%;
            max-width: 480px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.7);
            overflow: hidden;
            animation: modalPop 0.22s ease-out;
        }
        @keyframes modalPop {
            from { transform: scale(0.95); opacity: 0; }
            to { transform: scale(1); opacity: 1; }
        }
        .chat-modal-head {
            padding: 18px 22px 14px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .chat-modal-title {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .chat-modal-body {
            padding: 18px 22px;
            overflow-y: auto;
            flex: 1;
        }
        .chat-modal-footer {
            padding: 14px 22px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
            background: rgba(0, 0, 0, 0.2);
        }

        .emoji-picker-row {
            display: flex;
            gap: 8px;
            margin-top: 6px;
            flex-wrap: wrap;
        }
        .emoji-option {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .emoji-option:hover, .emoji-option.selected {
            background: rgba(184, 255, 101, 0.2);
            border-color: var(--green);
            transform: scale(1.1);
        }

        .members-checklist {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 6px;
            margin-top: 8px;
            background: rgba(0, 0, 0, 0.2);
        }
        .member-check-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .member-check-item:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        /* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
           RESPONSIVE DESIGN (Laptop, Tablet, Mobile)
           â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */

        /* â”€â”€ Tablet Landscape & Compact Laptops (851px - 1100px) â”€â”€ */
        @media (max-width: 1100px) {
            .chat-app-container {
                grid-template-columns: 300px 1fr;
                height: calc(100vh - 110px);
                height: calc(100dvh - 110px);
            }
            .contacts-header {
                padding: 14px 14px 10px;
            }
            .chat-arena-header {
                padding: 12px 16px;
                gap: 10px;
            }
        }

        /* â”€â”€ Tablet Portrait & Large Mobile Screens (<= 850px) â”€â”€ */
        @media (max-width: 850px) {
            .chat-app-container {
                grid-template-columns: 1fr;
                height: calc(100vh - 90px);
                height: calc(100dvh - 90px);
                min-height: 0;
                margin-top: 0;
                border-radius: 16px;
            }
            .chat-contacts-panel {
                display: flex;
                width: 100%;
                height: 100%;
            }
            .chat-arena-panel {
                display: none;
                width: 100%;
                height: 100%;
            }
            .chat-app-container.chat-active-mobile .chat-contacts-panel {
                display: none !important;
            }
            .chat-app-container.chat-active-mobile .chat-arena-panel {
                display: flex !important;
            }
            .mobile-back-btn {
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                gap: 5px;
                height: 34px;
                min-height: 34px;
                padding: 0 10px;
                font-size: 12px;
                border-radius: 9px;
            }
            .chat-header-action {
                height: 34px;
                min-height: 34px;
                padding: 0 10px;
                font-size: 12px;
                border-radius: 9px;
            }
            .chat-arena-header {
                padding: 8px 12px !important;
                gap: 8px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: space-between !important;
                flex-wrap: nowrap !important;
                min-height: 54px;
            }
            .chat-target-meta {
                flex: 1 1 auto !important;
                min-width: 0 !important;
                gap: 8px !important;
            }
            .chat-header-controls {
                flex: 0 0 auto !important;
                gap: 6px !important;
            }
            .msg-row {
                max-width: 88%;
            }
        }

        /* â”€â”€ Standard Mobile Phones (<= 600px) â”€â”€ */
        @media (max-width: 600px) {
            .content {
                padding: 4px 6px !important;
            }
            .chat-app-container {
                height: calc(100vh - 70px);
                height: calc(100dvh - 70px);
                border-radius: 14px;
            }
            .contacts-header {
                padding: 10px 12px 8px;
            }
            .contacts-title {
                font-size: 16px;
            }
            .btn-new-gc {
                padding: 4px 8px;
                font-size: 11px;
            }
            .chat-filter-btn {
                padding: 6px 2px;
                font-size: 11px;
            }
            .contacts-search-input {
                height: 36px;
                font-size: 13px;
            }
            .chat-arena-header {
                padding: 8px 10px !important;
                gap: 6px !important;
                flex-wrap: nowrap !important;
                min-height: 52px;
            }
            .mobile-back-btn,
            .chat-header-action {
                height: 32px;
                min-height: 32px;
                padding: 0 8px;
                font-size: 11px;
                border-radius: 8px;
            }
            .contact-avatar-wrap {
                width: 36px;
                height: 36px;
                min-width: 36px;
                min-height: 36px;
                font-size: 16px;
                flex: 0 0 36px;
            }
            .chat-target-name {
                font-size: 14px;
                max-width: 125px;
            }
            #headerRoleBadge {
                display: inline-block !important;
                font-size: 8px;
                padding: 1px 4px;
                max-width: 80px;
            }
            .chat-target-status {
                font-size: 10.5px !important;
                display: flex !important;
                align-items: center;
                gap: 4px;
                margin-top: 1px;
            }
            #headerStatusText {
                font-size: 10.5px !important;
                display: inline-block;
            }
            .chat-target-status::before {
                width: 6px;
                height: 6px;
                min-width: 6px;
                min-height: 6px;
                flex: 0 0 6px;
            }
            .chat-stream {
                padding: 12px 8px;
            }
            .msg-row {
                max-width: 92%;
                margin-bottom: 8px;
            }
            .msg-bubble {
                padding: 8px 12px;
                font-size: 13px;
                border-radius: 14px;
            }
            .chat-input-bar {
                padding: 8px 10px;
            }
            .chat-quick-reactions {
                gap: 4px;
                margin-bottom: 6px;
            }
            .btn-quick-reaction {
                font-size: 13px;
                padding: 3px 6px;
                min-width: 30px;
            }
            .chat-input-box {
                font-size: 15px; /* Prevents auto-zoom on iOS Safari */
                padding: 8px 12px;
                min-height: 40px;
            }
            .btn-send {
                height: 40px;
                padding: 0 14px;
                font-size: 12.5px;
                border-radius: 12px;
            }
            .chat-modal-box {
                max-width: 95vw;
                max-height: calc(100dvh - 24px);
                border-radius: 16px;
            }
            .chat-modal-head,
            .chat-modal-body,
            .chat-modal-footer {
                padding: 12px 14px;
            }
        }

        /* â”€â”€ Compact / Small Mobile Phones (<= 440px) â”€â”€ */
        @media (max-width: 440px) {
            .chat-arena-header {
                padding: 6px 8px !important;
                gap: 5px !important;
            }
            .chat-target-name {
                max-width: 105px;
                font-size: 13px;
            }
            #headerRoleBadge {
                font-size: 7.5px;
                padding: 1px 3px;
                max-width: 65px;
            }
            .mobile-back-btn,
            .chat-header-action {
                height: 30px;
                min-height: 30px;
                padding: 0 6px;
                font-size: 11px;
                border-radius: 7px;
            }
            .chat-header-action span:last-child,
            .mobile-back-btn span:last-child {
                display: none;
            }
            .chat-target-status {
                font-size: 10px !important;
            }
            #headerStatusText {
                font-size: 10px !important;
            }
            .btn-send span {
                display: none;
            }
            .btn-send {
                padding: 0 12px;
            }
        }
    </style>

</head>
<body>

<?php
$activeNav = 'chat';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <!-- Top Header -->
        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;display:flex;align-items:center;gap:8px;">
                <span>Kickstart Messenger</span>
            </span>

            <div class="topbar-user topbar-user-static">
                <div class="topbar-avatar">
                    <?php if ($profilePicSrc): ?>
                        <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($user['full_name']) ?>">
                    <?php else: ?>
                        <span><?= htmlspecialchars($user['avatar'] ?: 'M') ?></span>
                    <?php endif; ?>
                </div>
                <span class="topbar-name"><?= htmlspecialchars($firstName) ?></span>
            </div>
        </header>

        <!-- Main Content Arena -->
        <div class="content" style="padding-top:10px;padding-bottom:10px;">

            <div class="chat-app-container" id="chatAppContainer">

                <!-- â”€â”€ LEFT: Contacts & Groups Sidebar â”€â”€ -->
                <aside class="chat-contacts-panel">
                    <div class="contacts-header">
                        <div class="contacts-title-row" style="margin-bottom:8px;">
                            <div class="contacts-title" style="font-size:13px;">
                                <span>Conversations</span>
                                <span style="font-size:11px;font-weight:700;color:var(--text-muted);background:rgba(255,255,255,0.06);padding:2px 8px;border-radius:12px;" id="totalChatsCount">0</span>
                            </div>
                            <button type="button" class="btn-new-gc" onclick="openCreateGroupModal()" title="Create a new Group Chat" style="flex-shrink:0;">
                                <span>+ New GC</span>
                            </button>
                        </div>

                        <!-- Filter Tabs: All / Groups / Direct -->
                        <div class="chat-filter-tabs">
                            <button type="button" class="chat-filter-btn active" id="tabAll" onclick="setChatFilter('all')">
                                All
                            </button>
                            <button type="button" class="chat-filter-btn" id="tabGroups" onclick="setChatFilter('groups')">
                                👥 Groups
                            </button>
                            <button type="button" class="chat-filter-btn" id="tabDirect" onclick="setChatFilter('direct')">
                                👤 Direct
                            </button>
                        </div>

                        <!-- Search Bar -->
                        <div class="contacts-search-wrap">
                            <svg class="contacts-search-icon" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"/>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            </svg>
                            <input type="text" id="contactSearch" class="contacts-search-input" placeholder="Search players, coaches, or groups..." oninput="filterChatList()">
                        </div>
                    </div>

                    <!-- Contact & Group Item List -->
                    <div class="contacts-list" id="contactsList">
                        <div style="padding:24px 16px;text-align:center;color:var(--text-muted);font-size:13px;">
                            Loading conversations...
                        </div>
                    </div>
                </aside>

                <!-- â”€â”€ RIGHT: Chat Arena â”€â”€ -->
                <main class="chat-arena-panel">

                    <!-- Header -->
                    <div class="chat-arena-header">
                        <div class="chat-target-meta">
                            <button type="button" class="mobile-back-btn" onclick="showContactsView()" title="Back to conversations">
                                <span>←</span>
                                <span>Back</span>
                            </button>
                            <div class="contact-avatar-wrap" id="headerAvatar">
                                ⚽
                            </div>
                            <div class="chat-target-info">
                                <div class="chat-target-title-row">
                                    <span class="chat-target-name" id="headerName">Select a conversation</span>
                                    <span class="contact-badge-role" id="headerRoleBadge" style="display:none;"></span>
                                </div>
                                <div class="chat-target-status" id="headerStatus">
                                    <span id="headerStatusText">Remote Training Active</span>
                                </div>
                            </div>
                        </div>

                        <div class="chat-header-controls">
                            <button type="button" id="headerGroupInfoBtn" class="chat-header-action is-hidden" onclick="openGroupInfoModal()" style="display:none !important;" title="View group members">
                                <span>👥</span>
                                <span>Members</span>
                            </button>
                            <button type="button" id="headerRefreshBtn" class="chat-header-action" onclick="refreshActiveChat()" title="Refresh conversations">
                                <span>↻</span>
                                <span>Refresh</span>
                            </button>
                        </div>
                    </div>

                    <!-- Messages Stream -->
                    <div class="chat-stream" id="chatStream">
                        <div class="chat-empty-state">
                            <div class="chat-empty-icon">💬</div>
                            <div class="chat-empty-title">Welcome to Kickstart Messenger</div>
                            <div class="chat-empty-desc">
                                You can chat with any player or coach, or join the Kickstart Groupchat to connect with everyone!
                            </div>
                        </div>
                    </div>

            
                    <!-- Input Bar -->
                    <div class="chat-input-bar">
                        <form class="chat-form" id="chatForm" onsubmit="handleSend(event)">
                            <textarea
                                id="messageInput"
                                class="chat-input-box"
                                placeholder="Type your message..."
                                rows="1"
                                onkeydown="handleKeyDown(event)"
                            ></textarea>
                            <button type="submit" id="sendBtn" class="btn-send" title="Send message (Enter)">
                                <span>Send</span>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <line x1="22" y1="2" x2="11" y2="13"/>
                                    <polygon points="22 2 15 22 11 13 2 9 22 2"/>
                                </svg>
                            </button>
                        </form>
                    </div>

                </main>

            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<!-- â”€â”€ MODAL: Create New Group Chat â”€â”€ -->
<div class="chat-modal-overlay" id="createGroupModal">
    <div class="chat-modal-box">
        <div class="chat-modal-head">
            <div class="chat-modal-title">
                <span>👥</span>
                <span>Create New Group Chat</span>
            </div>
            <button type="button" onclick="closeCreateGroupModal()" style="background:transparent;border:none;color:#fff;font-size:20px;cursor:pointer;" title="Close modal">&times;</button>
        </div>
        <div class="chat-modal-body">
            <form id="createGroupForm" onsubmit="handleCreateGroupSubmit(event)">
                <div style="margin-bottom:14px;">
                    <label style="display:block;font-size:12px;font-weight:700;color:rgba(255,255,255,0.8);margin-bottom:6px;">Group Name</label>
                    <input type="text" id="newGroupName" placeholder="e.g. Weekend Striker Squad, Batch 2026..." style="width:100%;height:40px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:0 12px;color:#fff;font-size:13px;outline:none;" required>
                </div>

                <div style="margin-bottom:14px;">
                    <label style="display:block;font-size:12px;font-weight:700;color:rgba(255,255,255,0.8);margin-bottom:6px;">Select Group Icon / Emoji</label>
                    <div class="emoji-picker-row">
                        <button type="button" class="emoji-option selected" onclick="selectEmoji(this, '⚽')">⚽</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '🏆')">🏆</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '🔥')">🔥</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '👟')">👟</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '📋')">📋</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '🎯')">🎯</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '⚡')">⚡</button>
                        <button type="button" class="emoji-option" onclick="selectEmoji(this, '🥅')">🥅</button>
                    </div>
                    <input type="hidden" id="newGroupEmoji" value="⚽">
                </div>

                <div style="margin-bottom:14px;">
                    <label style="display:block;font-size:12px;font-weight:700;color:rgba(255,255,255,0.8);margin-bottom:6px;">Description (Optional)</label>
                    <input type="text" id="newGroupDesc" placeholder="e.g. Planning drills and training..." style="width:100%;height:38px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.15);border-radius:10px;padding:0 12px;color:#fff;font-size:13px;outline:none;">
                </div>

                <div>
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                        <label style="font-size:12px;font-weight:700;color:rgba(255,255,255,0.8);">Group Members</label>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <button type="button" onclick="selectAllMembersCheck(true)" style="background:none;border:none;color:var(--green);font-size:11.5px;font-weight:700;cursor:pointer;">Select All</button>
                            <span style="color:rgba(255,255,255,0.3);font-size:11px;">|</span>
                            <button type="button" onclick="selectAllMembersCheck(false)" style="background:none;border:none;color:var(--text-muted);font-size:11.5px;font-weight:700;cursor:pointer;">Clear</button>
                        </div>
                    </div>
                    <div class="members-checklist" id="createGroupMembersList">
                        <div style="padding:12px;text-align:center;color:var(--text-muted);font-size:12px;">Loading players...</div>
                    </div>
                </div>
            </form>
        </div>
        <div class="chat-modal-footer">
            <button type="button" onclick="closeCreateGroupModal()" style="background:rgba(255,255,255,0.08);border:none;color:#fff;padding:8px 16px;border-radius:10px;font-weight:700;font-size:13px;cursor:pointer;">Cancel</button>
            <button type="submit" form="createGroupForm" id="btnSubmitGroup" style="background:var(--green);border:none;color:#071510;padding:8px 18px;border-radius:10px;font-weight:800;font-size:13px;cursor:pointer;">Create Group</button>
        </div>
    </div>
</div>

<!-- â”€â”€ MODAL: View Group Members â”€â”€ -->
<div class="chat-modal-overlay" id="groupInfoModal" role="dialog" aria-modal="true" aria-labelledby="infoModalName">
    <div class="chat-modal-box">
        <div class="chat-modal-head">
            <div class="chat-modal-title">
                <span id="infoModalEmoji">⚽</span>
                <span id="infoModalName">Group Members</span>
            </div>
            <button type="button" onclick="closeGroupInfoModal()" style="background:transparent;border:none;color:#fff;font-size:20px;cursor:pointer;">&times;</button>
        </div>
        <div class="chat-modal-body">
            <p id="infoModalDesc" style="font-size:13px;color:var(--text-muted);margin:0 0 14px;line-height:1.4;"></p>
            <div style="font-size:12px;font-weight:800;color:rgba(255,255,255,0.8);text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px;">
                Group Members (<span id="infoModalCount">0</span>)
            </div>
            <div id="infoModalMembersList" style="display:flex;flex-direction:column;gap:6px;"></div>
        </div>
        <div class="chat-modal-footer">
            <button type="button" onclick="closeGroupInfoModal()" style="background:rgba(255,255,255,0.08);border:none;color:#fff;padding:8px 16px;border-radius:10px;font-weight:700;font-size:13px;cursor:pointer;">Close</button>
        </div>
    </div>
</div>

<script>
const currentUserId = <?= $userId ?>;
let initialTargetUser = <?= $selectedUserId ?>;
let initialTargetGroup = <?= $selectedGroupId ?>;

let activeChatType = 'none'; // 'direct' or 'group'
let activeChatId = 0; // contact user ID or group ID
let activeGroupMeta = null;

let contactsData = [];
let groupsData = [];
let currentFilter = 'all'; // 'all', 'groups', 'direct'

let lastFetchedMsgId = 0;
let pollTimer = null;
let isSending = false;

function updateDirectHeaderStatus(contact) {
    const status = document.getElementById('headerStatus');
    const statusText = document.getElementById('headerStatusText');
    const headerAvatar = document.getElementById('headerAvatar');
    if (!status || !statusText) return;
    status.style.display = 'flex';
    if (!contact) {
        status.className = 'chat-target-status offline';
        statusText.innerHTML = '<span style="color:#94a3b8;font-weight:600;">⚪ Offline</span>';
        headerAvatar?.querySelector('.header-online-dot')?.remove();
        return;
    }
    const isOnline = Boolean(contact.is_online && contact.is_online !== '0' && contact.is_online !== 0);
    status.className = `chat-target-status${isOnline ? ' online' : ' offline'}`;
    statusText.innerHTML = isOnline 
        ? '<span style="color:#22c55e;font-weight:700;">🟢 Online Now</span>' 
        : '<span style="color:#94a3b8;font-weight:600;">⚪ Offline</span>';

    if (headerAvatar) {
        headerAvatar.querySelector('.header-online-dot')?.remove();
        headerAvatar.style.position = 'relative';
        const dot = document.createElement('span');
        dot.className = `header-online-dot ${isOnline ? 'online' : 'offline'}`;
        dot.title = isOnline ? 'Online Now' : 'Offline';
        headerAvatar.appendChild(dot);
    }
}

function updateGroupHeaderStatus(group) {
    const status = document.getElementById('headerStatus');
    const statusText = document.getElementById('headerStatusText');
    const headerAvatar = document.getElementById('headerAvatar');
    if (!status || !statusText) return;
    status.style.display = 'flex';
    status.className = 'chat-target-status group-status';
    const onlineCount = contactsData.filter(c => Boolean(c.is_online && c.is_online !== '0' && c.is_online !== 0)).length;
    statusText.innerHTML = `<span style="color:#22c55e;font-weight:700;">🟢 ${onlineCount} Online</span> <span style="color:var(--text-muted);font-size:11px;">(Kickstart Academy Squad)</span>`;
    headerAvatar?.querySelector('.header-online-dot')?.remove();
}

document.addEventListener('DOMContentLoaded', () => {
    loadChatData(true);
    pollTimer = setInterval(pollActiveChat, 2500);
});

/* â”€â”€ Fetch Contacts and Groups â”€â”€ */
async function loadChatData(initial = false) {
    try {
        const res = await fetch('../backend/chat_api.php?action=contacts');
        const data = await res.json();
        if (!data.success) return;

        contactsData = data.contacts || [];
        groupsData = data.groups || [];

        renderChatSidebar();
        if (activeChatType === 'direct') {
            updateDirectHeaderStatus(contactsData.find(contact => Number(contact.id) === Number(activeChatId)));
        } else if (activeChatType === 'group') {
            updateGroupHeaderStatus(groupsData.find(g => Number(g.id) === Number(activeChatId)));
        }

        const countEl = document.getElementById('totalChatsCount');
        if (countEl) countEl.textContent = (contactsData.length + groupsData.length);

        if (initial) {
            if (initialTargetGroup > 0) {
                const foundG = groupsData.find(g => g.id === initialTargetGroup);
                if (foundG) {
                    selectChat('group', foundG.id, false);
                    return;
                }
            }
            if (initialTargetUser > 0) {
                const foundU = contactsData.find(c => c.id === initialTargetUser);
                if (foundU) {
                    selectChat('direct', foundU.id, false);
                    return;
                }
            }

            // Default: pick the first group or first contact
            if (groupsData.length > 0) {
                selectChat('group', groupsData[0].id, false);
            } else if (contactsData.length > 0) {
                selectChat('direct', contactsData[0].id, false);
            }
        }
    } catch (err) {
        console.error('Failed to load chat data:', err);
    }
}

/* â”€â”€ Filter Tabs â”€â”€ */
function setChatFilter(filter) {
    currentFilter = filter;
    document.querySelectorAll('.chat-filter-btn').forEach(btn => btn.classList.remove('active'));
    if (filter === 'all') document.getElementById('tabAll')?.classList.add('active');
    if (filter === 'groups') document.getElementById('tabGroups')?.classList.add('active');
    if (filter === 'direct') document.getElementById('tabDirect')?.classList.add('active');
    renderChatSidebar();
}

function filterChatList() {
    renderChatSidebar();
}

/* â”€â”€ Render Contacts & Groups Sidebar â”€â”€ */
function renderChatSidebar() {
    const container = document.getElementById('contactsList');
    if (!container) return;

    const q = (document.getElementById('contactSearch')?.value || '').toLowerCase().trim();

    // Prepare unified list
    let list = [];

    if (currentFilter === 'all' || currentFilter === 'groups') {
        groupsData.forEach(g => {
            if (!q || g.name.toLowerCase().includes(q) || (g.description && g.description.toLowerCase().includes(q))) {
                list.push({ ...g, type: 'group' });
            }
        });
    }

    if (currentFilter === 'all' || currentFilter === 'direct') {
        contactsData.forEach(c => {
            if (!q || c.name.toLowerCase().includes(q) || (c.position && c.position.toLowerCase().includes(q)) || (c.role && c.role.toLowerCase().includes(q))) {
                list.push({ ...c, type: 'direct' });
            }
        });
    }

    // Sort list by latest timestamp descending
    list.sort((a, b) => {
        // Groups or contacts with unread first
        const unreadA = a.unread || 0;
        const unreadB = b.unread || 0;
        if (unreadA > 0 && unreadB === 0) return -1;
        if (unreadB > 0 && unreadA === 0) return 1;

        const timeA = a.last_timestamp || 0;
        const timeB = b.last_timestamp || 0;
        return timeB - timeA;
    });

    if (list.length === 0) {
        container.innerHTML = `
            <div style="padding:30px 16px;text-align:center;color:var(--text-muted);font-size:13px;">
                No conversations found.
            </div>
        `;
        return;
    }

    container.innerHTML = list.map(item => {
        if (item.type === 'group') {
            const isActive = (activeChatType === 'group' && activeChatId === item.id);
            const prefix = item.last_is_me ? 'You: ' : (item.last_sender_name ? `${escapeHtml(item.last_sender_name.split(' ')[0])}: ` : '');
            const previewText = item.last_message ? escapeHtml(prefix + item.last_message) : 'Start a group chat';

            return `
                <div class="contact-item ${isActive ? 'active' : ''}" id="chat-item-group-${item.id}" onclick="selectChat('group', ${item.id})">
                    <div class="contact-avatar-wrap group-avatar">
                        <span>${escapeHtml(item.avatar_emoji || '⚽')}</span>
                        <span class="group-badge-icon" title="Group Chat">👥</span>
                    </div>
                    <div class="contact-info">
                        <div class="contact-name-row">
                            <span class="contact-name">${escapeHtml(item.name)}</span>
                            <span class="contact-time">${item.last_time || ''}</span>
                        </div>
                        <div class="contact-preview-row">
                            <span class="contact-preview">${previewText}</span>
                        </div>
                        <div style="margin-top:3px;display:flex;align-items:center;gap:6px;">
                            <span class="contact-badge-role role-group">Group Chat</span>
                            <span style="font-size:10px;color:var(--text-muted);">👥 ${item.member_count} members</span>
                        </div>
                    </div>
                </div>
            `;
        } else {
            // Direct Contact
            const isActive = (activeChatType === 'direct' && activeChatId === item.id);
            const avatarContent = item.picture
                ? `<img src="${item.picture}" alt="${escapeHtml(item.name)}">`
                : escapeHtml(item.avatar || '⚽');

            const roleBadge = (item.role === 'coach' || item.role === 'admin')
                ? `<span class="contact-badge-role role-coach">Coach</span>`
                : `<span class="contact-badge-role role-player">#${item.jersey} ${escapeHtml(item.position || 'Player')}</span>`;

            const unreadBadge = item.unread > 0
                ? `<span class="unread-pill">${item.unread}</span>`
                : '';

            const prefix = item.last_is_me ? 'You: ' : '';
            const previewText = item.last_message ? escapeHtml(prefix + item.last_message) : 'Start chatting';

            return `
                <div class="contact-item ${isActive ? 'active' : ''}" id="chat-item-direct-${item.id}" onclick="selectChat('direct', ${item.id})">
                    <div class="contact-avatar-wrap">
                        ${avatarContent}
                        <span class="online-dot ${item.is_online ? '' : 'offline'}" title="${item.is_online ? 'Online' : 'Offline'}"></span>
                    </div>
                    <div class="contact-info">
                        <div class="contact-name-row">
                            <span class="contact-name" onclick="event.stopPropagation(); window.location.href='profile.php?id=${item.id}'" title="View profile" style="cursor:pointer;">${escapeHtml(item.name)}</span>
                            <span class="contact-time">${item.last_time || ''}</span>
                        </div>
                        <div class="contact-preview-row">
                            <span class="contact-preview">${previewText}</span>
                            ${unreadBadge}
                        </div>
                        <div style="margin-top:3px;display:flex;align-items:center;gap:6px;">
                            ${roleBadge}
                            <span class="contact-presence ${item.is_online ? 'online' : 'offline'}">${item.is_online ? 'Online' : 'Offline'}</span>
                        </div>
                    </div>
                </div>
            `;
        }
    }).join('');
}

/* â”€â”€ Select Chat (Direct or Group) â”€â”€ */
function selectChat(type, id, switchMobile = true) {
    activeChatType = type;
    activeChatId = id;
    lastFetchedMsgId = 0;

    // Highlight active in list
    document.querySelectorAll('.contact-item').forEach(el => el.classList.remove('active'));
    const activeEl = document.getElementById(`chat-item-${type}-${id}`);
    if (activeEl) activeEl.classList.add('active');

    const headerName = document.getElementById('headerName');
    const headerStatus = document.getElementById('headerStatus');
    const headerStatusText = document.getElementById('headerStatusText');
    const headerAvatar = document.getElementById('headerAvatar');
    const headerRoleBadge = document.getElementById('headerRoleBadge');
    const headerGroupInfoBtn = document.getElementById('headerGroupInfoBtn');

    if (type === 'group') {
        const group = groupsData.find(g => g.id === id);
        headerName.textContent = group ? group.name : 'Group Chat';
        headerAvatar.className = 'contact-avatar-wrap group-avatar';
        headerAvatar.innerHTML = `<span>${group ? escapeHtml(group.avatar_emoji || '⚽') : '⚽'}</span>`;
        headerAvatar.style.cursor = 'default';
        headerAvatar.title = '';
        headerAvatar.onclick = null;

        headerRoleBadge.textContent = 'Group Chat';
        headerRoleBadge.className = 'contact-badge-role role-group';
        headerRoleBadge.style.display = 'inline-block';

        headerGroupInfoBtn.classList.remove('is-hidden');
        headerGroupInfoBtn.style.setProperty('display', 'inline-flex', 'important');
        updateGroupHeaderStatus(group);
        headerStatus.onclick = null;
        headerStatus.onkeydown = null;
        headerStatus.removeAttribute('role');
        headerStatus.removeAttribute('tabindex');
        headerStatus.removeAttribute('aria-haspopup');
        headerStatus.removeAttribute('aria-controls');
        headerStatus.removeAttribute('aria-label');
    } else {
        const contact = contactsData.find(c => c.id === id);
        headerName.textContent = contact ? contact.name : 'Direct Chat';
        headerAvatar.className = 'contact-avatar-wrap';
        if (contact && contact.picture) {
            headerAvatar.innerHTML = `<img src="${contact.picture}" alt="${escapeHtml(contact.name)}">`;
        } else {
            headerAvatar.textContent = contact ? (contact.avatar || '⚽') : '⚽';
        }

        if (contact) {
            headerAvatar.style.cursor = 'pointer';
            headerAvatar.title = `View ${contact.name}'s profile`;
            headerAvatar.onclick = () => { window.location.href = `profile.php?id=${contact.id}`; };

            contact.unread = 0;
            if (contact.role === 'coach' || contact.role === 'admin') {
                const coachPosition = String(contact.position || '').trim();
                headerRoleBadge.textContent = coachPosition || (contact.role === 'admin' ? 'Admin' : 'Coach');
                headerRoleBadge.className = 'contact-badge-role role-coach';
            } else {
                headerRoleBadge.textContent = `#${contact.jersey} ${contact.position || 'Player'}`;
                headerRoleBadge.className = 'contact-badge-role role-player';
            }
            headerRoleBadge.style.display = 'inline-block';
        } else {
            headerAvatar.style.cursor = 'default';
            headerAvatar.title = '';
            headerAvatar.onclick = null;
        }

        headerGroupInfoBtn.classList.add('is-hidden');
        headerGroupInfoBtn.style.setProperty('display', 'none', 'important');
        updateDirectHeaderStatus(contact);
        headerStatus.onclick = null;
        headerStatus.onkeydown = null;
        headerStatus.removeAttribute('role');
        headerStatus.removeAttribute('tabindex');
        headerStatus.removeAttribute('aria-haspopup');
        headerStatus.removeAttribute('aria-controls');
        headerStatus.removeAttribute('aria-label');
    }

    if (switchMobile) {
        document.getElementById('chatAppContainer').classList.add('chat-active-mobile');
    }

    const input = document.getElementById('messageInput');
    if (input) {
        input.disabled = false;
        input.placeholder = `Message ${headerName.textContent}...`;
    }
    const sendBtn = document.getElementById('sendBtn');
    if (sendBtn) {
        sendBtn.disabled = false;
        sendBtn.title = 'Send message (Enter)';
    }

    loadActiveMessages(true);

    // Attach real-time Firestore listener on frontend
    if (window.KickstartFirebase && typeof window.KickstartFirebase.init === 'function') {
        if (type === 'direct') {
            KickstartFirebase.listenDirectMessages(currentUserId, id, handleRealtimeMessage);
        } else if (type === 'group') {
            KickstartFirebase.listenGroupMessages(id, handleRealtimeGroupMessage);
        }
    }
}

function handleRealtimeMessage(fbMsg) {
    if (activeChatType !== 'direct') return;
    if (activeChatId !== fbMsg.sender_id && activeChatId !== fbMsg.receiver_id) return;
    if (document.getElementById(`msg-${fbMsg.id}`)) return;

    const isMe = (fbMsg.sender_id === currentUserId);
    const cTime = fbMsg.created_at ? new Date(fbMsg.created_at) : new Date();
    const formattedTime = cTime.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });

    const stream = document.getElementById('chatStream');
    const empty = document.querySelector('.chat-empty-state');
    if (empty) empty.remove();

    stream.appendChild(createMessageElement({
        id: fbMsg.id,
        sender_id: fbMsg.sender_id,
        receiver_id: fbMsg.receiver_id,
        message: fbMsg.message,
        created_at: fbMsg.created_at,
        time: formattedTime,
        date: cTime.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
        is_me: isMe
    }, false));

    if (fbMsg.id > lastFetchedMsgId) {
        lastFetchedMsgId = fbMsg.id;
    }
    scrollToBottom();
}

function handleRealtimeGroupMessage(fbMsg) {
    if (activeChatType !== 'group' || activeChatId !== fbMsg.group_id) return;
    if (document.getElementById(`msg-${fbMsg.id}`)) return;

    const isMe = (fbMsg.sender_id === currentUserId);
    const cTime = fbMsg.created_at ? new Date(fbMsg.created_at) : new Date();
    const formattedTime = cTime.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    const sender = contactsData.find(c => c.id === fbMsg.sender_id) || {};

    const stream = document.getElementById('chatStream');
    const empty = document.querySelector('.chat-empty-state');
    if (empty) empty.remove();

    stream.appendChild(createMessageElement({
        id: fbMsg.id,
        group_id: fbMsg.group_id,
        sender_id: fbMsg.sender_id,
        sender_name: sender.name || 'Team Member',
        sender_role: sender.role || 'player',
        sender_avatar: sender.avatar || '⚽',
        sender_picture: sender.picture || null,
        sender_jersey: sender.jersey || 10,
        sender_position: sender.position || 'Player',
        message: fbMsg.message,
        created_at: fbMsg.created_at,
        time: formattedTime,
        date: cTime.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }),
        is_me: isMe
    }, true));

    if (fbMsg.id > lastFetchedMsgId) {
        lastFetchedMsgId = fbMsg.id;
    }
    scrollToBottom();
}

function showContactsView() {
    document.getElementById('chatAppContainer').classList.remove('chat-active-mobile');
}

/* â”€â”€ Load Messages for Active Chat â”€â”€ */
async function loadActiveMessages(fullReload = false) {
    if (!activeChatId || activeChatType === 'none') return;

    try {
        let url = '';
        if (activeChatType === 'group') {
            url = fullReload
                ? `../backend/chat_api.php?action=group_fetch&group_id=${activeChatId}`
                : `../backend/chat_api.php?action=group_fetch&group_id=${activeChatId}&after_id=${lastFetchedMsgId}`;
        } else {
            url = fullReload
                ? `../backend/chat_api.php?action=fetch&with_id=${activeChatId}`
                : `../backend/chat_api.php?action=fetch&with_id=${activeChatId}&after_id=${lastFetchedMsgId}`;
        }

        const res = await fetch(url);
        const data = await res.json();
        if (!data.success) return;

        if (activeChatType === 'group' && data.group) {
            activeGroupMeta = data.group;
        }

        const stream = document.getElementById('chatStream');

        if (fullReload) {
            if (!data.messages || data.messages.length === 0) {
                const targetTitle = document.getElementById('headerName').textContent || 'this chat';
                stream.innerHTML = `
                    <div class="chat-empty-state">
                        <div class="chat-empty-icon">${activeChatType === 'group' ? '👥' : '⚽'}</div>
                        <div class="chat-empty-title">Start the conversation!</div>
                        <div class="chat-empty-desc">
                            There are no messages in <strong>${escapeHtml(targetTitle)}</strong> yet. Type a message to get started.
                        </div>
                    </div>
                `;
                lastFetchedMsgId = 0;
                return;
            }

            stream.innerHTML = '';
            let lastDate = '';

            data.messages.forEach(msg => {
                if (msg.date !== lastDate) {
                    stream.appendChild(createDateDivider(msg.date));
                    lastDate = msg.date;
                }
                stream.appendChild(createMessageElement(msg, activeChatType === 'group'));
                if (msg.id > lastFetchedMsgId) {
                    lastFetchedMsgId = msg.id;
                }
            });

            scrollToBottom();
        } else {
            // Append incremental
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    stream.appendChild(createMessageElement(msg, activeChatType === 'group'));
                    if (msg.id > lastFetchedMsgId) {
                        lastFetchedMsgId = msg.id;
                    }
                });
                scrollToBottom();
            }
        }
    } catch (err) {
        console.error('Failed to load messages:', err);
    }
}

/* â”€â”€ Periodic Poller â”€â”€ */
async function pollActiveChat() {
    if (!activeChatId || activeChatType === 'none') return;
    await loadActiveMessages(false);
    await loadChatData(false);
}

function refreshActiveChat() {
    const btn = document.getElementById('headerRefreshBtn');
    if (btn) {
        btn.classList.add('spinning');
        setTimeout(() => btn.classList.remove('spinning'), 600);
    }
    if (activeChatId && activeChatType !== 'none') {
        loadActiveMessages(true);
    }
    loadChatData(false);
}

/* â”€â”€ Create Message Element (Messenger Style) â”€â”€ */
function createMessageElement(msg, isGroup = false) {
    const div = document.createElement('div');
    div.className = `msg-row ${msg.is_me ? 'outgoing' : 'incoming'}`;
    div.id = `msg-${msg.id}`;

    const checkIcon = msg.is_me ? '<span style="color:var(--green);font-size:11px;">✓✓</span>' : '';

    if (!msg.is_me) {
        // Incoming message (Direct or Group): show sender's avatar
        let senderPic = msg.sender_picture;
        let senderAvatar = msg.sender_avatar;
        let senderName = msg.sender_name;
        let senderRole = msg.sender_role;
        let senderJersey = msg.sender_jersey;

        if (!isGroup) {
            const activeContact = contactsData.find(c => c.id === activeChatId);
            if (activeContact) {
                senderPic = activeContact.picture;
                senderAvatar = activeContact.avatar;
                senderName = activeContact.name;
                senderRole = activeContact.role;
                senderJersey = activeContact.jersey;
            }
        }

        const avatarContent = senderPic
            ? `<img src="${senderPic}" alt="${escapeHtml(senderName || '')}">`
            : escapeHtml(senderAvatar || '⚽');

        const roleClass = (senderRole === 'coach' || senderRole === 'admin') ? 'coach' : 'player';
        const roleLabel = (senderRole === 'coach' || senderRole === 'admin') ? 'Coach' : `#${senderJersey || 10}`;

        let senderIsOnline = false;
        const sId = Number(msg.sender_id || (activeContact ? activeContact.id : 0));
        const senderContact = contactsData.find(c => Number(c.id) === sId);
        if (senderContact) {
            senderIsOnline = Boolean(senderContact.is_online && senderContact.is_online !== '0' && senderContact.is_online !== 0);
        }

        div.innerHTML = `
            <div class="msg-sender-avatar" style="position:relative;" title="${escapeHtml(senderName || '')} (${senderIsOnline ? 'Online' : 'Offline'})">
                ${avatarContent}
                <span class="msg-online-dot ${senderIsOnline ? 'online' : 'offline'}" title="${senderIsOnline ? 'Online' : 'Offline'}"></span>
            </div>
            <div class="msg-content-wrap">
                ${isGroup ? `
                <div class="msg-sender-name ${roleClass}">
                    <span>${escapeHtml(senderName || 'Member')}</span>
                    <span style="font-size:9px;opacity:0.8;font-weight:700;">[${roleLabel}]</span>
                    ${senderIsOnline ? '<span style="color:#22c55e;font-size:9px;font-weight:800;margin-left:4px;">● Online</span>' : ''}
                </div>
                ` : ''}
                <div class="msg-bubble">
                    <div class="msg-text">${formatMessageText(msg.message)}</div>
                    <div class="msg-meta">
                        <span>${msg.time}</span>
                    </div>
                </div>
            </div>
        `;
    } else {
        // Outgoing message (Sent by me)
        div.innerHTML = `
            <div class="msg-content-wrap">
                <div class="msg-bubble">
                    <div class="msg-text">${formatMessageText(msg.message)}</div>
                    <div class="msg-meta">
                        <span>${msg.time}</span>
                        ${checkIcon}
                    </div>
                </div>
            </div>
        `;
    }

    return div;
}

function createDateDivider(dateStr) {
    const div = document.createElement('div');
    div.className = 'date-divider';
    div.textContent = dateStr;
    return div;
}

function scrollToBottom() {
    const stream = document.getElementById('chatStream');
    if (stream) {
        stream.scrollTop = stream.scrollHeight;
    }
}

/* â”€â”€ Send Message â”€â”€ */
async function handleSend(e) {
    if (e) e.preventDefault();
    if (!activeChatId || activeChatType === 'none') {
        alert('Please select a player, coach, or group from the sidebar first.');
        return;
    }
    if (isSending) return;

    const input = document.getElementById('messageInput');
    const text = (input?.value || '').trim();
    if (!text) return;

    isSending = true;
    const sendBtn = document.getElementById('sendBtn');
    if (sendBtn) sendBtn.disabled = true;

    try {
        const formData = new FormData();

        let apiAction = '';
        if (activeChatType === 'group') {
            apiAction = 'group_send';
            formData.append('action', 'group_send');
            formData.append('group_id', activeChatId);
            formData.append('message', text);
        } else {
            apiAction = 'send';
            formData.append('action', 'send');
            formData.append('receiver_id', activeChatId);
            formData.append('message', text);
        }

        const res = await fetch('../backend/chat_api.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success && data.message) {
            input.value = '';
            input.style.height = 'auto';

            // Remove empty state if present
            const empty = document.querySelector('.chat-empty-state');
            if (empty) empty.remove();

            const stream = document.getElementById('chatStream');
            stream.appendChild(createMessageElement(data.message, activeChatType === 'group'));
            if (data.message.id > lastFetchedMsgId) {
                lastFetchedMsgId = data.message.id;
            }
            scrollToBottom();

            // Refresh preview
            loadChatData(false);
        } else {
            alert(data.error || 'Could not send the message.');
        }
    } catch (err) {
        console.error('Error sending message:', err);
    } finally {
        isSending = false;
        if (sendBtn) sendBtn.disabled = false;
        input.focus();
    }
}

function handleKeyDown(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        handleSend();
    }
}

function insertQuickMsg(text) {
    const input = document.getElementById('messageInput');
    if (input) {
        input.value = text;
        input.focus();
    }
}

function insertQuickEmoji(emoji) {
    const input = document.getElementById('messageInput');
    if (!input) return;
    if (!activeChatId || activeChatType === 'none') {
        alert('Please select a player, coach, or group from the sidebar first.');
        return;
    }
    const start = input.selectionStart ?? input.value.length;
    const end = input.selectionEnd ?? input.value.length;
    const val = input.value;
    input.value = val.substring(0, start) + emoji + val.substring(end);
    const newPos = start + emoji.length;
    input.selectionStart = input.selectionEnd = newPos;
    input.focus();
}

/* â”€â”€ Create Group Modal â”€â”€ */
async function openCreateGroupModal() {
    const modal = document.getElementById('createGroupModal');
    if (modal) modal.classList.add('active');

    // Load users for checklist
    const container = document.getElementById('createGroupMembersList');
    if (!container) return;

    container.innerHTML = '<div style="padding:12px;text-align:center;color:var(--text-muted);font-size:12px;">Loading members...</div>';

    try {
        const res = await fetch('../backend/chat_api.php?action=all_users');
        const data = await res.json();
        if (!data.success || !data.users) {
            container.innerHTML = '<div style="padding:10px;text-align:center;color:var(--text-muted);">No members found.</div>';
            return;
        }

        container.innerHTML = data.users.map(u => {
            const roleBadge = (u.role === 'coach' || u.role === 'admin')
                ? `<span style="font-size:9.5px;color:var(--green);font-weight:800;background:rgba(184,255,101,0.15);padding:1px 6px;border-radius:4px;">Coach</span>`
                : `<span style="font-size:9.5px;color:#2dd4bf;font-weight:800;background:rgba(45,212,191,0.15);padding:1px 6px;border-radius:4px;">#${u.jersey} Player</span>`;

            return `
                <label class="member-check-item">
                    <input type="checkbox" name="group_members[]" value="${u.id}" checked>
                    <div style="width:26px;height:26px;border-radius:50%;background:#1b382c;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:800;color:var(--green);overflow:hidden;flex-shrink:0;">
                        ${u.picture ? `<img src="${u.picture}" style="width:100%;height:100%;object-fit:cover;">` : escapeHtml(u.avatar || '⚽')}
                    </div>
                    <span style="font-size:12.5px;font-weight:700;color:#fff;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                        ${escapeHtml(u.name)}
                    </span>
                    ${roleBadge}
                </label>
            `;
        }).join('');
    } catch (err) {
        console.error('Error loading users for group:', err);
        container.innerHTML = '<div style="padding:10px;text-align:center;color:red;">Error loading users.</div>';
    }
}

function closeCreateGroupModal() {
    document.getElementById('createGroupModal')?.classList.remove('active');
}

function selectEmoji(el, emoji) {
    document.querySelectorAll('.emoji-option').forEach(e => e.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('newGroupEmoji').value = emoji;
}

function selectAllMembersCheck(check) {
    document.querySelectorAll('input[name="group_members[]"]').forEach(cb => cb.checked = check);
}

async function handleCreateGroupSubmit(e) {
    e.preventDefault();
    const name = (document.getElementById('newGroupName')?.value || '').trim();
    const desc = (document.getElementById('newGroupDesc')?.value || '').trim();
    const emoji = document.getElementById('newGroupEmoji')?.value || '⚽';

    const checkedBoxes = document.querySelectorAll('input[name="group_members[]"]:checked');
    const memberIds = Array.from(checkedBoxes).map(cb => cb.value);

    if (!name) {
        alert('Please enter a group name.');
        return;
    }

    const btn = document.getElementById('btnSubmitGroup');
    btn.disabled = true;
    btn.textContent = 'Creating... ⏳';

    try {
        const formData = new FormData();
        formData.append('action', 'create_group');
        formData.append('name', name);
        formData.append('description', desc);
        formData.append('avatar_emoji', emoji);
        memberIds.forEach(id => formData.append('members[]', id));

        const res = await fetch('../backend/chat_api.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success && data.group_id) {
            closeCreateGroupModal();
            document.getElementById('newGroupName').value = '';
            document.getElementById('newGroupDesc').value = '';

            await loadChatData(false);
            selectChat('group', data.group_id, true);
        } else {
            alert(data.error || 'Could not create the group chat.');
        }
    } catch (err) {
        console.error('Error creating group:', err);
        alert('Could not create group. Please try again.');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Create Group';
    }
}

/* â”€â”€ Group Members Info Modal â”€â”€ */
function openGroupInfoModal() {
    if (!activeGroupMeta || activeChatType !== 'group') return;

    document.getElementById('infoModalName').textContent = activeGroupMeta.name;
    document.getElementById('infoModalEmoji').textContent = activeGroupMeta.avatar_emoji || '⚽';
    document.getElementById('infoModalDesc').textContent = activeGroupMeta.description || 'Official Kickstart group chat.';
    document.getElementById('infoModalCount').textContent = activeGroupMeta.member_count || (activeGroupMeta.members ? activeGroupMeta.members.length : 0);

    const listContainer = document.getElementById('infoModalMembersList');
    if (!listContainer) return;

    if (activeGroupMeta.members && activeGroupMeta.members.length > 0) {
        listContainer.innerHTML = activeGroupMeta.members.map(m => {
            const isMe = (m.id === currentUserId);
            const roleBadge = (m.role === 'coach' || m.role === 'admin')
                ? `<span class="contact-badge-role role-coach">Coach</span>`
                : `<span class="contact-badge-role role-player">#${m.jersey} ${escapeHtml(m.position || 'Player')}</span>`;

            const dmBtn = !isMe
                ? `<button type="button" onclick="closeGroupInfoModal(); selectChat('direct', ${m.id});" class="btn-member-chat" title="Send direct message">💬 Chat</button>`
                : `<span style="font-size:11px;color:var(--text-muted);font-weight:700;">(You)</span>`;

            return `
                <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 10px;background:rgba(255,255,255,0.04);border-radius:10px;border:1px solid rgba(255,255,255,0.06);">
                    <div style="display:flex;align-items:center;gap:10px;">
                        <div style="width:34px;height:34px;border-radius:50%;background:#19382b;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:800;color:var(--green);overflow:hidden;">
                            ${m.picture ? `<img src="${m.picture}" style="width:100%;height:100%;object-fit:cover;">` : escapeHtml(m.avatar || '⚽')}
                        </div>
                        <div>
                            <a href="profile.php?id=${m.id}" style="font-size:13px;font-weight:700;color:#fff;text-decoration:none;">${escapeHtml(m.name)}</a>
                            <div style="margin-top:2px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                ${roleBadge}
                                <span class="contact-presence ${m.is_online ? 'online' : 'offline'}">${m.is_online ? 'Online' : 'Offline'}</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        ${dmBtn}
                    </div>
                </div>
            `;
        }).join('');
    } else {
        listContainer.innerHTML = '<div style="padding:12px;text-align:center;color:var(--text-muted);">No members found.</div>';
    }

    document.getElementById('groupInfoModal')?.classList.add('active');
}

function closeGroupInfoModal() {
    document.getElementById('groupInfoModal')?.classList.remove('active');
}

// Close modals on Escape key or backdrop click
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeCreateGroupModal();
        closeGroupInfoModal();
    }
});
window.addEventListener('click', (e) => {
    if (e.target && e.target.classList && e.target.classList.contains('chat-modal-overlay')) {
        closeCreateGroupModal();
        closeGroupInfoModal();
    }
});

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function formatMessageText(text) {
    const safe = escapeHtml(text);
    return safe.replace(/\n/g, '<br>');
}
</script>

</body>
</html>
