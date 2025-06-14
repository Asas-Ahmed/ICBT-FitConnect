<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/virtual-training.css">
    <title>Virtual Training | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Virtual Training</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Virtual Training</h1>
                        <p>Welcome to the ICBT FitConnect Virtual Training section! Join our live, instructor-led sessions to enhance your fitness journey.</p>
                    </div>
                </section>

                <!-- Upcoming Sessions -->
                <section class="sessions-list">
                    <h2>Upcoming Live Sessions</h2>
                    <div class="sessions-container">
                        <!-- Session 1 -->
                        <div class="session-card">
                            <strong>HIIT Power Hour</strong><br>
                            <span>Instructor: Coach Anjali</span><br>
                            <span>Date: June 20, 2025</span><br>
                            <span>Time: 6:00 PM - 7:00 PM</span><br>
                            <button class="btn-primary2" id="joinSessionBtn1">Join Session</button>
                        </div>

                        <!-- Session 2 -->
                        <div class="session-card">
                            <strong>Yoga for Flexibility</strong><br>
                            <span>Instructor: Coach Priya</span><br>
                            <span>Date: June 22, 2025</span><br>
                            <span>Time: 8:00 AM - 9:00 AM</span><br>
                            <button class="btn-primary2" id="joinSessionBtn2">Join Session</button>
                        </div>

                        <!-- Session 3 -->
                        <div class="session-card">
                            <strong>Cardio Kickstart</strong><br>
                            <span>Instructor: Coach Max</span><br>
                            <span>Date: June 25, 2025</span><br>
                            <span>Time: 5:00 PM - 6:00 PM</span><br>
                            <button class="btn-primary2" id="joinSessionBtn3">Join Session</button>
                        </div>

                        <!-- Session 4 -->
                        <div class="session-card">
                            <strong>Pilates Fundamentals</strong><br>
                            <span>Instructor: Coach Emma</span><br>
                            <span>Date: June 27, 2025</span><br>
                            <span>Time: 7:00 AM - 8:00 AM</span><br>
                            <button class="btn-primary2" id="joinSessionBtn4">Join Session</button>
                        </div>

                        <!-- Session 5 -->
                        <div class="session-card">
                            <strong>Strength Training for Beginners</strong><br>
                            <span>Instructor: Coach Liam</span><br>
                            <span>Date: June 30, 2025</span><br>
                            <span>Time: 10:00 AM - 11:00 AM</span><br>
                            <button class="btn-primary2" id="joinSessionBtn5">Join Session</button>
                        </div>

                        <!-- Session 6 -->
                        <div class="session-card">
                            <strong>Morning Meditation & Stretch</strong><br>
                            <span>Instructor: Coach Sarah</span><br>
                            <span>Date: July 2, 2025</span><br>
                            <span>Time: 6:30 AM - 7:15 AM</span><br>
                            <button class="btn-primary2" id="joinSessionBtn6">Join Session</button>
                        </div>
                    </div>
                </section>

                <!-- Modal Structure (Hidden by Default) -->
                <div id="sessionModal" class="modal" style="display: none;">
                    <div class="modal-content">
                        <span class="close-btn">&times;</span>
                        <h2>Session Details</h2>
                        <p><strong>Session Name:</strong> <span id="sessionName">HIIT Power Hour</span></p>
                        <p><strong>Instructor:</strong> <span id="sessionInstructor">Coach Anjali</span></p>
                        <p><strong>Date:</strong> <span id="sessionDate">June 20, 2025</span></p>
                        <p><strong>Time:</strong> <span id="sessionTime">6:00 PM - 7:00 PM</span></p>
                        <button class="btn-primary2" id="confirmJoin">Confirm Registration</button>
                    </div>
                </div>

                <!-- How It Works -->
                <section class="how-it-works">
                    <h2>How It Works</h2>
                    <ol>
                        <li><strong>Register for a Session:</strong> Choose a session from the upcoming list and click 'Join Session'.</li>
                        <li><strong>Attend Live:</strong> Participate in the session via our integrated video platform.</li>
                        <li><strong>Engage and Learn:</strong> Interact with the instructor and fellow participants in real-time.</li>
                        <li><strong>Track Progress:</strong> Monitor your performance and improvements over time.</li>
                    </ol>
                </section>

                <!-- Testimonials -->
                <section class="testimonials">
                    <h2>What Our Members Say</h2>
                    <blockquote>
                        <p>"The live sessions are fantastic! I get immediate feedback and feel more connected to the community." – Ravi, Member</p>
                    </blockquote>
                    <blockquote>
                        <p>"I love the flexibility of joining sessions from home. It fits perfectly into my schedule." – Nisha, Member</p>
                    </blockquote>
                </section>

                <!-- Call to Action -->
                <section class="cta">
                    <h2>Ready to Join?</h2>
                    <p>Sign up today and take the first step towards a healthier you!</p>
                    <a href="../auth/register.php" class="btn-accent">Register Now</a>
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
    <script src="../assets/js/virtual-training.js"></script>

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