<?php
require_once __DIR__ . '/database.php';

// 1. Create users table
$sqlUsers = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    position VARCHAR(50) DEFAULT 'Midfielder',
    preferred_foot VARCHAR(20) DEFAULT 'Right',
    jersey_number INT DEFAULT 10,
    avatar VARCHAR(10) DEFAULT 'M',
    profile_picture VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    age INT DEFAULT NULL,
    last_seen DATETIME DEFAULT NULL,
    xp INT DEFAULT 450,
    streak_days INT DEFAULT 5,
    level_name VARCHAR(60) DEFAULT 'Level 1: First Touches',
    role ENUM('player','coach','admin') DEFAULT 'player',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlUsers);

// Safely ensure new columns exist if table was created previously
$colsToAdd = [
    "profile_picture VARCHAR(255) DEFAULT NULL AFTER avatar",
    "bio TEXT DEFAULT NULL AFTER profile_picture",
    "age INT DEFAULT NULL AFTER bio",
    "height_cm DECIMAL(5,2) DEFAULT NULL AFTER age",
    "weight_kg DECIMAL(5,2) DEFAULT NULL AFTER height_cm",
    "bmi DECIMAL(4,1) DEFAULT NULL AFTER weight_kg",
    "has_medical_condition VARCHAR(10) DEFAULT NULL AFTER bmi",
    "medical_notes TEXT DEFAULT NULL AFTER has_medical_condition",
    "medical_severity VARCHAR(20) DEFAULT NULL AFTER medical_notes",
    "coach_id INT DEFAULT NULL AFTER medical_severity",
    "phone VARCHAR(50) DEFAULT NULL AFTER coach_id",
    "address VARCHAR(255) DEFAULT NULL AFTER phone",
    "last_seen DATETIME DEFAULT NULL AFTER address",
    "role ENUM('player','coach','admin') DEFAULT 'player' AFTER level_name",
    "unlocked_tier VARCHAR(30) NOT NULL DEFAULT 'Easy' AFTER role",
    "oauth_provider VARCHAR(30) DEFAULT NULL AFTER unlocked_tier",
    "oauth_id VARCHAR(100) DEFAULT NULL AFTER oauth_provider"
];
foreach ($colsToAdd as $colDef) {
    $colName = explode(' ', trim($colDef))[0];
    $check = $conn ? $conn->query("SHOW COLUMNS FROM users LIKE '$colName'") : null;
    if ($check && $check->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN $colDef");
    }
}

// Mobile application bearer tokens
$sqlMobileTokens = "CREATE TABLE IF NOT EXISTS mobile_api_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mobile_token_user (user_id),
    INDEX idx_mobile_token_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlMobileTokens);

// Password reset tokens
$sqlPasswordResets = "CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    email VARCHAR(255) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token_hash (token_hash),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlPasswordResets);

// 2. Create lessons table
$sqlLessons = "CREATE TABLE IF NOT EXISTS lessons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    difficulty VARCHAR(30) NOT NULL,
    description TEXT NOT NULL,
    video_id VARCHAR(50) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlLessons);

// Ensure video_id column exists
$checkVid = $conn->query("SHOW COLUMNS FROM lessons LIKE 'video_id'");
if ($checkVid && $checkVid->num_rows == 0) {
    $conn->query("ALTER TABLE lessons ADD COLUMN video_id VARCHAR(50) DEFAULT '' AFTER description");
}

// 3. Create progress table
$sqlProgress = "CREATE TABLE IF NOT EXISTS progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lesson_id INT NOT NULL,
    status VARCHAR(30) DEFAULT 'Completed',
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlProgress);

// 4. Create drills table
$sqlDrills = "CREATE TABLE IF NOT EXISTS drills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    difficulty VARCHAR(30) NOT NULL,
    time_est VARCHAR(30) NOT NULL,
    reps VARCHAR(50) NOT NULL,
    equipment VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    tips TEXT NOT NULL,
    video_id VARCHAR(100) DEFAULT '',
    image_url VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlDrills);

// Ensure video_id column exists in drills table
$checkDrillVid = $conn->query("SHOW COLUMNS FROM drills LIKE 'video_id'");
if ($checkDrillVid && $checkDrillVid->num_rows == 0) {
    $conn->query("ALTER TABLE drills ADD COLUMN video_id VARCHAR(100) DEFAULT '' AFTER tips");
}

// 5. Create coach level requests & assessments table
$sqlRequests = "CREATE TABLE IF NOT EXISTS level_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    requested_level VARCHAR(60) NOT NULL,
    evidence_file VARCHAR(255) DEFAULT NULL,
    evidence_type ENUM('image','video') DEFAULT 'image',
    player_note TEXT DEFAULT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    coach_feedback TEXT DEFAULT NULL,
    reviewed_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlRequests);

// 6. Create tactics table for coach tactics creator
$sqlTactics = "CREATE TABLE IF NOT EXISTS tactics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    formation VARCHAR(50) DEFAULT '4-3-3',
    notes TEXT DEFAULT NULL,
    tactics_data LONGTEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlTactics);

// 6.5. Create messages table for Coach & Player direct chatbox
$sqlMessages = "CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sender (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlMessages);

// (Demo seed messages removed — chat starts clean)

// 6.6. Group Chat tables (Messenger-style group conversations)
$sqlChatGroups = "CREATE TABLE IF NOT EXISTS chat_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    avatar_emoji VARCHAR(20) DEFAULT '⚽',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlChatGroups);

$sqlChatGroupMembers = "CREATE TABLE IF NOT EXISTS chat_group_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_group_user (group_id, user_id),
    INDEX idx_user_groups (user_id),
    INDEX idx_group_members (group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlChatGroupMembers);

$sqlChatGroupMessages = "CREATE TABLE IF NOT EXISTS chat_group_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_group_msg (group_id, id),
    INDEX idx_sender_msg (sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlChatGroupMessages);
// (Demo seed group chats removed — groups are now user-created only)

// 6.7. Notifications table (Coach & Player alerts)
$sqlNotifications = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL DEFAULT 'general',
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255) DEFAULT '',
    related_id INT DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notif_user_read (user_id, is_read),
    INDEX idx_notif_related (type, related_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($sqlNotifications);

// 7. Seed beginner & advanced lessons if empty
$lessonCount = (int)$conn->query("SELECT COUNT(*) as count FROM lessons")->fetch_assoc()['count'];
if ($lessonCount == 0) {
    $lessonsData = [
        [1, "Inside-Foot Passing", "Basics", "Easy", "Master the foundational instep push pass for crisp, accurate distribution to teammates.", "yk5Gku_Ojas?start=28&end=115"],
        [2, "Give-and-Go (One-Two)", "Tutorial", "Easy", "Learn quick one-touch wall passes to slice through compact defensive lines.", "wSy5GvMTVvk?start=20&end=110"],
        [3, "Driven Long Pass", "Training", "Medium", "Technique for striking through the center of the ball with your laces for long-range switches.", "lDtl9gjFvj0?start=45&end=165"],
        [4, "Close Control Dribbling", "Basics", "Easy", "Keep the ball glued to your feet using inside and outside micro-touches in tight spaces.", "naEccnjzLxM?start=25&end=120"],
        [5, "Change of Pace & Acceleration", "Training", "Medium", "Explode into open space by dropping your shoulder and pushing the ball past defenders.", "hZx_ZjzhqBE?start=38&end=150"],
        [6, "Stepovers & Body Feints", "Tutorial", "Medium", "Classic trick moves to unbalance defenders and create immediate shooting lanes.", "y1UJrlWu7J8?start=30&end=140"],
        [7, "Sole Trap & Cushion Control", "Basics", "Easy", "Kill ball momentum dead with the bottom or side of your foot upon receiving passes.", "enYvjqmanY4?start=22&end=110"],
        [8, "Directional First Touch", "Training", "Medium", "Open your body shape and push the ball into positive space with your very first touch.", "J4ELj1nqdHQ?start=35&end=155"],
        [9, "Aerial Chest & Thigh Control", "Tutorial", "Medium", "Cushion dropping balls smoothly out of the air using soft contact points.", "CIVceNlkh4A?start=40&end=165"],
        [10, "Defensive Jockeying & Stance", "Basics", "Easy", "Stay on the balls of your feet, jockey the attacker, and force them onto their weak side.", "a5voToLyoMI?start=35&end=145"],
        [11, "Speed Dribble & Cutback Cross", "Training", "Hard", "Sprint down the flank under pressure and chop back onto your strong foot to deliver a pinpoint cross.", "nvajn6BYJog?start=42&end=170"],
        [12, "Curled Finesse Finishing", "Tutorial", "Hard", "Bend the ball into the far top corner using the inside instep while opening up your hips.", "gcS2Ng71B3o?start=35&end=160"],
        [13, "Tactical Pressing Triggers", "Tactics", "Hard", "Learn when to trigger an aggressive team press when the opponent receives on a closed body shape.", "KMQWMccF83U?start=25&end=180"],
        [14, "Rabona & Elastico Mastery", "Skills", "Very Hard", "Master Ronaldinho's classic outside-to-inside flick and the signature rabona wrapped strike.", "1_D_U-T8b_M?start=32&end=145"],
        [15, "High-Tempo Weak-Foot Long Switches", "Training", "Very Hard", "Strike 40-yard driven diagonal passes using your non-dominant foot with precision spin.", "EW4N16-0obw?start=45&end=175"],
        [16, "1v1 High-Intensity Overload Finishing", "Matchplay", "Very Hard", "Take on two retreating defenders at full sprint and execute a rapid composure finish into the net.", "ENgKv5KvV1o?start=30&end=160"]
    ];

    $lessonStmt = $conn->prepare("INSERT INTO lessons (id, title, category, difficulty, description, video_id) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($lessonsData as $les) {
        $lessonStmt->bind_param("isssss", $les[0], $les[1], $les[2], $les[3], $les[4], $les[5]);
        $lessonStmt->execute();
    }
}

// 8. Seed beginner & advanced drills if empty
$drillCount = (int)$conn->query("SELECT COUNT(*) as count FROM drills")->fetch_assoc()['count'];
if ($drillCount == 0) {
    $drillsData = [
        [
            "Cone Weave",
            "Dribbling",
            "Easy",
            "10 min",
            "5 rounds x 8 cones",
            "5-8 Cones, Size 4 or 5 ball",
            "Weave the ball through a straight line of cones spaced 1 yard apart. Use both inside and outside of your foot with soft, quick touches.",
            "Keep your head up between touches and stay on the balls of your feet. Small touches mean better control!",
            "RSZdIE1ivpo?start=35&end=130",
            "images/drill1.jpg"
        ],
        [
            "Wall Passes (1 & 2 Touch)",
            "Passing",
            "Easy",
            "15 min",
            "50 passes right / 50 left",
            "Rebound wall or bench, 1 ball",
            "Stand 3-5 yards from a brick wall or rebound board. Pass firmly with the inside of your foot and control the return cushion with your opposite foot.",
            "Lock your ankle firmly. Do not let your toes drop or the ball will bounce erratically.",
            "LHSJbFE43Xg?start=25&end=135",
            "images/drill2.jpg"
        ],
        [
            "Toe Taps & Sole Rolls",
            "Ball Control",
            "Easy",
            "8 min",
            "4 sets of 45 seconds",
            "1 football, flat ground",
            "Alternate tapping the top of the stationary ball with the sole of each shoe in a light jogging rhythm. Then roll side to side with the bottom of the foot.",
            "Stay light on your toes. Start at a walking pace until rhythm develops, then pick up speed!",
            "e5RxAJM-oxc?start=18&end=110",
            "images/drill3.jpg"
        ],
        [
            "Juggling Starter (Drop-Kick-Catch)",
            "Ball Control",
            "Medium",
            "12 min",
            "10 rounds of 5 juggles",
            "1 football",
            "Hold ball at chest height, drop it to let it bounce once on the grass, kick it back up with your laces, and catch it. Progress to kicking twice before catching.",
            "Point your toe up slightly and strike the ball dead center with the laces of your boots.",
            "qN3MG0FDydQ?start=20&end=125",
            "images/drill1.jpg"
        ],
        [
            "Figure-8 Slalom",
            "Agility",
            "Medium",
            "12 min",
            "6 rounds per foot",
            "2 cones or water bottles 2m apart",
            "Set two cones 2 meters apart. Dribble in a continuous figure-8 pattern around them, alternating inside and outside cuts.",
            "Lower your center of gravity when changing direction. Bend your knees!",
            "S0STHSOPPSM?start=25&end=120",
            "images/drill2.jpg"
        ],
        [
            "Gate Target Shooting",
            "Shooting",
            "Medium",
            "15 min",
            "20 shots (10 each corner)",
            "Goal or 2 cones as targets, 1 ball",
            "Set up two small target gates in the bottom corners of the net. From 12 yards out, practice striking with your laces or placing with the instep.",
            "Plant your non-kicking foot beside the ball pointing directly at your target. Keep your chest over the ball to prevent skying it.",
            "wCYi3MEmEoQ?start=35&end=150",
            "images/drill3.jpg"
        ],
        [
            "Box-to-Box Shuttle & Volleys",
            "Conditioning & Shooting",
            "Hard",
            "18 min",
            "8 full shuttles x 3 volleys",
            "Full pitch or 35m area, 4 balls",
            "Shuttle sprint between the 18-yard boxes, receive an aerial lofted pass, and hit a direct laces volley into the net before sprinting back.",
            "Keep your eyes locked on the drop of the ball. Point your knee over the ball when striking to keep the volley driven low.",
            "y0CBWGghI64?start=30&end=145",
            "images/drill1.jpg"
        ],
        [
            "3-Cone Reaction Press & Recover",
            "Tactical Agility",
            "Hard",
            "14 min",
            "6 sets of 45s maximum effort",
            "3 colored cones, agility marker",
            "Explosive multi-directional acceleration to close down cone gates on coach audio command, followed by immediate drop-step recovery.",
            "Stay low on the balls of your feet. Decelerate in two chopping steps rather than one heavy stomp.",
            "jJnGQbhbU64?start=20&end=120",
            "images/drill2.jpg"
        ],
        [
            "100-Touch Master Challenge",
            "Freestyle Control",
            "Very Hard",
            "20 min",
            "3 rounds unbroken cycle",
            "1 ball, timer",
            "Perform 20 laces juggles, 20 thigh cushions, 20 head touches, into 40 rapid ground sole taps without dropping or pausing.",
            "Rhythm and soft ankles are key. Relax your shoulders and breathe consistently throughout the cycle.",
            "iNCCr7skVsg?start=25&end=150",
            "images/drill3.jpg"
        ],
        [
            "Blind Turn & Weak-Foot Strike",
            "Advanced Finishing",
            "Very Hard",
            "22 min",
            "15 turns each side",
            "Goal, mannequin/defender, 1 ball",
            "Receive with your back to goal under simulated contact, execute a blind Cruyff turn, and whip an instant weak-foot strike into the side netting.",
            "Disguise your turn with your upper body. Snap your non-dominant foot through the ball without taking an extra preparation touch.",
            "LRSUw7mgqAY?start=35&end=145",
            "images/drill1.jpg"
        ]
    ];

    $drillStmt = $conn->prepare("INSERT INTO drills (name, category, difficulty, time_est, reps, equipment, description, tips, video_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($drillsData as $d) {
        $drillStmt->bind_param("ssssssssss", $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[7], $d[8], $d[9]);
        $drillStmt->execute();
    }
}

// 9. Ensure DIY Equipment Lessons & Drills with exact measurements exist
$diyLessons = [
    [17, "DIY Improvised Gear & At-Home Pitch Setup", "DIY", "Easy", "Master how to build high-grade training gear at home with exact dimensions: 1.0m (3.3ft) bottle weave spacing, 40cm x 40cm chalk agility ladder squares, 3.0m wall rebound targets (60x30cm), and 1.5m backpack mini-goals.", "naEccnjzLxM?start=25&end=120"],
    [18, "DIY Backyard Wall Ball & Cushion Control", "DIY", "Easy", "Use any solid brick or concrete wall as an infinite one-touch rebound partner. Stand exactly 3.0 meters (10ft) back and target a 60cm x 30cm ground zone to master ankle locking and directional trapping.", "LHSJbFE43Xg?start=25&end=135"]
];

foreach ($diyLessons as $dl) {
    $chk = $conn->query("SELECT id FROM lessons WHERE id = {$dl[0]}");
    if ($chk && $chk->num_rows == 0) {
        $stmtDiyL = $conn->prepare("INSERT INTO lessons (id, title, category, difficulty, description, video_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtDiyL->bind_param("isssss", $dl[0], $dl[1], $dl[2], $dl[3], $dl[4], $dl[5]);
        $stmtDiyL->execute();
    }
}

$diyDrills = [
    [
        11,
        "DIY Bottle Slalom & Tight Weave",
        "DIY Training",
        "Easy",
        "10 min",
        "6 sets (3 right, 3 left)",
        "5 Plastic Bottles (Filled 1/3 with sand/water) spaced 1.0m (3.3ft) apart",
        "Align 5 plastic water bottles in a straight line spaced exactly 1.0 meter (3.3 feet / 3 shoe lengths) apart. Total run length is 4.0 meters (13ft). Weave through using inside and outside micro-touches without tipping any bottle over.",
        "Exact Dimension: 1.0m (3.3ft) cone-to-cone gap, total channel = 4.0m. Keep knees flexed and contact the ball every single stride.",
        "RSZdIE1ivpo?start=35&end=130",
        "images/drill1.jpg"
    ],
    [
        12,
        "DIY Chalk Agility Ladder Quick-Feet",
        "DIY Training",
        "Easy",
        "12 min",
        "8 reps: 2-in-the-hole, In-and-Outs, Ickey Shuffle",
        "Chalk, tape, or sticks on ground (40cm x 40cm squares, 3.2m total)",
        "Draw an agility ladder on concrete using chalk or tape sticks on grass. Exact Dimensions: 40 cm (16 inches) wide and 40 cm (16 inches) per rung, 8 rungs total = 3.2 meters (10.5 ft) length. Move through with rapid high-knees and quick foot turnover.",
        "Exact Dimension: 40cm x 40cm (16\" x 16\") per square. Keep your chest up and pump your arms in sync with your feet.",
        "e5RxAJM-oxc?start=18&end=110",
        "images/drill2.jpg"
    ],
    [
        13,
        "DIY Wall Rebound & Cushion First-Touch",
        "DIY Training",
        "Medium",
        "15 min",
        "50 passes right / 50 left",
        "Brick or concrete wall, flat ground (Stand 3.0m back, 60cm x 30cm target)",
        "Stand exactly 3.0 meters (10 feet) back from a flat concrete or brick wall. Mark a 60cm wide x 30cm high chalk box at ground level. Strike firm instep passes and cushion the return with your opposite foot.",
        "Exact Dimensions: Stand 3.0m (10ft) back. Target box: 60cm wide x 30cm high (2ft x 1ft). Lock ankle firmly on impact.",
        "LHSJbFE43Xg?start=25&end=135",
        "images/drill3.jpg"
    ],
    [
        14,
        "DIY Backpack Gate Precision Driving",
        "DIY Training",
        "Medium",
        "14 min",
        "20 driven strikes through gate",
        "2 Backpacks or 2 Water Jugs (1.5m / 5ft Gate width), 1 Ball",
        "Place two backpacks or gallon jugs exactly 1.5 meters (5.0 feet) apart to create an improvised mini-goal. Stand 10 meters (33 feet) away and practice low driven passes through the center without hitting the bags.",
        "Exact Dimensions: 1.5m (5ft) gate opening. Shooting distance: 10m (33ft). Strike through center of ball with laces.",
        "wCYi3MEmEoQ?start=35&end=150",
        "images/drill1.jpg"
    ],
    [
        15,
        "DIY 4-Shoe Turning Box (2m x 2m Square)",
        "DIY Training",
        "Medium",
        "12 min",
        "5 rounds x 60s (Cruyff, Step-over, Cut)",
        "4 Shoes, Stones, or Bottles in a 2.0m x 2.0m square",
        "Place 4 shoes or stones at the corners of a 2.0m x 2.0m (6.5ft x 6.5ft) square box. Dribble toward the center, execute a designated turn (Cruyff, step-over, or pull-back), and explode out toward the opposite corner.",
        "Exact Dimensions: 2.0m x 2.0m (6.5ft x 6.5ft) square. Diagonal: 2.8m. Accelerate sharply on first touch after turning.",
        "S0STHSOPPSM?start=25&end=120",
        "images/drill2.jpg"
    ]
];

foreach ($diyDrills as $dd) {
    $chkD = $conn->query("SELECT id FROM drills WHERE id = {$dd[0]}");
    if ($chkD && $chkD->num_rows == 0) {
        $stmtDiyD = $conn->prepare("INSERT INTO drills (id, name, category, difficulty, time_est, reps, equipment, description, tips, video_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtDiyD->bind_param("issssssssss", $dd[0], $dd[1], $dd[2], $dd[3], $dd[4], $dd[5], $dd[6], $dd[7], $dd[8], $dd[9], $dd[10]);
        $stmtDiyD->execute();
    }
}

// 9. Exact Training Programs: Endurance, Leg Strengthening, Core Strengthening, and Football Roles
$programDrills = [
    // Endurance
    [201, "Aerobic Pitch Tempo Intervals", "Endurance", "Easy", "20 mins", "4 sets x 3 mins run / 90s jog recovery", "2 Cones (20m shuttle) or Pitch Perimeter", "Build your 90-minute match aerobic engine. Run at a steady 65-70% pace for 3 minutes, then recover with a light 90-second jog without stopping.", "Program Target: Keep breathing rhythmic (2 steps in, 2 steps out) and stay relaxed in the shoulders.", "V1s4G0v5K0Q", "images/drill1.jpg"],
    [202, "30-15 Football HIIT Shuttles", "Endurance", "Medium", "18 mins", "2 blocks x 8 reps (30s sprint / 15s walk)", "4 Cones at 20m apart", "High-intensity football conditioning that mirrors match sprints and recovery. Sprint shuttles for 30 seconds at 85-90% effort, walk 15 seconds, with 3 minutes rest between blocks.", "Program Target: Touch the line cleanly with your foot and accelerate out of each 180-degree turn.", "S0STHSOPPSM", "images/drill2.jpg"],
    [203, "Box-to-Box Repeat Sprint Endurance", "Endurance", "Hard", "22 mins", "3 sets x 6 x 40m sprints (20s rest)", "2 Cones at 40m apart", "Train repeated sprint ability for late-match counterattacks and tracking back. Sprint 40m at full speed, rest 20 seconds, and repeat 6 times per set (2 mins between sets).", "Program Target: Maintain upright posture and strong arm drive even on rep 5 and 6.", "yk5Gku_Ojas", "images/drill3.jpg"],

    // Leg Strengthening
    [204, "Footballer Bodyweight Lower-Body Circuit", "Leg Strengthening", "Easy", "15 mins", "3 sets x 12 Split Squats + 15 Glute Bridges + 20 Calf Raises", "Open flat space or mat", "Build foundational quad, glute, and calf strength to protect knees and power every kick. Lower for 3 seconds on each split squat and drive explosively up.", "Program Target: Keep front knee aligned over your second toe; 45s rest between rounds.", "V1s4G0v5K0Q", "images/drill1.jpg"],
    [205, "Explosive Plyometric Leg Power", "Leg Strengthening", "Medium", "18 mins", "4 sets x 8 Broad Jumps + 10 Single-Leg Hop & Stick", "Flat turf or grass (5m space)", "Convert leg strength into explosive first-step acceleration and vertical leap for headers. Jump maximally forward, land softly, and hold single-leg landings for 2 full seconds.", "Program Target: 60s rest between sets. Soft, quiet landings build tendon resilience.", "S0STHSOPPSM", "images/drill2.jpg"],
    [206, "Bulgarian Split Squats & Hamstring Shield", "Leg Strengthening", "Hard", "20 mins", "4 sets x 10 Bulgarian Split Squats/leg + 6 Eccentric Hamstring Lowers", "Bench/Step + Partner or Anchor", "Elite single-leg strength and hamstring injury prevention for high-speed sprinting and long-range shooting.", "Program Target: 90s rest between sets. Keep torso tall and hips square throughout.", "yk5Gku_Ojas", "images/drill3.jpg"],

    // Core Strengthening
    [207, "Match-Ready Core Stability Foundation", "Core Strengthening", "Easy", "12 mins", "3 sets x 40s Plank + 16 Dead Bugs + 30s Side Plank/side", "Exercise mat or grass", "Strengthen deep transverse abdominis and obliques so you stay balanced during shoulder-to-shoulder duels.", "Program Target: Brace your ribs down, squeeze glutes, and avoid sagging your lower back. 30s rest.", "V1s4G0v5K0Q", "images/drill1.jpg"],
    [208, "Rotational Shielding & Anti-Rotation Core", "Core Strengthening", "Medium", "15 mins", "3 sets x 20 Russian Twists + 12 Hollow-Body Rocks + 14 Bird-Dogs", "Football + Mat", "Build rotational power for whipping crosses and shooting while off-balance. Hold a football during Russian twists for controlled resistance.", "Program Target: Rotate from your ribcage, not just your arms. 40s rest between sets.", "S0STHSOPPSM", "images/drill2.jpg"],
    [209, "Explosive V-Ups & Copenhagen Adductor Core", "Core Strengthening", "Hard", "16 mins", "4 sets x 12 V-Ups + 25s Copenhagen Plank/side + 16 Mountain Climbers", "Bench/Low step + Mat", "Target groin/adductors and fast-twitch core fibers essential for rapid cutting and 90-minute match durability.", "Program Target: 45s rest between sets. Keep hips lifted in a straight line on Copenhagen planks.", "yk5Gku_Ojas", "images/drill3.jpg"],

    // Role-Specific Programs
    [210, "GK Set-Position, Low Scoop & Distribution", "Goalkeeper", "Easy", "16 mins", "4 sets x 10 Low Scoops + 10 W-Catch Volleys + 8 Side-Volley Throws", "1 Ball + Wall or Partner", "Exact Goalkeeper Program: Master ready stance on balls of feet, clean W-hand shape behind the ball, and fast accurate counter-attack throws.", "GK Key: Eyes level on contact, elbows tucked, and release within 2 seconds of securing the ball.", "V1s4G0v5K0Q", "images/drill1.jpg"],
    [211, "GK Reaction Saves & Lateral Collapse Dives", "Goalkeeper", "Medium", "20 mins", "4 sets x 6 Left/Right Low Dives + 6 High-Tip Recoveries", "1 Ball + Soft Grass/Turf", "Exact Goalkeeper Program: Sharpen explosive lateral push-off, attacking the ball at a 45-degree forward angle, and rapid recovery for second-phase shots.", "GK Key: Step with the near foot toward the ball first—never dive backwards behind the goal line.", "S0STHSOPPSM", "images/drill2.jpg"],

    [212, "Defender 1v1 Jockeying & Weak-Foot Clearance", "Defender", "Easy", "16 mins", "4 sets x 8 Shadow Jockey Shuffles + 8 Weak-Foot Clearances", "4 Cones + 1 Ball", "Exact Defender Program: Perfect low side-on jockeying posture to delay attackers, force them onto their weak foot, and clear cleanly with both feet.", "Defender Key: Keep 1.5m cushion, stay on your toes, and never cross your feet while backpedaling.", "V1s4G0v5K0Q", "images/drill1.jpg"],
    [213, "Defender Recovery Sprint & Diagonal Switch", "Defender", "Medium", "20 mins", "4 sets x 6 Backpedal-to-Sprint Recoveries + 8 Driven Diagonal Switches", "4 Cones + 1 Ball", "Exact Defender Program: Train defensive line transitions from high press to recovery sprint, followed by composed 25m+ diagonal switches out of pressure.", "Defender Key: Drop hips sharply on the turn and scan over your shoulder every 3 strides.", "S0STHSOPPSM", "images/drill2.jpg"],

    [214, "Midfielder Scan, Half-Turn & 2-Touch Tempo", "Midfielder", "Easy", "16 mins", "4 sets x 12 Wall-Bounce Half-Turns + 12 Split-Line Passes", "Wall/Rebounder + 2 Cones + 1 Ball", "Exact Midfielder Program: Receive under pressure on the half-turn, break defensive lines with crisp 2-touch passing, and dictate match tempo.", "Midfielder Key: Check both shoulders twice before the ball arrives; open hips 45 degrees on touch 1.", "yk5Gku_Ojas", "images/drill3.jpg"],
    [215, "Midfielder Press Trigger & Switch of Play", "Midfielder", "Medium", "20 mins", "4 sets x 8 Curved Press Triggers + 8 Long Driven Switches", "4 Cones + 1 Ball", "Exact Midfielder Program: Combine high-energy pressing sprints that cut off central lanes with accurate long switches to wide teammates.", "Midfielder Key: Curve your press run to block the inside pass, then explode into space after winning it.", "S0STHSOPPSM", "images/drill2.jpg"],

    [216, "Striker Back-to-Goal Turn & Low Corner Finish", "Striker", "Easy", "16 mins", "4 sets x 8 Hold-Up Roll Turns + 8 Low Driven Finishes", "2 Cones (Goal Target) + 1 Ball", "Exact Striker Program: Hold off center-backs with smart body positioning, roll off their shoulder in one touch, and finish low inside the far post.", "Striker Key: Feel the defender's hip with your forearm before rolling the opposite direction.", "V1s4G0v5K0Q", "images/drill1.jpg"],
    [217, "Striker Blind-Side Run & 1-Touch Cutback Finish", "Striker", "Medium", "20 mins", "4 sets x 6 Curved Onside Runs + 6 Cutback 1-Touch Finishes", "4 Cones + Goal Target + 1 Ball", "Exact Striker Program: Time diagonal runs off the defender's blind shoulder, stay onside, and strike clinical 1-touch finishes from cutbacks.", "Striker Key: Hold your run until the passer's head lifts, then sprint into the box at maximum pace.", "yk5Gku_Ojas", "images/drill3.jpg"]
];

foreach ($programDrills as $pd) {
    $chkP = $conn->query("SELECT id FROM drills WHERE id = {$pd[0]}");
    if ($chkP && $chkP->num_rows == 0) {
        $stmtProg = $conn->prepare("INSERT INTO drills (id, name, category, difficulty, time_est, reps, equipment, description, tips, video_id, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtProg->bind_param("issssssssss", $pd[0], $pd[1], $pd[2], $pd[3], $pd[4], $pd[5], $pd[6], $pd[7], $pd[8], $pd[9], $pd[10]);
        $stmtProg->execute();
    }
}

if (!defined('KICKSTART_SKIP_AUTO_SEED')) {
    echo "Database and seed tables configured successfully!\n";
}

