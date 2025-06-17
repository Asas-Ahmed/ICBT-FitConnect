<?php 
session_start();

// Check if user is logged in
//if (!isset($_SESSION['user_id'])) {
//    header("Location: login.php");
//    exit();
//}

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch attendance records for the logged-in user
$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT a.attendance_id, a.date, a.check_in_time, a.status, c.title AS class_title 
        FROM attendance a 
        LEFT JOIN classsession c ON a.class_id = c.class_id 
        WHERE a.member_id = ? 
        ORDER BY a.date DESC, a.check_in_time DESC
    ");
    $stmt->execute([$user_id]);
    $attendance_records = $stmt->fetchAll();

    // Calculate stats
    $total_sessions = count($attendance_records);
    $present_sessions = count(array_filter($attendance_records, function($record) {
        return strtolower($record['status']) === 'present';
    }));
    $attendance_rate = $total_sessions > 0 ? round(($present_sessions / $total_sessions) * 100) : 0;

} catch (PDOException $e) {
    // Log the error
    error_log("[" . date('Y-m-d H:i:s') . "] Attendance Query Error: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Sorry, we couldn't fetch your attendance records. Please try again later.");
}
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-attendance.css" rel="stylesheet">
    <title>My Attendance | Member</title>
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

            <div class="bg-gray-50 font-sans fitness-pattern min-h-screen">
                <!-- Header Section -->
                <div class="gym-gradient text-white py-12 relative rounded-lg overflow-hidden">
                    <div class="absolute inset-0 bg-black opacity-20"></div>
                    <div class="container mx-auto px-6 relative z-10">
                        <div class="text-center">
                            <div class="inline-flex items-center justify-center mb-4">
                                <div class="bg-white bg-opacity-20 rounded-full p-4 pulse-ring">
                                    <i class="fas fa-chart-line text-3xl"></i>
                                </div>
                            </div>
                            <h1 class="text-4xl md:text-5xl font-bold mb-4">
                                <i class="fas fa-dumbbell mr-3"></i>My Fitness Journey
                            </h1>
                            <p class="text-xl text-white text-opacity-90">Track your progress, stay motivated</p>
                        </div>
                    </div>
                </div>

                <div class="container mx-auto px-6 -mt-8 relative z-20">
                    <!-- Stats Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div class="gym-card rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300 floating-element">
                            <div class="bg-gradient-to-br from-blue-100 to-blue-200 rounded-full p-4 w-16 h-16 mx-auto mb-4 flex items-center justify-center glow-effect">
                                <i class="fas fa-calendar-check text-blue-600 text-xl"></i>
                            </div>
                            <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $total_sessions; ?></h3>
                            <p class="text-gray-600 font-medium">Total Sessions</p>
                            <div class="bg-gray-200 rounded-full h-2 mt-3">
                                <div class="progress-bar rounded-full" style="width: <?php echo min(100, $total_sessions * 5); ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="gym-card rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300 floating-element" style="animation-delay: 0.2s;">
                            <div class="bg-gradient-to-br from-green-100 to-green-200 rounded-full p-4 w-16 h-16 mx-auto mb-4 flex items-center justify-center glow-effect">
                                <i class="fas fa-trophy text-green-600 text-xl"></i>
                            </div>
                            <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $present_sessions; ?></h3>
                            <p class="text-gray-600 font-medium">Classes Attended</p>
                            <div class="bg-gray-200 rounded-full h-2 mt-3">
                                <div class="progress-bar rounded-full" style="width: <?php echo min(100, $present_sessions * 5); ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="gym-card rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300 floating-element" style="animation-delay: 0.4s;">
                            <div class="bg-gradient-to-br from-blue-100 to-blue-200 rounded-full p-4 w-16 h-16 mx-auto mb-4 flex items-center justify-center glow-effect">
                                <i class="fas fa-percentage text-blue-600 text-xl"></i>
                            </div>
                            <h3 class="text-3xl font-bold text-gray-800 mb-2"><?php echo $attendance_rate; ?>%</h3>
                            <p class="text-gray-600 font-medium">Attendance Rate</p>
                            <div class="bg-gray-200 rounded-full h-2 mt-3">
                                <div class="progress-bar rounded-full" style="width: <?php echo $attendance_rate; ?>%"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content -->
                    <div class="gym-card rounded-2xl p-8 mb-8">
                        <div class="flex items-center justify-between mb-6">
                            <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                                <i class="fas fa-history mr-3 text-blue-700"></i>
                                Attendance History
                            </h2>
                            <div class="flex items-center space-x-2 text-sm text-gray-600">
                                <i class="fas fa-fire text-orange-500"></i>
                                <span>Keep up the momentum!</span>
                            </div>
                        </div>

                        <?php if (empty($attendance_records)): ?>
                            <div class="text-center py-16">
                                <div class="relative mb-8">
                                    <div class="bg-gradient-to-br from-blue-100 to-blue-200 rounded-full p-8 w-32 h-32 mx-auto mb-6 flex items-center justify-center shadow-lg">
                                        <i class="fas fa-chart-line text-blue-700 text-4xl"></i>
                                    </div>
                                    <div class="absolute -top-2 -right-2 bg-yellow-400 rounded-full p-2 animate-bounce">
                                        <i class="fas fa-star text-white text-sm"></i>
                                    </div>
                                </div>
                                <h3 class="text-3xl font-bold text-gray-800 mb-4">Your Journey Begins Here</h3>
                                <p class="text-lg text-gray-600 mb-6 max-w-md mx-auto">Ready to track your progress and achieve your fitness goals? Your attendance records will appear here once you start working out.</p>
                                <div class="flex items-center justify-center space-x-8 text-sm text-gray-500">
                                    <div class="flex items-center">
                                        <div class="bg-green-100 rounded-full p-2 mr-2">
                                            <i class="fas fa-check text-green-600"></i>
                                        </div>
                                        <span>Track Progress</span>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="bg-blue-100 rounded-full p-2 mr-2">
                                            <i class="fas fa-trophy text-blue-600"></i>
                                        </div>
                                        <span>Reach Goals</span>
                                    </div>
                                    <div class="flex items-center">
                                        <div class="bg-purple-100 rounded-full p-2 mr-2">
                                            <i class="fas fa-fire text-blue-600"></i>
                                        </div>
                                        <span>Stay Motivated</span>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="overflow-hidden rounded-xl border border-gray-200">
                                <div class="overflow-x-auto">
                                    <table class="min-w-full">
                                        <thead class="bg-gradient-to-r from-gray-800 to-gray-700 text-white">
                                            <tr>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-calendar mr-2"></i>Date
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-clock mr-2"></i>Check-In
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-dumbbell mr-2"></i>Workout
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-check-circle mr-2"></i>Status
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($attendance_records as $index => $record): ?>
                                                <tr class="hover:bg-gray-50 transition-colors duration-200 <?php echo $index % 2 === 0 ? 'bg-white' : 'bg-gray-50'; ?>">
                                                    <td class="py-4 px-6">
                                                        <div class="flex items-center">
                                                            <div class="bg-blue-100 rounded-lg p-2 mr-3">
                                                                <i class="fas fa-calendar-day text-blue-700"></i>
                                                            </div>
                                                            <span class="font-medium text-gray-800">
                                                                <?php echo htmlspecialchars(date('M j, Y', strtotime($record['date']))); ?>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="py-4 px-6">
                                                        <div class="flex items-center">
                                                            <div class="bg-blue-100 rounded-lg p-2 mr-3">
                                                                <i class="fas fa-stopwatch text-blue-600"></i>
                                                            </div>
                                                            <span class="font-medium text-gray-700">
                                                                <?php echo htmlspecialchars($record['check_in_time'] ? date('h:i A', strtotime($record['check_in_time'])) : 'N/A'); ?>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="py-4 px-6">
                                                        <div class="flex items-center">
                                                            <div class="bg-green-100 rounded-lg p-2 mr-3">
                                                                <i class="fas fa-running text-green-600"></i>
                                                            </div>
                                                            <span class="font-medium text-gray-700">
                                                                <?php echo htmlspecialchars($record['class_title'] ?? 'General Workout'); ?>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td class="py-4 px-6">
                                                        <?php 
                                                        $status = strtolower($record['status']);
                                                        $statusClass = '';
                                                        $statusIcon = '';
                                                        
                                                        switch($status) {
                                                            case 'present':
                                                                $statusClass = 'status-present';
                                                                $statusIcon = 'fas fa-check-circle';
                                                                break;
                                                            case 'absent':
                                                                $statusClass = 'status-absent';
                                                                $statusIcon = 'fas fa-times-circle';
                                                                break;
                                                            case 'late':
                                                                $statusClass = 'status-late';
                                                                $statusIcon = 'fas fa-clock';
                                                                break;
                                                            default:
                                                                $statusClass = 'bg-gray-500';
                                                                $statusIcon = 'fas fa-question-circle';
                                                        }
                                                        ?>
                                                        <span class="<?php echo $statusClass; ?> px-4 py-2 rounded-full text-sm font-semibold inline-flex items-center">
                                                            <i class="<?php echo $statusIcon; ?> mr-2"></i>
                                                            <?php echo htmlspecialchars(ucfirst($record['status'])); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Navigation -->
                        <div class="text-center mt-8">
                            <a href="dashboard.php" 
                            class="inline-flex items-center text-white px-8 py-3 rounded-full font-semibold hover:shadow-lg transform hover:scale-105 transition-all duration-300" 
                            style="background: linear-gradient(90deg, #0e52a2, #0b3e7d);">
                                <i class="fas fa-arrow-left mr-2"></i>
                                Back to Dashboard
                            </a>
                        </div>
                    </div>

                    <!-- Motivational Footer -->
                    <div class="gym-card rounded-2xl p-6 text-center mb-8">
                        <div class="flex items-center justify-center mb-4">
                            <div class="bg-yellow-100 rounded-full p-3 mr-4">
                                <i class="fas fa-star text-yellow-600 text-xl"></i>
                            </div>
                            <h3 class="text-xl font-bold text-gray-800">Stay Consistent, Stay Strong!</h3>
                        </div>
                        <p class="text-gray-600">Every workout counts towards your fitness goals. Keep pushing forward!</p>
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

    <script>
        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stats on scroll
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            });

            document.querySelectorAll('.gym-card').forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'all 0.6s ease';
                observer.observe(card);
            });
        });
    </script>
</body>
</html>