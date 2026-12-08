<?php
/**
 * Database connection configuration using PDO (PHP 8.3 + MySQL 8.0).
 * Uses native prepared statements and throws exceptions on SQL errors.
 */

$dbHost = '127.0.0.1';
$dbPort = '3306';
$dbName = 'cscu9b3_php';
$dbUser = 'root';
$dbPass = 'root';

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
    exit('Database connection failed. Please check that MySQL is running.');
}
