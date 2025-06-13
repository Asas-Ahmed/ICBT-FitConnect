<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/errors.css">
    <title>404 Not Found | ICBT FitConnect Gym</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main class="error-page-wrapper">
            <div class="error-container">
                <h1 class="error-code">404</h1>
                <p class="error-message">Looks like you took a wrong turn...<br>This page isn't part of the workout!</p>
                <a href="<?php echo BASE_URL; ?>index.php" class="btn-primary error-btn">Back to Homepage</a>
                <div class="dumbbell-animation">
                    <div class="dumbbell2">
                        <div class="bar2"></div>
                        <div class="plate2 plate-left2"></div>
                        <div class="plate2 plate-right2"></div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Your footer -->
        <?php include('../includes/footer.php'); ?>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
    <script src="../assets/js/navbar.js"></script>
    <script src="../assets/js/back-to-top.js"></script>
    <script src="../assets/js/errors.js"></script>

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
            const navbar = document.querySelector(".navbar");
            if (navbar && !navbar.classList.contains("scrolled")) {
                navbar.classList.add("scrolled");
            }

            // Optional: disable any scroll listener that might remove it
            window.addEventListener("scroll", function (e) {
                // Forcefully keep it
                navbar.classList.add("scrolled");
            });
        });
    </script>
</body>
</html>