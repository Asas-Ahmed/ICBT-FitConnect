<?php
session_start();
require_once '../config/db.php'; // Proper PDO config with error logging
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Initialize messages
$success = $error = "";

// Handle add/edit trainer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
    $specialty = filter_input(INPUT_POST, 'specialty', FILTER_SANITIZE_STRING);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
    $experience_years = filter_input(INPUT_POST, 'experience_years', FILTER_SANITIZE_NUMBER_INT);
    $certifications = filter_input(INPUT_POST, 'certifications', FILTER_SANITIZE_STRING);
    $bio = filter_input(INPUT_POST, 'bio', FILTER_SANITIZE_STRING);


    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match("/^[0-9]{10}$/", $phone) && in_array($status, ['active', 'inactive'])) {
        // Start transaction
        $pdo->beginTransaction();
        try {
            if ($_POST['action'] == 'add') {
                // Insert new trainer
                $stmt = $pdo->prepare("INSERT INTO trainer (name, email, phone, specialization, status, experience_years, certifications, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $specialty, $status, $experience_years, $certifications, $bio]);
                $success = "Trainer added successfully!";
            } elseif ($_POST['action'] == 'edit' && isset($_POST['trainer_id'])) {
                $trainer_id = filter_input(INPUT_POST, 'trainer_id', FILTER_SANITIZE_NUMBER_INT);
                // Update trainer
                $stmt = $pdo->prepare("UPDATE trainer SET name = ?, email = ?, phone = ?, specialization = ?, status = ?, experience_years = ?, certifications = ?, bio = ? WHERE trainer_id = ?");
                $stmt->execute([$name, $email, $phone, $specialty, $status, $experience_years, $certifications, $bio, $trainer_id]);
                $success = "Trainer updated successfully!";
            }
            // Commit transaction
            $pdo->commit();
        } catch (Exception $e) {
            // Rollback transaction on error
            $pdo->rollBack();
            $error = "Error: " . $e->getMessage();
        }
    } else {
        $error = "Please provide valid input for all required fields.";
    }
}

// Handle delete trainer
if (isset($_GET['delete_id'])) {
    $delete_id = filter_input(INPUT_GET, 'delete_id', FILTER_SANITIZE_NUMBER_INT);
    // Start transaction
    $pdo->beginTransaction();
    try {
        // Delete trainer
        $stmt = $pdo->prepare("DELETE FROM trainer WHERE trainer_id = ?");
        $stmt->execute([$delete_id]);
        // Commit transaction
        $pdo->commit();
        $success = "Trainer deleted successfully!";
    } catch (Exception $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $error = "Error deleting trainer: " . $e->getMessage();
    }
}

// Fetch all trainers
try {
    $stmt = $pdo->query("SELECT * FROM trainer ORDER BY trainer_id DESC");
    $trainers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching trainers: " . $e->getMessage();
}
$pdo = null;
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/navbar.css">
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-trainers.css" rel="stylesheet">
    <title>Manage Trainers | Admin</title>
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
        <main class="bg-dark-bg py-8 px-4 md:px-6 text-text-light">
            <div class="max-w-4xl mx-auto">
                <h1 class="text-3xl font-bold mb-8 text-text-light text-center md:text-left">Trainer Management</h1>

                <?php if ($success): ?>
                    <div class="alert-success mb-6 fade-in"> <?= htmlspecialchars($success) ?> </div>
                <?php elseif ($error): ?>
                    <div class="alert-error mb-6 fade-in"> <?= htmlspecialchars($error) ?> </div>
                <?php endif; ?>

                <div class="card-on-dark mb-8 animate-fade-in-up">
                    <h2 class="text-xl font-semibold mb-4 text-primary-color">Add New Trainer</h2>
                    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <input type="hidden" name="action" value="add">
                        <input type="text" name="name" placeholder="Full Name" class="input-field-dark" required>
                        <input type="email" name="email" placeholder="Email" class="input-field-dark" required>
                        <input type="text" name="phone" placeholder="Phone (10 digits)" pattern="[0-9]{10}" class="input-field-dark" required>
                        <input type="text" name="specialty" placeholder="Specialty" class="input-field-dark" required>
                        <select name="status" class="input-field-dark">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <div class="md:col-span-2 text-right">
                            <button type="submit" class="btn-primary-animated">Add Trainer</button>
                        </div>
                    </form>
                </div>

                <div class="card-on-dark overflow-hidden animate-fade-in">
                    <h2 class="text-xl font-semibold mb-4 text-primary-color">Existing Trainers</h2>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] table-dark">
                            <thead class="bg-secondary-bg text-text-light">
                                <tr>
                                    <th class="text-left p-4 rounded-tl-lg">Name</th>
                                    <th class="text-left p-4">Email</th>
                                    <th class="text-left p-4">Phone</th>
                                    <th class="text-left p-4">Specialty</th>
                                    <th class="text-left p-4 rounded-tr-lg">Status</th>
                                    <th class="text-left p-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($trainers as $trainer): ?>
                                <tr class="border-t border-dark-bg hover:bg-dark-bg-light transition-colors duration-200">
                                    <td class="p-4 text-text-light"><?= htmlspecialchars($trainer['name']) ?></td>
                                    <td class="p-4 text-text-light"><?= htmlspecialchars($trainer['email']) ?></td>
                                    <td class="p-4 text-text-light"><?= htmlspecialchars($trainer['phone']) ?></td>
                                    <td class="p-4 text-text-light"><?= htmlspecialchars($trainer['specialty']) ?></td>
                                    <td class="p-4 text-text-light"><?= htmlspecialchars($trainer['status']) ?></td>
                                    <td class="p-4">
                                        <a href="?delete_id=<?= $trainer['trainer_id'] ?>" class="text-accent-color hover:text-red-400 transition-colors duration-200 delete-btn" onclick="return confirm('Are you sure you want to delete this trainer? This action cannot be undone.')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($trainers)): ?>
                                    <tr>
                                        <td colspan="6" class="p-4 text-center text-text-light">No trainers found. Add one above!</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
</body>
</html>