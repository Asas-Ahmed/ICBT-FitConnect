<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('BASE_URL', 'http://localhost/ICBT-FitConnect/');
define('DB_HOST', 'localhost');
define('DB_NAME', 'fitconnect_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('ERROR_LOG_FILE', __DIR__ . '/../logs/error.log');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    if (!file_exists(dirname(ERROR_LOG_FILE))) {
        mkdir(dirname(ERROR_LOG_FILE), 0755, true);
    }
    error_log("[" . date('Y-m-d H:i:s') . "] DB ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Database connection error.");
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

try {
    $stmt = $pdo->query("SELECT * FROM store_products ORDER BY created_at DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] STORE MANAGEMENT ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading store data.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Store | FitConnect</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f8f8f8;
    padding: 20px;
    color: #333;
}
h1 {
    font-size: 28px;
    color: #2c3e50;
    margin-bottom: 20px;
}
table {
    width: 100%;
    border-collapse: collapse;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 0 5px rgba(0,0,0,0.05);
}
th, td {
    padding: 12px;
    border: 1px solid #ccc;
    text-align: center;
}
th {
    background-color: #2c3e50;
    color: #fff;
}
.action-buttons {
    display: flex;
    justify-content: center;
    gap: 10px;
}
button {
    padding: 6px 10px;
    border: none;
    border-radius: 4px;
    color: #fff;
    cursor: pointer;
}
.edit-btn {
    background-color: #3498db;
}
.delete-btn {
    background-color: #e74c3c;
}
.no-products {
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    color: #666;
    font-style: italic;
}
</style>
</head>
<body>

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

</body>
</html>
