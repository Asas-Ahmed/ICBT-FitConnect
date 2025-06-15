<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/sitemap.css">
    <title>Sitemap | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Sitemap</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Sitemap</h1>
                        <p>Welcome to ICBT FitConnect! Below is the sitemap for easy navigation.</p>
                    </div>
                </section>

                <!-- Sitemap Sections -->
                <section class="sitemap-section">
                    <h2>Main Pages</h2>
                    <ul class="sitemap-links">
                        <li><a href="../index.php">Home</a></li>
                        <li><a href="../pages/about.php">About</a></li>
                        <li><a href="../pages/contact.php">Contact</a></li>
                        <li><a href="../pages/community.php">Community</a></li>
                        <li><a href="../pages/faq.php">FAQ</a></li>
                        <li><a href="../pages/pricing.php">Pricing</a></li>
                        <li><a href="../pages/store.php">Store</a></li>
                        <li><a href="../pages/video-library.php">Video Library</a></li>
                        <li><a href="../pages/virtual-training.php">Virtual Training</a></li>
                        <li><a href="../pages/heatmap.php">Gym Usage Heatmap</a></li>
                    </ul>
                </section>

                <section class="sitemap-section">
                    <h2>Authentication</h2>
                    <ul class="sitemap-links">
                        <li><a href="../auth/login.php">Login</a></li>
                        <li><a href="../auth/register.php">Register</a></li>
                        <li><a href="../auth/forgot-password.php">Forgot Password</a></li>
                        <li><a href="../auth/logout.php">Logout</a></li>
                    </ul>
                </section>

                <section class="sitemap-section">
                    <h2>Member Dashboard</h2>
                    <ul class="sitemap-links">
                        <li><a href="../member/dashboard.php">Dashboard</a></li>
                        <li><a href="../member/my-profile.php">My Profile</a></li>
                        <li><a href="../member/my-subscription.php">My Subscription</a></li>
                        <li><a href="../member/my-workout.php">Workout Plans</a></li>
                        <li><a href="../member/my-attendance.php">Attendance</a></li>
                        <li><a href="../member/my-bookings.php">Bookings</a></li>
                        <li><a href="../member/my-nutrition.php">Nutrition Plans</a></li>
                        <li><a href="../member/my-progress.php">Progress Tracking</a></li>
                        <li><a href="../member/my-rewards.php">Rewards</a></li>
                    </ul>
                </section>

                <section class="sitemap-section">
                    <h2>Trainer Dashboard</h2>
                    <ul class="sitemap-links">
                        <li><a href="../trainer/dashboard.php">Dashboard</a></li>
                        <li><a href="../trainer/assigned-members.php">Assigned Members</a></li>
                        <li><a href="../trainer/create-workout-plans.php">Create Workout Plans</a></li>
                        <li><a href="../trainer/attendance-check.php">Attendance Check</a></li>
                        <li><a href="../trainer/performance-tracking.php">Performance Tracking</a></li>
                    </ul>
                </section>

                <section class="sitemap-section">
                    <h2>Admin Panel</h2>
                    <ul class="sitemap-links">
                        <li><a href="../admin/dashboard.php">Admin Dashboard</a></li>
                        <li><a href="../admin/manage-members.php">Manage Members</a></li>
                        <li><a href="../admin/manage-subscriptions.php">Manage Subscriptions</a></li>
                        <li><a href="../admin/manage-trainers.php">Manage Trainers</a></li>
                        <li><a href="../admin/manage-attendance.php">Manage Attendance</a></li>
                        <li><a href="../admin/manage-classes.php">Manage Classes</a></li>
                        <li><a href="../admin/manage-payments.php">Manage Payments</a></li>
                        <li><a href="../admin/manage-store.php">Manage Store</a></li>
                    </ul>
                </section>

                <section class="sitemap-section">
                    <h2>Policies</h2>
                    <ul class="sitemap-links">
                        <li><a href="../policies/privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="../policies/terms-conditions.php">Terms & Conditions</a></li>
                    </ul>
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

    // Intersection Observer for lazy loading animations
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animationPlayState = 'running';
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.sitemap-section').forEach(section => {
        observer.observe(section);
    });
    </script>
</body>
</html>