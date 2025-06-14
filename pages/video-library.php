<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/video-library.css">
    <title>Video Library | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Video Library</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Video Library</h1>
                        <p>Welcome to the ICBT FitConnect Video Library section! Here you can find a collection of workout videos and tutorials.</p>
                    </div>
                </section>

                <!-- Search & Filter -->
                <section class="search-filter">
                    <h2>Find Your Workout</h2>
                    <input
                        type="text"
                        placeholder="Search videos..."
                        class="search-input"
                        aria-label="Search videos"
                    />
                </section>

                <!-- Categories -->
                <section id="categories" class="categories-section">
                    <h2>Categories</h2>
                    <div class="categories-container">
                        <button class="category-btn" type="button">Full Body</button>
                        <button class="category-btn" type="button">Cardio</button>
                        <button class="category-btn" type="button">Strength</button>
                        <button class="category-btn" type="button">Yoga & Stretching</button>
                        <button class="category-btn" type="button">Core Workouts</button>
                    </div>
                </section>

                <!-- Video Grid -->
                <section class="videos-section">
                    <h2>Workout Videos</h2>
                    <div class="video-grid">

                        <article
                            class="video-card"
                            data-title="Beginner Full Body Workout"
                            data-trainer="growingannanas"
                            data-category="Full Body"
                            tabindex="0"
                            >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/cbKkB3POqaY"
                                allowfullscreen
                                title="Beginner Full Body Workout video"
                                ></iframe>
                            </div>
                            <h3>Beginner Full Body Workout</h3>
                            <p>Duration: 28 mins | Trainer: growingannanas</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="HIIT Cardio Blast"
                        data-trainer="The Body Coach TV"
                        data-category="Cardio"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/8ortypveAL0"
                                allowfullscreen
                                title="HIIT Cardio Blast video"
                                ></iframe>
                            </div>
                            <h3>HIIT Cardio Blast</h3>
                            <p>Duration: 20 mins | Trainer: The Body Coach TV by Joe Wicks</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Morning Yoga Flow"
                        data-trainer="Yoga With Adriene"
                        data-category="Yoga & Stretching"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/2IcWJobNDck"
                                allowfullscreen
                                title="Morning Yoga Flow video"
                                ></iframe>
                            </div>
                            <h3>Morning Yoga Flow</h3>
                            <p>Duration: 22 mins | Trainer: Yoga With Adriene</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="No Equipment Home Workout"
                        data-trainer="Rowan Row"
                        data-category="Full Body"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/UIPvIYsjfpo"
                                allowfullscreen
                                title="No Equipment Home Workout video"
                                ></iframe>
                            </div>
                            <h3>No Equipment Home Workout</h3>
                            <p>Duration: 32 mins | Trainer: Rowan Row</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Fat Burning Cardio"
                        data-trainer="Body Project"
                        data-category="Cardio"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/8oQ-WNJoYtM"
                                allowfullscreen
                                title="Fat Burning Cardio video"
                                ></iframe>
                            </div>
                            <h3>Fat Burning Cardio</h3>
                            <p>Duration: 29 mins | Trainer: Body Project</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Stretch & Recovery Routine"
                        data-trainer="Yoga With Adriene"
                        data-category="Yoga & Stretching"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/KrUnq66qn_k"
                                allowfullscreen
                                title="Stretch & Recovery Routine video"
                                ></iframe>
                            </div>
                            <h3>Stretch & Recovery Routine</h3>
                            <p>Duration: 12 mins | Trainer: Yoga With Adriene</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Quick Core Crusher"
                        data-trainer="Bodybuilding.com"
                        data-category="Core Workouts"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/dJlFmxiL11s"
                                allowfullscreen
                                title="Quick Core Crusher video"
                                ></iframe>
                            </div>
                            <h3>Quick Core Crusher</h3>
                            <p>Duration: 10 mins | Trainer: Bodybuilding.com</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Low Impact Cardio"
                        data-trainer="Caroline Girvan"
                        data-category="Cardio"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/ImI63BUUPwU"
                                allowfullscreen
                                title="Low Impact Cardio video"
                                ></iframe>
                            </div>
                            <h3>Low Impact Cardio</h3>
                            <p>Duration: 37 mins | Trainer: Caroline Girvan</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Full Body Stretch"
                        data-trainer="Caroline Girvan"
                        data-category="Yoga & Stretching"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/y87vSUoIMGU"
                                allowfullscreen
                                title="Full Body Stretch video"
                                ></iframe>
                            </div>
                            <h3>Full Body Stretch</h3>
                            <p>Duration: 23 mins | Trainer: Caroline Girvan</p>
                        </article>

                        <article
                        class="video-card"
                        data-title="Strength Training Basics"
                        data-trainer="Jeff Nippard"
                        data-category="Strength"
                        tabindex="0"
                        >
                            <div class="video-wrapper">
                                <iframe
                                src="http://www.youtube.com/embed/TN9i9Ni0Xr4"
                                allowfullscreen
                                title="Strength Training Basics video"
                                ></iframe>
                            </div>
                            <h3>Strength Training Basics</h3>
                            <p>Duration: 22 mins | Trainer: Jeff Nippard</p>
                        </article>
                    </div>
                </section>

                <!-- Tips or Motivation -->
                <section class="tips-section" aria-label="Tips for Best Results">
                    <h2>Tips for Best Results</h2>
                    <ul>
                        <li>Stay consistent – even short workouts daily can help.</li>
                        <li>Choose videos that suit your fitness level.</li>
                        <li>Combine workouts with proper nutrition.</li>
                        <li>Track your progress and set achievable goals.</li>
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
    <script src="../assets/js/video-library.js"></script>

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