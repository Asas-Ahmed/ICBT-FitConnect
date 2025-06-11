<?php
session_start();

// Check if user is logged in
//if (!isset($_SESSION['user_id'])) {
  //  header("Location: login.php");
 //   exit();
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 font-sans">
    <div class="container mx-auto p-6">
        <h1 class="text-3xl font-bold text-center text-blue-600 mb-6">My Attendance</h1>

        <div class="max-w-4xl mx-auto bg-white p-6 rounded-lg shadow-md">
            <?php if (empty($attendance_records)): ?>
                <p class="text-center text-gray-600">No attendance records found.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-200">
                        <thead>
                            <tr class="bg-blue-600 text-white">
                                <th class="py-2 px-4 border-b text-left">Date</th>
                                <th class="py-2 px-4 border-b text-left">Check-In Time</th>
                                <th class="py-2 px-4 border-b text-left">Class</th>
                                <th class="py-2 px-4 border-b text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attendance_records as $record): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="py-2 px-4 border-b">
                                        <?php echo htmlspecialchars(date('Y-m-d', strtotime($record['date']))); ?>
                                    </td>
                                    <td class="py-2 px-4 border-b">
                                        <?php echo htmlspecialchars($record['check_in_time'] ? date('h:i A', strtotime($record['check_in_time'])) : 'N/A'); ?>
                                    </td>
                                    <td class="py-2 px-4 border-b">
                                        <?php echo htmlspecialchars($record['class_title'] ?? 'N/A'); ?>
                                    </td>
                                    <td class="py-2 px-4 border-b">
                                        <?php echo htmlspecialchars($record['status']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <div class="text-center mt-6">
                <a href="dashboard.php" class="text-blue-600 hover:underline">Back to Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>