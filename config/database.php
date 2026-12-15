<?php

declare(strict_types=1);

$dbHost = getenv('DB_HOST') !== false ? (string) getenv('DB_HOST') : '127.0.0.1';
$dbPort = getenv('DB_PORT') !== false ? (string) getenv('DB_PORT') : '3306';
$dbName = getenv('DB_NAME') !== false ? (string) getenv('DB_NAME') : 'event_management';
$dbUser = getenv('DB_USER') !== false ? (string) getenv('DB_USER') : 'root';
$dbPass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $dbHost,
    $dbPort,
    $dbName
);

return new PDO($dsn, $dbUser, $dbPass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
