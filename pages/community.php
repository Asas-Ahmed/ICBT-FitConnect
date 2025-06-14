<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/community.css">
    <title>Community | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Community</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Community</h1>
                        <p>Welcome to the ICBT FitConnect Community! Connect with fellow fitness enthusiasts, share your journey, and find support.</p>
                    </div>
                </section>

                <!-- Member Spotlight -->
                <section class="member-spotlight section-spaced">
                    <h2>Member Spotlight</h2>
                    <div class="spotlight-grid">
                        <div class="spotlight-card">
                            <h3>Amal Fernando</h3>
                            <p>"Thanks to the personalized training plan, I lost 10kg in 3 months! The community support keeps me motivated."</p>
                        </div>
                        <div class="spotlight-card">
                            <h3>Samantha Perera</h3>
                            <p>"The ICBT gym team and classes are amazing! I’ve built a new fitness routine and made great friends."</p>
                        </div>
                    </div>
                </section>

                <!-- Discussion Board -->
                <section class="discussion-board section-spaced">
                    <h2>Latest Discussions</h2>
                    <ul class="discussion-list">
                        <li>
                            <strong>🏋️ How do you stay motivated during exam weeks?</strong><br>
                            <small>Posted by Kavindu | 4 replies</small>
                        </li>
                        <li>
                            <strong>🥗 Best pre-workout meals for early morning training?</strong><br>
                            <small>Posted by Nimesha | 2 replies</small>
                        </li>
                        <li>
                            <strong>🏃 Challenge: 5K run this weekend!</strong><br>
                            <small>Posted by Admin | 10 participants</small>
                        </li>
                    </ul>
                </section>

                <!-- Upcoming Events -->
                <section class="events-section section-spaced">
                    <h2>Upcoming Events</h2>
                    <div class="event-card">
                        <h3>🏆 ICBT FitChallenge – July 2025</h3>
                        <p>Join the 4-week challenge designed to boost endurance and strength. Participants get certificates and prizes!</p>
                        <p><strong>Starts:</strong> July 1st | <strong>Register by:</strong> June 25th</p>
                    </div>
                </section>

                <!-- Call to Action -->
                <section class="cta-section section-spaced">
                    <h2>Get Involved</h2>
                    <p>Share your progress, tips, and achievements with the community. Ask questions, join group discussions, and motivate others!</p>
                    <button class="cta-button" disabled title="Discussion Forum coming soon!">Join the Discussion Forum</button>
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