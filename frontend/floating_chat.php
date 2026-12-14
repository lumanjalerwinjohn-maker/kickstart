<!-- Floating Kickstart Messenger Widget (Authentic Messenger Dark UI + Media + WebRTC Calls + Groups) -->
<style>
.ks-float-chat-btn {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1200;
    width: 58px;
    height: 58px;
    border-radius: 50%;
    border: 1.5px solid rgba(243, 178, 51, 0.65);
    background: linear-gradient(135deg, #7c183d 0%, #3d091d 100%);
    color: #f3b233;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5), 0 0 22px rgba(243, 178, 51, 0.28);
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease;
    touch-action: none;
    user-select: none;
}
.ks-float-chat-btn:hover {
    transform: translateY(-2px) scale(1.06);
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6), 0 0 28px rgba(243, 178, 51, 0.42);
}
.ks-float-chat-badge {
    position: absolute;
    top: -3px;
    right: -3px;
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
    border: 2.5px solid #16060d;
}

/* Main Messenger Popup (Kickstart Maroon + Gold + Teal Palette) */
.ks-float-chat-box {
    position: fixed;
    right: 22px;
    bottom: 90px;
    z-index: 1200;
    width: 376px;
    max-width: calc(100vw - 20px);
    height: 545px;
    max-height: calc(100vh - 108px);
    max-height: calc(100dvh - 108px);
    border-radius: 18px;
    background: linear-gradient(180deg, rgba(31, 10, 20, 0.98) 0%, rgba(18, 6, 12, 0.99) 100%);
    backdrop-filter: blur(20px);
    border: 1px solid rgba(243, 178, 51, 0.3);
    box-shadow: 0 24px 60px rgba(0, 0, 0, 0.72), 0 0 0 1px rgba(255, 255, 255, 0.04) inset;
    display: none;
    flex-direction: column;
    overflow: hidden;
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    color: #f8fafc;
}
.ks-float-chat-box.open {
    display: flex;
    animation: ksMsgPopIn 0.18s cubic-bezier(0.22, 1, 0.36, 1);
}
@keyframes ksMsgPopIn {
    from { opacity: 0; transform: translateY(12px) scale(0.96); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

/* Messenger Header */
.ks-fc-header {
    padding: 10px 12px;
    background: linear-gradient(135deg, rgba(104, 19, 51, 0.94), rgba(45, 7, 22, 0.97));
    border-bottom: 1px solid rgba(243, 178, 51, 0.22);
    display: flex;
    align-items: center;
    gap: 9px;
    flex-shrink: 0;
    cursor: grab;
    touch-action: none;
    user-select: none;
}
.ks-fc-header.dragging { cursor: grabbing; }
.ks-fc-icon-btn {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #f3b233;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s ease, transform 0.12s ease;
    flex-shrink: 0;
}
.ks-fc-icon-btn:hover { background: rgba(243, 178, 51, 0.22); }
.ks-fc-icon-btn.call-accent {
    background: transparent;
    border-color: transparent;
    color: #f3b233;
    width: 32px;
    height: 32px;
}
.ks-fc-icon-btn.call-accent:hover { background: rgba(243, 178, 51, 0.18); }
.ks-fc-head-avatar {
    position: relative;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c183d, #420b20);
    border: 1px solid rgba(243, 178, 51, 0.45);
    color: #f3b233;
    font-weight: 700;
    font-size: 14px;
    display: none;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
}
.ks-fc-head-avatar img { width: 100%; height: 100%; object-fit: cover; }
.ks-fc-title { flex: 1; min-width: 0; }
.ks-fc-title-main {
    display: block;
    font-size: 16px;
    font-weight: 700;
    color: #e4e6eb;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
}
.ks-fc-title-main.chats-home {
    font-size: 20px;
    font-weight: 800;
    letter-spacing: -0.02em;
}
.ks-fc-sub {
    display: block;
    font-size: 11.5px;
    font-weight: 500;
    color: rgba(255, 255, 255, 0.68);
    margin-top: 1px;
}
.ks-fc-sub.online { color: #2dd4bf; }
.ks-fc-close {
    background: transparent;
    border: none;
    color: rgba(255, 255, 255, 0.72);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 22px;
    line-height: 1;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.ks-fc-close:hover { background: rgba(255, 255, 255, 0.12); color: #fff; }

/* Search + Active Now Strip */
.ks-fc-search-wrap { padding: 10px 12px 6px; position: relative; }
.ks-fc-search {
    width: 100%;
    padding: 9px 14px 9px 34px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.07);
    color: #f8fafc;
    font-size: 13.5px;
    outline: none;
}
.ks-fc-search::placeholder { color: rgba(255, 255, 255, 0.5); }
.ks-fc-search:focus { border-color: rgba(243, 178, 51, 0.55); background: rgba(255, 255, 255, 0.11); }
.ks-fc-search-icon {
    position: absolute;
    left: 24px;
    top: 50%;
    transform: translateY(-42%);
    color: #b0b3b8;
    pointer-events: none;
}
.ks-fc-active-strip {
    display: flex;
    gap: 12px;
    padding: 8px 14px 10px;
    overflow-x: auto;
    scrollbar-width: none;
}
.ks-fc-active-strip::-webkit-scrollbar { display: none; }
.ks-fc-story {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    width: 54px;
    flex-shrink: 0;
    cursor: pointer;
}
.ks-fc-story-avatar {
    position: relative;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c183d, #420b20);
    border: 1.5px solid rgba(243, 178, 51, 0.5);
    color: #f3b233;
    font-weight: 700;
    font-size: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: visible;
}
.ks-fc-story-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}
.ks-fc-story-dot {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: #2dd4bf;
    border: 2.5px solid #16060d;
}
.ks-fc-story-name {
    font-size: 11.5px;
    color: #e4e6eb;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 54px;
    text-align: center;
}

/* Contacts & Groups List */
.ks-fc-list, .ks-fc-messages {
    flex: 1;
    overflow-y: auto;
    padding: 4px 8px 12px;
}
.ks-fc-list::-webkit-scrollbar, .ks-fc-messages::-webkit-scrollbar { width: 6px; }
.ks-fc-list::-webkit-scrollbar-thumb, .ks-fc-messages::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.16);
    border-radius: 999px;
}
.ks-fc-section-label {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #b0b3b8;
    padding: 8px 10px 4px;
}
.ks-fc-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 10px;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.12s ease;
}
.ks-fc-item:hover { background: rgba(255, 255, 255, 0.08); }
.ks-fc-avatar {
    position: relative;
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7c183d, #420b20);
    border: 1.5px solid rgba(243, 178, 51, 0.45);
    color: #f3b233;
    font-weight: 700;
    font-size: 17px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.ks-fc-avatar.group-av {
    background: linear-gradient(135deg, #681333, #f3b233);
    font-size: 20px;
}
.ks-fc-avatar img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; }
.ks-fc-online-dot {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 13px;
    height: 13px;
    border-radius: 50%;
    background: #2dd4bf;
    border: 2.5px solid #16060d;
}
.ks-fc-item-body { flex: 1; min-width: 0; }
.ks-fc-item-name {
    font-size: 14.5px;
    font-weight: 600;
    color: #f8fafc;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-item.unread .ks-fc-item-name { font-weight: 700; color: #fff; }
.ks-fc-item-preview {
    font-size: 12.5px;
    color: rgba(255, 255, 255, 0.58);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-top: 2px;
}
.ks-fc-item.unread .ks-fc-item-preview { color: #f3b233; font-weight: 600; }
.ks-fc-unread-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #f3b233;
    flex-shrink: 0;
}

/* Thread Messages (Messenger Grouping + Kickstart Palette) */
.ks-fc-thread-wrap, .ks-fc-group-wrap {
    display: none;
    flex: 1;
    flex-direction: column;
    min-height: 0;
    background: rgba(14, 5, 10, 0.72);
}
.ks-fc-messages {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 12px 10px 8px;
}
.ks-fc-msg-row {
    display: flex;
    align-items: flex-end;
    gap: 7px;
    margin-bottom: 2px;
}
.ks-fc-msg-row.me { justify-content: flex-end; }
.ks-fc-msg-row.them { justify-content: flex-start; }
.ks-fc-msg-row.group-end { margin-bottom: 8px; }
.ks-fc-msg-av-slot {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    overflow: hidden;
    flex-shrink: 0;
    background: #3a3b3c;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ks-fc-msg-av-slot.hidden { visibility: hidden; }
.ks-fc-msg-av-slot img { width: 100%; height: 100%; object-fit: cover; }
.ks-fc-msg-col {
    max-width: 76%;
    display: flex;
    flex-direction: column;
}
.ks-fc-msg-row.me .ks-fc-msg-col { align-items: flex-end; }
.ks-fc-msg-row.them .ks-fc-msg-col { align-items: flex-start; }
.ks-fc-msg-sender {
    font-size: 11px;
    color: #b0b3b8;
    margin: 4px 0 2px 10px;
}
.ks-fc-bubble {
    padding: 8px 13px;
    border-radius: 18px;
    font-size: 14px;
    line-height: 1.38;
    word-wrap: break-word;
    position: relative;
}
.ks-fc-msg-row.me .ks-fc-bubble {
    background: linear-gradient(135deg, #f3b233 0%, #d99416 100%);
    color: #230611;
    font-weight: 600;
    border-bottom-right-radius: 5px;
}
.ks-fc-msg-row.them .ks-fc-bubble {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #f8fafc;
    border-bottom-left-radius: 5px;
}
.ks-fc-bubble.thumb-only {
    background: transparent !important;
    padding: 2px 4px;
    font-size: 34px;
    line-height: 1.1;
}
.ks-fc-bubble-media {
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 4px;
    background: #000;
}
.ks-fc-bubble-media img {
    display: block;
    max-width: 220px;
    max-height: 220px;
    object-fit: cover;
    cursor: pointer;
}
.ks-fc-bubble-media video {
    display: block;
    width: 230px;
    max-width: 100%;
    max-height: 220px;
}
.ks-fc-msg-time {
    font-size: 10px;
    color: #8a8d91;
    margin: 2px 6px 0;
}
.ks-fc-time-sep {
    text-align: center;
    font-size: 10.5px;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.45);
    margin: 10px 0 6px;
    letter-spacing: 0.2px;
}
.ks-fc-msg-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    max-width: 100%;
}
.ks-fc-msg-row.me .ks-fc-msg-wrap {
    flex-direction: row-reverse;
}
.ks-fc-msg-actions {
    display: none;
    align-items: center;
    gap: 2px;
    flex-shrink: 0;
}
.ks-fc-msg-row:hover .ks-fc-msg-actions,
.ks-fc-msg-row.show-actions .ks-fc-msg-actions {
    display: inline-flex;
}
.ks-fc-act-btn {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    border: none;
    background: rgba(255, 255, 255, 0.08);
    color: rgba(255, 255, 255, 0.72);
    font-size: 12px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: background 0.12s ease, color 0.12s ease;
}
.ks-fc-act-btn:hover {
    background: rgba(243, 178, 51, 0.22);
    color: #f3b233;
}
.ks-fc-react-bar {
    position: absolute;
    bottom: calc(100% + 4px);
    z-index: 20;
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 4px 7px;
    border-radius: 999px;
    background: #1c0812;
    border: 1px solid rgba(243, 178, 51, 0.35);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.6);
}
.ks-fc-msg-row.me .ks-fc-react-bar { right: 0; }
.ks-fc-msg-row.them .ks-fc-react-bar { left: 0; }
.ks-fc-react-opt {
    background: transparent;
    border: none;
    font-size: 16px;
    cursor: pointer;
    padding: 2px 3px;
    border-radius: 50%;
    transition: transform 0.12s ease;
}
.ks-fc-react-opt:hover { transform: scale(1.25); }
.ks-fc-reactions {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    margin-top: -5px;
    margin-bottom: 2px;
    padding: 2px 7px;
    border-radius: 999px;
    background: #240b17;
    border: 1px solid rgba(243, 178, 51, 0.25);
    font-size: 11px;
    color: #f8fafc;
    cursor: pointer;
    align-self: flex-start;
    z-index: 2;
}
.ks-fc-msg-row.me .ks-fc-reactions { align-self: flex-end; }
.ks-fc-reply-quote {
    font-size: 11px;
    line-height: 1.3;
    padding: 5px 8px;
    margin-bottom: 5px;
    border-radius: 9px;
    background: rgba(0, 0, 0, 0.28);
    border-left: 2.5px solid #f3b233;
    color: rgba(255, 255, 255, 0.78);
    max-width: 220px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.ks-fc-reply-quote strong {
    display: block;
    font-size: 10px;
    color: #f3b233;
    margin-bottom: 1px;
}
.ks-fc-bubble.unsent {
    background: transparent !important;
    border: 1px dashed rgba(255, 255, 255, 0.22) !important;
    color: rgba(255, 255, 255, 0.5) !important;
    font-style: italic;
    font-size: 12.5px;
}
.ks-fc-reply-bar {
    display: none;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 7px 12px;
    background: rgba(45, 7, 22, 0.92);
    border-top: 1px solid rgba(243, 178, 51, 0.22);
    font-size: 12px;
}
.ks-fc-reply-bar.open { display: flex; }
.ks-fc-reply-bar-info {
    flex: 1;
    min-width: 0;
}
.ks-fc-reply-bar-title {
    font-size: 11px;
    font-weight: 700;
    color: #f3b233;
}
.ks-fc-reply-bar-text {
    color: rgba(255, 255, 255, 0.72);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.ks-fc-typing-dots {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 2px;
}
.ks-fc-typing-dots span {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.7);
    animation: ksTypingBounce 1.2s infinite ease-in-out;
}
.ks-fc-typing-dots span:nth-child(2) { animation-delay: 0.16s; }
.ks-fc-typing-dots span:nth-child(3) { animation-delay: 0.32s; }
@keyframes ksTypingBounce {
    0%, 80%, 100% { transform: translateY(0); opacity: 0.45; }
    40% { transform: translateY(-4px); opacity: 1; }
}

/* Emoji Popover + Media Preview + Input Bar */
.ks-fc-emoji-pop {
    display: none;
    padding: 8px 10px;
    background: #1c0812;
    border-top: 1px solid rgba(243, 178, 51, 0.18);
    gap: 6px;
    flex-wrap: wrap;
}
.ks-fc-emoji-pop.open { display: flex; }
.ks-fc-emoji-btn {
    background: transparent;
    border: none;
    font-size: 20px;
    cursor: pointer;
    padding: 4px;
    border-radius: 8px;
}
.ks-fc-emoji-btn:hover { background: rgba(255, 255, 255, 0.1); }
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
    background: rgba(0, 0, 0, 0.35);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.ks-fc-media-meta { flex: 1; min-width: 0; font-size: 12px; }
.ks-fc-media-name { display: block; font-weight: 600; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.ks-fc-media-size { font-size: 11px; color: rgba(255, 255, 255, 0.6); }
.ks-fc-input-row {
    padding: 8px 10px 10px;
    background: rgba(16, 5, 11, 0.94);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    display: flex;
    align-items: center;
    gap: 6px;
}
.ks-fc-dock-btn {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: none;
    background: transparent;
    color: #f3b233;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
}
.ks-fc-dock-btn:hover { background: rgba(243, 178, 51, 0.15); }
.ks-fc-input {
    flex: 1;
    padding: 9px 14px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.08);
    color: #f8fafc;
    font-size: 13.5px;
    outline: none;
    min-width: 0;
}
.ks-fc-input::placeholder { color: rgba(255, 255, 255, 0.5); }
.ks-fc-send {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: none;
    background: transparent;
    color: #f3b233;
    font-size: 19px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
}
.ks-fc-send:hover { background: rgba(243, 178, 51, 0.15); }
.ks-fc-send:disabled { opacity: 0.5; cursor: wait; }
.ks-fc-empty {
    text-align: center;
    padding: 36px 18px;
    font-size: 13px;
    color: #b0b3b8;
}

/* Create Group View */
.ks-fc-group-body {
    flex: 1;
    overflow-y: auto;
    padding: 14px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background: rgba(20, 7, 13, 0.94);
}
.ks-fc-field-label {
    font-size: 11.5px;
    font-weight: 700;
    color: rgba(243, 178, 51, 0.85);
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ks-fc-emoji-row { display: flex; gap: 7px; flex-wrap: wrap; }
.ks-fc-emoji-pill {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid rgba(255, 255, 255, 0.14);
    background: rgba(255, 255, 255, 0.07);
    font-size: 18px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.ks-fc-emoji-pill.active { border-color: #f3b233; background: rgba(243, 178, 51, 0.22); }
.ks-fc-member-list { display: flex; flex-direction: column; gap: 4px; max-height: 210px; overflow-y: auto; }
.ks-fc-member-row {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 10px;
    cursor: pointer;
}
.ks-fc-member-row:hover { background: rgba(255, 255, 255, 0.08); }
.ks-fc-member-row input { accent-color: #f3b233; width: 17px; height: 17px; }
.ks-fc-create-btn {
    margin: 10px 14px 14px;
    padding: 11px;
    border-radius: 10px;
    border: none;
    background: linear-gradient(135deg, #f3b233, #d99416);
    color: #230611;
    font-weight: 800;
    font-size: 14px;
    cursor: pointer;
}
.ks-fc-create-btn:hover { filter: brightness(1.06); }

/* Lightbox */
.ks-fc-lightbox {
    position: fixed;
    inset: 0;
    z-index: 2500;
    background: rgba(0, 0, 0, 0.9);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.ks-fc-lightbox.open { display: flex; }
.ks-fc-lightbox img { max-width: 95vw; max-height: 90vh; border-radius: 12px; }

/* WebRTC Call Overlay (Messenger Call Style) */
.ks-call-overlay {
    position: fixed;
    inset: 0;
    z-index: 2400;
    background: radial-gradient(circle at top, #1f2937 0%, #111315 100%);
    display: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
}
.ks-call-overlay.open { display: flex; }
.ks-call-remote-video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; display: none; background: #000; transform: scaleX(-1); }
.ks-call-unmirror { transform: none !important; }
.ks-call-local-video {
    position: absolute;
    top: 20px;
    right: 20px;
    width: 140px;
    height: 190px;
    border-radius: 14px;
    object-fit: cover;
    border: 2px solid rgba(255, 255, 255, 0.35);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.55);
    display: none;
    background: #111;
    z-index: 2;
    transform: scaleX(-1);
}
.ks-call-center { position: relative; z-index: 2; text-align: center; padding: 24px; }
.ks-call-avatar {
    width: 108px;
    height: 108px;
    margin: 0 auto 16px;
    border-radius: 50%;
    background: linear-gradient(135deg, #0084ff, #a033ff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 38px;
    font-weight: 700;
    color: #fff;
    overflow: hidden;
    animation: ksMsgCallPulse 1.8s infinite;
}
.ks-call-avatar img { width: 100%; height: 100%; object-fit: cover; }
@keyframes ksMsgCallPulse {
    0% { box-shadow: 0 0 0 0 rgba(0, 132, 255, 0.55); }
    70% { box-shadow: 0 0 0 24px rgba(0, 132, 255, 0); }
    100% { box-shadow: 0 0 0 0 rgba(0, 132, 255, 0); }
}
.ks-call-name { font-size: 24px; font-weight: 700; margin-bottom: 4px; }
.ks-call-status { font-size: 14px; color: #b0b3b8; font-weight: 500; }
.ks-call-controls {
    position: absolute;
    bottom: 34px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 12px 22px;
    border-radius: 999px;
    background: rgba(36, 37, 38, 0.85);
    backdrop-filter: blur(14px);
}
.ks-call-ctrl-btn {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    border: none;
    background: #3a3b3c;
    color: #fff;
    font-size: 20px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.ks-call-ctrl-btn.off { background: #fff; color: #18191a; }
.ks-call-ctrl-btn.end { background: #fa383e; color: #fff; }
.ks-call-ctrl-btn.accept { background: #31a24c; color: #fff; }

.ks-incoming-toast {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 2450;
    width: 335px;
    max-width: calc(100vw - 24px);
    padding: 14px 16px;
    border-radius: 16px;
    background: #242526;
    border: 1px solid #3a3b3c;
    box-shadow: 0 20px 46px rgba(0, 0, 0, 0.72);
    display: none;
    align-items: center;
    gap: 12px;
    color: #e4e6eb;
}
.ks-incoming-toast.open { display: flex; }

@media (max-width: 520px) {
    .ks-float-chat-btn {
        right: max(14px, env(safe-area-inset-right));
        bottom: max(14px, env(safe-area-inset-bottom));
        width: 52px;
        height: 52px;
    }
    .ks-float-chat-box {
        right: 10px;
        left: 10px;
        width: auto;
        max-width: none;
        bottom: calc(74px + env(safe-area-inset-bottom));
        height: min(74dvh, calc(100dvh - 96px - env(safe-area-inset-bottom)));
        max-height: none;
    }
    .ks-call-local-video {
        width: clamp(92px, 26vw, 120px);
        height: clamp(124px, 34vw, 160px);
        top: max(14px, env(safe-area-inset-top));
        right: max(14px, env(safe-area-inset-right));
    }
    .ks-call-controls {
        bottom: max(22px, env(safe-area-inset-bottom));
        gap: 12px;
        padding: 10px 16px;
    }
    .ks-call-ctrl-btn {
        width: 46px;
        height: 46px;
        font-size: 18px;
    }
    .ks-incoming-toast {
        top: max(12px, env(safe-area-inset-top));
        right: 12px;
        left: 12px;
        width: auto;
        max-width: none;
    }
}
</style>

<button type="button" id="ksFloatChatToggle" class="ks-float-chat-btn" aria-label="Open Kickstart Chat" title="Kickstart Chat">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none">
        <path d="M12 2C6.477 2 2 6.08 2 11.12c0 2.86 1.43 5.41 3.68 7.08V22l3.46-1.9c.91.25 1.87.38 2.86.38 5.523 0 10-4.08 10-9.36S17.523 2 12 2z" fill="currentColor"/>
        <path d="M9.1 7.4v7.4M14.9 7.4l-4.2 3.7 4.4 3.7" stroke="#2d0716" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span id="ksFloatChatBadge" class="ks-float-chat-badge" style="<?= ($unreadMsgCount ?? 0) > 0 ? '' : 'display:none;' ?>">
        <?= ($unreadMsgCount ?? 0) > 99 ? '99+' : (int)($unreadMsgCount ?? 0) ?>
    </span>
</button>

<div id="ksFloatChatBox" class="ks-float-chat-box" role="dialog" aria-label="Messenger">
    <div class="ks-fc-header">
        <button type="button" id="ksFcBack" class="ks-fc-icon-btn" style="display:none;width:30px;height:30px;" aria-label="Back">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
        </button>
        <div id="ksFcHeadAvatar" class="ks-fc-head-avatar"></div>
        <div class="ks-fc-title">
            <span id="ksFcTitleText" class="ks-fc-title-main chats-home">Chats</span>
            <span id="ksFcSubText" class="ks-fc-sub" style="display:none;">Active now</span>
        </div>
        <button type="button" id="ksFcNewGroupBtn" class="ks-fc-icon-btn" title="Create Group Chat" aria-label="Create Group Chat">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
        </button>
        <button type="button" id="ksFcVoiceCallBtn" class="ks-fc-icon-btn call-accent" style="display:none;" title="Start a voice call" aria-label="Voice Call">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M20.01 15.38c-1.23 0-2.42-.2-3.53-.56a.977.977 0 0 0-1.01.24l-1.57 1.97c-2.83-1.35-5.48-3.9-6.89-6.83l1.95-1.66c.27-.28.35-.67.24-1.02-.37-1.11-.56-2.3-.56-3.53 0-.54-.45-.99-.99-.99H4.19C3.65 3 3 3.24 3 3.99 3 13.28 10.73 21 20.01 21c.71 0 .99-.63.99-1.18v-3.45c0-.54-.45-.99-.99-.99z"/></svg>
        </button>
        <button type="button" id="ksFcVideoCallBtn" class="ks-fc-icon-btn call-accent" style="display:none;" title="Start a video call" aria-label="Video Call">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/></svg>
        </button>
        <button type="button" id="ksFcMembersBtn" class="ks-fc-icon-btn" style="display:none;" title="View Group Members" aria-label="View Group Members">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </button>
        <button type="button" id="ksFcDeleteGroupBtn" class="ks-fc-icon-btn" style="display:none;color:#fa383e;" title="Delete Group Chat" aria-label="Delete Group Chat">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
        </button>
        <button type="button" id="ksFcClose" class="ks-fc-close" aria-label="Close">&times;</button>
    </div>

    <!-- View 1: Messenger Chats List -->
    <div id="ksFcListView" style="display:flex;flex-direction:column;flex:1;min-height:0;">
        <div class="ks-fc-search-wrap">
            <svg class="ks-fc-search-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="ksFcSearch" class="ks-fc-search" placeholder="Search Messenger">
        </div>
        <div id="ksFcActiveStrip" class="ks-fc-active-strip" style="display:none;"></div>
        <div id="ksFcList" class="ks-fc-list">
            <div class="ks-fc-empty">Loading chats...</div>
        </div>
    </div>

    <!-- View 2: Messenger Conversation -->
    <div id="ksFcThreadView" class="ks-fc-thread-wrap" style="position:relative;">
        <div id="ksFcMembersPanel" style="display:none;position:absolute;inset:0;z-index:12;background:rgba(20,7,13,0.98);flex-direction:column;padding:12px;overflow-y:auto;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid rgba(255,255,255,0.1);">
                <span style="font-size:13.5px;font-weight:800;color:#f3b233;">Group Members</span>
                <button type="button" id="ksFcMembersClose" class="ks-fc-close" style="font-size:18px;">&times;</button>
            </div>
            <div id="ksFcMembersBody" style="display:flex;flex-direction:column;gap:6px;"></div>
        </div>
        <div id="ksFcMessages" class="ks-fc-messages"></div>
        <div id="ksFcEmojiPop" class="ks-fc-emoji-pop">
            <?php foreach (['👍','❤️','😂','😮','😢','🔥','⚽','🏆','👏','💯','🙏','😎'] as $em): ?>
                <button type="button" class="ks-fc-emoji-btn" data-em="<?= $em ?>"><?= $em ?></button>
            <?php endforeach; ?>
        </div>
        <div id="ksFcReplyBar" class="ks-fc-reply-bar">
            <div class="ks-fc-reply-bar-info">
                <div id="ksFcReplyTitle" class="ks-fc-reply-bar-title">Replying</div>
                <div id="ksFcReplyText" class="ks-fc-reply-bar-text"></div>
            </div>
            <button type="button" id="ksFcCancelReply" class="ks-fc-close" style="font-size:18px;">&times;</button>
        </div>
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
            <button type="button" id="ksFcAttachBtn" class="ks-fc-dock-btn" title="Attach photo or video" aria-label="Attach photo or video">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
            </button>
            <button type="button" id="ksFcEmojiBtn" class="ks-fc-dock-btn" title="Choose an emoji" aria-label="Emoji">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8zm3.5-9c.83 0 1.5-.67 1.5-1.5S16.33 8 15.5 8 14 8.67 14 9.5s.67 1.5 1.5 1.5zm-7 0c.83 0 1.5-.67 1.5-1.5S9.33 8 8.5 8 7 8.67 7 9.5 7.67 11 8.5 11zm3.5 6.5c2.33 0 4.31-1.46 5.11-3.5H6.89c.8 2.04 2.78 3.5 5.11 3.5z"/></svg>
            </button>
            <input type="text" id="ksFcInput" class="ks-fc-input" placeholder="Aa" maxlength="3000" autocomplete="off">
            <button type="submit" id="ksFcSendBtn" class="ks-fc-send" title="Send" aria-label="Send">👍</button>
        </form>
    </div>

    <!-- View 3: Create Group Chat -->
    <div id="ksFcGroupView" class="ks-fc-group-wrap">
        <div class="ks-fc-group-body">
            <div>
                <span class="ks-fc-field-label">Group Name</span>
                <input type="text" id="ksFcGroupName" class="ks-fc-search" style="margin-top:6px;padding-left:14px;" placeholder="e.g. U-18 Strikers Squad" maxlength="100">
            </div>
            <div>
                <span class="ks-fc-field-label">Group Icon</span>
                <div class="ks-fc-emoji-row" id="ksFcEmojiRow" style="margin-top:6px;">
                    <button type="button" class="ks-fc-emoji-pill active" data-emoji="⚽">⚽</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🏆">🏆</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🔥">🔥</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="👟">👟</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🛡️">🛡️</button>
                    <button type="button" class="ks-fc-emoji-pill" data-emoji="🎯">🎯</button>
                </div>
            </div>
            <div>
                <span class="ks-fc-field-label">Add People</span>
                <input type="text" id="ksFcMemberSearch" class="ks-fc-search" style="margin:6px 0 8px;padding-left:14px;" placeholder="Search people...">
                <div id="ksFcMemberList" class="ks-fc-member-list"></div>
            </div>
        </div>
        <button type="button" id="ksFcCreateGroupSubmit" class="ks-fc-create-btn">Create Group</button>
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
        <div id="ksIncName" style="font-size:14.5px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Incoming Call</div>
        <div id="ksIncType" style="font-size:12px;color:#31a24c;font-weight:600;">Messenger Video Call...</div>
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
        <button type="button" id="ksCallFlipBtn" class="ks-call-ctrl-btn" title="Flip / Mirror Camera">⇄</button>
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
    const membersBtn = document.getElementById('ksFcMembersBtn');
    const membersPanel = document.getElementById('ksFcMembersPanel');
    const membersClose = document.getElementById('ksFcMembersClose');
    const membersBody = document.getElementById('ksFcMembersBody');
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
    const emojiBtn = document.getElementById('ksFcEmojiBtn');
    const emojiPop = document.getElementById('ksFcEmojiPop');
    const fileInput = document.getElementById('ksFcFileInput');
    const mediaPreview = document.getElementById('ksFcMediaPreview');
    const mediaThumb = document.getElementById('ksFcMediaThumb');
    const mediaNameEl = document.getElementById('ksFcMediaName');
    const mediaSizeEl = document.getElementById('ksFcMediaSize');
    const clearMediaBtn = document.getElementById('ksFcClearMedia');
    const replyBar = document.getElementById('ksFcReplyBar');
    const replyTitleEl = document.getElementById('ksFcReplyTitle');
    const replyTextEl = document.getElementById('ksFcReplyText');
    const cancelReplyBtn = document.getElementById('ksFcCancelReply');
    const lightbox = document.getElementById('ksFcLightbox');
    const lightboxImg = document.getElementById('ksFcLightboxImg');
    const groupNameInput = document.getElementById('ksFcGroupName');
    const emojiRow = document.getElementById('ksFcEmojiRow');
    const memberSearchInput = document.getElementById('ksFcMemberSearch');
    const memberListEl = document.getElementById('ksFcMemberList');
    const createGroupSubmit = document.getElementById('ksFcCreateGroupSubmit');
    if (!toggleBtn || !chatBox) return;

    const SEND_SVG = '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/></svg>';

    let isOpen = false;
    let allContacts = [];
    let allGroups = [];
    let activeTarget = null;
    let lastMsgId = 0;
    let renderedMsgs = [];
    let pollTimer = null;
    let pendingFile = null;
    let selectedEmoji = '⚽';
    let selectedMemberIds = new Set();
    let activeGroupMembers = [];
    let lastReadId = 0;
    let replyTarget = null;
    let openReactMsgId = null;
    let partnerTyping = false;
    let groupTypingNames = [];
    let lastTypingSentAt = 0;
    let tempMsgSeq = -1;

    function esc(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function fixUrl(u) {
        if (!u) return '';
        if (u.startsWith('http') || u.startsWith('/') || u.startsWith('../')) return u;
        return '../' + u;
    }
    function syncSendIcon() {
        const hasContent = msgInput.value.trim().length > 0 || !!pendingFile;
        sendBtn.innerHTML = hasContent ? SEND_SVG : '👍';
        sendBtn.title = hasContent ? 'Send' : 'Send a like';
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
                listEl.innerHTML = '<div class="ks-fc-empty">Could not load chats.</div>';
                return;
            }
            allContacts = d.contacts || [];
            allGroups = d.groups || [];
            renderActiveStrip();
            renderList();
        } catch (e) {
            listEl.innerHTML = '<div class="ks-fc-empty">Network error loading Messenger.</div>';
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
                <div class="ks-fc-story-avatar">${inner}<span class="ks-fc-story-dot"></span></div>
                <span class="ks-fc-story-name">${esc(c.name.split(' ')[0])}</span>
            </div>`;
        }).join('');
        activeStrip.querySelectorAll('.ks-fc-story').forEach(el => {
            el.addEventListener('click', () => {
                const c = allContacts.find(x => x.id === parseInt(el.dataset.id, 10));
                if (c) openThread({ id: c.id, name: c.name, sub: 'Active now', isOnline: true, isGroup: false, avatar: c.avatar, picture: c.picture });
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
                const preview = g.last_message ? (g.last_message + (g.last_time ? ' · ' + g.last_time : '')) : 'No messages yet';
                html += `<div class="ks-fc-item" data-type="group" data-id="${g.id}">
                    <div class="ks-fc-avatar group-av">${esc(g.avatar_emoji || '⚽')}</div>
                    <div class="ks-fc-item-body">
                        <div class="ks-fc-item-name">${esc(g.name)}</div>
                        <div class="ks-fc-item-preview">${esc(preview)}</div>
                    </div>
                </div>`;
            });
        }

        if (contacts.length === 0 && groups.length === 0) {
            html += '<div class="ks-fc-empty">No matching conversations.</div>';
        } else if (contacts.length > 0) {
            if (groups.length > 0) html += '<div class="ks-fc-section-label">People</div>';
            contacts.forEach(c => {
                const pic = fixUrl(c.picture);
                const avatarHtml = pic ? `<img src="${esc(pic)}" alt="">` : esc(c.avatar || c.name.charAt(0).toUpperCase());
                const preview = c.last_message
                    ? ((c.last_is_me ? 'You: ' : '') + c.last_message + (c.last_time ? ' · ' + c.last_time : ''))
                    : 'Say hi on Messenger';
                html += `<div class="ks-fc-item ${c.unread > 0 ? 'unread' : ''}" data-type="dm" data-id="${c.id}">
                    <div class="ks-fc-avatar">${avatarHtml}${c.is_online ? '<span class="ks-fc-online-dot"></span>' : ''}</div>
                    <div class="ks-fc-item-body">
                        <div class="ks-fc-item-name">${esc(c.name)}</div>
                        <div class="ks-fc-item-preview">${esc(preview)}</div>
                    </div>
                    ${c.unread > 0 ? '<span class="ks-fc-unread-dot"></span>' : ''}
                </div>`;
            });
        }
        listEl.innerHTML = html;
        listEl.querySelectorAll('.ks-fc-item').forEach(item => {
            item.addEventListener('click', () => {
                const id = parseInt(item.dataset.id, 10);
                if (item.dataset.type === 'group') {
                    const g = allGroups.find(x => x.id === id);
                    if (g) openThread({ id: g.id, name: g.name, sub: `${g.member_count} members`, isOnline: false, isGroup: true, canDelete: !!g.can_delete, avatar: g.avatar_emoji || '⚽', picture: '' });
                } else {
                    const c = allContacts.find(x => x.id === id);
                    if (c) openThread({ id: c.id, name: c.name, sub: c.is_online ? 'Active now' : (c.role || 'Player'), roleLabel: c.role || 'Player', isOnline: !!c.is_online, isGroup: false, avatar: c.avatar, picture: c.picture });
                }
            });
        });
    }

    function isNearBottom() {
        return (messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight) < 95;
    }

    function playMsgPop() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            const ctx = new Ctx();
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.type = 'sine';
            o.frequency.setValueAtTime(660, ctx.currentTime);
            o.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.08);
            g.gain.setValueAtTime(0.06, ctx.currentTime);
            g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.14);
            o.connect(g);
            g.connect(ctx.destination);
            o.start();
            o.stop(ctx.currentTime + 0.15);
            setTimeout(() => ctx.close().catch(() => {}), 200);
        } catch (e) {}
    }

    function setReplyTarget(m) {
        if (!m || m.is_unsent) return;
        const sender = m.is_me ? 'yourself' : (m.sender_name || (activeTarget ? activeTarget.name : 'Player'));
        const snippet = m.media_url && (!m.message || m.message === '📷 Photo' || m.message === '🎬 Video')
            ? (m.media_type === 'video' ? '🎬 Video' : '📷 Photo')
            : (m.message || '');
        replyTarget = { id: m.id, sender, preview: snippet.slice(0, 120) };
        replyTitleEl.textContent = 'Replying to ' + sender;
        replyTextEl.textContent = replyTarget.preview;
        replyBar.classList.add('open');
        msgInput.focus();
    }

    function clearReplyTarget() {
        replyTarget = null;
        replyBar.classList.remove('open');
    }
    cancelReplyBtn.addEventListener('click', clearReplyTarget);

    async function toggleReaction(msgId, emoji) {
        if (!activeTarget || msgId <= 0) return;
        openReactMsgId = null;
        try {
            const r = await fetch('../backend/chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'react',
                    target_type: activeTarget.isGroup ? 'group' : 'dm',
                    message_id: msgId,
                    emoji
                })
            });
            const d = await r.json();
            if (d && d.success) {
                const target = renderedMsgs.find(x => x.id === msgId);
                if (target) {
                    target.reactions = d.reactions || {};
                    renderAllMessages(false);
                }
            }
        } catch (e) {}
    }

    async function unsendMessage(msgId) {
        if (!activeTarget || msgId <= 0) return;
        try {
            const r = await fetch('../backend/chat_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'unsend',
                    target_type: activeTarget.isGroup ? 'group' : 'dm',
                    message_id: msgId
                })
            });
            const d = await r.json();
            if (d && d.success) {
                const target = renderedMsgs.find(x => x.id === msgId);
                if (target) {
                    target.is_unsent = 1;
                    target.message = '';
                    target.media_url = null;
                    target.reactions = {};
                    renderAllMessages(false);
                }
            }
        } catch (e) {}
    }

    function renderAllMessages(forceScroll = false) {
        const shouldScroll = forceScroll || isNearBottom();
        const hasTyping = (!activeTarget?.isGroup && partnerTyping) || (activeTarget?.isGroup && groupTypingNames.length > 0);

        if (renderedMsgs.length === 0 && !hasTyping) {
            messagesEl.innerHTML = '<div class="ks-fc-empty">Say hi 👋 or send a photo/video!</div>';
            return;
        }
        let html = '';
        for (let i = 0; i < renderedMsgs.length; i++) {
            const m = renderedMsgs[i];
            const prev = renderedMsgs[i - 1];
            const next = renderedMsgs[i + 1];

            // Time separator (> 15 mins gap or first message)
            const curTs = m.timestamp || 0;
            const prevTs = prev ? (prev.timestamp || 0) : 0;
            if (i === 0 || (curTs && prevTs && (curTs - prevTs) > 900)) {
                const sepLabel = m.date ? `${m.date} · ${m.time || ''}` : (m.time || '');
                if (sepLabel) html += `<div class="ks-fc-time-sep">${esc(sepLabel)}</div>`;
            }

            const sameAsPrev = prev && prev.sender_id === m.sender_id && (!curTs || !prevTs || (curTs - prevTs) <= 300);
            const sameAsNext = next && next.sender_id === m.sender_id && (!next.timestamp || !curTs || (next.timestamp - curTs) <= 300);
            const isUnsent = !!m.is_unsent;
            const isThumbOnly = !isUnsent && !m.media_url && m.message === '👍';
            const rowCls = `ks-fc-msg-row ${m.is_me ? 'me' : 'them'} ${!sameAsNext ? 'group-end' : ''}`;

            let avHtml = '';
            if (!m.is_me) {
                const showAv = !sameAsNext;
                const pic = fixUrl(m.sender_picture || (activeTarget && !activeTarget.isGroup ? activeTarget.picture : ''));
                const initChar = esc(m.sender_avatar || (activeTarget ? activeTarget.avatar : '⚽'));
                avHtml = `<div class="ks-fc-msg-av-slot ${showAv ? '' : 'hidden'}">${pic ? `<img src="${esc(pic)}" alt="">` : initChar}</div>`;
            }

            let colHtml = '';
            if (activeTarget && activeTarget.isGroup && !m.is_me && !sameAsPrev && m.sender_name) {
                colHtml += `<div class="ks-fc-msg-sender">${esc(m.sender_name)}</div>`;
            }

            let bubbleInner = '';
            if (isUnsent) {
                bubbleInner = m.is_me ? 'You unsent a message' : 'Message unsent';
            } else {
                if (m.reply_preview) {
                    bubbleInner += `<div class="ks-fc-reply-quote"><strong>${esc(m.reply_sender || 'Reply')}</strong>${esc(m.reply_preview)}</div>`;
                }
                if (m.media_url) {
                    const mUrl = fixUrl(m.media_url);
                    bubbleInner += m.media_type === 'video'
                        ? `<div class="ks-fc-bubble-media"><video controls playsinline preload="metadata" src="${esc(mUrl)}"></video></div>`
                        : `<div class="ks-fc-bubble-media"><img src="${esc(mUrl)}" alt="Photo" data-full="${esc(mUrl)}"></div>`;
                }
                const showText = m.message && !(m.media_url && (m.message === '📷 Photo' || m.message === '🎬 Video'));
                if (showText) {
                    bubbleInner += `<div>${esc(m.message).replace(/\n/g, '<br>')}</div>`;
                }
            }

            let actionsHtml = '';
            if (!isUnsent && m.id > 0) {
                actionsHtml = `<div class="ks-fc-msg-actions">
                    <button type="button" class="ks-fc-act-btn ks-act-react" data-id="${m.id}" title="React">☺</button>
                    <button type="button" class="ks-fc-act-btn ks-act-reply" data-id="${m.id}" title="Reply">↩</button>
                    ${m.is_me ? `<button type="button" class="ks-fc-act-btn ks-act-unsend" data-id="${m.id}" title="Unsend">🗑</button>` : ''}
                </div>`;
            }

            let reactBarHtml = '';
            if (openReactMsgId === m.id && !isUnsent) {
                reactBarHtml = `<div class="ks-fc-react-bar">${['👍','❤️','😂','😮','😢','🙏'].map(em => `<button type="button" class="ks-fc-react-opt" data-id="${m.id}" data-em="${em}">${em}</button>`).join('')}</div>`;
            }

            colHtml += `<div class="ks-fc-msg-wrap">
                <div class="ks-fc-bubble ${isThumbOnly ? 'thumb-only' : ''} ${isUnsent ? 'unsent' : ''}" title="${esc(m.time || '')}">${bubbleInner}</div>
                ${actionsHtml}
                ${reactBarHtml}
            </div>`;

            // Reactions pill
            const rxMap = (!isUnsent && m.reactions && typeof m.reactions === 'object') ? m.reactions : {};
            const rxEntries = Object.entries(rxMap).filter(([, arr]) => Array.isArray(arr) && arr.length > 0);
            if (rxEntries.length > 0) {
                const totalRx = rxEntries.reduce((acc, [, arr]) => acc + arr.length, 0);
                const icons = rxEntries.map(([em]) => em).join('');
                colHtml += `<div class="ks-fc-reactions" data-id="${m.id}">${icons}${totalRx > 1 ? ` <span>${totalRx}</span>` : ''}</div>`;
            }

            // Status / Read receipt on latest message
            if (!sameAsNext && i === renderedMsgs.length - 1) {
                let statusLabel = esc(m.time || '');
                if (m.is_me) {
                    if (m._pending) statusLabel = 'Sending...';
                    else if (!activeTarget?.isGroup && (m.is_read === 1 || (lastReadId > 0 && m.id <= lastReadId))) statusLabel = `Seen · ${esc(m.time || '')}`;
                    else statusLabel = `Delivered · ${esc(m.time || '')}`;
                }
                colHtml += `<div class="ks-fc-msg-time">${statusLabel}</div>`;
            }
            html += `<div class="${rowCls}" data-msg-id="${m.id}">${avHtml}<div class="ks-fc-msg-col">${colHtml}</div></div>`;
        }

        if (hasTyping) {
            const label = activeTarget?.isGroup ? `${esc(groupTypingNames.join(', '))} typing` : '';
            html += `<div class="ks-fc-msg-row them group-end">
                <div class="ks-fc-msg-av-slot">${activeTarget && !activeTarget.isGroup ? (fixUrl(activeTarget.picture) ? `<img src="${esc(fixUrl(activeTarget.picture))}" alt="">` : esc(activeTarget.avatar || '⚽')) : '💬'}</div>
                <div class="ks-fc-msg-col">
                    ${label ? `<div class="ks-fc-msg-sender">${label}</div>` : ''}
                    <div class="ks-fc-bubble"><div class="ks-fc-typing-dots"><span></span><span></span><span></span></div></div>
                </div>
            </div>`;
        }

        messagesEl.innerHTML = html;
        messagesEl.querySelectorAll('.ks-fc-bubble-media img').forEach(img => {
            img.addEventListener('click', () => {
                lightboxImg.src = img.dataset.full;
                lightbox.classList.add('open');
            });
        });
        messagesEl.querySelectorAll('.ks-act-react').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = parseInt(btn.dataset.id, 10);
                openReactMsgId = (openReactMsgId === id) ? null : id;
                renderAllMessages(false);
            });
        });
        messagesEl.querySelectorAll('.ks-fc-react-opt').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                toggleReaction(parseInt(btn.dataset.id, 10), btn.dataset.em);
            });
        });
        messagesEl.querySelectorAll('.ks-act-reply').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const m = renderedMsgs.find(x => x.id === parseInt(btn.dataset.id, 10));
                if (m) setReplyTarget(m);
            });
        });
        messagesEl.querySelectorAll('.ks-act-unsend').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                unsendMessage(parseInt(btn.dataset.id, 10));
            });
        });
        messagesEl.querySelectorAll('.ks-fc-reactions').forEach(pill => {
            pill.addEventListener('click', (e) => {
                e.stopPropagation();
                const id = parseInt(pill.dataset.id, 10);
                openReactMsgId = (openReactMsgId === id) ? null : id;
                renderAllMessages(false);
            });
        });
        if (shouldScroll) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    function appendMessages(msgs, reset) {
        if (reset) {
            renderedMsgs = [];
            lastMsgId = 0;
        }
        let changed = reset;
        let hasNewIncoming = false;
        for (const m of (msgs || [])) {
            // Remove matching optimistic placeholder if present
            if (m.is_me) {
                const optIdx = renderedMsgs.findIndex(x => x._pending && x.message === m.message);
                if (optIdx !== -1) renderedMsgs.splice(optIdx, 1);
            }
            if (m.id > lastMsgId) {
                lastMsgId = m.id;
                renderedMsgs.push(m);
                changed = true;
                if (!reset && !m.is_me) hasNewIncoming = true;
            }
        }
        if (hasNewIncoming) playMsgPop();
        if (changed) renderAllMessages(reset);
        return changed;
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
                let needsRedraw = false;
                if (activeTarget.isGroup && d.group && Array.isArray(d.group.members)) {
                    activeGroupMembers = d.group.members;
                    subEl.textContent = `${activeGroupMembers.length} members (tap to view)`;
                    const newGT = Array.isArray(d.typing_names) ? d.typing_names : [];
                    if (JSON.stringify(newGT) !== JSON.stringify(groupTypingNames)) {
                        groupTypingNames = newGT;
                        needsRedraw = true;
                    }
                } else if (!activeTarget.isGroup) {
                    if (typeof d.last_read_id === 'number' && d.last_read_id !== lastReadId) {
                        lastReadId = d.last_read_id;
                        needsRedraw = true;
                    }
                    if (typeof d.partner_online === 'boolean') {
                        activeTarget.isOnline = d.partner_online;
                        subEl.textContent = d.partner_online ? 'Active now' : (activeTarget.roleLabel || 'Offline');
                        subEl.classList.toggle('online', d.partner_online);
                    }
                    const newTyp = !!d.is_typing;
                    if (newTyp !== partnerTyping) {
                        partnerTyping = newTyp;
                        needsRedraw = true;
                    }
                }

                // Sync reactions & unsent states for existing messages
                if (d.recent_states && typeof d.recent_states === 'object') {
                    for (const msg of renderedMsgs) {
                        const st = d.recent_states[msg.id];
                        if (!st) continue;
                        if (st.is_unsent && !msg.is_unsent) {
                            msg.is_unsent = 1;
                            msg.message = '';
                            msg.media_url = null;
                            msg.reactions = {};
                            needsRedraw = true;
                        } else if (JSON.stringify(st.reactions || {}) !== JSON.stringify(msg.reactions || {})) {
                            msg.reactions = st.reactions || {};
                            needsRedraw = true;
                        }
                    }
                }

                const appended = appendMessages(d.messages || [], reset);
                if (!appended && needsRedraw) renderAllMessages(false);
                if (!activeTarget.isGroup) refreshUnread();
            }
        } catch (e) {}
    }

    function openThread(target) {
        activeTarget = target;
        titleEl.textContent = target.name;
        titleEl.classList.remove('chats-home');
        subEl.style.display = 'block';
        subEl.textContent = target.sub || 'Chat';
        subEl.classList.toggle('online', !!target.isOnline);
        backBtn.style.display = 'inline-flex';
        newGroupBtn.style.display = 'none';
        headAvatar.style.display = 'flex';
        const pic = fixUrl(target.picture);
        headAvatar.innerHTML = pic ? `<img src="${esc(pic)}" alt="">` : esc(target.avatar || target.name.charAt(0).toUpperCase());
        voiceCallBtn.style.display = target.isGroup ? 'none' : 'inline-flex';
        videoCallBtn.style.display = target.isGroup ? 'none' : 'inline-flex';
        membersBtn.style.display = target.isGroup ? 'inline-flex' : 'none';
        membersPanel.style.display = 'none';
        activeGroupMembers = [];
        deleteGroupBtn.style.display = (target.isGroup && target.canDelete) ? 'inline-flex' : 'none';
        listView.style.display = 'none';
        groupView.style.display = 'none';
        threadView.style.display = 'flex';
        emojiPop.classList.remove('open');
        clearReplyTarget();
        openReactMsgId = null;
        lastReadId = 0;
        partnerTyping = false;
        groupTypingNames = [];
        messagesEl.innerHTML = '<div class="ks-fc-empty">Loading messages...</div>';
        fetchMessages(true);
        syncSendIcon();
        msgInput.focus();
    }

    function showListView() {
        activeTarget = null;
        clearReplyTarget();
        openReactMsgId = null;
        partnerTyping = false;
        groupTypingNames = [];
        titleEl.textContent = 'Chats';
        titleEl.classList.add('chats-home');
        subEl.style.display = 'none';
        backBtn.style.display = 'none';
        headAvatar.style.display = 'none';
        voiceCallBtn.style.display = 'none';
        videoCallBtn.style.display = 'none';
        membersBtn.style.display = 'none';
        membersPanel.style.display = 'none';
        deleteGroupBtn.style.display = 'none';
        newGroupBtn.style.display = 'inline-flex';
        threadView.style.display = 'none';
        groupView.style.display = 'none';
        listView.style.display = 'flex';
        emojiPop.classList.remove('open');
        clearPendingMedia();
        loadContacts();
    }

    async function showGroupView() {
        activeTarget = null;
        titleEl.textContent = 'New Group';
        titleEl.classList.remove('chats-home');
        subEl.style.display = 'block';
        subEl.classList.remove('online');
        subEl.textContent = 'Select teammates & coaches';
        backBtn.style.display = 'inline-flex';
        headAvatar.style.display = 'none';
        voiceCallBtn.style.display = 'none';
        videoCallBtn.style.display = 'none';
        membersBtn.style.display = 'none';
        membersPanel.style.display = 'none';
        deleteGroupBtn.style.display = 'none';
        newGroupBtn.style.display = 'none';
        listView.style.display = 'none';
        threadView.style.display = 'none';
        groupView.style.display = 'flex';
        selectedMemberIds.clear();
        groupNameInput.value = '';
        memberSearchInput.value = '';
        if (allContacts.length === 0) {
            memberListEl.innerHTML = '<div class="ks-fc-empty" style="padding:16px;">Loading people...</div>';
            await loadContacts();
        }
        renderMemberPicker();
    }

    function renderGroupMembersPanel() {
        if (!activeGroupMembers || activeGroupMembers.length === 0) {
            membersBody.innerHTML = '<div class="ks-fc-empty">Loading members...</div>';
            return;
        }
        membersBody.innerHTML = activeGroupMembers.map(m => {
            const pic = fixUrl(m.picture);
            const av = pic ? `<img src="${esc(pic)}" alt="">` : esc(m.avatar || m.name.charAt(0).toUpperCase());
            const roleLabel = m.role ? (m.role.charAt(0).toUpperCase() + m.role.slice(1)) : 'Player';
            return `<div class="ks-fc-item" style="padding:7px 9px;">
                <div class="ks-fc-avatar" style="width:38px;height:38px;font-size:14px;">${av}${m.is_online ? '<span class="ks-fc-online-dot" style="width:10px;height:10px;"></span>' : ''}</div>
                <div class="ks-fc-item-body">
                    <div class="ks-fc-item-name" style="font-size:13.5px;">${esc(m.name)}</div>
                    <div class="ks-fc-item-preview" style="font-size:11.5px;">${esc(roleLabel)} &bull; ${esc(m.position || 'Player')}</div>
                </div>
            </div>`;
        }).join('');
    }
    membersBtn.addEventListener('click', () => {
        const show = membersPanel.style.display !== 'flex';
        membersPanel.style.display = show ? 'flex' : 'none';
        if (show) renderGroupMembersPanel();
    });
    membersClose.addEventListener('click', () => { membersPanel.style.display = 'none'; });
    subEl.addEventListener('click', () => {
        if (activeTarget && activeTarget.isGroup) membersBtn.click();
    });

    function renderMemberPicker() {
        const q = (memberSearchInput.value || '').trim().toLowerCase();
        const filtered = allContacts.filter(c => !q || c.name.toLowerCase().includes(q) || (c.role || '').toLowerCase().includes(q));
        memberListEl.innerHTML = filtered.map(c => {
            const checked = selectedMemberIds.has(c.id) ? 'checked' : '';
            return `<label class="ks-fc-member-row">
                <input type="checkbox" value="${c.id}" ${checked}>
                <span style="flex:1;font-size:13.5px;font-weight:600;">${esc(c.name)}</span>
                <span style="font-size:11px;color:#b0b3b8;text-transform:capitalize;">${esc(c.role || 'player')}</span>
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
        syncSendIcon();
    }

    function sendTypingPing(isTypingFlag) {
        if (!activeTarget) return;
        const now = Date.now();
        if (isTypingFlag && (now - lastTypingSentAt) < 2500) return;
        lastTypingSentAt = isTypingFlag ? now : 0;
        fetch('../backend/chat_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'typing',
                target_type: activeTarget.isGroup ? 'group' : 'dm',
                target_id: activeTarget.id,
                is_typing: isTypingFlag
            })
        }).catch(() => {});
    }

    function attachFileFromBlob(f) {
        if (!f) return;
        if (f.size > 25 * 1024 * 1024) {
            alert('File is too large. Max size is 25 MB.');
            clearPendingMedia();
            return;
        }
        pendingFile = f;
        mediaNameEl.textContent = f.name || 'pasted-image.png';
        mediaSizeEl.textContent = (f.size / (1024 * 1024)).toFixed(2) + ' MB';
        if (f.type.startsWith('image/')) {
            const url = URL.createObjectURL(f);
            mediaThumb.innerHTML = `<img src="${url}" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">`;
        } else {
            mediaThumb.textContent = '🎬';
        }
        mediaPreview.style.display = 'flex';
        syncSendIcon();
    }

    msgInput.addEventListener('input', () => {
        syncSendIcon();
        if (msgInput.value.trim().length > 0) sendTypingPing(true);
    });
    msgInput.addEventListener('paste', (e) => {
        const items = e.clipboardData && e.clipboardData.items;
        if (!items) return;
        for (const item of items) {
            if (item.type && item.type.startsWith('image/')) {
                const file = item.getAsFile();
                if (file) {
                    e.preventDefault();
                    attachFileFromBlob(file);
                    break;
                }
            }
        }
    });
    document.addEventListener('click', () => {
        if (openReactMsgId !== null) {
            openReactMsgId = null;
            renderAllMessages(false);
        }
    });
    emojiBtn.addEventListener('click', () => emojiPop.classList.toggle('open'));
    emojiPop.querySelectorAll('.ks-fc-emoji-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            msgInput.value += btn.dataset.em;
            syncSendIcon();
            msgInput.focus();
        });
    });
    attachBtn.addEventListener('click', () => fileInput.click());
    clearMediaBtn.addEventListener('click', clearPendingMedia);
    fileInput.addEventListener('change', () => {
        const f = fileInput.files && fileInput.files[0];
        if (f) attachFileFromBlob(f);
    });

    formEl.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeTarget) return;
        const text = msgInput.value.trim() || (!pendingFile ? '👍' : '');
        if (!text && !pendingFile) return;
        sendBtn.disabled = true;
        emojiPop.classList.remove('open');
        const currentReply = replyTarget;
        clearReplyTarget();
        lastTypingSentAt = 0;

        try {
            if (pendingFile) {
                const fd = new FormData();
                fd.append('action', 'send_media');
                fd.append('media', pendingFile);
                fd.append('caption', msgInput.value.trim());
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
                syncSendIcon();
                const tempId = tempMsgSeq--;
                const nowTime = new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
                renderedMsgs.push({
                    id: tempId,
                    sender_id: 0,
                    message: text,
                    reply_to_id: currentReply ? currentReply.id : null,
                    reply_preview: currentReply ? currentReply.preview : null,
                    reply_sender: currentReply ? currentReply.sender : null,
                    reactions: {},
                    is_unsent: 0,
                    is_read: 0,
                    timestamp: Math.floor(Date.now() / 1000),
                    time: nowTime,
                    is_me: true,
                    _pending: true
                });
                renderAllMessages(true);

                const payload = activeTarget.isGroup
                    ? { action: 'group_send', group_id: activeTarget.id, message: text }
                    : { action: 'send', receiver_id: activeTarget.id, message: text };
                if (currentReply) {
                    payload.reply_to_id = currentReply.id;
                    payload.reply_preview = currentReply.preview;
                    payload.reply_sender = currentReply.sender;
                }
                const r = await fetch('../backend/chat_api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const d = await r.json();
                const pIdx = renderedMsgs.findIndex(x => x.id === tempId);
                if (pIdx !== -1) renderedMsgs.splice(pIdx, 1);
                if (d && d.success && d.message) appendMessages([d.message], false);
                else renderAllMessages(false);
            }
        } catch (err) {
            renderAllMessages(false);
        }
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
                    isOnline: false,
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
                }, 2200);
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
            el.style.left = Math.min(maxL, Math.max(8, origLeft + dx)) + 'px';
            el.style.top = Math.min(maxT, Math.max(8, origTop + dy)) + 'px';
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
            if (c) openThread({ id: c.id, name: c.name, sub: c.is_online ? 'Active now' : (c.role || 'Player'), roleLabel: c.role || 'Player', isOnline: !!c.is_online, isGroup: false, avatar: c.avatar, picture: c.picture });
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
            if (d && d.success) showListView();
            else alert((d && d.error) ? d.error : 'Could not delete group.');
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
    const callFlipBtn = document.getElementById('ksCallFlipBtn');
    const callEndBtn = document.getElementById('ksCallEndBtn');
    const incToast = document.getElementById('ksIncomingToast');
    const incAvatar = document.getElementById('ksIncAvatar');
    const incName = document.getElementById('ksIncName');
    const incType = document.getElementById('ksIncType');
    const incAccept = document.getElementById('ksIncAccept');
    const incDecline = document.getElementById('ksIncDecline');

    let pc = null;
    let localStream = null;
    let callPeer = null;
    let incomingOffer = null;
    let lastSignalId = 0;
    let callTimerInt = null;
    let callSeconds = 0;
    let micMuted = false;
    let camOff = false;
    let camUnmirrored = false;
    let ringCtx = null;
    let ringInt = null;

    function ensureRingCtx() {
        try {
            if (!ringCtx) {
                const AC = window.AudioContext || window.webkitAudioContext;
                if (AC) ringCtx = new AC();
            }
            if (ringCtx && ringCtx.state === 'suspended') {
                ringCtx.resume().catch(() => {});
            }
        } catch (e) {}
        return ringCtx;
    }

    document.addEventListener('pointerdown', () => { if (ringCtx && ringCtx.state === 'suspended') ringCtx.resume().catch(() => {}); }, { passive: true });
    document.addEventListener('keydown', () => { if (ringCtx && ringCtx.state === 'suspended') ringCtx.resume().catch(() => {}); }, { passive: true });

    function playToneBurst(freq1, freq2, startOffset, duration, volume) {
        const ctx = ensureRingCtx();
        if (!ctx || ctx.state !== 'running') return;
        const now = ctx.currentTime + startOffset;
        const gain = ctx.createGain();
        gain.gain.setValueAtTime(0.0001, now);
        gain.gain.exponentialRampToValueAtTime(volume, now + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + duration);
        gain.connect(ctx.destination);

        [freq1, freq2].forEach(f => {
            if (!f) return;
            const osc = ctx.createOscillator();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(f, now);
            osc.connect(gain);
            osc.start(now);
            osc.stop(now + duration + 0.02);
        });
    }

    function stopRingtone() {
        if (ringInt) {
            clearInterval(ringInt);
            ringInt = null;
        }
    }

    function startRingtone(mode) {
        stopRingtone();
        ensureRingCtx();
        const playPattern = () => {
            if (mode === 'incoming') {
                // Messenger-style double chime
                playToneBurst(523.25, 659.25, 0.00, 0.22, 0.14);
                playToneBurst(659.25, 783.99, 0.24, 0.28, 0.14);
                playToneBurst(523.25, 659.25, 0.72, 0.22, 0.14);
                playToneBurst(659.25, 783.99, 0.96, 0.30, 0.14);
            } else {
                // Outgoing ringback tone
                playToneBurst(440, 480, 0.00, 0.90, 0.08);
            }
        };
        playPattern();
        ringInt = setInterval(playPattern, mode === 'incoming' ? 2400 : 3000);
    }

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
        stopRingtone();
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
        const conn = new RTCPeerConnection({ iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] });
        conn.onicecandidate = (ev) => { if (ev.candidate) sendSignal(peerId, callType, 'ice', ev.candidate); };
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
            if (['disconnected', 'failed', 'closed'].includes(conn.connectionState)) cleanupCall();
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
        callFlipBtn.style.display = peer.callType === 'video' ? 'inline-flex' : 'none';
        callOverlay.classList.add('open');
    }

    function cleanupCall() {
        stopRingtone();
        stopCallTimer();
        if (pc) { try { pc.close(); } catch (e) {} pc = null; }
        if (localStream) { localStream.getTracks().forEach(t => t.stop()); localStream = null; }
        remoteVideo.srcObject = null;
        localVideo.srcObject = null;
        callOverlay.classList.remove('open');
        incToast.classList.remove('open');
        callPeer = null;
        incomingOffer = null;
        micMuted = false;
        camOff = false;
        camUnmirrored = false;
        localVideo.classList.remove('ks-call-unmirror');
        remoteVideo.classList.remove('ks-call-unmirror');
        callMuteBtn.classList.remove('off');
        callCamBtn.classList.remove('off');
        callFlipBtn.classList.remove('off');
    }

    async function startCall(callType) {
        if (!activeTarget || activeTarget.isGroup) return;
        ensureRingCtx();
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
            startRingtone('outgoing');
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
    callFlipBtn.addEventListener('click', () => {
        camUnmirrored = !camUnmirrored;
        localVideo.classList.toggle('ks-call-unmirror', camUnmirrored);
        remoteVideo.classList.toggle('ks-call-unmirror', camUnmirrored);
        callFlipBtn.classList.toggle('off', camUnmirrored);
    });

    incAccept.addEventListener('click', async () => {
        if (!incomingOffer || !callPeer) return;
        stopRingtone();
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
                    callPeer = { id: sig.caller_id, name: sig.caller_name, avatar: sig.caller_avatar, picture: sig.caller_picture, callType: sig.call_type };
                    incomingOffer = JSON.parse(sig.payload);
                    const pic = fixUrl(sig.caller_picture);
                    incAvatar.innerHTML = pic ? `<img src="${esc(pic)}" alt="">` : esc(sig.caller_avatar || '⚽');
                    incName.textContent = sig.caller_name;
                    incType.textContent = sig.call_type === 'video' ? 'Incoming Video Call...' : 'Incoming Voice Call...';
                    incToast.classList.add('open');
                    startRingtone('incoming');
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
    setInterval(refreshUnread, 4000);
})();
</script>
