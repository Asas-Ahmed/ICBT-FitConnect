<?php
session_start();

// Check if user is logged in and is a member
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'member' || $_SESSION['status'] !== 'active') {
   // header("Location: login.php");
   // exit();
//}

// Database connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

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
            $stmt = $conn->prepare("
                SELECT cb.booking_id 
                FROM classbooking cb 
                JOIN classsession c ON cb.class_id = c.class_id 
                WHERE cb.booking_id = ? AND cb.member_id = ? AND cb.status = 'booked' AND c.schedule_time > NOW()
            ");
            $stmt->bind_param("ii", $booking_id, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE classbooking SET status = 'cancelled' WHERE booking_id = ?");
                $stmt->bind_param("i", $booking_id);
                if ($stmt->execute()) {
                    $success = "Booking cancelled successfully!";
                    file_put_contents('logs/booking.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} cancelled booking {$booking_id}\n", FILE_APPEND);
                } else {
                    $error = "Error cancelling booking.";
                }
            } else {
                $error = "Booking cannot be cancelled.";
            }
            $stmt->close();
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
            $stmt = $conn->prepare("
                SELECT capacity, (SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked') as booked_count
                FROM classsession c
                WHERE c.class_id = ? AND c.status = 'scheduled' AND c.schedule_time > NOW()
            ");
            $stmt->bind_param("i", $class_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                if ($row['booked_count'] < $row['capacity']) {
                    // Check if member already booked this class
                    $stmt = $conn->prepare("SELECT booking_id FROM classbooking WHERE class_id = ? AND member_id = ? AND status = 'booked'");
                    $stmt->bind_param("ii", $class_id, $user_id);
                    $stmt->execute();
                    if ($stmt->get_result()->num_rows == 0) {
                        $stmt = $conn->prepare("INSERT INTO classbooking (class_id, member_id, booking_date, status) VALUES (?, ?, NOW(), 'booked')");
                        $stmt->bind_param("ii", $class_id, $user_id);
                        if ($stmt->execute()) {
                            $success = "Class booked successfully!";
                            file_put_contents('logs/booking.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} booked class {$class_id}\n", FILE_APPEND);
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
            $stmt->close();
        } else {
            $error = "Invalid class ID.";
        }
    }
}

// Fetch member's bookings
$stmt = $conn->prepare("
    SELECT cb.booking_id, cb.class_id, cb.booking_date, cb.status, c.title, c.schedule_time, c.location
    FROM classbooking cb
    JOIN classsession c ON cb.class_id = c.class_id
    WHERE cb.member_id = ?
    ORDER BY c.schedule_time DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch available classes for booking
$stmt = $conn->prepare("
    SELECT c.class_id, c.title, c.schedule_time, c.location, c.capacity,
           (SELECT COUNT(*) FROM classbooking WHERE class_id = c.class_id AND status = 'booked') as booked_count
    FROM classsession c
    WHERE c.status = 'scheduled' AND c.schedule_time > NOW()
    ORDER BY c.schedule_time ASC
");
$stmt->execute();
$available_classes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 50%, #dc2626 100%);
        }
        .card-shadow {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(59, 130, 246, 0.3);
        }
        .btn-danger {
            background: linear-gradient(135deg, #dc2626, #b91c1c);
            transition: all 0.3s ease;
        }
        .btn-danger:hover {
            background: linear-gradient(135deg, #b91c1c, #991b1b);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(220, 38, 38, 0.3);
        }
        .status-badge {
            animation: pulse 2s infinite;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out;
        }
        .table-row:hover {
            background: linear-gradient(90deg, rgba(59, 130, 246, 0.1), rgba(220, 38, 38, 0.1));
        }
    </style>
</head>
<body class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="gradient-bg text-white py-8 mb-8">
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
                        
                        <button type="submit" name="book_class" class="w-full btn-primary text-white py-4 px-6 rounded-lg font-semibold text-lg">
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

    <script>
        // Add some interactive functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Simulate form submission feedback
            const bookingForm = document.getElementById('booking-form');
            if (bookingForm) {
                bookingForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const successMsg = document.getElementById('success-message');
                    successMsg.style.display = 'block';
                    successMsg.querySelector('p').textContent = 'Class booked successfully!';
                    successMsg.scrollIntoView({ behavior: 'smooth' });
                    
                    // Reset form
                    this.reset();
                    
                    setTimeout(() => {
                        successMsg.style.display = 'none';
                    }, 5000);
                });
            }
            
            // Add hover effects to table rows
            const tableRows = document.querySelectorAll('.table-row');
            tableRows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.01)';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });
    </script>
</body>
</html>
</body>
</html>