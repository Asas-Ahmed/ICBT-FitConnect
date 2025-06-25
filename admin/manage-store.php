<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/db.php'; // Proper PDO config with error logging
// Include session check for admin role
include('../includes/session-check.php');
checkRole(['admin']); // Only admins allowed

// Handle delete request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = $_POST['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM store_products WHERE product_id = :id");
        $stmt->execute(['id' => $delete_id]);
        header("Location: " . $_SERVER['PHP_SELF']); // Redirect to the same page
        exit;
    } catch (PDOException $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] STORE MANAGEMENT ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
        die("Error deleting product.");
    }
}

// Handle edit request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {
    $edit_id = $_POST['edit_id'];
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];

    try {
        $stmt = $pdo->prepare("UPDATE store_products SET name = :name, description = :description, price = :price, stock = :stock, category = :category WHERE product_id = :id");
        $stmt->execute([
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'category' => $category,
            'id' => $edit_id
        ]);
        header("Location: " . $_SERVER['PHP_SELF']); // Redirect to the same page
        exit;
    } catch (PDOException $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] STORE MANAGEMENT ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
        die("Error updating product.");
    }
}

// Handle add product request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];

    try {
        $stmt = $pdo->prepare("INSERT INTO store_products (name, description, price, stock, category) VALUES (:name, :description, :price, :stock, :category)");
        $stmt->execute([
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'category' => $category
        ]);
        header("Location: " . $_SERVER['PHP_SELF']); // Redirect to the same page
        exit;
    } catch (PDOException $e) {
        error_log("[" . date('Y-m-d H:i:s') . "] STORE MANAGEMENT ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
        die("Error adding product.");
    }
}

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

            <button class="add-product-btn" onclick="openAddProductForm()">Add Product</button>

            <?php if (!empty($products)): ?>
            <div class="table-responsive">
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
                            <td data-label="Name"><?= htmlspecialchars($product['name']) ?></td>
                            <td data-label="Description"><?= htmlspecialchars($product['description']) ?></td>
                            <td data-label="Price (LKR)"><?= number_format($product['price'], 2) ?></td>
                            <td data-label="Stock"><?= $product['stock'] ?></td>
                            <td data-label="Category"><?= htmlspecialchars($product['category']) ?></td>
                            <td data-label="Actions" class="action-buttons">
                                <button class="edit-btn" onclick="openEditForm(<?= $product['product_id'] ?>, '<?= htmlspecialchars($product['name']) ?>', '<?= htmlspecialchars($product['description']) ?>', <?= $product['price'] ?>, <?= $product['stock'] ?>, '<?= htmlspecialchars($product['category']) ?>')">Edit</button>
                                <form action="" method="post" style="display:inline;">
                                    <input type="hidden" name="delete_id" value="<?= $product['product_id'] ?>">
                                    <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this product?');">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <div class="no-products">No products in the store.</div>
            <?php endif; ?>

            <!-- Edit Product Modal -->
            <div id="editModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeEditForm()">&times;</span>
                    <h2>Edit Product</h2>
                    <form action="" method="post">
                        <input type="hidden" name="edit_id" id="edit_id">
                        <label for="name">Name:</label>
                        <input type="text" name="name" id="name" required>
                        <label for="description">Description:</label>
                        <textarea name="description" id="description" required></textarea>
                        <label for="price">Price (LKR):</label>
                        <input type="number" name="price" id="price" step="0.01" required>
                        <label for="stock">Stock:</label>
                        <input type="number" name="stock" id="stock" required>
                        <label for="category">Category:</label>
                        <input type="text" name="category" id="category" required>
                        <button type="submit">Update Product</button>
                        <button type="button" onclick="closeEditForm()">Cancel</button>
                    </form>
                </div>
            </div>

            <!-- Add Product Modal -->
            <div id="addProductModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeAddProductForm()">&times;</span>
                    <h2>Add Product</h2>
                    <form action="" method="post">
                        <input type="hidden" name="add_product" value="1">
                        <label for="add_name">Name:</label>
                        <input type="text" name="name" id="add_name" required>
                        <label for="add_description">Description:</label>
                        <textarea name="description" id="add_description" required></textarea>
                        <label for="add_price">Price (LKR):</label>
                        <input type="number" name="price" id="add_price" step="0.01" required>
                        <label for="add_stock">Stock:</label>
                        <input type="number" name="stock" id="add_stock" required>
                        <label for="add_category">Category:</label>
                        <input type="text" name="category" id="add_category" required>
                        <button type="submit">Add Product</button>
                        <button type="button" onclick="closeAddProductForm()">Cancel</button>
                    </form>
                </div>
            </div>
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

    <script>
        function openEditForm(id, name, description, price, stock, category) {
            document.getElementById('edit_id').value = id;
            document.getElementById('name').value = name;
            document.getElementById('description').value = description;
            document.getElementById('price').value = price;
            document.getElementById('stock').value = stock;
            document.getElementById('category').value = category;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditForm() {
            document.getElementById('editModal').style.display = 'none';
        }

        function openAddProductForm() {
            document.getElementById('addProductModal').style.display = 'block';
        }

        function closeAddProductForm() {
            document.getElementById('addProductModal').style.display = 'none';
        }

        // Close the modal when clicking outside of it
        window.onclick = function(event) {
            var editModal = document.getElementById('editModal');
            var addModal = document.getElementById('addProductModal');
            if (event.target == editModal) {
                editModal.style.display = "none";
            }
            if (event.target == addModal) {
                addModal.style.display = "none";
            }
        }
    </script>
</body>
</html>
