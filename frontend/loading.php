<?php
session_start();

$defaultDest = 'login.php';
if (isset($_SESSION['user_id'])) {
    $uRole = $_SESSION['role'] ?? 'player';
    $defaultDest = ($uRole === 'admin') ? 'admin.php' : (($uRole === 'coach') ? 'coach.php' : 'index.php');
}

$destination = trim((string)($_GET['redirect'] ?? $defaultDest));
if ($destination === '' || (preg_match('/^https?:\/\//i', $destination) && !preg_match('/^(https?:\/\/(localhost|127\.0\.0\.1))/i', $destination))) {
    $destination = $defaultDest;
}

$customMsg = trim((string)($_GET['msg'] ?? 'Getting your training ready'));
if ($customMsg === '') $customMsg = 'Getting your training ready';
$delay_ms = isset($_GET['fast']) ? 1100 : 2600;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Getting your training ready | Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <noscript>
        <meta http-equiv="refresh" content="3;url=<?= htmlspecialchars($destination, ENT_QUOTES, 'UTF-8') ?>">
    </noscript>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500&family=Outfit:wght@700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #0f050b;
            --maroon: #681333;
            --gold: #f3b233;
            --text: #fff6f8;
            --muted: #c29da9;
            --run: <?= (int)$delay_ms ?>ms;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { background: #0f050b; height: 100%; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: max(20px, env(safe-area-inset-top)) clamp(16px, 5vw, 32px) max(20px, env(safe-area-inset-bottom));
            font-family: 'DM Sans', system-ui, sans-serif;
            color: var(--text);
            background:
                radial-gradient(ellipse at 50% 38%, rgba(104, 19, 51, 0.55), transparent 62%),
                var(--bg);
            overflow: hidden;
            opacity: 0;
            transform: translate3d(0, 6px, 0);
            animation: ksLoadFadeIn 0.42s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            transition: opacity 0.36s cubic-bezier(0.22, 1, 0.36, 1), transform 0.36s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: opacity, transform;
        }
        body.is-leaving {
            opacity: 0;
            transform: translate3d(0, -4px, 0) scale(0.99);
        }
        @keyframes ksLoadFadeIn {
            from { opacity: 0; transform: translate3d(0, 6px, 0); }
            to { opacity: 1; transform: translate3d(0, 0, 0); }
        }

        main {
            width: 100%;
            max-width: min(420px, 100%);
            text-align: center;
        }

        .brand {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: clamp(30px, 8vw, 46px);
            letter-spacing: -0.5px;
            margin-bottom: clamp(28px, 5vh, 42px);
        }

        /* A ball rolling along the touchline */
        .pitch {
            position: relative;
            height: clamp(48px, 8vw, 56px);
            margin-bottom: clamp(20px, 4vh, 28px);
        }
        .line {
            position: absolute;
            left: 0; right: 0; bottom: 6px;
            height: 4px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.12);
            overflow: hidden;
        }
        .fill {
            height: 100%;
            width: 100%;
            background: linear-gradient(90deg, #d98f16, var(--gold), #ffd36e);
            box-shadow: 0 0 12px rgba(243, 178, 51, 0.55);
            transform: scaleX(0);
            transform-origin: left;
            will-change: transform;
            animation: fill var(--run) cubic-bezier(0.37, 0, 0.18, 1) forwards;
        }
        .ball-track {
            position: absolute;
            left: 0; right: clamp(36px, 7vw, 44px); bottom: 10px;
            height: clamp(36px, 7vw, 44px);
            will-change: transform;
            animation: slideTrack var(--run) cubic-bezier(0.37, 0, 0.18, 1) forwards;
        }
        .ball {
            width: clamp(36px, 7vw, 44px);
            height: clamp(36px, 7vw, 44px);
            will-change: transform;
            animation: spinBall var(--run) cubic-bezier(0.37, 0, 0.18, 1) forwards;
        }
        .ball svg { display: block; width: 100%; height: 100%; }

        @keyframes fill {
            from { transform: scaleX(0); }
            to   { transform: scaleX(1); }
        }
        @keyframes slideTrack {
            from { transform: translate3d(0, 0, 0); }
            to   { transform: translate3d(100%, 0, 0); }
        }
        @keyframes spinBall {
            from { transform: rotate(0deg); }
            to   { transform: rotate(720deg); }
        }

        .status {
            font-size: clamp(14px, 3.5vw, 15.5px);
            color: var(--muted);
            min-height: 1.5em;
            transition: opacity 0.22s ease, transform 0.22s ease;
        }
        .status.is-swapping {
            opacity: 0;
            transform: translate3d(0, 3px, 0);
        }

        @media (prefers-reduced-motion: reduce) {
            body, .fill, .ball-track, .ball, .status {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body>
    <main role="status" aria-live="polite">
        <div class="brand">Kick<span style="color: var(--gold);">start</span></div>

        <div class="pitch" aria-hidden="true">
            <div class="ball-track">
                <div class="ball">
                    <svg viewBox="0 0 44 44">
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
            </div>
            <div class="line"><div class="fill"></div></div>
        </div>

        <p class="status" id="status"><?= htmlspecialchars($customMsg, ENT_QUOTES, 'UTF-8') ?></p>
    </main>

    <script>
        var destination = <?= json_encode($destination) ?>;
        var delay = <?= (int)$delay_ms ?>;
        var statusEl = document.getElementById('status');

        setTimeout(function () {
            if (!statusEl) return;
            statusEl.classList.add('is-swapping');
            setTimeout(function () {
                statusEl.textContent = 'Kick-off';
                statusEl.classList.remove('is-swapping');
            }, 180);
        }, Math.max(0, delay * 0.78 - 180));

        setTimeout(function () {
            requestAnimationFrame(function () {
                document.body.classList.add('is-leaving');
            });
        }, delay + 40);

        setTimeout(function () {
            window.location.replace(destination);
        }, delay + 380);
    </script>
</body>
</html>
