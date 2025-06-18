<?php
session_start();

// Check if user is logged in and is an admin/trainer
// if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'trainer') || $_SESSION['status'] !== 'active') {
//     header("Location: login.php");
//     exit();
// }

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize messages
$success = $error = "";

// Handle attendance update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'update') {
    $attendance_id = filter_input(INPUT_POST, 'attendance_id', FILTER_SANITIZE_NUMBER_INT);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
    
    if (in_array($status, ['Present', 'Absent', 'Excused'])) {
        $stmt = $conn->prepare("UPDATE attendance SET status = ? WHERE attendance_id = ?");
        $stmt->bind_param("si", $status, $attendance_id);
        if ($stmt->execute()) {
            $success = "Attendance updated successfully!";
        } else {
            $error = "Error updating attendance: " . $conn->error;
        }
        $stmt->close();
    } else {
        $error = "Invalid attendance status.";
    }
}

// Handle manual check-in
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'checkin') {
    $member_id = filter_input(INPUT_POST, 'member_id', FILTER_SANITIZE_NUMBER_INT);
    $class_id = filter_input(INPUT_POST, 'class_id', FILTER_SANITIZE_NUMBER_INT);
    
    // Check if already checked in
    $stmt = $conn->prepare("SELECT attendance_id FROM attendance WHERE member_id = ? AND class_id = ? AND date = CURDATE()");
    $stmt->bind_param("ii", $member_id, $class_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = "Member is already checked in for this class today.";
    } else {
        $stmt = $conn->prepare("INSERT INTO attendance (member_id, class_id, date, status, check_in_time) VALUES (?, ?, CURDATE(), 'Present', CURTIME())");
        $stmt->bind_param("ii", $member_id, $class_id);
        if ($stmt->execute()) {
            $success = "Manual check-in recorded successfully!";
        } else {
            $error = "Error recording check-in: " . $conn->error;
        }
    }
    $stmt->close();
}

// Fetch all attendance records with filters
$filter_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$filter_class = isset($_GET['class_id']) ? $_GET['class_id'] : '';

$sql = "SELECT a.attendance_id, a.date, a.status, a.check_in_time,
               u.user_id, u.name AS member_name,
               c.class_id, c.title AS class_title, c.schedule_time,
               t.name AS trainer_name
        FROM attendance a
        JOIN member m ON a.member_id = m.member_id
        JOIN users u ON m.member_id = u.user_id
        JOIN classsession c ON a.class_id = c.class_id
        JOIN users t ON c.trainer_id = t.user_id
        WHERE a.date = ?";

if (!empty($filter_class)) {
    $sql .= " AND a.class_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $filter_date, $filter_class);
} else {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $filter_date);
}

$stmt->execute();
$attendance_records = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch all classes for filter dropdown
$classes_result = $conn->query("SELECT class_id, title FROM classsession ORDER BY title");
$classes = $classes_result->fetch_all(MYSQLI_ASSOC);

// Fetch all members for manual check-in
$members_result = $conn->query("SELECT u.user_id, u.name FROM users u JOIN member m ON u.user_id = m.member_id WHERE u.role = 'member' ORDER BY u.name");
$members = $members_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card-shadow {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        }
        .input-focus:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .status-Present { color: #10B981; background-color: #D1FAE5; }
        .status-Absent { color: #EF4444; background-color: #FEE2E2; }
        .status-Excused { color: #F59E0B; background-color: #FEF3C7; }
        .qr-scanner {
            width: 300px;
            height: 300px;
            margin: 0 auto;
            border: 3px dashed #667eea;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }
    </style>
</head>
<body class="bg-gray-50 font-sans min-h-screen">
    <!-- Header -->
    <header class="gradient-bg text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-calendar-check text-2xl"></i>
                    <h1 class="text-2xl font-bold">Attendance Management</h1>
                </div>
                <nav class="flex items-center space-x-4">
                    <a href="admin_dashboard.php" class="flex items-center space-x-2 hover:bg-white hover:bg-opacity-20 px-3 py-2 rounded-lg transition-all">
                        <i class="fas fa-arrow-left"></i>
                        <span>Dashboard</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <div class="container mx-auto px-6 py-8">
        <!-- Success/Error Messages -->
        <div id="successAlert" class="hidden bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg shadow-md">
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-3"></i>
                <span id="successMessage"></span>
            </div>
        </div>
        
        <div id="errorAlert" class="hidden bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg shadow-md">
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i>
                <span id="errorMessage"></span>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl card-shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                        <i class="fas fa-calendar-day text-xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Today's Date</p>
                        <p class="text-2xl font-bold text-gray-800"><?= date('M j, Y') ?></p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl card-shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                        <i class="fas fa-user-check text-xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Present Today</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?= count(array_filter($attendance_records, fn($a) => $a['status'] === 'Present')) ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl card-shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-red-100 text-red-600 mr-4">
                        <i class="fas fa-user-times text-xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Absent Today</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?= count(array_filter($attendance_records, fn($a) => $a['status'] === 'Absent')) ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl card-shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                        <i class="fas fa-chalkboard-teacher text-xl"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 text-sm">Classes Today</p>
                        <p class="text-2xl font-bold text-gray-800">
                            <?= count(array_unique(array_column($attendance_records, 'class_id'))) ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Management -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Filter Card -->
            <div class="bg-white rounded-xl card-shadow">
                <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-filter text-xl"></i>
                        <h2 class="text-xl font-semibold">Filter Attendance</h2>
                    </div>
                </div>
                <div class="p-6">
                    <form method="GET" action="manage_attendance.php">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <label for="date" class="block text-sm font-medium text-gray-700">
                                    <i class="fas fa-calendar-day mr-2 text-gray-400"></i>Date
                                </label>
                                <input type="date" name="date" id="date" value="<?= $filter_date ?>"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all">
                            </div>
                            
                            <div class="space-y-2">
                                <label for="class_id" class="block text-sm font-medium text-gray-700">
                                    <i class="fas fa-dumbbell mr-2 text-gray-400"></i>Class
                                </label>
                                <select name="class_id" id="class_id"
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all">
                                    <option value="">All Classes</option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?= $class['class_id'] ?>" <?= $filter_class == $class['class_id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($class['title']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="pt-2">
                                <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium w-full">
                                    <i class="fas fa-search mr-2"></i>Apply Filters
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Check-in Options Card -->
            <div class="bg-white rounded-xl card-shadow">
                <div class="bg-gradient-to-r from-green-600 to-teal-600 text-white p-6">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-user-plus text-xl"></i>
                        <h2 class="text-xl font-semibold">Check-in Options</h2>
                    </div>
                </div>
                <div class="p-6">
                    <div class="space-y-6">
                        <!-- QR Code Check-in -->
                        <div>
                            <h3 class="font-medium text-gray-800 mb-3 flex items-center">
                                <i class="fas fa-qrcode mr-2 text-blue-500"></i>QR Code Check-in
                            </h3>
                            <p class="text-sm text-gray-600 mb-3">Scan member QR codes to record attendance automatically.</p>
                            <button onclick="openQRScanner()" class="btn-primary text-white px-6 py-3 rounded-lg font-medium w-full">
                                <i class="fas fa-camera mr-2"></i>Open QR Scanner
                            </button>
                        </div>
                        
                        <!-- Manual Check-in -->
                        <div>
                            <h3 class="font-medium text-gray-800 mb-3 flex items-center">
                                <i class="fas fa-keyboard mr-2 text-purple-500"></i>Manual Check-in
                            </h3>
                            <form method="POST" action="manage_attendance.php">
                                <input type="hidden" name="action" value="checkin">
                                <div class="space-y-3">
                                    <div class="space-y-1">
                                        <label for="member_id" class="block text-sm text-gray-700">Member</label>
                                        <select name="member_id" id="member_id" required
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus transition-all">
                                            <option value="">Select Member</option>
                                            <?php foreach ($members as $member): ?>
                                                <option value="<?= $member['user_id'] ?>"><?= htmlspecialchars($member['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="space-y-1">
                                        <label for="class_id_checkin" class="block text-sm text-gray-700">Class</label>
                                        <select name="class_id" id="class_id_checkin" required
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus transition-all">
                                            <option value="">Select Class</option>
                                            <?php foreach ($classes as $class): ?>
                                                <option value="<?= $class['class_id'] ?>"><?= htmlspecialchars($class['title']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium w-full mt-2">
                                        <i class="fas fa-check-circle mr-2"></i>Record Check-in
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Today's Schedule Card -->
            <div class="bg-white rounded-xl card-shadow">
                <div class="bg-gradient-to-r from-indigo-600 to-blue-600 text-white p-6">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-calendar-alt text-xl"></i>
                        <h2 class="text-xl font-semibold">Today's Classes</h2>
                    </div>
                </div>
                <div class="p-6">
                    <?php 
                    // Get unique classes for today
                    $today_classes = array_reduce($attendance_records, function($carry, $item) {
                        $class_key = $item['class_id'];
                        if (!isset($carry[$class_key])) {
                            $carry[$class_key] = [
                                'title' => $item['class_title'],
                                'time' => date('g:i A', strtotime($item['schedule_time'])),
                                'trainer' => $item['trainer_name'],
                                'present' => 0,
                                'total' => 0
                            ];
                        }
                        $carry[$class_key]['total']++;
                        if ($item['status'] === 'Present') {
                            $carry[$class_key]['present']++;
                        }
                        return $carry;
                    }, []);
                    
                    if (empty($today_classes)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-calendar-times text-4xl mb-3"></i>
                            <p>No classes scheduled for today</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($today_classes as $class): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <h3 class="font-medium text-gray-800"><?= htmlspecialchars($class['title']) ?></h3>
                                    <div class="flex justify-between text-sm text-gray-600 mt-1">
                                        <span><i class="fas fa-clock mr-1"></i> <?= $class['time'] ?></span>
                                        <span><i class="fas fa-user-tie mr-1"></i> <?= $class['trainer'] ?></span>
                                    </div>
                                    <div class="mt-3">
                                        <div class="flex justify-between text-sm mb-1">
                                            <span>Attendance</span>
                                            <span><?= $class['present'] ?>/<?= $class['total'] ?></span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-2">
                                            <div class="bg-green-500 h-2 rounded-full" 
                                                 style="width: <?= $class['total'] > 0 ? round(($class['present']/$class['total'])*100) : 0 ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Attendance Records Table -->
        <div class="bg-white rounded-xl card-shadow overflow-hidden">
            <div class="bg-gradient-to-r from-gray-800 to-gray-700 text-white p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-list text-xl"></i>
                        <h2 class="text-xl font-semibold">Attendance Records</h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <input type="text" id="searchAttendance" placeholder="Search records..." 
                                   class="px-4 py-2 rounded-lg text-gray-800 pl-10 w-64">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <div id="noAttendance" class="text-center py-12 hidden">
                    <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                    <p class="text-xl text-gray-500">No attendance records found</p>
                    <p class="text-gray-400">Try adjusting your filters or check in members</p>
                </div>

                <div id="attendanceTable" class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-user mr-2"></i>Member
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-dumbbell mr-2"></i>Class
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-calendar-day mr-2"></i>Date
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-check-circle mr-2"></i>Status
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-clock mr-2"></i>Check-in Time
                                </th>
                                <th class="text-right py-4 px-4 font-semibold text-gray-700">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="attendanceTableBody">
                            <?php if (empty($attendance_records)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-8 text-gray-500">
                                        No attendance records found for selected filters
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                        <td class="py-4 px-4">
                                            <div class="flex items-center space-x-3">
                                                <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-semibold">
                                                    <?= substr($record['member_name'], 0, 1) ?>
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($record['member_name']) ?></p>
                                                    <p class="text-sm text-gray-500">ID: #<?= str_pad($record['user_id'], 3, '0', STR_PAD_LEFT) ?></p>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-4 px-4">
                                            <p class="text-gray-800 font-medium"><?= htmlspecialchars($record['class_title']) ?></p>
                                            <p class="text-sm text-gray-500"><?= date('g:i A', strtotime($record['schedule_time'])) ?></p>
                                        </td>
                                        <td class="py-4 px-4">
                                            <p class="text-gray-800"><?= date('M j, Y', strtotime($record['date'])) ?></p>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="status-<?= $record['status'] ?> px-3 py-1 rounded-full text-sm font-medium">
                                                <?= $record['status'] ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4">
                                            <p class="text-gray-800"><?= $record['check_in_time'] ? date('g:i A', strtotime($record['check_in_time'])) : '--' ?></p>
                                        </td>
                                        <td class="py-4 px-4 text-right">
                                            <div class="flex justify-end space-x-2">
                                                <button onclick="editAttendance(<?= $record['attendance_id'] ?>, '<?= $record['status'] ?>')" 
                                                        class="text-blue-600 hover:bg-blue-100 p-2 rounded-lg transition-all">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Attendance Modal -->
    <div id="editAttendanceModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-xl card-shadow max-w-md w-full mx-4">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-edit text-xl"></i>
                        <h2 class="text-xl font-semibold">Update Attendance</h2>
                    </div>
                    <button onclick="closeAttendanceModal()" class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <form method="POST" action="manage_attendance.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="attendance_id" id="edit_attendance_id">
                    
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">
                                <i class="fas fa-check-circle mr-2 text-gray-400"></i>Status
                            </label>
                            <select name="status" id="edit_status" 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" required>
                                <option value="Present">Present</option>
                                <option value="Absent">Absent</option>
                                <option value="Excused">Excused</option>
                            </select>
                        </div>
                        
                        <div class="pt-4 flex justify-end space-x-3">
                            <button type="button" onclick="closeAttendanceModal()" 
                                    class="px-6 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-all">
                                Cancel
                            </button>
                            <button type="submit" class="btn-primary text-white px-6 py-2 rounded-lg font-medium">
                                <i class="fas fa-save mr-2"></i>Update
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- QR Scanner Modal -->
    <div id="qrScannerModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-xl card-shadow max-w-md w-full mx-4">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-qrcode text-xl"></i>
                        <h2 class="text-xl font-semibold">QR Code Scanner</h2>
                    </div>
                    <button onclick="closeQRScanner()" class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
            <div class="p-6">
                <div id="qr-reader" class="qr-scanner">
                    <i class="fas fa-qrcode text-4xl text-gray-400 mb-3"></i>
                    <p class="text-gray-500">Scanner loading...</p>
                </div>
                <div id="qr-result" class="mt-4 text-center"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.4/dist/html5-qrcode.min.js"></script>
    <script>
        // Show success/error messages (if passed from PHP)
        <?php if (isset($success) && $success): ?>
            document.getElementById('successMessage').textContent = '<?php echo addslashes($success); ?>';
            document.getElementById('successAlert').classList.remove('hidden');
            setTimeout(() => {
                document.getElementById('successAlert').classList.add('hidden');
            }, 5000);
        <?php endif; ?>

        <?php if (isset($error) && $error): ?>
            document.getElementById('errorMessage').textContent = '<?php echo addslashes($error); ?>';
            document.getElementById('errorAlert').classList.remove('hidden');
            setTimeout(() => {
                document.getElementById('errorAlert').classList.add('hidden');
            }, 5000);
        <?php endif; ?>

        // Edit attendance function
        function editAttendance(id, currentStatus) {
            document.getElementById('edit_attendance_id').value = id;
            document.getElementById('edit_status').value = currentStatus;
            document.getElementById('editAttendanceModal').classList.remove('hidden');
        }

        // Close attendance modal
        function closeAttendanceModal() {
            document.getElementById('editAttendanceModal').classList.add('hidden');
        }

        // Open QR scanner
        function openQRScanner() {
            document.getElementById('qrScannerModal').classList.remove('hidden');
            initQRScanner();
        }

        // Close QR scanner
        function closeQRScanner() {
            document.getElementById('qrScannerModal').classList.add('hidden');
            if (window.qrScanner) {
                window.qrScanner.stop().then(() => {
                    window.qrScanner = null;
                }).catch(err => {
                    console.error("Failed to stop QR scanner:", err);
                });
            }
        }

        // Initialize QR scanner
        function initQRScanner() {
            const qrReader = document.getElementById('qr-reader');
            qrReader.innerHTML = ''; // Clear loading message
            
            function onScanSuccess(decodedText, decodedResult) {
                // Expected format: "member_id:class_id"
                const parts = decodedText.split(':');
                if (parts.length === 2 && !isNaN(parts[0]) && !isNaN(parts[1])) {
                    const memberId = parseInt(parts[0]);
                    const classId = parseInt(parts[1]);
                    
                    // Verify member exists
                    fetch('verify_member.php?member_id=' + memberId)
                        .then(response => response.json())
                        .then(data => {
                            if (data.exists) {
                                // Submit check-in form
                                const form = document.createElement('form');
                                form.method = 'POST';
                                form.action = 'manage_attendance.php';
                                
                                const actionInput = document.createElement('input');
                                actionInput.type = 'hidden';
                                actionInput.name = 'action';
                                actionInput.value = 'checkin';
                                form.appendChild(actionInput);
                                
                                const memberInput = document.createElement('input');
                                memberInput.type = 'hidden';
                                memberInput.name = 'member_id';
                                memberInput.value = memberId;
                                form.appendChild(memberInput);
                                
                                const classInput = document.createElement('input');
                                classInput.type = 'hidden';
                                classInput.name = 'class_id';
                                classInput.value = classId;
                                form.appendChild(classInput);
                                
                                document.body.appendChild(form);
                                form.submit();
                            } else {
                                document.getElementById('qr-result').innerHTML = `
                                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg">
                                        <p>Invalid member ID: ${memberId}</p>
                                    </div>
                                `;
                            }
                        });
                } else {
                    document.getElementById('qr-result').innerHTML = `
                        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg">
                            <p>Invalid QR code format. Expected: member_id:class_id</p>
                        </div>
                    `;
                }
            }

            const html5QrcodeScanner = new Html5QrcodeScanner(
                "qr-reader", 
                { fps: 10, qrbox: 250 },
                /* verbose= */ false
            );
            
            window.qrScanner = html5QrcodeScanner;
            html5QrcodeScanner.render(onScanSuccess);
        }

        // Search functionality for attendance table
        document.getElementById('searchAttendance').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#attendanceTableBody tr');
            let visibleRows = 0;
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                    visibleRows++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            // Show/hide no results message
            document.getElementById('noAttendance').classList.toggle('hidden', visibleRows > 0);
        });
    </script>
</body>
</html>