<?php
/**
 * EduCore SMS — PDO database connection
 * Uses prepared statements throughout the application; never interpolate
 * user input directly into SQL.
 */

$DB_HOST = 'localhost';
$DB_NAME = 'educore_sms';
$DB_USER = 'root';
$DB_PASS = '';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Database connection failed. Please verify config/database.php credentials and that MySQL/MariaDB is running.');
}
