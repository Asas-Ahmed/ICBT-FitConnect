<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Debug log for development purposes
// function log_debug($message) {
//     error_log(date('[Y-m-d H:i:s] ') . $message . "\n", 3, __DIR__ . "/debug_log.txt");
// }

// Initialize
$error = "";
$success = "";
$email = "";
$token = "";

// DB connection
$conn = new mysqli("localhost", "root", "", "fitconnect_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get token from URL or POST
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token'])) {
    $token = $_GET['token'];
    // log_debug("GET token: $token");

    $stmt = $conn->prepare("SELECT email, token_expiry FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $email = $row['email'];
        $expiry = $row['token_expiry'];
        // log_debug("Fetched email: $email, expiry: $expiry");

        if (strtotime($expiry) < time()) {
            $error = "This password reset link has expired.";
            // log_debug("Token expired");
        }
    } else {
        $error = "Invalid reset link.";
        // log_debug("Invalid token");
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['token'])) {
    $token = $_POST['token'];
    // log_debug("POST token: $token");

    $stmt = $conn->prepare("SELECT email, token_expiry FROM users WHERE reset_token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $email = $row['email'];
        $expiry = $row['token_expiry'];

        if (strtotime($expiry) < time()) {
            $error = "This password reset link has expired.";
            // log_debug("Token expired on POST");
        }
    } else {
        $error = "Invalid reset link.";
        // log_debug("Token invalid on POST");
    }

    // Proceed only if no error
    if (empty($error)) {
        $newPassword = trim($_POST['password']);
        $confirmPassword = trim($_POST['confirmPassword']);

        // log_debug("Attempting to reset password for $email");

        // Password validation
        if (strlen($newPassword) < 8) {
            $error = "Password must be at least 8 characters long.";
        } elseif ($newPassword !== $confirmPassword) {
            $error = "Passwords do not match.";
        } elseif (!preg_match('/[A-Z]/', $newPassword)) {
            $error = "Password must contain at least one uppercase letter.";
        } elseif (!preg_match('/[a-z]/', $newPassword)) {
            $error = "Password must contain at least one lowercase letter.";
        } elseif (!preg_match('/[0-9]/', $newPassword)) {
            $error = "Password must contain at least one number.";
        } elseif (!preg_match('/[\W_]/', $newPassword)) {
            $error = "Password must contain at least one special character.";
        } else {
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $updateStmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, token_expiry = NULL WHERE email = ?");
            $updateStmt->bind_param("ss", $hashedPassword, $email);
            $updateStmt->execute();

            if ($updateStmt->affected_rows > 0) {
                $success = "Your password has been reset successfully! You can now <a href='login.php'>login</a>.";
                // log_debug("Password updated for $email");
            } else {
                $error = "Something went wrong. Try again.";
                // log_debug("Password update failed for $email");
            }
        }
    }
} else {
    // No token at all
    // log_debug("No token in request. Redirecting.");
    header('Location: forgot-password.php');
    exit;
}

$conn->close();
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/forgot-password.css" rel="stylesheet">
    <title>Reset Password | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <!-- Reset Password Form -->
            <div class="form-container">
                <form action="reset-password.php" method="POST" class="reset-password-form">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                    <h2>Reset Password</h2>

                    <?php if (empty($success) && empty($error) || !empty($error)) { ?>
                        <div class="form-group">
                            <label>New Password:</label>
                            <input type="password" name="password" required>
                        </div>

                        <div class="form-group">
                            <label>Confirm Password:</label>
                            <input type="password" name="confirmPassword" required>
                        </div>

                        <button type="submit" class="submit-btn">Reset Password</button>
                    <?php } ?>

                    <?php if (!empty($error)): ?>
                        <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="success-message"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <p>Back to <a href="login.php">Login</a></p>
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