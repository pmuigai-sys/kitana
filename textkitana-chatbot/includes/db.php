<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/**
 * Returns a shared PDO connection to the Kitana SQLite database.
 */
function kitana_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'sqlite:' . KITANA_DB_PATH;
    $pdo = new PDO($dsn);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('PRAGMA synchronous = NORMAL');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    return $pdo;
}

/**
 * Retrieves a key from the settings table, falling back to $default when not set.
 */
function kitana_get_setting(string $key, ?string $default = null): ?string
{
    $db = kitana_db();
    $stmt = $db->prepare('SELECT value FROM settings WHERE key = :key LIMIT 1');
    $stmt->execute([':key' => $key]);
    $value = $stmt->fetchColumn();

    return $value === false ? $default : (string) $value;
}

/**
 * Stores or updates a value in the settings table.
 */
function kitana_set_setting(string $key, string $value): void
{
    $db = kitana_db();
    $stmt = $db->prepare('INSERT INTO settings (key, value) VALUES (:key, :value)
        ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([
        ':key'   => $key,
        ':value' => $value,
    ]);
}

