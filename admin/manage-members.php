<?php
session_start();
require_once '../config/db.php'; // Includes $pdo PDO instance
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Initialize messages
$success = $error = "";

// Handle add/edit member
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone_number = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_STRING);
    $age = filter_input(INPUT_POST, 'age', FILTER_SANITIZE_NUMBER_INT);
    $gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);
    $fitness_goal = filter_input(INPUT_POST, 'fitness_goal', FILTER_SANITIZE_STRING);
    $health_issues = filter_input(INPUT_POST, 'health_issues', FILTER_SANITIZE_STRING);

    // Validate inputs
    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match("/^[0-9]{10}$/", $phone_number) && in_array($gender, ['male', 'female', 'other'])) {
        try {
            $pdo->beginTransaction();

            if ($_POST['action'] == 'add') {
                // Check if email already exists
                $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->rowCount() > 0) {
                    throw new Exception("Email already registered.");
                }

                // Add new user
                $password = password_hash("default123", PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone_number, password, role, status) VALUES (?, ?, ?, ?, 'member', 'active')");
                $stmt->execute([$name, $email, $phone_number, $password]);
                $user_id = $pdo->lastInsertId();

                // Add member details
                $stmt = $pdo->prepare("INSERT INTO member (member_id, age, gender, fitness_goal, health_issues, join_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
                $stmt->execute([$user_id, $age, $gender, $fitness_goal, $health_issues]);

                $success = "Member added successfully!";
            } elseif ($_POST['action'] == 'edit' && isset($_POST['user_id'])) {
                $user_id = filter_input(INPUT_POST, 'user_id', FILTER_SANITIZE_NUMBER_INT);

                // Update user info
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone_number = ? WHERE user_id = ? AND role = 'member'");
                $stmt->execute([$name, $email, $phone_number, $user_id]);

                // Check if member exists
                $stmt = $pdo->prepare("SELECT member_id FROM member WHERE member_id = ?");
                $stmt->execute([$user_id]);
                $exists = $stmt->rowCount() > 0;

                if ($exists) {
                    $stmt = $pdo->prepare("UPDATE member SET age = ?, gender = ?, fitness_goal = ?, health_issues = ? WHERE member_id = ?");
                    $stmt->execute([$age, $gender, $fitness_goal, $health_issues, $user_id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO member (member_id, age, gender, fitness_goal, health_issues, join_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
                    $stmt->execute([$user_id, $age, $gender, $fitness_goal, $health_issues]);
                }

                $success = "Member updated successfully!";
            }

            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please provide valid input for all required fields.";
    }
}

// Handle delete member
if (isset($_GET['delete_id'])) {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_SANITIZE_NUMBER_INT);
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ? AND role = 'member'");
        $stmt->execute([$delete_id]);
        $pdo->commit();
        $success = "Member deleted successfully!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error deleting member: " . $e->getMessage();
    }
}

// Fetch all members
$stmt = $pdo->query("
    SELECT u.user_id, u.name, u.email, u.phone_number, m.age, m.gender, m.fitness_goal, m.join_date 
    FROM users u 
    LEFT JOIN member m ON u.user_id = m.member_id 
    WHERE u.role = 'member' 
    ORDER BY u.name
");
$members = $stmt->fetchAll();
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-members.css" rel="stylesheet">
    <title>Manage Members | Admin</title>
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
            <div class="bg-gray-50 font-sans min-h-screen">
                <!-- Header -->
                <header class="gradient-bg text-white shadow-lg rounded-lg">
                    <div class="container mx-auto px-6 py-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-users text-2xl"></i>
                                <h1 class="text-2xl font-bold">Member Management</h1>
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

                    <!-- Stats Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div class="bg-white p-6 rounded-xl card-shadow">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                                    <i class="fas fa-users text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-gray-500 text-sm">Total Members</p>
                                    <p class="text-2xl font-bold text-gray-800" id="totalMembers">0</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-xl card-shadow">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                                    <i class="fas fa-user-plus text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-gray-500 text-sm">New This Month</p>
                                    <p class="text-2xl font-bold text-gray-800">12</p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white p-6 rounded-xl card-shadow">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                                    <i class="fas fa-chart-line text-xl"></i>
                                </div>
                                <div>
                                    <p class="text-gray-500 text-sm">Active Members</p>
                                    <p class="text-2xl font-bold text-gray-800">95%</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Member Form -->
                    <div class="bg-white rounded-xl card-shadow mb-8 overflow-hidden">
                        <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                            <div class="flex items-center space-x-3">
                                <i class="fas fa-user-plus text-xl"></i>
                                <h2 class="text-xl font-semibold">Add New Member</h2>
                            </div>
                        </div>
                        <div class="p-6">
                            <form method="POST" action="manage_members.php" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <input type="hidden" name="action" value="add">
                                
                                <div class="space-y-2">
                                    <label for="name" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-user mr-2 text-gray-400"></i>Full Name
                                    </label>
                                    <input type="text" name="name" id="name" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                        placeholder="Enter full name" required>
                                </div>

                                <div class="space-y-2">
                                    <label for="email" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-envelope mr-2 text-gray-400"></i>Email Address
                                    </label>
                                    <input type="email" name="email" id="email" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                        placeholder="Enter email address" required>
                                </div>

                                <div class="space-y-2">
                                    <label for="phone_number" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-phone mr-2 text-gray-400"></i>Phone Number
                                    </label>
                                    <input type="text" name="phone_number" id="phone_number" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                        pattern="[0-9]{10}" placeholder="10-digit phone number" required>
                                </div>

                                <div class="space-y-2">
                                    <label for="age" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-birthday-cake mr-2 text-gray-400"></i>Age
                                    </label>
                                    <input type="number" name="age" id="age" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                        placeholder="Enter age" min="1">
                                </div>

                                <div class="space-y-2">
                                    <label for="gender" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-venus-mars mr-2 text-gray-400"></i>Gender
                                    </label>
                                    <select name="gender" id="gender" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" required>
                                        <option value="">Select gender</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>

                                <div class="space-y-2">
                                    <label for="fitness_goal" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-target mr-2 text-gray-400"></i>Fitness Goal
                                    </label>
                                    <input type="text" name="fitness_goal" id="fitness_goal" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                        placeholder="e.g., Weight loss, Muscle gain">
                                </div>

                                <div class="md:col-span-2 space-y-2">
                                    <label for="health_issues" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-heartbeat mr-2 text-gray-400"></i>Health Issues
                                    </label>
                                    <textarea name="health_issues" id="health_issues" rows="3"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                            placeholder="Any health conditions or concerns..."></textarea>
                                </div>

                                <div class="md:col-span-2 flex justify-end">
                                    <button type="submit" class="btn-primary text-white px-8 py-3 rounded-lg font-medium flex items-center space-x-2">
                                        <i class="fas fa-plus"></i>
                                        <span>Add Member</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Members List -->
                    <div class="bg-white rounded-xl card-shadow overflow-hidden">
                        <div class="bg-gradient-to-r from-gray-800 to-gray-700 text-white p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <i class="fas fa-list text-xl"></i>
                                    <h2 class="text-xl font-semibold">All Members</h2>
                                </div>
                                <div class="flex items-center space-x-4">
                                    <div class="relative">
                                        <input type="text" id="searchInput" placeholder="Search members..." 
                                            class="px-4 py-2 rounded-lg text-gray-800 pl-10 w-64">
                                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                                    </div>
                                    <select id="filterGender" class="px-4 py-2 rounded-lg text-gray-800">
                                        <option value="">All Genders</option>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="p-6">
                            <div id="noMembers" class="text-center py-12 hidden">
                                <i class="fas fa-users text-6xl text-gray-300 mb-4"></i>
                                <p class="text-xl text-gray-500">No members found</p>
                                <p class="text-gray-400">Add your first member to get started</p>
                            </div>

                            <div id="membersTable" class="overflow-x-auto">
                                <table class="min-w-full">
                                    <thead>
                                        <tr class="border-b border-gray-200">
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                                <i class="fas fa-user mr-2"></i>Member
                                            </th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                                <i class="fas fa-envelope mr-2"></i>Contact
                                            </th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                                <i class="fas fa-info-circle mr-2"></i>Details
                                            </th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                                <i class="fas fa-target mr-2"></i>Goal
                                            </th>
                                            <th class="text-left py-4 px-4 font-semibold text-gray-700">
                                                <i class="fas fa-calendar mr-2"></i>Joined
                                            </th>
                                            <th class="text-right py-4 px-4 font-semibold text-gray-700">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="membersTableBody">
                                        <!-- Demo data - replace with PHP loop -->
                                        <tr class="table-hover border-b border-gray-100">
                                            <td class="py-4 px-4">
                                                <div class="flex items-center space-x-3">
                                                    <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-semibold">
                                                        JD
                                                    </div>
                                                    <div>
                                                        <p class="font-semibold text-gray-800">John Doe</p>
                                                        <p class="text-sm text-gray-500">ID: #001</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4">
                                                <div class="space-y-1">
                                                    <p class="text-gray-800">john.doe@email.com</p>
                                                    <p class="text-sm text-gray-500">+1234567890</p>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4">
                                                <div class="space-y-1">
                                                    <p class="text-gray-800">28 years, Male</p>
                                                    <span class="inline-block px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">Active</span>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4">
                                                <p class="text-gray-800">Weight Loss</p>
                                            </td>
                                            <td class="py-4 px-4">
                                                <p class="text-gray-800">2024-01-15</p>
                                            </td>
                                            <td class="py-4 px-4 text-right">
                                                <div class="flex justify-end space-x-2">
                                                    <button onclick="editMember(1, 'John Doe', 'john.doe@email.com', '1234567890', '28', 'male', 'Weight Loss', '')" 
                                                            class="text-blue-600 hover:bg-blue-100 p-2 rounded-lg transition-all">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button onclick="confirmDelete(1)" 
                                                            class="text-red-600 hover:bg-red-100 p-2 rounded-lg transition-all">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Edit Modal -->
                <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
                    <div class="bg-white rounded-xl card-shadow max-w-2xl w-full mx-4 max-h-screen overflow-y-auto">
                        <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white p-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <i class="fas fa-edit text-xl"></i>
                                    <h2 class="text-xl font-semibold">Edit Member</h2>
                                </div>
                                <button onclick="closeModal()" class="text-white hover:bg-white hover:bg-opacity-20 p-2 rounded-lg">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        <div class="p-6">
                            <form method="POST" action="manage_members.php" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="user_id" id="edit_user_id">
                                
                                <div class="space-y-2">
                                    <label for="edit_name" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-user mr-2 text-gray-400"></i>Full Name
                                    </label>
                                    <input type="text" name="name" id="edit_name" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" required>
                                </div>

                                <div class="space-y-2">
                                    <label for="edit_email" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-envelope mr-2 text-gray-400"></i>Email Address
                                    </label>
                                    <input type="email" name="email" id="edit_email" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" required>
                                </div>

                                <div class="space-y-2">
                                    <label for="edit_phone_number" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-phone mr-2 text-gray-400"></i>Phone Number
                                    </label>
                                    <input type="text" name="phone_number" id="edit_phone_number" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" 
                                        pattern="[0-9]{10}" required>
                                </div>

                                <div class="space-y-2">
                                    <label for="edit_age" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-birthday-cake mr-2 text-gray-400"></i>Age
                                    </label>
                                    <input type="number" name="age" id="edit_age" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" min="1">
                                </div>

                                <div class="space-y-2">
                                    <label for="edit_gender" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-venus-mars mr-2 text-gray-400"></i>Gender
                                    </label>
                                    <select name="gender" id="edit_gender" 
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all" required>
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>

                                <div class="space-y-2">
                                    <label for="edit_fitness_goal" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-target mr-2 text-gray-400"></i>Fitness Goal
                                    </label>
                                    <input type="text" name="fitness_goal" id="edit_fitness_goal" 
                                        class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all">
                                </div>

                                <div class="md:col-span-2 space-y-2">
                                    <label for="edit_health_issues" class="block text-sm font-medium text-gray-700">
                                        <i class="fas fa-heartbeat mr-2 text-gray-400"></i>Health Issues
                                    </label>
                                    <textarea name="health_issues" id="edit_health_issues" rows="3"
                                            class="w-full px-4 py-3 border border-gray-300 rounded-lg input-focus transition-all"></textarea>
                                </div>

                                <div class="md:col-span-2 flex justify-end space-x-3">
                                    <button type="button" onclick="closeModal()" 
                                            class="px-6 py-3 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-all">
                                        Cancel
                                    </button>
                                    <button type="submit" class="btn-primary text-white px-8 py-3 rounded-lg font-medium flex items-center space-x-2">
                                        <i class="fas fa-save"></i>
                                        <span>Update Member</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Delete Confirmation Modal -->
                <div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
                    <div class="bg-white rounded-xl card-shadow max-w-md w-full mx-4">
                        <div class="p-6">
                            <div class="text-center">
                                <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100 mb-4">
                                    <i class="fas fa-exclamation-triangle text-red-600"></i>
                                </div>
                                <h3 class="text-lg font-medium text-gray-900 mb-2">Delete Member</h3>
                                <p class="text-sm text-gray-500 mb-6">Are you sure you want to delete this member? This action cannot be undone.</p>
                                <div class="flex justify-center space-x-3">
                                    <button onclick="closeDeleteModal()" 
                                            class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 transition-all">
                                        Cancel
                                    </button>
                                    <a id="deleteLink" href="#" 
                                    class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-all">
                                        Delete
                                    </a>
                                </div>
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
    <script src="<?php echo BASE_URL; ?>assets/js/admin/manage-members.js"></script>
    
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

    <!-- Inline Script with PHP Injection -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            initMemberPage(); // Call the main init function

            <?php if (isset($success) && $success): ?>
                showAlert('success', '<?php echo addslashes($success); ?>');
            <?php endif; ?>

            <?php if (isset($error) && $error): ?>
                showAlert('error', '<?php echo addslashes($error); ?>');
            <?php endif; ?>
        });
    </script>
</body>
</html>