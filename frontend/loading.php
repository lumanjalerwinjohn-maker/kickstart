<?php
/**
 * Kickstart Football Academy - Interactive Loading / Splash Screen
 */
$destination = $_GET['redirect'] ?? 'login.php';
// Prevent open-redirect vulnerabilities
if (preg_match('/^https?:\/\//i', $destination) && !preg_match('/^(https?:\/\/(localhost|127\.0\.0\.1|kickstart))/i', $destination)) {
    $destination = 'login.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kickstart Academy — Loading...</title>
    <link rel="icon" type="image/svg+xml" href="../images/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,800;0,900;1,800;1,900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Outfit:wght@600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-base: #040d07;
            --bg-card: rgba(10, 26, 17, 0.7);
            --border-glow: rgba(120, 245, 38, 0.35);
            --neon-green: #78f526;
            --neon-lime: #b8ff65;
            --mint: #2dd4bf;
            --text-main: #ffffff;
            --text-muted: #94a3b8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            user-select: none;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: radial-gradient(circle at 50% 30%, #0a2416 0%, #040d07 70%, #010503 100%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
        }

        /* ── Pitch Ambient Background ── */
        .ambient-field {
            position: absolute;
            inset: 0;
            pointer-events: none;
            overflow: hidden;
            opacity: 0.35;
        }

        .field-center-circle {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 580px;
            height: 580px;
            border: 2px dashed rgba(120, 245, 38, 0.2);
            border-radius: 50%;
            animation: radarPulse 8s linear infinite;
        }

        .field-center-line {
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(120, 245, 38, 0.25), transparent);
        }

        .ambient-glow-spot {
            position: absolute;
            top: 25%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 450px;
            height: 450px;
            background: radial-gradient(circle, rgba(120, 245, 38, 0.18) 0%, rgba(45, 212, 191, 0.08) 45%, transparent 70%);
            filter: blur(40px);
            border-radius: 50%;
            animation: ambientFloat 6s ease-in-out infinite alternate;
        }

        /* ── Splash Container ── */
        .splash-card {
            position: relative;
            z-index: 10;
            width: 90%;
            max-width: 440px;
            background: var(--bg-card);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.7), 0 0 30px rgba(120, 245, 38, 0.1);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border-radius: 28px;
            padding: 42px 32px 36px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            animation: cardAppear 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* ── Animated Ball & Logo Icon ── */
        .ball-orbit-wrapper {
            position: relative;
            width: 110px;
            height: 110px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .orbit-ring {
            position: absolute;
            inset: -8px;
            border-radius: 50%;
            border: 2px dashed rgba(120, 245, 38, 0.3);
            animation: ringSpin 10s linear infinite;
        }

        .orbit-pulse {
            position: absolute;
            inset: -14px;
            border-radius: 50%;
            border: 1.5px solid rgba(45, 212, 191, 0.25);
            animation: pulseWave 2.4s ease-out infinite;
        }

        .brand-badge {
            width: 86px;
            height: 86px;
            border-radius: 24px;
            background: linear-gradient(135deg, #102d1d, #091a11);
            border: 2px solid var(--border-glow);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.5), 0 0 20px rgba(120, 245, 38, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 2;
            overflow: hidden;
        }

        .brand-badge img {
            width: 58px;
            height: 58px;
            object-fit: contain;
            filter: drop-shadow(0 4px 10px rgba(0, 0, 0, 0.4));
            animation: badgeBounce 2.5s ease-in-out infinite;
        }

        .ball-satellite {
            position: absolute;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #ffffff;
            box-shadow: 0 0 14px var(--neon-green), 0 0 4px #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            animation: satelliteOrbit 3.2s linear infinite;
        }

        /* ── Typography ── */
        .brand-title {
            font-family: 'Outfit', 'Montserrat', sans-serif;
            font-size: 26px;
            font-weight: 900;
            letter-spacing: 0.8px;
            color: #ffffff;
            text-transform: uppercase;
            line-height: 1.15;
            margin-bottom: 6px;
        }

        .brand-title span {
            background: linear-gradient(135deg, var(--neon-lime), var(--mint));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .brand-tagline {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-muted);
            letter-spacing: 1.2px;
            text-transform: uppercase;
            margin-bottom: 28px;
        }

        /* ── Dynamic Progress Section ── */
        .progress-box {
            width: 100%;
            margin-bottom: 22px;
        }

        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
            font-size: 12px;
            font-weight: 700;
        }

        .progress-status {
            color: #cbd5e1;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            background: var(--neon-green);
            border-radius: 50%;
            box-shadow: 0 0 8px var(--neon-green);
            animation: dotBlink 1s ease-in-out infinite alternate;
        }

        .progress-percent {
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            font-weight: 800;
            color: var(--neon-lime);
        }

        .progress-bar-track {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 999px;
            overflow: hidden;
            position: relative;
        }

        .progress-bar-fill {
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 0%;
            background: linear-gradient(90deg, #10b981, var(--neon-green), #5eead4);
            border-radius: 999px;
            box-shadow: 0 0 16px rgba(120, 245, 38, 0.8);
            transition: width 0.15s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .progress-bar-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            animation: shimmer 1.5s infinite;
        }

        /* ── Dynamic Tips / Messages ── */
        .tip-container {
            min-height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 14px;
            padding: 8px 16px;
            width: 100%;
            margin-bottom: 20px;
        }

        .tip-text {
            font-size: 12.5px;
            font-weight: 500;
            color: #d1fae5;
            line-height: 1.4;
            transition: opacity 0.25s ease, transform 0.25s ease;
        }

        /* ── Fast Skip Button ── */
        .skip-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            font-size: 11.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            cursor: pointer;
            padding: 6px 14px;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .skip-btn:hover {
            color: var(--neon-lime);
            background: rgba(120, 245, 38, 0.08);
            transform: translateX(2px);
        }

        /* ── Exit Fade Animation ── */
        .splash-fade-out {
            animation: cardDisappear 0.6s cubic-bezier(0.7, 0, 0.84, 0) forwards;
        }

        /* ── Keyframes ── */
        @keyframes ringSpin {
            to { transform: rotate(360deg); }
        }

        @keyframes pulseWave {
            0% { transform: scale(0.9); opacity: 0.8; }
            100% { transform: scale(1.35); opacity: 0; }
        }

        @keyframes satelliteOrbit {
            0% { transform: rotate(0deg) translateX(55px) rotate(0deg); }
            100% { transform: rotate(360deg) translateX(55px) rotate(-360deg); }
        }

        @keyframes badgeBounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        @keyframes ambientFloat {
            0% { transform: translate(-50%, -50%) scale(1); }
            100% { transform: translate(-50%, -46%) scale(1.15); }
        }

        @keyframes radarPulse {
            0% { transform: translate(-50%, -50%) scale(0.95); opacity: 0.2; }
            50% { transform: translate(-50%, -50%) scale(1.05); opacity: 0.4; }
            100% { transform: translate(-50%, -50%) scale(0.95); opacity: 0.2; }
        }

        @keyframes dotBlink {
            from { opacity: 0.3; transform: scale(0.85); }
            to { opacity: 1; transform: scale(1.15); }
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        @keyframes cardAppear {
            from { opacity: 0; transform: scale(0.9) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        @keyframes cardDisappear {
            from { opacity: 1; transform: scale(1); filter: blur(0px); }
            to { opacity: 0; transform: scale(1.08); filter: blur(12px); }
        }

        /* ── Mobile responsiveness ── */
        @media (max-width: 480px) {
            .splash-card {
                padding: 34px 22px 28px;
                border-radius: 24px;
            }
            .brand-title {
                font-size: 22px;
            }
            .ball-orbit-wrapper {
                width: 95px;
                height: 95px;
                margin-bottom: 20px;
            }
            .brand-badge {
                width: 76px;
                height: 76px;
            }
            .brand-badge img {
                width: 48px;
                height: 48px;
            }
        }
    </style>
</head>
<body>

    <!-- Field Ambiance -->
    <div class="ambient-field" aria-hidden="true">
        <div class="ambient-glow-spot"></div>
        <div class="field-center-circle"></div>
        <div class="field-center-line"></div>
    </div>

    <!-- Main Splash Card -->
    <div class="splash-card" id="splashCard">

        <!-- Logo & Orbiting Ball -->
        <div class="ball-orbit-wrapper">
            <div class="orbit-pulse"></div>
            <div class="orbit-ring"></div>
            <div class="brand-badge">
                <img src="../images/logo.svg" alt="Kickstart Logo">
            </div>
            <div class="ball-satellite" title="Match Ball">⚽</div>
        </div>

        <!-- Typography -->
        <h1 class="brand-title">KICKSTART <span>ACADEMY</span></h1>
        <p class="brand-tagline">Better Players Start Here</p>

        <!-- Progress Bar -->
        <div class="progress-box">
            <div class="progress-header">
                <span class="progress-status">
                    <span class="status-dot"></span>
                    <span id="statusLabel">Initializing kick-off...</span>
                </span>
                <span class="progress-percent" id="percentLabel">0%</span>
            </div>
            <div class="progress-bar-track">
                <div class="progress-bar-fill" id="progressBar"></div>
            </div>
        </div>

        <!-- Dynamic Training Tip -->
        <div class="tip-container">
            <p class="tip-text" id="tipText">Connecting to Kickstart pitch and locker room...</p>
        </div>

        <!-- Fast Skip Option -->
        <button type="button" class="skip-btn" onclick="finishAndRedirect()" title="Skip straight to app">
            <span>Skip Kickoff</span>
            <span>&rarr;</span>
        </button>

    </div>

    <script>
        const targetUrl = <?= json_encode($destination) ?>;
        const progressBar = document.getElementById('progressBar');
        const percentLabel = document.getElementById('percentLabel');
        const statusLabel = document.getElementById('statusLabel');
        const tipText = document.getElementById('tipText');
        const splashCard = document.getElementById('splashCard');

        const tipsList = [
            "Connecting to Kickstart pitch and locker room...",
            "Setting up cones, slalom markers, and agility gates...",
            "Calibrating ball touch drills & skill tutorials...",
            "Loading player tactics and squad pitch...",
            "Polishing boots & tying laces... Kick-off ready!"
        ];

        let currentProgress = 0;
        let isRedirecting = false;

        function updateTip(stage) {
            if (tipsList[stage]) {
                tipText.style.opacity = '0';
                tipText.style.transform = 'translateY(5px)';
                setTimeout(() => {
                    tipText.textContent = tipsList[stage];
                    tipText.style.opacity = '1';
                    tipText.style.transform = 'translateY(0)';
                }, 200);
            }
        }

        // Smooth progressive simulation
        const progressInterval = setInterval(() => {
            if (isRedirecting) return;

            // Increment with realistic acceleration
            if (currentProgress < 30) {
                currentProgress += Math.floor(Math.random() * 5) + 3;
                statusLabel.textContent = "Warming up on pitch...";
            } else if (currentProgress < 65) {
                currentProgress += Math.floor(Math.random() * 6) + 4;
                statusLabel.textContent = "Assembling training drills...";
                if (currentProgress >= 40 && tipText.dataset.stage !== '1') {
                    tipText.dataset.stage = '1';
                    updateTip(1);
                }
            } else if (currentProgress < 90) {
                currentProgress += Math.floor(Math.random() * 4) + 2;
                statusLabel.textContent = "Synchronizing squad tactics...";
                if (currentProgress >= 70 && tipText.dataset.stage !== '2') {
                    tipText.dataset.stage = '2';
                    updateTip(2);
                }
            } else if (currentProgress < 100) {
                currentProgress += 3;
                statusLabel.textContent = "Final kickoff whistle...";
                if (tipText.dataset.stage !== '3') {
                    tipText.dataset.stage = '3';
                    updateTip(4);
                }
            }

            if (currentProgress >= 100) {
                currentProgress = 100;
                clearInterval(progressInterval);
                finishAndRedirect();
            }

            progressBar.style.width = currentProgress + '%';
            percentLabel.textContent = currentProgress + '%';
        }, 55);

        function finishAndRedirect() {
            if (isRedirecting) return;
            isRedirecting = true;
            clearInterval(progressInterval);

            progressBar.style.width = '100%';
            percentLabel.textContent = '100%';
            statusLabel.textContent = "Kick-off Ready!";

            splashCard.classList.add('splash-fade-out');

            setTimeout(() => {
                window.location.replace(targetUrl);
            }, 550);
        }
    </script>
</body>
</html>
