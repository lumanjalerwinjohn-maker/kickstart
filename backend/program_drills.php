<?php
/**
 * Idempotent seed for Endurance, Leg Strengthening, Core Strengthening,
 * and Position/Role-Specific Football Training Programs (IDs 201-217).
 */
function ensureProgramDrills($conn): void
{
    if (!$conn) return;
    if ($conn instanceof PgMysqliCompat) {
        @$conn->query("ALTER TABLE drills ALTER COLUMN reps TYPE VARCHAR(150)");
    }
    $chk = @$conn->query("SELECT id FROM drills WHERE id = 225 LIMIT 1");
    if ($chk && $chk->num_rows > 0) return;

    $programDrills = [
        // Endurance
        [201, "Aerobic Pitch Tempo Intervals", "Endurance", "Easy", "20 mins", "4 sets x 3 mins run / 90s jog recovery", "2 Cones (20m shuttle) or Pitch Perimeter", "Build your 90-minute match aerobic engine. Run at a steady 65-70% pace for 3 minutes, then recover with a light 90-second jog without stopping.", "Program Target: Keep breathing rhythmic (2 steps in, 2 steps out) and stay relaxed in the shoulders.", "XxKLHd1_oVs", "images/drill1.jpg"],
        [202, "30-15 Football HIIT Shuttles", "Endurance", "Medium", "18 mins", "2 blocks x 8 reps (30s sprint / 15s walk)", "4 Cones at 20m apart", "High-intensity football conditioning that mirrors match sprints and recovery. Sprint shuttles for 30 seconds at 85-90% effort, walk 15 seconds, with 3 minutes rest between blocks.", "Program Target: Touch the line cleanly with your foot and accelerate out of each 180-degree turn.", "XxKLHd1_oVs", "images/drill2.jpg"],
        [203, "Box-to-Box Repeat Sprint Endurance", "Endurance", "Hard", "22 mins", "3 sets x 6 x 40m sprints (20s rest)", "2 Cones at 40m apart", "Train repeated sprint ability for late-match counterattacks and tracking back. Sprint 40m at full speed, rest 20 seconds, and repeat 6 times per set (2 mins between sets).", "Program Target: Maintain upright posture and strong arm drive even on rep 5 and 6.", "XxKLHd1_oVs", "images/drill3.jpg"],

        // Leg Strengthening
        [204, "Footballer Bodyweight Lower-Body Circuit", "Leg Strengthening", "Easy", "15 mins", "3 sets x 12 Split Squats + 15 Glute Bridges", "Open flat space or mat", "Build foundational quad, glute, and calf strength to protect knees and power every kick. Lower for 3 seconds on each split squat and drive explosively up.", "Program Target: Keep front knee aligned over your second toe; 45s rest between rounds.", "HHVF4K2aFTA", "images/drill1.jpg"],
        [205, "Explosive Plyometric Leg Power", "Leg Strengthening", "Medium", "18 mins", "4 sets x 8 Broad Jumps + 10 Hop & Stick", "Flat turf or grass (5m space)", "Convert leg strength into explosive first-step acceleration and vertical leap for headers. Jump maximally forward, land softly, and hold single-leg landings for 2 full seconds.", "Program Target: 60s rest between sets. Soft, quiet landings build tendon resilience.", "HHVF4K2aFTA", "images/drill2.jpg"],
        [206, "Bulgarian Split Squats & Hamstring Shield", "Leg Strengthening", "Hard", "20 mins", "4 sets x 10 Split Squats + 6 Hamstring Lowers", "Bench/Step + Partner or Anchor", "Elite single-leg strength and hamstring injury prevention for high-speed sprinting and long-range shooting.", "Program Target: 90s rest between sets. Keep torso tall and hips square throughout.", "HHVF4K2aFTA", "images/drill3.jpg"],

        // Core Strengthening
        [207, "Match-Ready Core Stability Foundation", "Core Strengthening", "Easy", "12 mins", "3 sets x 40s Plank + 16 Dead Bugs", "Exercise mat or grass", "Strengthen deep transverse abdominis and obliques so you stay balanced during shoulder-to-shoulder duels.", "Program Target: Brace your ribs down, squeeze glutes, and avoid sagging your lower back. 30s rest.", "Jc75w4ksvLg", "images/drill1.jpg"],
        [208, "Rotational Shielding & Anti-Rotation Core", "Core Strengthening", "Medium", "15 mins", "3 sets x 20 Russian Twists + 12 Hollow Rocks", "Football + Mat", "Build rotational power for whipping crosses and shooting while off-balance. Hold a football during Russian twists for controlled resistance.", "Program Target: Rotate from your ribcage, not just your arms. 40s rest between sets.", "Jc75w4ksvLg", "images/drill2.jpg"],
        [209, "Explosive V-Ups & Copenhagen Adductor Core", "Core Strengthening", "Hard", "16 mins", "4 sets x 12 V-Ups + 25s Copenhagen Plank", "Bench/Low step + Mat", "Target groin/adductors and fast-twitch core fibers essential for rapid cutting and 90-minute match durability.", "Program Target: 45s rest between sets. Keep hips lifted in a straight line on Copenhagen planks.", "Jc75w4ksvLg", "images/drill3.jpg"],

        // Role-Specific Programs
        [210, "GK Set-Position, Low Scoop & Distribution", "Goalkeeper", "Easy", "16 mins", "4 sets x 10 Low Scoops + 10 W-Catch Volleys", "1 Ball + Wall or Partner", "Exact Goalkeeper Program: Master ready stance on balls of feet, clean W-hand shape behind the ball, and fast accurate counter-attack throws.", "GK Key: Eyes level on contact, elbows tucked, and release within 2 seconds of securing the ball.", "PY1oJFuM5qU", "images/drill1.jpg"],
        [211, "GK Reaction Saves & Lateral Collapse Dives", "Goalkeeper", "Medium", "20 mins", "4 sets x 6 Low Dives + 6 High-Tip Saves", "1 Ball + Soft Grass/Turf", "Exact Goalkeeper Program: Sharpen explosive lateral push-off, attacking the ball at a 45-degree forward angle, and rapid recovery for second-phase shots.", "GK Key: Step with the near foot toward the ball first—never dive backwards behind the goal line.", "SuCDYA970zk", "images/drill2.jpg"],
        [218, "GK 1v1 Shot-Stopping & Angle Closing", "Goalkeeper", "Hard", "22 mins", "4 sets x 6 1v1 Smothers + 6 Reflex Parries", "2 Cones (Goal) + 1 Ball", "Exact Goalkeeper Program: Sprint out to narrow the shooting angle, drop into a low spread-block barrier, and react cleanly to deflected close-range shots.", "GK Key: Set your feet just before the striker's plant foot lands; keep chest big and hands low-wide.", "TviVDUBTQVU", "images/drill3.jpg"],
        [219, "GK High Claims, Cross Command & Counter Kick", "Goalkeeper", "Very Hard", "24 mins", "4 sets x 8 High Claims + 8 Counter Launches", "1 Ball + Penalty Box Space", "Exact Goalkeeper Program: Command your penalty area on aerial crosses, attack the ball at its highest point with knee protection, and launch instant counterattacks.", "GK Key: Call 'KEEPER!' early and loudly, catch at peak jump height, and scan wide channels on landing.", "HpUskyktYbQ", "images/drill1.jpg"],
        [220, "GK Footwork, Cross-Step & Angle Recovery", "Goalkeeper", "Easy", "15 mins", "4 sets x 8 Side-Shuffles + 8 Cross-Step Saves", "4 Cones + 1 Ball", "Exact Goalkeeper Program: Master rapid lateral shuffles, crossover steps across the goal line, and balanced set-positions before every strike.", "GK Key: Stay light on the balls of your feet and plant both feet still at the moment the striker kicks.", "kdyg5mVHmnc", "images/drill2.jpg"],
        [221, "GK Speed Ladder, Quick-Set & Reflex Saves", "Goalkeeper", "Medium", "18 mins", "4 sets x 6 Ladder Bursts + 6 Reflex Catches", "Cones/Ladder + 1 Ball + Wall", "Exact Goalkeeper Program: Combine explosive footwork speed with split-second close-range reaction saves off wall rebounds or partner volleys.", "GK Key: Keep hands at chest-hip height ready to react up or down without dropping your elbows.", "TviVDUBTQVU", "images/drill3.jpg"],
        [222, "GK Complete Distribution: Roll, Throw & Goal Kick", "Goalkeeper", "Easy", "18 mins", "4 sets x 8 Bowls + 8 Overarm Throws + 6 Kicks", "3 Cones (Target Zones) + 1 Ball", "Exact Goalkeeper Program: Build calm, accurate distribution from the back using underarm rolls, javelin throws, and crisp driven goal kicks.", "GK Key: Scan teammates before securing the ball; follow through smoothly toward your target cone.", "Y_Oll67U9IQ", "images/drill1.jpg"],
        [223, "GK Side-Volley & Counter-Attack Ping", "Goalkeeper", "Medium", "20 mins", "4 sets x 8 Low Side-Volleys + 6 Half-Volleys", "2 Target Cones (30m+) + 1 Ball", "Exact Goalkeeper Program: Turn saves into instant counterattacks with flat, piercing side-volleys and clean half-volleys to wide wingers.", "GK Key: Drop the ball from hip height (never toss it high), turn side-on, and lock your kicking ankle.", "dzQNmyddveI", "images/drill2.jpg"],
        [224, "GK Aerial Crosses, Punching & Box Command", "Goalkeeper", "Hard", "22 mins", "4 sets x 8 In-Swing Claims + 6 Clear Punches", "2 Cones (6-Yard Box) + 1 Ball", "Exact Goalkeeper Program: Attack in-swinging and out-swinging crosses on an upward arc, driving off your inside leg with your outside knee raised for protection.", "GK Key: Commit 100% once you call 'KEEPER!' and punch high and wide outside the penalty box when crowded.", "HpUskyktYbQ", "images/drill3.jpg"],
        [225, "GK Sweeper-Keeper Positioning & Double-Save Chaos", "Goalkeeper", "Very Hard", "24 mins", "4 sets x 5 Through-Ball Sweeps + Double Saves", "4 Cones + 1 Ball + Partner/Wall", "Exact Goalkeeper Program: Read passes behind the high defensive line, clear first-time as a sweeper-keeper, and recover immediately for second-ball saves.", "GK Key: Hold a proactive starting position at the edge of your box and react instantly to body shape cues.", "TviVDUBTQVU", "images/drill1.jpg"],

        [212, "Defender 1v1 Jockeying & Weak-Foot Clearance", "Defender", "Easy", "16 mins", "4 sets x 8 Jockey Shuffles + 8 Clearances", "4 Cones + 1 Ball", "Exact Defender Program: Perfect low side-on jockeying posture to delay attackers, force them onto their weak foot, and clear cleanly with both feet.", "Defender Key: Keep 1.5m cushion, stay on your toes, and never cross your feet while backpedaling.", "V1s4G0v5K0Q", "images/drill1.jpg"],
        [213, "Defender Recovery Sprint & Diagonal Switch", "Defender", "Medium", "20 mins", "4 sets x 6 Recovery Sprints + 8 Switches", "4 Cones + 1 Ball", "Exact Defender Program: Train defensive line transitions from high press to recovery sprint, followed by composed 25m+ diagonal switches out of pressure.", "Defender Key: Drop hips sharply on the turn and scan over your shoulder every 3 strides.", "S0STHSOPPSM", "images/drill2.jpg"],

        [214, "Midfielder Scan, Half-Turn & 2-Touch Tempo", "Midfielder", "Easy", "16 mins", "4 sets x 12 Half-Turns + 12 Split Passes", "Wall/Rebounder + 2 Cones + 1 Ball", "Exact Midfielder Program: Receive under pressure on the half-turn, break defensive lines with crisp 2-touch passing, and dictate match tempo.", "Midfielder Key: Check both shoulders twice before the ball arrives; open hips 45 degrees on touch 1.", "yk5Gku_Ojas", "images/drill3.jpg"],
        [215, "Midfielder Press Trigger & Switch of Play", "Midfielder", "Medium", "20 mins", "4 sets x 8 Press Triggers + 8 Long Switches", "4 Cones + 1 Ball", "Exact Midfielder Program: Combine high-energy pressing sprints that cut off central lanes with accurate long switches to wide teammates.", "Midfielder Key: Curve your press run to block the inside pass, then explode into space after winning it.", "S0STHSOPPSM", "images/drill2.jpg"],

        [216, "Striker Back-to-Goal Turn & Low Corner Finish", "Striker", "Easy", "16 mins", "4 sets x 8 Roll Turns + 8 Low Finishes", "2 Cones (Goal Target) + 1 Ball", "Exact Striker Program: Hold off center-backs with smart body positioning, roll off their shoulder in one touch, and finish low inside the far post.", "Striker Key: Feel the defender's hip with your forearm before rolling the opposite direction.", "V1s4G0v5K0Q", "images/drill1.jpg"],
        [217, "Striker Blind-Side Run & 1-Touch Cutback Finish", "Striker", "Medium", "20 mins", "4 sets x 6 Blind-Side Runs + 6 Cutback Shots", "4 Cones + Goal Target + 1 Ball", "Exact Striker Program: Time diagonal runs off the defender's blind shoulder, stay onside, and strike clinical 1-touch finishes from cutbacks.", "Striker Key: Hold your run until the passer's head lifts, then sprint into the box at maximum pace.", "yk5Gku_Ojas", "images/drill3.jpg"]
    ];

    foreach ($programDrills as $pd) {
        $chkP = @$conn->query("SELECT id FROM drills WHERE id = {$pd[0]} LIMIT 1");
        if ($chkP && $chkP->num_rows == 0) {
            $stmtProg = @$conn->prepare("INSERT INTO drills (id, name, category, difficulty, time_est, reps, equipment, description, tips, video_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmtProg) {
                $stmtProg->bind_param("issssssssss", $pd[0], $pd[1], $pd[2], $pd[3], $pd[4], $pd[5], $pd[6], $pd[7], $pd[8], $pd[9], $pd[10]);
                @$stmtProg->execute();
            }
        } elseif (in_array($pd[2], ['Goalkeeper', 'Endurance', 'Leg Strengthening', 'Core Strengthening'], true)) {
            $stmtUpd = @$conn->prepare("UPDATE drills SET video_id = ? WHERE id = ?");
            if ($stmtUpd) {
                $stmtUpd->bind_param("si", $pd[9], $pd[0]);
                @$stmtUpd->execute();
            }
        }
    }
}

function ensureProgramLessons($conn): void
{
    if (!$conn) return;
    $chk = @$conn->query("SELECT id FROM lessons WHERE id = 109 LIMIT 1");
    if ($chk && $chk->num_rows > 0) return;

    $gkLessons = [
        [101, "Goalkeeper Catching & Set-Position Basics", "Goalkeeper", "Easy", "Learn the balanced goalkeeper ready stance, W-catch, basket catch, and low scoop mechanics with step-by-step video coaching.", "PY1oJFuM5qU"],
        [102, "Goalkeeper Low Diving & Footwork Progression", "Goalkeeper", "Medium", "Master safe low-diving technique from seated to standing saves, pushing off the near foot and securing rebounds cleanly.", "SuCDYA970zk"],
        [103, "Football Stamina & Match Endurance Guide", "Endurance", "Easy", "Follow along with football-specific stamina and aerobic conditioning drills to last all 90 minutes at peak intensity.", "XxKLHd1_oVs"],
        [104, "Leg Strengthening for Speed & Shooting Power", "Leg Strengthening", "Medium", "Footballer lower-body strength and plyometric workout to build explosive sprint acceleration, balance, and shot power.", "HHVF4K2aFTA"],
        [105, "10-Minute Core Strengthening for Footballers", "Core Strengthening", "Easy", "Follow-along core stability and rotational strength routine designed to improve balance, shielding, and injury prevention.", "Jc75w4ksvLg"],
        [106, "Goalkeeper Footwork & Box Positioning Drills", "Goalkeeper", "Easy", "5 essential goalkeeper footwork drills covering side-shuffles, crossover steps, and fast angle adjustments.", "kdyg5mVHmnc"],
        [107, "Goalkeeper Speed & Reaction Reflex Training", "Goalkeeper", "Medium", "Sharpen explosive foot speed, quick-set timing, and close-range shot-stopping reflexes with pro goalkeeper drills.", "TviVDUBTQVU"],
        [108, "Complete Goalkeeper Distribution & Side-Volley", "Goalkeeper", "Medium", "Master accurate underarm bowls, overarm throws, goal kicks, and low counter-attacking side-volleys.", "Y_Oll67U9IQ"],
        [109, "Catching Crosses & High Claims Like a Pro", "Goalkeeper", "Hard", "Learn how to judge ball flight, attack crosses at peak height, protect your space with your knee, and command your box.", "HpUskyktYbQ"],
    ];
    foreach ($gkLessons as $gl) {
        $chkL = @$conn->query("SELECT id FROM lessons WHERE id = {$gl[0]} LIMIT 1");
        if ($chkL && $chkL->num_rows == 0) {
            $stmtL = @$conn->prepare("INSERT INTO lessons (id, title, category, difficulty, description, video_id) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmtL) {
                $stmtL->bind_param("isssss", $gl[0], $gl[1], $gl[2], $gl[3], $gl[4], $gl[5]);
                @$stmtL->execute();
            }
        }
    }
}
