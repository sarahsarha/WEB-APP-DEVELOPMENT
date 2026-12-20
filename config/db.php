<?php
/**
 * TEMPORARY database connection (Member 3 local testing).
 * Member 4 owns the real version of this file. Whatever Member 4 writes
 * MUST expose a PDO object called $pdo, because my code uses PDO + prepared statements.
 * If Member 4's file already exists in GitHub, DO NOT commit this one.
 */
$DB_HOST = 'localhost';
$DB_NAME = 'leafora';
$DB_USER = 'root';
$DB_PASS = '';          // XAMPP default is an empty password

try {
    $pdo = new PDO(
        "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements (SQL injection defence)
        ]
    );
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Sorry, the service is temporarily unavailable.');
}
