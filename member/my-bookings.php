<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include PDO config

include('../includes/session-check.php');
checkRole(['member']);

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        if ($booking_id) {
            // Check if booking is cancellable (booked and class not started)
            $stmt = $pdo->prepare("
                SELECT cb.booking_id 
                FROM classbooking cb 
                JOIN classsession c ON cb.class_id = c.class_id 
                WHERE cb.booking_id = :booking_id AND cb.member_id = :user_id AND cb.status = 'booked' AND c.schedule_time > NOW()
            ");
            $stmt->execute(['booking_id' => $booking_id, 'user_id' => $user_id]);
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->prepare("UPDATE classbooking SET status = 'cancelled' WHERE booking_id = :booking_id");
                if ($stmt->execute(['booking_id' => $booking_id])) {
                    $success = "Booking cancelled successfully!";
                    file_put_contents('../logs/booking.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} cancelled booking {$booking_id}\n", FILE_APPEND);
                } else {
                    $error = "Error cancelling booking.";
                }
            } else {
                $error = "Booking cannot be cancelled.";
            }
        } else {
            $error = "Invalid booking ID.";
        }
    }
}

// Handle new booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_class'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid CSRF token.";
    } else {
        $class_id = filter_input(INPUT_POST, 'class_id', FILTER_VALIDATE_INT);
        if ($class_id) {
            // Check class availability and capacity
            $stmt = $pdo->prepare("
                SELECT capacity, 
                    (SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked') AS booked_count
                FROM classsession c
                WHERE c.class_id = :class_id AND c.status = 'scheduled' AND c.schedule_time > NOW()
            ");
            $stmt->execute(['class_id' => $class_id]);
            $row = $stmt->fetch();
            if ($row) {
                if ($row['booked_count'] < $row['capacity']) {
                    // Check if member already booked this class
                    $stmt = $pdo->prepare("SELECT booking_id FROM classbooking WHERE class_id = :class_id AND member_id = :user_id AND status = 'booked'");
                    $stmt->execute(['class_id' => $class_id, 'user_id' => $user_id]);
                    if ($stmt->rowCount() === 0) {
                        $stmt = $pdo->prepare("INSERT INTO classbooking (class_id, member_id, booking_date, status) VALUES (:class_id, :user_id, NOW(), 'booked')");
                        if ($stmt->execute(['class_id' => $class_id, 'user_id' => $user_id])) {
                            $success = "Class booked successfully!";
                            file_put_contents('../logs/booking.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} booked class {$class_id}\n", FILE_APPEND);
                        } else {
                            $error = "Error booking class.";
                        }
                    } else {
                        $error = "You have already booked this class.";
                    }
                } else {
                    $error = "Class is fully booked.";
                }
            } else {
                $error = "Invalid or unavailable class.";
            }
        } else {
            $error = "Invalid class ID.";
        }
    }
}

// Fetch member's bookings
$stmt = $pdo->prepare("
    SELECT cb.booking_id, cb.class_id, cb.booking_date, cb.status, c.title, c.schedule_time, c.location
    FROM classbooking cb
    JOIN classsession c ON cb.class_id = c.class_id
    WHERE cb.member_id = :user_id
    ORDER BY c.schedule_time DESC
");
$stmt->execute(['user_id' => $user_id]);
$bookings = $stmt->fetchAll();

// Fetch available classes for booking
$stmt = $pdo->prepare("
    SELECT c.class_id, c.title, c.schedule_time, c.location, c.capacity,
           (SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked') AS booked_count
    FROM classsession c
    WHERE c.status = 'scheduled' AND c.schedule_time > NOW()
    ORDER BY c.schedule_time ASC
");
$stmt->execute();
$available_classes = $stmt->fetchAll();
?>

<?php include('../includes/header.php'); ?>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo BASE_URL; ?>assets/css/member/my-bookings.css" rel="stylesheet">
    <title>My Bookings | Member</title>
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

            <div class="min-h-screen bg-gray-50">
                <!-- Header -->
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
                    <!-- Success/Error Messages -->
                    <div class="animate-fadeInUp">
                        <div class="bg-green-50 border-l-4 border-green-400 text-green-800 p-4 mb-6 rounded-r-lg card-shadow" role="alert" style="display: none;" id="success-message">
                            <div class="flex items-center">
                                <i class="fas fa-check-circle mr-3 text-green-500"></i>
                                <p class="font-medium">Success message will appear here</p>
                            </div>
                        </div>
                        
                        <div class="bg-red-50 border-l-4 border-red-400 text-red-800 p-4 mb-6 rounded-r-lg card-shadow" role="alert" style="display: none;" id="error-message">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle mr-3 text-red-500"></i>
                                <p class="font-medium">Error message will appear here</p>
                            </div>
                        </div>
                    </div>

                    <!-- Book a Class Form -->
                    <div class="max-w-5xl mx-auto mb-8 animate-fadeInUp">
                        <div class="bg-white rounded-xl card-shadow overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-600 to-red-600 text-white p-6">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-plus text-2xl mr-4"></i>
                                    <h2 class="text-2xl font-bold">Book a New Class</h2>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <div class="text-center text-gray-600 mb-6" id="no-classes" style="display: none;">
                                    <i class="fas fa-calendar-times text-4xl mb-4 text-gray-400"></i>
                                    <p class="text-lg">No classes available for booking at the moment.</p>
                                </div>
                                
                                <form method="POST" class="space-y-6" id="booking-form">
                                    <input type="hidden" name="csrf_token" value="demo_token">
                                    <div>
                                        <label for="class_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                            <i class="fas fa-search mr-2 text-blue-600"></i>Select Class
                                        </label>
                                        <select name="class_id" id="class_id" class="w-full border-2 border-gray-200 rounded-lg px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300" required>
                                            <option value="">Choose a class</option>
                                            <option value="1">Yoga Basics (2025-06-16 09:00 AM, Studio A) [5 spots left]</option>
                                            <option value="2">HIIT Training (2025-06-16 06:00 PM, Gym Floor) [3 spots left]</option>
                                            <option value="3">Pilates (2025-06-17 10:00 AM, Studio B) [8 spots left]</option>
                                            <option value="4">Strength Training (2025-06-17 07:00 PM, Weight Room) [2 spots left]</option>
                                        </select>
                                    </div>
                                    
                                    <button type="submit" name="book_class" class="w-full btn-primary2 text-white py-4 px-6 rounded-lg font-semibold text-lg">
                                        <i class="fas fa-plus-circle mr-2"></i>Book This Class
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Booking History -->
                    <div class="max-w-6xl mx-auto animate-fadeInUp">
                        <div class="bg-white rounded-xl card-shadow overflow-hidden">
                            <div class="bg-gradient-to-r from-red-600 to-blue-600 text-white p-6">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-history text-2xl mr-4"></i>
                                        <h2 class="text-2xl font-bold">Booking History</h2>
                                    </div>
                                    <div class="bg-white bg-opacity-20 rounded-full px-4 py-2">
                                        <span class="text-sm font-medium">Total: 4 bookings</span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="p-6">
                                <div class="text-center text-gray-600 mb-6" id="no-bookings" style="display: none;">
                                    <i class="fas fa-clipboard-list text-4xl mb-4 text-gray-400"></i>
                                    <p class="text-lg">No bookings found. Book your first class above!</p>
                                </div>
                                
                                <div class="overflow-x-auto">
                                    <table class="w-full bg-white">
                                        <thead>
                                            <tr class="bg-gradient-to-r from-blue-600 to-red-600 text-white">
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-dumbbell mr-2"></i>Class
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-clock mr-2"></i>Date & Time
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-map-marker-alt mr-2"></i>Location
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-calendar-check mr-2"></i>Booked On
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-info-circle mr-2"></i>Status
                                                </th>
                                                <th class="py-4 px-6 text-left font-semibold">
                                                    <i class="fas fa-cogs mr-2"></i>Action
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="table-row border-b border-gray-200 transition-all duration-300">
                                                <td class="py-4 px-6 font-medium text-gray-900">Yoga Basics</td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-16 09:00 AM</td>
                                                <td class="py-4 px-6 text-gray-600">
                                                    <i class="fas fa-location-dot mr-1 text-red-500"></i>Studio A
                                                </td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-15 02:30 PM</td>
                                                <td class="py-4 px-6">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 status-badge">
                                                        <i class="fas fa-check-circle mr-1"></i>Booked
                                                    </span>
                                                </td>
                                                <td class="py-4 px-6">
                                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                        <input type="hidden" name="csrf_token" value="demo_token">
                                                        <input type="hidden" name="booking_id" value="1">
                                                        <button type="submit" name="cancel_booking" class="btn-danger text-white px-4 py-2 rounded-lg text-sm font-medium">
                                                            <i class="fas fa-times-circle mr-1"></i>Cancel
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                            
                                            <tr class="table-row border-b border-gray-200 transition-all duration-300">
                                                <td class="py-4 px-6 font-medium text-gray-900">HIIT Training</td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-14 06:00 PM</td>
                                                <td class="py-4 px-6 text-gray-600">
                                                    <i class="fas fa-location-dot mr-1 text-red-500"></i>Gym Floor
                                                </td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-14 10:15 AM</td>
                                                <td class="py-4 px-6">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                        <i class="fas fa-flag-checkered mr-1"></i>Completed
                                                    </span>
                                                </td>
                                                <td class="py-4 px-6">
                                                    <span class="text-gray-400 text-sm">
                                                        <i class="fas fa-ban mr-1"></i>N/A
                                                    </span>
                                                </td>
                                            </tr>
                                            
                                            <tr class="table-row border-b border-gray-200 transition-all duration-300">
                                                <td class="py-4 px-6 font-medium text-gray-900">Pilates</td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-13 10:00 AM</td>
                                                <td class="py-4 px-6 text-gray-600">
                                                    <i class="fas fa-location-dot mr-1 text-red-500"></i>Studio B
                                                </td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-12 03:45 PM</td>
                                                <td class="py-4 px-6">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                                        <i class="fas fa-times-circle mr-1"></i>Cancelled
                                                    </span>
                                                </td>
                                                <td class="py-4 px-6">
                                                    <span class="text-gray-400 text-sm">
                                                        <i class="fas fa-ban mr-1"></i>N/A
                                                    </span>
                                                </td>
                                            </tr>
                                            
                                            <tr class="table-row transition-all duration-300">
                                                <td class="py-4 px-6 font-medium text-gray-900">Strength Training</td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-17 07:00 PM</td>
                                                <td class="py-4 px-6 text-gray-600">
                                                    <i class="fas fa-location-dot mr-1 text-red-500"></i>Weight Room
                                                </td>
                                                <td class="py-4 px-6 text-gray-600">2025-06-15 11:20 AM</td>
                                                <td class="py-4 px-6">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 status-badge">
                                                        <i class="fas fa-check-circle mr-1"></i>Booked
                                                    </span>
                                                </td>
                                                <td class="py-4 px-6">
                                                    <form method="POST" class="inline" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                        <input type="hidden" name="csrf_token" value="demo_token">
                                                        <input type="hidden" name="booking_id" value="4">
                                                        <button type="submit" name="cancel_booking" class="btn-danger text-white px-4 py-2 rounded-lg text-sm font-medium">
                                                            <i class="fas fa-times-circle mr-1"></i>Cancel
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Footer Navigation -->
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

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/loader.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/navbar.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/back-to-top.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/member/my-bookings.js"></script>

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
</body>
</html>