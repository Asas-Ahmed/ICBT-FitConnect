<?php
session_start();

// Uncomment these lines when authentication is ready
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' || $_SESSION['status'] !== 'active') {
//     header("Location: login.php");
//     exit();
// }

// Database connection with error handling
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=fitconnect_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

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
            
            // Check if receipt number exists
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

    if ($payment_id && $status && in_array($status, ['Paid', 'Pending', 'Failed'])) {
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
        JOIN users u ON m.member_id = u.user_id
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
        JOIN users u ON m.member_id = u.user_id 
        WHERE u.status = 'active'
        ORDER BY u.name ASC
    ";
    $members = $pdo->query($members_query)->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching members: " . $e->getMessage();
}

// Fetch Recent Activity
try {
    $recent_activity = $pdo->query("
        SELECT 
            p.receipt_no,
            u.name as member_name,
            p.amount,
            p.status
        FROM payment p
        JOIN member m ON p.member_id = m.member_id
        JOIN users u ON m.member_id = u.user_id
        ORDER BY p.date DESC
        LIMIT 5
    ")->fetchAll();
} catch (PDOException $e) {
    $recent_activity = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subscription Management - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/animate.css@4.1.1/animate.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fdbb2d 0%, #22c1c3 100%);
            --danger-gradient: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            --dark-gradient: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            --glass-bg: rgba(255, 255, 255, 0.25);
            --glass-border: rgba(255, 255, 255, 0.18);
            --shadow-soft: 0 8px 32px rgba(31, 38, 135, 0.37);
            --shadow-hard: 0 15px 35px rgba(31, 38, 135, 0.5);
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: var(--primary-gradient);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .glass-morphism {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid var(--glass-border);
            box-shadow: var(--shadow-soft);
        }

        .main-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            min-height: 100vh;
            position: relative;
        }

        .floating-header {
            background: var(--primary-gradient);
            padding: 3rem 0;
            position: relative;
            overflow: hidden;
            border-radius: 0 0 50px 50px;
            margin-bottom: 2rem;
        }

        .floating-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .floating-header::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            animation: float 8s ease-in-out infinite reverse;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        .page-title {
            font-size: 3rem;
            font-weight: 800;
            color: white;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
            position: relative;
            z-index: 2;
        }

        .page-subtitle {
            font-size: 1.2rem;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 300;
            position: relative;
            z-index: 2;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            border: 1px solid var(--glass-border);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-hard);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .enhanced-card {
            background: white;
            border-radius: 25px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            border: none;
            overflow: hidden;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }

        .enhanced-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }

        .card-header-enhanced {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem 2rem;
            font-weight: 700;
            font-size: 1.3rem;
            border: none;
            position: relative;
        }

        .card-header-enhanced::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, rgba(255,255,255,0.3) 0%, rgba(255,255,255,0.7) 50%, rgba(255,255,255,0.3) 100%);
        }

        .form-control-enhanced, .form-select-enhanced {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 1rem 1.5rem;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(248, 249, 250, 0.8);
        }

        .form-control-enhanced:focus, .form-select-enhanced:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
            background: white;
        }

        .btn-enhanced {
            border-radius: 15px;
            padding: 1rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-enhanced::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .btn-enhanced:hover::before {
            left: 100%;
        }

        .btn-primary-enhanced {
            background: var(--primary-gradient);
            color: white;
        }

        .btn-success-enhanced {
            background: var(--success-gradient);
            color: white;
        }

        .btn-warning-enhanced {
            background: var(--warning-gradient);
            color: white;
        }

        .btn-danger-enhanced {
            background: var(--danger-gradient);
            color: white;
        }

        .table-enhanced {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .table-enhanced thead th {
            background: var(--primary-gradient);
            color: white;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 1.5rem 1rem;
            border: none;
            font-size: 0.85rem;
        }

        .table-enhanced tbody tr {
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .table-enhanced tbody tr:hover {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            transform: scale(1.01);
        }

        .table-enhanced td {
            padding: 1.5rem 1rem;
            vertical-align: middle;
            border: none;
        }

        .status-badge-enhanced {
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 100px;
        }

        .status-paid { background: var(--success-gradient); color: white; }
        .status-pending { background: var(--warning-gradient); color: white; }
        .status-failed { background: var(--danger-gradient); color: white; }

        .alert-enhanced {
            border-radius: 20px;
            border: none;
            padding: 1.5rem 2rem;
            margin-bottom: 2rem;
            font-weight: 500;
            animation: slideInDown 0.5s ease;
        }

        .alert-success-enhanced {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%);
            color: #065f46;
            border-left: 5px solid #10b981;
        }

        .alert-danger-enhanced {
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.1) 0%, rgba(220, 38, 38, 0.1) 100%);
            color: #991b1b;
            border-left: 5px solid #ef4444;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
        }

        .btn-sm-enhanced {
            padding: 0.6rem 1rem;
            font-size: 0.8rem;
            border-radius: 10px;
            border: none;
            transition: all 0.3s ease;
        }

        .floating-add-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--secondary-gradient);
            color: white;
            border: none;
            font-size: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .floating-add-btn:hover {
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
        }

        .recent-activity {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid var(--glass-border);
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            background: rgba(102, 126, 234, 0.05);
            border-radius: 10px;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .page-title {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .floating-add-btn {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                font-size: 1.2rem;
            }
        }

        .search-filter-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            display: none;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Set today's date as default
            document.getElementById('date').valueAsDate = new Date();
            
            // Initialize tooltips
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                });
            }, 5000);
        });

        // Form Validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        } else {
                            showLoading();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Loading Animation
        function showLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
            const submitBtn = document.querySelector('button[name="add_payment"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            submitBtn.disabled = true;
        }

        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }

        // Status Update
        function updateStatus(selectElement) {
            showLoading();
            const form = selectElement.closest('form');
            
            // Add confirmation for certain status changes
            const currentStatus = selectElement.value;
            if (currentStatus === 'Failed') {
                if (!confirm(`Are you sure you want to mark this subscription as ${currentStatus}?`)) {
                    selectElement.selectedIndex = 0; // Reset to previous value
                    hideLoading();
                    return;
                }
            }
            
            form.submit();
        }

        // Scroll to Form
        function scrollToForm() {
            document.getElementById('paymentForm').scrollIntoView({ 
                behavior: 'smooth',
                block: 'start'
            });
            document.getElementById('member_id').focus();
        }

        // Update Amount based on Plan
        function updateAmount(selectElement) {
            const amountInput = document.getElementById('amount');
            const selectedValue = selectElement.value;
            amountInput.value = selectedValue || '0.00';
        }

        // Search and Filter Functionality
        document.getElementById('searchInput').addEventListener('input', filterTable);
        document.getElementById('statusFilter').addEventListener('change', filterTable);
        document.getElementById('methodFilter').addEventListener('change', filterTable);
        document.getElementById('dateFilter').addEventListener('change', filterTable);

        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value;
            const methodFilter = document.getElementById('methodFilter').value;
            const dateFilter = document.getElementById('dateFilter').value;
            
            const table = document.getElementById('paymentsTable');
            const tbody = table.getElementsByTagName('tbody')[0];
            const rows = tbody.getElementsByTagName('tr');
            
            let visibleCount = 0;
            
            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                if (row.children.length === 1) continue; // Skip empty state row
                
                const receipt = row.children[0].textContent.toLowerCase();
                const member = row.children[1].textContent.toLowerCase();
                const method = row.children[4].textContent.toLowerCase();
                const date = row.children[5].textContent;
                const status = row.children[6].querySelector('select').value;
                
                let showRow = true;
                
                // Search filter
                if (searchTerm && !receipt.includes(searchTerm) && !member.includes(searchTerm)) {
                    showRow = false;
                }
                
                // Status filter
                if (statusFilter && status !== statusFilter) {
                    showRow = false;
                }
                
                // Method filter
                if (methodFilter && !method.includes(methodFilter)) {
                    showRow = false;
                }
                
                // Date filter
                if (dateFilter && !date.includes(formatDate(dateFilter))) {
                    showRow = false;
                }
                
                row.style.display = showRow ? '' : 'none';
                if (showRow) visibleCount++;
            }
            
            document.getElementById('recordCount').textContent = `${visibleCount} records`;
        }

        // Clear Filters
        document.getElementById('clearFilters').addEventListener('click', function() {
            document.getElementById('searchInput').value = '';
            document.getElementById('statusFilter').value = '';
            document.getElementById('methodFilter').value = '';
            document.getElementById('dateFilter').value = '';
            filterTable();
        });

        // Helper function to format date
        function formatDate(dateStr) {
            const date = new Date(dateStr);
            return date.toLocaleDateString('en-US', { 
                month: 'short', 
                day: '2-digit', 
                year: 'numeric' 
            });
        }

        // View Payment Details
        function viewPayment(paymentId) {
            const modal = new bootstrap.Modal(document.getElementById('paymentDetailsModal'));
            document.getElementById('paymentDetailsContent').innerHTML = `
                <div class="text-center py-4">
                    <i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>
                    <p>Loading subscription details...</p>
                </div>
            `;
            modal.show();
            
            // Simulate loading
            setTimeout(() => {
                // Fetch payment data dynamically (simulated here)
                const payment = <?php echo json_encode($payments); ?>.find(p => p.payment_id == paymentId) || {};
                const plan = payment.amount == 2000 ? 'Basic' : (payment.amount == 3500 ? 'Standard' : (payment.amount == 5000 ? 'Premium' : 'N/A'));
                document.getElementById('paymentDetailsContent').innerHTML = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold">Subscription Information</h6>
                            <p><strong>Payment ID:</strong> ${paymentId}</p>
                            <p><strong>Receipt No:</strong> ${payment.receipt_no || 'REC' + paymentId + '2025'}</p>
                            <p><strong>Plan:</strong> ${plan}</p>
                            <p><strong>Status:</strong> <span class="badge ${payment.status === 'Paid' ? 'bg-success' : (payment.status === 'Pending' ? 'bg-warning' : 'bg-danger')}">${payment.status || 'N/A'}</span></p>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold">Member Information</h6>
                            <p><strong>Name:</strong> ${payment.member_name || 'N/A'}</p>
                            <p><strong>Email:</strong> ${payment.member_email || 'N/A'}</p>
                        </div>
                    </div>
                    <hr>
                    <div class="text-end">
                        <button class="btn btn-primary" onclick="printReceipt('${payment.receipt_no || 'REC' + paymentId + '2025'}')">
                            <i class="fas fa-print me-2"></i>Print Receipt
                        </button>
                    </div>
                `;
            }, 1000);
        }

        // Print Receipt
        function printReceipt(receiptNo) {
            window.open(`print-receipt.php?receipt=${receiptNo}`, '_blank');
        }

        // Edit Payment
        function editPayment(paymentId) {
            alert('Edit functionality would be implemented here for Subscription ID: ' + paymentId);
        }

        // Form reset confirmation
        document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>