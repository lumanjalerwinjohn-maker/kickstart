<!-- Floating Kickstart Messenger Widget (Pictures, Videos, Voice/Video Calls, Group Chats) -->
<style>
.ks-float-chat-btn {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1200;
    width: 58px;
    height: 58px;
    border-radius: 50%;
    border: 1.5px solid rgba(243, 178, 51, 0.6);
    background: linear-gradient(135deg, #7c183d 0%, #3d091d 100%);
    color: #f3b233;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5), 0 0 22px rgba(243, 178, 51, 0.25);
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease;
    touch-action: none;
    user-select: none;
}
.ks-float-chat-btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6), 0 0 28px rgba(243, 178, 51, 0.38);
}
.ks-float-chat-badge {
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
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #16060d;
}
.ks-float-chat-box {
    position: fixed;
    right: 22px;
    bottom: 90px;
    z-index: 1200;
    width: 380px;
    max-width: calc(100vw - 24px);
    height: 540px;
    max-height: calc(100vh - 112px);
    border-radius: 22px;
    background: linear-gradient(180deg, rgba(28, 10, 19, 0.98) 0%, rgba(16, 6, 11, 0.99) 100%);
    backdrop-filter: blur(22px);
    border: 1px solid rgba(243, 178, 51, 0.28);
    box-shadow: 0 26px 64px rgba(0, 0, 0, 0.72), 0 0 0 1px rgba(255, 255, 255, 0.04) inset;
    display: none;
    flex-direction: column;
    overflow: hidden;
    font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
    color: #f8fafc;
}
.ks-float-chat-box.open {
    display: flex;
    animation: ksFloatChatIn 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
@keyframes ksFloatChatIn {
    from { opacity: 0; transform: translateY(14px) scale(0.96); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

/* Header */
.ks-fc-header {
    padding: 12px 14px;
    background: linear-gradient(135deg, rgba(104, 19, 51, 0.94), rgba(45, 7, 22, 0.97));
    border-bottom: 1px solid rgba(243, 178, 51, 0.2);
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
    cursor: grab;
    touch-action: none;
    user-select: none;
}
.ks-fc-header.dragging { cursor: grabbing; }
.ks-fc-icon-btn {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #f3b233;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s ease, transform 0.15s ease;
    flex-shrink: 0;
}
.ks-fc-icon-btn:hover {
    background: rgba(243, 178, 51, 0.22);
    transform: scale(1.06);
}
.ks-fc-head-avatar {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(243, 178, 51, 0.16);
    border: 1px solid rgba(243, 178, 51, 0.45);
    color: #f3b233;
    font-weight: 800;
    font-size: 13px;
    display: none;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}
.ks-fc-head-avatar img { width: 100%; height: 100%; object-fit: cover; }
.ks-fc-title {
    flex: 1;
    min-width: 0;
}
.ks-fc-title-main {
    display: block;
    font-size: 14.5px;
    font-weight: 800;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-sub {
    display: block;
    font-size: 11px;
    font-weight: 600;
    color: #2dd4bf;
}
.ks-fc-new-grp-btn {
    padding: 6px 11px;
    border-radius: 999px;
    border: 1px solid rgba(243, 178, 51, 0.45);
    background: rgba(243, 178, 51, 0.14);
    color: #f3b233;
    font-size: 11.5px;
    font-weight: 800;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: background 0.15s ease;
}
.ks-fc-new-grp-btn:hover { background: rgba(243, 178, 51, 0.26); }
.ks-fc-close {
    background: transparent;
    border: none;
    color: rgba(255, 255, 255, 0.72);
    font-size: 22px;
    line-height: 1;
    cursor: pointer;
    padding: 2px 5px;
}
.ks-fc-close:hover { color: #fff; }

/* Search + Active Strip */
.ks-fc-search-wrap {
    padding: 10px 12px 6px;
}
.ks-fc-search {
    width: 100%;
    padding: 9px 14px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.06);
    color: #fff;
    font-size: 12.5px;
    outline: none;
}
.ks-fc-search:focus { border-color: rgba(243, 178, 51, 0.55); background: rgba(255, 255, 255, 0.09); }
.ks-fc-active-strip {
    display: flex;
    gap: 10px;
    padding: 6px 12px 8px;
    overflow-x: auto;
    scrollbar-width: none;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
}
.ks-fc-active-strip::-webkit-scrollbar { display: none; }
.ks-fc-story {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    width: 52px;
    flex-shrink: 0;
    cursor: pointer;
}
.ks-fc-story-ring {
    position: relative;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    padding: 2px;
    background: linear-gradient(135deg, #2dd4bf, #f3b233);
}
.ks-fc-story-inner {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: #2b0917;
    color: #f3b233;
    font-weight: 800;
    font-size: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 2px solid #16060d;
}
.ks-fc-story-inner img { width: 100%; height: 100%; object-fit: cover; }
.ks-fc-story-name {
    font-size: 10.5px;
    color: rgba(255, 255, 255, 0.78);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 52px;
    text-align: center;
}

/* Contacts & Groups List */
.ks-fc-list, .ks-fc-messages {
    flex: 1;
    overflow-y: auto;
    padding: 6px 10px 12px;
}
.ks-fc-section-label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: rgba(243, 178, 51, 0.78);
    padding: 8px 6px 4px;
}
.ks-fc-item {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 9px 10px;
    border-radius: 14px;
    cursor: pointer;
    transition: background 0.15s ease;
}
.ks-fc-item:hover { background: rgba(255, 255, 255, 0.07); }
.ks-fc-avatar {
    position: relative;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c183d, #420b20);
    border: 1.5px solid rgba(243, 178, 51, 0.42);
    color: #f3b233;
    font-weight: 800;
    font-size: 15px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
}
.ks-fc-avatar img { width: 100%; height: 100%; object-fit: cover; }
.ks-fc-online-dot {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #2dd4bf;
    border: 2px solid #16060d;
}
.ks-fc-item-body { flex: 1; min-width: 0; }
.ks-fc-item-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
.ks-fc-item-name {
    font-size: 13.5px;
    font-weight: 700;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-item-time { font-size: 10px; color: rgba(255, 255, 255, 0.45); flex-shrink: 0; }
.ks-fc-item-preview {
    font-size: 12px;
    color: rgba(255, 255, 255, 0.62);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-unread {
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 999px;
    background: #f3b233;
    color: #250814;
    font-size: 10.5px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

/* Thread Messages */
.ks-fc-thread-wrap, .ks-fc-group-wrap {
    display: none;
    flex: 1;
    flex-direction: column;
    min-height: 0;
}
.ks-fc-messages {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 12px;
}
.ks-fc-msg {
    max-width: 82%;
    padding: 9px 13px;
    border-radius: 18px;
    font-size: 13px;
    line-height: 1.42;
    word-wrap: break-word;
}
.ks-fc-msg.me {
    align-self: flex-end;
    background: linear-gradient(135deg, #f3b233 0%, #d99416 100%);
    color: #230611;
    font-weight: 600;
    border-bottom-right-radius: 5px;
}
.ks-fc-msg.them {
    align-self: flex-start;
    background: rgba(255, 255, 255, 0.09);
    color: #f8fafc;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-bottom-left-radius: 5px;
}
.ks-fc-msg-sender {
    font-size: 10.5px;
    font-weight: 800;
    color: #2dd4bf;
    margin-bottom: 3px;
}
.ks-fc-msg-media {
    margin-bottom: 5px;
    border-radius: 12px;
    overflow: hidden;
    background: rgba(0, 0, 0, 0.35);
}
.ks-fc-msg-media img {
    display: block;
    max-width: 100%;
    max-height: 210px;
    object-fit: cover;
    cursor: pointer;
}
.ks-fc-msg-media video {
    display: block;
    width: 100%;
    max-height: 220px;
    background: #000;
}
.ks-fc-msg-time {
    display: block;
    font-size: 9.5px;
    opacity: 0.65;
    margin-top: 4px;
    text-align: right;
}

/* Media Preview + Input Dock */
.ks-fc-media-preview {
    display: none;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    background: rgba(243, 178, 51, 0.1);
    border-top: 1px solid rgba(243, 178, 51, 0.25);
}
.ks-fc-media-thumb {
    width: 42px;
    height: 42px;
    border-radius: 8px;
    object-fit: cover;
    background: rgba(0, 0, 0, 0.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.ks-fc-media-meta { flex: 1; min-width: 0; font-size: 12px; }
.ks-fc-media-name {
    display: block;
    font-weight: 700;
    color: #fff;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-media-size { font-size: 10.5px; color: rgba(255, 255, 255, 0.6); }
.ks-fc-input-row {
    padding: 10px 10px 11px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(14, 5, 10, 0.92);
    display: flex;
    align-items: center;
    gap: 7px;
}
.ks-fc-attach-btn {
    width: 35px;
    height: 35px;
    border-radius: 50%;
    border: 1px solid rgba(243, 178, 51, 0.3);
    background: rgba(255, 255, 255, 0.07);
    color: #f3b233;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
}
.ks-fc-attach-btn:hover { background: rgba(243, 178, 51, 0.2); }
.ks-fc-input {
    flex: 1;
    padding: 9px 14px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.07);
    color: #fff;
    font-size: 12.5px;
    outline: none;
    min-width: 0;
}
.ks-fc-input:focus { border-color: rgba(243, 178, 51, 0.6); }
.ks-fc-send {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: none;
    background: linear-gradient(135deg, #f3b233, #d99416);
    color: #230611;
    font-weight: 900;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
}
.ks-fc-send:disabled { opacity: 0.55; cursor: wait; }
.ks-fc-empty {
    text-align: center;
    padding: 32px 16px;
    font-size: 12.5px;
    color: rgba(255, 255, 255, 0.55);
}

/* Create Group View */
.ks-fc-group-body {
    flex: 1;
    overflow-y: auto;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ks-fc-field-label {
    font-size: 11px;
    font-weight: 800;
    color: rgba(243, 178, 51, 0.85);
    text-transform: uppercase;
    letter-spacing: 0.06em;
}
.ks-fc-emoji-row {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
}
.ks-fc-emoji-pill {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.06);
    font-size: 17px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.ks-fc-emoji-pill.active {
    border-color: #f3b233;
    background: rgba(243, 178, 51, 0.22);
}
.ks-fc-member-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    max-height: 205px;
    overflow-y: auto;
}
.ks-fc-member-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 7px 9px;
    border-radius: 11px;
    background: rgba(255, 255, 255, 0.04);
    cursor: pointer;
}
.ks-fc-member-row:hover { background: rgba(255, 255, 255, 0.08); }
.ks-fc-member-row input { accent-color: #f3b233; width: 16px; height: 16px; }
.ks-fc-create-btn {
    margin: 10px 12px 12px;
    padding: 11px;
    border-radius: 12px;
    border: none;
    background: linear-gradient(135deg, #f3b233, #d99416);
    color: #230611;
    font-weight: 800;
    font-size: 13.5px;
    cursor: pointer;
}

/* Image Lightbox */
.ks-fc-lightbox {
    position: fixed;
    inset: 0;
    z-index: 2500;
    background: rgba(0, 0, 0, 0.88);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.ks-fc-lightbox.open { display: flex; }
.ks-fc-lightbox img { max-width: 95vw; max-height: 90vh; border-radius: 14px; }

/* WebRTC Call Overlay */
.ks-call-overlay {
    position: fixed;
    inset: 0;
    z-index: 2400;
    background: radial-gradient(circle at top, rgba(104, 19, 51, 0.94), rgba(14, 5, 10, 0.98));
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
}
.ks-call-overlay.open { display: flex; }
.ks-call-remote-video {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: none;
    background: #000;
}
.ks-call-local-video {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 140px;
    height: 190px;
    border-radius: 16px;
    object-fit: cover;
    border: 2px solid rgba(243, 178, 51, 0.7);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.55);
    display: none;
    background: #111;
    z-index: 2;
}
.ks-call-center {
    position: relative;
    z-index: 2;
    text-align: center;
    padding: 24px;
}
.ks-call-avatar {
    width: 106px;
    height: 106px;
    margin: 0 auto 16px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c183d, #3a091b);
    border: 3px solid #f3b233;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    font-weight: 800;
    color: #f3b233;
    overflow: hidden;
    box-shadow: 0 0 0 0 rgba(243, 178, 51, 0.55);
    animation: ksCallPulse 1.8s infinite;
}
.ks-call-avatar img { width: 100%; height: 100%; object-fit: cover; }
@keyframes ksCallPulse {
    0% { box-shadow: 0 0 0 0 rgba(243, 178, 51, 0.55); }
    70% { box-shadow: 0 0 0 22px rgba(243, 178, 51, 0); }
    100% { box-shadow: 0 0 0 0 rgba(243, 178, 51, 0); }
}
.ks-call-name { font-size: 22px; font-weight: 800; margin-bottom: 4px; }
.ks-call-status { font-size: 13.5px; color: #2dd4bf; font-weight: 600; }
.ks-call-controls {
    position: absolute;
    bottom: 34px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 12px 20px;
    border-radius: 999px;
    background: rgba(18, 6, 12, 0.78);
    backdrop-filter: blur(14px);
    border: 1px solid rgba(255, 255, 255, 0.14);
}
.ks-call-ctrl-btn {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    border: none;
    background: rgba(255, 255, 255, 0.14);
    color: #fff;
    font-size: 20px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.ks-call-ctrl-btn.off { background: rgba(243, 178, 51, 0.25); color: #f3b233; }
.ks-call-ctrl-btn.end { background: #ef4444; color: #fff; }
.ks-call-ctrl-btn.accept { background: #22c55e; color: #fff; }

/* Incoming Call Toast */
.ks-incoming-toast {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 2450;
    width: 330px;
    max-width: calc(100vw - 24px);
    padding: 14px 16px;
    border-radius: 18px;
    background: rgba(24, 9, 16, 0.97);
    border: 1.5px solid #f3b233;
    box-shadow: 0 20px 46px rgba(0, 0, 0, 0.65);
    display: none;
    align-items: center;
    gap: 12px;
    color: #fff;
}
.ks-incoming-toast.open { display: flex; }

@media (max-width: 520px) {
    .ks-float-chat-btn { right: 14px; bottom: 14px; width: 54px; height: 54px; }
    .ks-float-chat-box { right: 10px; left: 10px; width: auto; max-width: none; bottom: 76px; height: 74vh; }
    .ks-call-local-video { width: 105px; height: 145px; top: 14px; right: 14px; }
}
</style>

<button type="button" id="ksFloatChatToggle" class="ks-float-chat-btn" aria-label="Open Messenger" title="Kickstart Messenger">
    <svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
    <span id="ksFloatChatBadge" class="ks-float-chat-badge" style="<?= ($unreadMsgCount ?? 0) > 0 ? '' : 'display:none;' ?>">
        <?= ($unreadMsgCount ?? 0) > 99 ? '99+' : (int)($unreadMsgCount ?? 0) ?>
    </span>
</button>

<div id="ksFloatChatBox" class="ks-float-chat-box" role="dialog" aria-label="Kickstart Messenger">
    <div class="ks-fc-header">
        <button type="button" id="ksFcBack" class="ks-fc-icon-btn" style="display:none;" aria-label="Back">&#8592;</button>
        <div id="ksFcHeadAvatar" class="ks-fc-head-avatar"></div>
        <div class="ks-fc-title">
            <span id="ksFcTitleText" class="ks-fc-title-main">Messenger</span>
            <span id="ksFcSubText" class="ks-fc-sub">Team &amp; Coach Chat</span>
        </div>
        <button type="button" id="ksFcNewGroupBtn" class="ks-fc-new-grp-btn" title="Create Group Chat">+ Group</button>
        <button type="button" id="ksFcVoiceCallBtn" class="ks-fc-icon-btn" style="display:none;" title="Voice Call" aria-label="Voice Call">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
        </button>
        <button type="button" id="ksFcVideoCallBtn" class="ks-fc-icon-btn" style="display:none;" title="Video Call" aria-label="Video Call">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
        </button>
        <button type="button" id="ksFcDeleteGroupBtn" class="ks-fc-icon-btn" style="display:none;color:#f87171;border-color:rgba(248,113,113,0.35);" title="Delete Group Chat" aria-label="Delete Group Chat">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
        <button type="button" id="ksFcClose" class="ks-fc-close" aria-label="Close">&times;</button>
    </div>

    <!-- View 1: Contacts & Groups -->
    <div id="ksFcListView" style="display:flex;flex-direction:column;flex:1;min-height:0;">
        <div class="ks-fc-search-wrap">
            <input type="text" id="ksFcSearch" class="ks-fc-search" placeholder="Search players, coaches, or groups...">
        </div>
        <div id="ksFcActiveStrip" class="ks-fc-active-strip" style="display:none;"></div>
        <div id="ksFcList" class="ks-fc-list">
            <div class="ks-fc-empty">Loading conversations...</div>
        </div>
    </div>

    <!-- View 2: Active Thread -->
    <div id="ksFcThreadView" class="ks-fc-thread-wrap">
        <div id="ksFcMessages" class="ks-fc-messages"></div>
        <div id="ksFcMediaPreview" class="ks-fc-media-preview">
            <div id="ksFcMediaThumb" class="ks-fc-media-thumb">📷</div>
            <div class="ks-fc-media-meta">
                <span id="ksFcMediaName" class="ks-fc-media-name"></span>
                <span id="ksFcMediaSize" class="ks-fc-media-size"></span>
            </div>
            <button type="button" id="ksFcClearMedia" class="ks-fc-close" style="font-size:18px;">&times;</button>
        </div>
        <form id="ksFcForm" class="ks-fc-input-row">
            <input type="file" id="ksFcFileInput" accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime" style="display:none;">
            <button type="button" id="ksFcAttachBtn" class="ks-fc-attach-btn" title="Send Picture or Video" aria-label="Attach Picture or Video">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            </button>
            <input type="text" id="ksFcInput" class="ks-fc-input" placeholder="Aa" maxlength="3000" autocomplete="off">
            <button type="submit" id="ksFcSendBtn" class="ks-fc-send" aria-label="Send">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>
            </button>
        </form>
    </div>

    <!-- View 3: Create Group Chat -->
    <div id="ksFcGroupView" class="ks-fc-group-wrap">
        <div class="ks-fc-group-body">
            <div>
                <span class="ks-fc-field-label">Group Name</span>
                <input type="text" id="ksFcGroupName" class="ks-fc-search" style="margin-top:5px;" placeholder="e.g. U-18 Strikers Squad" maxlength="100">
            </div>
            <div>
                <span class="ks-fc-field-label">Group Icon</span>
                <div class="ks-fc-emoji-row" id="ksFcEmojiRow" style="margin-top:5px;">
                    <button type="button" class="ks-fc-emoji-pill active" data-emoji="⚽">⚽</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🏆">🏆</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🔥">🔥</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="👟">👟</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🛡️">🛡️</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🎯">🎯</button>
                </div>
            </div>
            <div>
                <span class="ks-fc-field-label">Add Members</span>
                <input type="text" id="ksFcMemberSearch" class="ks-fc-search" style="margin:5px 0 8px;" placeholder="Filter people...">
                <div id="ksFcMemberList" class="ks-fc-member-list"></div>
            </div>
        </div>
        <button type="button" id="ksFcCreateGroupSubmit" class="ks-fc-create-btn">Create Group Chat</button>
    </div>
</div>

<!-- Lightbox -->
<div id="ksFcLightbox" class="ks-fc-lightbox" onclick="this.classList.remove('open')">
    <img id="ksFcLightboxImg" src="" alt="Preview">
</div>

<!-- Incoming Call Toast -->
<div id="ksIncomingToast" class="ks-incoming-toast">
    <div id="ksIncAvatar" class="ks-fc-avatar" style="width:46px;height:46px;">⚽</div>
    <div style="flex:1;min-width:0;">
        <div id="ksIncName" style="font-size:14px;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Incoming Call</div>
        <div id="ksIncType" style="font-size:11.5px;color:#2dd4bf;font-weight:600;">Video Call...</div>
    </div>
    <button type="button" id="ksIncAccept" class="ks-call-ctrl-btn accept" style="width:40px;height:40px;font-size:16px;" title="Accept">✓</button>
    <button type="button" id="ksIncDecline" class="ks-call-ctrl-btn end" style="width:40px;height:40px;font-size:16px;" title="Decline">✕</button>
</div>

<!-- Active / Outgoing Call Overlay -->
<div id="ksCallOverlay" class="ks-call-overlay">
    <video id="ksRemoteVideo" class="ks-call-remote-video" autoplay playsinline></video>
    <video id="ksLocalVideo" class="ks-call-local-video" autoplay muted playsinline></video>
    <div id="ksCallCenter" class="ks-call-center">
        <div id="ksCallAvatar" class="ks-call-avatar">⚽</div>
        <div id="ksCallName" class="ks-call-name">Player</div>
        <div id="ksCallStatus" class="ks-call-status">Calling...</div>
    </div>
    <div class="ks-call-controls">
        <button type="button" id="ksCallMuteBtn" class="ks-call-ctrl-btn" title="Mute / Unmute Mic">🎤</button>
        <button type="button" id="ksCallCamBtn" class="ks-call-ctrl-btn" title="Toggle Camera">📹</button>
        <button type="button" id="ksCallEndBtn" class="ks-call-ctrl-btn end" title="End Call">📞</button>
    </div>
</div>

<script>
(function initKickstartMessenger() {
    const toggleBtn = document.getElementById('ksFloatChatToggle');
    const chatBox = document.getElementById('ksFloatChatBox');
    const closeBtn = document.getElementById('ksFcClose');
    const backBtn = document.getElementById('ksFcBack');
    const headAvatar = document.getElementById('ksFcHeadAvatar');
    const newGroupBtn = document.getElementById('ksFcNewGroupBtn');
    const voiceCallBtn = document.getElementById('ksFcVoiceCallBtn');
    const videoCallBtn = document.getElementById('ksFcVideoCallBtn');
    const deleteGroupBtn = document.getElementById('ksFcDeleteGroupBtn');
    const badgeEl = document.getElementById('ksFloatChatBadge');
    const titleEl = document.getElementById('ksFcTitleText');
    const subEl = document.getElementById('ksFcSubText');
    const listView = document.getElementById('ksFcListView');
    const threadView = document.getElementById('ksFcThreadView');
    const groupView = document.getElementById('ksFcGroupView');
    const searchInput = document.getElementById('ksFcSearch');
    const activeStrip = document.getElementById('ksFcActiveStrip');
    const listEl = document.getElementById('ksFcList');
    const messagesEl = document.getElementById('ksFcMessages');
    const formEl = document.getElementById('ksFcForm');
    const msgInput = document.getElementById('ksFcInput');
    const sendBtn = document.getElementById('ksFcSendBtn');
    const attachBtn = document.getElementById('ksFcAttachBtn');
    const fileInput = document.getElementById('ksFcFileInput');
    const mediaPreview = document.getElementById('ksFcMediaPreview');
    const mediaThumb = document.getElementById('ksFcMediaThumb');
    const mediaNameEl = document.getElementById('ksFcMediaName');
    const mediaSizeEl = document.getElementById('ksFcMediaSize');
    const clearMediaBtn = document.getElementById('ksFcClearMedia');
    const lightbox = document.getElementById('ksFcLightbox');
    const lightboxImg = document.getElementById('ksFcLightboxImg');
    const groupNameInput = document.getElementById('ksFcGroupName');
    const emojiRow = document.getElementById('ksFcEmojiRow');
    const memberSearchInput = document.getElementById('ksFcMemberSearch');
    const memberListEl = document.getElementById('ksFcMemberList');
    const createGroupSubmit = document.getElementById('ksFcCreateGroupSubmit');
    if (!toggleBtn || !chatBox) return;

    let isOpen = false;
    let allContacts = [];
    let allGroups = [];
    let activeTarget = null; // { id, name, sub, isGroup, avatar, picture }
    let lastMsgId = 0;
    let pollTimer = null;
    let pendingFile = null;
    let selectedEmoji = '⚽';
    let selectedMemberIds = new Set();

    function esc(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function fixUrl(u) {
        if (!u) return '';
        if (u.startsWith('http') || u.startsWith('/') || u.startsWith('../')) return u;
        return '../' + u;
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
            const r = await fetch('../backend/chat_api.php?action=unread_count');
            const d = await r.json();
            if (d && d.success) updateBadge(d.unread_count);
        } catch (e) {}
    }

    async function loadContacts() {
        try {
            const r = await fetch('../backend/chat_api.php?action=contacts');
            const d = await r.json();
            if (!d || !d.success) {
                listEl.innerHTML = '<div class="ks-fc-empty">Could not load contacts.</div>';
                return;
            }
            allContacts = d.contacts || [];
            allGroups = d.groups || [];
            renderActiveStrip();
            renderList();
        } catch (e) {
            listEl.innerHTML = '<div class="ks-fc-empty">Network error loading chat.</div>';
        }
    }

    function renderActiveStrip() {
        const online = allContacts.filter(c => c.is_online);
        if (online.length === 0) {
            activeStrip.style.display = 'none';
            return;
        }
        activeStrip.style.display = 'flex';
        activeStrip.innerHTML = online.map(c => {
            const pic = fixUrl(c.picture);
            const inner = pic ? `<img src="${esc(pic)}" alt="">` : esc(c.avatar || c.name.charAt(0).toUpperCase());
            return `<div class="ks-fc-story" data-id="${c.id}">
                <div class="ks-fc-story-ring"><div class="ks-fc-story-inner">${inner}</div></div>
                <span class="ks-fc-story-name">${esc(c.name.split(' ')[0])}</span>
            </div>`;
        }).join('');
        activeStrip.querySelectorAll('.ks-fc-story').forEach(el => {
            el.addEventListener('click', () => {
                const c = allContacts.find(x => x.id === parseInt(el.dataset.id, 10));
                if (c) openThread({ id: c.id, name: c.name, sub: 'Active now', isGroup: false, avatar: c.avatar, picture: c.picture });
            });
        });
    }

    function renderList() {
        const q = (searchInput.value || '').trim().toLowerCase();
        const groups = allGroups.filter(g => !q || g.name.toLowerCase().includes(q));
        const contacts = allContacts.filter(c => !q || c.name.toLowerCase().includes(q) || (c.role || '').toLowerCase().includes(q));

        let html = '';
        if (groups.length > 0) {
            html += '<div class="ks-fc-section-label">Group Chats</div>';
            groups.forEach(g => {
                html += `<div class="ks-fc-item" data-type="group" data-id="${g.id}">
                    <div class="ks-fc-avatar">${esc(g.avatar_emoji || '⚽')}</div>
                    <div class="ks-fc-item-body">
                        <div class="ks-fc-item-top">
                            <span class="ks-fc-item-name">${esc(g.name)}</span>
                            <span class="ks-fc-item-time">${esc(g.last_time || '')}</span>
                        </div>
                        <div class="ks-fc-item-preview">${esc(g.last_message || 'No messages yet')}</div>
                    </div>
                </div>`;
            });
        }

        html += '<div class="ks-fc-section-label">Messages</div>';
        if (contacts.length === 0) {
            html += '<div class="ks-fc-empty">No matching contacts.</div>';
        } else {
            contacts.forEach(c => {
                const pic = fixUrl(c.picture);
                const avatarHtml = pic ? `<img src="${esc(pic)}" alt="">` : esc(c.avatar || c.name.charAt(0).toUpperCase());
                const roleLabel = c.role ? (c.role.charAt(0).toUpperCase() + c.role.slice(1)) : 'Player';
                const preview = c.last_message ? ((c.last_is_me ? 'You: ' : '') + c.last_message) : `${roleLabel} • Tap to chat`;
                html += `<div class="ks-fc-item" data-type="dm" data-id="${c.id}">
                    <div class="ks-fc-avatar">${avatarHtml}${c.is_online ? '<span class="ks-fc-online-dot"></span>' : ''}</div>
                    <div class="ks-fc-item-body">
                        <div class="ks-fc-item-top">
                            <span class="ks-fc-item-name">${esc(c.name)}</span>
                            <span class="ks-fc-item-time">${esc(c.last_time || '')}</span>
                        </div>
                        <div class="ks-fc-item-preview">${esc(preview)}</div>
                    </div>
                    ${c.unread > 0 ? `<span class="ks-fc-unread">${c.unread}</span>` : ''}
                </div>`;
            });
        }
        listEl.innerHTML = html;
        listEl.querySelectorAll('.ks-fc-item').forEach(item => {
            item.addEventListener('click', () => {
                const id = parseInt(item.dataset.id, 10);
                if (item.dataset.type === 'group') {
                    const g = allGroups.find(x => x.id === id);
                    if (g) openThread({ id: g.id, name: g.name, sub: `${g.member_count} members`, isGroup: true, canDelete: !!g.can_delete, avatar: g.avatar_emoji || '⚽', picture: '' });
                } else {
                    const c = allContacts.find(x => x.id === id);
                    if (c) openThread({ id: c.id, name: c.name, sub: c.is_online ? 'Active now' : (c.role || 'Player'), isGroup: false, avatar: c.avatar, picture: c.picture });
                }
            });
        });
    }

    function appendMessages(msgs, reset) {
        if (reset) {
            messagesEl.innerHTML = '';
            lastMsgId = 0;
        }
        if (reset && (!msgs || msgs.length === 0)) {
            messagesEl.innerHTML = '<div class="ks-fc-empty">Say hello or send a photo/video!</div>';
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
                inner += `<div class="ks-fc-msg-sender">${esc(m.sender_name)}</div>`;
            }
            if (m.media_url) {
                const mUrl = fixUrl(m.media_url);
                if (m.media_type === 'video') {
                    inner += `<div class="ks-fc-msg-media"><video controls playsinline preload="metadata" src="${esc(mUrl)}"></video></div>`;
                } else {
                    inner += `<div class="ks-fc-msg-media"><img src="${esc(mUrl)}" alt="Photo" data-full="${esc(mUrl)}"></div>`;
                }
            }
            const showText = m.message && !(m.media_url && (m.message === '📷 Photo' || m.message === '🎬 Video'));
            if (showText) {
                inner += `<div>${esc(m.message).replace(/\n/g, '<br>')}</div>`;
            }
            inner += `<span class="ks-fc-msg-time">${esc(m.time || '')}</span>`;
            div.innerHTML = inner;
            const img = div.querySelector('.ks-fc-msg-media img');
            if (img) {
                img.addEventListener('click', () => {
                    lightboxImg.src = img.dataset.full;
                    lightbox.classList.add('open');
                });
            }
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
            const r = await fetch(url);
            const d = await r.json();
            if (d && d.success) {
                appendMessages(d.messages || [], reset);
                if (!activeTarget.isGroup) refreshUnread();
            }
        } catch (e) {}
    }

    function openThread(target) {
        activeTarget = target;
        titleEl.textContent = target.name;
        subEl.textContent = target.sub || 'Chat';
        backBtn.style.display = 'inline-flex';
        newGroupBtn.style.display = 'none';
        headAvatar.style.display = 'flex';
        const pic = fixUrl(target.picture);
        headAvatar.innerHTML = pic ? `<img src="${esc(pic)}" alt="">` : esc(target.avatar || target.name.charAt(0).toUpperCase());
        voiceCallBtn.style.display = target.isGroup ? 'none' : 'inline-flex';
        videoCallBtn.style.display = target.isGroup ? 'none' : 'inline-flex';
        deleteGroupBtn.style.display = (target.isGroup && target.canDelete) ? 'inline-flex' : 'none';
        listView.style.display = 'none';
        groupView.style.display = 'none';
        threadView.style.display = 'flex';
        messagesEl.innerHTML = '<div class="ks-fc-empty">Loading messages...</div>';
        fetchMessages(true);
        msgInput.focus();
    }

    function showListView() {
        activeTarget = null;
        titleEl.textContent = 'Messenger';
        subEl.textContent = 'Team & Coach Chat';
        backBtn.style.display = 'none';
        headAvatar.style.display = 'none';
        voiceCallBtn.style.display = 'none';
        videoCallBtn.style.display = 'none';
        deleteGroupBtn.style.display = 'none';
        newGroupBtn.style.display = 'inline-flex';
        threadView.style.display = 'none';
        groupView.style.display = 'none';
        listView.style.display = 'flex';
        clearPendingMedia();
        loadContacts();
    }

    function showGroupView() {
        activeTarget = null;
        titleEl.textContent = 'New Group Chat';
        subEl.textContent = 'Select teammates & coaches';
        backBtn.style.display = 'inline-flex';
        headAvatar.style.display = 'none';
        voiceCallBtn.style.display = 'none';
        videoCallBtn.style.display = 'none';
        deleteGroupBtn.style.display = 'none';
        newGroupBtn.style.display = 'none';
        listView.style.display = 'none';
        threadView.style.display = 'none';
        groupView.style.display = 'flex';
        selectedMemberIds.clear();
        groupNameInput.value = '';
        memberSearchInput.value = '';
        renderMemberPicker();
    }

    function renderMemberPicker() {
        const q = (memberSearchInput.value || '').trim().toLowerCase();
        const filtered = allContacts.filter(c => !q || c.name.toLowerCase().includes(q) || (c.role || '').toLowerCase().includes(q));
        memberListEl.innerHTML = filtered.map(c => {
            const checked = selectedMemberIds.has(c.id) ? 'checked' : '';
            return `<label class="ks-fc-member-row">
                <input type="checkbox" value="${c.id}" ${checked}>
                <span style="flex:1;font-size:12.5px;font-weight:700;">${esc(c.name)}</span>
                <span style="font-size:10.5px;color:#2dd4bf;text-transform:capitalize;">${esc(c.role || 'player')}</span>
            </label>`;
        }).join('');
        memberListEl.querySelectorAll('input[type="checkbox"]').forEach(cb => {
            cb.addEventListener('change', () => {
                const id = parseInt(cb.value, 10);
                if (cb.checked) selectedMemberIds.add(id);
                else selectedMemberIds.delete(id);
            });
        });
    }

    function clearPendingMedia() {
        pendingFile = null;
        fileInput.value = '';
        mediaPreview.style.display = 'none';
        mediaThumb.innerHTML = '📷';
    }

    attachBtn.addEventListener('click', () => fileInput.click());
    clearMediaBtn.addEventListener('click', clearPendingMedia);
    fileInput.addEventListener('change', () => {
        const f = fileInput.files && fileInput.files[0];
        if (!f) return;
        if (f.size > 25 * 1024 * 1024) {
            alert('File is too large. Max size is 25 MB.');
            clearPendingMedia();
            return;
        }
        pendingFile = f;
        mediaNameEl.textContent = f.name;
        mediaSizeEl.textContent = (f.size / (1024 * 1024)).toFixed(2) + ' MB';
        if (f.type.startsWith('image/')) {
            const url = URL.createObjectURL(f);
            mediaThumb.innerHTML = `<img src="${url}" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">`;
        } else {
            mediaThumb.textContent = '🎬';
        }
        mediaPreview.style.display = 'flex';
    });

    formEl.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeTarget) return;
        const text = msgInput.value.trim();
        if (!text && !pendingFile) return;
        sendBtn.disabled = true;

        try {
            if (pendingFile) {
                const fd = new FormData();
                fd.append('action', 'send_media');
                fd.append('media', pendingFile);
                fd.append('caption', text);
                if (activeTarget.isGroup) fd.append('group_id', activeTarget.id);
                else fd.append('receiver_id', activeTarget.id);
                msgInput.value = '';
                clearPendingMedia();
                const r = await fetch('../backend/chat_api.php', { method: 'POST', body: fd });
                const d = await r.json();
                if (d && d.success && d.message) appendMessages([d.message], false);
                else if (d && d.error) alert(d.error);
            } else {
                msgInput.value = '';
                const payload = activeTarget.isGroup
                    ? { action: 'group_send', group_id: activeTarget.id, message: text }
                    : { action: 'send', receiver_id: activeTarget.id, message: text };
                const r = await fetch('../backend/chat_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const d = await r.json();
                if (d && d.success && d.message) appendMessages([d.message], false);
            }
        } catch (err) {}
        sendBtn.disabled = false;
    });

    emojiRow.querySelectorAll('.ks-fc-emoji-pill').forEach(btn => {
        btn.addEventListener('click', () => {
            emojiRow.querySelectorAll('.ks-fc-emoji-pill').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            selectedEmoji = btn.dataset.emoji;
        });
    });

    createGroupSubmit.addEventListener('click', async () => {
        const name = groupNameInput.value.trim();
        if (!name) { alert('Please enter a group name.'); return; }
        createGroupSubmit.disabled = true;
        try {
            const r = await fetch('../backend/chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'create_group',
                    name,
                    avatar_emoji: selectedEmoji,
                    members: Array.from(selectedMemberIds)
                })
            });
            const d = await r.json();
            if (d && d.success && d.group) {
                await loadContacts();
                openThread({
                    id: d.group.id,
                    name: d.group.name,
                    sub: `${selectedMemberIds.size + 1} members`,
                    isGroup: true,
                    canDelete: true,
                    avatar: d.group.avatar_emoji || '⚽',
                    picture: ''
                });
            } else {
                alert((d && d.error) ? d.error : 'Could not create group.');
            }
        } catch (e) {}
        createGroupSubmit.disabled = false;
    });

    function setOpen(open) {
        isOpen = open;
        chatBox.classList.toggle('open', open);
        if (open) {
            if (activeTarget) fetchMessages(false);
            else loadContacts();
            if (!pollTimer) {
                pollTimer = setInterval(() => {
                    if (!isOpen) return;
                    if (activeTarget) fetchMessages(false);
                    else loadContacts();
                }, 4000);
            }
        }
    }

    let toggleWasDragged = false;
    function makeDraggable(el, handleEl, options) {
        if (!el || !handleEl) return;
        let dragging = false;
        let startX = 0, startY = 0, origLeft = 0, origTop = 0, moved = 0;
        const ignoreInteractive = !!(options && options.ignoreInteractive);

        handleEl.addEventListener('pointerdown', (e) => {
            if (e.button !== undefined && e.button !== 0) return;
            if (ignoreInteractive && e.target.closest('button, a, input, select')) return;
            const rect = el.getBoundingClientRect();
            dragging = true;
            moved = 0;
            startX = e.clientX;
            startY = e.clientY;
            origLeft = rect.left;
            origTop = rect.top;
            el.style.left = origLeft + 'px';
            el.style.top = origTop + 'px';
            el.style.right = 'auto';
            el.style.bottom = 'auto';
            handleEl.classList.add('dragging');
            try { handleEl.setPointerCapture(e.pointerId); } catch (err) {}
        });

        handleEl.addEventListener('pointermove', (e) => {
            if (!dragging) return;
            const dx = e.clientX - startX;
            const dy = e.clientY - startY;
            moved = Math.hypot(dx, dy);
            const maxL = Math.max(8, window.innerWidth - el.offsetWidth - 8);
            const maxT = Math.max(8, window.innerHeight - el.offsetHeight - 8);
            const nextL = Math.min(maxL, Math.max(8, origLeft + dx));
            const nextT = Math.min(maxT, Math.max(8, origTop + dy));
            el.style.left = nextL + 'px';
            el.style.top = nextT + 'px';
        });

        const endDrag = (e) => {
            if (!dragging) return;
            dragging = false;
            handleEl.classList.remove('dragging');
            try { handleEl.releasePointerCapture(e.pointerId); } catch (err) {}
            if (options && typeof options.onEnd === 'function') options.onEnd(moved);
        };
        handleEl.addEventListener('pointerup', endDrag);
        handleEl.addEventListener('pointercancel', endDrag);
    }

    makeDraggable(chatBox, chatBox.querySelector('.ks-fc-header'), { ignoreInteractive: true });
    makeDraggable(toggleBtn, toggleBtn, {
        ignoreInteractive: false,
        onEnd: (dist) => { if (dist > 6) toggleWasDragged = true; }
    });

    toggleBtn.addEventListener('click', () => {
        if (toggleWasDragged) { toggleWasDragged = false; return; }
        setOpen(!isOpen);
    });

    window.openKickstartMessenger = async function(targetUserId) {
        setOpen(true);
        if (targetUserId) {
            if (allContacts.length === 0) await loadContacts();
            const c = allContacts.find(x => x.id === parseInt(targetUserId, 10));
            if (c) openThread({ id: c.id, name: c.name, sub: c.is_online ? 'Active now' : (c.role || 'Player'), isGroup: false, avatar: c.avatar, picture: c.picture });
        }
    };
    closeBtn.addEventListener('click', () => setOpen(false));
    backBtn.addEventListener('click', showListView);
    newGroupBtn.addEventListener('click', showGroupView);
    deleteGroupBtn.addEventListener('click', async () => {
        if (!activeTarget || !activeTarget.isGroup) return;
        if (!confirm(`Delete group "${activeTarget.name}"? All messages in this group will be permanently removed.`)) return;
        deleteGroupBtn.disabled = true;
        try {
            const r = await fetch('../backend/chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete_group', group_id: activeTarget.id })
            });
            const d = await r.json();
            if (d && d.success) {
                showListView();
            } else {
                alert((d && d.error) ? d.error : 'Could not delete group.');
            }
        } catch (e) {
            alert('Network error deleting group.');
        }
        deleteGroupBtn.disabled = false;
    });
    searchInput.addEventListener('input', renderList);
    memberSearchInput.addEventListener('input', renderMemberPicker);

    /* ═══════════════ WEBRTC VOICE & VIDEO CALLS ═══════════════ */
    const callOverlay = document.getElementById('ksCallOverlay');
    const remoteVideo = document.getElementById('ksRemoteVideo');
    const localVideo = document.getElementById('ksLocalVideo');
    const callCenter = document.getElementById('ksCallCenter');
    const callAvatar = document.getElementById('ksCallAvatar');
    const callName = document.getElementById('ksCallName');
    const callStatus = document.getElementById('ksCallStatus');
    const callMuteBtn = document.getElementById('ksCallMuteBtn');
    const callCamBtn = document.getElementById('ksCallCamBtn');
    const callEndBtn = document.getElementById('ksCallEndBtn');
    const incToast = document.getElementById('ksIncomingToast');
    const incAvatar = document.getElementById('ksIncAvatar');
    const incName = document.getElementById('ksIncName');
    const incType = document.getElementById('ksIncType');
    const incAccept = document.getElementById('ksIncAccept');
    const incDecline = document.getElementById('ksIncDecline');

    let pc = null;
    let localStream = null;
    let callPeer = null; // { id, name, avatar, picture, callType }
    let incomingOffer = null;
    let lastSignalId = 0;
    let callTimerInt = null;
    let callSeconds = 0;
    let micMuted = false;
    let camOff = false;

    async function sendSignal(calleeId, callType, signalType, payloadObj) {
        try {
            await fetch('../backend/chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'call_signal',
                    callee_id: calleeId,
                    call_type: callType,
                    signal_type: signalType,
                    payload: payloadObj ? JSON.stringify(payloadObj) : ''
                })
            });
        } catch (e) {}
    }

    function startCallTimer() {
        stopCallTimer();
        callSeconds = 0;
        callTimerInt = setInterval(() => {
            callSeconds++;
            const m = String(Math.floor(callSeconds / 60)).padStart(2, '0');
            const s = String(callSeconds % 60).padStart(2, '0');
            callStatus.textContent = `${m}:${s}`;
        }, 1000);
    }
    function stopCallTimer() {
        if (callTimerInt) { clearInterval(callTimerInt); callTimerInt = null; }
    }

    function createPeerConnection(peerId, callType) {
        const conn = new RTCPeerConnection({
            iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
        });
        conn.onicecandidate = (ev) => {
            if (ev.candidate) {
                sendSignal(peerId, callType, 'ice', ev.candidate);
            }
        };
        conn.ontrack = (ev) => {
            if (ev.streams && ev.streams[0]) {
                remoteVideo.srcObject = ev.streams[0];
                if (callType === 'video') {
                    remoteVideo.style.display = 'block';
                    callCenter.style.display = 'none';
                }
                startCallTimer();
            }
        };
        conn.onconnectionstatechange = () => {
            if (['disconnected', 'failed', 'closed'].includes(conn.connectionState)) {
                cleanupCall();
            }
        };
        return conn;
    }

    function showCallUI(peer, statusText) {
        callName.textContent = peer.name;
        callStatus.textContent = statusText;
        const pic = fixUrl(peer.picture);
        callAvatar.innerHTML = pic ? `<img src="${esc(pic)}" alt="">` : esc(peer.avatar || peer.name.charAt(0).toUpperCase());
        callCenter.style.display = 'block';
        remoteVideo.style.display = 'none';
        localVideo.style.display = peer.callType === 'video' ? 'block' : 'none';
        callCamBtn.style.display = peer.callType === 'video' ? 'inline-flex' : 'none';
        callOverlay.classList.add('open');
    }

    function cleanupCall() {
        stopCallTimer();
        if (pc) { try { pc.close(); } catch (e) {} pc = null; }
        if (localStream) {
            localStream.getTracks().forEach(t => t.stop());
            localStream = null;
        }
        remoteVideo.srcObject = null;
        localVideo.srcObject = null;
        callOverlay.classList.remove('open');
        incToast.classList.remove('open');
        callPeer = null;
        incomingOffer = null;
        micMuted = false;
        camOff = false;
        callMuteBtn.classList.remove('off');
        callCamBtn.classList.remove('off');
    }

    async function startCall(callType) {
        if (!activeTarget || activeTarget.isGroup) return;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            alert('Your browser does not support voice/video calls.');
            return;
        }
        callPeer = { ...activeTarget, callType };
        showCallUI(callPeer, callType === 'video' ? 'Starting video call...' : 'Calling...');
        try {
            localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: callType === 'video' });
            if (callType === 'video') localVideo.srcObject = localStream;
            pc = createPeerConnection(callPeer.id, callType);
            localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
            const offer = await pc.createOffer();
            await pc.setLocalDescription(offer);
            callStatus.textContent = 'Ringing...';
            await sendSignal(callPeer.id, callType, 'offer', offer);
        } catch (err) {
            alert('Could not access microphone/camera.');
            cleanupCall();
        }
    }

    voiceCallBtn.addEventListener('click', () => startCall('audio'));
    videoCallBtn.addEventListener('click', () => startCall('video'));

    callEndBtn.addEventListener('click', async () => {
        if (callPeer) await sendSignal(callPeer.id, callPeer.callType, 'hangup', null);
        cleanupCall();
    });

    callMuteBtn.addEventListener('click', () => {
        if (!localStream) return;
        micMuted = !micMuted;
        localStream.getAudioTracks().forEach(t => { t.enabled = !micMuted; });
        callMuteBtn.classList.toggle('off', micMuted);
    });

    callCamBtn.addEventListener('click', () => {
        if (!localStream) return;
        camOff = !camOff;
        localStream.getVideoTracks().forEach(t => { t.enabled = !camOff; });
        callCamBtn.classList.toggle('off', camOff);
    });

    incAccept.addEventListener('click', async () => {
        if (!incomingOffer || !callPeer) return;
        incToast.classList.remove('open');
        showCallUI(callPeer, 'Connecting...');
        try {
            localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: callPeer.callType === 'video' });
            if (callPeer.callType === 'video') localVideo.srcObject = localStream;
            pc = createPeerConnection(callPeer.id, callPeer.callType);
            localStream.getTracks().forEach(t => pc.addTrack(t, localStream));
            await pc.setRemoteDescription(new RTCSessionDescription(incomingOffer));
            const answer = await pc.createAnswer();
            await pc.setLocalDescription(answer);
            await sendSignal(callPeer.id, callPeer.callType, 'answer', answer);
            startCallTimer();
        } catch (e) {
            alert('Could not access microphone/camera.');
            if (callPeer) await sendSignal(callPeer.id, callPeer.callType, 'decline', null);
            cleanupCall();
        }
    });

    incDecline.addEventListener('click', async () => {
        if (callPeer) await sendSignal(callPeer.id, callPeer.callType, 'decline', null);
        cleanupCall();
    });

    async function pollSignals() {
        try {
            const r = await fetch(`../backend/chat_api.php?action=call_poll&after_id=${lastSignalId}`);
            const d = await r.json();
            if (!d || !d.success) return;
            if (d.last_id > lastSignalId) lastSignalId = d.last_id;
            for (const sig of (d.signals || [])) {
                if (sig.signal_type === 'offer' && sig.status === 'active' && !pc) {
                    callPeer = {
                        id: sig.caller_id,
                        name: sig.caller_name,
                        avatar: sig.caller_avatar,
                        picture: sig.caller_picture,
                        callType: sig.call_type
                    };
                    incomingOffer = JSON.parse(sig.payload);
                    const pic = fixUrl(sig.caller_picture);
                    incAvatar.innerHTML = pic ? `<img src="${esc(pic)}" alt="">` : esc(sig.caller_avatar || '⚽');
                    incName.textContent = sig.caller_name;
                    incType.textContent = sig.call_type === 'video' ? 'Incoming Video Call...' : 'Incoming Voice Call...';
                    incToast.classList.add('open');
                } else if (sig.signal_type === 'answer' && pc && sig.payload) {
                    await pc.setRemoteDescription(new RTCSessionDescription(JSON.parse(sig.payload)));
                    startCallTimer();
                } else if (sig.signal_type === 'ice' && pc && sig.payload) {
                    try { await pc.addIceCandidate(new RTCIceCandidate(JSON.parse(sig.payload))); } catch (e) {}
                } else if (sig.signal_type === 'hangup' || sig.signal_type === 'decline') {
                    cleanupCall();
                }
            }
        } catch (e) {}
    }

    setInterval(pollSignals, 2200);
    setInterval(refreshUnread, 15000);
})();
</script>
