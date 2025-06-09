<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Destroy all session data
session_unset();
session_destroy();

// Redirect to the login page or homepage
header("Location: ../index.php");
exit;
?>