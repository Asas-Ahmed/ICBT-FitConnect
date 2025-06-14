<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/terms-conditions.css">
    <title>Terms & Conditions | ICBT FitConnect</title>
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
                    <ol class="breadcrumb" style="list-style: none; padding: 0; display: flex; gap: 10px;">
                        <li class="breadcrumb-item"><a href="../index.php"><i class="fas fa-home"></i>&nbsp;Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Terms & Conditions</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section" style="margin-bottom: 40px;">
                    <h1>Terms & Conditions</h1>
                    <p>Welcome to ICBT FitConnect! By using our services, you agree to comply with these terms and conditions.</p>
                </section>

                <!-- Terms & Conditions Content -->
                <section class="terms">
                    <h2>Effective Date: June 27, 2025</h2>

                    <h3>1. Membership</h3>
                    <p>Membership to ICBT FitConnect is subject to approval. Members must be at least 16 years old. Membership fees and types may vary and are subject to change. All members are required to complete a Health Declaration Form upon registration.</p>

                    <h3>2. Health and Safety</h3>
                    <p>Members are encouraged to consult with a healthcare provider before starting any new fitness program. By participating, members acknowledge the inherent risks associated with physical activity and agree to use the facilities at their own risk. ICBT FitConnect is not liable for any injuries or health issues arising from the use of our services.</p>

                    <h3>3. Liability Waiver</h3>
                    <p>By using ICBT FitConnect's services, members waive any claims against the institution for injuries, health issues, or property damage resulting from participation in fitness activities.</p>

                    <h3>4. Membership Fees and Payment</h3>
                    <p>Membership fees are payable in advance. Failure to make timely payments may result in suspension or termination of membership. Refunds are not provided for unused services.</p>

                    <h3>5. Cancellation and Termination</h3>
                    <p>Members may cancel their membership by providing written notice. Cancellations are subject to the terms specified in the membership agreement. ICBT FitConnect reserves the right to terminate memberships for violations of these terms and conditions.</p>

                    <h3>6. Code of Conduct</h3>
                    <p>Members are expected to behave respectfully and responsibly. Inappropriate behavior, including but not limited to harassment, vandalism, or substance abuse, will not be tolerated and may result in membership termination.</p>

                    <h3>7. Privacy and Data Protection</h3>
                    <p>ICBT FitConnect collects and processes personal data in accordance with our Privacy Policy. By using our services, members consent to the collection and use of their data as outlined in the Privacy Policy.</p>

                    <h3>8. Modifications to Terms</h3>
                    <p>ICBT FitConnect reserves the right to modify these terms and conditions at any time. Members will be notified of significant changes, and continued use of services constitutes acceptance of the updated terms.</p>

                    <h3>9. Governing Law</h3>
                    <p>These terms and conditions are governed by the laws of Sri Lanka. Any disputes will be resolved in the appropriate courts of Sri Lanka.</p>

                    <h3>10. Contact Information</h3>
                    <p>If you have any questions or concerns about these Terms and Conditions, please contact us at:</p>
                    <address>
                        ICBT Kandy Campus<br>
                        123 Main Street<br>
                        Kandy, Central Province, Sri Lanka<br>
                        Phone: <a href="tel:+94112345678">+94 112 345 678</a><br>
                        Email: <a href="mailto:support@icbtfitconnect.lk">support@icbtfitconnect.lk</a>
                    </address>
                </section>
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
</body>
</html>