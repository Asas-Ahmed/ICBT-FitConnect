<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
$currentPage = 'about';
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/about.css">
    <title>About Us | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="main-content">
                <!-- Side Navigation (In-Page Navigation) -->
                <nav class="side-nav" id="sidenav">
                    <ul>
                        <li><a href="#welcome">Welcome</a></li>
                        <li><a href="#mission">Our Mission</a></li>
                        <li><a href="#why-choose-us">Why Choose Us</a></li>
                        <li><a href="#whats-new">What’s New</a></li>
                        <li><a href="#join-us">Join Us</a></li>
                    </ul>
                </nav>

                <!-- Breadcrumb Navigation -->
                <nav aria-label="Breadcrumb Navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../index.php"><i class="fas fa-home"></i>&nbsp;Home</a></li>
                        <li class="breadcrumb-item"><a href="about.php">About Us</a></li> <!-- Current Page -->
                    </ol>
                </nav>

                <!-- Section for Title and Image at the Top -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>About Us</h1>
                    </div>
                </section>

                <section id="about-us-page">
                    <!-- About Us Intro -->
                    <div class="about-section" id="welcome">
                        <h2>Welcome to ICBT Kandy Campus Gym</h2>
                        <p>
                            At ICBT Kandy, we believe that wellness fuels success. Our campus gym is more than just a workout space — 
                            it's a supportive community where students and staff can challenge themselves, grow stronger, and reach their fitness goals together.
                        </p>
                    </div>

                    <!-- Mission Section -->
                    <div class="about-section" id="mission">
                        <h2>Our Mission</h2>
                        <p>
                            To inspire a healthier, more active lifestyle through modern fitness solutions, expert guidance, and 
                            a welcoming environment for everyone on campus.
                        </p>
                    </div>

                    <!-- Why Choose Us Section -->
                    <div class="about-section" id="why-choose-us">
                        <h2>Why Choose Us?</h2>
                        <ul>
                            <li><strong>State-of-the-Art Facilities:</strong> Equipped with modern workout machines and a clean, spacious environment.</li>
                            <li><strong>Certified Trainers:</strong> Our professional team helps create personalized workout plans tailored to your goals.</li>
                            <li><strong>Smart Fitness Experience:</strong> Use our new digital platform to check in, track progress, and book classes — all online.</li>
                            <li><strong>Community Spirit:</strong> Join a positive and motivating fitness community on campus.</li>
                        </ul>
                    </div>

                    <!-- Our New Digital System Section -->
                    <div class="about-section" id="whats-new">
                        <h2>What’s New?</h2>
                        <p>
                            We’ve launched a powerful new Gym Management System to make your fitness journey smoother than ever. 
                            From QR code check-ins to tracking your workouts and reserving classes — everything is now just a few clicks away.
                        </p>
                        <p>
                            Whether you're a beginner or a seasoned athlete, our platform helps you stay on track, stay motivated, and stay strong.
                        </p>
                    </div>

                    <!-- Join Us Section -->
                    <div class="about-section" id="join-us">
                        <h2>Join Us Today!</h2>
                        <p>
                            Become part of the fitness movement at ICBT Kandy. Register through our new system, choose your workout plan, 
                            and get started on your journey to better health and fitness.
                        </p>
                        <p><strong>Your transformation starts here.</strong></p>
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

    <!-- Prevent body scroll when mouse is over sidenav (including scrollbar) -->
    <script>
        const sidenav = document.getElementById('sidenav');

        document.addEventListener('wheel', function (e) {
            if (sidenav && (e.target === sidenav || sidenav.contains(e.target))) {
                const atTop = sidenav.scrollTop === 0;
                const atBottom = sidenav.scrollHeight - sidenav.scrollTop === sidenav.clientHeight;

                if ((e.deltaY < 0 && atTop) || (e.deltaY > 0 && atBottom)) {
                    return; // Let scroll bubble to body
                }

                // Scroll only the sidebar
                sidenav.scrollTop += e.deltaY;
                e.preventDefault();
            }
        }, { passive: false });
    </script>
</body>
</html>