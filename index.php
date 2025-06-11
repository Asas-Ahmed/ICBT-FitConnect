<?php
session_start(); // Start the session
require_once 'config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
$currentPage = 'home';
?>

<?php include('includes/header.php'); ?>
    <title>Home | ICBT FitConnect</title>
</head>

<body>
    <?php include('includes/loader.php'); ?>
    <div class="page-wrapper">

        <!-- Navbar -->
        <?php include('includes/navbar.php'); ?>

        <!-- Main content -->
        <main>
            <!-- Banner Section -->
            <section class="banner">
                <div class="overlay"></div>
                <div class="banner-content">
                    <h1>Welcome to ICBT FitConnect</h1>
                    <p>Stronger. Fitter. Together with FitConnect.</p>
                    <a href="#services" class="btn-primary">Explore Our Services</a>
                </div>
            </section>

            <!-- Development Links Menu - Remove before production -->
            <div style="padding: 20px; background: #f9f9f9; border: 1px solid #ddd;">
                <h3>Development Links</h3>
                <ul>
                    <li><strong>Admin</strong></li>
                    <ul>
                        <li><a href="admin/dashboard.php">Dashboard</a></li>
                        <li><a href="admin/manage-attendance.php">Manage Attendance</a></li>
                        <li><a href="admin/manage-classes.php">Manage Classes</a></li>
                        <li><a href="admin/manage-members.php">Manage Members</a></li>
                        <li><a href="admin/manage-payments.php">Manage Payments</a></li>
                        <li><a href="admin/manage-store.php">Manage Store</a></li>
                        <li><a href="admin/manage-subscriptions.php">Manage Subscriptions</a></li>
                        <li><a href="admin/manage-trainers.php">Manage Trainers</a></li>
                    </ul>

                    <li><strong>Auth</strong></li>
                    <ul>
                        <li><a href="auth/login.php">Login</a></li>
                        <li><a href="auth/register.php">Register</a></li>
                        <li><a href="auth/forgot-password.php">Forgot Password</a></li>
                        <li><a href="auth/reset-password.php">Reset Password</a></li>
                        <li><a href="auth/logout.php">Logout</a></li>
                    </ul>

                    <li><strong>Member</strong></li>
                    <ul>
                        <li><a href="member/dashboard.php">Dashboard</a></li>
                        <li><a href="member/my-attendance.php">My Attendance</a></li>
                        <li><a href="member/my-bookings.php">My Bookings</a></li>
                        <li><a href="member/my-nutrition.php">My Nutrition</a></li>
                        <li><a href="member/my-profile.php">My Profile</a></li>
                        <li><a href="member/my-progress.php">My Progress</a></li>
                        <li><a href="member/my-rewards.php">My Rewards</a></li>
                        <li><a href="member/my-subscription.php">My Subscription</a></li>
                        <li><a href="member/my-workout.php">My Workout</a></li>
                    </ul>

                    <li><strong>Pages</strong></li>
                    <ul>
                        <li><a href="pages/about.php">About</a></li>
                        <li><a href="pages/community.php">Community</a></li>
                        <li><a href="pages/contact.php">Contact</a></li>
                        <li><a href="pages/faq.php">FAQ</a></li>
                        <li><a href="pages/heatmap.php">Heatmap</a></li>
                        <li><a href="pages/pricing.php">Pricing</a></li>
                        <li><a href="pages/store.php">Store</a></li>
                        <li><a href="pages/video-library.php">Video Library</a></li>
                        <li><a href="pages/virtual-training.php">Virtual Training</a></li>
                    </ul>

                    <li><strong>Trainer</strong></li>
                    <ul>
                        <li><a href="trainer/dashboard.php">Dashboard</a></li>
                        <li><a href="trainer/assigned-members.php">Assigned Members</a></li>
                        <li><a href="trainer/attendance-check.php">Attendance Check</a></li>
                        <li><a href="trainer/create-workout-plans.php">Create Workout Plans</a></li>
                        <li><a href="trainer/performance-tracking.php">Performance Tracking</a></li>
                    </ul>

                    <li><strong>Policies</strong></li>
                    <ul>
                        <li><a href="policies/privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="policies/terms-conditions.php">Terms & Conditions</a></li>
                    </ul>

                    <li><strong>Errors</strong></li>
                    <ul>
                        <li><a href="errors/404.php">404 Page</a></li>
                        <li><a href="errors/500.php">500 Page</a></li>
                        <li><a href="errors/maintenance.php">Maintenance Page</a></li>
                    </ul>
                </ul>
            </div>
        </main>

        <!-- Your footer -->
        <?php include('includes/footer.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="assets/js/loader.js"></script>
    <script src="assets/js/navbar.js"></script>
</body>
</html>