<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';

$user   = requireAuth($conn);
$userId = (int)$user['id'];
$isCoach = ($user['role'] === 'coach' || $user['role'] === 'admin');

$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Football Equipment &amp; Gear Guide — 11-a-side &amp; 7-a-side — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Hero Banner */
        .equip-hero {
            background: radial-gradient(circle at 10% 15%, rgba(184, 255, 101, 0.18), transparent 50%),
                        radial-gradient(circle at 90% 85%, rgba(245, 158, 11, 0.15), transparent 45%),
                        linear-gradient(135deg, rgba(20, 52, 38, 0.85), rgba(7, 21, 16, 0.95));
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 28px 32px;
            margin-bottom: 26px;
            backdrop-filter: blur(20px);
            box-shadow: 0 16px 45px rgba(0,0,0,0.35);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
        }
        .equip-hero-title {
            font-family: 'Outfit', sans-serif;
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .equip-hero-desc {
            font-size: 13.5px;
            color: var(--text-muted);
            margin-top: 6px;
            max-width: 600px;
            line-height: 1.5;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }
        .ftab-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 9px 20px;
            color: var(--text-light);
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .ftab-btn:hover {
            background: rgba(184, 255, 101, 0.12);
            color: var(--green);
        }
        .ftab-btn.active {
            background: var(--green);
            color: #071510;
            border-color: var(--green);
            box-shadow: 0 4px 14px rgba(184, 255, 101, 0.25);
        }

        /* Comparison Checklist Table */
        .checklist-wrap {
            background: rgba(14, 33, 26, 0.72);
            border: 1px solid var(--border);
            border-radius: 22px;
            overflow: hidden;
            backdrop-filter: blur(16px);
            margin-bottom: 30px;
            box-shadow: 0 16px 40px rgba(0,0,0,0.3);
        }
        .checklist-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .checklist-table th {
            padding: 16px 22px;
            background: rgba(0,0,0,0.35);
            color: #fff;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }
        .checklist-table td {
            padding: 16px 22px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: #fff;
            font-size: 13.5px;
            vertical-align: middle;
            line-height: 1.5;
        }
        .checklist-table tr:last-child td {
            border-bottom: none;
        }
        .checklist-table tr:hover td {
            background: rgba(184, 255, 101, 0.03);
        }

        /* Gear Cards Grid */
        .gear-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .gear-card {
            background: rgba(14, 33, 26, 0.72);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 22px 24px;
            backdrop-filter: blur(16px);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s, border-color 0.2s;
        }
        .gear-card:hover {
            transform: translateY(-3px);
            border-color: rgba(184, 255, 101, 0.35);
        }
        .gear-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .gear-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(184, 255, 101, 0.12);
            border: 1px solid rgba(184, 255, 101, 0.28);
            display: grid;
            place-items: center;
            font-size: 24px;
        }
        .gear-badge {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 10px;
            letter-spacing: 0.5px;
        }
        .badge-mandatory {
            background: rgba(239, 68, 68, 0.18);
            color: #f87171;
            border: 1px solid rgba(239, 68, 68, 0.35);
        }
        .badge-recommended {
            background: rgba(184, 255, 101, 0.15);
            color: var(--green);
            border: 1px solid rgba(184, 255, 101, 0.3);
        }
        .badge-pitch {
            background: rgba(56, 189, 248, 0.16);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.35);
        }
        .badge-diy {
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
        }

        .gear-title {
            font-family: 'Outfit', sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
        }
        .gear-target {
            font-size: 12px;
            color: var(--mint);
            font-weight: 700;
            margin-bottom: 12px;
        }
        .gear-desc {
            font-size: 13px;
            color: var(--text-light);
            line-height: 1.5;
            margin-bottom: 14px;
            flex: 1;
        }
        .gear-specs {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 12px;
            padding: 10px 14px;
            font-size: 12px;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .gear-specs strong {
            color: #fff;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'equipment';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <!-- Topbar -->
        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;display:flex;align-items:center;gap:8px;">
                <span>🎽</span> Equipment &amp; Gear: 11-a-side vs 7-a-side
            </span>

            <div class="topbar-user topbar-user-static">
                <div class="topbar-avatar">
                    <?php if ($profilePicSrc): ?>
                        <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($user['full_name']) ?>">
                    <?php else: ?>
                        <span><?= htmlspecialchars($user['avatar'] ?: 'M') ?></span>
                    <?php endif; ?>
                </div>
                <span class="topbar-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></span>
            </div>
        </header>

        <div class="content">

            <!-- Hero Banner -->
            <div class="equip-hero">
                <div>
                    <div class="equip-hero-title">
                        <span>🎽</span> Football Equipment &amp; Match Gear
                    </div>
                    <p class="equip-hero-desc">
                        Everything you need to step onto the pitch safely and prepared. Compare mandatory gear, surface-specific boots (FG vs Turf TF), match ball sizes (Size 5 vs Size 4), and goalpost standards for <strong>11-a-side full field</strong> and <strong>7-a-side mini-pitches</strong>.
                    </p>
                </div>
                <div>
                    <a href="rules.php" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.2);color:#fff;text-decoration:none;font-weight:800;font-size:13px;padding:12px 18px;border-radius:14px;display:inline-flex;align-items:center;gap:6px;transition:background .2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.06)'">
                        <span>📜 View Match Rules</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Quick Checklist Table -->
            <h3 style="font-family:'Outfit',sans-serif;font-size:19px;font-weight:800;color:#fff;margin-bottom:14px;display:flex;align-items:center;gap:8px;">
                <span>📋</span> Equipment Standards Checklist
            </h3>

            <div class="checklist-wrap">
                <table class="checklist-table">
                    <thead>
                        <tr>
                            <th style="width:25%;">Gear Item</th>
                            <th style="width:37.5%;">⚽ 11-a-side Requirements</th>
                            <th style="width:37.5%;">⚡ 7-a-side Requirements</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>👟 Footwear / Cleats</strong></td>
                            <td>
                                <strong>FG (Firm Ground)</strong> molded studs for natural grass, or <strong>AG (Artificial Grass)</strong> for modern 4G turf.
                            </td>
                            <td>
                                <strong>TF (Turf)</strong> multi-rubber nubs or <strong>AG studs</strong>. Metal studs are strictly forbidden on mini-pitch synthetic turf.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>🛡️ Shin Guards (Law 4)</strong></td>
                            <td>
                                <strong>MANDATORY</strong> for all players. Must be covered completely by high football socks.
                            </td>
                            <td>
                                <strong>MANDATORY</strong> for all players. Small pitches mean frequent foot clashes. Must be covered by socks.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>⚽ Match Ball Size</strong></td>
                            <td>
                                <strong>Size 5</strong> (Ages 14 &amp; Adult): 68–70 cm circumference, 410–450g. Pressure 0.6–1.1 bar.
                            </td>
                            <td>
                                <strong>Size 4 or Size 5</strong>: Size 4 is standard for youth 7s and promotes closer foot control on compact pitches.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>🥅 Goalpost Dimensions</strong></td>
                            <td>
                                <strong>24 ft x 8 ft</strong> (7.32m x 2.44m) standard full-size aluminum/steel frame with deep net.
                            </td>
                            <td>
                                <strong>12 ft x 6 ft</strong> (3.66m x 1.83m) or <strong>16 ft x 7 ft</strong> (youth standard) portable/socketed goals.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>👕 Player Kit (Jersey &amp; Shorts)</strong></td>
                            <td>
                                Matching team shirts with unique back numbers (1-99), matching shorts, socks.
                            </td>
                            <td>
                                Matching team color shirts/bibs. Back numbers recommended but optional in casual leagues.
                            </td>
                        </tr>
                        <tr>
                            <td><strong>🧤 Goalkeeper Kit</strong></td>
                            <td>
                                Jersey color contrasting both teams and referee. Match GK gloves with latex palms.
                            </td>
                            <td>
                                Contrasting jersey/bib. Padded elbows &amp; knees recommended due to repetitive diving on hard artificial turf.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Filter Categories -->
            <div class="filter-tabs">
                <button class="ftab-btn active" onclick="filterGear('all', this)">🌐 All Gear</button>
                <button class="ftab-btn" onclick="filterGear('diy', this)">🔨 DIY Equipment Blueprint</button>
                <button class="ftab-btn" onclick="filterGear('boots', this)">👟 Cleats &amp; Boots</button>
                <button class="ftab-btn" onclick="filterGear('balls', this)">⚽ Match Balls</button>
                <button class="ftab-btn" onclick="filterGear('protection', this)">🛡️ Player Protection</button>
                <button class="ftab-btn" onclick="filterGear('gk', this)">🧤 Goalkeeper</button>
                <button class="ftab-btn" onclick="filterGear('pitch', this)">🥅 Pitch &amp; Training</button>
            </div>

            <!-- Gear Cards Grid -->
            <div class="gear-grid" id="gearGrid">

                <!-- ── DIY 1: Bottle Cones & Markers ── -->
                <div class="gear-card" data-cat="diy">
                    <div class="gear-top">
                        <div class="gear-icon-box">🧴</div>
                        <span class="gear-badge badge-diy">DIY Cone Setup</span>
                    </div>
                    <div class="gear-title">Water Bottle Cones (1.0m Slalom)</div>
                    <div class="gear-target">Alternative for: Training Disc Cones</div>
                    <div class="gear-desc">
                        Recycle 5 plastic water bottles (500ml or 1L). Fill them 1/3 with sand or water for weight so they don't tip in the wind. Space them in a straight line for dribbling weaves.
                    </div>
                    <div class="gear-specs">
                        <div>Spacing gap: <strong>Exactly 1.0 meter (3.3 ft / 3 shoe lengths)</strong></div>
                        <div>Total run: <strong>4.0 meters (13 ft) for 5 bottles</strong></div>
                        <div>Ballast weight: <strong>200g – 300g (water or sand)</strong></div>
                        <div>Associated Drill: <strong>Drill #11: DIY Bottle Slalom</strong></div>
                    </div>
                </div>

                <!-- ── DIY 2: Chalk Agility Ladder ── -->
                <div class="gear-card" data-cat="diy">
                    <div class="gear-top">
                        <div class="gear-icon-box">🪜</div>
                        <span class="gear-badge badge-diy">DIY Agility Gear</span>
                    </div>
                    <div class="gear-title">Chalk Agility Ladder (40cm Squares)</div>
                    <div class="gear-target">Alternative for: Speed &amp; Agility Ladder</div>
                    <div class="gear-desc">
                        Draw a regulation speed ladder on a driveway, pavement, or concrete using sidewalk chalk, or lay bamboo sticks/tape on grass. Trains fast foot turnover and deceleration.
                    </div>
                    <div class="gear-specs">
                        <div>Square width: <strong>40 cm (16 inches)</strong></div>
                        <div>Rung spacing: <strong>40 cm (16 inches) square-to-square</strong></div>
                        <div>Total ladder length: <strong>3.2 meters (8 rungs) to 4.0m (10 rungs)</strong></div>
                        <div>Associated Drill: <strong>Drill #12: DIY Chalk Ladder Quick-Feet</strong></div>
                    </div>
                </div>

                <!-- ── DIY 3: Rebounder Wall ── -->
                <div class="gear-card" data-cat="diy">
                    <div class="gear-top">
                        <div class="gear-icon-box">🧱</div>
                        <span class="gear-badge badge-diy">DIY Passing Partner</span>
                    </div>
                    <div class="gear-title">Backyard Rebounder Wall (60x30cm)</div>
                    <div class="gear-target">Alternative for: Training Rebound Net / Bench</div>
                    <div class="gear-desc">
                        Any solid outdoor brick, concrete, or stone wall makes an unbeatable passing partner. Mark an ankle-level box with chalk and stand back to practice receiving firm ground returns.
                    </div>
                    <div class="gear-specs">
                        <div>Passing distance: <strong>Stand 3.0 meters (10 feet) back</strong></div>
                        <div>Wall target zone: <strong>60 cm wide × 30 cm high (2ft × 1ft)</strong></div>
                        <div>Tilt angle (if board): <strong>80° backward tilt for ground roll</strong></div>
                        <div>Associated Drill: <strong>Drill #13: DIY Wall Rebound &amp; Cushion</strong></div>
                    </div>
                </div>

                <!-- ── DIY 4: Backpack Mini-Goals ── -->
                <div class="gear-card" data-cat="diy">
                    <div class="gear-top">
                        <div class="gear-icon-box">🎒</div>
                        <span class="gear-badge badge-diy">DIY Goal Posts</span>
                    </div>
                    <div class="gear-title">Backpack Target Gates (1.5m Width)</div>
                    <div class="gear-target">Alternative for: Pop-up Mini Training Goals</div>
                    <div class="gear-desc">
                        Set two backpacks, gallon containers, or stones on grass or street to form a small-sided precision target gate. Teaches keeping driven strikes low and placed into corners.
                    </div>
                    <div class="gear-specs">
                        <div>Goal width opening: <strong>1.5 meters (5.0 feet / 5 shoe lengths)</strong></div>
                        <div>Shooting distance: <strong>10.0 meters to 12.0 meters (33ft – 40ft)</strong></div>
                        <div>Safe placement: <strong>Turn soft padded side facing the ball</strong></div>
                        <div>Associated Drill: <strong>Drill #14: DIY Backpack Gate Accuracy</strong></div>
                    </div>
                </div>

                <!-- ── DIY 5: 4-Shoe Turning Box ── -->
                <div class="gear-card" data-cat="diy">
                    <div class="gear-top">
                        <div class="gear-icon-box">🔲</div>
                        <span class="gear-badge badge-diy">DIY Grid Marker</span>
                    </div>
                    <div class="gear-title">4-Corner Turning Box (2.0m × 2.0m)</div>
                    <div class="gear-target">Alternative for: Grid Training Cones</div>
                    <div class="gear-desc">
                        Place 4 old shoes, socks, or clean rocks at the 4 corners of a square. Dribble toward the center, execute a quick Cruyff turn, step-over, or pull-back, and explode out.
                    </div>
                    <div class="gear-specs">
                        <div>Square dimensions: <strong>2.0 meters × 2.0 meters (6.5ft × 6.5ft)</strong></div>
                        <div>Diagonal distance: <strong>2.8 meters (9.2 ft) across center</strong></div>
                        <div>Focus skills: <strong>Cruyff turn, Inside hook, Drag-back</strong></div>
                        <div>Associated Drill: <strong>Drill #15: DIY 4-Shoe Turning Box</strong></div>
                    </div>
                </div>

                <!-- ── DIY 6: Ball Net & Tennis Ball ── -->
                <div class="gear-card" data-cat="diy">
                    <div class="gear-top">
                        <div class="gear-icon-box">🎾</div>
                        <span class="gear-badge badge-diy">DIY Ball Control</span>
                    </div>
                    <div class="gear-title">Tennis Ball &amp; Net Tether Trainer</div>
                    <div class="gear-target">Alternative for: Solo Touch &amp; Juggling Trainer</div>
                    <div class="gear-desc">
                        Place a size 4/5 ball inside a mesh laundry bag with a 1-meter rope tether to practice continuous laces striking without chasing stray balls. Use a tennis ball for elite coordination.
                    </div>
                    <div class="gear-specs">
                        <div>Tether rope length: <strong>1.0 meter (3.3 feet) waist-to-foot</strong></div>
                        <div>Tennis ball diameter: <strong>6.7 cm (3.3x smaller than Size 5 ball!)</strong></div>
                        <div>Daily goal: <strong>50 laces catches without ball hitting ground</strong></div>
                        <div>Associated Lesson: <strong>Lesson #17: DIY Improvised Pitch Setup</strong></div>
                    </div>
                </div>

                <!-- FG Boots -->
                <div class="gear-card" data-cat="boots">
                    <div class="gear-top">
                        <div class="gear-icon-box">👟</div>
                        <span class="gear-badge badge-recommended">Firm Ground</span>
                    </div>
                    <div class="gear-title">FG (Firm Ground) Boots</div>
                    <div class="gear-target">Best for: 11-a-side Natural Grass</div>
                    <div class="gear-desc">
                        Features molded plastic studs designed to penetrate natural soil and grass for maximum traction and speed during sprint acceleration.
                    </div>
                    <div class="gear-specs">
                        <div>Sole: <strong>Molded conical / bladed studs</strong></div>
                        <div>Surface: <strong>Dry natural grass</strong></div>
                        <div>Tip: <strong>Do not use on artificial turf to avoid knee strain</strong></div>
                    </div>
                </div>

                <!-- Turf Boots -->
                <div class="gear-card" data-cat="boots">
                    <div class="gear-top">
                        <div class="gear-icon-box">👟</div>
                        <span class="gear-badge badge-recommended">Turf Multi-Nub</span>
                    </div>
                    <div class="gear-title">TF (Turf) Football Boots</div>
                    <div class="gear-target">Best for: 7-a-side Synthetic Turf</div>
                    <div class="gear-desc">
                        Equipped with numerous small, low-profile rubber nubs. Distributes foot pressure evenly, prevents joint pain, and stops ankle twists on shallow turf.
                    </div>
                    <div class="gear-specs">
                        <div>Sole: <strong>Multiple small rubber nubs</strong></div>
                        <div>Surface: <strong>2G / 3G / Carpet artificial turf</strong></div>
                        <div>Tip: <strong>Standard pick for 7-aside cage and mini-pitch play</strong></div>
                    </div>
                </div>

                <!-- AG Boots -->
                <div class="gear-card" data-cat="boots">
                    <div class="gear-top">
                        <div class="gear-icon-box">👟</div>
                        <span class="gear-badge badge-recommended">Artificial Grass</span>
                    </div>
                    <div class="gear-title">AG (Artificial Grass) Boots</div>
                    <div class="gear-target">Best for: 11v11 &amp; 7v7 3G/4G Pitches</div>
                    <div class="gear-desc">
                        Short, hollow circular studs designed specifically to handle the high friction and heat of rubber-infill modern 3G/4G synthetic grass pitches.
                    </div>
                    <div class="gear-specs">
                        <div>Sole: <strong>Short rounded hollow studs</strong></div>
                        <div>Surface: <strong>3G &amp; 4G deep rubber crumb pitches</strong></div>
                        <div>Tip: <strong>Safest choice for players alternating 11s and 7s</strong></div>
                    </div>
                </div>

                <!-- Shin Guards -->
                <div class="gear-card" data-cat="protection">
                    <div class="gear-top">
                        <div class="gear-icon-box">🛡️</div>
                        <span class="gear-badge badge-mandatory">Mandatory (Law 4)</span>
                    </div>
                    <div class="gear-title">Shin Guards (Shin Pads)</div>
                    <div class="gear-target">Required for: 11-a-side &amp; 7-a-side</div>
                    <div class="gear-desc">
                        Protects the tibia from bone fractures and deep bruises caused by direct kicks and tackles. Modern slip-in guards are lightweight and held by compression sleeves.
                    </div>
                    <div class="gear-specs">
                        <div>Material: <strong>Hard EVA / Polypropylene shell</strong></div>
                        <div>Rule: <strong>Must be covered entirely by long socks</strong></div>
                        <div>Tip: <strong>Essential in 7-aside due to frequent close tackles</strong></div>
                    </div>
                </div>

                <!-- Football Size 5 -->
                <div class="gear-card" data-cat="balls">
                    <div class="gear-top">
                        <div class="gear-icon-box">⚽</div>
                        <span class="gear-badge badge-mandatory">Match Standard</span>
                    </div>
                    <div class="gear-title">Size 5 Football</div>
                    <div class="gear-target">Standard for: 11-a-side Adult &amp; U14+</div>
                    <div class="gear-desc">
                        Official match ball standard worldwide. Engineered for aerodynamic flight on long switches, driven shots, and crosses across a 100-meter field.
                    </div>
                    <div class="gear-specs">
                        <div>Circumference: <strong>68 – 70 cm (27 – 28 in)</strong></div>
                        <div>Weight: <strong>410 – 450 grams (14 – 16 oz)</strong></div>
                        <div>Pressure: <strong>0.6 – 1.1 bar (8.5 – 15.6 psi)</strong></div>
                    </div>
                </div>

                <!-- Football Size 4 -->
                <div class="gear-card" data-cat="balls">
                    <div class="gear-top">
                        <div class="gear-icon-box">⚽</div>
                        <span class="gear-badge badge-recommended">Small-Sided Ball</span>
                    </div>
                    <div class="gear-title">Size 4 Football</div>
                    <div class="gear-target">Best for: 7-a-side &amp; Youth U9–U13</div>
                    <div class="gear-desc">
                        Slightly smaller and easier to control with the sole in compact spaces. Helps ballers build quick-touch rhythm and precise wall passing on mini-pitches.
                    </div>
                    <div class="gear-specs">
                        <div>Circumference: <strong>63.5 – 66 cm (25 – 26 in)</strong></div>
                        <div>Weight: <strong>350 – 390 grams</strong></div>
                        <div>Feature: <strong>Reduces wild bouncing on artificial turf</strong></div>
                    </div>
                </div>

                <!-- Goalkeeper Gloves -->
                <div class="gear-card" data-cat="gk">
                    <div class="gear-top">
                        <div class="gear-icon-box">🧤</div>
                        <span class="gear-badge badge-mandatory">Goalkeeper</span>
                    </div>
                    <div class="gear-title">Goalkeeper Match Gloves</div>
                    <div class="gear-target">Required for: 11v11 &amp; 7v7 Keepers</div>
                    <div class="gear-desc">
                        Latex palm provides stickiness to catch driven shots and cushions high-velocity impacts. Negative cut or roll finger cuts offer snug ball feel.
                    </div>
                    <div class="gear-specs">
                        <div>Palm: <strong>3mm–4mm German Contact Latex</strong></div>
                        <div>Protection: <strong>Optional finger spines (Fingersave)</strong></div>
                        <div>Tip: <strong>Keep latex damp for maximum grip on the ball</strong></div>
                    </div>
                </div>

                <!-- Padded GK Turf Pants -->
                <div class="gear-card" data-cat="gk">
                    <div class="gear-top">
                        <div class="gear-icon-box">🩳</div>
                        <span class="gear-badge badge-recommended">Turf Protection</span>
                    </div>
                    <div class="gear-title">Padded GK Base Layer</div>
                    <div class="gear-target">Recommended for: 7-a-side Artificial Turf</div>
                    <div class="gear-desc">
                        Features high-density foam padding on hips and knees to prevent severe friction burns and abrasions when diving repeatedly on synthetic rubber turf.
                    </div>
                    <div class="gear-specs">
                        <div>Padding: <strong>Hip and knee EVA impact foam</strong></div>
                        <div>Material: <strong>Moisture-wicking elastane/spandex</strong></div>
                        <div>Advantage: <strong>Allows confident diving on hard turf</strong></div>
                    </div>
                </div>

                <!-- Full Size Goalposts -->
                <div class="gear-card" data-cat="pitch">
                    <div class="gear-top">
                        <div class="gear-icon-box">🥅</div>
                        <span class="gear-badge badge-pitch">Pitch Gear</span>
                    </div>
                    <div class="gear-title">11-a-side Regulation Goalposts</div>
                    <div class="gear-target">Standard for: 11-a-side Matches</div>
                    <div class="gear-desc">
                        Full-scale FIFA regulation goal frames with white powder-coated aluminum construction, securely anchored into ground sockets for player safety.
                    </div>
                    <div class="gear-specs">
                        <div>Width: <strong>24 feet (7.32 meters)</strong></div>
                        <div>Height: <strong>8 feet (2.44 meters)</strong></div>
                        <div>Post Diameter: <strong>100mm – 120mm round tube</strong></div>
                    </div>
                </div>

                <!-- 7v7 Goalposts -->
                <div class="gear-card" data-cat="pitch">
                    <div class="gear-top">
                        <div class="gear-icon-box">🥅</div>
                        <span class="gear-badge badge-pitch">Mini-Pitch Gear</span>
                    </div>
                    <div class="gear-title">7-a-side Goalposts</div>
                    <div class="gear-target">Standard for: 7-a-side Matches</div>
                    <div class="gear-desc">
                        Compact goalposts scaled proportionately to small pitches. Can be freestanding with counterweights or mounted into turf surface channels.
                    </div>
                    <div class="gear-specs">
                        <div>Senior 7s: <strong>12 ft x 6 ft (3.66m x 1.83m)</strong></div>
                        <div>Youth 7s: <strong>16 ft x 7 ft (4.88m x 2.13m)</strong></div>
                        <div>Net: <strong>Weatherproof heavy-duty knotted twine</strong></div>
                    </div>
                </div>

                <!-- Training Cones & Bibs -->
                <div class="gear-card" data-cat="pitch">
                    <div class="gear-top">
                        <div class="gear-icon-box">🦺</div>
                        <span class="gear-badge badge-recommended">Training Pack</span>
                    </div>
                    <div class="gear-title">Cones &amp; Training Bibs (Pinnies)</div>
                    <div class="gear-target">Essential for: Drills &amp; Scrimmages</div>
                    <div class="gear-desc">
                        High-visibility disc cones for slaloms, dribbling gates, and marking out pitch zones. Breathable mesh bibs in high-contrast neon colors (green, orange).
                    </div>
                    <div class="gear-specs">
                        <div>Cones: <strong>Flexible space markers (disc cones)</strong></div>
                        <div>Bibs: <strong>Breathable polyester lightweight mesh</strong></div>
                        <div>Use: <strong>Team scrimmage sorting &amp; technical drills</strong></div>
                    </div>
                </div>

                <!-- Corner Flags & Whistle -->
                <div class="gear-card" data-cat="pitch">
                    <div class="gear-top">
                        <div class="gear-icon-box">🚩</div>
                        <span class="gear-badge badge-pitch">Match Officials</span>
                    </div>
                    <div class="gear-title">Corner Flags &amp; Referee Whistle</div>
                    <div class="gear-target">Standard for: Match Organization</div>
                    <div class="gear-desc">
                        Flexible spring-loaded corner flagposts (at least 1.5m / 5ft tall) with non-pointed tops. Fox 40 pealess referee whistle, yellow/red cards, and match notebook.
                    </div>
                    <div class="gear-specs">
                        <div>Flag height: <strong>Min 1.5 meters (5 feet)</strong></div>
                        <div>Whistle: <strong>Pealess high-decibel audible whistle</strong></div>
                        <div>Safety: <strong>Spring-back base prevents impact injury</strong></div>
                    </div>
                </div>

            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<script>
function filterGear(category, btn) {
    const cards = document.querySelectorAll('.gear-card');
    const buttons = document.querySelectorAll('.ftab-btn');

    buttons.forEach(b => b.classList.remove('active'));
    if (btn) {
        btn.classList.add('active');
    } else if (window.event && window.event.currentTarget) {
        window.event.currentTarget.classList.add('active');
    }

    cards.forEach(c => {
        if (category === 'all' || c.getAttribute('data-cat') === category) {
            c.style.display = 'flex';
        } else {
            c.style.display = 'none';
        }
    });
}
</script>

</body>
</html>

