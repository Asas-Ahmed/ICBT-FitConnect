<?php
require_once 'config/db.php';

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/css/theme.css">
    <link rel="stylesheet" href="assets/css/index.css">
    <link rel="stylesheet" href="assets/css/loader.css">
    <title>Home | ICBT FitConnect</title>
</head>
<body>
    <?php include('includes/loader.php'); ?>
    <?php include('includes/header.php'); ?>
    <?php include('includes/navbar.php'); ?>

    <main>
    <h1>Welcome to Our Gym System</h1>
    <p>This is the homepage for ICBT FitConnect.</p>
    </main>

    <?php include('includes/footer.php'); ?>

    <script src="assets/js/loader.js"></script>
</body>
</html>