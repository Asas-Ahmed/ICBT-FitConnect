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
    die("Database connection error. Please try again later.");
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'trainer') {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$trainer_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT u.id, u.full_name, u.email, u.phone, u.joined_date
        FROM users u
        INNER JOIN trainer_members tm ON u.id = tm.member_id
        WHERE tm.trainer_id = ?
        ORDER BY u.full_name ASC
    ");
    $stmt->execute([$trainer_id]);
    $assignedMembers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[" . date('Y-m-d H:i:s') . "] ASSIGNED MEMBERS ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading assigned members.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Assigned Members | FitConnect</title>
<style>
body {
    font-family: Arial, sans-serif;
    background-color: #f4f4f4;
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
    background-color: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 0 8px rgba(0,0,0,0.05);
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
tr:hover {
    background-color: #f9f9f9;
}
.no-members {
    font-style: italic;
    color: #777;
    background-color: #fff;
    padding: 20px;
    border-radius: 8px;
    box-shadow: 0 0 8px rgba(0,0,0,0.05);
}
</style>
</head>
<body>

<h1>Assigned Members</h1>

<?php if (!empty($assignedMembers)): ?>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Joined Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($assignedMembers as $member): ?>
                <tr>
                    <td><?= htmlspecialchars($member['full_name']) ?></td>
                    <td><?= htmlspecialchars($member['email']) ?></td>
                    <td><?= htmlspecialchars($member['phone']) ?></td>
                    <td><?= htmlspecialchars($member['joined_date']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <div class="no-members">No members assigned yet.</div>
<?php endif; ?>

</body>
</html>

