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
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $max_size = 5 * 1024 * 1024; // 5MB
    
    if (in_array($_FILES['profile_photo']['type'], $allowed_types) && $_FILES['profile_photo']['size'] <= $max_size) {
        $upload_dir = 'uploads/profile_photos/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
        $new_filename = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
        $upload_path = $upload_dir . $new_filename;
        
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
            // Update database with new profile photo path
            $stmt = $conn->prepare("UPDATE users SET profile_photo = ? WHERE user_id = ?");
            $stmt->bind_param("si", $upload_path, $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            $photo_success = "Profile photo updated successfully!";
        }
    }
}

// Fetch user data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("
    SELECT u.name, u.email, u.phone_number, u.profile_photo, m.age, m.gender, m.fitness_goal, m.health_issues, m.join_date 
    FROM users u 
    LEFT JOIN member m ON u.user_id = m.member_id 
    WHERE u.user_id = ? AND u.role = 'member'
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_FILES['profile_photo'])) {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $phone_number = filter_input(INPUT_POST, 'phone_number', FILTER_SANITIZE_STRING);
    $age = filter_input(INPUT_POST, 'age', FILTER_SANITIZE_NUMBER_INT);
    $gender = filter_input(INPUT_POST, 'gender', FILTER_SANITIZE_STRING);
    $fitness_goal = filter_input(INPUT_POST, 'fitness_goal', FILTER_SANITIZE_STRING);
    $health_issues = filter_input(INPUT_POST, 'health_issues', FILTER_SANITIZE_STRING);

    // Validate inputs
    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && preg_match("/^[0-9]{10}$/", $phone_number) && in_array($gender, ['male', 'female', 'other'])) {
        $conn->begin_transaction();
        try {
            // Update users table
            $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, phone_number = ? WHERE user_id = ?");
            $stmt->bind_param("sssi", $name, $email, $phone_number, $user_id);
            $stmt->execute();
            $stmt->close();

            // Update or insert into member table
            $stmt = $conn->prepare("SELECT member_id FROM member WHERE member_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $exists = $stmt->get_result()->num_rows > 0;
            $stmt->close();

            if ($exists) {
                $stmt = $conn->prepare("UPDATE member SET age = ?, gender = ?, fitness_goal = ?, health_issues = ? WHERE member_id = ?");
                $stmt->bind_param("isssi", $age, $gender, $fitness_goal, $health_issues, $user_id);
            } else {
                $stmt = $conn->prepare("INSERT INTO member (member_id, age, gender, fitness_goal, health_issues, join_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
                $stmt->bind_param("issss", $user_id, $age, $gender, $fitness_goal, $health_issues);
            }
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $success = "Profile updated successfully!";
            $user['name'] = $name;
            $user['email'] = $email;
            $user['phone_number'] = $phone_number;
            $user['age'] = $age;
            $user['gender'] = $gender;
            $user['fitness_goal'] = $fitness_goal;
            $user['health_issues'] = $health_issues;
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error updating profile: " . $e->getMessage();
        }
    } else {
        $error = "Please provide valid input for all required fields.";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .icbt-gradient {
            background: linear-gradient(135deg, #DC2626 0%, #1E40AF 100%);
        }
        .icbt-red {
            background-color: #DC2626;
        }
        .icbt-blue {
            background-color: #1E40AF;
        }
        .icbt-red-light {
            background-color: #EF4444;
        }
        .icbt-blue-light {
            background-color: #3B82F6;
        }
        .card-shadow {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .input-focus:focus {
            transform: translateY(-2px);
            transition: all 0.3s ease;
        }
        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }
        .profile-photo-container {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto;
        }
        .profile-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
        }
        .photo-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            cursor: pointer;
        }
        .profile-photo-container:hover .photo-overlay {
            opacity: 1;
        }
        .form-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
        .notification-slide {
            animation: slideInRight 0.5s ease-out;
        }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Animated Background Styles */
        .fitness-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
            background: linear-gradient(135deg, #DC2626 0%, #1E40AF 100%);
        }

        .fitness-icon {
            position: absolute;
            color: rgba(255, 255, 255, 0.1);
            font-size: 2rem;
            animation: float 6s ease-in-out infinite;
        }

        .fitness-icon:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
        .fitness-icon:nth-child(2) { top: 20%; right: 20%; animation-delay: 1s; }
        .fitness-icon:nth-child(3) { top: 40%; left: 5%; animation-delay: 2s; }
        .fitness-icon:nth-child(4) { top: 60%; right: 10%; animation-delay: 3s; }
        .fitness-icon:nth-child(5) { top: 80%; left: 15%; animation-delay: 4s; }
        .fitness-icon:nth-child(6) { top: 70%; right: 25%; animation-delay: 5s; }
        .fitness-icon:nth-child(7) { top: 30%; left: 80%; animation-delay: 1.5s; }
        .fitness-icon:nth-child(8) { top: 50%; left: 70%; animation-delay: 2.5s; }
        .fitness-icon:nth-child(9) { top: 15%; left: 50%; animation-delay: 3.5s; }
        .fitness-icon:nth-child(10) { top: 85%; left: 60%; animation-delay: 4.5s; }

        @keyframes float {
            0%, 100% { 
                transform: translateY(0px) rotate(0deg);
                opacity: 0.1;
            }
            25% { 
                transform: translateY(-20px) rotate(5deg);
                opacity: 0.15;
            }
            50% { 
                transform: translateY(-40px) rotate(-5deg);
                opacity: 0.2;
            }
            75% { 
                transform: translateY(-20px) rotate(3deg);
                opacity: 0.15;
            }
        }

        .pulse-circle {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.05);
            animation: pulse 4s ease-in-out infinite;
        }

        .pulse-circle:nth-child(11) { 
            top: 25%; 
            left: 30%; 
            width: 100px; 
            height: 100px; 
            animation-delay: 0s; 
        }
        .pulse-circle:nth-child(12) { 
            top: 60%; 
            right: 30%; 
            width: 150px; 
            height: 150px; 
            animation-delay: 2s; 
        }
        .pulse-circle:nth-child(13) { 
            bottom: 20%; 
            left: 20%; 
            width: 80px; 
            height: 80px; 
            animation-delay: 1s; 
        }

        @keyframes pulse {
            0%, 100% { 
                transform: scale(1);
                opacity: 0.05;
            }
            50% { 
                transform: scale(1.2);
                opacity: 0.1;
            }
        }

        .gym-equipment {
            position: absolute;
            color: rgba(255, 255, 255, 0.08);
            font-size: 4rem;
            animation: rotate 20s linear infinite;
        }

        .gym-equipment:nth-child(14) { 
            top: 5%; 
            right: 5%; 
            animation-delay: 0s; 
        }
        .gym-equipment:nth-child(15) { 
            bottom: 10%; 
            left: 10%; 
            animation-delay: 10s; 
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .fitness-wave {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100px;
            background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1200 120'%3E%3Cpath d='M321.39,56.44c58-10.79,114.16-30.13,172-41.86,82.39-16.72,168.19-17.73,250.45-.39C823.78,31,906.67,72,985.66,92.83c70.05,18.48,146.53,26.09,214.34,3V0H0V27.35A600.21,600.21,0,0,0,321.39,56.44Z' fill='rgba(255,255,255,0.05)'%3E%3C/path%3E%3C/svg%3E") repeat-x;
            animation: wave 10s ease-in-out infinite;
        }

        @keyframes wave {
            0%, 100% { transform: translateX(0px); }
            50% { transform: translateX(-50px); }
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .fitness-icon {
                font-size: 1.5rem;
            }
            .gym-equipment {
                font-size: 3rem;
            }
            .pulse-circle {
                width: 60px !important;
                height: 60px !important;
            }
        }
    </style>
</head>
<body class="min-h-screen">
    <!-- Animated Fitness Background -->
    <div class="fitness-bg">
        <!-- Floating Fitness Icons -->
        <i class="fitness-icon fas fa-dumbbell"></i>
        <i class="fitness-icon fas fa-running"></i>
        <i class="fitness-icon fas fa-heartbeat"></i>
        <i class="fitness-icon fas fa-bicycle"></i>
        <i class="fitness-icon fas fa-swimmer"></i>
        <i class="fitness-icon fas fa-weight-hanging"></i>
        <i class="fitness-icon fas fa-stopwatch"></i>
        <i class="fitness-icon fas fa-fire"></i>
        <i class="fitness-icon fas fa-trophy"></i>
        <i class="fitness-icon fas fa-bullseye"></i>
        
        <!-- Pulsing Circles -->
        <div class="pulse-circle"></div>
        <div class="pulse-circle"></div>
        <div class="pulse-circle"></div>
        
        <!-- Rotating Gym Equipment -->
        <i class="gym-equipment fas fa-dumbbell"></i>
        <i class="gym-equipment fas fa-weight-hanging"></i>
        
        <!-- Wave Effect -->
        <div class="fitness-wave"></div>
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
                            <div class="photo-overlay" onclick="document.getElementById('profile_photo').click()">
                                <i class="fas fa-camera text-white text-2xl"></i>
                            </div>
                        </div>
                        <input type="file" id="profile_photo" name="profile_photo" accept="image/*" class="hidden">
                        <p class="text-sm text-gray-600 text-center">Click on photo to change</p>
                    </form>
                </div>
            </div>

            <!-- Success Message Demo -->
            <div class="notification-slide max-w-md mx-auto mb-6 bg-green-500 text-white px-6 py-4 rounded-lg shadow-lg flex items-center">
                <i class="fas fa-check-circle text-xl mr-3"></i>
                <span>Profile updated successfully!</span>
            </div>

            <!-- Profile Form -->
            <div class="max-w-4xl mx-auto">
                <div class="form-section rounded-2xl card-shadow p-8">
                    <form method="POST" action="my_profile.php" class="space-y-6">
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
                                           value="John Doe" 
                                           class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:outline-none transition-all duration-300" 
                                           required>
                                </div>
                                <div class="space-y-2">
                                    <label for="email" class="block text-sm font-semibold text-gray-700 flex items-center">
                                        <i class="fas fa-envelope text-red-500 mr-2"></i>
                                        Email Address
                                    </label>
                                    <input type="email" name="email" id="email" 
                                           value="john.doe@icbt.lk" 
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
                                           value="0771234567" 
                                           class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-blue-500 focus:outline-none transition-all duration-300" 
                                           pattern="[0-9]{10}" title="Phone number must be 10 digits" required>
                                </div>
                                <div class="space-y-2">
                                    <label for="age" class="block text-sm font-semibold text-gray-700 flex items-center">
                                        <i class="fas fa-birthday-cake text-blue-500 mr-2"></i>
                                        Age
                                    </label>
                                    <input type="number" name="age" id="age" 
                                           value="22" 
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
                                        <option value="male" selected>Male</option>
                                        <option value="female">Female</option>
                                        <option value="other">Other</option>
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
                                           value="Muscle building and strength training" 
                                           class="input-focus w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:border-red-500 focus:outline-none transition-all duration-300"
                                           placeholder="e.g., Weight loss, Muscle building, Endurance">
                                </div>
                                <div class="space-y-2">
                                    <label for="join_date" class="block text-sm font-semibold text-gray-700 flex items-center">
                                        <i class="fas fa-calendar-alt text-red-500 mr-2"></i>
                                        Member Since
                                    </label>
                                    <input type="text" value="2024-01-15" 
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
                                          placeholder="Please describe any health conditions, injuries, or medical considerations...">None reported</textarea>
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

    <script>
        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide notifications after 5 seconds
            const notifications = document.querySelectorAll('.notification-slide');
            notifications.forEach(notification => {
                setTimeout(() => {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(() => notification.remove(), 300);
                }, 5000);
            });

            // Add loading state to submit button
            const form = document.querySelector('form[action="my_profile.php"]');
            const submitBtn = form.querySelector('button[type="submit"]');
            
            form.addEventListener('submit', function(e) {
                e.preventDefault(); // Prevent actual form submission in demo
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
                submitBtn.disabled = true;
                
                // Simulate loading
                setTimeout(() => {
                    submitBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Updated!';
                    setTimeout(() => {
                        submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Update Profile';
                        submitBtn.disabled = false;
                    }, 2000);
                }, 1500);
            });

            // Preview uploaded photo
            document.getElementById('profile_photo').addEventListener('change', function(e) {
                if (e.target.files && e.target.files[0]) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const photoContainer = document.querySelector('.profile-photo-container');
                        photoContainer.innerHTML = `
                            <img src="${e.target.result}" alt="Profile Photo" class="profile-photo">
                            <div class="photo-overlay" onclick="document.getElementById('profile_photo').click()">
                                <i class="fas fa-camera text-white text-2xl"></i>
                            </div>
                        `;
                    };
                    reader.readAsDataURL(e.target.files[0]);
                }
            });

            // Add dynamic fitness icons animation
            function createDynamicIcon() {
                const icons = ['fa-dumbbell', 'fa-running', 'fa-heartbeat', 'fa-bicycle', 'fa-swimmer', 'fa-weight-hanging', 'fa-stopwatch', 'fa-fire', 'fa-trophy', 'fa-bullseye'];
                const icon = document.createElement('i');
                icon.className = `fitness-icon fas ${icons[Math.floor(Math.random() * icons.length)]}`;
                icon.style.top = Math.random() * 100 + '%';
                icon.style.left = Math.random() * 100 + '%';
                icon.style.animationDelay = Math.random() * 6 + 's';
                icon.style.fontSize = (Math.random() * 2 + 1) + 'rem';
                
                document.querySelector('.fitness-bg').appendChild(icon);
                
                // Remove icon after animation
                setTimeout(() => {
                    if (icon.parentNode) {
                        icon.parentNode.removeChild(icon);
                    }
                }, 12000);
            }

            // Create new dynamic icons periodically
            setInterval(createDynamicIcon, 3000);

            // Add hover effects to form sections
            const formSections = document.querySelectorAll('.form-section');
            formSections.forEach(section => {
                section.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 25px 35px -5px rgba(0, 0, 0, 0.15)';
                });
                
                section.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = '0 20px 25px -5px rgba(0, 0, 0, 0.1)';
                });
            });
        });
    </script>
</body>
</html>