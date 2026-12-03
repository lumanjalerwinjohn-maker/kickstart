<?php
require_once file_exists(__DIR__ . '/../backend/auth.php') ? __DIR__ . '/../backend/auth.php' : __DIR__ . '/auth.php';

$user = requireAuth($conn);
$userId = (int)$user['id'];
$isCoach = ($user['role'] === 'coach' || $user['role'] === 'admin');

// Ensure tactics table exists
if (isset($conn) && ($conn instanceof mysqli || $conn instanceof PgMysqliCompat) && empty($conn->connect_errno) && empty($conn->connect_error)) {
    $conn->query("CREATE TABLE IF NOT EXISTS tactics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    formation VARCHAR(50) DEFAULT '4-3-3',
    notes TEXT DEFAULT NULL,
    tactics_data LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

$tacticsNotice = '';

// Handle save tactic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_tactic']) && $conn) {
    $tTitle = trim($_POST['title'] ?? 'Custom Match Tactic');
    if ($tTitle === '') $tTitle = 'Untitled Tactic';
    $tFormation = trim($_POST['formation'] ?? '4-3-3');
    $tNotes = trim($_POST['notes'] ?? '');
    $tData = $_POST['tactics_data'] ?? '{}';
    $tId = (int)($_POST['tactic_id'] ?? 0);

    if ($tId > 0) {
        $stmtUp = $conn->prepare("UPDATE tactics SET title = ?, formation = ?, notes = ?, tactics_data = ? WHERE id = ? AND coach_id = ?");
        if ($stmtUp) {
            $stmtUp->bind_param("ssssii", $tTitle, $tFormation, $tNotes, $tData, $tId, $userId);
            if ($stmtUp->execute()) {
                $tacticsNotice = "Tactic '" . htmlspecialchars($tTitle) . "' updated successfully!";
            }
            $stmtUp->close();
        }
    } else {
        $stmtIns = $conn->prepare("INSERT INTO tactics (coach_id, title, formation, notes, tactics_data) VALUES (?, ?, ?, ?, ?)");
        if ($stmtIns) {
            $stmtIns->bind_param("issss", $userId, $tTitle, $tFormation, $tNotes, $tData);
            if ($stmtIns->execute()) {
                $tacticsNotice = "Tactic '" . htmlspecialchars($tTitle) . "' saved successfully!";
            }
            $stmtIns->close();
        }
    }
}

// Handle delete tactic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_tactic']) && $conn) {
    $tDelId = (int)$_POST['tactic_id'];
    $stmtDel = $conn->prepare("DELETE FROM tactics WHERE id = ? AND coach_id = ?");
    if ($stmtDel) {
        $stmtDel->bind_param("ii", $tDelId, $userId);
        if ($stmtDel->execute()) {
            $tacticsNotice = "Tactic deleted.";
        }
        $stmtDel->close();
    }
}

// Fetch all tactics for this user / coach
$myTactics = [];
if ($conn) {
    $stmtTactics = $conn->prepare("SELECT * FROM tactics WHERE coach_id = ? ORDER BY updated_at DESC");
    if ($stmtTactics) {
        $stmtTactics->bind_param("i", $userId);
        $stmtTactics->execute();
        $myTactics = $stmtTactics->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtTactics->close();
    }
}

$hasCustomPic = !empty($user['profile_picture']) && kickstartHasUpload($user['profile_picture']);
$profilePicSrc = $hasCustomPic ? 'uploads/' . htmlspecialchars($user['profile_picture']) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Interactive Pitch &amp; Tactical Creator — Kickstart</title>
    <link rel="icon" type="image/svg+xml" href="images/logo.svg">
    <link rel="stylesheet" href="style.css?v=2.4">
    <style>
        .tactics-layout {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 24px;
            align-items: start;
        }
        @media(max-width: 1080px){
            .tactics-layout { grid-template-columns: 1fr; }
        }

        /* Tactical Pitch Board Container */
        .pitch-board-card {
            background: rgba(14, 33, 26, 0.75);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 24px;
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
        }

        .board-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--border);
        }

        .tool-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .tool-btn {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            color: #fff;
            padding: 7px 14px;
            border-radius: 10px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .tool-btn:hover {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(184, 255, 101, 0.4);
        }
        .tool-btn.active {
            background: var(--green);
            color: #071510;
            border-color: var(--green);
            box-shadow: 0 0 14px rgba(184, 255, 101, 0.35);
        }

        /* The Pitch Canvas Wrap */
        .pitch-interactive-wrap {
            position: relative;
            width: 100%;
            max-width: 680px;
            aspect-ratio: 680 / 500;
            margin: 0 auto;
            border-radius: 18px;
            overflow: hidden;
            border: 2px solid rgba(184, 255, 101, 0.3);
            box-shadow: 0 15px 40px rgba(0,0,0,0.5);
            user-select: none;
            touch-action: none;
            background:
                repeating-linear-gradient(
                    90deg,
                    #12482e,
                    #12482e 50px,
                    #145234 50px,
                    #145234 100px
                );
        }

        /* SVG Field Markings Background */
        .pitch-svg-bg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }

        /* Canvas overlay for drawing arrows */
        #tacticsCanvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 5;
            cursor: default;
        }
        #tacticsCanvas.draw-mode {
            cursor: crosshair;
        }

        /* Draggable Player Tokens */
        .player-token {
            position: absolute;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 900;
            font-family: 'DM Sans', sans-serif;
            transform: translate(-50%, -50%);
            cursor: grab;
            z-index: 10;
            box-shadow: 0 4px 12px rgba(0,0,0,0.5);
            transition: transform 0.1s ease, box-shadow 0.2s ease;
            user-select: none;
        }
        .player-token:active {
            cursor: grabbing;
            transform: translate(-50%, -50%) scale(1.15);
            z-index: 20;
            box-shadow: 0 8px 24px rgba(0,0,0,0.7);
        }

        /* Team Colors */
        .token-team-home {
            background: radial-gradient(circle at 35% 35%, #e1ff75, #7fd819);
            color: #071510;
            border: 2px solid #ffffff;
            box-shadow: 0 0 12px rgba(184, 255, 101, 0.45);
        }
        .token-team-away {
            background: radial-gradient(circle at 35% 35%, #fca5a5, #ef4444);
            color: #ffffff;
            border: 2px solid #ffffff;
            box-shadow: 0 0 12px rgba(239, 68, 68, 0.45);
        }
        .token-ball {
            background: #ffffff;
            color: #071510;
            border: 2px solid #10b981;
            font-size: 16px;
            width: 28px;
            height: 28px;
        }

        /* Sidebar Panels */
        .tactics-control-panel {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .tactics-card {
            background: rgba(14, 33, 26, 0.75);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 22px;
            backdrop-filter: blur(20px);
        }

        .tactics-card h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
        }
        .tactics-card p {
            font-size: 12.5px;
            color: var(--text-muted);
            margin-bottom: 14px;
        }

        .tactic-input {
            width: 100%;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.05);
            color: #fff;
            font-size: 13.5px;
            font-family: inherit;
            margin-bottom: 12px;
        }
        .tactic-input:focus {
            outline: none;
            border-color: var(--green);
        }

        .btn-save-tactic {
            background: var(--green);
            color: #071510;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 13px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }
        .btn-save-tactic:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(184, 255, 101, 0.3);
        }

        .saved-tactic-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            margin-bottom: 8px;
            transition: background 0.2s;
        }
        .saved-tactic-item:hover {
            background: rgba(255, 255, 255, 0.06);
        }
        .saved-tactic-title {
            font-size: 13px;
            font-weight: 700;
            color: #fff;
        }
        .saved-tactic-meta {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 2px;
        }
    </style>
<link rel="stylesheet" href="responsive.css?v=1">
</head>
<body>

<?php
$activeNav = 'pitch';
include __DIR__ . '/sidebar.php';
?>

<div class="app">
    <div class="main">

        <header class="topbar">
            <span style="font-size:14px;font-weight:800;color:var(--green);margin-right:auto;">
                🏟 Interactive Tactical Pitch &amp; Strategy Board
            </span>

            <div class="topbar-user topbar-user-static">
                <div class="topbar-avatar">
                    <?php if ($profilePicSrc): ?>
                        <img src="<?= $profilePicSrc ?>" alt="<?= htmlspecialchars($user['full_name']) ?>">
                    <?php else: ?>
                        <span><?= htmlspecialchars($user['avatar'] ?: 'C') ?></span>
                    <?php endif; ?>
                </div>
                <span class="topbar-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></span>
            </div>
        </header>

        <div class="content">

            <?php if ($tacticsNotice): ?>
                <div style="background:rgba(46,158,91,0.2);border:1px solid rgba(46,158,91,0.4);color:#6ee7b7;padding:12px 18px;border-radius:12px;margin-bottom:20px;font-weight:600;">
                    ✓ <?= htmlspecialchars($tacticsNotice) ?>
                </div>
            <?php endif; ?>

            <div class="section-header">
                <div>
                    <h2>Interactive Tactical Board</h2>
                    <p style="font-size:13px;color:var(--text-muted);margin-top:2px;">
                        Drag players into position, draw passing and movement runs, test formations, and save custom match tactics.
                    </p>
                </div>
            </div>

            <div class="tactics-layout">

                <!-- MAIN INTERACTIVE PITCH CARD -->
                <div class="pitch-board-card">

                    <!-- Toolbar -->
                    <div class="board-toolbar">
                        <!-- Mode Switches -->
                        <div class="tool-group">
                            <button type="button" class="tool-btn active" id="btnModeMove" onclick="setMode('move')">
                                🖐 Move Players
                            </button>
                            <button type="button" class="tool-btn" id="btnModeDraw" onclick="setMode('draw')">
                                ✏️ Draw Lines
                            </button>
                        </div>

                        <!-- Formation Presets -->
                        <div class="tool-group">
                            <span style="font-size:11px;font-weight:800;color:var(--text-muted);text-transform:uppercase;">Preset:</span>
                            <button type="button" class="tool-btn" onclick="applyFormation('4-3-3')">4-3-3</button>
                            <button type="button" class="tool-btn" onclick="applyFormation('4-4-2')">4-4-2</button>
                            <button type="button" class="tool-btn" onclick="applyFormation('4-2-3-1')">4-2-3-1</button>
                            <button type="button" class="tool-btn" onclick="applyFormation('3-5-2')">3-5-2</button>
                        </div>

                        <!-- Line Tools & Actions -->
                        <div class="tool-group">
                            <button type="button" class="tool-btn" onclick="toggleOpposition()" id="btnToggleOpp">
                                🛡 Toggle Defense
                            </button>
                            <button type="button" class="tool-btn" onclick="undoLastArrow()" title="Undo last drawn line">
                                ↶ Undo
                            </button>
                            <button type="button" class="tool-btn" onclick="clearArrows()" title="Clear all drawn lines">
                                🗑 Clear
                            </button>
                        </div>
                    </div>

                    <!-- THE PITCH CONTAINER -->
                    <div class="pitch-interactive-wrap" id="pitchWrap">

                        <!-- SVG Football Field Markings (Horizontal pitch 680x500) -->
                        <svg class="pitch-svg-bg" viewBox="0 0 680 500" xmlns="http://www.w3.org/2000/svg">
                            <!-- Boundary Line -->
                            <rect x="25" y="25" width="630" height="450" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2.5" rx="4"/>

                            <!-- Halfway Line & Center Circle -->
                            <line x1="340" y1="25" x2="340" y2="475" stroke="rgba(255,255,255,0.75)" stroke-width="2.5"/>
                            <circle cx="340" cy="250" r="56" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2.5"/>
                            <circle cx="340" cy="250" r="4" fill="rgba(255,255,255,0.9)"/>

                            <!-- Left Penalty Area & Goal (Home Side / Defense) -->
                            <rect x="25" y="125" width="105" height="250" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2.5"/>
                            <rect x="25" y="180" width="40" height="140" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2"/>
                            <!-- Left Goal Box Outside -->
                            <rect x="10" y="210" width="15" height="80" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="2"/>
                            <circle cx="95" cy="250" r="3.5" fill="rgba(255,255,255,0.9)"/>
                            <!-- Penalty Arc Left -->
                            <path d="M 130 205 A 56 56 0 0 1 130 295" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2"/>

                            <!-- Right Penalty Area & Goal (Opposition / Attack Target) -->
                            <rect x="550" y="125" width="105" height="250" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2.5"/>
                            <rect x="615" y="180" width="40" height="140" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2"/>
                            <!-- Right Goal Box Outside -->
                            <rect x="655" y="210" width="15" height="80" fill="none" stroke="rgba(255,255,255,0.85)" stroke-width="2"/>
                            <circle cx="585" cy="250" r="3.5" fill="rgba(255,255,255,0.9)"/>
                            <!-- Penalty Arc Right -->
                            <path d="M 550 205 A 56 56 0 0 0 550 295" fill="none" stroke="rgba(255,255,255,0.75)" stroke-width="2"/>

                            <!-- Corner Arcs -->
                            <path d="M 25 40 A 15 15 0 0 0 40 25" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2"/>
                            <path d="M 25 460 A 15 15 0 0 1 40 475" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2"/>
                            <path d="M 640 25 A 15 15 0 0 0 655 40" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2"/>
                            <path d="M 640 475 A 15 15 0 0 1 655 460" fill="none" stroke="rgba(255,255,255,0.7)" stroke-width="2"/>
                        </svg>

                        <!-- Drawing Canvas Layer -->
                        <canvas id="tacticsCanvas" width="680" height="500"></canvas>

                        <!-- Draggable Player Tokens will be dynamically managed / rendered here -->
                        <div id="playersLayer"></div>

                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:14px;font-size:12px;color:var(--text-muted);">
                        <div>
                            <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#f3b233;margin-right:4px;"></span>
                            <strong>Home Team (Attacking Right &rarr;)</strong> &nbsp;&bull;&nbsp;
                            <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#ef4444;margin-right:4px;margin-left:8px;"></span>
                            <strong>Opposition</strong> &nbsp;&bull;&nbsp;
                            <span>⚽ <strong>Match Ball</strong></span>
                        </div>
                        <div>
                            <span>Tip: Drag any player or switch to <strong>Draw Lines</strong> to map passes</span>
                        </div>
                    </div>

                </div>

                <!-- RIGHT SIDEBAR: TACTICS CREATOR & SAVED LIBRARY -->
                <div class="tactics-control-panel">

                    <!-- Save / Update Current Tactic Form -->
                    <div class="tactics-card">
                        <h3>Save Tactical Plan</h3>
                        <p>Store your current formation, player positions, and coaching instructions.</p>

                        <form method="POST" action="pitch.php" id="saveTacticForm">
                            <input type="hidden" name="save_tactic" value="1">
                            <input type="hidden" name="tactic_id" id="formTacticId" value="0">
                            <input type="hidden" name="tactics_data" id="formTacticsData" value="{}">

                            <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Tactic Title</label>
                            <input type="text" name="title" id="tacticTitleInput" class="tactic-input" placeholder="e.g. High Press 4-3-3 Blitz" required>

                            <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Base Formation</label>
                            <select name="formation" id="tacticFormationSelect" class="tactic-input">
                                <option value="4-3-3">4-3-3 Attacking</option>
                                <option value="4-4-2">4-4-2 Balanced</option>
                                <option value="4-2-3-1">4-2-3-1 Fluid</option>
                                <option value="3-5-2">3-5-2 Wing-backs</option>
                                <option value="5-3-2">5-3-2 Solid Block</option>
                            </select>

                            <label style="display:block;font-size:11px;font-weight:700;color:var(--text-muted);text-transform:uppercase;margin-bottom:4px;">Key Tactical Instructions</label>
                            <textarea name="notes" id="tacticNotesInput" class="tactic-input" rows="4" placeholder="e.g. Wingers cut inside to overload box. Fullbacks provide overlap. Midfielder scans before receiving."></textarea>

                            <div style="display:flex;gap:10px;">
                                <button type="submit" class="btn-save-tactic" onclick="prepareSaveData()">
                                    💾 Save Tactic
                                </button>
                                <button type="button" class="tool-btn" onclick="resetBoard()">
                                    Reset
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Saved Tactics Library -->
                    <div class="tactics-card">
                        <h3>Saved Tactics Library (<?= count($myTactics) ?>)</h3>
                        <p>Click load to restore player layouts and tactical movements onto the pitch.</p>

                        <?php if (count($myTactics) > 0): ?>
                            <div style="max-height: 280px; overflow-y: auto; padding-right: 4px;">
                                <?php foreach ($myTactics as $tc): ?>
                                <div class="saved-tactic-item">
                                    <div style="min-width:0;">
                                        <div class="saved-tactic-title"><?= htmlspecialchars($tc['title']) ?></div>
                                        <div class="saved-tactic-meta">
                                            <?= htmlspecialchars($tc['formation']) ?> &bull; <?= date('M j, Y', strtotime($tc['updated_at'])) ?>
                                        </div>
                                    </div>
                                    <div style="display:flex;gap:6px;">
                                        <button type="button" class="tool-btn" style="padding:4px 9px;font-size:11px;"
                                                onclick="loadSavedTactic(<?= htmlspecialchars(json_encode($tc)) ?>)">
                                            Load
                                        </button>
                                        <form method="POST" action="pitch.php" onsubmit="return confirm('Delete this tactic?');" style="display:inline;">
                                            <input type="hidden" name="delete_tactic" value="1">
                                            <input type="hidden" name="tactic_id" value="<?= $tc['id'] ?>">
                                            <button type="submit" class="tool-btn" style="padding:4px 8px;font-size:11px;color:#fca5a5;border-color:rgba(239,68,68,0.3);">
                                                &times;
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="font-size:12.5px;color:var(--text-muted);padding:14px;background:rgba(255,255,255,0.02);border-radius:10px;border:1px dashed var(--border);text-align:center;">
                                No custom tactics saved yet. Position your players and click <strong>Save Tactic</strong> above!
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

            </div>

        </div><!-- /content -->
    </div><!-- /main -->
</div><!-- /app -->

<script>
/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
   INTERACTIVE PITCH & TACTICS ENGINE
â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
const pitchWrap = document.getElementById('pitchWrap');
const playersLayer = document.getElementById('playersLayer');
const canvas = document.getElementById('tacticsCanvas');
const ctx = canvas.getContext('2d');

let currentMode = 'move'; // 'move' | 'draw'
let showOpposition = false;
let arrows = []; // array of {startX, startY, endX, endY, color}

// Player Positions Model
let players = [
    // HOME TEAM (11) - Pitch coordinates in percentages (0 to 100)
    { id: 'h_gk',  team: 'home', role: 'GK',  x: 8,  y: 50 },
    { id: 'h_lb',  team: 'home', role: 'LB',  x: 22, y: 18 },
    { id: 'h_cb1', team: 'home', role: 'CB',  x: 20, y: 38 },
    { id: 'h_cb2', team: 'home', role: 'CB',  x: 20, y: 62 },
    { id: 'h_rb',  team: 'home', role: 'RB',  x: 22, y: 82 },
    { id: 'h_cdm', team: 'home', role: 'DM',  x: 35, y: 50 },
    { id: 'h_cm1', team: 'home', role: 'CM',  x: 48, y: 34 },
    { id: 'h_cm2', team: 'home', role: 'CM',  x: 48, y: 66 },
    { id: 'h_lw',  team: 'home', role: 'LW',  x: 70, y: 20 },
    { id: 'h_st',  team: 'home', role: 'ST',  x: 78, y: 50 },
    { id: 'h_rw',  team: 'home', role: 'RW',  x: 70, y: 80 },

    // BALL (1)
    { id: 'ball',  team: 'ball', role: '⚽', x: 50, y: 50 },

    // AWAY / OPPOSITION TEAM (11)
    { id: 'a_gk',  team: 'away', role: 'GK',  x: 92, y: 50 },
    { id: 'a_rb',  team: 'away', role: 'RB',  x: 78, y: 18 },
    { id: 'a_cb1', team: 'away', role: 'CB',  x: 80, y: 38 },
    { id: 'a_cb2', team: 'away', role: 'CB',  x: 80, y: 62 },
    { id: 'a_lb',  team: 'away', role: 'LB',  x: 78, y: 82 },
    { id: 'a_dm',  team: 'away', role: 'DM',  x: 65, y: 50 },
    { id: 'a_cm1', team: 'away', role: 'CM',  x: 52, y: 34 },
    { id: 'a_cm2', team: 'away', role: 'CM',  x: 52, y: 66 },
    { id: 'a_rw',  team: 'away', role: 'RW',  x: 30, y: 20 },
    { id: 'a_st',  team: 'away', role: 'ST',  x: 22, y: 50 },
    { id: 'a_lw',  team: 'away', role: 'LW',  x: 30, y: 80 }
];

// Formation coordinate mappings (Home Team relative coordinates)
const formations = {
    '4-3-3': [
        { role: 'GK',  x: 8,  y: 50 },
        { role: 'LB',  x: 22, y: 18 },
        { role: 'CB',  x: 20, y: 38 },
        { role: 'CB',  x: 20, y: 62 },
        { role: 'RB',  x: 22, y: 82 },
        { role: 'DM',  x: 35, y: 50 },
        { role: 'CM',  x: 48, y: 34 },
        { role: 'CM',  x: 48, y: 66 },
        { role: 'LW',  x: 70, y: 20 },
        { role: 'ST',  x: 78, y: 50 },
        { role: 'RW',  x: 70, y: 80 }
    ],
    '4-4-2': [
        { role: 'GK',  x: 8,  y: 50 },
        { role: 'LB',  x: 22, y: 18 },
        { role: 'CB',  x: 20, y: 38 },
        { role: 'CB',  x: 20, y: 62 },
        { role: 'RB',  x: 22, y: 82 },
        { role: 'LM',  x: 48, y: 18 },
        { role: 'CM',  x: 45, y: 38 },
        { role: 'CM',  x: 45, y: 62 },
        { role: 'RM',  x: 48, y: 82 },
        { role: 'ST',  x: 75, y: 38 },
        { role: 'ST',  x: 75, y: 62 }
    ],
    '4-2-3-1': [
        { role: 'GK',  x: 8,  y: 50 },
        { role: 'LB',  x: 22, y: 18 },
        { role: 'CB',  x: 20, y: 38 },
        { role: 'CB',  x: 20, y: 62 },
        { role: 'RB',  x: 22, y: 82 },
        { role: 'DM',  x: 36, y: 36 },
        { role: 'DM',  x: 36, y: 64 },
        { role: 'LAM', x: 58, y: 20 },
        { role: 'CAM', x: 58, y: 50 },
        { role: 'RAM', x: 58, y: 80 },
        { role: 'ST',  x: 78, y: 50 }
    ],
    '3-5-2': [
        { role: 'GK',  x: 8,  y: 50 },
        { role: 'CB',  x: 20, y: 26 },
        { role: 'CB',  x: 18, y: 50 },
        { role: 'CB',  x: 20, y: 74 },
        { role: 'LWB', x: 44, y: 14 },
        { role: 'CM',  x: 40, y: 36 },
        { role: 'DM',  x: 34, y: 50 },
        { role: 'CM',  x: 40, y: 64 },
        { role: 'RWB', x: 44, y: 86 },
        { role: 'ST',  x: 76, y: 38 },
        { role: 'ST',  x: 76, y: 62 }
    ]
};

// Initialize & render all tokens
function renderTokens() {
    playersLayer.innerHTML = '';

    players.forEach(p => {
        if (p.team === 'away' && !showOpposition) {
            return; // skip opposition if hidden
        }

        const el = document.createElement('div');
        el.className = 'player-token ' + (
            p.team === 'home' ? 'token-team-home' :
            p.team === 'away' ? 'token-team-away' : 'token-ball'
        );
        el.id = 'token-' + p.id;
        el.textContent = p.role;
        el.style.left = p.x + '%';
        el.style.top = p.y + '%';

        // Drag handlers
        attachDrag(el, p);

        playersLayer.appendChild(el);
    });
}

// Drag & Drop for Player Tokens
function attachDrag(el, playerObj) {
    let isDragging = false;

    el.addEventListener('pointerdown', function(e) {
        if (currentMode !== 'move') return;
        isDragging = true;
        el.setPointerCapture(e.pointerId);
        e.stopPropagation();
    });

    el.addEventListener('pointermove', function(e) {
        if (!isDragging) return;
        const rect = pitchWrap.getBoundingClientRect();
        let newX = ((e.clientX - rect.left) / rect.width) * 100;
        let newY = ((e.clientY - rect.top) / rect.height) * 100;

        // Clamp inside pitch boundaries
        newX = Math.max(3, Math.min(97, newX));
        newY = Math.max(3, Math.min(97, newY));

        playerObj.x = Math.round(newX * 10) / 10;
        playerObj.y = Math.round(newY * 10) / 10;

        el.style.left = playerObj.x + '%';
        el.style.top = playerObj.y + '%';
    });

    const endDrag = function(e) {
        if (isDragging) {
            isDragging = false;
            try { el.releasePointerCapture(e.pointerId); } catch(err){}
        }
    };

    el.addEventListener('pointerup', endDrag);
    el.addEventListener('pointercancel', endDrag);
}

// Mode toggle: Move vs Draw
function setMode(mode) {
    currentMode = mode;
    document.getElementById('btnModeMove').classList.toggle('active', mode === 'move');
    document.getElementById('btnModeDraw').classList.toggle('active', mode === 'draw');
    canvas.classList.toggle('draw-mode', mode === 'draw');

    // Pointer events on players
    playersLayer.style.pointerEvents = (mode === 'move') ? 'auto' : 'none';
}

// Toggle Opposition team
function toggleOpposition() {
    showOpposition = !showOpposition;
    document.getElementById('btnToggleOpp').classList.toggle('active', showOpposition);
    renderTokens();
}

// Apply Preset Formation
function applyFormation(name) {
    const coords = formations[name];
    if (!coords) return;

    let homeIdx = 0;
    players.forEach(p => {
        if (p.team === 'home' && coords[homeIdx]) {
            p.role = coords[homeIdx].role;
            p.x = coords[homeIdx].x;
            p.y = coords[homeIdx].y;
            homeIdx++;
        }
    });

    const sel = document.getElementById('tacticFormationSelect');
    if (sel) sel.value = name;

    renderTokens();
}

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
   CANVAS DRAWING TACTICAL ARROWS
â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
let isDrawing = false;
let startX = 0, startY = 0;

function redrawCanvas() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    arrows.forEach(a => {
        drawArrow(a.startX, a.startY, a.endX, a.endY, a.color);
    });
}

function drawArrow(fromx, fromy, tox, toy, color = '#f3b233') {
    const headlen = 12; // length of head in pixels
    const dx = tox - fromx;
    const dy = toy - fromy;
    const angle = Math.atan2(dy, dx);

    ctx.save();
    ctx.strokeStyle = color;
    ctx.fillStyle = color;
    ctx.lineWidth = 3;
    ctx.lineCap = 'round';
    ctx.shadowColor = 'rgba(0,0,0,0.5)';
    ctx.shadowBlur = 6;

    // Draw main line
    ctx.beginPath();
    ctx.moveTo(fromx, fromy);
    ctx.lineTo(tox, toy);
    ctx.stroke();

    // Draw arrow head
    ctx.beginPath();
    ctx.moveTo(tox, toy);
    ctx.lineTo(tox - headlen * Math.cos(angle - Math.PI / 6), toy - headlen * Math.sin(angle - Math.PI / 6));
    ctx.lineTo(tox - headlen * Math.cos(angle + Math.PI / 6), toy - headlen * Math.sin(angle + Math.PI / 6));
    ctx.closePath();
    ctx.fill();

    ctx.restore();
}

canvas.addEventListener('pointerdown', function(e) {
    if (currentMode !== 'draw') return;
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;

    startX = (e.clientX - rect.left) * scaleX;
    startY = (e.clientY - rect.top) * scaleY;
    isDrawing = true;
});

canvas.addEventListener('pointermove', function(e) {
    if (!isDrawing || currentMode !== 'draw') return;
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;
    const curX = (e.clientX - rect.left) * scaleX;
    const curY = (e.clientY - rect.top) * scaleY;

    redrawCanvas();
    drawArrow(startX, startY, curX, curY, '#f3b233');
});

canvas.addEventListener('pointerup', function(e) {
    if (!isDrawing || currentMode !== 'draw') return;
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;
    const endX = (e.clientX - rect.left) * scaleX;
    const endY = (e.clientY - rect.top) * scaleY;

    // Only save if line is not trivial
    const dist = Math.hypot(endX - startX, endY - startY);
    if (dist > 15) {
        arrows.push({ startX, startY, endX, endY, color: '#f3b233' });
    }
    isDrawing = false;
    redrawCanvas();
});

function undoLastArrow() {
    arrows.pop();
    redrawCanvas();
}

function clearArrows() {
    arrows = [];
    redrawCanvas();
}

function resetBoard() {
    document.getElementById('formTacticId').value = '0';
    document.getElementById('tacticTitleInput').value = '';
    document.getElementById('tacticNotesInput').value = '';
    clearArrows();
    applyFormation('4-3-3');
}

/* â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•
   SAVE & LOAD TACTICS
â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â•â• */
function prepareSaveData() {
    const dataObj = {
        players: players,
        arrows: arrows,
        showOpposition: showOpposition
    };
    document.getElementById('formTacticsData').value = JSON.stringify(dataObj);
}

function loadSavedTactic(tactic) {
    try {
        const data = JSON.parse(tactic.tactics_data);
        if (data.players && Array.isArray(data.players)) {
            players = data.players;
        }
        if (data.arrows && Array.isArray(data.arrows)) {
            arrows = data.arrows;
        } else {
            arrows = [];
        }
        showOpposition = !!data.showOpposition;
        document.getElementById('btnToggleOpp').classList.toggle('active', showOpposition);

        document.getElementById('formTacticId').value = tactic.id;
        document.getElementById('tacticTitleInput').value = tactic.title;
        document.getElementById('tacticFormationSelect').value = tactic.formation || '4-3-3';
        document.getElementById('tacticNotesInput').value = tactic.notes || '';

        renderTokens();
        redrawCanvas();

        window.scrollTo({ top: 0, behavior: 'smooth' });
    } catch(err) {
        console.error('Error loading tactic', err);
        alert('Could not parse tactic data.');
    }
}

// Initial Run
renderTokens();
redrawCanvas();
</script>

</body>
</html>
