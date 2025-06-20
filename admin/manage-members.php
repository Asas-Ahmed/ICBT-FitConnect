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
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    if (!file_exists(dirname(ERROR_LOG_FILE))) {
        mkdir(dirname(ERROR_LOG_FILE), 0755, true);
    }
    error_log("[".date('Y-m-d H:i:s')."] DB ERROR: ".$e->getMessage().PHP_EOL, 3, ERROR_LOG_FILE);
    die("Database connection error.");
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

try {
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'member'");
    $members = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT id, full_name FROM users WHERE role = 'trainer'");
    $trainers = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT tm.member_id, tm.trainer_id, u1.full_name AS member_name, u2.full_name AS trainer_name
        FROM trainer_members tm
        JOIN users u1 ON tm.member_id = u1.id
        JOIN users u2 ON tm.trainer_id = u2.id
    ");
    $assignments = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] MANAGE MEMBERS ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading data.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Manage Members | FitConnect Admin</title>
<style>
body {
    font-family: Arial, sans-serif;
    background-color: #f9f9f9;
    padding: 20px;
    color: #333;
}
h1 {
    font-size: 28px;
    color: #2c3e50;
    margin-bottom: 20px;
}
section {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 30px;
    box-shadow: 0 0 6px rgba(0,0,0,0.05);
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}
th, td {
    padding: 12px;
    border: 1px solid #ccc;
    text-align: center;
}
th {
    background-color: #2c3e50;
    color: white;
}
button {
    padding: 6px 12px;
    border: none;
    border-radius: 4px;
    background-color: #3498db;
    color: white;
    cursor: pointer;
}
button:hover {
    background-color: #2980b9;
}
.action-btns {
    display: flex;
    gap: 10px;
    justify-content: center;
}
</style>
</head>
<body>

<h1>Manage Members</h1>

<section>
    <h2>Members List</h2>
    <?php if (!empty($members)): ?>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Joined Date</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $member): ?>
            <tr>
                <td><?= htmlspecialchars($member['full_name']) ?></td>
                <td><?= htmlspecialchars($member['email']) ?></td>
                <td><?= htmlspecialchars($member['phone']) ?></td>
                <td><?= htmlspecialchars($member['joined_date']) ?></td>
                <td class="action-btns">
                    <button>Edit</button>
                    <button style="background-color:#e74c3c;">Delete</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No members found.</p>
    <?php endif; ?>
</section>

<section>
    <h2>Trainer Assignments</h2>
    <?php if (!empty($assignments)): ?>
    <table>
        <thead>
            <tr>
                <th>Member</th>
                <th>Trainer</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assignments as $assign): ?>
            <tr>
                <td><?= htmlspecialchars($assign['member_name']) ?></td>
                <td><?= htmlspecialchars($assign['trainer_name']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <p>No trainer assignments found.</p>
    <?php endif; ?>
</section>

</body>
</html>
