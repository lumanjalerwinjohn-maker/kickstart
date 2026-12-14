<?php
/**
 * Kickstart - Notifications Schema & Delivery Helpers
 */

require_once __DIR__ . '/mailer.php';

function ensureNotificationsSchema($conn): void {
    static $ensured = false;
    if ($ensured || !$conn) {
        return;
    }

    if (is_object($conn) && is_a($conn, 'PgMysqliCompat')) {
        @$conn->query("CREATE TABLE IF NOT EXISTS notifications (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL,
            type VARCHAR(50) NOT NULL DEFAULT 'general',
            title VARCHAR(150) NOT NULL,
            message TEXT NOT NULL,
            link VARCHAR(255) DEFAULT '',
            related_id INTEGER DEFAULT NULL,
            is_read SMALLINT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_notif_user_read ON notifications (user_id, is_read)");
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_notif_related ON notifications (type, related_id)");
    } else {
        @$conn->query("CREATE TABLE IF NOT EXISTS notifications (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    $ensured = true;
}

/**
 * Resolve which coach/admin users should be notified for a player's request.
 * If the player has an assigned coach_id, notify that coach; otherwise notify all coaches/admins.
 *
 * @return array<int, array<string, mixed>>
 */
function getCoachRecipientsForPlayer($conn, array $player): array {
    if (!$conn) {
        return [];
    }

    $assignedCoachId = (int)($player['coach_id'] ?? 0);
    if ($assignedCoachId > 0) {
        $stmt = @$conn->prepare("SELECT id, full_name, username, email, role FROM users WHERE id = ? AND role IN ('coach', 'admin') LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $assignedCoachId);
            $stmt->execute();
            $coach = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($coach) {
                return [$coach];
            }
        }
    }

    $res = @$conn->query("SELECT id, full_name, username, email, role FROM users WHERE role IN ('coach', 'admin') ORDER BY id ASC");
    if ($res) {
        return $res->fetch_all(MYSQLI_ASSOC);
    }
    return [];
}

/**
 * Build the absolute URL to the coach pending requests section if HTTP host is available.
 */
function buildCoachReviewUrl(): string {
    if (empty($_SERVER['HTTP_HOST'])) {
        return '';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $scheme = explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0];
    }
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/frontend/profile.php'));
    $basePath = rtrim($scriptDir, '/');
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath . '/coach.php#pending-requests-section';
}

/**
 * Send in-app (and optional email) notification to coach(es) when a player requests the next level.
 */
function notifyCoachesOfLevelRequest($conn, array $player, int $requestId, string $targetTier, string $playerNote = ''): void {
    if (!$conn) {
        return;
    }

    ensureNotificationsSchema($conn);
    $recipients = getCoachRecipientsForPlayer($conn, $player);
    if (empty($recipients)) {
        return;
    }

    $playerName = trim((string)($player['full_name'] ?? ''));
    $username   = trim((string)($player['username'] ?? 'player'));
    if ($playerName === '') {
        $playerName = $username;
    }

    $title = "Next Level Request: {$targetTier}";
    $message = "{$playerName} (@{$username}) requested to unlock the {$targetTier} tier.";
    $trimmedNote = trim($playerNote);
    if ($trimmedNote !== '') {
        $snippet = function_exists('mb_substr') ? mb_substr($trimmedNote, 0, 120) : substr($trimmedNote, 0, 120);
        if (strlen($trimmedNote) > strlen($snippet)) {
            $snippet .= '...';
        }
        $message .= " Note: \"{$snippet}\"";
    }
    $link = 'coach.php#pending-requests-section';
    $type = 'level_request';
    $relatedId = $requestId > 0 ? $requestId : null;

    $stmtIns = @$conn->prepare("INSERT INTO notifications (user_id, type, title, message, link, related_id) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmtIns) {
        foreach ($recipients as $coach) {
            $coachUserId = (int)($coach['id'] ?? 0);
            if ($coachUserId <= 0) {
                continue;
            }
            $stmtIns->bind_param("issssi", $coachUserId, $type, $title, $message, $link, $relatedId);
            @$stmtIns->execute();
        }
        $stmtIns->close();
    }

    if (function_exists('isSmtpConfigured') && isSmtpConfigured()) {
        $reviewUrl = buildCoachReviewUrl();
        foreach ($recipients as $coach) {
            $coachEmail = trim((string)($coach['email'] ?? ''));
            if ($coachEmail === '' || !filter_var($coachEmail, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $coachName = trim((string)($coach['full_name'] ?? $coach['username'] ?? 'Coach'));
            @sendLevelRequestNotificationEmail(
                $coachEmail,
                $coachName,
                $playerName,
                $username,
                $targetTier,
                $trimmedNote,
                $reviewUrl
            );
        }
    }
}

/**
 * Mark level_request notifications as read when a coach reviews the request.
 */
function markLevelRequestNotificationsRead($conn, int $requestId): void {
    if (!$conn || $requestId <= 0) {
        return;
    }
    ensureNotificationsSchema($conn);
    $stmt = @$conn->prepare("UPDATE notifications SET is_read = 1 WHERE type = 'level_request' AND related_id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $requestId);
        @$stmt->execute();
        $stmt->close();
    }
}
