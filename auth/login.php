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

$error = ""; // Initialize error variable

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        // Prepare and execute query to find the user by email
        $query = "SELECT * FROM users WHERE email = :email";
        $stmt = $pdo->prepare($query);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Verify password
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_name'] = $user['name'];

                // ✅ Make sure this matches your DB column name exactly
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];

                // Redirect based on user role
                switch ($user['role']) {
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
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "No account found with this email!";
        }
    } else {
        $error = "All fields are required!";
    }
}
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="../assets/css/login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" rel="stylesheet">
    <title>Login | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main>
            <div class="login-container">
                <!-- Left Side (Form) -->
                <div class="login-left">
                    <img src="../assets/images/logowithbg.png" class="logo"> <!-- Display logo -->
                    <h2>Welcome Back!</h2>
                    <p>Please enter your login details below</p>

                    <!-- Login form -->
                    <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST">
                        <div class="input-group">
                            <input type="email" name="email" placeholder="Enter your email" required> <!-- Email input -->
                        </div>
                        <div class="input-group">
                            <input type="password" name="password" placeholder="Enter your password" required> <!-- Password input -->
                        </div>
                        
                        <!-- Forgot password link -->
                        <div class="forgot-pass">
                            <a href="forgot-password.php">Forgot Password?</a>
                        </div>
                        
                        <!-- Sign-in button -->
                        <button type="submit" class="btn">Sign In</button>
                    </form>

                    <!-- Display error message if there's an issue -->
                    <?php if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($error)): ?>
                        <div class="error-message"><?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Sign-up link for new users -->
                    <p class="signup">Don't have an account? <a href="register.php">Sign Up</a></p>

                    <!-- Link to go back to the home page -->
                    <p class="back-home"><a href="../index.php">Go Back to Home</a></p>
                </div>

                <!-- Right Side (Image) -->
                <div class="login-right"></div>
            </div>
        </main>

        <!-- Back to top button -->
        <?php include('../includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="../assets/js/loader.js"></script>
    <script src="../assets/js/back-to-top.js"></script>
    <script src="../assets/js/login.js"></script>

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
</body>
</html>