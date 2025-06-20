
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

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM rewards WHERE user_id = ? ORDER BY earned_date DESC");
    $stmt->execute([$user_id]);
    $rewards = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("[".date('Y-m-d H:i:s')."] REWARDS ERROR: ".$e->getMessage().PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading rewards.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Rewards & Achievements | FitConnect</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    padding: 20px;
    color: #333;
}
h1 {
    color: #2c3e50;
    font-size: 28px;
}
section {
    background: #fff;
    padding: 20px;
    border-radius: 8px;
    margin-top: 20px;
    box-shadow: 0 0 8px rgba(0,0,0,0.05);
}
ul {
    list-style-type: none;
    padding-left: 0;
}
ul li {
    padding: 12px 10px;
    border-bottom: 1px solid #ddd;
    font-size: 16px;
}
ul li:last-child {
    border-bottom: none;
}
.reward-title {
    font-weight: bold;
    color: #27ae60;
}
.reward-description {
    margin-top: 4px;
    color: #555;
}
.earned-date {
    font-style: italic;
    font-size: 14px;
    color: #999;
}
.no-rewards {
    font-style: italic;
    color: #666;
    margin-top: 20px;
}
</style>
</head>
<body>

<h1>Rewards & Achievements</h1>

<section>
    <?php if (!empty($rewards)): ?>
        <ul>
            <?php foreach ($rewards as $reward): ?>
                <li>
                    <div class="reward-title"><?= htmlspecialchars($reward['title']) ?></div>
                    <div class="reward-description"><?= htmlspecialchars($reward['description']) ?></div>
                    <div class="earned-date">Earned on: <?= htmlspecialchars($reward['earned_date']) ?></div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p class="no-rewards">No rewards earned yet.</p>
    <?php endif; ?>
</section>

</body>
</html>
