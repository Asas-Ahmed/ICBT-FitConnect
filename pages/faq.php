<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/faq.css">
    <title>FAQ | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">FAQ</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>FAQ</h1>
                        <p>Welcome to the ICBT FitConnect FAQ section! Here you can find answers to the most commonly asked questions.</p>
                    </div>
                </section>

                <!-- FAQ Section -->
                <section class="faq-section">
                    <div class="faq-container">
                        <h2>General Questions</h2>

                        <details>
                            <summary><strong>What is FitConnect?</strong></summary>
                            <p>FitConnect is a digital Gym Membership and Fitness Management System developed for ICBT Kandy Campus Gymnasium. It helps manage member data, workout plans, class schedules, and more.</p>
                        </details>

                        <details>
                            <summary><strong>Who can use the system?</strong></summary>
                            <p>All registered students, faculty, and staff of ICBT Kandy Campus who are gym members can use the system.</p>
                        </details>

                        <details>
                            <summary><strong>How do I register for the gym using the system?</strong></summary>
                            <p>You can register by logging into FitConnect with your ICBT credentials and completing the membership form available in the dashboard.</p>
                        </details>

                        <details>
                            <summary><strong>What should I do if I forget my login credentials?</strong></summary>
                            <p>Click on the "Forgot Password" option on the login page. An email will be sent to your registered address to reset your password.</p>
                        </details>

                        <h2>Fitness and Scheduling</h2>

                        <details>
                            <summary><strong>How can I view my workout or fitness plan?</strong></summary>
                            <p>Once logged in, navigate to your profile and click on "My Fitness Plan" to view the workouts assigned by your trainer.</p>
                        </details>

                        <details>
                            <summary><strong>Can I book training sessions online?</strong></summary>
                            <p>Yes. The "Class & Session Booking" feature allows you to reserve slots for personal or group training sessions.</p>
                        </details>

                        <details>
                            <summary><strong>How do I check in at the gym?</strong></summary>
                            <p>You will receive a QR code upon registration. Scan it at the gym’s entrance using the check-in kiosk to mark attendance.</p>
                        </details>

                        <h2>Technical Help</h2>

                        <details>
                            <summary><strong>What should I do if I encounter a bug or error?</strong></summary>
                            <p>Please contact the system administrator or email support@icbtfitconnect.lk with a description and screenshot of the issue.</p>
                        </details>

                        <details>
                            <summary><strong>Is the system accessible on mobile devices?</strong></summary>
                            <p>Yes, FitConnect is mobile-friendly and can be accessed via most smartphones and tablets with internet access.</p>
                        </details>

                        <details>
                            <summary><strong>Are my personal details secure?</strong></summary>
                            <p>Yes, FitConnect follows data privacy best practices and your personal details are securely stored and encrypted.</p>
                        </details>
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

    <script>
    // Force the navbar to be in the scrolled state on page load
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelector(".navbar")?.classList.add("scrolled");

        // Prevent any scroll-based logic from removing it
        window.addEventListener('scroll', function(e) {
        document.querySelector(".navbar")?.classList.add("scrolled");
        });
    });

    // FAQ accordion functionality
    document.querySelectorAll('.faq-section details').forEach((detail) => {
        detail.addEventListener('toggle', () => {
            if (detail.open) {
            document.querySelectorAll('.faq-section details').forEach((otherDetail) => {
                if (otherDetail !== detail) otherDetail.open = false;
            });
            }
        });
    });
    </script>
</body>
</html>