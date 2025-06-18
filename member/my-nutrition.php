<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include PDO config

include('../includes/session-check.php');
checkRole(['member']);

// Database connection using PDO
try {
    // Assuming the $pdo object is already created in db.php
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}

// Generate CSRF token if not set
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Handle nutrition plan request/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_nutrition_plan'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $dietary_info = filter_input(INPUT_POST, 'dietary_preferences', FILTER_SANITIZE_STRING); // Renamed
        $fitness_goal = filter_input(INPUT_POST, 'fitness_goal', FILTER_SANITIZE_STRING);

        try {
            // Ensure member record exists and is updated
            $stmt = $pdo->prepare("INSERT INTO member (member_id) VALUES (:member_id) ON DUPLICATE KEY UPDATE member_id = member_id");
            $stmt->execute([':member_id' => $user_id]);

            // Update member table with fitness goal and health issues
            $stmt = $pdo->prepare("UPDATE member SET fitness_goal = :fitness_goal, health_issues = :health_issues WHERE member_id = :member_id");
            $stmt->execute([
                ':fitness_goal' => $fitness_goal,
                ':health_issues' => $dietary_info, // Storing dietary info here
                ':member_id' => $user_id
            ]);

            // Insert new nutrition plan request
            $title = "Nutrition Plan Request for Member {$user_id}";
            $details = "Dietary Preferences: " . ($dietary_info ?: 'None') . "\nFitness Goal: " . ($fitness_goal ?: 'None');
            $status = 'active';

            // Assuming you assign the trainer later, so trainer_id is left NULL or handled elsewhere
            $stmt = $pdo->prepare("INSERT INTO nutrition_plan (member_id, title, details, start_date, status, created_on) 
                                   VALUES (:member_id, :title, :details, CURDATE(), :status, NOW())");
            $stmt->execute([
                ':member_id' => $user_id,
                ':title' => $title,
                ':details' => $details,
                ':status' => $status
            ]);

            $success = "Nutrition plan request submitted! Await trainer assignment.";
            file_put_contents('logs/nutrition.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} requested nutrition plan\n", FILE_APPEND);
        } catch (PDOException $e) {
            $error = "Error processing request: " . $e->getMessage();
        }
    }
}

// Fetch current nutrition plan
try {
    $stmt = $pdo->prepare("
        SELECT np.plan_id, np.title, np.details, np.start_date, np.end_date, np.status, u.name as trainer_name
        FROM nutrition_plan np
        LEFT JOIN trainer t ON np.trainer_id = t.trainer_id
        LEFT JOIN users u ON t.trainer_id = u.user_id
        WHERE np.member_id = :member_id AND np.status = 'active'
        ORDER BY np.created_on DESC
        LIMIT 1
    ");
    $stmt->execute([':member_id' => $user_id]);
    $nutrition_plan = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error fetching nutrition plan: " . $e->getMessage();
}

// Fetch member profile (fitness goal, health issues)
try {
    $stmt = $pdo->prepare("SELECT fitness_goal, health_issues FROM member WHERE member_id = :member_id");
    $stmt->execute([':member_id' => $user_id]);
    $member_profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['fitness_goal' => '', 'health_issues' => ''];
} catch (PDOException $e) {
    $error = "Error fetching member profile: " . $e->getMessage();
}

// Close PDO connection (not strictly necessary as PHP will handle it at the end of the script)
$pdo = null;
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-nutrition.css" rel="stylesheet">
    <title>My Nutrition | Member</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <!-- Animated Background -->
    <div class="animated-bg"></div>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="sidenav" id="member_sidenav">
                <!-- Member Dashboard Links -->
                <div class="member-links">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="my-profile.php">
                        <i class="fas fa-user"></i>
                        <span>My Profile</span>
                    </a>
                    <a href="my-subscription.php">
                        <i class="fas fa-id-card-alt"></i>
                        <span>My Subscription</span>
                    </a>
                    <a href="my-attendance.php">
                        <i class="fas fa-calendar-check"></i>
                        <span>Attendance</span>
                    </a>
                    <a href="my-workout.php">
                        <i class="fas fa-dumbbell"></i>
                        <span>Workout Plan</span>
                    </a>
                    <a href="my-nutrition.php">
                        <i class="fas fa-apple-alt"></i>
                        <span>Nutrition Plan</span>
                    </a>
                    <a href="my-progress.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Progress</span>
                    </a>
                    <a href="my-bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Bookings</span>
                    </a>
                    <a href="my-rewards.php">
                        <i class="fas fa-gift"></i>
                        <span>Rewards</span>
                    </a>
                    <a href="../auth/logout.php" onclick="return confirm('Are you sure you want to log out?');">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>

            <div class="relative bg-none">
                <!-- Motivational Background Text -->
                <div class="motivational-text" id="motivationalText">STRONGER</div>
                
                <!-- Motivational Quote -->
                <div class="nutrition-quote" id="nutritionQuote">
                    "Your body is your temple. Keep it pure and clean for the soul to reside in." 💪
                </div>
                
                <!-- Header with solid color -->
                <div class="solid-header text-white py-8 mb-8 rounded-lg">
                    <div class="container mx-auto px-4">
                        <div class="text-center">
                            <div class="flex justify-center items-center mb-4">
                                <i class="fas fa-apple-alt text-4xl mr-3"></i>
                                <h1 class="text-4xl font-bold">My Nutrition</h1>
                            </div>
                            <p class="text-lg opacity-90">Your personalized nutrition journey starts here</p>
                        </div>
                    </div>
                </div>

                <div class="container mx-auto px-4 pb-8">
                    <!-- Success/Error Messages -->
                    <?php if ($success): ?>
                        <div class="max-w-4xl mx-auto mb-6">
                            <div class="bg-gradient-to-r from-green-400 to-green-600 text-white p-4 rounded-lg shadow-lg card-hover">
                                <div class="flex items-center">
                                    <i class="fas fa-check-circle text-2xl mr-3"></i>
                                    <p class="font-medium"><?php echo htmlspecialchars($success); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="max-w-4xl mx-auto mb-6">
                            <div class="bg-gradient-to-r from-red-400 to-red-600 text-white p-4 rounded-lg shadow-lg card-hover">
                                <div class="flex items-center">
                                    <i class="fas fa-exclamation-triangle text-2xl mr-3"></i>
                                    <p class="font-medium"><?php echo htmlspecialchars($error); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Current Nutrition Plan -->
                    <div class="max-w-4xl mx-auto mb-8">
                        <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover border-l-4 border-blue-500">
                            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white p-6">
                                <div class="flex items-center">
                                    <i class="fas fa-clipboard-list text-2xl mr-3"></i>
                                    <h2 class="text-2xl font-bold">Current Nutrition Plan</h2>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <?php if ($nutrition_plan): ?>
                                    <div class="grid md:grid-cols-2 gap-6">
                                        <div class="space-y-4">
                                            <div class="flex items-center p-3 bg-blue-50 rounded-lg">
                                                <i class="fas fa-tag text-blue-600 mr-3"></i>
                                                <div>
                                                    <p class="text-sm text-gray-600">Title</p>
                                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($nutrition_plan['title']); ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center p-3 bg-red-50 rounded-lg">
                                                <i class="fas fa-user-tie text-red-600 mr-3"></i>
                                                <div>
                                                    <p class="text-sm text-gray-600">Trainer</p>
                                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($nutrition_plan['trainer_name'] ?: 'Not assigned'); ?></p>
                                                </div>
                                            </div>
                                            
                                            <div class="flex items-center p-3 bg-green-50 rounded-lg">
                                                <i class="fas fa-calendar-alt text-green-600 mr-3"></i>
                                                <div>
                                                    <p class="text-sm text-gray-600">Start Date</p>
                                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($nutrition_plan['start_date']); ?></p>
                                                </div>
                                            </div>
                                            
                                            <?php if ($nutrition_plan['end_date']): ?>
                                                <div class="flex items-center p-3 bg-yellow-50 rounded-lg">
                                                    <i class="fas fa-calendar-check text-yellow-600 mr-3"></i>
                                                    <div>
                                                        <p class="text-sm text-gray-600">End Date</p>
                                                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($nutrition_plan['end_date']); ?></p>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                                                <i class="fas fa-info-circle text-gray-600 mr-3"></i>
                                                <div>
                                                    <p class="text-sm text-gray-600">Status</p>
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium <?php echo $nutrition_plan['status'] === 'active' ? 'bg-green-100 text-green-800 status-badge' : 'bg-red-100 text-red-800'; ?>">
                                                        <i class="fas fa-circle text-xs mr-2"></i>
                                                        <?php echo htmlspecialchars($nutrition_plan['status']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div>
                                            <div class="bg-gradient-to-br from-gray-50 to-gray-100 p-4 rounded-lg h-full">
                                                <div class="flex items-center mb-3">
                                                    <i class="fas fa-file-alt text-blue-600 mr-2"></i>
                                                    <h3 class="font-semibold text-gray-800">Plan Details</h3>
                                                </div>
                                                <pre class="text-sm text-gray-700 whitespace-pre-wrap leading-relaxed"><?php echo htmlspecialchars($nutrition_plan['details']); ?></pre>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-12">
                                        <i class="fas fa-utensils text-6xl text-gray-300 mb-4"></i>
                                        <p class="text-xl text-gray-500 mb-2">No active nutrition plan found</p>
                                        <p class="text-gray-400">Submit a request below to get started!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Nutrition Plan Request Form -->
                    <div class="max-w-4xl mx-auto mb-8">
                        <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover border-l-4 border-red-500">
                            <div class="bg-gradient-to-r from-red-600 to-red-700 text-white p-6">
                                <div class="flex items-center">
                                    <i class="fas fa-plus-circle text-2xl mr-3"></i>
                                    <h2 class="text-2xl font-bold">Request/Update Nutrition Plan</h2>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <form method="POST" class="space-y-6">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                    
                                    <div class="grid md:grid-cols-2 gap-6">
                                        <div>
                                            <label for="fitness_goal" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                                <i class="fas fa-bullseye text-blue-600 mr-2"></i>
                                                Fitness Goal
                                            </label>
                                            <input type="text" name="fitness_goal" id="fitness_goal" 
                                                value="<?php echo htmlspecialchars($member_profile['fitness_goal']); ?>" 
                                                class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                                placeholder="e.g., Weight Loss, Muscle Gain, Endurance" required>
                                        </div>
                                        
                                        <div>
                                            <label for="dietary_preferences" class="flex items-center text-sm font-medium text-gray-700 mb-2">
                                                <i class="fas fa-leaf text-green-600 mr-2"></i>
                                                Dietary Preferences/Restrictions
                                            </label>
                                            <textarea name="dietary_preferences" id="dietary_preferences" rows="4" 
                                                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg shadow-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent" 
                                                    placeholder="e.g., Vegetarian, No Dairy, Low Carb, Allergies..."><?php echo htmlspecialchars($member_profile['health_issues']); ?></textarea>
                                        </div>
                                    </div>
                                    
                                    <div class="text-center">
                                        <button type="submit" name="request_nutrition_plan" 
                                                class="btn-primary2 text-white font-bold py-4 px-8 rounded-lg shadow-lg">
                                            <i class="fas fa-paper-plane mr-2"></i>
                                            Submit Nutrition Plan Request
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Member Profile -->
                    <div class="max-w-4xl mx-auto mb-8">
                        <div class="bg-white rounded-xl shadow-lg overflow-hidden card-hover border-l-4 border-purple-500">
                            <div class="bg-gradient-to-r from-purple-600 to-purple-700 text-white p-6">
                                <div class="flex items-center">
                                    <i class="fas fa-user-circle text-2xl mr-3"></i>
                                    <h2 class="text-2xl font-bold">Your Profile</h2>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <div class="grid md:grid-cols-2 gap-6">
                                    <div class="flex items-center p-4 bg-blue-50 rounded-lg">
                                        <i class="fas fa-target text-blue-600 text-2xl mr-4"></i>
                                        <div>
                                            <p class="text-sm text-gray-600 mb-1">Fitness Goal</p>
                                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($member_profile['fitness_goal'] ?: 'Not set'); ?></p>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center p-4 bg-red-50 rounded-lg">
                                        <i class="fas fa-heart text-red-600 text-2xl mr-4"></i>
                                        <div>
                                            <p class="text-sm text-gray-600 mb-1">Health Issues/Dietary Preferences</p>
                                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($member_profile['health_issues'] ?: 'None specified'); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation -->
                    <div class="text-center">
                        <a href="dashboard.php" class="btn-secondary text-white font-bold py-3 px-6 rounded-lg shadow-lg inline-flex items-center">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/member/my-nutrition.js"></script>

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
        const sidenav = document.getElementById('member_sidenav');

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