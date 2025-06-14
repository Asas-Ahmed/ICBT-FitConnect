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
$stmt = $conn->prepare("
    SELECT a.attendance_id, a.date, a.check_in_time, a.status, c.title AS class_title 
    FROM attendance a 
    LEFT JOIN classsession c ON a.class_id = c.class_id 
    WHERE a.member_id = ? 
    ORDER BY a.date DESC, a.check_in_time DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$attendance_records = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// Calculate stats
$total_sessions = count($attendance_records);
$present_sessions = count(array_filter($attendance_records, function($record) {
    return strtolower($record['status']) === 'present';
}));
$attendance_rate = $total_sessions > 0 ? round(($present_sessions / $total_sessions) * 100) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .gym-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .gym-card {
            background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .status-present {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .status-absent {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        .status-late {
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: white;
        }
        .fitness-pattern {
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23f1f5f9' fill-opacity='0.1'%3E%3Ccircle cx='30' cy='30' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .pulse-ring {
            animation: pulse-ring 2s cubic-bezier(0.455, 0.03, 0.515, 0.955) infinite;
        }
        @keyframes pulse-ring {
            0% { transform: scale(0.8); opacity: 1; }
            80%, 100% { transform: scale(1.2); opacity: 0; }
        }
    </style>
</head>
<body class="bg-gray-50 font-sans fitness-pattern min-h-screen">
    <!-- Header Section -->
    <div class="gym-gradient text-white py-12 relative overflow-hidden">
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
            <div class="gym-card rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300">
                <div class="bg-blue-100 rounded-full p-4 w-16 h-16 mx-auto mb-4 flex items-center justify-center">
                    <i class="fas fa-calendar-check text-blue-600 text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800"><?php echo $total_sessions; ?></h3>
                <p class="text-gray-600 font-medium">Total Sessions</p>
            </div>
            
            <div class="gym-card rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300">
                <div class="bg-green-100 rounded-full p-4 w-16 h-16 mx-auto mb-4 flex items-center justify-center">
                    <i class="fas fa-trophy text-green-600 text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800"><?php echo $present_sessions; ?></h3>
                <p class="text-gray-600 font-medium">Classes Attended</p>
            </div>
            
            <div class="gym-card rounded-2xl p-6 text-center transform hover:scale-105 transition-all duration-300">
                <div class="bg-purple-100 rounded-full p-4 w-16 h-16 mx-auto mb-4 flex items-center justify-center">
                    <i class="fas fa-percentage text-purple-600 text-xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-gray-800"><?php echo $attendance_rate; ?>%</h3>
                <p class="text-gray-600 font-medium">Attendance Rate</p>
            </div>
        </div>

        <!-- Main Content -->
        <div class="gym-card rounded-2xl p-8 mb-8">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                    <i class="fas fa-history mr-3 text-indigo-600"></i>
                    Attendance History
                </h2>
                <div class="flex items-center space-x-2 text-sm text-gray-600">
                    <i class="fas fa-fire text-orange-500"></i>
                    <span>Keep up the momentum!</span>
                </div>
            </div>

            <?php if (empty($attendance_records)): ?>
                <div class="text-center py-12">
                    <div class="bg-gray-100 rounded-full p-6 w-24 h-24 mx-auto mb-4 flex items-center justify-center">
                        <i class="fas fa-clipboard-list text-gray-400 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-600 mb-2">No Records Yet</h3>
                    <p class="text-gray-500">Start your fitness journey today!</p>
                    <button class="mt-4 bg-gradient-to-r from-blue-500 to-purple-600 text-white px-6 py-2 rounded-full hover:shadow-lg transition-all duration-300">
                        <i class="fas fa-plus mr-2"></i>Book Your First Class
                    </button>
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
                                                <div class="bg-indigo-100 rounded-lg p-2 mr-3">
                                                    <i class="fas fa-calendar-day text-indigo-600"></i>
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
                <a href="dashboard.php" class="inline-flex items-center bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-8 py-3 rounded-full font-semibold hover:shadow-lg transform hover:scale-105 transition-all duration-300">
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