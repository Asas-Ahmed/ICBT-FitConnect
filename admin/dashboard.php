<?php
require_once '../config/db.php';
include('../includes/session-check.php');
checkRole(['admin']);
?>

<?php include('../includes/header.php'); ?>
<title>Admin Dashboard | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>
    <?php include('../includes/navbar.php'); ?>

    <main>
    <h1>Welcome to Our Admin Dashboard</h1>
    <p>Let's dive into the admin dashboard!</p>
    </main>

    <?php include('../includes/footer.php'); ?>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
</body>
</html>