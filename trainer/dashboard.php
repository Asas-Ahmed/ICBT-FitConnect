<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration
include('../includes/session-check.php');
checkRole(['trainer']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard.css">
    <title>Trainer Dashboard</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="trainer_sidenav">
                <!-- Trainer Dashboard Links -->
                <div class="trainer-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="assigned-members.php">
                        <i class="fas fa-users"></i>
                        <span>Assigned Members</span>
                    </a>
                    <a href="create-workout-plans.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Create Workout Plans</span>
                    </a>
                    <a href="attendance-check.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Check Attendance</span>
                    </a>
                    <a href="performance-tracking.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Track Performance</span>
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
                        echo "<h2>Welcome back, Coach $userName!</h2>";
                        echo "<p>Ready to guide your members to greatness? Let's go!</p>";
                    ?>
                    <div class="trainer-dashboard">
                        <div class="card" style="background-color: #f0f8ff; box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2); border: 2px solid #007bff; transform: scale(1.02); transition: transform 0.2s ease-in-out; position: relative; z-index: 10;">
                            <i class="fas fa-clipboard-check fa-2x" style="color:#0056b3; font-size: 2.5em; margin-bottom: 15px;"></i>
                            <h3 style="color: #343a40; font-size: 1.6em; margin-bottom: 10px;">Attendance</h3>
                            <p style="font-size: 0.95em; color: #666; margin-bottom: 20px;">Track and manage member attendance.</p>
                            <a href="../api/attendance-api.php" style="display: inline-block; background-color: #007bff; color: #fff; padding: 12px 25px; border-radius: 5px; text-decoration: none; font-weight: bold; transition: background-color 0.3s ease; font-size: 1.05em;">Manage Attendance</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-users fa-2x" style="color:#007bff;"></i>
                            <h3>Assigned Members</h3>
                            <p>View and manage members assigned to you.</p>
                            <a href="assigned-members.php">View Members</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-dumbbell fa-2x" style="color:#28a745;"></i>
                            <h3>Workout Plans</h3>
                            <p>Create and assign personalized workout routines.</p>
                            <a href="create-workout-plans.php">Create Plans</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-calendar-check fa-2x" style="color:#e67e22;"></i>
                            <h3>Attendance</h3>
                            <p>Monitor attendance of your sessions.</p>
                            <a href="attendance-check.php">Check Attendance</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-chart-line fa-2x" style="color:#6f42c1;"></i>
                            <h3>Performance</h3>
                            <p>Track progress and performance of your members.</p>
                            <a href="performance-tracking.php">Track Performance</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-headset fa-2x" style="color:#dc3545;"></i>
                            <h3>Support</h3>
                            <p>Need help or have questions? Contact admin.</p>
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
        const sidenav = document.getElementById('trainer_sidenav');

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