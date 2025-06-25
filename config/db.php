<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Base URL of your project
define('BASE_URL', 'http://localhost/ICBT-FitConnect/');

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'fitconnect_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Error log file
define('ERROR_LOG_FILE', __DIR__ . '/../logs/error.log'); // Save in /logs folder outside /config

try {
    // Create PDO instance
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);

    // Set PDO error mode
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Set default fetch mode
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Disable emulated prepares for better security
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    // Log error securely
    if (!file_exists(dirname(ERROR_LOG_FILE))) {
        mkdir(dirname(ERROR_LOG_FILE), 0755, true);
    }
    error_log("[" . date('Y-m-d H:i:s') . "] DB ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);

    // Show a user-friendly message
    die("Sorry, we are experiencing technical issues. Please try again later.");
}

return $pdo;