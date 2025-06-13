<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);

    // Database connection
    $conn = new mysqli("localhost", "root", "", "fitconnect_db");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // Generate a secure token
        $token = bin2hex(random_bytes(32));
        $expiry = date("Y-m-d H:i:s", strtotime("+1 hour")); // Token valid for 1 hour

        // Store token in database
        $updateStmt = $conn->prepare("UPDATE users SET reset_token = ?, token_expiry = ? WHERE email = ?");
        $updateStmt->bind_param("sss", $token, $expiry, $email);
        $updateStmt->execute();

        // Create reset link
        $resetLink = BASE_URL . "auth/reset-password.php?token=" . $token;

        $success = "Password reset link: <a href='$resetLink'>Click here</a>";
    } else {
        $error = "No account found with this email.";
    }

    $stmt->close();
    $conn->close();
}
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/forgot-password.css" rel="stylesheet">
    <title>Forgot Password | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <!-- Forgot Password form -->
            <div class="form-container">
                <form action="forgot-password.php" method="POST" class="forgot-password-form">
                    <h2>Forgot Password</h2>

                    <div class="form-group">
                        <input type="email" name="email" placeholder="Enter your registered email" required>
                    </div>
                    <button type="submit" class="submit-btn">Reset Password</button>
                    
                    <!-- Display error message if any -->
                    <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($error)): ?>
                        <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <!-- Display success message-->
                    <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($success)): ?>
                        <div class="success-message"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <p>Remembered your password? <a href="login.php">Login</a></p>
                </form>
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
    <script src="../assets/js/navbar.js"></script>
    <script src="../assets/js/back-to-top.js"></script>
    <script src="../assets/js/forgot-pass.js"></script>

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