<?php
session_start();

// Check if user is logged in and is a member
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member' || $_SESSION['status'] !== 'active') {
//    header("Location: login.php");
//    exit();
//}

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Handle subscription renewal request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['renew_subscription'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
        $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);

        if ($amount > 0 && in_array($payment_method, ['cash', 'card', 'online'])) {
            $date = date('Y-m-d');
            $receipt_no = 'REC' . time();
            $status = 'Pending'; // Admin will approve
            $stmt = $conn->prepare("INSERT INTO payment (member_id, amount, payment_method, date, status, receipt_no) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("idssss", $user_id, $amount, $payment_method, $date, $status, $receipt_no);
            if ($stmt->execute()) {
                $success = "Subscription renewal request submitted! Await admin approval.";
                file_put_contents('logs/payment.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} requested renewal {$receipt_no}\n", FILE_APPEND);
            } else {
                $error = "Error submitting renewal request.";
            }
            $stmt->close();
        } else {
            $error = "Invalid amount or payment method.";
        }
    }
}

// Fetch payment history
$stmt = $conn->prepare("SELECT payment_id, amount, payment_method, date, status, receipt_no FROM payment WHERE member_id = ? ORDER BY date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Check subscription status (active if a Paid payment exists within 30 days)
$subscription_status = 'Expired';
$latest_payment = null;
$expiration_date = null;
$current_plan = 'N/A';
$plan_details = [];
$stmt = $conn->prepare("SELECT date, amount FROM payment WHERE member_id = ? AND status = 'Paid' ORDER BY date DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $latest_payment = $row['date'];
    $amount = $row['amount'];
    $expiration_date = date('Y-m-d', strtotime($latest_payment . ' +30 days'));
    if (strtotime($expiration_date) >= strtotime(date('Y-m-d'))) {
        $subscription_status = 'Active';
    }
    // Determine plan based on amount
    if ($amount == 2000) {
        $current_plan = 'Basic';
        $plan_details = ['Gym Access', 'Basic Workout Plan', 'Manual Check-in', 'Personal Trainer', 'Nutrition Plan'];
    } elseif ($amount == 3500) {
        $current_plan = 'Standard';
        $plan_details = ['Full Week Gym Access', 'Personalized Workout Plan', 'QR Code Check-in', 'Group Training Sessions', 'Personal Trainer', 'Nutrition Plan'];
    } elseif ($amount == 5000) {
        $current_plan = 'Premium';
        $plan_details = ['24/7 Gym Access', 'Custom Nutrition Plan', 'Dedicated Personal Trainer', 'Advanced Progress Tracking', 'Priority Booking', 'Nutrition Plan'];
    }
}
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Subscriptions - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #1e40af 0%, #dc2626 100%);
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .status-active {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }
        .status-expired {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }
        .btn-primary {
            background: linear-gradient(135deg, #1e40af, #1d4ed8);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            transform: translateY(-2px);
        }
        .table-row:nth-child(even) {
            background: rgba(59, 130, 246, 0.05);
        }
        .table-row:hover {
            background: rgba(59, 130, 246, 0.1);
        }
    </style>
</head>
<body class="min-h-screen gradient-bg">
    <!-- Header -->
    <div class="glass-effect sticky top-0 z-50">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-dumbbell text-2xl text-white"></i>
                    <h1 class="text-2xl font-bold text-white">ICBT FitConnect</h1>
                </div>
                <nav class="flex items-center space-x-6">
                    <a href="dashboard.php" class="text-white hover:text-blue-200 transition-colors">
                        <i class="fas fa-home mr-2"></i>Dashboard
                    </a>
                    <a href="profile.php" class="text-white hover:text-blue-200 transition-colors">
                        <i class="fas fa-user mr-2"></i>Profile
                    </a>
                </nav>
            </div>
        </div>
    </div>

    <div class="container mx-auto p-6">
        <!-- Page Title -->
        <div class="text-center mb-8">
            <h2 class="text-4xl font-bold text-white mb-2">My Subscriptions</h2>
            <p class="text-blue-100">Manage your fitness journey with ease</p>
        </div>

        <!-- Success/Error Messages -->
        <?php if ($success): ?>
            <div class="bg-green-500 text-white p-4 rounded-lg mb-6 card-hover">
                <div class="flex items-center">
                    <i class="fas fa-check-circle mr-3"></i>
                    <p><?php echo htmlspecialchars($success); ?></p>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-500 text-white p-4 rounded-lg mb-6 card-hover">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle mr-3"></i>
                    <p><?php echo htmlspecialchars($error); ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Subscription Status Card -->
        <div class="max-w-6xl mx-auto mb-8">
            <div class="bg-white rounded-2xl shadow-2xl p-8 card-hover">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-gray-800">Subscription Status</h3>
                    <i class="fas fa-crown text-yellow-500 text-3xl"></i>
                </div>
                
                <div class="grid md:grid-cols-4 gap-6">
                    <!-- Current Status -->
                    <div class="text-center">
                        <div class="<?php echo $subscription_status === 'Active' ? 'status-active' : 'status-expired'; ?> rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4">
                            <i class="fas <?php echo $subscription_status === 'Active' ? 'fa-check' : 'fa-times'; ?> text-3xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($subscription_status); ?></h4>
                        <p class="text-gray-600">Current Status</p>
                    </div>
                    
                    <!-- Current Plan -->
                    <div class="text-center">
                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4 text-white">
                            <i class="fas fa-shield-alt text-3xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($current_plan); ?></h4>
                        <p class="text-gray-600">Current Plan</p>
                    </div>
                    
                    <!-- Last Payment -->
                    <div class="text-center">
                        <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4 text-white">
                            <i class="fas fa-calendar-alt text-3xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-gray-800">
                            <?php echo $latest_payment ? htmlspecialchars($latest_payment) : 'No Payment'; ?>
                        </h4>
                        <p class="text-gray-600">Last Payment</p>
                    </div>
                    
                    <!-- Expires On -->
                    <div class="text-center">
                        <div class="bg-gradient-to-r from-red-500 to-pink-600 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-4 text-white">
                            <i class="fas fa-clock text-3xl"></i>
                        </div>
                        <h4 class="text-xl font-bold text-gray-800">
                            <?php echo $expiration_date ? htmlspecialchars($expiration_date) : 'N/A'; ?>
                        </h4>
                        <p class="text-gray-600">Expires On</p>
                    </div>
                </div>
                
                <!-- Plan Details -->
                <?php if ($current_plan !== 'N/A'): ?>
                    <div class="mt-6">
                        <h4 class="text-lg font-semibold text-gray-800 mb-2">Plan Includes:</h4>
                        <ul class="list-disc list-inside text-gray-600">
                            <?php foreach ($plan_details as $detail): ?>
                                <li><?php echo htmlspecialchars($detail); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Renew Subscription Form -->
        <div class="max-w-6xl mx-auto mb-8">
            <div class="bg-white rounded-2xl shadow-2xl p-8 card-hover">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-gray-800">Renew Subscription</h3>
                    <i class="fas fa-credit-card text-blue-600 text-3xl"></i>
                </div>
                
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-dollar-sign mr-2 text-green-600"></i>Amount
                            </label>
                            <div class="relative">
                                <select name="amount"
                                        class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-colors"
                                        required>
                                    <option value="2000">Rs. 2,000 - Basic</option>
                                    <option value="3500">Rs. 3,500 - Standard</option>
                                    <option value="5000">Rs. 5,000 - Premium</option>
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-payment mr-2 text-purple-600"></i>Payment Method
                            </label>
                            <select name="payment_method" class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-colors" required>
                                <option value="cash">💵 Cash</option>
                                <option value="card">💳 Credit/Debit Card</option>
                                <option value="online">🌐 Online Payment</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row gap-4">
                        <button type="submit" 
                                name="renew_subscription"
                                class="flex-1 btn-primary text-white py-4 px-6 rounded-lg font-semibold shadow-lg">
                            <i class="fas fa-paper-plane mr-2"></i>
                            Submit Renewal Request
                        </button>
                        <button type="button" 
                                onclick="window.location.href='dashboard.php'"
                                class="flex-1 btn-secondary text-white py-4 px-6 rounded-lg font-semibold shadow-lg">
                            <i class="fas fa-times mr-2"></i>
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Payment History -->
        <div class="max-w-6xl mx-auto">
            <div class="bg-white rounded-2xl shadow-2xl p-8 card-hover">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-2xl font-bold text-gray-800">Payment History</h3>
                    <i class="fas fa-history text-indigo-600 text-3xl"></i>
                </div>
                
                <?php if (empty($payments)): ?>
                    <div class="text-center py-12">
                        <i class="fas fa-receipt text-6xl text-gray-300 mb-4"></i>
                        <p class="text-xl text-gray-600">No payment records found.</p>
                        <p class="text-gray-500">Your payment history will appear here once you make your first payment.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gradient-to-r from-blue-600 to-red-600 text-white">
                                    <th class="py-4 px-6 text-left rounded-tl-lg">
                                        <i class="fas fa-receipt mr-2"></i>Receipt No
                                    </th>
                                    <th class="py-4 px-6 text-left">
                                        <i class="fas fa-dollar-sign mr-2"></i>Amount
                                    </th>
                                    <th class="py-4 px-6 text-left">
                                        <i class="fas fa-credit-card mr-2"></i>Method
                                    </th>
                                    <th class="py-4 px-6 text-left">
                                        <i class="fas fa-calendar mr-2"></i>Date
                                    </th>
                                    <th class="py-4 px-6 text-left rounded-tr-lg">
                                        <i class="fas fa-info-circle mr-2"></i>Status
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr class="table-row border-b border-gray-100">
                                        <td class="py-4 px-6 font-mono text-sm"><?php echo htmlspecialchars($payment['receipt_no']); ?></td>
                                        <td class="py-4 px-6 font-bold text-green-600">Rs. <?php echo number_format($payment['amount'], 2); ?></td>
                                        <td class="py-4 px-6">
                                            <?php
                                            $method_icons = [
                                                'cash' => '💵',
                                                'card' => '💳',
                                                'online' => '🌐'
                                            ];
                                            $method_colors = [
                                                'cash' => 'bg-green-100 text-green-800',
                                                'card' => 'bg-blue-100 text-blue-800',
                                                'online' => 'bg-purple-100 text-purple-800'
                                            ];
                                            $icon = $method_icons[$payment['payment_method']] ?? '💳';
                                            $color = $method_colors[$payment['payment_method']] ?? 'bg-gray-100 text-gray-800';
                                            ?>
                                            <span class="<?php echo $color; ?> px-3 py-1 rounded-full text-sm">
                                                <?php echo $icon . ' ' . ucfirst(htmlspecialchars($payment['payment_method'])); ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-6"><?php echo htmlspecialchars($payment['date']); ?></td>
                                        <td class="py-4 px-6">
                                            <?php
                                            $status_colors = [
                                                'Paid' => 'bg-green-100 text-green-800',
                                                'Pending' => 'bg-yellow-100 text-yellow-800',
                                                'Cancelled' => 'bg-red-100 text-red-800',
                                                'Rejected' => 'bg-red-100 text-red-800'
                                            ];
                                            $status_icons = [
                                                'Paid' => '✅',
                                                'Pending' => '⏳',
                                                'Cancelled' => '❌',
                                                'Rejected' => '❌'
                                            ];
                                            $color = $status_colors[$payment['status']] ?? 'bg-gray-100 text-gray-800';
                                            $icon = $status_icons[$payment['status']] ?? '❓';
                                            ?>
                                            <span class="<?php echo $color; ?> px-3 py-1 rounded-full text-sm font-semibold">
                                                <?php echo $icon . ' ' . htmlspecialchars($payment['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                
                <div class="mt-8 text-center">
                    <a href="dashboard.php" class="inline-flex items-center text-blue-600 hover:text-red-600 font-semibold transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Back to Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="mt-16 glass-effect">
        <div class="container mx-auto px-6 py-8">
            <div class="text-center text-white">
                <p>&copy; <?php echo date('Y'); ?> ICBT FitConnect. All rights reserved.</p>
                <div class="flex justify-center space-x-6 mt-4">
                    <a href="#" class="hover:text-blue-200 transition-colors">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="#" class="hover:text-blue-200 transition-colors">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="#" class="hover:text-blue-200 transition-colors">
                        <i class="fab fa-instagram"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <script>
        // Add some interactive functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to cards
            const cards = document.querySelectorAll('.card-hover');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
        });
    </script>
</body>
</html>