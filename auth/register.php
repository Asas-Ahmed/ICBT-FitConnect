<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// If logged in, redirect to the appropriate dashboard
if (isset($_SESSION['user_id'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: ../admin/dashboard.php");
            break;
        case 'member':
            header("Location: ../member/dashboard.php");
            break;
        case 'trainer':
            header("Location: ../trainer/dashboard.php");
            break;
        default:
            header("Location: ../index.php");
    }
    exit();
}

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);

// Initialize variables
$error = "";
$success = "";

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Capture form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // Secure password hashing
    $confirmPassword = $_POST['confirmPassword'];
    $phoneNumber = $_POST['phoneNumber'];

    // Database connection
    $conn = new mysqli("localhost", "root", "", "fitconnect_db");

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Basic validation
    if (empty($name) || empty($email) || empty($password) || empty($confirmPassword) || empty($phoneNumber)) {
        $error = "All fields are required.";
    } elseif ($_POST['password'] !== $_POST['confirmPassword']) {
        $error = "Passwords do not match.";
    } elseif (strlen($_POST['password']) < 8) {
            $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $_POST['password'])) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $_POST['password'])) {
        $error = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $_POST['password'])) {
        $error = "Password must contain at least one number.";
    } elseif (!preg_match('/[\W]/', $_POST['password'])) {
        $error = "Password must contain at least one special character.";
    } else {
        // Check if the email already exists in the database
        $checkEmailQuery = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($checkEmailQuery);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Email already exists
            $error = "An account with this email already exists.";
        } else {
            // Prepare and execute SQL insert query
            $insertQuery = "INSERT INTO users (name, email, password, phone_number, role) VALUES (?, ?, ?, ?, 'member')";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("ssss", $name, $email, $password, $phoneNumber);

            if ($stmt->execute()) {
                // Set success message
                $success = "Registration successful!";
            } else {
                $error = "Error: " . $stmt->error;
            }
        }

        // Close statement and connection
        $stmt->close();
        $conn->close(); 
    }
}
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="../assets/css/register.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <title>Register | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="container">
                <!-- Registration form -->
                <div class="form-container">
                    <form action="register.php" method="POST" class="register-form">
                        <h2>Sign Up</h2>

                        <div class="form-group">
                            <input type="text" name="name" placeholder="Full Name" required>
                        </div>
                        <div class="form-group">
                            <input type="email" name="email" placeholder="Email Address" required>
                        </div>
                        <div class="form-group">
                            <input type="password" name="password" placeholder="Password" required>
                        </div>
                        <div class="form-group">
                            <input type="password" name="confirmPassword" placeholder="Confirm Password" required>
                        </div>
                        <div class="form-group">
                            <input type="text" name="phoneNumber" placeholder="Contact Number" required>
                        </div>
                        <button type="submit" class="submit-btn">Register</button>
                        
                        <!-- Display error message if any -->
                        <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($error)): ?>
                        <div class="error-message"><?php echo $error; ?>
                        </div>
                        <?php endif; ?>
                    
                        <!-- Display success message-->
                        <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($success)): ?>
                            <div class="success-message"><?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <p>Already have an account? <a href="login.php">Login</a></p>
                    </form>
                </div>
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
        });
    </script>
</body>
</html>