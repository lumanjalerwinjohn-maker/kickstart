<?php
// Database configuration (Supports PostgreSQL via DATABASE_URL/DB_DRIVER, plus MySQL fallback)
require_once __DIR__ . '/pg_compat.php';

$conn = null;
$dbConfigFile = __DIR__ . '/db_config.php';
$dbFileCfg = file_exists($dbConfigFile) ? (array)(require $dbConfigFile) : [];
$databaseUrl = getenv('DATABASE_URL') ?: ($dbFileCfg['database_url'] ?? '');
$dbDriver = strtolower((string)(getenv('DB_DRIVER') ?: ($dbFileCfg['driver'] ?? ($databaseUrl !== '' ? 'pgsql' : 'mysql'))));

if ($dbDriver === 'pgsql' || stripos($databaseUrl, 'postgres') === 0) {
    // PostgreSQL connection via PDO + MySQLi compatibility wrapper
    try {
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
            PDO::ATTR_PERSISTENT => true,
        ]);
        $conn = new PgMysqliCompat($pdo);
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
