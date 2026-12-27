<?php

declare(strict_types=1);

/**
 * Returns a shared PDO instance connected to MySQL using .env configuration.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env_get('DB_HOST', '127.0.0.1');
    $port = env_get('DB_PORT', '3306');
    $name = env_get('DB_NAME', '');
    $user = env_get('DB_USER', '');
    $pass = env_get('DB_PASS', '');

    if ($name === '' || $user === '') {
        throw new RuntimeException('Database configuration is missing in .env.');
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name);

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        error_log('[phpblog] Database connection failed: ' . $e->getMessage());
        throw new RuntimeException('Unable to connect to the database. Please check your configuration.');
    }

    return $pdo;
}
