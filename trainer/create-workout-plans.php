<?php
// session_start(); // If session is needed to track the logged-in trainer

$host = "localhost";
$db = "fitconnect_db";
$user = "root";
$pass = "";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_title = $_POST['plan_title'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $member_id = intval($_POST['member_id']);
    $trainer_id = intval($_POST['trainer_id']); // You may get this from session in real apps

    $exercises = [];
    foreach ($_POST['exercise'] as $index => $ex) {
        $exercises[] = [
            'exercise' => $ex,
            'sets' => $_POST['sets'][$index],
            'reps' => $_POST['reps'][$index]
        ];
    }

    $plan_details = json_encode($exercises);

    $stmt = $conn->prepare("INSERT INTO workoutplan (member_id, trainer_id, plan_title, plan_details, start_date, end_date, status, created_on) 
                            VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())");
    $stmt->bind_param("iissss", $member_id, $trainer_id, $plan_title, $plan_details, $start_date, $end_date);

    if ($stmt->execute()) {
        $message = "Workout plan created successfully.";
    } else {
        $message = "Error: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Create Workout Plan | ICBT FitConnect</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <script>
        function addExerciseRow() {
            const container = document.getElementById("exercise-list");
            const row = document.createElement("div");
            row.className = "flex gap-4 mb-2";
            row.innerHTML = `
                <input type="text" name="exercise[]" placeholder="Exercise" class="flex-1 border px-2 py-1 rounded" required />
                <input type="number" name="sets[]" placeholder="Sets" class="w-24 border px-2 py-1 rounded" required />
                <input type="number" name="reps[]" placeholder="Reps" class="w-24 border px-2 py-1 rounded" required />
            `;
            container.appendChild(row);
        }
    </script>
</head>
<body class="bg-gray-100">

<header class="bg-blue-900 text-white p-6 shadow text-center">
    <h1 class="text-3xl font-bold">Create Workout Plan</h1>
</header>

<main class="max-w-3xl mx-auto my-10 bg-white p-8 rounded shadow">
    <?php if ($message): ?>
        <div class="mb-4 text-green-600 font-semibold text-center"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-4">
            <label class="block font-medium mb-1">Member ID</label>
            <input type="number" name="member_id" class="w-full border px-3 py-2 rounded" required />
        </div>

        <div class="mb-4">
            <label class="block font-medium mb-1">Trainer ID</label>
            <input type="number" name="trainer_id" class="w-full border px-3 py-2 rounded" required />
        </div>

        <div class="mb-4">
            <label class="block font-medium mb-1">Plan Title</label>
            <input type="text" name="plan_title" class="w-full border px-3 py-2 rounded" required />
        </div>

        <div class="flex gap-4 mb-4">
            <div class="flex-1">
                <label class="block font-medium mb-1">Start Date</label>
                <input type="date" name="start_date" class="w-full border px-3 py-2 rounded" required />
            </div>
            <div class="flex-1">
                <label class="block font-medium mb-1">End Date</label>
                <input type="date" name="end_date" class="w-full border px-3 py-2 rounded" required />
            </div>
        </div>

        <div class="mb-4">
            <label class="block font-medium mb-2">Exercises</label>
            <div id="exercise-list">
                <div class="flex gap-4 mb-2">
                    <input type="text" name="exercise[]" placeholder="Exercise" class="flex-1 border px-2 py-1 rounded" required />
                    <input type="number" name="sets[]" placeholder="Sets" class="w-24 border px-2 py-1 rounded" required />
                    <input type="number" name="reps[]" placeholder="Reps" class="w-24 border px-2 py-1 rounded" required />
                </div>
            </div>
            <button type="button" onclick="addExerciseRow()" class="text-blue-700 mt-2 hover:underline">+ Add Exercise</button>
        </div>

        <div class="text-center mt-6">
            <button type="submit" class="bg-blue-700 text-white px-6 py-3 rounded hover:bg-blue-800 transition">Create Plan</button>
        </div>
    </form>

    <div class="text-center mt-6">
        <a href="dashboard.php" class="text-blue-600 hover:underline">&larr; Back to Dashboard</a>
    </div>
</main>

<footer class="text-center text-sm text-gray-500 py-6">
    &copy; <?= date("Y") ?> ICBT FitConnect. All rights reserved.
</footer>

</body>
</html>