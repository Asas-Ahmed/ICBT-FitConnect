<?php
session_start();
require_once '../config/db.php'; // Proper PDO config with error logging
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Initialize variables
$success = '';
$error = '';
$payments = [];
$members = [];
$stats = [];

// Handle Add Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $member_id = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);
    $date = filter_input(INPUT_POST, 'date', FILTER_SANITIZE_STRING);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    $valid_methods = ['cash', 'card', 'online'];
    $valid_statuses = ['Paid', 'Pending', 'Failed'];

    if ($member_id && $amount && in_array($payment_method, $valid_methods) && $date && in_array($status, $valid_statuses)) {
        try {
            $pdo->beginTransaction();

            // Generate unique receipt number
            $receipt_no = 'REC' . date('Ymd') . sprintf('%04d', rand(1000, 9999));
            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM payment WHERE receipt_no = ?");
            $check_stmt->execute([$receipt_no]);
            if ($check_stmt->fetchColumn() > 0) {
                $receipt_no = 'REC' . date('Ymd') . sprintf('%04d', rand(1000, 9999)) . time();
            }

            $stmt = $pdo->prepare("
                INSERT INTO payment (member_id, amount, payment_method, date, status, receipt_no) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$member_id, $amount, $payment_method, $date, $status, $receipt_no]);

            $pdo->commit();
            $success = "Payment record added successfully! Receipt No: " . $receipt_no;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Error adding payment: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields with valid data.";
    }
}

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    if ($payment_id && in_array($status, ['Paid', 'Pending', 'Failed'])) {
        try {
            $stmt = $pdo->prepare("UPDATE payment SET status = ? WHERE payment_id = ?");
            $stmt->execute([$status, $payment_id]);
            $success = "Payment status updated successfully!";
        } catch (PDOException $e) {
            $error = "Error updating payment: " . $e->getMessage();
        }
    } else {
        $error = "Invalid payment data provided.";
    }
}

// Handle Delete Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_payment'])) {
    $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);

    if ($payment_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM payment WHERE payment_id = ?");
            $stmt->execute([$payment_id]);
            $success = "Payment record deleted successfully!";
        } catch (PDOException $e) {
            $error = "Error deleting payment: " . $e->getMessage();
        }
    }
}

// Fetch Statistics
try {
    $stats_query = "
        SELECT 
            COUNT(*) as total_payments,
            COUNT(CASE WHEN status = 'Paid' THEN 1 END) as paid_count,
            COUNT(CASE WHEN status = 'Pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'Failed' THEN 1 END) as failed_count,
            COALESCE(SUM(CASE WHEN status = 'Paid' THEN amount ELSE 0 END), 0) as total_revenue,
            COALESCE(AVG(CASE WHEN status = 'Paid' THEN amount END), 0) as avg_payment,
            COUNT(CASE WHEN DATE(date) = CURDATE() THEN 1 END) as today_payments
        FROM payment
    ";
    $stats = $pdo->query($stats_query)->fetch();
} catch (PDOException $e) {
    $error = "Error fetching statistics: " . $e->getMessage();
}

// Fetch All Payments with Member Details
try {
    $payments_query = "
        SELECT 
            p.payment_id, 
            p.member_id, 
            p.amount, 
            p.payment_method, 
            p.date, 
            p.status, 
            p.receipt_no,
            u.name as member_name,
            u.email as member_email
        FROM payment p
        JOIN member m ON p.member_id = m.member_id
        JOIN users u ON m.user_id = u.user_id
        ORDER BY p.date DESC
    ";
    $payments = $pdo->query($payments_query)->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching payments: " . $e->getMessage();
}

// Fetch Active Members for Dropdown
try {
    $members_query = "
        SELECT 
            m.member_id, 
            u.name, 
            u.email
        FROM member m 
        JOIN users u ON m.user_id = u.user_id 
        WHERE u.status = 'active'
        ORDER BY u.name ASC
    ";
    $members = $pdo->query($members_query)->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching members: " . $e->getMessage();
}
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/animate.css@4.1.1/animate.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-subscriptions.css" rel="stylesheet">
    <title>Subscription Management | Admin</title>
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
            <div class="main-container">
                <!-- Enhanced Header -->
                <div class="floating-header">
                    <div class="container">
                        <div class="text-center animate__animated animate__fadeInDown">
                            <h1 class="page-title">
                                <i class="fas fa-credit-card me-3"></i>
                                Subscription Management
                            </h1>
                            <p class="page-subtitle">ICBT FitConnect - Advanced Subscription Administration</p>
                        </div>
                    </div>
                </div>

                <div class="container">
                    <!-- Alert Messages -->
                    <?php if ($success): ?>
                        <div class="alert alert-success-enhanced animate__animated animate__fadeInDown">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger-enhanced animate__animated animate__shakeX">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- Enhanced Statistics Grid -->
                    <div class="stats-grid animate__animated animate__fadeInUp">
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['total_payments'] ?? 0); ?></div>
                            <div class="stat-label">Total Subscriptions</div>
                            <small class="text-muted mt-2 d-block">
                                <i class="fas fa-calendar me-1"></i>
                                Today: <?php echo $stats['today_payments'] ?? 0; ?>
                            </small>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['paid_count'] ?? 0); ?></div>
                            <div class="stat-label">Active Subscriptions</div>
                            <small class="text-success mt-2 d-block">
                                <i class="fas fa-trending-up me-1"></i>
                                <?php echo $stats['total_payments'] > 0 ? round(($stats['paid_count'] / $stats['total_payments']) * 100, 1) : 0; ?>% Active Rate
                            </small>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-number">LKR <?php echo number_format($stats['total_revenue'] ?? 0, 2); ?></div>
                            <div class="stat-label">Total Revenue</div>
                            <small class="text-info mt-2 d-block">
                                <i class="fas fa-chart-line me-1"></i>
                                Avg: LKR <?php echo number_format($stats['avg_payment'] ?? 0, 2); ?>
                            </small>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-number"><?php echo number_format($stats['pending_count'] ?? 0); ?></div>
                            <div class="stat-label">Pending Payments</div>
                            <small class="text-warning mt-2 d-block">
                                <i class="fas fa-clock me-1"></i>
                                Failed: <?php echo $stats['failed_count'] ?? 0; ?>
                            </small>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Add Payment Form -->
                        <div class="col-lg-8">
                            <div class="enhanced-card animate__animated animate__fadeInLeft">
                                <div class="card-header-enhanced">
                                    <i class="fas fa-plus-circle me-2"></i>
                                    Add New Subscription Record
                                </div>
                                <div class="card-body p-4">
                                    <form method="POST" id="paymentForm" class="needs-validation" novalidate>
                                        <div class="row">
                                            <div class="col-md-6 mb-4">
                                                <label for="member_id" class="form-label fw-bold">
                                                    <i class="fas fa-user me-2 text-primary"></i>
                                                    Select Member
                                                </label>
                                                <select name="member_id" id="member_id" class="form-select form-select-enhanced" required>
                                                    <option value="">Choose a member...</option>
                                                    <?php foreach ($members as $member): ?>
                                                        <option value="<?php echo $member['member_id']; ?>" 
                                                                data-email="<?php echo htmlspecialchars($member['email']); ?>">
                                                            <?php echo htmlspecialchars($member['name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <div class="invalid-feedback">Please select a member.</div>
                                            </div>
                                            
                                            <div class="col-md-6 mb-4">
                                                <label for="plan" class="form-label fw-bold">
                                                    <i class="fas fa-shield-alt me-2 text-success"></i>
                                                    Subscription Plan
                                                </label>
                                                <select name="plan" id="plan" class="form-select form-select-enhanced" onchange="updateAmount(this)" required>
                                                    <option value="">Choose a plan...</option>
                                                    <option value="2000">Basic - Rs. 2,000 (Gym Access, Basic Workout Plan)</option>
                                                    <option value="3500">Standard - Rs. 3,500 (Full Week Access, Personalized Plan)</option>
                                                    <option value="5000">Premium - Rs. 5,000 (24/7 Access, Custom Plan)</option>
                                                </select>
                                                <div class="invalid-feedback">Please select a plan.</div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-4">
                                                <label for="amount" class="form-label fw-bold">
                                                    <i class="fas fa-money-bill me-2 text-success"></i>
                                                    Payment Amount (LKR)
                                                </label>
                                                <input type="number" name="amount" id="amount" class="form-control form-control-enhanced" 
                                                    step="0.01" min="0.01" required placeholder="0.00" readonly>
                                                <div class="invalid-feedback">Please enter a valid amount.</div>
                                            </div>
                                            
                                            <div class="col-md-4 mb-4">
                                                <label for="payment_method" class="form-label fw-bold">
                                                    <i class="fas fa-credit-card me-2 text-info"></i>
                                                    Payment Method
                                                </label>
                                                <select name="payment_method" id="payment_method" class="form-select form-select-enhanced" required>
                                                    <option value="">Select method...</option>
                                                    <option value="cash">💵 Cash</option>
                                                    <option value="card">💳 Debit/Credit Card</option>
                                                    <option value="online">🌐 Online Transfer</option>
                                                </select>
                                                <div class="invalid-feedback">Please select a payment method.</div>
                                            </div>
                                            
                                            <div class="col-md-4 mb-4">
                                                <label for="date" class="form-label fw-bold">
                                                    <i class="fas fa-calendar me-2 text-warning"></i>
                                                    Payment Date
                                                </label>
                                                <input type="date" name="date" id="date" class="form-control form-control-enhanced" required>
                                                <div class="invalid-feedback">Please select a date.</div>
                                            </div>
                                        </div>
                                        
                                        <div class="row">
                                            <div class="col-md-4 mb-4">
                                                <label for="status" class="form-label fw-bold">
                                                    <i class="fas fa-flag me-2 text-danger"></i>
                                                    Payment Status
                                                </label>
                                                <select name="status" id="status" class="form-select form-select-enhanced" required>
                                                    <option value="">Select status...</option>
                                                    <option value="Paid">✅ Paid</option>
                                                    <option value="Pending">⏳ Pending</option>
                                                    <option value="Failed">❌ Failed</option>
                                                </select>
                                                <div class="invalid-feedback">Please select a status.</div>
                                            </div>
                                        </div>
                                        
                                        <div class="text-end">
                                            <button type="reset" class="btn btn-enhanced btn-warning-enhanced me-3">
                                                <i class="fas fa-undo me-2"></i>
                                                Reset Form
                                            </button>
                                            <button type="submit" name="add_payment" class="btn btn-enhanced btn-primary-enhanced">
                                                <i class="fas fa-save me-2"></i>
                                                Add Subscription Record
                                            </button>
                                        </div>
                                    </form>
                                    <?php if ($success): ?>
                                        <div class="alert alert-success mt-3"><?= htmlspecialchars($success) ?></div>
                                    <?php endif; ?>
                                    <?php if ($error): ?>
                                        <div class="alert alert-danger mt-3"><?= htmlspecialchars($error) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity Sidebar -->
                        <div class="col-lg-4">
                            <div class="recent-activity animate__animated animate__fadeInRight">
                                <h5 class="fw-bold mb-4">
                                    <i class="fas fa-clock me-2 text-primary"></i>
                                    Recent Activity
                                </h5>
                                
                                <?php if (empty($recent_activity)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-inbox fa-2x text-muted mb-3"></i>
                                        <p class="text-muted">No recent activity</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($recent_activity as $activity): ?>
                                        <div class="activity-item">
                                            <div class="activity-icon <?php echo 'status-' . strtolower($activity['status']); ?>">
                                                <i class="fas fa-<?php echo $activity['status'] === 'Paid' ? 'check' : ($activity['status'] === 'Pending' ? 'clock' : 'times'); ?>"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold"><?php echo htmlspecialchars($activity['member_name']); ?></div>
                                                <div class="small text-muted">
                                                    LKR <?php echo number_format($activity['amount'], 2); ?> - 
                                                    <?php echo htmlspecialchars($activity['receipt_no']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter Bar -->
                    <div class="search-filter-bar animate__animated animate__fadeInUp">
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-0">
                                        <i class="fas fa-search text-muted"></i>
                                    </span>
                                    <input type="text" id="searchInput" class="form-control border-0 bg-light" 
                                        placeholder="Search subscriptions, members, receipts...">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <select id="statusFilter" class="form-select bg-light border-0">
                                    <option value="">All Status</option>
                                    <option value="Paid">Paid</option>
                                    <option value="Pending">Pending</option>
                                    <option value="Failed">Failed</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select id="methodFilter" class="form-select bg-light border-0">
                                    <option value="">All Methods</option>
                                    <option value="cash">Cash</option>
                                    <option value="card">Card</option>
                                    <option value="online">Online</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="date" id="dateFilter" class="form-control bg-light border-0">
                            </div>
                            <div class="col-md-2">
                                <button type="button" id="clearFilters" class="btn btn-enhanced btn-warning-enhanced w-100">
                                    <i class="fas fa-filter me-1"></i>
                                    Clear
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Enhanced Payments Table -->
                    <div class="enhanced-card animate__animated animate__fadeInUp">
                        <div class="card-header-enhanced">
                            <i class="fas fa-table me-2"></i>
                            Subscription Records
                            <span class="badge bg-light text-dark ms-2" id="recordCount">
                                <?php echo count($payments); ?> records
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-enhanced mb-0" id="paymentsTable">
                                    <thead>
                                        <tr>
                                            <th><i class="fas fa-receipt me-1"></i>Receipt</th>
                                            <th><i class="fas fa-user me-1"></i>Member</th>
                                            <th><i class="fas fa-shield-alt me-1"></i>Plan</th>
                                            <th><i class="fas fa-money-bill me-1"></i>Amount</th>
                                            <th><i class="fas fa-credit-card me-1"></i>Method</th>
                                            <th><i class="fas fa-calendar me-1"></i>Date</th>
                                            <th><i class="fas fa-flag me-1"></i>Status</th>
                                            <th><i class="fas fa-cogs me-1"></i>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($payments)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-5">
                                                    <div class="animate__animated animate__fadeIn">
                                                        <i class="fas fa-inbox fa-4x text-muted mb-4"></i>
                                                        <h5 class="text-muted">No subscription records found</h5>
                                                        <p class="text-muted">Start by adding your first subscription record above.</p>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($payments as $payment): ?>
                                                <?php
                                                $plan = 'N/A';
                                                if ($payment['amount'] == 2000) $plan = 'Basic';
                                                elseif ($payment['amount'] == 3500) $plan = 'Standard';
                                                elseif ($payment['amount'] == 5000) $plan = 'Premium';
                                                ?>
                                                <tr data-payment-id="<?php echo $payment['payment_id']; ?>">
                                                    <td>
                                                        <div class="fw-bold text-primary">
                                                            <?php echo htmlspecialchars($payment['receipt_no']); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                                style="width: 40px; height: 40px;">
                                                                <i class="fas fa-user text-white"></i>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold"><?php echo htmlspecialchars($payment['member_name']); ?></div>
                                                                <small class="text-muted"><?php echo htmlspecialchars($payment['member_email']); ?></small>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-info text-white">
                                                            <?php echo htmlspecialchars($plan); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="fw-bold text-success fs-5">
                                                            LKR <?php echo number_format($payment['amount'], 2); ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $method_icons = [
                                                            'cash' => ['💵', 'Cash'],
                                                            'card' => ['💳', 'Card'],
                                                            'online' => ['🌐', 'Online']
                                                        ];
                                                        $method = $payment['payment_method'];
                                                        $icon_data = $method_icons[$method] ?? ['💰', ucfirst($method)];
                                                        ?>
                                                        <span class="badge bg-secondary">
                                                            <?php echo $icon_data[0] . ' ' . $icon_data[1]; ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div><?php echo date('M d, Y', strtotime($payment['date'])); ?></div>
                                                        <small class="text-muted"><?php echo date('H:i A', strtotime($payment['date'])); ?></small>
                                                    </td>
                                                    <td>
                                                        <form method="POST" class="d-inline status-form">
                                                            <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                            <select name="status" onchange="updateStatus(this)" 
                                                                    class="form-select form-select-sm status-badge-enhanced status-<?php echo strtolower($payment['status']); ?>">
                                                                <option value="Paid" <?php echo $payment['status'] === 'Paid' ? 'selected' : ''; ?>>✅ Paid</option>
                                                                <option value="Pending" <?php echo $payment['status'] === 'Pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                                                <option value="Failed" <?php echo $payment['status'] === 'Failed' ? 'selected' : ''; ?>>❌ Failed</option>
                                                            </select>
                                                            <input type="hidden" name="update_status" value="1">
                                                        </form>
                                                    </td>
                                                    <td>
                                                        <div class="action-buttons">
                                                            <button class="btn btn-sm-enhanced btn-outline-primary" 
                                                                    onclick="viewPayment(<?php echo $payment['payment_id']; ?>)" 
                                                                    title="View Details">
                                                                <i class="fas fa-eye"></i>
                                                            </button>
                                                            <button class="btn btn-sm-enhanced btn-outline-success" 
                                                                    onclick="printReceipt('<?php echo $payment['receipt_no']; ?>')" 
                                                                    title="Print Receipt">
                                                                <i class="fas fa-print"></i>
                                                            </button>
                                                            <button class="btn btn-sm-enhanced btn-outline-info" 
                                                                    onclick="editPayment(<?php echo $payment['payment_id']; ?>)" 
                                                                    title="Edit Payment">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                            <form method="POST" class="d-inline" 
                                                                onsubmit="return confirm('Are you sure you want to delete this subscription record?')">
                                                                <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                                <button type="submit" name="delete_payment" 
                                                                        class="btn btn-sm-enhanced btn-outline-danger" 
                                                                        title="Delete Subscription">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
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
            </div>

            <!-- Floating Action Button -->
            <button class="floating-add-btn" onclick="scrollToForm()" title="Add New Subscription">
                <i class="fas fa-plus"></i>
            </button>

            <!-- Payment Details Modal -->
            <div class="modal fade" id="paymentDetailsModal" tabindex="-1">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title">
                                <i class="fas fa-receipt me-2"></i>
                                Subscription Details
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" id="paymentDetailsContent">
                            <!-- Content will be loaded dynamically -->
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->

    <!-- Pass PHP payment data to JavaScript before loading the external JS file -->
    <script>
        const paymentsData = <?php echo json_encode($payments); ?>;
    </script>

    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/admin/manage-subscriptions.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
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
        const sidenav = document.getElementById('admin_sidenav');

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
        function updateAmount(selectElement) {
            const amountInput = document.getElementById('amount');
            amountInput.value = selectElement.value; // Set the amount based on the selected plan
        }
    </script>
</body>
</html>