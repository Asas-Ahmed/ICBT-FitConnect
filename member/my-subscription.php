<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include PDO config

include('../includes/session-check.php');
checkRole(['member']);

// Initialize PDO connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Generate CSRF token if it's not set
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

        // Validate amount and payment method
        if ($amount && $amount > 0 && in_array($payment_method, ['cash', 'card', 'online'])) {
            $date = date('Y-m-d');
            $receipt_no = 'REC' . time() . rand(100, 999); // More unique receipt number
            $status = 'Pending'; // Admin will approve
            try {
                $stmt = $pdo->prepare("INSERT INTO payment (member_id, amount, payment_method, date, status, receipt_no) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $amount, $payment_method, $date, $status, $receipt_no]);
                $success = "Subscription renewal request submitted! Await admin approval.";
                file_put_contents('logs/payment.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} requested renewal {$receipt_no}\n", FILE_APPEND);
            } catch (PDOException $e) {
                $error = "Error submitting renewal request: " . $e->getMessage();
                file_put_contents('logs/payment_errors.log', "[" . date('Y-m-d H:i:s') . "] Error submitting renewal request: " . $e->getMessage() . "\n", FILE_APPEND);
            }
        } else {
            $error = "Invalid amount or payment method.";
        }
    }
}

// Fetch payment history
try {
    $stmt = $pdo->prepare("SELECT payment_id, amount, payment_method, date, status, receipt_no FROM payment WHERE member_id = ? ORDER BY date DESC");
    $stmt->execute([$user_id]);
    $payments = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching payment history: " . $e->getMessage();
    file_put_contents('logs/payment_errors.log', "[" . date('Y-m-d H:i:s') . "] Error fetching payment history: " . $e->getMessage() . "\n", FILE_APPEND);
}

// Check subscription status (active if a Paid payment exists within 30 days)
$subscription_status = 'Expired';
$latest_payment = null;
$expiration_date = null;
$current_plan = 'N/A';
$plan_details = [];
try {
    $stmt = $pdo->prepare("SELECT date, amount FROM payment WHERE member_id = ? AND status = 'Paid' ORDER BY date DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    if ($result) {
        $latest_payment = $result['date'];
        $amount = $result['amount'];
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
} catch (PDOException $e) {
    $error = "Error checking subscription status: " . $e->getMessage();
    file_put_contents('logs/payment_errors.log', "[" . date('Y-m-d H:i:s') . "] Error checking subscription status: " . $e->getMessage() . "\n", FILE_APPEND);
}

// Close the PDO connection (optional, as PDO will close automatically at the end of the script)
$pdo = null;
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-subscription.css" rel="stylesheet">
    <title>My Subscriptions | Member</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="member_sidenav">
                <!-- Member Dashboard Links -->
                <div class="member-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="my-profile.php">
                        <i class="fas fa-user"></i>
                        <span>My Profile</span>
                    </a>
                    <a href="my-subscription.php">
                        <i class="fas fa-id-card-alt"></i>
                        <span>My Subscription</span>
                    </a>
                    <a href="my-attendance.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>
                    <a href="my-workout.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Workout Plan</span>
                    </a>
                    <a href="my-nutrition.php">
                        <i class="fas fa-apple-alt"></i>
                        <span>Nutrition Plan</span>
                    </a>
                    <a href="my-progress.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Progress</span>
                    </a>
                    <a href="my-bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Bookings</span>
                    </a>
                    <a href="my-rewards.php">
                        <i class="fas fa-gift"></i>
                        <span>Rewards</span>
                    </a>
                    <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>

            <div class="min-h-screen gradient-bg">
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
                                            class="flex-1 btn-primary2 text-white py-4 px-6 rounded-lg font-semibold shadow-lg">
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
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>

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
        const sidenav = document.getElementById('member_sidenav');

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