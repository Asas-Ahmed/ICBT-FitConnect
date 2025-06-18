<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration
include('../includes/session-check.php');
checkRole(['admin']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard.css">
    <title>Admin Dashboard</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="admin_sidenav">
                <!-- Admin Dashboard Links -->
                <div class="admin-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="manage-members.php">
                        <i class="fas fa-user-friends"></i>
                        <span>Manage Members</span>
                    </a>
                    <a href="manage-trainers.php">
                        <i class="fas fa-user-tie"></i>
                        <span>Manage Trainers</span>
                    </a>
                    <a href="manage-classes.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Manage Classes</span>
                    </a>
                    <a href="manage-attendance.php">
                        <i class="fas fa-clipboard-check"></i>
                        <span>Attendance Records</span>
                    </a>
                    <a href="manage-subscriptions.php">
                        <i class="fas fa-id-card-alt"></i>
                        <span>Subscriptions</span>
                    </a>
                    <a href="manage-payments.php">
                        <i class="fas fa-credit-card"></i>
                        <span>Payments</span>
                    </a>
                    <a href="manage-store.php">
                        <i class="fas fa-store"></i>
                        <span>Store</span>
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
                        $adminName = htmlspecialchars($_SESSION['user_name']);
                        echo "<h2>Welcome back, Admin $adminName!</h2>";
                        echo "<p>Here's a quick overview of what's happening in the gym.</p>";
                    ?>
                    <div class="admin-dashboard">
                        <div class="card" style="background-color: #f0f8ff; box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2); border: 2px solid #007bff; transform: scale(1.02); transition: transform 0.2s ease-in-out; position: relative; z-index: 10;">
                            <i class="fas fa-clipboard-check fa-2x" style="color:#0056b3; font-size: 2.5em; margin-bottom: 15px;"></i>
                            <h3 style="color: #343a40; font-size: 1.6em; margin-bottom: 10px;">Attendance</h3>
                            <p style="font-size: 0.95em; color: #666; margin-bottom: 20px;">Track and manage member attendance.</p>
                            <a href="../api/attendance-api.php" style="display: inline-block; background-color: #007bff; color: #fff; padding: 12px 25px; border-radius: 5px; text-decoration: none; font-weight: bold; transition: background-color 0.3s ease; font-size: 1.05em;">Manage Attendance</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-user-friends fa-2x" style="color:#007bff;"></i>
                            <h3>Members</h3>
                            <p>Manage gym members' profiles and details.</p>
                            <a href="manage-members.php">Manage Members</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-user-tie fa-2x" style="color:#28a745;"></i>
                            <h3>Trainers</h3>
                            <p>Assign roles and manage trainers.</p>
                            <a href="manage-trainers.php">Manage Trainers</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-calendar-alt fa-2x" style="color:#e67e22;"></i>
                            <h3>Classes</h3>
                            <p>Organize and schedule gym classes.</p>
                            <a href="manage-classes.php">Manage Classes</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-id-card-alt fa-2x" style="color:#6f42c1;"></i>
                            <h3>Subscriptions</h3>
                            <p>View and manage subscription plans.</p>
                            <a href="manage-subscriptions.php">View Subscriptions</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-credit-card fa-2x" style="color:#17a2b8;"></i>
                            <h3>Payments</h3>
                            <p>Track and review payment history.</p>
                            <a href="manage-payments.php">View Payments</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-store fa-2x" style="color:#dc3545;"></i>
                            <h3>Store</h3>
                            <p>Manage fitness products and store inventory.</p>
                            <a href="manage-store.php">Manage Store</a>
                        </div>

                        <div class="card">
                            <i class="fas fa-headset fa-2x" style="color:#ffc107;"></i>
                            <h3>Support</h3>
                            <p>Contact support or report an issue.</p>
                            <a href="../pages/contact.php">Get Support</a>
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
        const sidenav = document.getElementById('admin_sidenav');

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