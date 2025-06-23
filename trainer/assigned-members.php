<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database configuration and session check
require_once '../config/db.php';
include('../includes/session-check.php');
checkRole(['trainer']);

// Check if user_id is set in session
if (!isset($_SESSION['user_id'])) {
    die("User  not logged in.");
}

$trainer_id = $_SESSION['user_id'];
$assignedMembers = []; // Initialize the variable

try {
    // Prepare SQL statement to fetch assigned members
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.name AS full_name, u.email, u.phone_number AS phone, u.created_at AS joined_date
        FROM users u
        INNER JOIN trainer_members tm ON u.user_id = tm.member_id
        WHERE tm.trainer_id = ?
        ORDER BY u.name ASC
    ");
    $stmt->execute([$trainer_id]);
    $assignedMembers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] ASSIGNED MEMBERS ERROR: " . $e->getMessage() . " SQLSTATE: " . $e->getCode() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading assigned members: " . $e->getMessage());
}

// Debugging output
var_dump($assignedMembers); // Check the fetched members
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/trainer/assigned-members.css">
    <title>Assigned Members | Trainer</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="trainer_sidenav">
                <!-- Trainer Dashboard Links -->
                <div class="trainer-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="assigned-members.php">
                        <i class="fas fa-users"></i>
                        <span>Assigned Members</span>
                    </a>
                    <a href="create-workout-plans.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Create Workout Plans</span>
                    </a>
                    <a href="attendance-check.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Check Attendance</span>
                    </a>
                    <a href="performance-tracking.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Track Performance</span>
                    </a>
                    <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>

            <div class="main-content">
                <h1>Assigned Members</h1>

                <?php if (!empty($assignedMembers)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Joined Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignedMembers as $member): ?>
                                <tr>
                                    <td><?= htmlspecialchars($member['full_name']) ?></td>
                                    <td><?= htmlspecialchars($member['email']) ?></td>
                                    <td><?= htmlspecialchars($member['phone']) ?></td>
                                    <td><?= htmlspecialchars($member['joined_date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-members">No members assigned yet.</div>
                <?php endif; ?>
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
        const sidenav = document.getElementById('trainer_sidenav');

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

