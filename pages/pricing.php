<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
$currentPage = 'pricing';
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/pricing.css">
    <title>Pricing | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="main-content">

                <!-- Breadcrumb Navigation -->
                <nav aria-label="Breadcrumb Navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../index.php"><i class="fas fa-home"></i>&nbsp;Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Pricing</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Pricing</h1>
                        <p>Welcome to the ICBT FitConnect Pricing section! Here you can find information about our membership plans and pricing options.</p>
                    </div>
                </section>

                <!-- Pricing Table Section -->
                <section class="pricing-section">
                    <div class="pricing-container">

                        <!-- Basic Plan -->
                        <div class="pricing-card">
                            <h2>Basic Plan</h2>
                            <p class="price">Rs. 2,000 / Month</p>
                            <ul class="features">
                                <li>✔ Gym Access (Mon-Fri)</li>
                                <li>✔ Basic Workout Plan</li>
                                <li>✔ Manual Check-in</li>
                                <li>✘ Personal Trainer</li>
                                <li>✘ Nutrition Plan</li>
                            </ul>
                            <button class="btn-primary2" disabled title="This is a demo button. No action will be performed.">Join Now</button>
                        </div>

                        <!-- Standard Plan -->
                        <div class="pricing-card highlighted">
                            <h2>Standard Plan</h2>
                            <p class="price">Rs. 3,500 / Month</p>
                            <ul class="features">
                                <li>✔ Full Week Gym Access</li>
                                <li>✔ Personalized Workout Plan</li>
                                <li>✔ QR Code Check-in</li>
                                <li>✔ Group Training Sessions</li>
                                <li>✘ Personal Trainer</li>
                            </ul>
                            <button class="btn-primary2" disabled title="This is a demo button. No action will be performed.">Join Now</button>
                        </div>

                        <!-- Premium Plan -->
                        <div class="pricing-card">
                            <h2>Premium Plan</h2>
                            <p class="price">Rs. 5,000 / Month</p>
                            <ul class="features">
                                <li>✔ 24/7 Gym Access</li>
                                <li>✔ Custom Fitness & Nutrition Plan</li>
                                <li>✔ Dedicated Personal Trainer</li>
                                <li>✔ Advanced Progress Tracking</li>
                                <li>✔ Priority Booking</li>
                            </ul>
                            <button class="btn-primary2" disabled title="This is a demo button. No action will be performed.">Join Now</button>
                        </div>

                    </div>
                </section>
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

        // Prevent any scroll-based logic from removing it
        window.addEventListener('scroll', function(e) {
        document.querySelector(".navbar")?.classList.add("scrolled");
        });
    });
    </script>
</body>
</html>