<?php
session_start();

// Check if user is logged in
//if (!isset($_SESSION['user_id'])) {
  //  header("Location: login.php");
 //   exit();
//}

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle profile photo upload
if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (in_array($_FILES['profile_picture']['type'], $allowed_types) && $_FILES['profile_picture']['size'] <= $max_size) {
        $upload_dir = 'uploads/profile_pictures/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
        $new_filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
            $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
            $stmt->execute([$upload_path, $_SESSION['user_id']]);
            $photo_success = "Profile photo updated successfully!";
        }
    }
}

// Fetch user data
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT u.name, u.email, u.phone_number, u.profile_picture, m.age, m.gender, m.fitness_goal, m.health_issues, m.join_date 
    FROM users u 
    LEFT JOIN member m ON u.user_id = m.member_id 
    WHERE u.user_id = ? AND u.role = 'member'
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        // photo upload handling here
    } else {
        // Profile update handling
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone_number = trim($_POST['phone_number'] ?? '');
        $age = filter_var($_POST['age'] ?? null, FILTER_VALIDATE_INT);
        $gender = trim($_POST['gender'] ?? '');
        $fitness_goal = trim($_POST['fitness_goal'] ?? '');
        $health_issues = trim($_POST['health_issues'] ?? '');

        if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && 
            (empty($phone_number) || preg_match("/^[0-9]{10}$/", $phone_number)) &&
            in_array($gender, ['male', 'female', 'other'])) {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone_number = ? WHERE user_id = ?");
                $stmt->execute([$name, $email, $phone_number, $user_id]);

                $stmt = $pdo->prepare("SELECT member_id FROM member WHERE member_id = ?");
                $stmt->execute([$user_id]);
                $exists = $stmt->rowCount() > 0;

                if ($exists) {
                    $stmt = $pdo->prepare("UPDATE member SET age = ?, gender = ?, fitness_goal = ?, health_issues = ? WHERE member_id = ?");
                    $stmt->execute([$age, $gender, $fitness_goal, $health_issues, $user_id]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO member (member_id, age, gender, fitness_goal, health_issues, join_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
                    $stmt->execute([$user_id, $age, $gender, $fitness_goal, $health_issues]);
                }

                $pdo->commit();
                $success = "Profile updated successfully!";

                // Update $user to reflect changes
                $user['name'] = $name;
                $user['email'] = $email;
                $user['phone_number'] = $phone_number;
                $user['age'] = $age;
                $user['gender'] = $gender;
                $user['fitness_goal'] = $fitness_goal;
                $user['health_issues'] = $health_issues;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Error updating profile: " . $e->getMessage();
            }
        } else {
            $error = "Please provide valid input for all required fields.";
        }
    }
}
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-profile.css" rel="stylesheet">
    <title>My Profile | Member</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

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

            <div class="min-h-screen">
                <!-- Animated Fitness Background -->
                <div class="fitness-bg">
                    <i class="fitness-icon fas fa-dumbbell"></i>
                    <i class="fitness-icon fas fa-running"></i>
                </div>

                <div class="content-wrapper">
                    <div class="container mx-auto px-4 py-8">
                        <!-- Header Section with ICBT Branding -->
                        <div class="text-center mb-8">
                            <div class="flex justify-center items-center mb-4">
                                <div class="bg-white rounded-full p-4 shadow-lg mr-4">
                                    <i class="fas fa-graduation-cap text-3xl text-red-600"></i>
                                </div>
                                <div class="text-left">
                                    <h1 class="text-4xl font-bold text-white">ICBT FitConnect</h1>
                                    <p class="text-white opacity-90 text-lg">Student Profile Management</p>
                                </div>
                            </div>
                        </div>

                        <!-- Profile Photo Section -->
                        <div class="max-w-md mx-auto mb-8">
                            <div class="form-section rounded-2xl card-shadow p-6">
                                <h2 class="text-xl font-semibold text-gray-800 mb-4 text-center flex items-center justify-center">
                                    <i class="fas fa-camera text-red-600 mr-2"></i>
                                    Profile Photo
                                </h2>
                                <form method="POST" enctype="multipart/form-data" id="photoForm">
                                    <div class="profile-photo-container mb-4">
                                        <div class="profile-photo icbt-gradient flex items-center justify-center">
                                            <i class="fas fa-user text-white text-4xl"></i>
                                        </div>
                                        <div class="photo-overlay" onclick="document.getElementById('profile_picture').click()">
                                            <i class="fas fa-camera text-white text-2xl"></i>
                                        </div>
                                    </div>
                                    <input type="file" id="profile_picture" name="profile_picture" accept="image/*" class="hidden">
                                    <p class="text-sm text-gray-600 text-center">Click on photo to change</p>
                                </form>
                            </div>
                        </div>

                        <!-- Success Message -->
                        <?php if (!empty($success)): ?>
                            <div class="notification-slide max-w-md mx-auto mb-6 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg flex items-center">
                                <i class="fas fa-check-circle text-xl mr-3"></i>
                                <span><?php echo htmlspecialchars($success); ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Error Message -->
                        <?php if (!empty($error)): ?>
                            <div class="notification-slide max-w-md mx-auto mb-6 bg-red-500 text-white px-6 py-4 rounded-lg shadow-lg flex items-center">
                                <i class="fas fa-times-circle text-xl mr-3"></i>
                                <span><?php echo htmlspecialchars($error); ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Profile Form -->
                        <div class="max-w-4xl mx-auto">
                            <div class="form-section rounded-2xl card-shadow p-8">
                                <form method="POST" action="" class="space-y-6">
                                    <!-- Personal Information Section -->
                                    <div class="mb-8">
                                        <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                                            <i class="fas fa-user-circle text-red-600 mr-3"></i>
                                            Personal Information
                                        </h2>
                                        <div class="grid md:grid-cols-2 gap-6">
                                            <div class="space-y-2">
                                                <label for="name" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-signature text-red-500 mr-2"></i>
                                                    Full Name
                                                </label>
                                                <input type="text" name="name" id="name" 
                                                value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>"
                                                class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:outline-none transition-all duration-300" 
                                                required>
                                            </div>
                                            <div class="space-y-2">
                                                <label for="email" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-envelope text-red-500 mr-2"></i>
                                                    Email Address
                                                </label>
                                                <input type="email" name="email" id="email"
                                                value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                                class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:outline-none transition-all duration-300" 
                                                required>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Contact & Demographics -->
                                    <div class="mb-8">
                                        <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                                            <i class="fas fa-address-card text-blue-600 mr-3"></i>
                                            Contact & Demographics
                                        </h2>
                                        <div class="grid md:grid-cols-3 gap-6">
                                            <div class="space-y-2">
                                                <label for="phone_number" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-phone text-blue-500 mr-2"></i>
                                                    Phone Number
                                                </label>
                                                <input type="text" name="phone_number" id="phone_number"
                                                    value="<?php echo htmlspecialchars($user['phone_number'] ?? ''); ?>" 
                                                    class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-all duration-300" 
                                                    pattern="^$|[0-9]{10}" 
                                                    title="Phone number must be exactly 10 digits or leave empty">
                                            </div>
                                            <div class="space-y-2">
                                                <label for="age" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-birthday-cake text-blue-500 mr-2"></i>
                                                    Age
                                                </label>
                                                <input type="number" name="age" id="age" 
                                                    value="<?php echo htmlspecialchars($user['age'] ?? ''); ?>" 
                                                    class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-all duration-300" 
                                                    min="1">
                                            </div>
                                            <div class="space-y-2">
                                                <label for="gender" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-venus-mars text-blue-500 mr-2"></i>
                                                    Gender
                                                </label>
                                                <select name="gender" id="gender" 
                                                        class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-all duration-300" 
                                                        required>
                                                    <option value="male" <?php if (($user['gender'] ?? '') === 'male') echo 'selected'; ?>>Male</option>
                                                    <option value="female" <?php if (($user['gender'] ?? '') === 'female') echo 'selected'; ?>>Female</option>
                                                    <option value="other" <?php if (($user['gender'] ?? '') === 'other') echo 'selected'; ?>>Other</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Fitness Information -->
                                    <div class="mb-8">
                                        <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                                            <i class="fas fa-dumbbell text-red-600 mr-3"></i>
                                            Fitness Information
                                        </h2>
                                        <div class="grid md:grid-cols-2 gap-6">
                                            <div class="space-y-2">
                                                <label for="fitness_goal" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-target text-red-500 mr-2"></i>
                                                    Fitness Goal
                                                </label>
                                                <input type="text" name="fitness_goal" id="fitness_goal" 
                                                        value="<?php echo htmlspecialchars($user['fitness_goal'] ?? ''); ?>" 
                                                        class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:outline-none transition-all duration-300"
                                                        placeholder="e.g., Weight loss, Muscle building, Endurance">
                                            </div>
                                            <div class="space-y-2">
                                                <label for="join_date" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                    <i class="fas fa-calendar-alt text-red-500 mr-2"></i>
                                                    Member Since
                                                </label>
                                                <input type="text" value="<?php echo htmlspecialchars($user['join_date'] ?? ''); ?>" 
                                                    class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg bg-gray-50 text-gray-600" 
                                                    readonly>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Health Information -->
                                    <div class="mb-8">
                                        <h2 class="text-2xl font-semibold text-gray-800 mb-6 flex items-center">
                                            <i class="fas fa-heart text-blue-600 mr-3"></i>
                                            Health Information
                                        </h2>
                                        <div class="space-y-2">
                                            <label for="health_issues" class="block text-sm font-semibold text-gray-700 flex items-center">
                                                <i class="fas fa-notes-medical text-blue-500 mr-2"></i>
                                                Health Issues or Medical Conditions
                                            </label>
                                            <textarea name="health_issues" id="health_issues" rows="4"
                                            class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-all duration-300 resize-none"
                                            placeholder="Please describe any health conditions, injuries, or medical considerations..."><?php echo htmlspecialchars($user['health_issues'] ?? ''); ?></textarea>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="flex flex-col sm:flex-row gap-4 justify-center pt-6 border-t border-gray-200">
                                        <button type="submit" 
                                                class="btn-hover icbt-gradient text-white px-8 py-3 rounded-lg font-semibold flex items-center justify-center space-x-2 transition-all duration-300">
                                            <i class="fas fa-save"></i>
                                            <span>Update Profile</span>
                                        </button>
                                        <a href="dashboard.php" 
                                        class="btn-hover bg-gray-600 text-white px-8 py-3 rounded-lg font-semibold flex items-center justify-center space-x-2 transition-all duration-300 hover:bg-gray-700">
                                            <i class="fas fa-arrow-left"></i>
                                            <span>Back to Dashboard</span>
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Footer with ICBT Branding -->
                        <div class="text-center mt-12">
                            <div class="flex justify-center items-center space-x-4 mb-4">
                                <div class="bg-white rounded-full p-2">
                                    <i class="fas fa-graduation-cap text-red-600 text-xl"></i>
                                </div>
                                <div class="bg-white rounded-full p-2">
                                    <i class="fas fa-dumbbell text-blue-600 text-xl"></i>
                                </div>
                            </div>
                            <p class="text-white opacity-80 font-medium">
                                ICBT Campus - International College of Business & Technology
                            </p>
                            <p class="text-white opacity-60 text-sm mt-1">
                                FitConnect Student Portal - Empowering Your Fitness Journey
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/member/my-profile.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>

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