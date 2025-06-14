<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/privacy-policy.css">
    <title>Privacy Policy | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Privacy Policy</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section" style="margin-bottom: 40px;">
                    <h1>Privacy Policy</h1>
                    <p>Welcome to ICBT FitConnect! Your privacy is important to us, and we are committed to protecting your personal information.</p>
                </section>

                <!-- Policy Content -->
                <section class="policy">
                    <h2>Effective Date</h2>
                    <p><strong>Effective Date:</strong> June 27, 2025</p>

                    <h2>Information We Collect</h2>
                    <p>We collect personal and non-personal information to provide and improve our services:</p>
                    <ul>
                        <li><strong>Personal Information:</strong> Name, contact details, date of birth, health information, payment details.</li>
                        <li><strong>Non-Personal Information:</strong> Usage data, device information, IP address, cookies.</li>
                    </ul>

                    <h2>How We Use Your Information</h2>
                    <p>Your information is used for:</p>
                    <ul>
                        <li>Providing and managing your membership and services.</li>
                        <li>Personalizing fitness plans and tracking progress.</li>
                        <li>Processing payments and handling transactions.</li>
                        <li>Communicating updates, promotions, and newsletters.</li>
                        <li>Improving our services and user experience.</li>
                        <li>Complying with legal obligations.</li>
                    </ul>

                    <h2>Data Sharing and Disclosure</h2>
                    <p>We may share your information with:</p>
                    <ul>
                        <li><strong>Service Providers:</strong> Third-party vendors assisting with operations.</li>
                        <li><strong>Legal Authorities:</strong> When required by law or legal process.</li>
                        <li><strong>With Your Consent:</strong> For purposes not covered in this policy.</li>
                    </ul>

                    <h2>Data Security</h2>
                    <p>We implement reasonable security measures to protect your information, including:</p>
                    <ul>
                        <li>Encryption of sensitive data.</li>
                        <li>Access controls and authentication protocols.</li>
                        <li>Regular security assessments and updates.</li>
                    </ul>

                    <h2>Your Rights</h2>
                    <p>You have the right to:</p>
                    <ul>
                        <li>Access and update your personal information.</li>
                        <li>Request deletion of your data, subject to legal obligations.</li>
                        <li>Opt-out of marketing communications.</li>
                        <li>Withdraw consent at any time.</li>
                    </ul>

                    <h2>Cookies and Tracking Technologies</h2>
                    <p>We use cookies and similar technologies to enhance your experience:</p>
                    <ul>
                        <li><strong>Cookies:</strong> Small files stored on your device to remember preferences.</li>
                        <li><strong>Web Beacons:</strong> Used to track website usage and effectiveness.</li>
                    </ul>

                    <h2>Children's Privacy</h2>
                    <p>Our services are not intended for individuals under the age of 13. We do not knowingly collect personal information from children.</p>

                    <h2>Third-Party Links</h2>
                    <p>Our website may contain links to other sites. We are not responsible for the privacy practices of those sites.</p>

                    <h2>Policy Updates</h2>
                    <p>We may update this policy periodically. Changes will be posted on this page with an updated effective date.</p>

                    <h2>Contact Us</h2>
                    <p>If you have questions or concerns about this policy, please contact us at:</p>
                    <p><strong>ICBT FitConnect</strong><br>
                        123 Health Street, Kandy, Sri Lanka<br>
                        Phone: <a href="tel:+94112345678">+94 11 234 5678</a><br>
                        Email: <a href="mailto:privacy@icbt.lk">privacy@icbt.lk</a><br>
                        Data Protection Officer: <a href="mailto:dpo@icbt.lk">dpo@icbt.lk</a>
                    </p>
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