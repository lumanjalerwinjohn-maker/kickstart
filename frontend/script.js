/**
 * =========================================================
 * KICKSTART ACADEMY — CORE JAVASCRIPT SYSTEM (script.js)
 * Standalone Client-Side Logic & Interactions
 * =========================================================
 */

'use strict';

// Hide .php extension from the visible browser URL bar
if (window.history && window.history.replaceState && /\.php$/i.test(window.location.pathname)) {
    window.history.replaceState(null, '', window.location.pathname.replace(/\.php$/i, '') + window.location.search + window.location.hash);
}

// Unique Kickstart Global Loader for navigation, buttons & forms
window.ksShowLoader = function (label) {
    const el = document.getElementById('ksGlobalLoader');
    const txt = document.getElementById('ksGlobalLoaderText');
    if (!el) return;
    if (txt) txt.textContent = label || 'Loading...';
    el.classList.add('active');
    el.setAttribute('aria-hidden', 'false');
    clearTimeout(window.__ksLoaderSafety);
    window.__ksLoaderSafety = setTimeout(function () {
        el.classList.remove('active');
    }, 8000);
};

window.ksHideLoader = function () {
    const el = document.getElementById('ksGlobalLoader');
    if (!el) return;
    el.classList.remove('active');
    el.setAttribute('aria-hidden', 'true');
};

window.addEventListener('pageshow', function () {
    document.body.classList.remove('ks-page-leaving');
    window.ksHideLoader();
});

document.addEventListener('click', function (e) {
    if (e.defaultPrevented) return;
    const link = e.target.closest('a[href]');
    if (!link || link.target === '_blank' || link.hasAttribute('download') || e.metaKey || e.ctrlKey || e.shiftKey) return;
    if (link.closest('#ksFloatChatBox, #ksNotifDrawer')) return;
    const href = link.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;
    if (link.pathname === window.location.pathname && link.hash) return;
    if (link.origin !== window.location.origin) return;

    e.preventDefault();
    const isLogout = href.indexOf('logout.php') !== -1;
    const label = isLogout ? 'Signing out of Kickstart...' : ('Loading ' + (link.textContent.trim().replace(/\s+/g, ' ').slice(0, 28) || 'page') + '...');
    window.ksShowLoader(label);
    document.body.classList.add('ks-page-leaving');
    setTimeout(function () { window.location.href = link.href; }, 140);
});

document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    const form = e.target;
    if (!form || form.closest('#ksFloatChatBox') || form.classList.contains('activity-proof-review-form')) return;
    if (form.id === 'lessonProofForm' || form.id === 'drillProofForm') return;
    window.ksShowLoader('Saving & updating...');
});

/* ─────────────────────────────────────────────────────────
   1. GLOBAL SIDEBAR & MOBILE NAVIGATION
───────────────────────────────────────────────────────── */
function initSidebar() {
    const btn = document.getElementById('sidebarToggle');
    const ov  = document.getElementById('sidebarOverlay');
    const sb  = document.getElementById('sidebar');

    if (!btn || !sb) return;

    // Prevent duplicate event listeners
    if (btn.dataset.sidebarInitialized === 'true') return;
    btn.dataset.sidebarInitialized = 'true';

    function openMenu() {
        sb.classList.add('open');
        if (ov) ov.classList.add('open');
        btn.innerHTML = '&times;';
        btn.setAttribute('aria-expanded', 'true');
        btn.setAttribute('title', 'Close navigation menu');
        document.body.style.overflow = 'hidden';
        sb.scrollTop = 0; // Scroll to top of sidebar
    }

    function closeMenu() {
        sb.classList.remove('open');
        if (ov) ov.classList.remove('open');
        btn.innerHTML = '&#9776;';
        btn.setAttribute('aria-expanded', 'false');
        btn.setAttribute('title', 'Open navigation menu');
        document.body.style.overflow = '';
    }

    function toggleMenu(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (sb.classList.contains('open')) {
            closeMenu();
        } else {
            openMenu();
        }
    }

    btn.addEventListener('click', toggleMenu);
    if (ov) {
        ov.addEventListener('click', function(e) {
            e.preventDefault();
            closeMenu();
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sb.classList.contains('open')) {
            closeMenu();
        }
    });

    window.addEventListener('resize', function() {
        if (window.innerWidth > 900 && sb.classList.contains('open')) {
            closeMenu();
        }
    });
}

/* ─────────────────────────────────────────────────────────
   2. TOPBAR USER PROFILE DROPDOWN
───────────────────────────────────────────────────────── */
function initUserDropdown() {
    const topbarUser = document.getElementById('topbarUser');
    const userDropdown = document.getElementById('userDropdown');

    if (!topbarUser || !userDropdown) return;

    topbarUser.addEventListener('click', function(e) {
        e.stopPropagation();
        userDropdown.classList.toggle('open');
    });

    document.addEventListener('click', function(e) {
        if (!topbarUser.contains(e.target)) {
            userDropdown.classList.remove('open');
        }
    });
}

/* ─────────────────────────────────────────────────────────
   3. PASSWORD VISIBILITY TOGGLE (EYE BUTTON)
───────────────────────────────────────────────────────── */
function togglePasswordVisibility(inputId, button) {
    const field = document.getElementById(inputId);
    if (!field) return;

    const isPassword = field.type === 'password';
    field.type = isPassword ? 'text' : 'password';

    if (button) {
        if (isPassword) {
            button.innerHTML = `
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                    <line x1="1" y1="1" x2="23" y2="23"/>
                </svg>
            `;
        } else {
            button.innerHTML = `
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            `;
        }
    }
}

/* ─────────────────────────────────────────────────────────
   4. SIGN IN & SIGN UP FORM SMOOTH SWITCHING
───────────────────────────────────────────────────────── */
let isTransitioning = false;

function transitionToForm(target) {
    if (isTransitioning) return;
    const isSignin = target === 'signin';
    const currentForm = isSignin ? document.getElementById('signupForm') : document.getElementById('signinForm');
    const nextForm = isSignin ? document.getElementById('signinForm') : document.getElementById('signupForm');
    const bgSignin = document.getElementById('bgSignin');
    const bgSignup = document.getElementById('bgSignup');
    const topCursiveTag = document.getElementById('topCursiveTag');

    if (!currentForm || !nextForm) return;

    isTransitioning = true;
    document.body.classList.toggle('is-signup', !isSignin);

    // Crossfade clean background photos
    if (bgSignin && bgSignup) {
        if (isSignin) {
            bgSignin.style.opacity = '1';
            bgSignup.style.opacity = '0';
        } else {
            bgSignin.style.opacity = '0';
            bgSignup.style.opacity = '1';
        }
    }

    // Top Cursive Tagline
    if (topCursiveTag) {
        if (isSignin) {
            topCursiveTag.style.opacity = '1';
            topCursiveTag.style.pointerEvents = 'auto';
            topCursiveTag.style.transform = 'translateY(0)';
        } else {
            topCursiveTag.style.opacity = '0';
            topCursiveTag.style.pointerEvents = 'none';
            topCursiveTag.style.transform = 'translateY(-8px)';
        }
    }

    // Two-Phase Animation: Fade Out current form -> Fade In next form
    currentForm.classList.remove('view-active');
    currentForm.classList.add('fading-out');

    setTimeout(() => {
        currentForm.classList.remove('fading-out');
        currentForm.classList.add('view-hidden');

        nextForm.classList.remove('view-hidden');
        nextForm.classList.add('view-active');

        isTransitioning = false;
    }, 200);

    // Update browser URL without reload
    const newUrl = window.location.pathname + '?form=' + target;
    window.history.replaceState({ form: target }, '', newUrl);
}

/* ─────────────────────────────────────────────────────────
   5. AUTO-POPULATE USERNAME FROM FULL NAME / EMAIL
───────────────────────────────────────────────────────── */
function initAutoUsername() {
    const fullNameInput = document.getElementById('signupFullName');
    const emailInput = document.getElementById('signupEmail');
    const usernameField = document.getElementById('signupUsername');

    if (!usernameField) return;

    function populate() {
        let candidate = '';
        if (emailInput && emailInput.value.includes('@')) {
            candidate = emailInput.value.split('@')[0];
        } else if (fullNameInput && fullNameInput.value.trim().length > 0) {
            candidate = fullNameInput.value.trim().replace(/\s+/g, '_');
        }
        candidate = candidate.toLowerCase().replace(/[^a-z0-9_]/g, '');
        if (candidate.length < 3) {
            candidate = 'user_' + Math.floor(1000 + Math.random() * 9000);
        }
        usernameField.value = candidate.substring(0, 24);
    }

    if (fullNameInput) fullNameInput.addEventListener('input', populate);
    if (emailInput) emailInput.addEventListener('input', populate);
}

/* ─────────────────────────────────────────────────────────
   6. YOUTUBE EMBED HELPER
───────────────────────────────────────────────────────── */
function buildEmbedUrl(videoVal) {
    if (!videoVal || !videoVal.trim()) return '';
    videoVal = videoVal.trim();
    if (videoVal.includes('youtube.com/embed/')) return videoVal;
    let id = videoVal;
    let query = 'rel=0';
    if (videoVal.includes('?')) {
        const parts = videoVal.split('?');
        id = parts[0];
        query = parts[1] + '&rel=0';
    }
    return 'https://www.youtube.com/embed/' + encodeURIComponent(id) + '?' + query;
}

/* ─────────────────────────────────────────────────────────
   7. INITIALIZATION ON DOM READY
───────────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function() {
    initSidebar();
    initUserDropdown();
    initAutoUsername();

    // Sign up form password validation
    const signupFormElem = document.getElementById('signupForm');
    if (signupFormElem) {
        signupFormElem.addEventListener('submit', function(e) {
            const pwdField = document.getElementById('signupPassword');
            const confirmField = document.getElementById('signupPasswordConfirm');
            if (pwdField && confirmField && pwdField.value !== confirmField.value) {
                e.preventDefault();
                alert('Passwords do not match. Please verify your password confirmation.');
                return false;
            }
        });
    }
});


// Keep the authenticated user's presence fresh while any academy page is open.
(function maintainKickstartPresence() {
    if (!document.querySelector('.sidebar')) return;
    const pingPresence = () => fetch('chat_api.php?action=presence', {
        credentials: 'same-origin',
        cache: 'no-store'
    }).catch(() => {});
    pingPresence();
    window.setInterval(pingPresence, 30000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pingPresence();
    });
})();