<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments - ICBT FitConnect</title>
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
    </style>
</head>
<body class="bg-gray-50 font-sans min-h-screen">
    <!-- Header -->
    <header class="gradient-bg text-white shadow-lg">
        <div class="container mx-auto px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <i class="fas fa-money-check-alt text-2xl"></i>
                    <h1 class="text-2xl font-bold">Payment Management</h1>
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

        <!-- Payment Management -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <!-- Filter Card -->
            <div class="bg-white rounded-xl card-shadow">
                <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-filter text-xl"></i>
                        <h2 class="text-xl font-semibold">Filter Payments</h2>
                    </div>
                </div>
                <div class="p-6">
                    <form method="GET" action="manage_payments.php">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <label for="date" class="block text-sm font-medium text-gray-700">
                                    <i class="fas fa-calendar-day mr-2 text-gray-400"></i>Date
                                </label>
                                <input type="date" name="date" id="date" value="<?= $filter_date ?>"
                                       class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all">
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
            
            <!-- Record Payment Card -->
            <div class="bg-white rounded-xl card-shadow">
                <div class="bg-gradient-to-r from-green-600 to-teal-600 text-white p-6">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-user-plus text-xl"></i>
                        <h2 class="text-xl font-semibold">Record Payment</h2>
                    </div>
                </div>
                <div class="p-6">
                    <form method="POST" action="manage_payments.php">
                        <input type="hidden" name="action" value="record_payment">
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
                                <label for="amount" class="block text-sm text-gray-700">Amount</label>
                                <input type="number" name="amount" id="amount" required
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg input-focus transition-all" step="0.01">
                            </div>
                            
                            <button type="submit" class="btn-primary text-white px-6 py-3 rounded-lg font-medium w-full mt-2">
                                <i class="fas fa-check-circle mr-2"></i>Record Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Payment Records Table -->
        <div class="bg-white rounded-xl card-shadow overflow-hidden">
            <div class="bg-gradient-to-r from-gray-800 to-gray-700 text-white p-6">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <i class="fas fa-list text-xl"></i>
                        <h2 class="text-xl font-semibold">Payment Records</h2>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="relative">
                            <input type="text" id="searchPayments" placeholder="Search records..." 
                                   class="px-4 py-2 rounded-lg text-gray-800 pl-10 w-64">
                            <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="p-6">
                <div id="noPayments" class="text-center py-12 hidden">
                    <i class="fas fa-calendar-times text-6xl text-gray-300 mb-4"></i>
                    <p class="text-xl text-gray-500">No payment records found</p>
                    <p class="text-gray-400">Try adjusting your filters or record payments</p>
                </div>

                <div id="paymentsTable" class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-b border-gray-200">
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-user mr-2"></i>Member
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-calendar-day mr-2"></i>Date
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-dollar-sign mr-2"></i>Amount
                                </th>
                                <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                    <i class="fas fa-check-circle mr-2"></i>Status
                                </th>
                                <th class="text-right py-4 px-4 font-semibold text-gray-700">Actions</th>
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
                                            <p class="font-semibold text-gray-800"><?= htmlspecialchars($record['member_name']) ?></p>
                                        </td>
                                        <td class="py-4 px-4">
                                            <p class="text-gray-800"><?= date('M j, Y', strtotime($record['date'])) ?></p>
                                        </td>
                                        <td class="py-4 px-4">
                                            <p class="text-gray-800"><?= number_format($record['amount'], 2) ?></p>
                                        </td>
                                        <td class="py-4 px-4">
                                            <span class="status-<?= $record['status'] ?> px-3 py-1 rounded-full text-sm font-medium">
                                                <?= $record['status'] ?>
                                            </span>
                                        </td>
                                        <td class="py-4 px-4 text-right">
                                            <div class="flex justify-end space-x-2">
                                                <button onclick="editPayment(<?= $record['payment_id'] ?>, '<?= $record['status'] ?>')" 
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

    <!-- Edit Payment Modal -->
    <div id="editPaymentModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-xl card-shadow max-w-md w-full mx-4">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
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
            <div class="p-6">
                <form method="POST" action="manage_payments.php">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="payment_id" id="edit_payment_id">
                    
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="block text-sm font-medium text-gray-700">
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

        // Edit payment function
        function editPayment(id, currentStatus) {
            document.getElementById('edit_payment_id').value = id;
            document.getElementById('edit_status').value = currentStatus;
            document.getElementById('editPaymentModal').classList.remove('hidden');
        }

        // Close payment modal
        function closePaymentModal() {
            document.getElementById('editPaymentModal').classList.add('hidden');
        }

        // Search functionality for payment table
        document.getElementById('searchPayments').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#paymentsTableBody tr');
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
            document.getElementById('noPayments').classList.toggle('hidden', visibleRows > 0);
        });
    </script>
</body>
</html>