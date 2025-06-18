<?php
// Start session if you use session to track logged-in user (optional)
// session_start();

// DB connection setup
$host = "localhost";
$db = "fitconnect_db";
$user = "root";
$pass = ""; // change if needed

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize $plan safely to avoid warnings
$plan = null;

// Get member_id from URL, or 0 if not provided or invalid
$member_id = isset($_GET['member_id']) ? intval($_GET['member_id']) : 0;

// Optional: Initialize trainer name (if you want to show)
$trainer_name = null;

if ($member_id > 0) {
    // Prepare and execute query to get the active workout plan
    $sql = "SELECT wp.*, t.name AS trainer_name 
            FROM workoutplan wp
            LEFT JOIN trainers t ON wp.trainer_id = t.id
            WHERE wp.member_id = ? AND wp.status = 'active'
            ORDER BY wp.created_on DESC
            LIMIT 1";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $plan = $result->fetch_assoc();
    if ($plan) {
        $trainer_name = $plan['trainer_name'];
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>ICBT FitConnect | User Workout Plan</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
</head>
<body class="bg-gray-100">

    <!-- Header -->
    <header class="bg-blue-900 text-white p-6 shadow">
        <div class="text-center">
            <h1 class="text-3xl font-bold">ICBT FitConnect</h1>
            <p class="text-sm mt-1">Personalized Workout Plan</p>
        </div>
    </header>

    <main class="max-w-4xl mx-auto my-10 bg-white p-8 rounded-lg shadow-lg">

        <?php if ($member_id <= 0): ?>
            <div class="text-center text-red-600 font-semibold py-12">
                <p>No member selected. Please provide a valid member ID.</p>
            </div>

        <?php elseif (!$plan): ?>
            <div class="text-center text-gray-600 py-12">
                <p class="text-xl font-semibold">No active workout plan found for this member.</p>
            </div>

        <?php else: ?>
            <div class="mb-6">
                <h2 class="text-2xl font-semibold text-blue-800"><?= htmlspecialchars($plan['plan_title']) ?></h2>
                <p class="text-gray-600 mt-1"><strong>Duration:</strong> <?= htmlspecialchars($plan['start_date']) ?> to <?= htmlspecialchars($plan['end_date']) ?></p>
                <?php if ($trainer_name): ?>
                    <p class="text-gray-600 mt-1"><strong>Trainer:</strong> <?= htmlspecialchars($trainer_name) ?></p>
                <?php endif; ?>
            </div>

            <?php
            $details = json_decode($plan['plan_details'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($details)):
            ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-center border border-gray-200 shadow-sm">
                        <thead class="bg-blue-600 text-white">
                            <tr>
                                <th class="py-3 px-4">Exercise</th>
                                <th class="py-3 px-4">Sets</th>
                                <th class="py-3 px-4">Reps</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700">
                            <?php foreach ($details as $exercise): ?>
                                <tr class="border-t">
                                    <td class="py-3 px-4"><?= htmlspecialchars($exercise['exercise'] ?? '-') ?></td>
                                    <td class="py-3 px-4"><?= htmlspecialchars($exercise['sets'] ?? '-') ?></td>
                                    <td class="py-3 px-4"><?= htmlspecialchars($exercise['reps'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-red-600 font-medium mt-4">Workout plan format is invalid or not structured as expected.</p>
            <?php endif; ?>
        <?php endif; ?>

        <div class="mt-10 text-center">
            <a href="dashboard.php" class="inline-block bg-blue-700 text-white px-6 py-3 rounded hover:bg-blue-800 transition">
                &larr; Back to Dashboard
            </a>
        </div>

    </main>

    <!-- Footer -->
    <footer class="text-center text-sm text-gray-500 py-6">
        &copy; <?= date("Y") ?> ICBT FitConnect. All rights reserved.
    </footer>
</body>
</html>