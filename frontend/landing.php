<?php
session_start();
// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'player';
    if ($role === 'coach' || $role === 'admin') {
        header('Location: coach.php');
    } else {
        header('Location: index.php');
    }
    exit();
}
// Carry redirect param to login page
$redirect = isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '';
$loginUrl = 'login.php' . $redirect;
$signupUrl = 'login.php' . ($redirect ? $redirect . '&' : '?') . 'tab=signup';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kickstart — Training Platform</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f050b;
            --primary-maroon: #681333;
            --maroon-dark: #450c21;
            --maroon-glow: rgba(122, 23, 62, 0.45);
            --gold: #f3b233;
            --gold-hover: #e29f1d;
            --gold-glow: rgba(243, 178, 51, 0.35);
            --teal: #0d9488;
            --mint: #2dd4bf;
            --green: #f3b233;
            --green-hover: #e29f1d;
            --dark-green: #250713;
            --glass-bg: rgba(26, 10, 19, 0.78);
            --glass-card: rgba(32, 12, 24, 0.72);
            --border: rgba(243, 178, 51, 0.16);
            --text: #fff6f8;
            --text-light: #fbebf1;
            --text-muted: #c29da9;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg-dark);
            color: var(--text);
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }

        /* â”€â”€ Animated Background â”€â”€ */
        .bg-grid {
            position: fixed;
            inset: 0;
            z-index: 0;
            background-image:
                radial-gradient(ellipse 80% 50% at 50% -20%, rgba(184,255,101,0.08), transparent),
                radial-gradient(ellipse 60% 40% at 80% 100%, rgba(116,230,189,0.06), transparent);
            pointer-events: none;
        }
        .bg-grid::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(184,255,101,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(184,255,101,0.03) 1px, transparent 1px);
            background-size: 60px 60px;
            mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black 30%, transparent 70%);
            -webkit-mask-image: radial-gradient(ellipse 70% 70% at 50% 50%, black 30%, transparent 70%);
        }

        /* â”€â”€ Navbar â”€â”€ */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 100;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            background: rgba(7,21,16,0.75);
            border-bottom: 1px solid var(--border);
            transition: background 0.3s;
        }
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }
        .navbar-brand .logo-icon {
            width: 38px;
            height: 38px;
            background: var(--green);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 800;
            color: var(--bg-dark);
        }
        .navbar-brand .brand-text {
            font-family: 'Outfit', sans-serif;
            font-size: 20px;
            font-weight: 800;
            color: var(--text);
            letter-spacing: -0.5px;
        }
        .navbar-brand .brand-text span {
            color: var(--green);
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 24px;
            list-style: none;
        }
        .nav-links a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s;
        }
        .nav-links a:hover { color: var(--green); }
        .nav-cta {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .btn-login {
            padding: 9px 20px;
            border: 1.5px solid var(--green);
            border-radius: 10px;
            background: transparent;
            color: var(--green);
            font-weight: 700;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-login:hover {
            background: rgba(184,255,101,0.1);
        }
        .btn-signup {
            padding: 10px 22px;
            border: none;
            border-radius: 10px;
            background: var(--green);
            color: var(--bg-dark);
            font-weight: 800;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-signup:hover {
            background: var(--green-hover);
            transform: translateY(-1px);
        }

        /* â”€â”€ Hero â”€â”€ */
        .hero {
            position: relative;
            z-index: 1;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 120px 24px 80px;
        }
        .hero-content {
            max-width: 780px;
        }
        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 18px;
            background: rgba(184,255,101,0.08);
            border: 1px solid rgba(184,255,101,0.2);
            border-radius: 50px;
            font-size: 13px;
            font-weight: 700;
            color: var(--green);
            margin-bottom: 28px;
            backdrop-filter: blur(10px);
        }
        .hero-badge .pulse {
            width: 8px;
            height: 8px;
            background: var(--green);
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.3); }
        }
        .hero h1 {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(36px, 6vw, 64px);
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: -1.5px;
            margin-bottom: 20px;
        }
        .hero h1 .highlight {
            color: var(--green);
            position: relative;
        }
        .hero h1 .highlight::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--green);
            border-radius: 4px;
            opacity: 0.3;
        }
        .hero p {
            font-size: clamp(16px, 2.2vw, 20px);
            color: var(--text-muted);
            max-width: 560px;
            margin: 0 auto 36px;
            line-height: 1.65;
        }
        .hero-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .btn-hero-primary {
            padding: 14px 34px;
            background: var(--green);
            color: var(--bg-dark);
            border: none;
            border-radius: 14px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s;
            box-shadow: 0 0 30px rgba(184,255,101,0.15);
        }
        .btn-hero-primary:hover {
            background: var(--green-hover);
            transform: translateY(-2px);
            box-shadow: 0 0 40px rgba(184,255,101,0.25);
        }
        .btn-hero-secondary {
            padding: 14px 34px;
            background: var(--glass-bg);
            color: var(--text);
            border: 1.5px solid var(--border);
            border-radius: 14px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            backdrop-filter: blur(10px);
            transition: all 0.25s;
        }
        .btn-hero-secondary:hover {
            background: rgba(18,42,33,0.85);
            border-color: rgba(184,255,101,0.3);
            transform: translateY(-2px);
        }

        .hero-stats {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 40px;
            margin-top: 52px;
            padding-top: 32px;
            border-top: 1px solid var(--border);
        }
        .stat-item {
            text-align: center;
        }
        .stat-num {
            font-family: 'Outfit', sans-serif;
            font-size: 28px;
            font-weight: 800;
            color: var(--green);
        }
        .stat-label {
            font-size: 12px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 4px;
        }

        /* â”€â”€ Features Section â”€â”€ */
        .section {
            position: relative;
            z-index: 1;
            padding: 80px 24px;
            max-width: 1100px;
            margin: 0 auto;
        }
        .section-label {
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--green);
            text-align: center;
            margin-bottom: 12px;
        }
        .section-title {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(26px, 4vw, 40px);
            font-weight: 800;
            text-align: center;
            letter-spacing: -1px;
            margin-bottom: 14px;
        }
        .section-subtitle {
            font-size: 16px;
            color: var(--text-muted);
            text-align: center;
            max-width: 520px;
            margin: 0 auto 48px;
            line-height: 1.6;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }
        .feature-card {
            background: var(--glass-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 30px 26px;
            backdrop-filter: blur(12px);
            transition: all 0.3s;
        }
        .feature-card:hover {
            border-color: rgba(184,255,101,0.25);
            transform: translateY(-4px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.3);
        }
        .feature-icon {
            width: 50px;
            height: 50px;
            background: rgba(184,255,101,0.1);
            border: 1px solid rgba(184,255,101,0.15);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 18px;
        }
        .feature-card h3 {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .feature-card p {
            font-size: 14px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* â”€â”€ How It Works â”€â”€ */
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            counter-reset: step;
        }
        .step-card {
            position: relative;
            background: var(--glass-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 32px 24px 28px;
            text-align: center;
            counter-increment: step;
            transition: all 0.3s;
        }
        .step-card:hover {
            border-color: rgba(184,255,101,0.25);
            transform: translateY(-3px);
        }
        .step-card::before {
            content: counter(step);
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: var(--green);
            color: var(--bg-dark);
            font-family: 'Outfit', sans-serif;
            font-size: 18px;
            font-weight: 800;
            border-radius: 12px;
            margin: 0 auto 18px;
        }
        .step-card h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .step-card p {
            font-size: 13px;
            color: var(--text-muted);
            line-height: 1.6;
        }

        /* â”€â”€ Testimonials â”€â”€ */
        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        .testimonial-card {
            background: var(--glass-card);
            border: 1px solid var(--border);
            border-radius: 18px;
            padding: 28px;
            backdrop-filter: blur(12px);
        }
        .testimonial-quote {
            font-size: 15px;
            line-height: 1.7;
            color: var(--text-light);
            margin-bottom: 18px;
            font-style: italic;
        }
        .testimonial-author {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .testimonial-avatar {
            width: 40px;
            height: 40px;
            background: rgba(184,255,101,0.15);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        .testimonial-name {
            font-weight: 700;
            font-size: 14px;
        }
        .testimonial-role {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* â”€â”€ CTA Section â”€â”€ */
        .cta-section {
            position: relative;
            z-index: 1;
            padding: 80px 24px;
            text-align: center;
        }
        .cta-box {
            max-width: 700px;
            margin: 0 auto;
            padding: 52px 36px;
            background: linear-gradient(135deg, rgba(184,255,101,0.08), rgba(116,230,189,0.05));
            border: 1px solid rgba(184,255,101,0.2);
            border-radius: 24px;
            backdrop-filter: blur(16px);
        }
        .cta-box h2 {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(24px, 3.5vw, 36px);
            font-weight: 800;
            margin-bottom: 14px;
            letter-spacing: -0.5px;
        }
        .cta-box p {
            font-size: 16px;
            color: var(--text-muted);
            margin-bottom: 28px;
            line-height: 1.6;
        }

        /* â”€â”€ Footer â”€â”€ */
        .footer {
            position: relative;
            z-index: 1;
            padding: 32px 24px;
            text-align: center;
            border-top: 1px solid var(--border);
        }
        .footer p {
            font-size: 13px;
            color: var(--text-muted);
        }
        .footer a {
            color: var(--green);
            text-decoration: none;
        }

        /* â”€â”€ Mobile Menu â”€â”€ */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var(--text);
            font-size: 24px;
            cursor: pointer;
            padding: 4px;
        }

        /* â”€â”€ Responsive â”€â”€ */
        @media (max-width: 768px) {
            .navbar { padding: 14px 20px; }
            .nav-links { display: none; }
            .mobile-menu-btn { display: block; }
            .hero { padding: 100px 20px 60px; min-height: auto; }
            .hero-stats { gap: 24px; flex-wrap: wrap; }
            .hero-stats .stat-item { min-width: 80px; }
            .section { padding: 60px 20px; }
            .features-grid { grid-template-columns: 1fr; }
            .steps-grid { grid-template-columns: 1fr 1fr; }
            .testimonials-grid { grid-template-columns: 1fr; }
            .cta-box { padding: 36px 24px; }
            .nav-cta .btn-login { display: none; }
        }

        @media (max-width: 480px) {
            .hero h1 { font-size: 30px; }
            .hero-actions { flex-direction: column; }
            .hero-actions a { width: 100%; justify-content: center; }
            .steps-grid { grid-template-columns: 1fr; }
            .stat-num { font-size: 22px; }
            .navbar-brand .brand-text { font-size: 17px; }
        }

        /* â”€â”€ Animations â”€â”€ */
        .fade-up {
            opacity: 0;
            transform: translateY(30px);
            transition: opacity 0.6s ease, transform 0.6s ease;
        }
        .fade-up.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* floating football animation */
        .floating-ball {
            position: absolute;
            font-size: 48px;
            opacity: 0.06;
            animation: floatBall 8s ease-in-out infinite;
            pointer-events: none;
            z-index: 0;
        }
        .floating-ball:nth-child(2) { animation-delay: -3s; font-size: 32px; }
        .floating-ball:nth-child(3) { animation-delay: -5s; font-size: 56px; }
        @keyframes floatBall {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-30px) rotate(180deg); }
        }
    </style>
</head>
<body>

<div class="bg-grid"></div>

<!-- Floating decorative balls -->
<div class="floating-ball" style="top:20%;left:10%">⚽</div>
<div class="floating-ball" style="top:60%;right:8%">⚽</div>
<div class="floating-ball" style="top:80%;left:25%">⚽</div>

<!-- â”€â”€ Navbar â”€â”€ -->
<nav class="navbar">
    <a href="#" class="navbar-brand">
        <div class="logo-icon">K</div>
        <div class="brand-text">Kick<span>start</span></div>
    </a>

    <ul class="nav-links">
        <li><a href="#features">Features</a></li>
        <li><a href="#how-it-works">How It Works</a></li>
        <li><a href="#testimonials">Testimonials</a></li>
    </ul>

    <div class="nav-cta">
        <a href="<?= htmlspecialchars($loginUrl) ?>" class="btn-login">Log In</a>
        <a href="<?= htmlspecialchars($signupUrl) ?>" class="btn-signup">Sign Up Free</a>
        <button class="mobile-menu-btn" onclick="document.querySelector('.nav-links').classList.toggle('show')" aria-label="Menu">â˜°</button>
    </div>
</nav>

<!-- â”€â”€ Hero â”€â”€ -->
<section class="hero">
    <div class="hero-content fade-up">
        <div class="hero-badge">
            <div class="pulse"></div>
            Remote Training Active
        </div>

        <h1>
            Train Smarter with<br>
            <span class="highlight">Kickstart</span>
        </h1>

        <p>
            The all-in-one remote football training platform. Complete drills, track your progress, chat with coaches, and level up your skills — from anywhere.
        </p>

        <div class="hero-actions">
            <a href="<?= htmlspecialchars($signupUrl) ?>" class="btn-hero-primary">
                ⚽ Get Started Free
            </a>
            <a href="#features" class="btn-hero-secondary">
                Learn More ↓
            </a>
        </div>

        <div class="hero-stats">
            <div class="stat-item">
                <div class="stat-num">18+</div>
                <div class="stat-label">Training Lessons</div>
            </div>
            <div class="stat-item">
                <div class="stat-num">15+</div>
                <div class="stat-label">Skill Drills</div>
            </div>
            <div class="stat-item">
                <div class="stat-num">XP</div>
                <div class="stat-label">Progress System</div>
            </div>
            <div class="stat-item">
                <div class="stat-num">24/7</div>
                <div class="stat-label">Coach Access</div>
            </div>
        </div>
    </div>
</section>

<!-- â”€â”€ Features â”€â”€ -->
<section class="section" id="features">
    <div class="section-label fade-up">Platform Features</div>
    <h2 class="section-title fade-up">Everything You Need to Level Up</h2>
    <p class="section-subtitle fade-up">Built for young athletes who want to improve their football skills through structured, remote training.</p>

    <div class="features-grid">
        <div class="feature-card fade-up">
            <div class="feature-icon">📚</div>
            <h3>Video Lessons</h3>
            <p>Watch professional training videos covering passing, dribbling, shooting, and tactical awareness. Learn at your own pace.</p>
        </div>
        <div class="feature-card fade-up">
            <div class="feature-icon">🏋️</div>
            <h3>Skill Drills</h3>
            <p>Practice with structured drills designed by coaches. Upload your training videos and photos for assessment review.</p>
        </div>
        <div class="feature-card fade-up">
            <div class="feature-icon">💬</div>
            <h3>Coach Messenger</h3>
            <p>Chat directly with your coaches in real-time. Ask questions, get feedback, and stay connected with your training team.</p>
        </div>
        <div class="feature-card fade-up">
            <div class="feature-icon">🏆</div>
            <h3>XP & Leaderboard</h3>
            <p>Earn experience points for completing lessons and drills. Climb the leaderboard and compete with your teammates.</p>
        </div>
        <div class="feature-card fade-up">
            <div class="feature-icon">📊</div>
            <h3>Progress Tracking</h3>
            <p>Monitor your completion rate across all lessons and drills. See your training streaks and overall development.</p>
        </div>
        <div class="feature-card fade-up">
            <div class="feature-icon">👥</div>
            <h3>Team Groups</h3>
            <p>Join group chats with your squad. Share training tips, motivate each other, and build team spirit remotely.</p>
        </div>
    </div>
</section>

<!-- â”€â”€ How It Works â”€â”€ -->
<section class="section" id="how-it-works">
    <div class="section-label fade-up">How It Works</div>
    <h2 class="section-title fade-up">Start Training in 4 Simple Steps</h2>
    <p class="section-subtitle fade-up">Get set up and start improving your game in minutes.</p>

    <div class="steps-grid">
        <div class="step-card fade-up">
            <h3>Create Account</h3>
            <p>Sign up with your name and jersey number. Your coach will verify your profile.</p>
        </div>
        <div class="step-card fade-up">
            <h3>Watch Lessons</h3>
            <p>Access training videos organized by skill level. Complete them to earn XP.</p>
        </div>
        <div class="step-card fade-up">
            <h3>Do the Drills</h3>
            <p>Practice the drills on the field. Record yourself and submit for coach review.</p>
        </div>
        <div class="step-card fade-up">
            <h3>Level Up</h3>
            <p>Earn XP, climb ranks, and unlock new training content as you progress.</p>
        </div>
    </div>
</section>

<!-- â”€â”€ Testimonials â”€â”€ -->
<section class="section" id="testimonials">
    <div class="section-label fade-up">What Players Say</div>
    <h2 class="section-title fade-up">Trusted by Athletes & Coaches</h2>
    <p class="section-subtitle fade-up">Hear from our community members about their training experience.</p>

    <div class="testimonials-grid">
        <div class="testimonial-card fade-up">
            <p class="testimonial-quote">"Kickstart changed how I train. I can practice anytime and my coach gives feedback the same day. My passing accuracy improved so much!"</p>
            <div class="testimonial-author">
                <div class="testimonial-avatar">⚽</div>
                <div>
                    <div class="testimonial-name">Player Testimonial</div>
                    <div class="testimonial-role">Midfielder — U17</div>
                </div>
            </div>
        </div>
        <div class="testimonial-card fade-up">
            <p class="testimonial-quote">"As a coach, I can monitor all my players' progress remotely. The video submission feature lets me review their form and give specific corrections."</p>
            <div class="testimonial-author">
                <div class="testimonial-avatar">🏅</div>
                <div>
                    <div class="testimonial-name">Coach Testimonial</div>
                    <div class="testimonial-role">Youth Coach</div>
                </div>
            </div>
        </div>
        <div class="testimonial-card fade-up">
            <p class="testimonial-quote">"The XP system keeps me motivated. I compete with my teammates on the leaderboard and it pushes me to finish every drill. Love the group chat too!"</p>
            <div class="testimonial-author">
                <div class="testimonial-avatar">🔥</div>
                <div>
                    <div class="testimonial-name">Player Testimonial</div>
                    <div class="testimonial-role">Forward — U15</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- â”€â”€ CTA â”€â”€ -->
<section class="cta-section">
    <div class="cta-box fade-up">
        <h2>Ready to Elevate Your Training?</h2>
        <p>Join Kickstart and start your remote training journey today. It's free to get started.</p>
        <div class="hero-actions">
            <a href="<?= htmlspecialchars($signupUrl) ?>" class="btn-hero-primary">⚽ Sign Up Now — It's Free</a>
            <a href="<?= htmlspecialchars($loginUrl) ?>" class="btn-hero-secondary">Already a member? Log In</a>
        </div>
    </div>
</section>

<!-- â”€â”€ Footer â”€â”€ -->
<footer class="footer">
    <p>&copy; <?= date('Y') ?> Kickstart. LEARN / PRACTICE / IMPROVE.</p>
</footer>

<script>
// Scroll-based fade-in animation
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
        }
    });
}, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });

document.querySelectorAll('.fade-up').forEach(el => observer.observe(el));

// Navbar background on scroll
window.addEventListener('scroll', () => {
    const nav = document.querySelector('.navbar');
    if (window.scrollY > 60) {
        nav.style.background = 'rgba(7,21,16,0.92)';
    } else {
        nav.style.background = 'rgba(7,21,16,0.75)';
    }
});

// Mobile nav toggle style
const style = document.createElement('style');
style.textContent = `
    .nav-links.show {
        display: flex !important;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        flex-direction: column;
        background: rgba(7,21,16,0.95);
        backdrop-filter: blur(18px);
        padding: 16px 24px;
        gap: 12px;
        border-bottom: 1px solid var(--border);
    }
`;
document.head.appendChild(style);
</script>

</body>
</html>

