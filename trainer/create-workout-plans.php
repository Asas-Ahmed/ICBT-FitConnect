<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include the database configuration
include('../includes/session-check.php');
checkRole(['trainer']);

// Initialize message variable
$message = "";

// Check if form is submitted via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form values and sanitize inputs
    $plan_title = htmlspecialchars(trim($_POST['plan_title']));
    $start_date = htmlspecialchars(trim($_POST['start_date']));
    $end_date = htmlspecialchars(trim($_POST['end_date']));
    $member_id = intval($_POST['member_id']);
    $trainer_id = intval($_POST['trainer_id']);

    // Prepare exercises array
    $exercises = [];
    foreach ($_POST['exercise'] as $index => $ex) {
        // Sanitize and validate exercise input
        $exercise = htmlspecialchars(trim($ex));
        $sets = intval($_POST['sets'][$index]);
        $reps = intval($_POST['reps'][$index]);

        // Validate sets and reps to ensure they are positive integers
        if ($sets > 0 && $reps > 0 && !empty($exercise)) {
            $exercises[] = [
                'exercise' => $exercise,
                'sets' => $sets,
                'reps' => $reps
            ];
        }
    }

    // Check if there are any exercises to save
    if (empty($exercises)) {
        $message = "Please add at least one valid exercise.";
    } else {
        // Convert exercises to JSON format
        $plan_details = json_encode($exercises);

        try {
            // Prepare the SQL statement using PDO
            $stmt = $pdo->prepare("INSERT INTO workoutplan (member_id, trainer_id, plan_title, plan_details, start_date, end_date, status, created_on) 
                                   VALUES (:member_id, :trainer_id, :plan_title, :plan_details, :start_date, :end_date, 'active', NOW())");

            // Bind parameters
            $stmt->bindParam(':member_id', $member_id, PDO::PARAM_INT);
            $stmt->bindParam(':trainer_id', $trainer_id, PDO::PARAM_INT);
            $stmt->bindParam(':plan_title', $plan_title, PDO::PARAM_STR);
            $stmt->bindParam(':plan_details', $plan_details, PDO::PARAM_STR);
            $stmt->bindParam(':start_date', $start_date, PDO::PARAM_STR);
            $stmt->bindParam(':end_date', $end_date, PDO::PARAM_STR);

            // Execute the query
            if ($stmt->execute()) {
                $message = "Workout plan created successfully.";
            } else {
                $message = "Error: Unable to create workout plan.";
            }
        } catch (PDOException $e) {
            // Log any exceptions or errors
            error_log("[" . date('Y-m-d H:i:s') . "] DB ERROR: " . $e->getMessage() . PHP_EOL, 3, ERROR_LOG_FILE);
            $message = "Error: " . $e->getMessage();
        }
    }
}

// Fetch all members from the database
$members_stmt = $pdo->prepare("SELECT member_id, user_id FROM member");
$members_stmt->execute();
$members = $members_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all trainers from the database
$trainers_stmt = $pdo->prepare("SELECT trainer_id, user_id FROM trainer");
$trainers_stmt->execute();
$trainers = $trainers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch user names for members and trainers
$users_stmt = $pdo->prepare("SELECT user_id, name FROM users");
$users_stmt->execute();
$users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);

// Create associative arrays for easy lookup
$users_lookup = [];
foreach ($users as $user) {
    $users_lookup[$user['user_id']] = $user['name'];
}
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/trainer/create-workout-plans.css">
    <title>Create Workout Plan | Trainer</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="trainer_sidenav">
                <!-- Trainer Dashboard Links -->
                <div class="trainer-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="assigned-members.php">
                        <i class="fas fa-users"></i>
                        <span>Assigned Members</span>
                    </a>
                    <a href="create-workout-plans.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Create Workout Plans</span>
                    </a>
                    <a href="attendance-check.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Check Attendance</span>
                    </a>
                    <a href="performance-tracking.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Track Performance</span>
                    </a>
                    <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>

            <div class="bg-light-bg">
                <header class="bg-dark-bg text-text-light p-6 shadow-lg text-center">
                    <h1 class="text-3xl font-bold">Create Workout Plan</h1>
                </header>

                <div class="max-w-3xl mx-auto my-10 bg-white p-8 rounded-lg shadow-lg">
                    <?php if ($message): ?>
                        <div class="mb-4 text-green-600 font-semibold text-center"><?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-4">
                            <label class="block font-medium mb-1">Member</label>
                            <select name="member_id" class="w-full border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required>
                                <option value="">Select a member</option>
                                <?php foreach ($members as $member): ?>
                                    <option value="<?= htmlspecialchars($member['member_id']) ?>">
                                        <?= htmlspecialchars($users_lookup[$member['user_id']]) ?> (ID: <?= htmlspecialchars($member['member_id']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="block font-medium mb-1">Trainer</label>
                            <select name="trainer_id" class="w-full border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required>
                                <option value="">Select a trainer</option>
                                <?php foreach ($trainers as $trainer): ?>
                                    <option value="<?= htmlspecialchars($trainer['trainer_id']) ?>">
                                        <?= htmlspecialchars($users_lookup[$trainer['user_id']]) ?> (ID: <?= htmlspecialchars($trainer['trainer_id']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="block font-medium mb-1">Plan Title</label>
                            <input type="text" name="plan_title" class="w-full border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required />
                        </div>

                        <div class="flex gap-4 mb-4">
                            <div class="flex-1">
                                <label class="block font-medium mb-1">Start Date</label>
                                <input type="date" name="start_date" class="w-full border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required />
                            </div>
                            <div class="flex-1">
                                <label class="block font-medium mb-1">End Date</label>
                                <input type="date" name="end_date" class="w-full border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required />
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block font-medium mb-2">Exercises</label>
                            <div id="exercise-list">
                                <div class="flex gap-4 mb-2">
                                    <input type="text" name="exercise[]" placeholder="Exercise" class="flex-1 border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required />
                                    <input type="number" name="sets[]" placeholder="Sets" class="w-24 border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required />
                                    <input type="number" name="reps[]" placeholder="Reps" class="w-24 border px-3 py-2 rounded-lg border-secondary-bg focus:ring-2 focus:ring-primary-color" required />
                                </div>
                            </div>
                            <button type="button" onclick="addExerciseRow()" class="text-primary-color mt-2 hover:underline transition-all">+ Add Exercise</button>
                        </div>

                        <div class="text-center mt-6">
                            <button type="submit" class="bg-primary-color text-text-light px-6 py-3 rounded-lg hover:bg-primary-hover transition-all">Create Plan</button>
                        </div>
                    </form>

                    <div class="text-center mt-6">
                        <a href="dashboard.php" class="text-primary-color hover:underline transition-all">&larr; Back to Dashboard</a>
                    </div>
                </div>
            </div>

                            <?php
                // Fetch all workout plans from the database
                $stmt = $pdo->prepare("SELECT * FROM workoutplan ORDER BY created_on DESC");
                $stmt->execute();
                $workout_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <div class="max-w-3xl mx-auto my-10 bg-card-bg p-8 rounded-lg shadow-lg">
                    <h2 class="text-2xl font-bold mb-4 text-primary-color">All Workout Plans</h2>

                    <?php if (count($workout_plans) > 0): ?>
                        <table class="w-full table-auto">
                            <thead>
                                <tr class="bg-primary-color text-white">
                                    <th class="py-2">Plan ID</th>
                                    <th class="py-2">Trainer ID</th>
                                    <th class="py-2">Member ID</th>
                                    <th class="py-2">Plan Title</th>
                                    <th class="py-2">Start Date</th>
                                    <th class="py-2">End Date</th>
                                    <th class="py-2">Status</th>
                                    <th class="py-2">Exercises</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($workout_plans as $workout_plan): ?>
                                    <tr class="border-b border-gray-300">
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['plan_id']) ?></td>
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['trainer_id']) ?></td>
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['member_id']) ?></td>
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['plan_title']) ?></td>
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['start_date']) ?></td>
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['end_date']) ?></td>
                                        <td class="py-2"><?= htmlspecialchars($workout_plan['status']) ?></td>
                                        <td class="py-2">
                                            <?php
                                            $plan_details = json_decode($workout_plan['plan_details'], true);
                                            foreach ($plan_details as $exercise) {
                                                echo htmlspecialchars($exercise['exercise']) . " (Sets: " . htmlspecialchars($exercise['sets']) . ", Reps: " . htmlspecialchars($exercise['reps']) . ")<br>";
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p class="text-dark">No workout plans found.</p>
                    <?php endif; ?>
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
        const sidenav = document.getElementById('trainer_sidenav');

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
</body>
</html>