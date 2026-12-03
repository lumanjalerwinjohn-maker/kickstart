<?php
/**
 * PostgreSQL Schema Initializer & Admin Seeder
 * Usage (CLI):
 *   set DATABASE_URL=postgres://user:pass@host:5432/dbname
 *   php backend/setup_postgres.php
 */
require_once __DIR__ . '/database.php';

if (!$conn || !($conn instanceof PgMysqliCompat)) {
    echo "PostgreSQL is not active. Set DATABASE_URL or DB_DRIVER=pgsql (with PGHOST, PGPORT, PGDATABASE, PGUSER, PGPASSWORD) and ensure pdo_pgsql is enabled in php.ini.\n";
    exit(1);
}

$schemaPath = __DIR__ . '/schema_postgres.sql';
if (!file_exists($schemaPath)) {
    echo "Missing schema file: {$schemaPath}\n";
    exit(1);
}

$pdo = $conn->getPdo();
$sql = file_get_contents($schemaPath);
$pdo->exec($sql);

// Seed default admin account if not present
$checkAdmin = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
$adminUser = 'admin';
$adminEmail = 'admin@msuzs.edu.ph';
$checkAdmin->bind_param('ss', $adminUser, $adminEmail);
$checkAdmin->execute();
$existing = $checkAdmin->get_result()->fetch_assoc();
$checkAdmin->close();

if (!$existing) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $ins = $conn->prepare(
        "INSERT INTO users (username, email, password, full_name, position, avatar, role, level_name, xp, streak_days, unlocked_tier)
         VALUES (?, ?, ?, 'Academy Administrator', 'Head Administrator', 'A', 'admin', 'Head Administrator', 0, 1, 'Pro')"
    );
    $ins->bind_param('sss', $adminUser, $adminEmail, $hash);
    $ins->execute();
    $ins->close();
    echo "Seeded default admin account (username: admin, password: admin123).\n";
}

echo "PostgreSQL schema initialized successfully!\n";
