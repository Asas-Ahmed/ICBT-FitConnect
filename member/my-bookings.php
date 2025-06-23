<?php
session_start();
require_once '../config/db.php';

if (!defined('BASE_URL')) {
    define('BASE_URL', '/');
}

include('../includes/session-check.php');
checkRole(['member']);

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token for all POST requests
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error_message'] = "Invalid CSRF token. Please try again.";
        header("Location: my-bookings.php");
        exit();
    } else {
        // Handle new booking
        if (isset($_POST['book_class'])) {
            $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);

            if (!$class_id) {
                $_SESSION['error_message'] = "Invalid class selected.";
            } else {
                // Check class availability and capacity
                $stmt = $pdo->prepare("
                    SELECT capacity,
                           (SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked') AS booked_count,
                           schedule_time
                    FROM classsession c
                    WHERE c.class_id = :class_id AND c.status = 'scheduled' AND c.schedule_time > NOW()
                ");
                $stmt->execute(['class_id' => $class_id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($row) {
                    if ($row['booked_count'] < $row['capacity']) {
                        // Check if member already booked this class
                        $stmt = $pdo->prepare("SELECT booking_id FROM classbooking WHERE class_id = :class_id AND member_id = :user_id AND status = 'booked'");
                        $stmt->execute(['class_id' => $class_id, 'user_id' => $user_id]);

                        if ($stmt->rowCount() === 0) {
                            // Insert new booking
                            $stmt = $pdo->prepare("INSERT INTO classbooking (class_id, member_id, booking_date, status) VALUES (:class_id, :user_id, NOW(), 'booked')");
                            try {
                                $stmt->execute(['class_id' => $class_id, 'user_id' => $user_id]);
                                $_SESSION['success_message'] = "You have successfully booked the class!";
                            } catch (PDOException $e) {
                                $_SESSION['error_message'] = "Something went wrong while booking. Please try again.";
                            }
                        } else {
                            $_SESSION['error_message'] = "You have already booked this class.";
                        }
                    } else {
                        $_SESSION['error_message'] = "Class is fully booked.";
                    }
                } else {
                    $_SESSION['error_message'] = "Invalid or unavailable class.";
                }
            }
            header("Location: my-bookings.php");
            exit();
        }
        // Handle booking cancellation
        elseif (isset($_POST['cancel_booking'])) {
            $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

            if (!$booking_id) {
                $_SESSION['error_message'] = "Invalid booking selected for cancellation.";
            } else {
                // Fetch booking details to ensure it belongs to the user and is cancellable
                $stmt = $pdo->prepare("
                    SELECT cb.class_id, cs.schedule_time
                    FROM classbooking cb
                    JOIN classsession cs ON cb.class_id = cs.class_id
                    WHERE cb.booking_id = :booking_id AND cb.member_id = :user_id AND cb.status = 'booked'
                ");
                $stmt->execute(['booking_id' => $booking_id, 'user_id' => $user_id]);
                $booking_to_cancel = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($booking_to_cancel) {
                    $schedule_time = new DateTime($booking_to_cancel['schedule_time']);
                    $current_time = new DateTime();
                    $interval = $current_time->diff($schedule_time);
                    $minutes_until_class = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

                    // Allow cancellation if the class is in the future and more than 2 hours (120 minutes) away
                    if ($schedule_time > $current_time && $minutes_until_class >= 120) {
                        $stmt = $pdo->prepare("UPDATE classbooking SET status = 'cancelled' WHERE booking_id = :booking_id AND member_id = :user_id");
                        try {
                            $stmt->execute(['booking_id' => $booking_id, 'user_id' => $user_id]);
                            $_SESSION['success_message'] = "Booking successfully cancelled!";
                        } catch (PDOException $e) {
                            $_SESSION['error_message'] = "Something went wrong while cancelling. Please try again.";
                        }
                    } else {
                        $_SESSION['error_message'] = "This booking cannot be cancelled. It's too close to the class time (less than 2 hours) or has already passed.";
                    }
                } else {
                    $_SESSION['error_message'] = "Booking not found or you don't have permission to cancel it.";
                }
            }
            header("Location: my-bookings.php");
            exit();
        }
    }
}

// Retrieve messages from session
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Fetch member's bookings for display
$stmt = $pdo->prepare("
    SELECT cb.booking_id, cb.class_id, cb.booking_date, cb.status, c.title, c.schedule_time, c.location
    FROM classbooking cb
    JOIN classsession c ON cb.class_id = c.class_id
    WHERE cb.member_id = :user_id
    ORDER BY c.schedule_time DESC
");
$stmt->execute(['user_id' => $user_id]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch available classes for booking display
$stmt = $pdo->prepare("
    SELECT c.class_id, c.title, c.schedule_time, c.location, c.capacity,
           (SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked') AS booked_count
    FROM classsession c
    WHERE c.status = 'scheduled'
      AND c.schedule_time > NOW()
      AND (
          SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked'
      ) < c.capacity
    ORDER BY c.schedule_time ASC
");
$stmt->execute();
$available_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<?php include('../includes/header.php'); ?>     
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-bookings.css" rel="stylesheet">
    <title>My Bookings | Member</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <main>
            <div class="sidenav" id="member_sidenav">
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

            <div class="min-h-screen bg-gray-50">
                <div class="gradient-bg text-white py-8 mb-8" style="border-radius: 15px;">
                    <div class="container mx-auto px-6">
                        <div class="text-center">
                            <i class="fas fa-dumbbell text-4xl mb-4"></i>
                            <h1 class="text-4xl font-bold mb-2">My Bookings</h1>
                            <p class="text-blue-100">Manage your fitness class bookings</p>
                        </div>
                    </div>
                </div>

                <div class="container mx-auto px-6 pb-12">
                    <?php if (!empty($success)): ?>
                        <div class="animate-fadeInUp">
                            <div id="success-message" class="bg-green-600 border-l-4 border-green-700 text-white p-4 mb-6 rounded-r-lg card-shadow" role="alert">
                                <div class="flex items-center">
                                    <i class="fas fa-check-circle mr-3 text-green-100"></i>
                                    <p class="font-medium"><?php echo htmlspecialchars($success); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php elseif (!empty($error)): ?>
                        <div class="animate-fadeInUp">
                            <div id="error-message" class="bg-red-600 border-l-4 border-red-700 text-white p-4 mb-6 rounded-r-lg card-shadow" role="alert">
                                <div class="flex items-center">
                                    <i class="fas fa-exclamation-triangle mr-3 text-red-100"></i>
                                    <p class="font-medium"><?php echo htmlspecialchars($error); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                    <div class="max-w-5xl mx-auto mb-8 animate-fadeInUp">
                        <div class="bg-white rounded-xl card-shadow overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-600 to-red-600 text-white p-6">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-plus text-2xl mr-4"></i>
                                    <h2 class="text-2xl font-bold">Book a New Class</h2>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="text-center text-gray-600 mb-6" id="no-available-classes" style="display: none;">
                                    <i class="fas fa-calendar-times text-4xl mb-4 text-gray-400"></i>
                                    <p class="text-lg">No classes available for booking at the moment.</p>
                                </div>

                                <?php if (!empty($available_classes)): ?>
                                    <form method="POST" class="space-y-6" id="booking-form" action="">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                                        <div>
                                            <label for="class_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                                <i class="fas fa-search mr-2 text-blue-600"></i>Select Class
                                            </label>
                                            <select name="class_id" id="class_id" class="w-full border-2 border-gray-200 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300" required>
                                                <option value="">Choose a class</option>
                                                <?php foreach ($available_classes as $class): ?>
                                                    <option value="<?php echo $class['class_id']; ?>">
                                                        <?php echo htmlspecialchars($class['title']); ?>
                                                        (<?php echo date('Y-m-d h:i A', strtotime($class['schedule_time'])); ?>,
                                                        <?php echo htmlspecialchars($class['location']); ?>)
                                                        [<?php echo $class['capacity'] - $class['booked_count']; ?> spots left]
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <button type="submit" name="book_class" class="w-full btn-primary2 text-white py-4 px-6 rounded-lg font-semibold text-lg">
                                            <i class="fas fa-plus-circle mr-2"></i>Book This Class
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="max-w-6xl mx-auto animate-fadeInUp">
                        <div class="bg-white rounded-xl card-shadow overflow-hidden">
                            <div class="bg-gradient-to-r from-red-600 to-blue-600 text-white p-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-history text-2xl mr-4"></i>
                                        <h2 class="text-2xl font-bold">Booking History</h2>
                                    </div>
                                    <div class="bg-white bg-opacity-20 rounded-full px-4 py-2">
                                        <span class="text-sm font-medium">Total: <?php echo count($bookings); ?> bookings</span>
                                    </div>
                                </div>
                            </div>

                            <div class="p-6">
                                <div class="text-center text-gray-600 mb-6" id="no-bookings" style="display: none;">
                                    <i class="fas fa-clipboard-list text-4xl mb-4 text-gray-400"></i>
                                    <p class="text-lg">No bookings found. Book your first class above!</p>
                                </div>

                                <div class="overflow-x-auto" id="booking-table-container">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th scope="col" class="py-2 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class Title</th>
                                                <th scope="col" class="py-2 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Scheduled Time</th>
                                                <th scope="col" class="py-2 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Location</th>
                                                <th scope="col" class="py-2 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Booking Date</th>
                                                <th scope="col" class="py-2 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                                <th scope="col" class="py-2 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            <?php foreach ($bookings as $booking): ?>
                                                <tr class="table-row border-b border-gray-200 transition-all duration-300 hover:bg-gray-50">
                                                    <td class="py-4 px-6 font-medium text-gray-900"><?php echo htmlspecialchars($booking['title']); ?></td>
                                                    <td class="py-4 px-6 text-gray-600"><?php echo date('Y-m-d h:i A', strtotime($booking['schedule_time'])); ?></td>
                                                    <td class="py-4 px-6 text-gray-600">
                                                        <i class="fas fa-location-dot mr-1 text-red-500"></i><?php echo htmlspecialchars($booking['location']); ?>
                                                    </td>
                                                    <td class="py-4 px-6 text-gray-600"><?php echo date('Y-m-d h:i A', strtotime($booking['booking_date'])); ?></td>
                                                    <td class="py-4 px-6">
                                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium <?php echo ($booking['status'] == 'booked') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> status-badge">
                                                            <i class="fas <?php echo ($booking['status'] == 'booked') ? 'fa-check-circle' : 'fa-times-circle'; ?> mr-1"></i><?php echo ucfirst($booking['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td class="py-4 px-6">
                                                        <?php
                                                            $class_time = new DateTime($booking['schedule_time']);
                                                            $current_time = new DateTime();
                                                            $interval = $current_time->diff($class_time);
                                                            // Calculate total minutes difference. Hours are (days * 24 + hours)
                                                            $minutes_until_class = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;

                                                            // Allow cancellation if the class is in the future and more than 2 hours (120 minutes) away AND status is booked
                                                            $can_cancel = ($class_time > $current_time) && ($minutes_until_class >= 120) && ($booking['status'] == 'booked');
                                                        ?>
                                                        <?php if ($can_cancel): ?>
                                                            <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                                                <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                                <button type="submit" name="cancel_booking" class="btn-danger text-white px-4 py-2 rounded-lg text-sm font-medium transition duration-200 ease-in-out hover:bg-red-700">
                                                                    <i class="fas fa-times-circle mr-1"></i>Cancel
                                                                </button>
                                                            </form>
                                                        <?php else: ?>
                                                            <span class="text-gray-400 text-sm">
                                                                <i class="fas fa-ban mr-1"></i>N/A
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="bg-gray-50 px-6 py-4 border-t border-gray-200">
                                <div class="flex justify-between items-center">
                                    <div class="text-sm text-gray-600">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        You can cancel bookings up to 2 hours before class time
                                    </div>
                                    <a href="dashboard.php" class="inline-flex items-center px-6 py-2 bg-gradient-to-r from-blue-600 to-red-600 text-white rounded-lg font-medium hover:from-blue-700 hover:to-red-700 transition-all duration-300">
                                        <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/member/my-bookings.js"></script>

    <script type="module">
        import Lenis from 'https://unpkg.com/lenis@1.1.13/dist/lenis.mjs';

        const lenis = new Lenis();

        function raf(time) {
            lenis.raf(time);
            requestAnimationFrame(raf);
        }

        requestAnimationFrame(raf);
    </script>
</body>
</html>