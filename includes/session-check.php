<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_path', '/'); // Ensure session cookie works across routes
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../auth/login.php");
    exit();
}

function checkRole($allowedRoles = []) {
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        header("Location: ../errors/404.php");
        exit();
    }
}
?>