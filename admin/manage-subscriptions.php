<?php
session_start();

// Check if user is logged in and is an admin
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SESSION['status'] !== 'active') {
    //header("Location: login.php");
   // exit();
//}

// Database connection
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=fitconnect_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Handle form submission for adding a new payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $member_id = filter_input(INPUT_POST, 'member_id', FILTER_VALIDATE_INT);
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);
    $date = filter_input(INPUT_POST, 'date', FILTER_SANITIZE_STRING);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    if ($member_id && $amount && $payment_method && $date && $status) {
        try {
            $receipt_no = 'REC' . time(); // Generate a unique receipt number
            $stmt = $pdo->prepare("INSERT INTO payment (member_id, amount, payment_method, date, status, receipt_no) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$member_id, $amount, $payment_method, $date, $status, $receipt_no]);
            $success = "Payment added successfully!";
        } catch (PDOException $e) {
            $error = "Error adding payment: " . $e->getMessage();
        }
    } else {
        $error = "Please fill in all required fields.";
    }
}

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $payment_id = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

    if ($payment_id && $status) {
        try {
            $stmt = $pdo->prepare("UPDATE payment SET status = ? WHERE payment_id = ?");
            $stmt->execute([$status, $payment_id]);
            $success = "Payment status updated successfully!";
        } catch (PDOException $e) {
            $error = "Error updating payment: " . $e->getMessage();
        }
    } else {
        $error = "Invalid payment ID or status.";
    }
}

// Fetch all payments with member details
$stmt = $pdo->query("
    SELECT p.payment_id, p.member_id, p.amount, p.payment_method, p.date, p.status, p.receipt_no, u.name
    FROM payment p
    JOIN member m ON p.member_id = m.member_id
    JOIN users u ON m.member_id = u.user_id
    ORDER BY p.date DESC
");
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all members for the dropdown
$stmt = $pdo->query("SELECT m.member_id, u.name FROM member m JOIN users u ON m.member_id = u.user_id WHERE u.status = 'active'");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --icbt-primary: #1e40af;
            --icbt-secondary: #3b82f6;
            --icbt-accent: #06b6d4;
            --icbt-success: #10b981;
            --icbt-warning: #f59e0b;
            --icbt-danger: #ef4444;
            --icbt-dark: #1f2937;
            --icbt-light: #f8fafc;
            --icbt-gray: #64748b;
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 0;
            margin: 0;
        }

        .main-container {
            background: white;
            min-height: 100vh;
            box-shadow: 0 0 50px rgba(0,0,0,0.1);
        }

        .header {
            background: linear-gradient(135deg, var(--icbt-primary) 0%, var(--icbt-secondary) 100%);
            color: white;
            padding: 2rem 0;
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grid" width="10" height="10" patternUnits="userSpaceOnUse"><path d="M 10 0 L 0 0 0 10" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        .header-content {
            position: relative;
            z-index: 1;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .page-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 300;
        }

        .content-wrapper {
            padding: 3rem 0;
        }

        .card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .card-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-bottom: 2px solid var(--icbt-primary);
            padding: 1.5rem;
            font-weight: 600;
            font-size: 1.2rem;
            color: var(--icbt-dark);
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e2e8f0;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--icbt-primary);
            box-shadow: 0 0 0 0.2rem rgba(30, 64, 175, 0.25);
        }

        .form-label {
            font-weight: 600;
            color: var(--icbt-dark);
            margin-bottom: 0.5rem;
        }

        .btn {
            border-radius: 10px;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            border: none;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--icbt-primary) 0%, var(--icbt-secondary) 100%);
            box-shadow: 0 4px 15px rgba(30, 64, 175, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 64, 175, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--icbt-success) 0%, #059669 100%);
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--icbt-warning) 0%, #d97706 100%);
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--icbt-danger) 0%, #dc2626 100%);
        }

        .table {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }

        .table thead th {
            background: linear-gradient(135deg, var(--icbt-primary) 0%, var(--icbt-secondary) 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.85rem;
            border: none;
            padding: 1rem;
        }

        .table tbody tr {
            transition: all 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(30, 64, 175, 0.05);
            transform: scale(1.01);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0;
        }

        .status-badge {
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-paid {
            background: linear-gradient(135deg, var(--icbt-success) 0%, #059669 100%);
            color: white;
        }

        .status-pending {
            background: linear-gradient(135deg, var(--icbt-warning) 0%, #d97706 100%);
            color: white;
        }

        .status-failed {
            background: linear-gradient(135deg, var(--icbt-danger) 0%, #dc2626 100%);
            color: white;
        }

        .alert {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            font-weight: 500;
            margin-bottom: 2rem;
        }

        .alert-success {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%);
            color: var(--icbt-success);
            border-left: 4px solid var(--icbt-success);
        }

        .alert-danger {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
            color: var(--icbt-danger);
            border-left: 4px solid var(--icbt-danger);
        }

        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            margin-bottom: 2rem;
        }

        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .stats-label {
            font-size: 1rem;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-select-sm {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            font-size: 0.85rem;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 6px;
        }

        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .content-wrapper {
                padding: 2rem 0;
            }
            
            .table-responsive {
                border-radius: 12px;
            }
        }

        .loading-spinner {
            display: none;
        }

        .form-group {
            position: relative;
        }

        .form-icon {
            position: absolute;
            right: 15px;
            top: 38px;
            color: var(--icbt-gray);
        }
    </style>
</head>
<body>
    <div class="main-container">
        <!-- Header Section -->
        <div class="header">
            <div class="container">
                <div class="header-content text-center">
                    <h1 class="page-title">
                        <i class="fas fa-credit-card me-3"></i>
                        Subscription Management
                    </h1>
                    <p class="page-subtitle">ICBT FitConnect Payment Administration</p>
                </div>
            </div>
        </div>

        <!-- Content Section -->
        <div class="content-wrapper">
            <div class="container">
                <!-- Success/Error Messages -->
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count($payments); ?></div>
                            <div class="stats-label">Total Payments</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number">
                                <?php echo count(array_filter($payments, function($p) { return $p['status'] === 'Paid'; })); ?>
                            </div>
                            <div class="stats-label">Successful Payments</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number">
                                LKR <?php echo number_format(array_sum(array_column(array_filter($payments, function($p) { return $p['status'] === 'Paid'; }), 'amount')), 2); ?>
                            </div>
                            <div class="stats-label">Total Revenue</div>
                        </div>
                    </div>
                </div>

                <!-- Add Payment Form -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-plus-circle me-2"></i>
                        Add New Payment Record
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" id="paymentForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="form-group">
                                        <label for="member_id" class="form-label">
                                            <i class="fas fa-user me-1"></i>
                                            Select Member
                                        </label>
                                        <select name="member_id" id="member_id" class="form-select" required>
                                            <option value="">Choose a member...</option>
                                            <?php foreach ($members as $member): ?>
                                                <option value="<?php echo $member['member_id']; ?>">
                                                    <?php echo htmlspecialchars($member['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fas fa-chevron-down form-icon"></i>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="form-group">
                                        <label for="amount" class="form-label">
                                            <i class="fas fa-dollar-sign me-1"></i>
                                            Payment Amount (LKR)
                                        </label>
                                        <input type="number" name="amount" id="amount" class="form-control" step="0.01" required placeholder="0.00">
                                        <i class="fas fa-money-bill-wave form-icon"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <div class="form-group">
                                        <label for="payment_method" class="form-label">
                                            <i class="fas fa-credit-card me-1"></i>
                                            Payment Method
                                        </label>
                                        <select name="payment_method" id="payment_method" class="form-select" required>
                                            <option value="cash">💵 Cash</option>
                                            <option value="card">💳 Card</option>
                                            <option value="online">🌐 Online Transfer</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="form-group">
                                        <label for="date" class="form-label">
                                            <i class="fas fa-calendar me-1"></i>
                                            Payment Date
                                        </label>
                                        <input type="date" name="date" id="date" class="form-control" required>
                                        <i class="fas fa-calendar-alt form-icon"></i>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <div class="form-group">
                                        <label for="status" class="form-label">
                                            <i class="fas fa-flag me-1"></i>
                                            Payment Status
                                        </label>
                                        <select name="status" id="status" class="form-select" required>
                                            <option value="Paid">✅ Paid</option>
                                            <option value="Pending">⏳ Pending</option>
                                            <option value="Failed">❌ Failed</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="submit" name="add_payment" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Add Payment Record
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Payments Table -->
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-table me-2"></i>
                        Payment Records
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th><i class="fas fa-receipt me-1"></i>Receipt No</th>
                                        <th><i class="fas fa-user me-1"></i>Member</th>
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
                                            <td colspan="7" class="text-center py-5">
                                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No payment records found</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($payments as $payment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($payment['receipt_no']); ?></strong>
                                                </td>
                                                <td>
                                                    <i class="fas fa-user-circle me-2 text-primary"></i>
                                                    <?php echo htmlspecialchars($payment['name']); ?>
                                                </td>
                                                <td>
                                                    <strong>LKR <?php echo number_format($payment['amount'], 2); ?></strong>
                                                </td>
                                                <td>
                                                    <?php
                                                    $method_icons = [
                                                        'cash' => '💵',
                                                        'card' => '💳',
                                                        'online' => '🌐'
                                                    ];
                                                    echo $method_icons[$payment['payment_method']] . ' ' . ucfirst($payment['payment_method']);
                                                    ?>
                                                </td>
                                                <td><?php echo date('M d, Y', strtotime($payment['date'])); ?></td>
                                                <td>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="payment_id" value="<?php echo $payment['payment_id']; ?>">
                                                        <select name="status" onchange="this.form.submit()" class="form-select form-select-sm status-badge status-<?php echo strtolower($payment['status']); ?>">
                                                            <option value="Paid" <?php echo $payment['status'] === 'Paid' ? 'selected' : ''; ?>>✅ Paid</option>
                                                            <option value="Pending" <?php echo $payment['status'] === 'Pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                                                            <option value="Failed" <?php echo $payment['status'] === 'Failed' ? 'selected' : ''; ?>>❌ Failed</option>
                                                        </select>
                                                        <input type="hidden" name="update_status" value="1">
                                                    </form>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button class="btn btn-sm btn-outline-primary" title="View Details">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-secondary" title="Print Receipt">
                                                            <i class="fas fa-print"></i>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set today's date as default
        document.getElementById('date').valueAsDate = new Date();
        
        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const amount = document.getElementById('amount').value;
            if (amount <= 0) {
                e.preventDefault();
                alert('Please enter a valid amount greater than 0');
            }
        });

        // Add loading animation to form submission
        document.getElementById('paymentForm').addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            submitBtn.disabled = true;
        });

        // Smooth scroll animation for alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transform = 'translateY(-20px)';
                alert.style.opacity = '0';
                setTimeout(() => {
                    alert.style.transition = 'all 0.5s ease';
                    alert.style.transform = 'translateY(0)';
                    alert.style.opacity = '1';
                }, 100);
            });
        });
    </script>
</body>
</html>