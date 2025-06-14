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
    error_log("Database connection failed: " . $conn->connect_error);
    die("An error occurred. Please try again later.");
}

// Generate CSRF token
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
        $dietary_preferences = filter_input(INPUT_POST, 'dietary_preferences', FILTER_SANITIZE_STRING);
        $fitness_goal = filter_input(INPUT_POST, 'fitness_goal', FILTER_SANITIZE_STRING);

        // Ensure member record exists
        $stmt = $conn->prepare("INSERT IGNORE INTO member (member_id) VALUES (?) ON DUPLICATE KEY UPDATE member_id = member_id");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();

        // Update member table
        $stmt = $conn->prepare("UPDATE member SET fitness_goal = ?, health_issues = ? WHERE member_id = ?");
        $stmt->bind_param("ssi", $fitness_goal, $dietary_preferences, $user_id);
        if ($stmt->execute()) {
            // Insert new nutrition plan request
            $title = "Nutrition Plan Request for Member {$user_id}";
            $details = "Dietary Preferences: " . ($dietary_preferences ?: 'None') . "\nFitness Goal: " . ($fitness_goal ?: 'None');
            $status = 'active';
            $stmt = $conn->prepare("INSERT INTO nutrition_plan (member_id, title, details, start_date, status, created_on) VALUES (?, ?, ?, CURDATE(), ?, NOW())");
            $stmt->bind_param("isss", $user_id, $title, $details, $status);
            if ($stmt->execute()) {
                $success = "Nutrition plan request submitted! Await trainer assignment.";
                file_put_contents('logs/nutrition.log', "[" . date('Y-m-d H:i:s') . "] Member {$user_id} requested nutrition plan\n", FILE_APPEND);
            } else {
                $error = "Error submitting nutrition plan request.";
            }
        } else {
            $error = "Error updating profile.";
        }
        $stmt->close();
    }
}

// Fetch current nutrition plan
$stmt = $conn->prepare("
    SELECT np.plan_id, np.title, np.details, np.start_date, np.end_date, np.status, u.name as trainer_name
    FROM nutrition_plan np
    LEFT JOIN trainer t ON np.trainer_id = t.trainer_id
    LEFT JOIN users u ON t.trainer_id = u.user_id
    WHERE np.member_id = ? AND np.status = 'active'
    ORDER BY np.created_on DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$nutrition_plan = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch member profile (fitness goal, health issues)
$stmt = $conn->prepare("SELECT fitness_goal, health_issues FROM member WHERE member_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$member_profile = $stmt->get_result()->fetch_assoc() ?: ['fitness_goal' => '', 'health_issues' => ''];
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Nutrition - ICBT FitConnect</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        /* Updated header with solid color - more visible */
        .solid-header {
            background-color: #1e40af; /* Solid blue color */
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            border-bottom: 3px solid #1d4ed8;
        }
        
        .card-hover {
            transition: all 0.3s ease;
        }
        .card-hover:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .status-badge {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
        .form-input {
            transition: all 0.3s ease;
        }
        .form-input:focus {
            transform: scale(1.02);
        }
        .btn-primary {
            background: linear-gradient(45deg, #3b82f6, #1d4ed8);
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            background: linear-gradient(45deg, #1d4ed8, #1e40af);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4);
        }
        .btn-secondary {
            background: linear-gradient(45deg, #ef4444, #dc2626);
            transition: all 0.3s ease;
        }
        .btn-secondary:hover {
            background: linear-gradient(45deg, #dc2626, #b91c1c);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(239, 68, 68, 0.4);
        }

        /* Background Animation Styles */
        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -2;
            background: linear-gradient(-45deg, #1e3a8a, #3b82f6, #ef4444, #dc2626);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .motivational-text {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1;
            font-size: 6rem;
            font-weight: bold;
            color: rgba(255, 255, 255, 0.03);
            text-align: center;
            animation: motivateText 8s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes motivateText {
            0%, 100% { opacity: 0.02; transform: translate(-50%, -50%) scale(1); }
            50% { opacity: 0.05; transform: translate(-50%, -50%) scale(1.05); }
        }

        .success-burst {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1000;
            pointer-events: none;
        }

        .burst-star {
            position: absolute;
            color: #fbbf24;
            font-size: 2rem;
            animation: burstOut 2s ease-out forwards;
        }

        @keyframes burstOut {
            0% {
                transform: scale(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: scale(1.5) rotate(180deg);
                opacity: 0;
            }
        }

        .nutrition-quote {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            max-width: 280px;
            font-style: italic;
            color: #374151;
            font-size: 0.9rem;
            z-index: 10;
            opacity: 0.9;
            border-left: 4px solid #3b82f6;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-red-50 relative">
    <!-- Animated Background -->
    <div class="animated-bg"></div>
    
    <!-- Motivational Background Text -->
    <div class="motivational-text" id="motivationalText">STRONGER</div>
    
    <!-- Motivational Quote -->
    <div class="nutrition-quote" id="nutritionQuote">
        "Your body is your temple. Keep it pure and clean for the soul to reside in." 💪
    </div>
    
    <!-- Header with solid color -->
    <div class="solid-header text-white py-8 mb-8">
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
                                    class="btn-primary text-white font-bold py-4 px-8 rounded-lg shadow-lg">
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

    <script>
        // Motivational quotes for nutrition
        const motivationalQuotes = [
            "Your body is your temple. Keep it pure and clean for the soul to reside in. 💪",
            "Take care of your body. It's the only place you have to live. 🌟",
            "Let food be thy medicine and medicine be thy food. 🥗",
            "Health is not about the weight you lose, but about the life you gain. ✨",
            "Eat well, train hard, stay consistent. Results will follow. 🔥",
            "Nutrition is not a diet, it's a lifestyle. Make it count! 🎯"
        ];

        const motivationalWords = [
            "STRONGER", "HEALTHIER", "FOCUSED", "COMMITTED", "ENERGIZED", "CONFIDENT"
        ];

        // Add smooth scrolling and form validation
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize gentle animations
            startMotivationalTextCycle();
            startQuoteCycle();
            
            // Form validation
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('input[required], textarea[required]');
            
            inputs.forEach(input => {
                input.addEventListener('blur', function() {
                    if (this.value.trim() === '') {
                        this.classList.add('border-red-500');
                        this.classList.remove('border-gray-300');
                    } else {
                        this.classList.remove('border-red-500');
                        this.classList.add('border-green-500');
                    }
                });
            });
            
            // Success burst animation on form submission
            form.addEventListener('submit', function(e) {
                setTimeout(() => {
                    createSuccessBurst();
                }, 100);
            });
            
            // Smooth scroll for any anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    document.querySelector(this.getAttribute('href')).scrollIntoView({
                        behavior: 'smooth'
                    });
                });
            });
        });

        function startMotivationalTextCycle() {
            const textElement = document.getElementById('motivationalText');
            let currentIndex = 0;
            
            setInterval(() => {
                currentIndex = (currentIndex + 1) % motivationalWords.length;
                textElement.textContent = motivationalWords[currentIndex];
            }, 6000);
        }

        function startQuoteCycle() {
            const quoteElement = document.getElementById('nutritionQuote');
            let currentIndex = 0;
            
            setInterval(() => {
                currentIndex = (currentIndex + 1) % motivationalQuotes.length;
                quoteElement.textContent = motivationalQuotes[currentIndex];
            }, 10000);
        }

        function createSuccessBurst() {
            const burst = document.createElement('div');
            burst.className = 'success-burst';
            
            // Create multiple burst stars
            for (let i = 0; i < 6; i++) {
                const star = document.createElement('i');
                star.className = 'burst-star fas fa-star';
                
                // Position stars in a circle
                const angle = (i / 6) * 2 * Math.PI;
                const distance = 40;
                star.style.left = Math.cos(angle) * distance + 'px';
                star.style.top = Math.sin(angle) * distance + 'px';
                
                burst.appendChild(star);
            }
            
            document.body.appendChild(burst);
            
            // Remove burst after animation
            setTimeout(() => {
                if (burst.parentNode) {
                    burst.parentNode.removeChild(burst);
                }
            }, 2000);
        }

        // Add encouraging hover effects to cards
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card-hover');
            
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    // Add a subtle glow effect
                    this.style.boxShadow = '0 0 20px rgba(59, 130, 246, 0.2)';
                });
                
                card.addEventListener('mouseleave', function() {
                    // Reset to original shadow
                    this.style.boxShadow = '';
                });
            });
        });
    </script>
</body>
</html>