import { initializeApp } from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js';
import {
    FacebookAuthProvider,
    GoogleAuthProvider,
    getAuth,
    getRedirectResult,
    onAuthStateChanged,
    sendEmailVerification,
    signInWithPopup,
    signInWithRedirect
} from 'https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js';

const config = window.KICKSTART_FIREBASE_CONFIG || {};
const requiredConfig = ['apiKey', 'authDomain', 'projectId', 'appId'];
const missingConfig = requiredConfig.some(key => !String(config[key] || '').trim());

function setButtonBusy(button, busy) {
    if (!button) return;
    if (!button.dataset.originalContent) {
        button.dataset.originalContent = button.innerHTML;
    }
    button.setAttribute('aria-busy', busy ? 'true' : 'false');
    button.style.pointerEvents = busy ? 'none' : '';
    button.style.opacity = busy ? '0.7' : '';
    if (busy) {
        button.innerHTML = '<span class="oauth-loading-dot" aria-hidden="true"></span> Connecting...';
    } else {
        button.innerHTML = button.dataset.originalContent;
    }
}

function getErrorMessage(error) {
    const code = error?.code || '';
    if (code === 'auth/popup-closed-by-user' || code === 'auth/cancelled-popup-request') return '';
    if (code === 'auth/unauthorized-domain') {
        return 'This website address is not authorized in Firebase Authentication. Add localhost or 127.0.0.1 to Authorized domains.';
    }
    if (code === 'auth/unauthorized-continue-uri') {
        return 'Firebase blocked the verification return address. Add this website to Firebase Authentication authorized domains.';
    }
    if (code === 'auth/operation-not-allowed') {
        return 'This sign-in provider is not enabled in Firebase Authentication yet.';
    }
    if (code === 'auth/account-exists-with-different-credential') {
        return 'This email already uses another sign-in method. Sign in with that method first.';
    }
    if (code === 'auth/too-many-requests') {
        return 'Too many verification attempts. Wait a little while before trying again.';
    }
    return error?.message || 'Could not complete social sign-in. Please try again.';
}

if (missingConfig) {
    window.kickstartFirebaseOAuth = function () {
        window.alert('Google and Facebook sign-in still need the Firebase Web app settings.');
    };
} else {
    const auth = getAuth(initializeApp(config));
    const redirectStorageKey = 'kickstart.social-auth-flow';
    const verificationStorageKey = 'kickstart.pending-provider-verification';

    function createProvider(providerName) {
        if (providerName === 'google') {
            const provider = new GoogleAuthProvider();
            provider.setCustomParameters({ prompt: 'select_account' });
            return provider;
        }
        const provider = new FacebookAuthProvider();
        provider.addScope('email');
        provider.setCustomParameters({
            auth_type: 'reauthenticate'
        });
        return provider;
    }

    function readPendingVerification() {
        try {
            const pending = JSON.parse(localStorage.getItem(verificationStorageKey) || 'null');
            if (!pending || !pending.uid || !['google', 'facebook'].includes(pending.provider)) return null;
            if (Date.now() - Number(pending.createdAt || 0) > 24 * 60 * 60 * 1000) {
                localStorage.removeItem(verificationStorageKey);
                return null;
            }
            return pending;
        } catch (_) {
            return null;
        }
    }

    function savePendingVerification(user, flow) {
        const pending = {
            uid: user.uid,
            email: user.email || '',
            provider: flow.provider,
            mode: flow.mode,
            role: flow.role || 'player',
            createdAt: Date.now()
        };
        localStorage.setItem(verificationStorageKey, JSON.stringify(pending));
        return pending;
    }

    function showVerificationView(email, message) {
        const emailElement = document.getElementById('providerVerificationEmail');
        const messageElement = document.getElementById('providerVerificationMessage');
        if (emailElement) emailElement.textContent = email || '';
        if (messageElement) messageElement.textContent = message;
        if (typeof window.transitionToForm === 'function') {
            window.transitionToForm('verify');
        }
    }

    function verificationContinueUrl() {
        const url = new URL(window.location.pathname, window.location.origin);
        url.searchParams.set('emailVerification', 'complete');
        return url.toString();
    }

    async function requestEmailVerification(user, flow) {
        if (flow?.provider === 'facebook') {
            return false;
        }
        if (!user.email) {
            showVerificationView('', 'Your provider did not share an email address. Allow email access in your provider settings, then try again.');
            return false;
        }

        const pending = savePendingVerification(user, flow);
        showVerificationView(pending.email, 'A verification email is on its way. Open its link, then return here to finish signing in.');

        try {
            await sendEmailVerification(user, { url: verificationContinueUrl() });
            showVerificationView(pending.email, 'A verification email was sent. Open the link in that email, then return here to finish signing in.');
        } catch (error) {
            showVerificationView(pending.email, getErrorMessage(error));
        }
        return false;
    }

    async function createKickstartSession(user, flow) {
        if (flow.provider !== 'facebook') {
            await user.reload();
            if (!user.emailVerified) {
                return requestEmailVerification(user, flow);
            }
        }

        const idToken = await user.getIdToken(true);
        const formData = new FormData();
        formData.append('id_token', idToken);
        formData.append('provider', flow.provider);
        formData.append('mode', flow.mode);
        formData.append('role', flow.role || 'player');

        const response = await fetch('oauth.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            body: formData
        });
        const rawText = await response.text();
        let data = {};
        try {
            data = JSON.parse(rawText);
        } catch (e) {
            console.error('Non-JSON response from oauth.php:', rawText);
        }
        if (data.code === 'email_verification_required' && flow.provider !== 'facebook') {
            return requestEmailVerification(user, flow);
        }
        if (!response.ok || !data.success || !data.redirect) {
            const errorMsg = data.error || (rawText && rawText.length < 150 ? rawText : 'Could not connect this provider account to Kickstart.');
            throw new Error(errorMsg);
        }

        localStorage.removeItem(verificationStorageKey);
        window.location.assign(data.redirect);
        return true;
    }

    window.kickstartFirebaseOAuth = async function (providerName, mode, button) {
        localStorage.removeItem(verificationStorageKey);
        const flow = {
            provider: providerName === 'facebook' ? 'facebook' : 'google',
            mode: mode === 'signup' ? 'signup' : 'signin',
            role: mode === 'signup'
                ? (document.querySelector('#signupForm select[name="role"]')?.value || 'player')
                : 'player'
        };
        setButtonBusy(button, true);

        try {
            try {
                await auth.signOut();
            } catch (_) {}
            const provider = createProvider(flow.provider);
            const result = await signInWithPopup(auth, provider);
            const redirected = await createKickstartSession(result.user, flow);
            if (!redirected) setButtonBusy(button, false);
        } catch (error) {
            const message = getErrorMessage(error);
            if (message) window.alert(message);
            setButtonBusy(button, false);
        }
    };

    document.getElementById('resendProviderVerificationButton')?.addEventListener('click', async event => {
        const button = event.currentTarget;
        const user = auth.currentUser;
        const pending = readPendingVerification();
        if (!pending || !user || user.uid !== pending.uid) {
            showVerificationView(pending?.email || '', 'Sign in with the same Google or Facebook account that received the verification email.');
            return;
        }

        button.disabled = true;
        try {
            await user.reload();
            if (user.emailVerified) {
                await createKickstartSession(user, pending);
            } else {
                await requestEmailVerification(user, pending);
            }
        } catch (error) {
            showVerificationView(user.email, getErrorMessage(error));
        } finally {
            button.disabled = false;
        }
    });

    document.getElementById('checkProviderVerificationButton')?.addEventListener('click', async () => {
        const user = auth.currentUser;
        const pending = readPendingVerification();
        if (!pending || !user || user.uid !== pending.uid) {
            showVerificationView(pending?.email || '', 'Sign in with the same Google or Facebook account that received the verification email.');
            return;
        }

        try {
            await user.reload();
            if (!user.emailVerified) {
                showVerificationView(user.email, 'The email is not verified yet. Open the link from the verification email, then try again.');
                return;
            }
            await createKickstartSession(user, pending);
        } catch (error) {
            showVerificationView(user.email, getErrorMessage(error));
        }
    });

    let verificationResumeBusy = false;
    async function resumeEmailVerification(user) {
        if (verificationResumeBusy) return;
        verificationResumeBusy = true;
        try {
            const pending = readPendingVerification();
            if (!pending) {
                showVerificationView(user?.email || '', 'Email verification was opened. Sign in with Google or Facebook to continue.');
                return;
            }
            if (!user || user.uid !== pending.uid) {
                showVerificationView(pending.email, 'Email verification was opened. Sign in with the same provider account to continue.');
                return;
            }

            try {
                await user.reload();
                if (!user.emailVerified) {
                    showVerificationView(user.email, 'The email is not verified yet. Open the link from the verification email, then try again.');
                    return;
                }
                await createKickstartSession(user, pending);
            } catch (error) {
                showVerificationView(user.email, getErrorMessage(error));
            }
        } finally {
            verificationResumeBusy = false;
        }
    }

    const verificationCallback = new URLSearchParams(window.location.search).get('emailVerification') === 'complete';
    if (verificationCallback) {
        onAuthStateChanged(auth, user => {
            void resumeEmailVerification(user);
        });
    }

    getRedirectResult(auth).then(async result => {
        if (!result?.user) return;
        let flow;
        try {
            flow = JSON.parse(sessionStorage.getItem(redirectStorageKey) || 'null');
        } catch (_) {
            flow = null;
        }
        sessionStorage.removeItem(redirectStorageKey);
        if (!flow) {
            flow = { provider: 'facebook', mode: 'signin', role: 'player' };
        }
        await createKickstartSession(result.user, flow);
    }).catch(error => {
        sessionStorage.removeItem(redirectStorageKey);
        const message = getErrorMessage(error);
        if (message) window.alert(message);
    });
}
