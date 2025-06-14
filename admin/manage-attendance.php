<?php
session_start();

// Check if user is logged in and is an admin
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SESSION['status'] !== 'active') {
   // header("Location: login.php");
    //exit();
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

$success = $error = '';

// Handle attendance update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_attendance'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $attendance_id = filter_input(INPUT_POST, 'attendance_id', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
        $check_in_time = filter_input(INPUT_POST, 'check_in_time', FILTER_SANITIZE_STRING);
        if ($attendance_id && in_array($status, ['Present', 'Absent', 'Excused']) && $check_in_time) {
            $stmt = $conn->prepare("UPDATE attendance SET status = ?, check_in_time = ? WHERE attendance_id = ?");
            $stmt->bind_param("ssi", $status, $check_in_time, $attendance_id);
            if ($stmt->execute()) {
                $success = "Attendance updated successfully!";
                file_put_contents('logs/attendance.log', "[" . date('Y-m-d H:i:s') . "] Admin updated attendance {$attendance_id}\n", FILE_APPEND);
            } else {
                $error = "Error updating attendance.";
            }
            $stmt->close();
        } else {
            $error = "Invalid input data.";
        }
    }
}

// Get today's date for statistics
$today = date('Y-m-d');

// Fetch today's attendance statistics
$stats_query = "SELECT status, COUNT(*) as count FROM attendance WHERE DATE(date) = ? GROUP BY status";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("s", $today);
$stmt->execute();
$stats_result = $stmt->get_result();
$today_stats = ['Present' => 0, 'Absent' => 0, 'Excused' => 0];
while ($row = $stats_result->fetch_assoc()) {
    $today_stats[$row['status']] = $row['count'];
}
$stmt->close();

// Calculate today's attendance rate
$total_today = array_sum($today_stats);
$attendance_rate = $total_today > 0 ? round(($today_stats['Present'] / $total_today) * 100) : 0;

// Fetch overall attendance summary
$summary_query = "SELECT status, COUNT(*) as count FROM attendance GROUP BY status";
$summary_result = $conn->query($summary_query);
$overall_stats = ['Present' => 0, 'Absent' => 0, 'Excused' => 0];
$total_records = 0;
if ($summary_result) {
    while ($row = $summary_result->fetch_assoc()) {
        $overall_stats[$row['status']] = $row['count'];
        $total_records += $row['count'];
    }
}

// Fetch all attendance records
$stmt = $conn->prepare("
    SELECT a.attendance_id, a.member_id, a.class_id, a.date, a.status, a.check_in_time,
           m.member_id, u.name, c.title, c.schedule_time
    FROM attendance a
    JOIN member m ON a.member_id = m.member_id
    JOIN users u ON m.member_id = u.user_id
    JOIN classsession c ON a.class_id = c.class_id
    ORDER BY a.date DESC, a.attendance_id DESC
");
$stmt->execute();
$attendance_records = [];
$result = $stmt->get_result();
if ($result === false) {
    $stmt->close();
    $stmt = $conn->prepare("
        SELECT a.attendance_id, a.member_id, a.class_id, a.date, a.status, a.check_in_time,
               m.member_id, u.name, c.title, c.schedule_time
        FROM attendance a
        JOIN member m ON a.member_id = m.member_id
        JOIN users u ON m.member_id = u.user_id
        JOIN classsession c ON a.class_id = c.class_id
        ORDER BY a.date DESC, a.attendance_id DESC
    ");
    $stmt->execute();
    $stmt->bind_result($attendance_id, $member_id, $class_id, $date, $status, $check_in_time, $member_id2, $name, $title, $schedule_time);
    while ($stmt->fetch()) {
        $attendance_records[] = [
            'attendance_id' => $attendance_id,
            'member_id' => $member_id,
            'class_id' => $class_id,
            'date' => $date,
            'status' => $status,
            'check_in_time' => $check_in_time,
            'name' => $name,
            'title' => $title,
            'schedule_time' => $schedule_time
        ];
    }
} else {
    $attendance_records = $result->fetch_all(MYSQLI_ASSOC);
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Attendance - ICBT FitConnect</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header {
            text-align: center;
            margin-bottom: 3rem;
            color: white;
        }

        .header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            border-left: 4px solid;
            backdrop-filter: blur(10px);
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }

        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border-color: #10b981;
            color: #065f46;
        }

        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border-color: #ef4444;
            color: #991b1b;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .card-header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
            padding: 2rem;
            position: relative;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="20" cy="20" r="2" fill="rgba(255,255,255,0.1)"/><circle cx="80" cy="40" r="1.5" fill="rgba(255,255,255,0.1)"/><circle cx="40" cy="70" r="1" fill="rgba(255,255,255,0.1)"/></svg>');
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            position: relative;
            z-index: 1;
        }

        .card-body {
            padding: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 1.5rem;
            border-radius: 16px;
            text-align: center;
            border: 1px solid rgba(148, 163, 184, 0.2);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #4f46e5;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #64748b;
            font-weight: 500;
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .table thead th {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
        }

        .table tbody tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .table tbody tr:hover {
            background: #e0f2fe;
            transform: scale(1.001);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .table tbody td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.875rem;
        }

        .status-badge {
            padding: 0.375rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-present {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .status-absent {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .status-excused {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .form-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .form-select, .form-input {
            padding: 0.5rem 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: white;
        }

        .form-select:focus, .form-input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(79, 70, 229, 0.3);
        }

        .back-link {
            text-align: center;
            margin-top: 3rem;
        }

        .back-link a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }

        .back-link a:hover {
            transform: translateX(-5px);
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .search-box {
            position: relative;
            margin-bottom: 2rem;
        }

        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            background: white;
            transition: all 0.2s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #64748b;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #64748b;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }

            .header h1 {
                font-size: 2rem;
            }

            .card-body {
                padding: 1rem;
            }

            .form-group {
                flex-direction: column;
                align-items: stretch;
            }

            .table {
                font-size: 0.75rem;
            }

            .table thead th,
            .table tbody td {
                padding: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-clipboard-check"></i> Attendance Management</h1>
            <p>Monitor and manage class attendance with ease</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Today's Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number" style="color: #10b981;"><?php echo $today_stats['Present']; ?></div>
                <div class="stat-label">Present Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ef4444;"><?php echo $today_stats['Absent']; ?></div>
                <div class="stat-label">Absent Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #f59e0b;"><?php echo $today_stats['Excused']; ?></div>
                <div class="stat-label">Excused Today</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $attendance_rate; ?>%</div>
                <div class="stat-label">Attendance Rate</div>
            </div>
        </div>

        <!-- Attendance Records -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> Attendance Records</h2>
            </div>
            <div class="card-body">
                <!-- Search Box -->
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Search by member name, class, or date..." id="searchInput">
                </div>

                <?php if (empty($attendance_records)): ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>No Attendance Records Found</h3>
                        <p>There are no attendance records to display at this time.</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table class="table" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th><i class="fas fa-calendar-alt"></i> Date</th>
                                    <th><i class="fas fa-user"></i> Member Name</th>
                                    <th><i class="fas fa-dumbbell"></i> Class</th>
                                    <th><i class="fas fa-clock"></i> Scheduled Time</th>
                                    <th><i class="fas fa-clipboard-check"></i> Status</th>
                                    <th><i class="fas fa-sign-in-alt"></i> Check-in Time</th>
                                    <th><i class="fas fa-cog"></i> Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['date']); ?></td>
                                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['title']); ?></td>
                                        <td><?php echo htmlspecialchars(date('h:i A', strtotime($record['schedule_time']))); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower($record['status']); ?>">
                                                <?php echo htmlspecialchars($record['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($record['check_in_time'] ?: 'N/A'); ?></td>
                                        <td>
                                            <form method="POST" class="form-group">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                                <input type="hidden" name="attendance_id" value="<?php echo $record['attendance_id']; ?>">
                                                <select name="status" class="form-select" onchange="this.form.submit()">
                                                    <option value="Present" <?php echo $record['status'] === 'Present' ? 'selected' : ''; ?>>Present</option>
                                                    <option value="Absent" <?php echo $record['status'] === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                                    <option value="Excused" <?php echo $record['status'] === 'Excused' ? 'selected' : ''; ?>>Excused</option>
                                                </select>
                                                <input type="time" name="check_in_time" value="<?php echo htmlspecialchars($record['check_in_time'] ?: date('H:i')); ?>" class="form-input">
                                                <input type="hidden" name="update_attendance" value="1">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Overall Summary Report -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-chart-bar"></i> Overall Attendance Summary</h2>
            </div>
            <div class="card-body">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number" style="color: #10b981;"><?php echo $overall_stats['Present']; ?></div>
                        <div class="stat-label">Total Present</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #ef4444;"><?php echo $overall_stats['Absent']; ?></div>
                        <div class="stat-label">Total Absent</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #f59e0b;"><?php echo $overall_stats['Excused']; ?></div>
                        <div class="stat-label">Total Excused</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" style="color: #8b5cf6;"><?php echo $total_records; ?></div>
                        <div class="stat-label">Total Records</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="back-link">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const table = document.getElementById('attendanceTable');
            
            if (!table) return; // Handle case when no records exist
            
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cells = row.getElementsByTagName('td');
                let found = false;

                for (let j = 0; j < cells.length - 1; j++) { // Exclude action column
                    if (cells[j].textContent.toLowerCase().includes(searchTerm)) {
                        found = true;
                        break;
                    }
                }

                row.style.display = found ? '' : 'none';
            }
        });

        // Add loading animation for form submissions
        document.addEventListener('submit', function(e) {
            const form = e.target;
            const select = form.querySelector('select[name="status"]');
            if (select) {
                select.disabled = true;
                select.style.opacity = '0.6';
                
                // Add a small loading indicator
                const loadingSpan = document.createElement('span');
                loadingSpan.innerHTML = ' <i class="fas fa-spinner fa-spin"></i>';
                loadingSpan.className = 'loading-indicator';
                select.parentNode.appendChild(loadingSpan);
            }
        });

        // Add smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>