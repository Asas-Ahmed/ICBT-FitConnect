<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include PDO config

include('../includes/session-check.php');
checkRole(['member']);

// Initialize $plan safely to avoid warnings
$plan = null;

// Get member_id from URL, or 0 if not provided or invalid
$member_id = isset($_GET['member_id']) ? intval($_GET['member_id']) : 0;

// Initialize trainer name (if you want to show)
$trainer_name = null;

if ($member_id > 0) {
    try {
        // Prepare and execute query to get the active workout plan
        $sql = "SELECT wp.*, t.name AS trainer_name 
                FROM workoutplan wp
                LEFT JOIN trainers t ON wp.trainer_id = t.id
                WHERE wp.member_id = :member_id AND wp.status = 'active'
                ORDER BY wp.created_on DESC
                LIMIT 1";
        
        // Prepare statement using PDO
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':member_id', $member_id, PDO::PARAM_INT);
        $stmt->execute();

        // Fetch result
        $plan = $stmt->fetch();

        if ($plan) {
            $trainer_name = $plan['trainer_name'];
        }

    } catch (PDOException $e) {
        // Log the error message
        error_log("[" . date('Y-m-d H:i:s') . "] DB ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
        
        // Optionally, handle errors gracefully
        die("Sorry, we are experiencing technical issues. Please try again later.");
    }
}
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-workout.css" rel="stylesheet">
    <title>User Workout Plan< | Member</title>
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

            <div class="bg-light-bg font-sans">
                <div class="bg-gray-100">
                    <!-- Header Section -->
                    <header class="bg-blue-900 text-white p-6 shadow slide-in relative overflow-hidden">
                        <div class="absolute inset-0 bg-fixed bg-cover bg-center" style="background-image: url('your-image-url');">
                            <div class="bg-black opacity-50 absolute inset-0"></div>
                        </div>
                        <div class="relative z-10 text-center fade-in-up">
                            <h1 class="text-3xl font-bold">ICBT FitConnect</h1>
                            <p class="text-sm mt-1">Personalized Workout Plan</p>
                        </div>
                    </header>

                    <div class="max-w-4xl mx-auto my-10 bg-white p-8 rounded-lg shadow-lg">

                        <?php if ($member_id <= 0): ?>
                            <div class="text-center text-red-600 font-semibold py-12">
                                <p>No member selected. Please provide a valid member ID.</p>
                            </div>
                        <?php elseif (!$plan): ?>
                            <div class="text-center text-gray-600 py-12">
                                <p class="text-xl font-semibold">No active workout plan found for this member.</p>
                            </div>
                        <?php else: ?>
                            <div class="mb-6 fade-in-up">
                                <h2 class="text-2xl font-semibold text-blue-800"><?= htmlspecialchars($plan['plan_title']) ?></h2>
                                <p class="text-gray-600 mt-1"><strong>Duration:</strong> <?= htmlspecialchars($plan['start_date']) ?> to <?= htmlspecialchars($plan['end_date']) ?></p>
                                <?php if ($trainer_name): ?>
                                    <p class="text-gray-600 mt-1"><strong>Trainer:</strong> <?= htmlspecialchars($trainer_name) ?></p>
                                <?php endif; ?>
                            </div>

                            <?php
                            $details = json_decode($plan['plan_details'], true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($details)):
                            ?>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full text-center border border-gray-200 shadow-sm fade-in-up">
                                        <thead class="bg-blue-600 text-white">
                                            <tr>
                                                <th class="py-3 px-4">Exercise</th>
                                                <th class="py-3 px-4">Sets</th>
                                                <th class="py-3 px-4">Reps</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-gray-700">
                                            <?php foreach ($details as $exercise): ?>
                                                <tr class="border-t animate__animated animate__fadeInUp">
                                                    <td class="py-3 px-4"><?= htmlspecialchars($exercise['exercise'] ?? '-') ?></td>
                                                    <td class="py-3 px-4"><?= htmlspecialchars($exercise['sets'] ?? '-') ?></td>
                                                    <td class="py-3 px-4"><?= htmlspecialchars($exercise['reps'] ?? '-') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <p class="text-red-600 font-medium mt-4">Workout plan format is invalid or not structured as expected.</p>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="mt-10 text-center">
                            <a href="dashboard.php" class="inline-block bg-blue-700 text-white px-6 py-3 rounded hover:bg-blue-800 transform hover:scale-105 transition-all animate__animated animate__pulse">
                                &larr; Back to Dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>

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