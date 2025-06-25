<?php
session_start();
require_once '../config/db.php'; // or your db connection file

// Redirect logged-in users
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

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Capture form data
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password_plain = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $phoneNumber = trim($_POST['phoneNumber']);

    // Validate inputs
    if (empty($name) || empty($email) || empty($password_plain) || empty($confirmPassword) || empty($phoneNumber)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif ($password_plain !== $confirmPassword) {
        $error = "Passwords do not match.";
    } elseif (strlen($password_plain) < 8) {
        $error = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/[A-Z]/', $password_plain)) {
        $error = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match('/[a-z]/', $password_plain)) {
        $error = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match('/[0-9]/', $password_plain)) {
        $error = "Password must contain at least one number.";
    } elseif (!preg_match('/[\W]/', $password_plain)) {
        $error = "Password must contain at least one special character.";
    } else {
        // Hash password securely
        $password = password_hash($password_plain, PASSWORD_DEFAULT);

        // Connect to DB
        $conn = new mysqli("localhost", "root", "", "fitconnect_db");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Begin transaction
        $conn->begin_transaction();

        try {
            // Check if email exists
            $checkEmailQuery = "SELECT * FROM users WHERE email = ?";
            $stmt = $conn->prepare($checkEmailQuery);
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                throw new Exception("An account with this email already exists.");
            }

            // Insert into users
            $insertQuery = "INSERT INTO users (name, email, password, phone_number, role) VALUES (?, ?, ?, ?, 'member')";
            $stmt = $conn->prepare($insertQuery);
            $stmt->bind_param("ssss", $name, $email, $password, $phoneNumber);

            if (!$stmt->execute()) {
                throw new Exception("Error during user registration: " . $stmt->error);
            }

            $newUserId = $conn->insert_id;

            // Insert into member with both member_id and user_id
            $insertMemberQuery = "INSERT INTO member (member_id, join_date, user_id) VALUES (?, CURDATE(), ?)";
            $stmt2 = $conn->prepare($insertMemberQuery);
            $stmt2->bind_param("ii", $newUserId, $newUserId);

            if (!$stmt2->execute()) {
                throw new Exception("User created but failed to create member profile: " . $stmt2->error);
            }

            $conn->commit();

            $success = "Registration successful! You can now log in.";

            $stmt2->close();
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            $error = $e->getMessage();
        }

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