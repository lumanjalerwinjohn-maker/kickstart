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
    <title>Official Football Rules (11-a-side &amp; 7-a-side) — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        /* Hero Banner */
        .rules-hero {
            background: radial-gradient(circle at 10% 15%, rgba(184, 255, 101, 0.18), transparent 50%),
                        radial-gradient(circle at 90% 85%, rgba(56, 189, 248, 0.15), transparent 45%),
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
        .rules-hero-title {
            font-family: 'Outfit', sans-serif;
            font-size: 28px;
            font-weight: 800;
            color: #fff;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .rules-hero-desc {
            font-size: 13.5px;
            color: var(--text-muted);
            margin-top: 6px;
            max-width: 600px;
            line-height: 1.5;
        }

        /* Format Switcher Tabs */
        .format-tabs {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }
        .format-tab-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 10px 22px;
            color: var(--text-light);
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .format-tab-btn:hover {
            background: rgba(184, 255, 101, 0.12);
            color: var(--green);
        }
        .format-tab-btn.active {
            background: var(--green);
            color: #071510;
            border-color: var(--green);
            box-shadow: 0 4px 14px rgba(184, 255, 101, 0.25);
        }

        /* Comparison Grid */
        .comparison-table-wrap {
            background: rgba(14, 33, 26, 0.72);
            border: 1px solid var(--border);
            border-radius: 22px;
            overflow: hidden;
            backdrop-filter: blur(16px);
            margin-bottom: 30px;
            box-shadow: 0 16px 40px rgba(0,0,0,0.3);
        }
        .comp-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        .comp-table th {
            padding: 16px 22px;
            background: rgba(0,0,0,0.35);
            color: #fff;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }
        .comp-table td {
            padding: 16px 22px;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            color: #fff;
            font-size: 13.5px;
            vertical-align: top;
            line-height: 1.5;
        }
        .comp-table tr:last-child td {
            border-bottom: none;
        }
        .comp-table tr:hover td {
            background: rgba(184, 255, 101, 0.03);
        }

        .rule-category-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 800;
            font-size: 13px;
            color: var(--green);
        }

        /* Detail Rule Cards */
        .rule-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }
        .rule-card {
            background: rgba(14, 33, 26, 0.72);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 22px 24px;
            backdrop-filter: blur(16px);
            transition: transform 0.2s, border-color 0.2s;
        }
        .rule-card:hover {
            transform: translateY(-3px);
            border-color: rgba(184, 255, 101, 0.35);
        }
        .rule-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }
        .rule-icon-circle {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(184, 255, 101, 0.15);
            border: 1px solid rgba(184, 255, 101, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .rule-title {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #fff;
        }
        .rule-subtitle {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 1px;
        }
        .rule-bullets {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 8px;
            font-size: 13px;
            color: var(--text-light);
            line-height: 1.5;
        }
        .rule-bullets li {
            position: relative;
            padding-left: 20px;
        }
        .rule-bullets li::before {
            content: "•";
            position: absolute;
            left: 4px;
            color: var(--green);
            font-size: 18px;
            line-height: 1;
            top: -1px;
        }

        .highlight-box {
            background: rgba(184, 255, 101, 0.08);
            border: 1px solid rgba(184, 255, 101, 0.22);
            border-radius: 12px;
            padding: 10px 14px;
            margin-top: 12px;
            font-size: 12.5px;
            color: #dcfce7;
            line-height: 1.45;
        }

        /* Badge chips */
        .format-badge-11 {
            background: rgba(56, 189, 248, 0.16);
            color: #38bdf8;
            border: 1px solid rgba(56, 189, 248, 0.35);
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .format-badge-7 {
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'rules';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <!-- Topbar -->
        <header class="topbar">
            <span style="font-size:14px;font-weight:700;color:var(--green);margin-right:auto;display:flex;align-items:center;gap:8px;">
                <span>📜</span> Official Rules: 11-a-side &amp; 7-a-side Football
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
            <div class="rules-hero">
                <div>
                    <div class="rules-hero-title">
                        <span>📜</span> Football Rules &amp; Regulations
                    </div>
                    <p class="rules-hero-desc">
                        Master the laws of the game for both full-scale <strong>11-a-side matchplay (IFAB/FIFA)</strong> and fast-paced <strong>7-a-side small-sided football</strong>. Understand offside rules, match timings, substitutions, and restart procedures.
                    </p>
                </div>
                <div>
                    <a href="pitch.php" style="background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.2);color:#fff;text-decoration:none;font-weight:800;font-size:13px;padding:12px 18px;border-radius:14px;display:inline-flex;align-items:center;gap:6px;transition:background .2s;" onmouseover="this.style.background='rgba(255,255,255,0.1)'" onmouseout="this.style.background='rgba(255,255,255,0.06)'">
                        <span>🏟 Pitch Dimensions Guide</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Format Switcher Buttons -->
            <div class="format-tabs">
                <button class="format-tab-btn active" id="tabBtnComp" onclick="switchRulesView('comp')">
                    <span>🔄</span> Side-by-Side Comparison
                </button>
                <button class="format-tab-btn" id="tabBtn11" onclick="switchRulesView('11')">
                    <span>⚽</span> 11-a-side Full Rules (IFAB)
                </button>
                <button class="format-tab-btn" id="tabBtn7" onclick="switchRulesView('7')">
                    <span>⚡</span> 7-a-side Small-Sided Rules
                </button>
            </div>

            <!-- VIEW 1: SIDE BY SIDE COMPARISON -->
            <div id="viewComparison">
                <div class="comparison-table-wrap">
                    <table class="comp-table">
                        <thead>
                            <tr>
                                <th style="width:24%;">Rule Category</th>
                                <th style="width:38%;">⚽ 11-a-side Football (Full Match)</th>
                                <th style="width:38%;">⚡ 7-a-side Football (Mini Pitch)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">👥 Players on Pitch</div>
                                </td>
                                <td>
                                    <strong>11 players</strong> per team (1 Goalkeeper + 10 outfielders).<br>
                                    <span style="font-size:12px;color:var(--text-muted);">Minimum 7 players required to avoid forfeit.</span>
                                </td>
                                <td>
                                    <strong>7 players</strong> per team (1 Goalkeeper + 6 outfielders).<br>
                                    <span style="font-size:12px;color:var(--text-muted);">Minimum 5 players required to play.</span>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">⏱ Match Duration</div>
                                </td>
                                <td>
                                    <strong>90 minutes</strong> (Two 45-min halves) + stoppage/injury time.<br>
                                    <span style="font-size:12px;color:var(--text-muted);">15-minute halftime interval.</span>
                                </td>
                                <td>
                                    <strong>40 to 50 minutes</strong> (Two 20 or 25-min halves).<br>
                                    <span style="font-size:12px;color:var(--text-muted);">5-minute halftime interval (running clock).</span>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">🚩 The Offside Rule</div>
                                </td>
                                <td>
                                    <strong>Strictly Enforced (Law 11):</strong> Player cannot be closer to opponent's goal line than the ball and second-last opponent when pass is struck.<br>
                                    <span style="font-size:12px;color:#86efac;">Assistant referees flag offsides.</span>
                                </td>
                                <td>
                                    <strong>NO Offside Rule</strong> in standard leagues.<br>
                                    <span style="font-size:12px;color:#fde047;">Attackers can position anywhere, encouraging non-stop 1v1 battles and high scoring. (Some youth leagues use a 1/3 retreat line).</span>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">🔄 Substitutions</div>
                                </td>
                                <td>
                                    <strong>Up to 5 substitutions</strong> across 3 substitution windows (plus halftime). Once subbed off, player cannot return.
                                </td>
                                <td>
                                    <strong>Unlimited Rolling Substitutions</strong>. Players can sub on and off repeatedly at any natural stoppage with referee permission.
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">📐 Pitch Dimensions</div>
                                </td>
                                <td>
                                    <strong>Length: 100m – 110m (110–120 yds)</strong><br>
                                    <strong>Width: 64m – 75m (70–80 yds)</strong><br>
                                    <span style="font-size:12px;color:var(--text-muted);">Penalty box: 44m x 16.5m (18-yard box).</span>
                                </td>
                                <td>
                                    <strong>Length: 50m – 60m (55–65 yds)</strong><br>
                                    <strong>Width: 30m – 40m (35–45 yds)</strong><br>
                                    <span style="font-size:12px;color:var(--text-muted);">Penalty box: 9m–13m semi-circle or box.</span>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">🥅 Goalpost Size</div>
                                </td>
                                <td>
                                    <strong>24 ft wide x 8 ft high (7.32m x 2.44m)</strong>
                                </td>
                                <td>
                                    <strong>12 ft wide x 6 ft high (3.66m x 1.83m)</strong> or <strong>16 ft x 7 ft</strong> (youth standard).
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">⚽ Ball Size</div>
                                </td>
                                <td>
                                    <strong>Size 5</strong> (Circumference: 68–70 cm, Weight: 410–450g).
                                </td>
                                <td>
                                    <strong>Size 4 or Size 5</strong> (Size 4 for youth / high-control turf leagues; Size 5 for adult amateur).
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">🧤 Goalkeeper Area &amp; Restarts</div>
                                </td>
                                <td>
                                    GK can kick from hands (punt or drop-kick) or throw. Goal kicks taken from 6-yard line. Opponents outside 18-yard box.
                                </td>
                                <td>
                                    In many 7v7 leagues, GK <strong>cannot punt directly from hands</strong>; must roll, throw, or play from the ground. Retreat line enforced for goal kicks.
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">👐 Sideline Restart</div>
                                </td>
                                <td>
                                    <strong>Overhead Throw-In (Law 15):</strong> Both hands, directly over head, both feet touching ground on or behind line.
                                </td>
                                <td>
                                    <strong>Throw-In OR Kick-In:</strong> Depending on league (many 7v7 turf leagues use 4-second ground kick-ins).
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">🟨 Discipline &amp; Cards</div>
                                </td>
                                <td>
                                    <strong>Yellow Card (Caution)</strong> &bull; <strong>Red Card (Send-off)</strong>.<br>
                                    Player leaves field, team plays down a man for rest of match.
                                </td>
                                <td>
                                    <strong>Yellow Card / Blue Card (Sin Bin):</strong> 2 to 5-minute temporary exclusion. Red card = permanent expulsion (sub may enter after 5 mins in some rules).
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <div class="rule-category-pill">🎯 Penalty Spot Distance</div>
                                </td>
                                <td>
                                    <strong>12 yards (11 meters)</strong> from goal line.
                                </td>
                                <td>
                                    <strong>7 to 8 yards (6.4m – 7.3m)</strong> from goal line.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- VIEW 2: 11-A-SIDE IN-DEPTH GUIDE -->
            <div id="view11" style="display:none;">
                <div style="margin-bottom:16px;display:flex;align-items:center;gap:10px;">
                    <span class="format-badge-11">FIFA / IFAB Standard</span>
                    <h3 style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:800;color:#fff;">11-a-side Official Laws of the Game</h3>
                </div>

                <div class="rule-cards-grid">
                    <!-- Rule 1 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🚩</div>
                            <div>
                                <div class="rule-title">Law 11: The Offside Rule</div>
                                <div class="rule-subtitle">Core tactical pillar of 11v11</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>A player is in an offside position if they are in the opposing half AND closer to the goal line than both the ball and second-last opponent.</li>
                            <li>Being in an offside position is not an offense by itself. Offside is penalized only when actively interfering with play, an opponent, or gaining an advantage.</li>
                            <li>There is NO offside offense directly from a <strong>Throw-in</strong>, <strong>Corner Kick</strong>, or <strong>Goal Kick</strong>.</li>
                        </ul>
                        <div class="highlight-box">
                            💡 <strong>Tactical Tip:</strong> Time your attacking runs as your midfielder looks up to strike the pass, keeping your body sideways to stay onside!
                        </div>
                    </div>

                    <!-- Rule 2 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">⏱</div>
                            <div>
                                <div class="rule-title">Law 7: Match Duration</div>
                                <div class="rule-subtitle">Standard timing &amp; extra time</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Standard match consists of two equal halves of <strong>45 minutes</strong> each (90 minutes total).</li>
                            <li>The referee adds additional stoppage time at the end of each half to account for substitutions, injuries, and goal celebrations.</li>
                            <li>Halftime break must not exceed <strong>15 minutes</strong>.</li>
                            <li>In knockout ties, matches tied after 90 mins proceed to 30 mins extra time (two 15-min halves), followed by penalty shootouts.</li>
                        </ul>
                    </div>

                    <!-- Rule 3 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🚷</div>
                            <div>
                                <div class="rule-title">Law 12: Fouls &amp; Misconduct</div>
                                <div class="rule-subtitle">Free kicks, yellow and red cards</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li><strong>Direct Free Kick:</strong> Awarded for careless/reckless kicking, tripping, jumping at, charging, pushing, or handball. Can score directly.</li>
                            <li><strong>Indirect Free Kick:</strong> Awarded for dangerous play, impeding without contact, or goalkeeper holding ball &gt; 6 seconds / backpass handle. Must touch another player before scoring.</li>
                            <li><strong>Penalty Kick:</strong> Awarded when a direct free-kick foul occurs inside the offending team's 18-yard box.</li>
                            <li><strong>Red Card:</strong> Serious foul play, violent conduct, denying an obvious goal-scoring opportunity (DOGSO), or two yellow cards.</li>
                        </ul>
                    </div>

                    <!-- Rule 4 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🔄</div>
                            <div>
                                <div class="rule-title">Law 3: Substitutions</div>
                                <div class="rule-subtitle">Squad depth &amp; tactical adjustments</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Each team fields 11 players including 1 goalkeeper.</li>
                            <li>Modern IFAB rules allow <strong>up to 5 substitutions</strong> per team.</li>
                            <li>Teams have 3 substitution windows during match play (excluding halftime) to prevent excessive stoppages.</li>
                            <li>Once a player is substituted off, they cannot return to the pitch in the same match.</li>
                        </ul>
                    </div>

                    <!-- Rule 5 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">👐</div>
                            <div>
                                <div class="rule-title">Law 15: The Throw-in</div>
                                <div class="rule-subtitle">Restarting play from the touchline</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Awarded against the team that last touched the ball when it wholly crosses the touchline in the air or on the ground.</li>
                            <li>The thrower must face the field of play, keep part of each foot on or behind the touchline, and throw with both hands from behind and over the head.</li>
                            <li>Opponents must stand at least <strong>2 meters (2 yards)</strong> from the point of throw-in.</li>
                            <li>A goal cannot be scored directly from a throw-in.</li>
                        </ul>
                    </div>

                    <!-- Rule 6 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🎯</div>
                            <div>
                                <div class="rule-title">Law 13 &amp; 14: Set Pieces</div>
                                <div class="rule-subtitle">Wall distances and spot kicks</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Defenders must stand at least <strong>10 yards (9.15 meters)</strong> away from the ball on free kicks and corner kicks.</li>
                            <li>If 3 or more defending players form a wall, attacking players must stay at least 1 meter away from the wall.</li>
                            <li>Penalty kick: Taken from 12 yards (11m). The goalkeeper must have at least part of one foot touching or in line with the goal line when kicked.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- VIEW 3: 7-A-SIDE IN-DEPTH GUIDE -->
            <div id="view7" style="display:none;">
                <div style="margin-bottom:16px;display:flex;align-items:center;gap:10px;">
                    <span class="format-badge-7">Small-Sided Football</span>
                    <h3 style="font-family:'Outfit',sans-serif;font-size:20px;font-weight:800;color:#fff;">7-a-side Matchplay &amp; Mini-Pitch Rules</h3>
                </div>

                <div class="rule-cards-grid">
                    <!-- 7v7 Rule 1 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🚫</div>
                            <div>
                                <div class="rule-title">No Offside Rule</div>
                                <div class="rule-subtitle">High-speed transitions &amp; 1v1 play</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>In the vast majority of adult and amateur 7-a-side leagues, <strong>there is NO offside</strong>.</li>
                            <li>Attackers can receive passes behind defenders without penalty, forcing defenders to remain alert and track runners man-to-man.</li>
                            <li>In some youth development 7v7 leagues, a <strong>Retreat Line</strong> or offside only in the final penalty third is used to teach tactical spacing.</li>
                        </ul>
                        <div class="highlight-box">
                            ⚡ <strong>Tactical Advantage:</strong> Quick blind-side runs behind defenders can create instant breakaways since you cannot be called offside!
                        </div>
                    </div>

                    <!-- 7v7 Rule 2 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🔄</div>
                            <div>
                                <div class="rule-title">Rolling Substitutions</div>
                                <div class="rule-subtitle">Unlimited player rotation</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Substitutions can be made on a "rolling" basis at any stoppage in play with the referee's approval.</li>
                            <li>A player who has been substituted can re-enter the game multiple times.</li>
                            <li>Players entering must wait until the player leaving has completely stepped off the pitch at the designated substitution zone.</li>
                            <li>Keeps match tempo high and allows players to take quick rests.</li>
                        </ul>
                    </div>

                    <!-- 7v7 Rule 3 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🧤</div>
                            <div>
                                <div class="rule-title">Goalkeeper Area &amp; Backpass</div>
                                <div class="rule-subtitle">Distribution &amp; penalty box restrictions</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Only the goalkeeper is allowed inside the goalkeeper's D/penalty area in some strict recreational 7s, but in standard FA 7-aside, outfielders can enter freely.</li>
                            <li><strong>No Punting:</strong> In most small-sided formats, the goalkeeper cannot drop-kick or punt the ball from hands; must distribute by throw or roll.</li>
                            <li><strong>Backpass Rule:</strong> If an outfielder deliberately passes back to their goalkeeper with their foot, the keeper CANNOT handle the ball with hands.</li>
                        </ul>
                    </div>

                    <!-- 7v7 Rule 4 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">⏱</div>
                            <div>
                                <div class="rule-title">Match Time &amp; Running Clock</div>
                                <div class="rule-subtitle">Compact &amp; intensive gameplay</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Matches are typically <strong>40 to 50 minutes long</strong>, consisting of two 20 or 25-minute halves.</li>
                            <li>Halftime break is short, usually 3 to 5 minutes for a quick tactical water break.</li>
                            <li>Clocks are usually continuous (running clock) with minimal extra time to keep tournament schedules on track.</li>
                        </ul>
                    </div>

                    <!-- 7v7 Rule 5 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">🟨</div>
                            <div>
                                <div class="rule-title">Sin Bins &amp; Discipline</div>
                                <div class="rule-subtitle">Temporary dismissals</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li><strong>Yellow Card / Blue Card:</strong> In small-sided 7s, a caution often results in a <strong>2 to 5-minute Sin Bin</strong> where the player sits off the pitch and their team plays a man down.</li>
                            <li>Once the penalty time expires, the player can re-enter the match.</li>
                            <li><strong>Red Card:</strong> Violent conduct or serious foul play results in permanent expulsion from the match.</li>
                        </ul>
                    </div>

                    <!-- 7v7 Rule 6 -->
                    <div class="rule-card">
                        <div class="rule-header">
                            <div class="rule-icon-circle">📏</div>
                            <div>
                                <div class="rule-title">Wall Distance &amp; Restarts</div>
                                <div class="rule-subtitle">Compact set-piece rules</div>
                            </div>
                        </div>
                        <ul class="rule-bullets">
                            <li>Because the pitch is smaller, defending walls must stand <strong>5 to 7 yards (4.5m – 6m)</strong> away on free kicks rather than 10 yards.</li>
                            <li>Depending on local league rules, sideline restarts may be taken as overhead throw-ins or indirect <strong>Kick-ins</strong>.</li>
                            <li>Penalty kicks are taken from <strong>7 or 8 yards</strong> out, usually with a maximum 1 or 2-step run-up.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Pro Coaching Tip Banner -->
            <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:18px;padding:22px 26px;display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;margin-top:10px;">
                <div style="display:flex;align-items:flex-start;gap:14px;">
                    <div style="font-size:26px;">💡</div>
                    <div>
                        <h4 style="font-family:'Outfit',sans-serif;font-size:16px;font-weight:800;color:#fff;margin-bottom:3px;">
                            Why 7-a-side Accelerates 11-a-side Mastery
                        </h4>
                        <p style="font-size:12.5px;color:var(--text-muted);line-height:1.5;max-width:680px;">
                            Top European academies use 7-a-side drills because players receive <strong>up to 300% more touches</strong> on the ball, make decisions in tight spaces under constant pressure, and cannot hide behind an offside trap. Mastering 7s makes 11s feel spacious!
                        </p>
                    </div>
                </div>
                <a href="equipment.php" style="background:var(--green);color:#071510;padding:10px 20px;border-radius:12px;font-size:13px;font-weight:800;text-decoration:none;display:inline-flex;align-items:center;gap:6px;box-shadow:0 4px 15px rgba(184,255,101,0.25);">
                    <span>Check Equipment Guide</span>
                    <span>&rarr;</span>
                </a>
            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<script>
function switchRulesView(view) {
    const vComp = document.getElementById('viewComparison');
    const v11   = document.getElementById('view11');
    const v7    = document.getElementById('view7');

    const bComp = document.getElementById('tabBtnComp');
    const b11   = document.getElementById('tabBtn11');
    const b7    = document.getElementById('tabBtn7');

    bComp.classList.remove('active');
    b11.classList.remove('active');
    b7.classList.remove('active');

    vComp.style.display = 'none';
    v11.style.display   = 'none';
    v7.style.display    = 'none';

    if (view === '11') {
        v11.style.display = 'block';
        b11.classList.add('active');
    } else if (view === '7') {
        v7.style.display = 'block';
        b7.classList.add('active');
    } else {
        vComp.style.display = 'block';
        bComp.classList.add('active');
    }
}
</script>

</body>
</html>

