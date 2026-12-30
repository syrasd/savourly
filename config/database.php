<?php
declare(strict_types=1);

require_once __DIR__ . '/app.php';

/**
 * Get shared PDO database connection.
 * Returns null gracefully if MySQL is not started or schema not imported yet,
 * so the public showcase & local JSON API cache never crash with a fatal error.
 */
function db(): ?PDO
{
    static $attempted = false;
    static $pdo = null;

    if ($attempted) {
        return $pdo;
    }
    $attempted = true;

    $host = env_val('DB_HOST', '127.0.0.1');
    $port = env_val('DB_PORT', '3306');
    $name = env_val('DB_NAME', 'savourly_db');
    $user = env_val('DB_USER', 'root');
    $pass = env_val('DB_PASS', '');

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 4,
    ];

    if (strtolower(env_val('DB_SSL', 'false')) === 'true') {
        $caPath = env_val('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt');
        if ($caPath !== '' && is_file($caPath)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caPath;
        } else {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
        }
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (Throwable $e) {
        error_log('[Savourly DB] Connection unavailable: ' . $e->getMessage());
        $pdo = null;
    }

    return $pdo;
}

function db_connected(): bool
{
    return db() !== null;
}

/**
 * Read a site setting from MySQL with safe fallback default.
 */
function get_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $pdo = db();
        if ($pdo) {
            try {
                $stmt = $pdo->query('SELECT setting_key, setting_value FROM site_settings');
                $rows = $stmt->fetchAll();
                foreach ($rows as $row) {
                    $cache[(string)$row['setting_key']] = (string)$row['setting_value'];
                }
            } catch (Throwable $e) {
                error_log('[Savourly Settings] ' . $e->getMessage());
            }
        }
    }
    return $cache[$key] ?? $default;
}
