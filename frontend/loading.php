<?php
/**
 * Kickstart Football Academy - Ultra Unique Interactive 3D Hologram Loading Screen
 */
$destination = $_GET['redirect'] ?? 'login.php';
if (preg_match('/^https?:\/\//i', $destination) && !preg_match('/^(https?:\/\/(localhost|127\.0\.0\.1|kickstart))/i', $destination)) {
    $destination = 'login.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Kickstart Academy — Hologram Kickoff</title>
    <link rel="icon" type="image/svg+xml" href="../images/logo.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,800;0,900;1,900&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Outfit:wght@700;800;900&family=JetBrains+Mono:wght@600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --neon-green: #78f526;
            --neon-glow: #b8ff65;
            --mint-cyan: #2dd4bf;
            --electric-blue: #38bdf8;
            --bg-void: #030805;
            --surface: rgba(7, 21, 14, 0.78);
            --border-glow: rgba(120, 245, 38, 0.35);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            user-select: none;
            -webkit-user-select: none;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            background: var(--bg-void);
            color: #ffffff;
            min-height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* ── Fullscreen Particle & Physics Canvas ── */
        #fxCanvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: auto;
            cursor: pointer;
        }

        /* ── Cyber Tactical Grid Horizon ── */
        .pitch-grid-floor {
            position: absolute;
            bottom: -80px;
            left: -50%;
            width: 200%;
            height: 50vh;
            background: 
                linear-gradient(rgba(120, 245, 38, 0.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(120, 245, 38, 0.08) 1px, transparent 1px);
            background-size: 50px 50px;
            transform: perspective(600px) rotateX(68deg);
            transform-origin: bottom center;
            opacity: 0.65;
            pointer-events: none;
            animation: gridDrift 18s linear infinite;
        }

        @keyframes gridDrift {
            0% { background-position: 0 0; }
            100% { background-position: 0 500px; }
        }

        /* ── Tactical Holographic Header Telemetry ── */
        .telemetry-overlay {
            position: absolute;
            top: 24px;
            left: 24px;
            right: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 12;
            pointer-events: none;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            letter-spacing: 1px;
            color: rgba(184, 255, 101, 0.7);
        }

        .telemetry-badge {
            background: rgba(10, 28, 18, 0.65);
            border: 1px solid rgba(120, 245, 38, 0.25);
            padding: 6px 14px;
            border-radius: 999px;
            backdrop-filter: blur(10px);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .pulse-beacon {
            width: 8px;
            height: 8px;
            background: var(--neon-green);
            border-radius: 50%;
            box-shadow: 0 0 10px var(--neon-green);
            animation: beaconGlow 1.2s ease-in-out infinite alternate;
        }

        @keyframes beaconGlow {
            from { transform: scale(0.85); opacity: 0.5; }
            to { transform: scale(1.25); opacity: 1; }
        }

        /* ── Central Stage Container ── */
        .stage-card {
            position: relative;
            z-index: 10;
            width: 92%;
            max-width: 480px;
            background: var(--surface);
            border: 1px solid var(--border-glow);
            box-shadow: 
                0 30px 80px rgba(0, 0, 0, 0.85),
                0 0 50px rgba(120, 245, 38, 0.12),
                inset 0 1px 0 rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border-radius: 32px;
            padding: 38px 32px 30px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            animation: cardEntrance 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* ── 3D Ball & Hologram Stadium Core ── */
        .ball-stage-area {
            position: relative;
            width: 170px;
            height: 170px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        /* Hologram Ring Radar Base */
        .hologram-radar {
            position: absolute;
            bottom: 6px;
            width: 140px;
            height: 48px;
            border-radius: 50%;
            border: 2px dashed rgba(45, 212, 191, 0.5);
            box-shadow: 0 0 24px rgba(45, 212, 191, 0.35);
            transform: rotateX(65deg);
            animation: radarRotate 6s linear infinite;
        }

        .hologram-radar::before {
            content: '';
            position: absolute;
            inset: 8px;
            border-radius: 50%;
            border: 1px solid rgba(120, 245, 38, 0.4);
            animation: radarRotateReverse 4s linear infinite;
        }

        .hologram-light-cone {
            position: absolute;
            bottom: 22px;
            width: 120px;
            height: 110px;
            background: linear-gradient(0deg, rgba(120, 245, 38, 0.22) 0%, rgba(45, 212, 191, 0.08) 50%, transparent 100%);
            clip-path: polygon(15% 100%, 85% 100%, 100% 0%, 0% 0%);
            pointer-events: none;
            filter: blur(2px);
            animation: coneFlicker 3s ease-in-out infinite alternate;
        }

        /* Floating 3D Ball */
        .soccer-sphere {
            position: relative;
            z-index: 5;
            width: 90px;
            height: 90px;
            border-radius: 50%;
            background: 
                radial-gradient(circle at 32% 28%, #ffffff 0%, #e2e8f0 40%, #64748b 85%, #0f172a 100%);
            box-shadow: 
                0 0 25px rgba(120, 245, 38, 0.6),
                0 18px 30px rgba(0, 0, 0, 0.7),
                inset -6px -6px 16px rgba(0, 0, 0, 0.8),
                inset 6px 6px 14px rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            transform-style: preserve-3d;
            animation: ballFloatAndJuggle 2.4s ease-in-out infinite;
            transition: transform 0.1s ease-out;
        }

        /* Ball Pattern Pentagons via SVG */
        .ball-svg-mesh {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            animation: ballSpin3D 5s linear infinite;
        }

        /* Interactive Juggle Floating Click Tag */
        .juggle-counter-pill {
            position: absolute;
            top: 6px;
            right: 0px;
            background: rgba(120, 245, 38, 0.2);
            border: 1px solid var(--neon-green);
            color: var(--neon-glow);
            font-size: 10px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 999px;
            letter-spacing: 0.5px;
            animation: bouncePill 1.4s ease infinite;
            cursor: pointer;
            box-shadow: 0 0 10px rgba(120, 245, 38, 0.4);
            pointer-events: auto;
        }

        /* ── Brand Identity ── */
        .brand-meta {
            margin-bottom: 24px;
        }

        .brand-title {
            font-family: 'Outfit', 'Montserrat', sans-serif;
            font-size: 28px;
            font-weight: 900;
            letter-spacing: 0.6px;
            text-transform: uppercase;
            line-height: 1.1;
            margin-bottom: 6px;
        }

        .brand-title .glow-word {
            background: linear-gradient(135deg, var(--neon-glow), var(--mint-cyan));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-shadow: 0 0 25px rgba(120, 245, 38, 0.4);
        }

        .brand-subtitle {
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 1.8px;
            text-transform: uppercase;
            color: rgba(148, 163, 184, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .brand-subtitle::before,
        .brand-subtitle::after {
            content: '';
            width: 24px;
            height: 1px;
            background: rgba(120, 245, 38, 0.4);
        }

        /* ── Dynamic Hologram Gauge & Telemetry ── */
        .hud-metrics {
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
            margin-bottom: 22px;
        }

        .hud-metric-card {
            background: rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            padding: 8px 6px;
        }

        .hud-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 9px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .hud-val {
            font-family: 'Outfit', sans-serif;
            font-size: 13.5px;
            font-weight: 800;
            color: #ffffff;
        }

        .hud-val.accent {
            color: var(--neon-glow);
        }

        /* ── Kinetic Progress Bar ── */
        .progress-section {
            width: 100%;
            margin-bottom: 18px;
        }

        .progress-info-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 8px;
        }

        .progress-status-text {
            font-size: 13px;
            font-weight: 700;
            color: #e2e8f0;
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .status-pulse-dot {
            width: 8px;
            height: 8px;
            background: var(--neon-green);
            border-radius: 50%;
            box-shadow: 0 0 10px var(--neon-green);
            animation: pulseGlow 0.9s infinite alternate;
        }

        .progress-num {
            font-family: 'JetBrains Mono', 'Outfit', monospace;
            font-size: 16px;
            font-weight: 800;
            color: var(--neon-glow);
            text-shadow: 0 0 12px rgba(184, 255, 101, 0.5);
        }

        .kinetic-track {
            position: relative;
            width: 100%;
            height: 10px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 999px;
            overflow: hidden;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.5);
        }

        .kinetic-fill {
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 0%;
            background: linear-gradient(90deg, #059669, #10b981, var(--neon-green), #67e8f9);
            border-radius: 999px;
            box-shadow: 0 0 20px var(--neon-green);
            transition: width 0.12s ease-out;
        }

        .kinetic-fill::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.6), transparent);
            animation: laserSweep 1.6s linear infinite;
        }

        /* ── Dynamic Tactical Advice Ticker ── */
        .coach-feed {
            width: 100%;
            min-height: 40px;
            background: rgba(120, 245, 38, 0.05);
            border: 1px solid rgba(120, 245, 38, 0.2);
            border-radius: 12px;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }

        .coach-feed-text {
            font-size: 12.5px;
            font-weight: 600;
            color: #d1fae5;
            transition: opacity 0.2s, transform 0.2s;
        }

        /* ── Control Actions ── */
        .stage-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            gap: 12px;
        }

        .audio-toggle-btn {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #cbd5e1;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }

        .audio-toggle-btn:hover {
            color: var(--neon-glow);
            border-color: var(--neon-green);
            background: rgba(120, 245, 38, 0.1);
        }

        .skip-kickoff-btn {
            background: transparent;
            border: none;
            color: rgba(255, 255, 255, 0.6);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .skip-kickoff-btn:hover {
            color: var(--neon-glow);
            transform: translateX(3px);
        }

        /* ── Goal Strike Flash & Fireworks on 100% ── */
        .goal-flash-overlay {
            position: fixed;
            inset: 0;
            background: #ffffff;
            z-index: 999;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .goal-banner {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.5);
            font-family: 'Outfit', 'Montserrat', sans-serif;
            font-size: 54px;
            font-weight: 900;
            font-style: italic;
            text-transform: uppercase;
            color: #ffffff;
            text-shadow: 
                0 0 20px var(--neon-green),
                0 0 50px var(--neon-glow),
                0 10px 40px #000;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            letter-spacing: 2px;
            white-space: nowrap;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .goal-active .goal-banner {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1.1);
        }

        /* ── Keyframe Animations ── */
        @keyframes ballFloatAndJuggle {
            0% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-16px) rotate(12deg); }
            100% { transform: translateY(0px) rotate(0deg); }
        }

        @keyframes ballSpin3D {
            0% { transform: rotate(0deg) scale(1); }
            50% { transform: rotate(180deg) scale(1.03); }
            100% { transform: rotate(360deg) scale(1); }
        }

        @keyframes radarRotate {
            to { transform: rotateX(65deg) rotate(360deg); }
        }

        @keyframes radarRotateReverse {
            to { transform: rotate(-360deg); }
        }

        @keyframes coneFlicker {
            0%, 100% { opacity: 0.7; transform: scaleX(1); }
            50% { opacity: 0.95; transform: scaleX(1.08); }
        }

        @keyframes laserSweep {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        @keyframes pulseGlow {
            from { transform: scale(0.9); opacity: 0.6; }
            to { transform: scale(1.3); opacity: 1; }
        }

        @keyframes bouncePill {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }

        @keyframes cardEntrance {
            from { opacity: 0; transform: scale(0.92) translateY(24px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        @media (max-width: 480px) {
            .stage-card {
                padding: 30px 20px 24px;
                border-radius: 26px;
            }
            .brand-title {
                font-size: 23px;
            }
            .ball-stage-area {
                width: 140px;
                height: 140px;
            }
            .soccer-sphere {
                width: 76px;
                height: 76px;
            }
            .hud-metrics {
                margin-bottom: 16px;
            }
            .goal-banner {
                font-size: 38px;
            }
        }
    </style>
</head>
<body>

    <div class="pitch-grid-floor" aria-hidden="true"></div>
    <canvas id="fxCanvas"></canvas>

    <div class="telemetry-overlay">
        <div class="telemetry-badge">
            <span class="pulse-beacon"></span>
            <span>SYSTEM: ONLINE</span>
        </div>
        <div class="telemetry-badge">
            <span>SESSION: MATCH READY</span>
        </div>
    </div>

    <div class="stage-card" id="stageCard">

        <div class="ball-stage-area" id="ballStage" onclick="juggleBall()">
            <div class="hologram-radar"></div>
            <div class="hologram-light-cone"></div>

            <div class="soccer-sphere" id="soccerBall">
                <svg class="ball-svg-mesh" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <polygon points="50,32 66,44 60,63 40,63 34,44" fill="#0f172a" stroke="#334155" stroke-width="1.8" />
                    <line x1="50" y1="32" x2="50" y2="12" stroke="#334155" stroke-width="2.2" stroke-linecap="round" />
                    <line x1="66" y1="44" x2="84" y2="38" stroke="#334155" stroke-width="2.2" stroke-linecap="round" />
                    <line x1="60" y1="63" x2="72" y2="80" stroke="#334155" stroke-width="2.2" stroke-linecap="round" />
                    <line x1="40" y1="63" x2="28" y2="80" stroke="#334155" stroke-width="2.2" stroke-linecap="round" />
                    <line x1="34" y1="44" x2="16" y2="38" stroke="#334155" stroke-width="2.2" stroke-linecap="round" />
                    <polygon points="50,12 40,3 60,3" fill="#1e293b" />
                    <polygon points="84,38 97,48 94,30" fill="#1e293b" />
                    <polygon points="72,80 88,88 78,97" fill="#1e293b" />
                    <polygon points="28,80 12,88 22,97" fill="#1e293b" />
                    <polygon points="16,38 3,48 6,30" fill="#1e293b" />
                </svg>
            </div>

            <div class="juggle-counter-pill" id="jugglePill">Tap to Juggle: <span id="juggleCount">0</span> ⚽</div>
        </div>

        <div class="brand-meta">
            <h1 class="brand-title">KICKSTART <span class="glow-word">ACADEMY</span></h1>
            <p class="brand-subtitle">Better Players Start Here</p>
        </div>

        <div class="hud-metrics">
            <div class="hud-metric-card">
                <div class="hud-label">Velocity</div>
                <div class="hud-val accent" id="hudSpeed">78 km/h</div>
            </div>
            <div class="hud-metric-card">
                <div class="hud-label">Spin RPM</div>
                <div class="hud-val" id="hudSpin">320 rpm</div>
            </div>
            <div class="hud-metric-card">
                <div class="hud-label">Precision</div>
                <div class="hud-val accent">99.8%</div>
            </div>
        </div>

        <div class="progress-section">
            <div class="progress-info-row">
                <span class="progress-status-text">
                    <span class="status-pulse-dot"></span>
                    <span id="statusLabel">Calibrating ball touch...</span>
                </span>
                <span class="progress-num" id="progressVal">0%</span>
            </div>
            <div class="kinetic-track">
                <div class="kinetic-fill" id="fillBar"></div>
            </div>
        </div>

        <div class="coach-feed">
            <p class="coach-feed-text" id="feedText">Initializing pitch coordinates and ball physics...</p>
        </div>

        <div class="stage-footer">
            <button type="button" class="audio-toggle-btn" id="soundBtn" onclick="toggleAudio()" title="Toggle football sound effects">
                <span id="soundIcon">🔊</span>
                <span id="soundLabel">Sound FX</span>
            </button>
            <button type="button" class="skip-kickoff-btn" onclick="executeGoalStrike()" title="Skip straight into the game">
                <span>Skip Kickoff</span>
                <span>&rarr;</span>
            </button>
        </div>

    </div>

    <div class="goal-flash-overlay" id="flashOverlay"></div>
    <div class="goal-banner" id="goalBanner">⚽ GOAAAL! KICKOFF! 🚀</div>

    <script>
        const destinationUrl = <?= json_encode($destination) ?>;
        const canvas = document.getElementById('fxCanvas');
        const ctx = canvas.getContext('2d');
        const ball = document.getElementById('soccerBall');
        const fillBar = document.getElementById('fillBar');
        const progressVal = document.getElementById('progressVal');
        const statusLabel = document.getElementById('statusLabel');
        const feedText = document.getElementById('feedText');
        const hudSpeed = document.getElementById('hudSpeed');
        const hudSpin = document.getElementById('hudSpin');
        const juggleCountEl = document.getElementById('juggleCount');
        const goalBanner = document.getElementById('goalBanner');
        const flashOverlay = document.getElementById('flashOverlay');

        let width = canvas.width = window.innerWidth;
        let height = canvas.height = window.innerHeight;

        window.addEventListener('resize', () => {
            width = canvas.width = window.innerWidth;
            height = canvas.height = window.innerHeight;
        });

        /* ── Web Audio Synthesizer ── */
        let audioCtx = null;
        let soundEnabled = true;

        function initAudio() {
            if (!audioCtx) {
                audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            }
            if (audioCtx.state === 'suspended') {
                audioCtx.resume();
            }
        }

        function playKickSound(pitchMultiplier = 1) {
            if (!soundEnabled) return;
            initAudio();
            try {
                const now = audioCtx.currentTime;
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();

                osc.type = 'triangle';
                osc.frequency.setValueAtTime(140 * pitchMultiplier, now);
                osc.frequency.exponentialRampToValueAtTime(32, now + 0.12);

                gain.gain.setValueAtTime(0.7, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + 0.14);

                osc.connect(gain);
                gain.connect(audioCtx.destination);

                osc.start(now);
                osc.stop(now + 0.15);
            } catch (_) {}
        }

        function playGoalChime() {
            if (!soundEnabled) return;
            initAudio();
            try {
                const now = audioCtx.currentTime;
                const freqs = [330, 440, 554, 659, 880];
                freqs.forEach((f, idx) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(f, now + idx * 0.08);

                    gain.gain.setValueAtTime(0.25, now + idx * 0.08);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.08 + 0.5);

                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(now + idx * 0.08);
                    osc.stop(now + idx * 0.08 + 0.55);
                });
            } catch (_) {}
        }

        function toggleAudio() {
            soundEnabled = !soundEnabled;
            document.getElementById('soundIcon').textContent = soundEnabled ? '🔊' : '🔇';
            document.getElementById('soundLabel').textContent = soundEnabled ? 'Sound FX' : 'Muted';
            if (soundEnabled) playKickSound(1.2);
        }

        /* ── Dynamic Particle Spark & Energy Trail System ── */
        const particles = [];
        class Particle {
            constructor(x, y, color = null, speedMultiplier = 1) {
                this.x = x;
                this.y = y;
                this.color = color || (Math.random() > 0.5 ? '#78f526' : '#2dd4bf');
                this.size = Math.random() * 4 + 2;
                const angle = Math.random() * Math.PI * 2;
                const speed = (Math.random() * 5 + 2) * speedMultiplier;
                this.vx = Math.cos(angle) * speed;
                this.vy = Math.sin(angle) * speed - 1.5;
                this.alpha = 1;
                this.decay = Math.random() * 0.025 + 0.015;
            }
            update() {
                this.x += this.vx;
                this.y += this.vy;
                this.vy += 0.12;
                this.alpha -= this.decay;
                this.size *= 0.98;
            }
            draw() {
                ctx.save();
                ctx.globalAlpha = Math.max(0, this.alpha);
                ctx.fillStyle = this.color;
                ctx.shadowColor = this.color;
                ctx.shadowBlur = 10;
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }
        }

        function spawnBurst(x, y, count = 20, color = null, speed = 1) {
            for (let i = 0; i < count; i++) {
                particles.push(new Particle(x, y, color, speed));
            }
        }

        function animateCanvas() {
            ctx.clearRect(0, 0, width, height);
            for (let i = particles.length - 1; i >= 0; i--) {
                const p = particles[i];
                p.update();
                p.draw();
                if (p.alpha <= 0) {
                    particles.splice(i, 1);
                }
            }
            requestAnimationFrame(animateCanvas);
        }
        animateCanvas();

        /* ── Interactive Keepy-Uppy Juggle Mechanic ── */
        let juggleScore = 0;
        function juggleBall() {
            juggleScore++;
            juggleCountEl.textContent = juggleScore;

            playKickSound(1 + (juggleScore % 5) * 0.15);

            ball.style.transform = `translateY(-30px) scale(1.15) rotate(${juggleScore * 25}deg)`;
            setTimeout(() => {
                ball.style.transform = '';
            }, 180);

            const rect = ball.getBoundingClientRect();
            spawnBurst(rect.left + rect.width / 2, rect.bottom - 10, 16, '#b8ff65', 1.2);

            if (currentProgress < 95) {
                currentProgress = Math.min(95, currentProgress + 4);
                updateProgressUI();
            }
        }

        window.addEventListener('mousemove', (e) => {
            const centerX = width / 2;
            const centerY = height / 2;
            const offsetX = (e.clientX - centerX) / centerX;
            const offsetY = (e.clientY - centerY) / centerY;

            ball.style.transform = `translate(${offsetX * 10}px, ${offsetY * 10}px) rotate(${offsetX * 15}deg)`;
        });

        /* ── Progressive Calibration Engine ── */
        const tacticsTips = [
            "Initializing pitch coordinates and ball physics...",
            "Spacing 5x bottle slalom cones (1.0m intervals)...",
            "Setting up sidewalk chalk agility ladder...",
            "Testing 3.0m brick wall rebound & cushion...",
            "Calibrating top-corner shooting accuracy...",
            "Locked & loaded! Ready for game kick-off!"
        ];

        let currentProgress = 0;
        let hasScored = false;

        function updateProgressUI() {
            fillBar.style.width = currentProgress + '%';
            progressVal.textContent = Math.floor(currentProgress) + '%';

            hudSpeed.textContent = (65 + Math.floor(currentProgress * 0.48)) + ' km/h';
            hudSpin.textContent = (240 + Math.floor(currentProgress * 1.8)) + ' rpm';
        }

        const timer = setInterval(() => {
            if (hasScored) return;

            if (currentProgress < 25) {
                currentProgress += 1.8;
                statusLabel.textContent = "Booting ball physics...";
                feedText.textContent = tacticsTips[0];
            } else if (currentProgress < 50) {
                currentProgress += 2.2;
                statusLabel.textContent = "Arranging DIY drill cones...";
                feedText.textContent = tacticsTips[1];
            } else if (currentProgress < 75) {
                currentProgress += 1.9;
                statusLabel.textContent = "Calibrating agility ladder...";
                feedText.textContent = tacticsTips[2];
            } else if (currentProgress < 95) {
                currentProgress += 1.4;
                statusLabel.textContent = "Aligning rebounder passes...";
                feedText.textContent = tacticsTips[3];
            } else if (currentProgress < 100) {
                currentProgress += 1.2;
                statusLabel.textContent = "Final kickoff whistle...";
                feedText.textContent = tacticsTips[4];
            }

            if (currentProgress >= 100) {
                currentProgress = 100;
                clearInterval(timer);
                executeGoalStrike();
            }

            updateProgressUI();
        }, 60);

        function executeGoalStrike() {
            if (hasScored) return;
            hasScored = true;
            clearInterval(timer);

            currentProgress = 100;
            updateProgressUI();
            statusLabel.textContent = "⚡ Top Corner Goal!";
            feedText.textContent = tacticsTips[5];

            playKickSound(1.8);
            setTimeout(() => playGoalChime(), 120);

            const centerX = width / 2;
            const centerY = height / 2;
            spawnBurst(centerX, centerY - 60, 60, '#78f526', 2.5);
            spawnBurst(centerX, centerY - 60, 40, '#2dd4bf', 2.2);
            spawnBurst(centerX, centerY - 60, 30, '#ffffff', 3.0);

            ball.style.transition = 'all 0.5s cubic-bezier(0.1, 0.9, 0.2, 1)';
            ball.style.transform = 'translateY(-120px) scale(2.2) rotate(720deg)';
            ball.style.filter = 'drop-shadow(0 0 35px #78f526)';

            flashOverlay.style.opacity = '0.35';
            setTimeout(() => { flashOverlay.style.opacity = '0'; }, 220);

            document.body.classList.add('goal-active');

            setTimeout(() => {
                document.getElementById('stageCard').style.transition = 'all 0.5s ease-out';
                document.getElementById('stageCard').style.opacity = '0';
                document.getElementById('stageCard').style.transform = 'scale(0.92) translateY(-20px)';
                setTimeout(() => {
                    window.location.replace(destinationUrl);
                }, 400);
            }, 1200);
        }
    </script>
</body>
</html>
