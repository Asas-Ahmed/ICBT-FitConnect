<?php
require_once 'config/db.php';

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('includes/header.php'); ?>
<title>Home | ICBT FitConnect</title>
</head>

<body>
    <?php include('includes/loader.php'); ?>
    <?php include('includes/navbar.php'); ?>

    <main>
    <h1>Welcome to Our Gym System</h1>
    <p>This is the homepage for ICBT FitConnect.</p>
    </main>

    <?php include('includes/footer.php'); ?>

    <script src="assets/js/loader.js"></script>
</body>
</html>