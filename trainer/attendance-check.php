<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration
include('../includes/session-check.php');
checkRole(['trainer']);

// PDO database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Enable exception handling
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC); // Fetch as associative arrays
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false); // Disable emulated prepares for security
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

$trainer_id = $_SESSION['user_id'];
$success = $error = '';

// Handle attendance marking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
        if ($booking_id && in_array($status, ['attended', 'absent'])) {
            // Verify trainer is assigned to the class
            $stmt = $pdo->prepare("SELECT cb.booking_id 
                                   FROM classbooking cb 
                                   JOIN classsession c ON cb.class_id = c.class_id 
                                   WHERE cb.booking_id = :booking_id 
                                   AND c.trainer_id = :trainer_id 
                                   AND c.status = 'scheduled' 
                                   AND c.schedule_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
            $stmt->bindParam(':trainer_id', $trainer_id, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                // Update the attendance
                $stmt = $pdo->prepare("UPDATE classbooking SET status = :status WHERE booking_id = :booking_id");
                $stmt->bindParam(':status', $status, PDO::PARAM_STR);
                $stmt->bindParam(':booking_id', $booking_id, PDO::PARAM_INT);
                
                if ($stmt->execute()) {
                    $success = "Attendance marked successfully!";
                    file_put_contents('logs/attendance.log', "[" . date('Y-m-d H:i:s') . "] Trainer {$trainer_id} marked booking {$booking_id} as {$status}\n", FILE_APPEND);
                } else {
                    $error = "Error marking attendance.";
                }
            } else {
                $error = "Invalid booking or class not assigned to you.";
            }
        } else {
            $error = "Invalid booking ID or status.";
        }
    }
}

// Fetch upcoming classes and bookings for the trainer
$stmt = $pdo->prepare("SELECT c.class_id, c.title, c.schedule_time, c.location, 
                              cb.booking_id, cb.member_id, cb.status, u.name
                       FROM classsession c
                       LEFT JOIN classbooking cb ON c.class_id = cb.class_id AND cb.status = 'booked'
                       LEFT JOIN member m ON cb.member_id = m.member_id
                       LEFT JOIN users u ON m.member_id = u.user_id  -- Updated join condition
                       WHERE c.trainer_id = :trainer_id 
                       AND c.status = 'scheduled' 
                       AND c.schedule_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                       ORDER BY c.schedule_time ASC");
$stmt->bindParam(':trainer_id', $trainer_id, PDO::PARAM_INT);
$stmt->execute();
$classes = $stmt->fetchAll();

$pdo = null; // Close PDO connection
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/trainer/attendance-check.css">
    <title>Trainer Attendance | Trainer</title>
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

            <div class="min-h-screen bg-gray-50">
                <!-- Header -->
                <header class="gradient-bg shadow-lg rounded-lg">
                    <div class="container mx-auto px-4 py-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="bg-white bg-opacity-20 p-3 rounded-full">
                                    <i class="fas fa-clipboard-check text-white text-xl"></i>
                                </div>
                                <div>
                                    <h1 class="text-2xl md:text-3xl font-bold text-white">Attendance Management</h1>
                                    <p class="text-blue-100 text-sm">Track and manage class attendance</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-blue-100 text-sm">Welcome back!</p>
                                <p class="text-white font-semibold"><?php echo date('M d, Y'); ?></p>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="container mx-auto px-4 py-8">
                    <!-- Success/Error Messages -->
                    <?php if ($success): ?>
                        <div class="animate-fade-in bg-gradient-to-r from-green-50 to-green-100 border-l-4 border-green-500 rounded-lg p-4 mb-6 shadow-sm">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle text-green-500 text-lg mr-3"></i>
                                <p class="text-green-800 font-medium"><?php echo htmlspecialchars($success); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="animate-fade-in bg-gradient-to-r from-red-50 to-red-100 border-l-4 border-red-500 rounded-lg p-4 mb-6 shadow-sm">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle text-red-500 text-lg mr-3"></i>
                                <p class="text-red-800 font-medium"><?php echo htmlspecialchars($error); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Statistics Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div class="bg-white rounded-xl shadow-lg p-6 card-hover">
                            <div class="flex items-center">
                                <div class="bg-blue-100 p-3 rounded-full">
                                    <i class="fas fa-calendar-alt text-blue-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-gray-600 text-sm">Total Classes</p>
                                    <p class="text-2xl font-bold text-gray-800"><?php echo count($classes); ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-xl shadow-lg p-6 card-hover">
                            <div class="flex items-center">
                                <div class="bg-green-100 p-3 rounded-full">
                                    <i class="fas fa-users text-green-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-gray-600 text-sm">Total Students</p>
                                    <p class="text-2xl font-bold text-gray-800">
                                        <?php 
                                        $total_students = 0;
                                        foreach ($classes as $bookings) {
                                            $total_students += count(array_filter($bookings, function($b) { return !empty($b['booking_id']); }));
                                        }
                                        echo $total_students;
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="bg-white rounded-xl shadow-lg p-6 card-hover">
                            <div class="flex items-center">
                                <div class="bg-purple-100 p-3 rounded-full">
                                    <i class="fas fa-clock text-purple-600 text-xl"></i>
                                </div>
                                <div class="ml-4">
                                    <p class="text-gray-600 text-sm">Next Class</p>
                                    <p class="text-sm font-semibold text-gray-800">
                                        <?php 
                                        if (!empty($classes)) {
                                            $next_class = reset($classes)[0];
                                            echo date('H:i', strtotime($next_class['schedule_time']));
                                        } else {
                                            echo 'No classes';
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Attendance Management -->
                    <?php if (empty($classes)): ?>
                        <div class="bg-white rounded-xl shadow-lg p-12 text-center">
                            <div class="bg-gray-100 w-24 h-24 rounded-full flex items-center justify-center mx-auto mb-6">
                                <i class="fas fa-calendar-times text-gray-400 text-3xl"></i>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">No Upcoming Classes</h3>
                            <p class="text-gray-600 mb-6">You don't have any scheduled classes to manage at the moment.</p>
                            <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-blue-600 text-white font-medium rounded-lg hover:bg-blue-700 transition-colors">
                                <i class="fas fa-arrow-left mr-2"></i>
                                Back to Dashboard
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="space-y-6">
                            <?php foreach ($classes as $class_id => $bookings): ?>
                                <?php $class = $bookings[0]; // First row contains class details ?>
                                <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover animate-fade-in">
                                    <!-- Class Header -->
                                    <div class="bg-gradient-to-r from-blue-500 to-purple-600 px-6 py-4">
                                        <div class="flex flex-col md:flex-row md:items-center justify-between">
                                            <div>
                                                <h2 class="text-xl font-bold text-white mb-2"><?php echo htmlspecialchars($class['title']); ?></h2>
                                                <div class="flex flex-col md:flex-row md:items-center text-blue-100 text-sm space-y-1 md:space-y-0 md:space-x-4">
                                                    <div class="flex items-center">
                                                        <i class="fas fa-calendar mr-2"></i>
                                                        <?php echo date('M d, Y', strtotime($class['schedule_time'])); ?>
                                                    </div>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-clock mr-2"></i>
                                                        <?php echo date('h:i A', strtotime($class['schedule_time'])); ?>
                                                    </div>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-map-marker-alt mr-2"></i>
                                                        <?php echo htmlspecialchars($class['location']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="mt-4 md:mt-0">
                                                <div class="bg-white bg-opacity-20 px-3 py-1 rounded-full">
                                                    <span class="text-white text-sm font-medium">
                                                        <?php echo count(array_filter($bookings, function($b) { return !empty($b['booking_id']); })); ?> Students
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Students Table -->
                                    <div class="p-6">
                                        <?php if (count(array_filter($bookings, function($b) { return !empty($b['booking_id']); })) === 0): ?>
                                            <div class="text-center py-8">
                                                <div class="bg-gray-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                                                    <i class="fas fa-user-slash text-gray-400 text-xl"></i>
                                                </div>
                                                <p class="text-gray-600">No students enrolled in this class</p>
                                            </div>
                                        <?php else: ?>
                                            <div class="overflow-x-auto">
                                                <table class="w-full">
                                                    <thead>
                                                        <tr class="border-b border-gray-200">
                                                            <th class="text-left py-3 px-4 font-semibold text-gray-700">
                                                                <i class="fas fa-user mr-2 text-gray-400"></i>Student Name
                                                            </th>
                                                            <th class="text-left py-3 px-4 font-semibold text-gray-700">
                                                                <i class="fas fa-info-circle mr-2 text-gray-400"></i>Status
                                                            </th>
                                                            <th class="text-left py-3 px-4 font-semibold text-gray-700">
                                                                <i class="fas fa-cog mr-2 text-gray-400"></i>Action
                                                            </th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($bookings as $booking): ?>
                                                            <?php if (!empty($booking['booking_id'])): ?>
                                                                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                                                    <td class="py-4 px-4">
                                                                        <div class="flex items-center">
                                                                            <div class="bg-blue-100 w-8 h-8 rounded-full flex items-center justify-center mr-3">
                                                                                <span class="text-blue-600 font-semibold text-sm">
                                                                                    <?php echo strtoupper(substr($booking['name'] ?: 'U', 0, 1)); ?>
                                                                                </span>
                                                                            </div>
                                                                            <span class="font-medium text-gray-800">
                                                                                <?php echo htmlspecialchars($booking['name'] ?: 'Unknown'); ?>
                                                                            </span>
                                                                        </div>
                                                                    </td>
                                                                    <td class="py-4 px-4">
                                                                        <span class="status-badge status-<?php echo $booking['status']; ?>">
                                                                            <?php if ($booking['status'] === 'booked'): ?>
                                                                                <i class="fas fa-hourglass-half mr-1"></i>Pending
                                                                            <?php elseif ($booking['status'] === 'attended'): ?>
                                                                                <i class="fas fa-check mr-1"></i>Attended
                                                                            <?php elseif ($booking['status'] === 'absent'): ?>
                                                                                <i class="fas fa-times mr-1"></i>Absent
                                                                            <?php endif; ?>
                                                                        </span>
                                                                    </td>
                                                                    <td class="py-4 px-4">
                                                                        <?php if ($booking['status'] === 'booked'): ?>
                                                                            <form method="POST" class="inline-block">
                                                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                                                <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                                                <input type="hidden" name="mark_attendance" value="1">
                                                                                <select name="status" onchange="this.form.submit()" 
                                                                                        class="custom-select bg-white border border-gray-300 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:border-gray-400 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors">
                                                                                    <option value="">Mark as...</option>
                                                                                    <option value="attended">✓ Attended</option>
                                                                                    <option value="absent">✗ Absent</option>
                                                                                </select>
                                                                            </form>
                                                                        <?php else: ?>
                                                                            <span class="text-gray-400 text-sm italic">Already marked</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Back to Dashboard -->
                    <div class="text-center mt-8">
                        <a href="dashboard.php" class="inline-flex items-center px-6 py-3 bg-gray-800 text-white font-medium rounded-lg hover:bg-gray-700 transition-colors shadow-lg">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </div>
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

    <script>
        // Auto-hide success/error messages after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.animate-fade-in');
            alerts.forEach(alert => {
                if (alert.classList.contains('bg-gradient-to-r')) {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                }
            });
        }, 5000);

        // Smooth scroll for better UX
        document.documentElement.style.scrollBehavior = 'smooth';
    </script>
</body>
</html>