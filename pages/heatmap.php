<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/heatmap.css">
    <title>Heatmap | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Heatmap</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Heatmap</h1>
                        <p>Welcome to the ICBT FitConnect Heatmap section! Here you can find insights into gym usage patterns and member engagement.</p>
                    </div>
                </section>

                <!-- Analytics Overview Cards -->
                <section class="analytics-overview">
                    <div class="card animated-card">
                        <h3>Daily Check-ins</h3>
                        <p>Track how many members visit the gym each day.</p>
                        <p><strong>Today's Check-ins:</strong> 73</p>
                    </div>
                    <div class="card animated-card">
                        <h3>Peak Hours</h3>
                        <p>Most active time of the day.</p>
                        <p><strong>2:00 PM - 5:00 PM</strong></p>
                    </div>
                    <div class="card animated-card">
                        <h3>Popular Classes</h3>
                        <p>Top attended sessions this week.</p>
                        <ul>
                        <li>HIIT - 35 Members</li>
                        <li>Yoga - 28 Members</li>
                        <li>Strength Training - 25 Members</li>
                        </ul>
                    </div>
                </section>

                <!-- Static Heatmap Placeholder -->
                <section class="heatmap-visual">
                    <h2>Weekly Usage Heatmap</h2>
                    <p>Usage data reflects active hours between 9am and 5pm. Darker blocks represent higher traffic.</p>

                    <table class="heatmap-table">
                        <thead>
                        <tr>
                            <th>Time</th>
                            <th>Mon</th>
                            <th>Tue</th>
                            <th>Wed</th>
                            <th>Thu</th>
                            <th>Fri</th>
                            <th>Sat</th>
                            <th>Sun</th>
                        </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>9am - 12pm</td>
                                <td class="heat-1">23</td>
                                <td class="heat-2">30</td>
                                <td class="heat-3">40</td>
                                <td class="heat-4">45</td>
                                <td class="heat-5">50</td>
                                <td class="heat-6">55</td>
                                <td class="heat-7">48</td>
                            </tr>
                            <tr>
                                <td>2pm - 5pm</td>
                                <td class="heat-r1">65</td>
                                <td class="heat-r2">80</td>
                                <td class="heat-r3">90</td>
                                <td class="heat-r4">100</td>
                                <td class="heat-r5">120</td>
                                <td class="heat-r6">110</td>
                                <td class="heat-r7">105</td>
                            </tr>
                        </tbody>
                    </table>
                </section>

                <!-- Insight Summary -->
                <section class="insight-summary">
                    <h2>Insights Summary</h2>
                    <ul>
                        <li>Most crowded time: <strong>Friday 2pm - 5pm</strong></li>
                        <li>Least used time: <strong>Sunday morning</strong></li>
                        <li>Popular class times coincide with peak hours</li>
                        <li>Opportunity to add new sessions on Tuesday and Thursday mornings</li>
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
    </script>
</body>
</html>