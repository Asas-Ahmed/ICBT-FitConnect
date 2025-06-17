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
define('ERROR_LOG_FILE', __DIR__ . '/../logs/error.log');

// Connect to database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    if (!file_exists(dirname(ERROR_LOG_FILE))) {
        mkdir(dirname(ERROR_LOG_FILE), 0755, true);
    }
    error_log("[" . date('Y-m-d H:i:s') . "] DB ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Database connection error. Please try again later.");
}

// Ensure the user is logged in and is a trainer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$trainer_id = $_SESSION['user_id'];

try {
    // Fetch members assigned to this trainer
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, u.phone, u.joined_date
        FROM users u
        INNER JOIN trainer_members tm ON u.id = tm.member_id
        WHERE tm.trainer_id = ?
        ORDER BY u.full_name ASC
    ");
    $stmt->execute([$trainer_id]);
    $assignedMembers = $stmt->fetchAll();

    // You can now use $assignedMembers to display or process the assigned members
    // Example usage (debug only): print_r($assignedMembers);
    
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] ASSIGNED MEMBERS ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Sorry, there was a problem loading your assigned members.");
}
?>
