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
    $stmt = $pdo->prepare("SELECT * FROM workouts WHERE user_id = ? ORDER BY workout_date DESC");
    $stmt->execute([$user_id]);
    $workouts = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $goals = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) AS total_workouts,
            SUM(duration) AS total_duration,
            SUM(calories_burned) AS total_calories
        FROM workouts
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();

} catch (PDOException $e) {
    error_log("[".date('Y-m-d H:i:s')."] PROGRESS ERROR: ".$e->getMessage().PHP_EOL, 3, ERROR_LOG_FILE);
    die("Error loading progress.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Fitness Progress | FitConnect</title>
<style>
body {
    font-family: Arial, sans-serif;
    padding: 20px;
    background-color: #f4f4f4;
    color: #333;
}
h1 {
    font-size: 28px;
    color: #2c3e50;
}
h2 {
    font-size: 22px;
    color: #34495e;
    margin-top: 30px;
}
section {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    margin-bottom: 30px;
    box-shadow: 0 0 8px rgba(0,0,0,0.05);
}
ul {
    list-style-type: none;
    padding-left: 0;
}
ul li {
    padding: 8px 0;
    font-size: 16px;
}
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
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
    background-color: #f0f0f0;
}
@media (max-width: 768px) {
    table, thead, tbody, th, td, tr {
        display: block;
    }
    td {
        padding-left: 50%;
        position: relative;
    }
    td::before {
        content: attr(data-label);
        position: absolute;
        left: 16px;
        font-weight: bold;
    }
}
</style>
</head>
<body>

<h1>Progress Dashboard</h1>
<p>Track fitness progress including workouts, stats, and goals.</p>

<section>
    <h2>📊 Stats Summary</h2>
    <ul>
        <li><strong>Total Workouts:</strong> <?= $stats['total_workouts'] ?? 0 ?></li>
        <li><strong>Total Workout Time:</strong> <?= $stats['total_duration'] ?? 0 ?> minutes</li>
        <li><strong>Total Calories Burned:</strong> <?= $stats['total_calories'] ?? 0 ?> kcal</li>
    </ul>
</section>

<section>
    <h2>💪 Workout History</h2>
    <?php if (!empty($workouts)): ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activity</th>
                    <th>Duration (min)</th>
                    <th>Calories Burned</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($workouts as $workout): ?>
                <tr>
                    <td data-label="Date"><?= htmlspecialchars($workout['workout_date']) ?></td>
                    <td data-label="Activity"><?= htmlspecialchars($workout['activity']) ?></td>
                    <td data-label="Duration"><?= htmlspecialchars($workout['duration']) ?></td>
                    <td data-label="Calories"><?= htmlspecialchars($workout['calories_burned']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No workout records found yet.</p>
    <?php endif; ?>
</section>

<section>
    <h2>🎯 Fitness Goals</h2>
    <?php if (!empty($goals)): ?>
        <ul>
            <?php foreach ($goals as $goal): ?>
                <li>
                    <strong><?= htmlspecialchars($goal['goal_title']) ?>:</strong>
                    <?= htmlspecialchars($goal['goal_description']) ?><br>
                    <em>Target Date:</em> <?= htmlspecialchars($goal['target_date']) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>No fitness goals set.</p>
    <?php endif; ?>
</section>

</body>
</html>
