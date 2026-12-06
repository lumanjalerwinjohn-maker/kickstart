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

$delay_ms = 2600;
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
        html { background: #0f050b; }

        body {
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: 24px;
            font-family: 'DM Sans', system-ui, sans-serif;
            color: var(--text);
            background:
                radial-gradient(ellipse at 50% 38%, rgba(104, 19, 51, 0.55), transparent 62%),
                var(--bg);
            opacity: 0;
            animation: ksLoadFadeIn 0.28s ease-out forwards;
            transition: opacity 0.3s ease-out;
        }
        body.is-leaving { opacity: 0; }
        @keyframes ksLoadFadeIn { from { opacity: 0; } to { opacity: 1; } }

        main {
            width: 100%;
            max-width: 420px;
            text-align: center;
        }

        .brand {
            font-family: 'Outfit', sans-serif;
            font-weight: 800;
            font-size: clamp(32px, 9vw, 44px);
            letter-spacing: -0.5px;
            margin-bottom: 40px;
        }

        /* A ball rolling along the touchline */
        .pitch {
            position: relative;
            height: 56px;
            margin-bottom: 28px;
        }
        .line {
            position: absolute;
            left: 0; right: 0; bottom: 6px;
            height: 4px;
            border-radius: 2px;
            background: rgba(255, 255, 255, 0.12);
            overflow: hidden;
        }
        .fill {
            height: 100%;
            width: 100%;
            background: var(--gold);
            transform: scaleX(0);
            transform-origin: left;
            animation: fill var(--run) cubic-bezier(0.45, 0.05, 0.3, 1) forwards;
        }
        .ball-track {
            position: absolute;
            left: 0; right: 44px; bottom: 10px;
            height: 44px;
            will-change: transform;
            animation: slideTrack var(--run) cubic-bezier(0.45, 0.05, 0.3, 1) forwards;
        }
        .ball {
            width: 44px; height: 44px;
            will-change: transform;
            animation: spinBall var(--run) cubic-bezier(0.45, 0.05, 0.3, 1) forwards;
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
            font-size: 15px;
            color: var(--muted);
            min-height: 1.5em;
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

        <p class="status" id="status">Getting your training ready</p>
    </main>

    <script>
        var destination = <?= json_encode($destination) ?>;
        var delay = <?= (int)$delay_ms ?>;

        setTimeout(function () {
            document.getElementById('status').textContent = 'Kick-off';
        }, delay * 0.8);

        setTimeout(function () {
            document.body.classList.add('is-leaving');
        }, delay + 40);

        setTimeout(function () {
            window.location.replace(destination);
        }, delay + 320);
    </script>
</body>
</html>
