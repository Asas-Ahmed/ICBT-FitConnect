<?php
session_start();
require_once '../config/db.php'; // PDO database connection

$currentPage = 'contact';

// Initialize error/success to empty — will be replaced by session if set
$error = $_SESSION['error'] ?? "";
$success = $_SESSION['success'] ?? "";

// Clear session messages immediately after loading them
unset($_SESSION['error'], $_SESSION['success']);

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];

    try {
        // STEP 1: Get corresponding member_id from member table
        $stmt = $pdo->prepare("SELECT member_id FROM member WHERE member_id = :user_id");
        $stmt->execute([':user_id' => $user_id]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            $error = "You are not registered as a member. Feedback is only for members.";
        } else {
            $member_id = $member['member_id'];

            if ($_SERVER["REQUEST_METHOD"] === "POST") {
                // Allowed types
                $allowed_types = ['feedback', 'inquiry'];

                // Get type from form, default to 'feedback' if missing or invalid
                $type = $_POST['type'] ?? 'feedback';
                if (!in_array($type, $allowed_types)) {
                    $type = 'feedback';
                }

                // Get and trim message
                $message = trim($_POST['message'] ?? '');

                if ($message === '') {
                    $_SESSION['error'] = ucfirst($type) . " message cannot be empty.";
                } else {
                    // Prepare and execute insert query
                    $stmt = $pdo->prepare("INSERT INTO feedback (member_id, message, submitted_on, type)
                                           VALUES (:member_id, :message, NOW(), :type)");
                    $successExec = $stmt->execute([
                        ':member_id' => $member_id,
                        ':message'   => $message,
                        ':type'      => $type
                    ]);

                    if (!$successExec) {
                        $errorInfo = $stmt->errorInfo();
                        $_SESSION['error'] = "Database insert error: " . $errorInfo[2];
                    } else {
                        $_SESSION['success'] = ucfirst($type) . " submitted successfully.";
                    }
                }

                // Redirect to same page with anchor so the browser scrolls to the message section
                header("Location: " . $_SERVER['PHP_SELF'] . "#inquiry-section");
                exit();
            }
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
} else {
    $error = "You must be logged in to submit feedback or inquiries.";
}
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/contact.css">
    <title>Contact Us | ICBT FitConnect</title>
</head>

<body>
    <?php include('../includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('../includes/navbar.php'); ?>

    <div class="page-wrapper">
        <!-- Main content -->
        <main style="padding: 100px 20px 20px 20px;">
            <div class="main-content">

                <!-- Breadcrumb Navigation -->
                <nav aria-label="Breadcrumb Navigation">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="../index.php"><i class="fas fa-home"></i>&nbsp;Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Contact Us</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Contact Us</h1>
                        <p>We’re here to help you with any questions about memberships, workouts, or your gym experience!</p>
                    </div>
                </section>

                <!-- Wrap Contact, Departments & Find Us sections inside a flex container -->
                <div class="contact-sections">
                    <section class="contact-info">
                        <h2>Contact Information</h2>
                        <p><strong>ICBT Kandy Gymnasium</strong></p>
                        <p>Address: 365 D.S. Senanayake Veediya, Kandy 20000, Sri Lanka</p>
                        <p>Phone (General Inquiries): <a href="tel:+94814777888">+94 81 477 7888</a></p>
                        <p>Email: <a href="mailto:kandy@icbtcampus.edu.lk">kandy@icbtcampus.edu.lk</a></p>
                        <p>Office Hours: Mon - Fri, 9:00 AM - 5:00 PM</p>
                    </section>

                    <section class="departments">
                        <h2>Departments & Contacts</h2>
                        <ul>
                        <li><strong>Membership Support:</strong> <a href="tel:+94112345678">+94 11 234 5678</a></li>
                        <li><strong>Trainer Support:</strong> <a href="tel:+94116543210">+94 11 654 3210</a></li>
                        <li><strong>Workout Plans & Classes:</strong> <a href="tel:+94117654321">+94 11 765 4321</a></li>
                        <li><strong>Billing & Payments:</strong> <a href="tel:+94119876543">+94 11 987 6543</a></li>
                        <li><strong>Technical Support:</strong> <a href="tel:+94118765432">+94 11 876 5432</a></li>
                        </ul>
                    </section>

                    <section class="location">
                        <h2>Find Us</h2>
                        <p>Visit us at the ICBT Kandy Campus Gymnasium:</p>
                        <p><a href="https://maps.app.goo.gl/BuvGppwx5x4HZajJ7" target="_blank" rel="noopener noreferrer">View on Google Maps</a></p>
                    </section>
                </div>

                <!-- Feedback Section -->
                <section class="feedback">
                    <h2>Share Your Feedback</h2>
                    <p>Help us improve your gym experience by sharing your feedback.</p>

                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <p>Please <a href="../auth/login.php">log in</a> to submit feedback.</p>

                    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'member'): ?>
                        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST">
                            <label for="feedback-message">Your Feedback:</label>
                            <textarea id="feedback-message" name="message" required></textarea>
                            <input type="hidden" name="type" value="feedback" />
                            <button type="submit" name="submit-feedback">Submit Feedback</button>
                        </form>

                    <?php else: ?>
                        <p>Only members can submit feedback.</p>
                    <?php endif; ?>
                </section>

                <!-- General Inquiry Form -->
                <section id="inquiry-section" class="general-inquiry">
                    <h2>General Inquiry</h2>

                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <p>Please <a href="../auth/login.php">log in</a> to submit an inquiry.</p>

                    <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'member'): ?>
                        <form action="<?php echo $_SERVER['PHP_SELF']; ?>" method="POST">
                            <label for="inquiry-message">Your Question or Comment:</label>
                            <textarea id="inquiry-message" name="message" required></textarea>
                            <input type="hidden" name="type" value="inquiry" />
                            <button type="submit" name="submit-inquiry">Submit</button>
                        </form>

                    <?php else: ?>
                        <p>Only members can submit inquiries.</p>
                    <?php endif; ?>
                </section>

                <!-- Success/Error Messages -->
                <div id="message-section">
                    <?php if (!empty($error)): ?>
                        <div class="alert error"><?= htmlspecialchars($error) ?></div>
                    <?php elseif (!empty($success)): ?>
                        <div class="alert success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <!-- Your footer -->
        <?php include('../includes/footer.php'); ?>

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

        // Prevent any scroll-based logic from removing it
        window.addEventListener('scroll', function(e) {
        document.querySelector(".navbar")?.classList.add("scrolled");
        });
    });
    </script>

    <!-- Prevent body scroll when mouse is over sidenav (including scrollbar) -->
    <script>
        const sidenav = document.getElementById('sidenav');

        document.addEventListener('wheel', function (e) {
            if (sidenav && (e.target === sidenav || sidenav.contains(e.target))) {
                const atTop = sidenav.scrollTop === 0;
                const atBottom = sidenav.scrollHeight - sidenav.scrollTop === sidenav.clientHeight;

                if ((e.deltaY < 0 && atTop) || (e.deltaY > 0 && atBottom)) {
                    return; // Let scroll bubble to body
                }

                // Scroll only the sidebar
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