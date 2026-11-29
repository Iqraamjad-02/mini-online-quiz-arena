<?php
declare(strict_types=1);

// ---- Database settings (XAMPP defaults) ----
const DB_HOST = '127.0.0.1';
const DB_NAME = 'quiz_arena';
const DB_USER = 'root';
const DB_PASS = '';

// Extra seconds allowed after the timer hits zero (network / auto-submit delay)
const GRACE_SECONDS = 30;

date_default_timezone_set('UTC');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<h2>Database connection failed.</h2><p>Start MySQL in XAMPP and import <code>database.sql</code>.</p><pre>'
        . htmlspecialchars($ex->getMessage()) . '</pre>');
}

require __DIR__ . '/includes/functions.php';
