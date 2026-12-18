<?php
// Opens the PDO connection used by every page as $pdo.
// Credentials live in db.local.php, which is not committed.

$configFile = getenv('CAMPUSCONNECT_DB_CONFIG') ?: __DIR__ . '/db.local.php';

if (!is_file($configFile)) {
    http_response_code(500);
    exit('Database is not configured. Copy config/db.local.example.php to config/db.local.php and enter your MySQL details.');
}

$db = require $configFile;

$dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['dbname']};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db['username'], $db['password'], $options);
    $pdo->exec("SET time_zone = '+05:30'"); // Match the PHP timezone (Asia/Kolkata).
} catch (PDOException $e) {
    error_log($e->getMessage()); // The details go to the log, never to the visitor.
    http_response_code(500);
    exit('Database connection failed.');
}

unset($db, $dsn, $options, $configFile);
