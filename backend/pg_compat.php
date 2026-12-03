<?php
/**
 * PDO PostgreSQL Compatibility Layer for MySQLi-based codebases.
 * Implements prepare(), bind_param(), execute(), get_result(), fetch_assoc(),
 * fetch_all(), query(), insert_id, affected_rows, num_rows, and SQL translation.
 */

if (!defined('MYSQLI_ASSOC')) {
    define('MYSQLI_ASSOC', 1);
}
if (!defined('MYSQLI_NUM')) {
    define('MYSQLI_NUM', 2);
}
if (!defined('MYSQLI_BOTH')) {
    define('MYSQLI_BOTH', 3);
}

class PgResultCompat {
    /** @var array<int, array<string, mixed>> */
    private array $rows;
    private int $cursor = 0;
    public int $num_rows = 0;

    public function __construct(array $rows) {
        $this->rows = $rows;
        $this->num_rows = count($rows);
    }

    public function fetch_assoc(): ?array {
        if ($this->cursor >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->cursor++];
    }

    public function fetch_row(): ?array {
        $assoc = $this->fetch_assoc();
        return $assoc !== null ? array_values($assoc) : null;
    }

    public function fetch_all(int $mode = MYSQLI_ASSOC): array {
        if ($mode === MYSQLI_NUM) {
            return array_map('array_values', $this->rows);
        }
        return $this->rows;
    }

    public function free(): void {
        $this->rows = [];
        $this->num_rows = 0;
        $this->cursor = 0;
    }
}

class PgStmtCompat {
    private PgMysqliCompat $conn;
    private PDO $pdo;
    private ?PDOStatement $stmt;
    private string $sql;
    /** @var array<int, mixed> */
    private array $params = [];
    public string $error = '';
    public int $affected_rows = 0;
    public int $insert_id = 0;
    private bool $isSelectLike = false;

    public function __construct(PgMysqliCompat $conn, PDO $pdo, ?PDOStatement $stmt, string $sql) {
        $this->conn = $conn;
        $this->pdo = $pdo;
        $this->stmt = $stmt;
        $this->sql = $sql;
        $trimmed = ltrim($sql);
        $this->isSelectLike = (bool)preg_match('/^(SELECT|WITH|SHOW)\b/i', $trimmed)
            || (bool)preg_match('/\bRETURNING\b/i', $trimmed);
    }

    public function bind_param(string $types, mixed &...$vars): bool {
        $this->params = [];
        foreach ($vars as $idx => $v) {
            $typeChar = $types[$idx] ?? 's';
            if ($typeChar === 'i' && $v !== null) {
                $this->params[] = (int)$v;
            } elseif ($typeChar === 'd' && $v !== null) {
                $this->params[] = (float)$v;
            } else {
                $this->params[] = $v;
            }
        }
        return true;
    }

    public function execute(): bool {
        if (!$this->stmt) {
            return false;
        }
        try {
            $ok = $this->stmt->execute($this->params);
            $this->affected_rows = $this->stmt->rowCount();
            $this->conn->affected_rows = $this->affected_rows;

            if ($ok && preg_match('/^\s*INSERT\b/i', $this->sql)) {
                try {
                    $lastId = (int)$this->pdo->lastInsertId();
                    $this->insert_id = $lastId;
                    $this->conn->insert_id = $lastId;
                } catch (Throwable $ignored) {
                    $this->insert_id = 0;
                }
            }
            return $ok;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            $this->conn->error = $this->error;
            return false;
        }
    }

    public function get_result(): PgResultCompat|false {
        if (!$this->stmt) {
            return false;
        }
        try {
            $rows = $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            return new PgResultCompat($rows ?: []);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            $this->conn->error = $this->error;
            return false;
        }
    }

    public function close(): bool {
        $this->stmt = null;
        return true;
    }
}

class PgMysqliCompat {
    private PDO $pdo;
    public ?string $connect_error = null;
    public int $connect_errno = 0;
    public string $error = '';
    public int $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    }

    public function getPdo(): PDO {
        return $this->pdo;
    }

    public function set_charset(string $charset): bool {
        return true;
    }

    public function real_escape_string(string $str): string {
        $quoted = $this->pdo->quote($str);
        return substr($quoted, 1, -1);
    }

    public function escape_string(string $str): string {
        return $this->real_escape_string($str);
    }

    public function prepare(string $sql): PgStmtCompat|false {
        $pgSql = self::translateSql($sql);
        try {
            $stmt = $this->pdo->prepare($pgSql);
            return new PgStmtCompat($this, $this->pdo, $stmt, $pgSql);
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function query(string $sql): PgResultCompat|bool {
        $pgSql = self::translateSql($sql);
        try {
            $trimmed = ltrim($pgSql);
            $isRead = (bool)preg_match('/^(SELECT|WITH)\b/i', $trimmed)
                || (bool)preg_match('/\bRETURNING\b/i', $trimmed);

            if ($isRead) {
                $stmt = $this->pdo->query($pgSql);
                $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                return new PgResultCompat($rows ?: []);
            }

            $affected = $this->pdo->exec($pgSql);
            $this->affected_rows = ($affected !== false) ? (int)$affected : 0;
            if (preg_match('/^\s*INSERT\b/i', $pgSql)) {
                try {
                    $this->insert_id = (int)$this->pdo->lastInsertId();
                } catch (Throwable $ignored) {
                    $this->insert_id = 0;
                }
            }
            return true;
        } catch (Throwable $e) {
            $this->error = $e->getMessage();
            return false;
        }
    }

    public function close(): bool {
        return true;
    }

    public static function translateSql(string $sql): string {
        // Strip backticks used for MySQL identifier quoting
        $sql = str_replace('`', '', $sql);

        // Translate SHOW COLUMNS FROM table LIKE 'col'
        if (preg_match("/^\s*SHOW\s+COLUMNS\s+FROM\s+([a-zA-Z0-9_]+)\s+LIKE\s+'([^']+)'\s*;?\s*$/i", $sql, $m)) {
            $table = strtolower($m[1]);
            $col = strtolower($m[2]);
            return "SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = '{$table}' AND column_name = '{$col}'";
        }

        // Translate INSERT IGNORE INTO ... -> INSERT INTO ... ON CONFLICT DO NOTHING
        if (preg_match('/^\s*INSERT\s+IGNORE\s+INTO\b/i', $sql)) {
            $sql = preg_replace('/^\s*INSERT\s+IGNORE\s+INTO\b/i', 'INSERT INTO', $sql);
            $sql = rtrim($sql, "; \t\n\r") . ' ON CONFLICT DO NOTHING';
        }

        // Translate DATE_SUB(NOW(), INTERVAL N UNIT) -> (NOW() - INTERVAL 'N UNIT')
        $sql = preg_replace_callback(
            '/DATE_SUB\(\s*NOW\(\)\s*,\s*INTERVAL\s+(\d+)\s+([A-Z]+)\s*\)/i',
            static fn(array $m): string => "(NOW() - INTERVAL '{$m[1]} " . strtolower($m[2]) . "')",
            $sql
        );

        // Translate MySQL FIELD(expr, 'a', 'b', ...) -> standard SQL CASE expr WHEN 'a' THEN 1 ... ELSE 999 END
        $sql = preg_replace_callback(
            '/\bFIELD\s*\(\s*([^,()]+)\s*,\s*([^)]+)\)/i',
            static function (array $m): string {
                $expr = trim($m[1]);
                $args = array_map('trim', explode(',', $m[2]));
                $cases = [];
                $i = 1;
                foreach ($args as $arg) {
                    if ($arg !== '') {
                        $cases[] = "WHEN {$arg} THEN {$i}";
                        $i++;
                    }
                }
                return '(CASE ' . $expr . ' ' . implode(' ', $cases) . ' ELSE 999 END)';
            },
            $sql
        );

        // Translate MySQL DDL clauses when CREATE/ALTER statements run
        if (preg_match('/^\s*(CREATE\s+TABLE|ALTER\s+TABLE)\b/i', $sql)) {
            $sql = preg_replace('/\bINT\s+AUTO_INCREMENT\s+PRIMARY\s+KEY\b/i', 'SERIAL PRIMARY KEY', $sql);
            $sql = preg_replace('/\bENUM\s*\([^)]+\)/i', 'VARCHAR(30)', $sql);
            $sql = preg_replace('/\bTINYINT\s*\(\d+\)/i', 'SMALLINT', $sql);
            $sql = preg_replace('/\bLONGTEXT\b/i', 'TEXT', $sql);
            $sql = preg_replace('/\bDATETIME\b/i', 'TIMESTAMP', $sql);
            $sql = preg_replace('/\bON\s+UPDATE\s+CURRENT_TIMESTAMP\b/i', '', $sql);
            $sql = preg_replace('/\bAFTER\s+[a-zA-Z0-9_]+\b/i', '', $sql);
            $sql = preg_replace('/\)\s*ENGINE\s*=.*$/is', ')', $sql);
        }

        return $sql;
    }
}
