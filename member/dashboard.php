<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

include('../includes/session-check.php');
checkRole(['member']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard.css">
    <title>Member Dashboard</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="member_sidenav">
                <!-- Member Dashboard Links -->
                <div class="member-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="my-profile.php">
                        <i class="fas fa-user"></i>
                        <span>My Profile</span>
                    </a>
                    <a href="my-subscription.php">
                        <i class="fas fa-id-card-alt"></i>
                        <span>My Subscription</span>
                    </a>
                    <a href="my-attendance.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>
                    <a href="my-workout.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Workout Plan</span>
                    </a>
                    <a href="my-nutrition.php">
                        <i class="fas fa-apple-alt"></i>
                        <span>Nutrition Plan</span>
                    </a>
                    <a href="my-progress.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Progress</span>
                    </a>
                    <a href="my-bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Bookings</span>
                    </a>
                    <a href="my-rewards.php">
                        <i class="fas fa-gift"></i>
                        <span>Rewards</span>
                    </a>
                    <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>

            <div class="main-content">
                <section>
                    <?php 
                        $userName = htmlspecialchars($_SESSION['user_name']);
                        echo "<h2>Welcome back, $userName!</h2>";
                        echo "<p>Let’s crush those fitness goals together. Stay motivated and keep moving!</p>";
                    ?>

                    <div class="member-dashboard">
                        <!-- QR Code Card -->
                        <div class="qr-card">
                            <i class="fas fa-qrcode fa-3x" style="color: #ffffff;"></i>
                            <h3>My QR Code</h3>
                            <p>Scan this QR at the gym to check in instantly.</p>
                            <a href="my-qr-code.php">View QR</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-dumbbell fa-2x" style="color:#007bff;"></i>
                            <h3>My Workout</h3>
                            <p>Access your personalized workout plans and track progress.</p>
                            <a href="my-workout.php">View Workouts</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-user-check fa-2x" style="color:#28a745;"></i>
                            <h3>Attendance</h3>
                            <p>Check your class attendance and history.</p>
                            <a href="my-attendance.php">View Attendance</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-apple-alt fa-2x" style="color:#e67e22;"></i>
                            <h3>Nutrition</h3>
                            <p>Track your meals and get nutrition tips.</p>
                            <a href="my-nutrition.php">View Nutrition</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-chart-line fa-2x" style="color:#6f42c1;"></i>
                            <h3>Progress</h3>
                            <p>Monitor your fitness progress with charts and stats.</p>
                            <a href="my-progress.php">View Progress</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-credit-card fa-2x" style="color:#17a2b8;"></i>
                            <h3>Subscription</h3>
                            <p>Manage your membership plans and payments.</p>
                            <a href="my-subscription.php">Manage Subscription</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-medal fa-2x" style="color:#ffc107;"></i>
                            <h3>Rewards</h3>
                            <p>Check and redeem your fitness rewards.</p>
                            <a href="my-rewards.php">View Rewards</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-headset fa-2x" style="color:#dc3545;"></i>
                            <h3>Support</h3>
                            <p>Need assistance? Contact our support team.</p>
                            <a href="../pages/contact.php">Get Help</a>
                        </div>
                    </div>
                </section>
            </div>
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

        // Prevent any scroll-based logic from removing it
        window.addEventListener('scroll', function(e) {
        document.querySelector(".navbar")?.classList.add("scrolled");
        });
    });
    </script>

    <!-- Prevent body scroll when mouse is over sidenav (including scrollbar) -->
    <script>
        const sidenav = document.getElementById('member_sidenav');

        document.addEventListener('wheel', function(e) {
            // Check if mouse is over sidenav or its scrollbar
            if (e.target === sidenav || sidenav.contains(e.target)) {
                const atTop = sidenav.scrollTop === 0;
                const atBottom = Math.abs(sidenav.scrollHeight - sidenav.scrollTop - sidenav.clientHeight) < 1;
                if (
                    (e.deltaY < 0 && atTop) ||
                    (e.deltaY > 0 && atBottom)
                ) {
                    // Let the event bubble to allow body scroll
                    return;
                }
                // Prevent body scroll, scroll only sidenav
                sidenav.scrollTop += e.deltaY;
                e.preventDefault();
            }
        }, { passive: false });
    </script>

    <!-- Force reload on back/forward navigation -->
    <script>
        window.addEventListener('pageshow', function(event) {
            if (event.persisted || (window.performance && window.performance.getEntriesByType('navigation')[0].type === 'back_forward')) {
            window.location.reload();
            }
        });
    </script>
</body>
</html>