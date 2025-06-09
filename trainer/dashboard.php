<?php
require_once '../config/db.php';
include('../includes/session-check.php');
checkRole(['trainer']);
?>

<?php include('../includes/header.php'); ?>
<title>Trainer Dashboard | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>
    <?php include('../includes/navbar.php'); ?>

    <main>
    <h1>Welcome to Our Trainer Dashboard</h1>
    <p>Let's dive into the trainer dashboard!</p>
    </main>

    <?php include('../includes/footer.php'); ?>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
</body>
</html>