<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php'; // Proper PDO config with error logging
// Include session check for admin role
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Fetch products from the database
try {
    $stmt = $pdo->query("SELECT * FROM store_products ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] STORE MANAGEMENT ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading store data.");
}
?>

<?php include('../includes/header.php'); ?>
    <link href="<?php echo BASE_URL; ?>assets/css/admin/manage-store.css" rel="stylesheet">
    <title>Manage Store | Admin</title>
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

        <main>
            <h1>Store Management</h1>

            <?php if (!empty($products)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Price (LKR)</th>
                        <th>Stock</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= htmlspecialchars($product['name']) ?></td>
                        <td><?= htmlspecialchars($product['description']) ?></td>
                        <td><?= number_format($product['price'], 2) ?></td>
                        <td><?= $product['stock'] ?></td>
                        <td><?= htmlspecialchars($product['category']) ?></td>
                        <td class="action-buttons">
                            <button class="edit-btn">Edit</button>
                            <button class="delete-btn">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="no-products">No products in the store.</div>
            <?php endif; ?>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
    <script src="../assets/js/navbar.js"></script>
    <script src="../assets/js/back-to-top.js"></script>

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
