<?php
session_start();
require_once '../config/db.php'; // Uses PDO

include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Set timezone explicitly
date_default_timezone_set('Asia/Colombo');

// Generate CSRF token if not already set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = $error = '';

// Handle attendance update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_attendance'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $attendance_id = filter_input(INPUT_POST, 'attendance_id', FILTER_VALIDATE_INT);
        $status_raw = filter_input(INPUT_POST, 'status', FILTER_UNSAFE_RAW);
        $check_in_time = filter_input(INPUT_POST, 'check_in_time', FILTER_UNSAFE_RAW);

        // Sanitize and validate manually
        $status = htmlspecialchars(trim($status_raw), ENT_QUOTES, 'UTF-8');
        $check_in_time = htmlspecialchars(trim($check_in_time), ENT_QUOTES, 'UTF-8');

        if ($attendance_id && in_array($status, ['Present', 'Absent', 'Excused']) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $check_in_time)) {
            // Proceed with the update logic
            $stmt = $pdo->prepare("UPDATE attendance SET status = ?, check_in_time = ? WHERE attendance_id = ?");
            if ($stmt->execute([$status, $check_in_time, $attendance_id])) {
                $success = "Attendance updated successfully!";
                // Log the update
            } else {
                $error = "Error updating attendance.";
            }
        } else {
            $error = "Invalid input data.";
        }
    }
}


// Get today's date
$today = date('Y-m-d');

// Fetch today's attendance stats
$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM attendance WHERE DATE(date) = ? GROUP BY status");
$stmt->execute([$today]);
$today_stats = ['Present' => 0, 'Absent' => 0, 'Excused' => 0];
foreach ($stmt->fetchAll() as $row) {
    $status = $row['status'];
    if (isset($today_stats[$status])) {
        $today_stats[$status] = (int)$row['count'];
    }
}

// Attendance rate
$total_today = array_sum($today_stats);
$attendance_rate = $total_today > 0 ? round(($today_stats['Present'] / $total_today) * 100) : 0;

// Overall summary stats
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM attendance GROUP BY status");
$overall_stats = ['Present' => 0, 'Absent' => 0, 'Excused' => 0];
$total_records = 0;
foreach ($stmt as $row) {
    $status = $row['status'];
    $count = (int)$row['count'];
    if (isset($overall_stats[$status])) {
        $overall_stats[$status] = $count;
        $total_records += $count;
    }
}

// Fetch attendance records
$stmt = $pdo->query("
    SELECT a.attendance_id, a.member_id, a.class_id, a.date, a.status, a.check_in_time,
           u.name, c.title, c.schedule_time
    FROM attendance a
    JOIN member m ON a.member_id = m.member_id
    JOIN users u ON m.member_id = u.user_id
    JOIN classsession c ON a.class_id = c.class_id
    ORDER BY a.date DESC, a.attendance_id DESC
");
$attendance_records = $stmt->fetchAll();
?>

<?php include('../includes/header.php'); ?>
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-attendance.css" rel="stylesheet">
    <title>Manage Attendance | Admin</title>
</head>
<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <div class="sidenav" id="admin_sidenav">
        <!-- Admin Dashboard Links -->
            <div class="admin-links">
                <a href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="manage-members.php">
                    <i class="fas fa-user-friends"></i>
                    <span>Manage Members</span>
                </a>
                <a href="manage-trainers.php">
                    <i class="fas fa-user-tie"></i>
                    <span>Manage Trainers</span>
                </a>
                <a href="manage-classes.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Manage Classes</span>
                </a>
                <a href="manage-attendance.php">
                    <i class="fas fa-clipboard-check"></i>
                    <span>Attendance Records</span>
                </a>
                <a href="manage-subscriptions.php">
                    <i class="fas fa-id-card-alt"></i>
                    <span>Subscriptions</span>
                </a>
                <a href="manage-payments.php">
                    <i class="fas fa-credit-card"></i>
                    <span>Payments</span>
                </a>
                <a href="manage-store.php">
                    <i class="fas fa-store"></i>
                    <span>Store</span>
                </a>
                <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- Main content -->
        <main>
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
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/admin/manage-attendance.js"></script>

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
        document.addEventListener("DOMContentLoaded", function () {
            const sidenav = document.getElementById('member_sidenav');

            if (sidenav) {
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
            } else {
                console.error('Element with ID "member_sidenav" not found.');
            }
        });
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