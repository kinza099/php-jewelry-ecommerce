<?php
/**
 * Database Connection (PDO)
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'aurelia_jewelry';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

$dsn = "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    $debug = (getenv('APP_DEBUG') === 'true');
    if ($debug) {
        die('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
    }
    die('<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Atelier Unavailable</title>'
        . '<style>body{font-family:Georgia,serif;background:#faf8f5;color:#141414;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:2rem;text-align:center;}'
        . '.box{max-width:480px;border:1px solid #e2d9cc;padding:2.5rem;background:#fff;}</style></head>'
        . '<body><div class="box"><h1>Aurélia Fine Jewelry</h1>'
        . '<p>Our digital boutique is temporarily unable to connect to the database. Please verify your MySQL configuration in <code>config/database.php</code> and ensure <code>database/schema.sql</code> has been imported.</p>'
        . '</div></body></html>');
}
