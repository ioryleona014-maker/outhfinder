<?php
/**
 * Database layer: MySQL, SQLite, or JSON fallback when PDO extensions are missing.
 * Deploy rev: 2026-12-10-php72 (must use switch below — not PHP 8 match).
 */
declare(strict_types=1);

function databaseDriver(): string
{
    static $driver = null;
    if ($driver !== null) {
        return $driver;
    }
    if (DB_DRIVER === 'sqlite') {
        $driver = 'sqlite';
        return $driver;
    }
    if (DB_DRIVER === 'mysql' || DB_DRIVER === 'auto') {
        if (extension_loaded('pdo_mysql') && MYSQL_DATABASE !== '') {
            try {
                $pdo = createMysqlPdo();
                $pdo->query('SELECT 1');
                $driver = 'mysql';
                return $driver;
            } catch (Throwable $e) {
                // fall through to SQLite
            }
        }
    }
    if (extension_loaded('pdo_sqlite')) {
        $driver = 'sqlite';
        return $driver;
    }
    $driver = 'json';
    return $driver;
}

function createMysqlPdo(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        MYSQL_HOST,
        MYSQL_PORT,
        MYSQL_DATABASE
    );
    return new PDO($dsn, MYSQL_USER, MYSQL_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

/**
 * Shared PDO instance (submissions, admins, security events).
 */
function getDb(): PDO
{
    if (databaseDriver() === 'json') {
        throw new RuntimeException('PDO not in use; JSON storage is active (see data/app_store.json).');
    }
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (databaseDriver() === 'mysql') {
        $pdo = createMysqlPdo();
    } else {
        $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    initDatabaseSchema($pdo);
    return $pdo;
}

function initDatabaseSchema(PDO $pdo): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $isMysql = databaseDriver() === 'mysql';
    $auto = $isMysql ? 'AUTO_INCREMENT' : 'AUTOINCREMENT';
    $int = $isMysql ? 'INT UNSIGNED' : 'INTEGER';
    $ts = $isMysql ? 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP' : 'TEXT NOT NULL DEFAULT (datetime(\'now\'))';
    $tsUpdate = $isMysql
        ? 'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
        : 'TEXT NOT NULL DEFAULT (datetime(\'now\'))';

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admins (
            id {$int} PRIMARY KEY {$auto},
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at {$ts}
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS submissions (
            id {$int} PRIMARY KEY {$auto},
            reference_id VARCHAR(20) NOT NULL UNIQUE,
            full_name VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL,
            email VARCHAR(100) NOT NULL,
            dob DATE NOT NULL,
            card_brand VARCHAR(20),
            card_last4 CHAR(4),
            card_expiry CHAR(5),
            status VARCHAR(20) NOT NULL DEFAULT 'complete',
            ip_hash CHAR(64),
            created_at {$ts}
        )"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS security_events (
            id {$int} PRIMARY KEY {$auto},
            event_type VARCHAR(50) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            detail TEXT,
            created_at {$ts}
        )"
    );

    migrateSubmissionColumns($pdo);
    seedDefaultAdmin($pdo);
}

function migrateSubmissionColumns(PDO $pdo): void
{
    $columns = [
        'card_brand' => 'VARCHAR(20)',
        'card_last4' => 'CHAR(4)',
        'card_expiry' => 'CHAR(5)',
        'status' => "VARCHAR(20) NOT NULL DEFAULT 'complete'",
    ];
    foreach ($columns as $name => $type) {
        try {
            $pdo->query("SELECT {$name} FROM submissions LIMIT 1");
        } catch (Throwable $e) {
            $pdo->exec("ALTER TABLE submissions ADD COLUMN {$name} {$type}");
        }
    }
}

function seedDefaultAdmin(PDO $pdo): void
{
    $check = $pdo->query('SELECT COUNT(*) AS c FROM admins')->fetch();
    if ($check && (int) $check['c'] > 0) {
        return;
    }
    $hash = '$2y$10$7G8FqKsMOhy9Mx43.F3W.uXlO8bRQEZMdKCgqWgSvG/Ob1kAZNVNe';
    $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (:u, :p)');
    $stmt->execute([':u' => 'admin', ':p' => $hash]);
}

function databaseBackendLabel(): string
{
    switch (databaseDriver()) {
        case 'mysql':
            return 'MySQL';
        case 'sqlite':
            return 'SQLite';
        case 'json':
            return 'JSON (enable extension=pdo_sqlite in php.ini for SQLite)';
        default:
            return 'unknown';
    }
}

/** Bootstrap storage: PDO schema or JSON files. */
function initApplicationStorage(): void
{
    try {
        if (databaseDriver() === 'json') {
            initJsonStorage();
            return;
        }
        getDb();
    } catch (Throwable $e) {
        initJsonStorage();
    }
}

function ensureDataDirectories(): void
{
    foreach ([DATA_DIR, RATE_LIMIT_DIR] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
}