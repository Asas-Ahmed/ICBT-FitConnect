<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration
include('../includes/session-check.php');
checkRole(['trainer']);
?>

<?php include('../includes/header.php'); ?>
    <title>Trainer Dashboard</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main style="padding: 100px 20px 0 20px;">
            <!-- Welcome Section -->
            <h1>Welcome to Our Trainer Dashboard</h1>
            <p>Let's dive into the trainer dashboard!</p>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
    <script src="../assets/js/navbar.js"></script>
    <script src="../assets/js/back-to-top.js"></script>

    <!-- Lenis Smooth Scrolling -->
    <script type="module">
        import Lenis from 'https://unpkg.com/lenis@1.1.13/dist/lenis.mjs';

        const lenis = new Lenis();

        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }

        requestAnimationFrame(raf);
    </script>

    <!-- Force Navbar to be scrolled on page load -->
    <script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelector(".navbar")?.classList.add("scrolled");
        });
    </script>
</body>
</html>