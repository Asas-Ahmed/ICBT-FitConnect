<?php
session_start();

// Check if user is logged in and is a trainer
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer' || $_SESSION['status'] !== 'active') {
   // header("Location: login.php");
   // exit();
//}

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    die("An error occurred. Please try again later.");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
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
            $stmt = $conn->prepare("
                SELECT cb.booking_id 
                FROM classbooking cb 
                JOIN classsession c ON cb.class_id = c.class_id 
                WHERE cb.booking_id = ? AND c.trainer_id = ? AND c.status = 'scheduled' AND c.schedule_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->bind_param("ii", $booking_id, $trainer_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE classbooking SET status = ? WHERE booking_id = ?");
                $stmt->bind_param("si", $status, $booking_id);
                if ($stmt->execute()) {
                    $success = "Attendance marked successfully!";
                    file_put_contents('logs/attendance.log', "[" . date('Y-m-d H:i:s') . "] Trainer {$trainer_id} marked booking {$booking_id} as {$status}\n", FILE_APPEND);
                } else {
                    $error = "Error marking attendance.";
                }
            } else {
                $error = "Invalid booking or class not assigned to you.";
            }
            $stmt->close();
        } else {
            $error = "Invalid booking ID or status.";
        }
    }
}

// Fetch upcoming classes and bookings for the trainer
$stmt = $conn->prepare("
    SELECT c.class_id, c.title, c.schedule_time, c.location, 
           cb.booking_id, cb.member_id, cb.status, u.name
    FROM classsession c
    LEFT JOIN classbooking cb ON c.class_id = cb.class_id AND cb.status = 'booked'
    LEFT JOIN member m ON cb.member_id = m.member_id
    LEFT JOIN users u ON m.member_id = u.user_id
    WHERE c.trainer_id = ? AND c.status = 'scheduled' AND c.schedule_time > DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ORDER BY c.schedule_time ASC
");
$stmt->bind_param("i", $trainer_id);
$stmt->execute();
$classes = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $classes[$row['class_id']][] = $row;
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trainer Attendance - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .status-booked {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .status-attended {
            background-color: #dcfce7;
            color: #166534;
        }
        .status-absent {
            background-color: #fee2e2;
            color: #dc2626;
        }
        .animate-fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .custom-select {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.5rem center;
            background-repeat: no-repeat;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50">
    <!-- Header -->
    <header class="gradient-bg shadow-lg">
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