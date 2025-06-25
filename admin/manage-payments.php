<?php
session_start();
require_once '../config/db.php'; // Proper PDO config with error logging
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Handle the update action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $payment_id = $_POST['payment_id'];
    $status = $_POST['status'];

    try {
        $update_sql = "UPDATE payment SET status = :status WHERE payment_id = :payment_id";
        $update_stmt = $pdo->prepare($update_sql);
        $update_stmt->bindParam(':status', $status);
        $update_stmt->bindParam(':payment_id', $payment_id);
        $update_stmt->execute();

        // Optionally, set a success message
        $_SESSION['success_message'] = "Payment status updated successfully.";
    } catch (PDOException $e) {
        // Handle error
        $_SESSION['error_message'] = "Error updating payment status: " . $e->getMessage();
    }
}

// Initialize filter date variable
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

// Handle the record payment action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'record_payment') {
    $member_id = $_POST['member_id'];
    $amount = $_POST['amount'];
    $date = date('Y-m-d');

    try {
        $insert_sql = "INSERT INTO payment (member_id, amount, date, status) VALUES (:member_id, :amount, :date, 'Pending')";
        $insert_stmt = $pdo->prepare($insert_sql);
        $insert_stmt->bindParam(':member_id', $member_id);
        $insert_stmt->bindParam(':amount', $amount);
        $insert_stmt->bindParam(':date', $date);
        $insert_stmt->execute();

        // Optionally, set a success message
        $_SESSION['success_message'] = "Payment recorded successfully.";
    } catch (PDOException $e) {
        // Handle error
        $_SESSION['error_message'] = "Error recording payment: " . $e->getMessage();
    }
}

// Fetch payment records from the database with filtering
try {
    $sql = "SELECT p.payment_id, p.amount, p.date, p.status, u.name AS member_name 
            FROM payment p 
            JOIN member m ON p.member_id = m.member_id 
            JOIN users u ON m.user_id = u.user_id";

    // Add filtering condition if a date is provided
    if (!empty($filter_date)) {
        $sql .= " WHERE p.date = :filter_date";
    }

    $stmt = $pdo->prepare($sql);

    // Bind the filter date parameter if it exists
    if (!empty($filter_date)) {
        $stmt->bindParam(':filter_date', $filter_date);
    }

    $stmt->execute();
    $payment_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo 'Query failed: ' . $e->getMessage();
    $payment_records = []; // Ensure $payment_records is an empty array on error
}

// Fetch members for the dropdown
try {
    $members_sql = "SELECT m.member_id, u.name 
                    FROM member m 
                    JOIN users u ON m.user_id = u.user_id";
    $members_stmt = $pdo->prepare($members_sql);
    $members_stmt->execute();
    $members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo 'Query failed: ' . $e->getMessage();
    $members = [];
}
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-payments.css" rel="stylesheet">
    <title>Manage Payments | Admin</title>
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

        <main class="bg-light-bg font-sans min-h-screen">
            <!-- Header -->
            <header class="gradient-bg text-white shadow-lg">
                <div class="container mx-auto px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-money-check-alt text-2xl"></i>
                            <h1 class="text-2xl font-bold">Payment Management</h1>
                        </div>
                        <nav class="flex items-center space-x-4">
                            <a href="dashboard.php" class="flex items-center space-x-2 hover:bg-white hover:bg-opacity-20 px-3 py-2 rounded-lg transition-all">
                                <i class="fas fa-arrow-left"></i>
                                <span>Dashboard</span>
                            </a>
                        </nav>
                    </div>
                </div>
            </header>

            <div class="container mx-auto px-6 py-8">
                <div id="successAlert" class="hidden alert-success p-4 mb-6 rounded-r-lg shadow-md">
                    <div class="flex items-center">
                        <i class="fas fa-check-circle mr-3"></i>
                        <span id="successMessage"><?= isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '' ?></span>
                    </div>
                </div>
                
                <div id="errorAlert" class="hidden alert-error p-4 mb-6 rounded-r-lg shadow-md">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle mr-3"></i>
                        <span id="errorMessage"><?= isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '' ?></span>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                    <div class="bg-card-bg rounded-xl card-shadow">
                        <div class="gradient-card-header text-white p-6">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-filter text-xl"></i>
                                <h2 class="text-xl font-semibold">Filter Payments</h2>
                            </div>
                        </div>
                        <div class="p-6">
                            <form method="GET" action="">
                                <div class="space-y-4">
                                    <div class="space-y-2">
                                        <label for="date" class="block text-sm font-medium text-text-dark">
                                            <i class="fas fa-calendar-day mr-2 text-gray-400"></i>Date
                                        </label>
                                        <input type="date" name="date" id="date" value="<?= htmlspecialchars($filter_date) ?>"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all">
                                    </div>
                                    
                                    <div class="pt-2">
                                        <button type="submit" class="btn-primary2 text-white px-6 py-3 rounded-lg font-medium w-full">
                                            <i class="fas fa-search mr-2"></i>Apply Filters
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="bg-card-bg rounded-xl card-shadow">
                        <div class="gradient-card-header-alt text-white p-6">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-user-plus text-xl"></i>
                                <h2 class="text-xl font-semibold">Record Payment</h2>
                            </div>
                        </div>
                        <div class="p-6">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="record_payment">
                                <div class="space-y-3">
                                    <div class="space-y-1">
                                        <label for="member_id" class="block text-sm text-text-dark">Member</label>
                                        <select name="member_id" id="member_id" required
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus transition-all">
                                            <option value="">Select Member</option>
                                            <?php foreach ($members as $member): ?>
                                                <option value="<?= $member['member_id'] ?>"><?= htmlspecialchars($member['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="space-y-1">
                                        <label for="amount" class="block text-sm text-text-dark">Amount</label>
                                        <input type="number" name="amount" id="amount" required
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus transition-all" step="0.01">
                                    </div>
                                    
                                    <button type="submit" class="btn-primary2 text-white px-6 py-3 rounded-lg font-medium w-full mt-2">
                                        <i class="fas fa-check-circle mr-2"></i>Record Payment
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="bg-card-bg rounded-xl card-shadow overflow-hidden">
                    <div class="bg-dark-bg text-primary-color p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-list text-xl"></i>
                                <h2 class="text-xl font-semibold">Payment Records</h2>
                            </div>
                            <div class="flex items-center space-x-4">
                                <div class="relative">
                                    <input type="text" id="searchPayments" placeholder="Search records..."
                                        class="px-4 py-2 rounded-lg text-text-dark pl-10 w-64">
                                    <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="p-6 bg-light-bg">
                        <div id="noPayments" class="text-center py-12 hidden">
                            <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                            <p class="text-xl text-text-dark">No payment records found</p>
                            <p class="text-gray-400">Try adjusting your filters or record payments</p>
                        </div>

                        <div id="paymentsTable" class="overflow-x-auto">
                            <table class="min-w-full">
                                <thead>
                                    <tr class="border-b border-gray-200">
                                        <th class="text-left py-4 px-4 font-semibold text-text-dark">
                                            <i class="fas fa-user mr-2"></i>Member
                                        </th>
                                        <th class="text-left py-4 px-4 font-semibold text-text-dark">
                                            <i class="fas fa-calendar-day mr-2"></i>Date
                                        </th>
                                        <th class="text-left py-4 px-4 font-semibold text-text-dark">
                                            <i class="fas fa-dollar-sign mr-2"></i>Amount
                                        </th>
                                        <th class="text-left py-4 px-4 font-semibold text-text-dark">
                                            <i class="fas fa-check-circle mr-2"></i>Status
                                        </th>
                                        <th class="text-right py-4 px-4 font-semibold text-text-dark">Actions</th>
                                    </tr>
                                </thead>
                                <tbody id="paymentsTableBody">
                                    <?php if (empty($payment_records)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-8 text-gray-500">
                                                No payment records found for selected filters
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($payment_records as $record): ?>
                                            <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                                <td class="py-4 px-4">
                                                    <p class="font-semibold text-text-dark"><?= htmlspecialchars($record['member_name']) ?></p>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <p class="text-text-dark"><?= date('M j, Y', strtotime($record['date'])) ?></p>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <p class="text-text-dark"><?= number_format($record['amount'], 2) ?></p>
                                                </td>
                                                <td class="py-4 px-4">
                                                    <span class="status-<?= strtolower($record['status']) ?> px-3 py-1 rounded-full text-sm font-medium">
                                                        <?= $record['status'] ?>
                                                    </span>
                                                </td>
                                                <td class="py-4 px-4 text-right">
                                                    <div class="flex justify-end space-x-2">
                                                        <button onclick="editPayment(<?= $record['payment_id'] ?>, '<?= $record['status'] ?>')"
                                                                class="text-primary-color hover:bg-primary-color hover:bg-opacity-10 p-2 rounded-lg transition-all">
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

            <div id="editPaymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
                <div class="bg-card-bg rounded-xl card-shadow max-w-md w-full mx-4">
                    <div class="gradient-card-header text-white p-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-edit text-xl"></i>
                                <h2 class="text-xl font-semibold">Update Payment</h2>
                            </div>
                            <button onclick="closePaymentModal()" class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <div class="p-6 bg-light-bg">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="payment_id" id="edit_payment_id">
                            
                            <div class="space-y-4">
                                <div class="space-y-2">
                                    <label class="block text-sm font-medium text-text-dark">
                                        <i class="fas fa-check-circle mr-2 text-gray-400"></i>Status
                                    </label>
                                    <select name="status" id="edit_status"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" required>
                                        <option value="Paid">Paid</option>
                                        <option value="Pending">Pending</option>
                                        <option value="Failed">Failed</option>
                                    </select>
                                </div>
                                
                                <div class="pt-4 flex justify-end space-x-3">
                                    <button type="button" onclick="closePaymentModal()"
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
        </main>
        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/admin/manage-payments.js"></script>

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
    </script>

    <script>
        function editPayment(paymentId, status) {
            // Set the payment ID in the hidden input field
            document.getElementById('edit_payment_id').value = paymentId;

            // Set the status in the dropdown
            document.getElementById('edit_status').value = status;

            // Show the modal
            document.getElementById('editPaymentModal').classList.remove('hidden');
        }

        function closePaymentModal() {
            // Hide the modal
            document.getElementById('editPaymentModal').classList.add('hidden');
        }
    </script>
</body>
</html>