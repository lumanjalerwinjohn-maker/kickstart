<?php
// Database configuration (Supports PostgreSQL via DATABASE_URL/DB_DRIVER, plus MySQL fallback)
require_once __DIR__ . '/pg_compat.php';

function kickstartEnv(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string)$val;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }
    return $default;
}

$conn = null;
$dbConfigFile = __DIR__ . '/db_config.php';
$isRailwayRuntime = false;
foreach (['RAILWAY_PROJECT_ID', 'RAILWAY_SERVICE_ID', 'RAILWAY_ENVIRONMENT_ID', 'RAILWAY_PUBLIC_DOMAIN'] as $railwayVariable) {
    if (kickstartEnv($railwayVariable) !== '') {
        $isRailwayRuntime = true;
        break;
    }
}
$dbFileCfg = (!$isRailwayRuntime && file_exists($dbConfigFile)) ? (array)(require $dbConfigFile) : [];
$databaseUrl = kickstartEnv('DATABASE_URL') ?: ($isRailwayRuntime ? '' : ($dbFileCfg['database_url'] ?? ''));
$defaultDbDriver = ($databaseUrl !== '' || $isRailwayRuntime) ? 'pgsql' : 'mysql';
$dbDriver = $isRailwayRuntime
    ? 'pgsql'
    : strtolower(kickstartEnv('DB_DRIVER') ?: ($dbFileCfg['driver'] ?? $defaultDbDriver));

function kickstartDatabaseUnavailableMessage(bool $isRailwayRuntime): string
{
    if ($isRailwayRuntime) {
        return 'Database connection is unavailable. In Railway, verify this app service has DATABASE_URL set to the Neon database, then redeploy.';
    }

    return 'Database connection is unavailable. Check the local database settings and ensure the required PHP database extension is enabled.';
}

if ($dbDriver === 'pgsql' || stripos($databaseUrl, 'postgres') === 0) {
    // PostgreSQL connection via PDO + MySQLi compatibility wrapper
    try {
        if ($isRailwayRuntime && $databaseUrl === '' && trim((string)(getenv('PGHOST') ?: '')) === '') {
            throw new RuntimeException('Railway database configuration is missing DATABASE_URL.');
        }

        if ($databaseUrl !== '') {
            $parts = parse_url($databaseUrl);
            $pgHost = $parts['host'] ?? '127.0.0.1';
            $pgPort = (int)($parts['port'] ?? 5432);
            $pgDb   = ltrim((string)($parts['path'] ?? '/kickstart'), '/');
            $pgUser = isset($parts['user']) ? urldecode($parts['user']) : 'postgres';
            $pgPass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
            $sslMode = 'prefer';
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $qParams);
                if (!empty($qParams['sslmode'])) {
                    $sslMode = $qParams['sslmode'];
                }
            }
        } else {
            $pgHost = getenv('PGHOST') ?: '127.0.0.1';
            $pgPort = (int)(getenv('PGPORT') ?: 5432);
            $pgDb   = getenv('PGDATABASE') ?: 'kickstart';
            $pgUser = getenv('PGUSER') ?: 'postgres';
            $pgPass = getenv('PGPASSWORD') ?: '';
            $sslMode = getenv('PGSSLMODE') ?: 'prefer';
        }

        $dsn = "pgsql:host={$pgHost};port={$pgPort};dbname={$pgDb};sslmode={$sslMode}";
        // Support older libpq (e.g. XAMPP) connecting to Neon without SNI
        if (stripos($pgHost, '.neon.tech') !== false) {
            $firstLabel = explode('.', $pgHost)[0] ?? '';
            $endpointId = preg_replace('/-pooler$/i', '', $firstLabel);
            if ($endpointId !== '') {
                $dsn .= ";options=endpoint={$endpointId}";
            }
        }
        $pdo = new PDO($dsn, $pgUser, $pgPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $conn = new PgMysqliCompat($pdo);

        // Auto-initialize PostgreSQL schema & default admin/lessons/drills on first deploy if empty
        $hasUsersTable = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
        if ($hasUsersTable === null || $hasUsersTable === false) {
            $schemaFile = __DIR__ . '/schema_postgres.sql';
            if (file_exists($schemaFile)) {
                $pdo->exec((string)file_get_contents($schemaFile));
            }
            $adminHash = password_hash('admin123', PASSWORD_DEFAULT);
            $admStmt = $pdo->prepare(
                "INSERT INTO users (username, email, password, full_name, position, avatar, role, level_name, xp, streak_days, unlocked_tier)
                 VALUES ('admin', 'admin@msuzs.edu.ph', ?, 'Academy Administrator', 'Head Administrator', 'A', 'admin', 'Head Administrator', 0, 1, 'Pro')
                 ON CONFLICT DO NOTHING"
            );
            $admStmt->execute([$adminHash]);

            if (file_exists(__DIR__ . '/setup_db.php') && !defined('KICKSTART_SKIP_AUTO_SEED')) {
                define('KICKSTART_SKIP_AUTO_SEED', true);
                @include_once __DIR__ . '/setup_db.php';
            }
        }
    } catch (Throwable $e) {
        error_log('PostgreSQL connection failed: ' . $e->getMessage());
        $conn = null;
    }
} else {
    // MySQL connection (Local XAMPP or environment variables)
    $host = getenv('MYSQLHOST') ?: 'localhost';
    $user = getenv('MYSQLUSER') ?: 'root';
    $pass = getenv('MYSQLPASSWORD') ?: '';
    $db   = getenv('MYSQLDATABASE') ?: 'kickstart';

    try {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli($host, $user, $pass, $db);
        if ($conn && $conn->connect_error) {
            $conn = null;
        }
    } catch (Throwable $e) {
        $conn = null;
    }
}
