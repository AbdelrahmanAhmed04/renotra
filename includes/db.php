<?php
/**
 * PDO database connection helper.
 * Uses prepared statements natively and utf8mb4 encoding.
 */

function getDbConnection(): PDO
{
    $configPath = __DIR__ . '/../config/database.php';

    if (!file_exists($configPath)) {
        throw new RuntimeException(
            'Database configuration is missing. Copy config/database.example.php to config/database.php.'
        );
    }

    $config = require $configPath;

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        (int) $config['port'],
        $config['dbname'],
        $config['charset']
    );

    return new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
