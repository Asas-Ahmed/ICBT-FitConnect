<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration
require_once '../config/db.php';

// Include session check and role verification
include('../includes/session-check.php');
checkRole(['member']);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

// Safely assign user_id from session
$user_id = $_SESSION['user_id'];

try {
    // Fetch workouts for the logged-in user
    $stmt = $pdo->prepare("SELECT * FROM workouts WHERE user_id = ? ORDER BY workout_date DESC");
    $stmt->execute([$user_id]);
    $workouts = $stmt->fetchAll();

    // Fetch goals for the logged-in user
    $stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $goals = $stmt->fetchAll();

    // Fetch statistics for the logged-in user
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_workouts,
            SUM(duration) AS total_duration,
            SUM(calories_burned) AS total_calories
        FROM workouts
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    // Log error securely
    error_log("[" . date('Y-m-d H:i:s') . "] PROGRESS ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading progress.");
}
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/member/my-progress.css">
    <title>My Progress | Member</title>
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

            <div class="main-content">
                <h1>Progress Dashboard</h1>
                <p>Track fitness progress including workouts, stats, and goals.</p>

                <section>
                    <h2>📊 Stats Summary</h2>
                    <ul>
                        <li><strong>Total Workouts:</strong> <?= $stats['total_workouts'] ?? 0 ?></li>
                        <li><strong>Total Workout Time:</strong> <?= $stats['total_duration'] ?? 0 ?> minutes</li>
                        <li><strong>Total Calories Burned:</strong> <?= $stats['total_calories'] ?? 0 ?> kcal</li>
                    </ul>
                </section>

                <section>
                    <h2>💪 Workout History</h2>
                    <?php if (!empty($workouts)): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Activity</th>
                                    <th>Duration (min)</th>
                                    <th>Calories Burned</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($workouts as $workout): ?>
                                <tr>
                                    <td data-label="Date"><?= htmlspecialchars($workout['workout_date']) ?></td>
                                    <td data-label="Activity"><?= htmlspecialchars($workout['activity'] ?? 'N/A') ?></td>
                                    <td data-label="Duration"><?= htmlspecialchars($workout['duration']) ?></td>
                                    <td data-label="Calories"><?= htmlspecialchars($workout['calories_burned']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p>No workout records found yet.</p>
                    <?php endif; ?>
                </section>

                <section>
                    <h2>🎯 Fitness Goals</h2>
                    <?php if (!empty($goals)): ?>
                        <ul>
                            <?php foreach ($goals as $goal): ?>
                                <li>
                                    <strong><?= htmlspecialchars($goal['goal_title'] ?? 'Untitled Goal') ?>:</strong>
                                    <?= htmlspecialchars($goal['goal_description']) ?><br>
                                    <em>Target Date:</em> <?= htmlspecialchars($goal['target_date']) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>No fitness goals set.</p>
                    <?php endif; ?>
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
