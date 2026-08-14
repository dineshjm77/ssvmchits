<?php
/**
 * SSVM main PDO connection.
 * Hostinger websites must use localhost for the local MySQL socket.
 */

$host = 'localhost';
$dbname = 'u966043993_chitsalem';
$username = 'u966043993_chitsalem';
$password = 'Chitsalem@30';

$dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_PERSISTENT => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $exception) {
    error_log('SSVM database connection failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Database Connection Failed. Please verify the database configuration.');
}
