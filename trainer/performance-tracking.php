<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration
include('../includes/session-check.php');
checkRole(['trainer']);

global $pdo; // PDO connection from config

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$trainer_id = $_SESSION['user_id'];
$success = $error = '';

// Function to convert formatted string to JSON
function formatToJson($input) {
    $lines = explode("\n", trim($input));
    $exercises = [];

    foreach ($lines as $line) {
        if (preg_match('/^(.*) - Sets: (\d+), Reps: (.+)$/', trim($line), $matches)) {
            $exercises[] = [
                'exercise' => $matches[1],
                'sets' => $matches[2],
                'reps' => $matches[3]
            ];
        } else {
            error_log("Unmatched line: " . $line);
        }
    }

    return json_encode($exercises);
}

// Handle workout plan update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_plan'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $plan_id = filter_input(INPUT_POST, 'plan_id', FILTER_VALIDATE_INT);
        $plan_details = filter_input(INPUT_POST, 'plan_details', FILTER_SANITIZE_STRING);
        
        // Convert the plan details to JSON format
        $plan_details_json = formatToJson($plan_details);
        
        if ($plan_id && $plan_details_json) {
            try {
                // Check if the plan exists for the trainer
                $stmt = $pdo->prepare("SELECT plan_id FROM workoutplan WHERE plan_id = ? AND trainer_id = ?");
                $stmt->execute([$plan_id, $trainer_id]);
                
                if ($stmt->rowCount() > 0) {
                    // Update the workout plan
                    $stmt = $pdo->prepare("UPDATE workoutplan SET plan_details = ? WHERE plan_id = ?");
                    if ($stmt->execute([$plan_details_json, $plan_id])) {
                        $success = "Workout plan updated successfully!";
                    } else {
                        // Log error to PHP error log
                        error_log("Error executing update statement: " . implode(", ", $stmt->errorInfo()));
                        $error = "Error updating workout plan.";
                    }
                } else {
                    $error = "Invalid plan or not authorized.";
                }
            } catch (PDOException $e) {
                error_log("PDO error: " . $e->getMessage());
                $error = "An error occurred while processing your request.";
            }
        } else {
            $error = "Invalid input data.";
        }
    }
}

// Fetch members and their performance data
try {
    $stmt = $pdo->prepare("
        SELECT m.member_id, u.name, wp.plan_id, wp.plan_details, wp.start_date, wp.end_date, wp.status
        FROM member m
        JOIN users u ON m.member_id = u.user_id
        JOIN workoutplan wp ON m.member_id = wp.member_id
        WHERE wp.trainer_id = ? AND wp.status = 'active'
        ORDER BY u.name ASC
    ");
    $stmt->execute([$trainer_id]);
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $member_data = [];
    foreach ($members as $member) {
        $member_id = $member['member_id'];
        
        // Fetch attendance
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total, SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as attended
            FROM attendance
            WHERE member_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ");
        $stmt->execute([$member_id]);
        $attendance = $stmt->fetch(PDO::FETCH_ASSOC);
        $attendance_percentage = $attendance['total'] > 0 ? round(($attendance['attended'] / $attendance['total']) * 100, 2) : 0;
        
        // Fetch performance logs
        $stmt = $pdo->prepare("
            SELECT workout_date, duration, intensity, notes
            FROM performance_log
            WHERE member_id = ? AND workout_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ORDER BY workout_date DESC
        ");
        $stmt->execute([$member_id]);
        $performance_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $member_data[$member_id] = [
            'name' => $member['name'],
            'plan' => $member,
            'attendance_percentage' => $attendance_percentage,
            'performance_logs' => $performance_logs
        ];
    }
} catch (PDOException $e) {
    error_log("PDO error: " . $e->getMessage());
    die("An error occurred while fetching member data.");
}
?>

<?php include('../includes/header.php'); ?>
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/trainer/performance-tracking.css">
<title>Performance Tracking | Trainer</title>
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

            <div class="min-h-screen gradient-bg">
                <!-- Header -->
                <header class="glass-effect border-b border-white/20 sticky top-0 z-50">
                    <div class="container mx-auto px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-dumbbell text-white text-lg"></i>
                                </div>
                                <div>
                                    <h1 class="text-2xl font-bold text-gray-800">Performance Dashboard</h1>
                                    <p class="text-sm text-gray-600">Track and optimize member progress</p>
                                </div>
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="flex items-center space-x-2 bg-white/20 rounded-full px-4 py-2">
                                    <i class="fas fa-user-circle text-gray-700"></i>
                                    <span class="text-gray-700 font-medium">Trainer Dashboard</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="container mx-auto px-6 py-8">
                    <!-- Success/Error Messages -->
                    <?php if ($success): ?>
                        <div class="mb-8 transform animate-pulse">
                            <div class="bg-gradient-to-r from-green-400 to-emerald-500 text-white p-4 rounded-2xl shadow-lg flex items-center space-x-3">
                                <i class="fas fa-check-circle text-xl"></i>
                                <p class="font-medium"><?php echo htmlspecialchars($success); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="mb-8 transform animate-pulse">
                            <div class="bg-gradient-to-r from-red-400 to-pink-500 text-white p-4 rounded-2xl shadow-lg flex items-center space-x-3">
                                <i class="fas fa-exclamation-triangle text-xl"></i>
                                <p class="font-medium"><?php echo htmlspecialchars($error); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Member Performance Cards -->
                    <?php if (empty($member_data)): ?>
                        <div class="glass-effect rounded-2xl p-12 card-shadow text-center">
                            <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-users text-gray-400 text-2xl"></i>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-700 mb-2">No Active Members</h3>
                            <p class="text-gray-500">No members with active workout plans found.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-8">
                            <?php foreach ($member_data as $member_id => $data): ?>
                                <div class="glass-effect rounded-2xl card-shadow hover-lift overflow-hidden">
                                    <!-- Member Header -->
                                    <div class="bg-gradient-to-r from-blue-600 to-purple-600 p-6 text-white">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center space-x-4">
                                                <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center">
                                                    <i class="fas fa-user text-white text-xl"></i>
                                                </div>
                                                <div>
                                                    <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($data['name']); ?></h2>
                                                    <p class="text-blue-100">Member ID: <?php echo $member_id; ?></p>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-sm text-blue-100">Plan Status</div>
                                                <div class="bg-white/20 px-3 py-1 rounded-full text-sm font-medium">
                                                    <?php echo htmlspecialchars($data['plan']['status']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="p-6">
                                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                                            <!-- Left Column -->
                                            <div class="space-y-6">
                                                <!-- Workout Plan Section -->
                                                <div class="bg-gray-50 rounded-xl p-6">
                                                    <div class="flex items-center space-x-3 mb-4">
                                                        <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                                                            <i class="fas fa-dumbbell text-blue-600"></i>
                                                        </div>
                                                        <h3 class="text-lg font-semibold text-gray-800">Workout Plan</h3>
                                                    </div>
                                                    
                                                    <div class="grid grid-cols-2 gap-4 mb-4">
                                                        <div class="bg-white rounded-lg p-3">
                                                            <p class="text-xs text-gray-500 uppercase tracking-wide">Plan ID</p>
                                                            <p class="font-semibold text-gray-800">#<?php echo htmlspecialchars($data['plan']['plan_id']); ?></p>
                                                        </div>
                                                        <div class="bg-white rounded-lg p-3">
                                                            <p class="text-xs text-gray-500 uppercase tracking-wide">Start Date</p>
                                                            <p class="font-semibold text-gray-800"><?php echo date('M d, Y', strtotime($data['plan']['start_date'])); ?></p>
                                                        </div>
                                                    </div>

                                                    <form method="POST" class="space-y-4" action="">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                        <input type="hidden" name="plan_id" value="<?php echo htmlspecialchars($data['plan']['plan_id']); ?>">
                                                        
                                                        <?php
                                                        // $data['plan']['plan_details'] contains the JSON string of exercises
                                                        $plan_details = json_decode($data['plan']['plan_details'], true);
                                                        $formatted_plan_details = "";

                                                        // Format the exercises for display in the textarea
                                                        if ($plan_details) {
                                                            foreach ($plan_details as $exercise) {
                                                                $formatted_plan_details .= htmlspecialchars($exercise['exercise']) . " - Sets: " . htmlspecialchars($exercise['sets']) . ", Reps: " . htmlspecialchars($exercise['reps']) . "\n";
                                                            }
                                                        }
                                                        ?>

                                                        <div>
                                                            <label class="block text-sm font-medium text-gray-700 mb-2">Plan Details</label>
                                                            <textarea 
                                                                name="plan_details" 
                                                                rows="4" 
                                                                class="w-full border-2 border-gray-200 rounded-lg p-3 focus:border-blue-500 focus:outline-none transition-colors resize-none"
                                                                placeholder="Enter workout plan details..."
                                                            ><?php echo htmlspecialchars($formatted_plan_details); ?></textarea>
                                                        </div>
                                                        
                                                        <button type="submit" name="update_plan" class="w-full bg-gradient-to-r from-blue-600 to-purple-600 text-white py-3 px-6 rounded-lg font-medium hover:from-blue-700 hover:to-purple-700 transition-all duration-200 flex items-center justify-center space-x-2">
                                                            <i class="fas fa-save"></i>
                                                            <span>Update Plan</span>
                                                        </button>
                                                    </form>
                                                </div>

                                                <!-- Attendance Section -->
                                                <div class="bg-gray-50 rounded-xl p-6">
                                                    <div class="flex items-center justify-between mb-4">
                                                        <div class="flex items-center space-x-3">
                                                            <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                                                                <i class="fas fa-calendar-check text-green-600"></i>
                                                            </div>
                                                            <h3 class="text-lg font-semibold text-gray-800">Attendance</h3>
                                                        </div>
                                                        <span class="text-sm text-gray-500">Last 30 days</span>
                                                    </div>
                                                    
                                                    <div class="flex items-center space-x-6">
                                                        <!-- Progress Circle -->
                                                        <div class="relative w-20 h-20">
                                                            <svg class="w-20 h-20 progress-ring" viewBox="0 0 42 42">
                                                                <circle cx="21" cy="21" r="15.5" fill="transparent" stroke="#e5e7eb" stroke-width="3"/>
                                                                <circle cx="21" cy="21" r="15.5" fill="transparent" 
                                                                        stroke="<?php echo $data['attendance_percentage'] >= 80 ? '#10b981' : ($data['attendance_percentage'] >= 60 ? '#f59e0b' : '#ef4444'); ?>" 
                                                                        stroke-width="3" 
                                                                        stroke-dasharray="<?php echo $data['attendance_percentage'] * 97.4 / 100; ?>, 97.4"
                                                                        stroke-linecap="round"/>
                                                            </svg>
                                                            <div class="absolute inset-0 flex items-center justify-center">
                                                                <span class="text-lg font-bold text-gray-800"><?php echo $data['attendance_percentage']; ?>%</span>
                                                            </div>
                                                        </div>
                                                        
                                                        <div>
                                                            <p class="text-2xl font-bold <?php echo $data['attendance_percentage'] >= 80 ? 'text-green-600' : ($data['attendance_percentage'] >= 60 ? 'text-yellow-600' : 'text-red-600'); ?>">
                                                                <?php echo $data['attendance_percentage']; ?>%
                                                            </p>
                                                            <p class="text-sm text-gray-500">
                                                                <?php 
                                                                if ($data['attendance_percentage'] >= 80) echo 'Excellent attendance!';
                                                                elseif ($data['attendance_percentage'] >= 60) echo 'Good attendance';
                                                                else echo 'Needs improvement';
                                                                ?>
                                                            </p>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Right Column - Performance Logs -->
                                            <div>
                                                <div class="bg-gray-50 rounded-xl p-6 h-full">
                                                    <div class="flex items-center space-x-3 mb-6">
                                                        <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center">
                                                            <i class="fas fa-chart-bar text-purple-600"></i>
                                                        </div>
                                                        <h3 class="text-lg font-semibold text-gray-800">Performance Logs</h3>
                                                        <span class="text-sm text-gray-500">Last 30 days</span>
                                                    </div>
                                                    
                                                    <?php if (empty($data['performance_logs'])): ?>
                                                        <div class="text-center py-8">
                                                            <div class="w-16 h-16 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-3">
                                                                <i class="fas fa-chart-bar text-gray-400 text-xl"></i>
                                                            </div>
                                                            <p class="text-gray-500">No performance logs yet</p>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="space-y-3 max-h-96 overflow-y-auto">
                                                            <?php foreach ($data['performance_logs'] as $log): ?>
                                                                <div class="bg-white rounded-lg p-4 shadow-sm hover:shadow-md transition-shadow">
                                                                    <div class="flex items-center justify-between mb-2">
                                                                        <span class="font-medium text-gray-800"><?php echo date('M d, Y', strtotime($log['workout_date'])); ?></span>
                                                                        <span class="text-xs px-2 py-1 rounded-full 
                                                                            <?php 
                                                                            switch(strtolower($log['intensity'])) {
                                                                                case 'low': echo 'bg-green-100 text-green-800'; break;
                                                                                case 'medium': echo 'bg-yellow-100 text-yellow-800'; break;
                                                                                case 'high': echo 'bg-red-100 text-red-800'; break;
                                                                                default: echo 'bg-gray-100 text-gray-800';
                                                                            }
                                                                            ?>">
                                                                            <?php echo htmlspecialchars($log['intensity']); ?>
                                                                        </span>
                                                                    </div>
                                                                    <div class="flex items-center space-x-4 text-sm text-gray-600">
                                                                        <div class="flex items-center space-x-1">
                                                                            <i class="fas fa-clock"></i>
                                                                            <span><?php echo htmlspecialchars($log['duration']); ?> min</span>
                                                                        </div>
                                                                    </div>
                                                                    <?php if ($log['notes']): ?>
                                                                        <p class="text-sm text-gray-600 mt-2 italic"><?php echo htmlspecialchars($log['notes']); ?></p>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Back to Dashboard -->
                    <div class="text-center mt-12">
                        <a href="dashboard.php" class="inline-flex items-center space-x-2 bg-white/20 backdrop-blur-sm text-primary px-6 py-3 rounded-full hover:bg-white/30 hover:text-hover transition-all duration-200 font-medium">
                            <i class="fas fa-arrow-left"></i>
                            <span>Back to Dashboard</span>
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
    <script src="../assets/js/trainer/performance-tracking.js"></script>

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