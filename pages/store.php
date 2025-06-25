<?php
session_start(); // Start the session
require_once '../config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
$currentPage = 'store';
?>

<?php include('../includes/header.php'); ?>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/store.css">
    <title>Store | ICBT FitConnect</title>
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
                        <li class="breadcrumb-item active" aria-current="page">Store</li>
                    </ol>
                </nav>

                <!-- Title Section -->
                <section class="intro-section">
                    <div class="intro-content">
                        <h1>Store</h1>
                        <p>Welcome to the ICBT FitConnect Store section! Here you can find information about our merchandise and fitness products.</p>
                    </div>
                </section>

                <!-- Products Section -->
                <section class="product-section">
                    <h2>Available Products</h2>
                    <div class="product-grid">

                        <!-- Product Card 1 -->
                        <div class="product-card">
                            <img src="../assets/images/products/tshirt.webp" alt="ICBT Gym T-Shirt">
                            <h3>ICBT Gym T-Shirt</h3>
                            <p>High-quality, breathable fabric with ICBT logo. Sizes: S, M, L, XL.</p>
                            <p><strong>Price:</strong> Rs. 1,500</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 2 -->
                        <div class="product-card">
                            <img src="../assets/images/products/waterbottle.png" alt="ICBT Water Bottle">
                            <h3>ICBT Water Bottle</h3>
                            <p>Stainless steel reusable bottle – perfect for your workout sessions.</p>
                            <p><strong>Price:</strong> Rs. 800</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 3 -->
                        <div class="product-card">
                            <img src="../assets/images/products/protein.jpg" alt="Whey Protein (1kg)">
                            <h3>Whey Protein (1kg)</h3>
                            <p>Support your fitness journey with high-quality whey protein supplement.</p>
                            <p><strong>Price:</strong> Rs. 6,500</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 4 -->
                        <div class="product-card">
                            <img src="../assets/images/products/gymbag.jpg" alt="ICBT Gym Bag">
                            <h3>ICBT Gym Bag</h3>
                            <p>Durable and spacious gym bag with multiple compartments and ICBT branding.</p>
                            <p><strong>Price:</strong> Rs. 2,200</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 5 -->
                        <div class="product-card">
                            <img src="../assets/images/products/yogamat.jpg" alt="Yoga Mat">
                            <h3>Yoga Mat</h3>
                            <p>Non-slip, cushioned yoga mat ideal for all levels of yoga and stretching.</p>
                            <p><strong>Price:</strong> Rs. 1,200</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 6 -->
                        <div class="product-card">
                            <img src="../assets/images/products/dumbbells.jpg" alt="Adjustable Dumbbells Set">
                            <h3>Adjustable Dumbbells Set</h3>
                            <p>Compact and versatile dumbbells with adjustable weight settings for home workouts.</p>
                            <p><strong>Price:</strong> Rs. 9,500</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 7 -->
                        <div class="product-card">
                            <img src="../assets/images/products/headphones.webp" alt="Wireless Sports Headphones">
                            <h3>Wireless Sports Headphones</h3>
                            <p>Waterproof and sweat-resistant headphones with superior sound quality.</p>
                            <p><strong>Price:</strong> Rs. 4,000</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 8 -->
                        <div class="product-card">
                            <img src="../assets/images/products/resistancebands.webp" alt="Resistance Bands Set">
                            <h3>Resistance Bands Set</h3>
                            <p>Set of 5 resistance bands for strength training and rehab exercises.</p>
                            <p><strong>Price:</strong> Rs. 1,800</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 9 -->
                        <div class="product-card">
                            <img src="../assets/images/products/sportswatch.jpg" alt="Fitness Sports Watch">
                            <h3>Fitness Sports Watch</h3>
                            <p>Track your heart rate, steps, and calories burned with this waterproof watch.</p>
                            <p><strong>Price:</strong> Rs. 7,500</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 10 -->
                        <div class="product-card">
                            <img src="../assets/images/products/shaker.jpg" alt="Protein Shaker Bottle">
                            <h3>Protein Shaker Bottle</h3>
                            <p>Leak-proof and BPA-free shaker bottle with a mixing ball for smooth protein shakes.</p>
                            <p><strong>Price:</strong> Rs. 950</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 11 -->
                        <div class="product-card">
                            <img src="../assets/images/products/foamroller.jpg" alt="Foam Roller">
                            <h3>Foam Roller</h3>
                            <p>Helps with muscle recovery and flexibility, made of high-density EVA foam.</p>
                            <p><strong>Price:</strong> Rs. 1,600</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                        <!-- Product Card 12 -->
                        <div class="product-card">
                            <img src="../assets/images/products/fitnessgloves.jpg" alt="Fitness Gloves">
                            <h3>Fitness Gloves</h3>
                            <p>Comfortable, sweat-resistant gloves to improve grip and protect your hands.</p>
                            <p><strong>Price:</strong> Rs. 1,100</p>
                            <button class="btn-primary2">Add to Cart</button>
                        </div>

                    </div>
                </section>

                <!-- Note Section -->
                <section class="note-section">
                    <p><strong>Note:</strong> Products can be purchased at the front desk. Online payment integration will be available in the next update.</p>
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

    <script>
    // Add 'scrolled' class to navbar on page load
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelector(".navbar")?.classList.add("scrolled");

        // Prevent any scroll-based logic from removing it
        window.addEventListener('scroll', function(e) {
        document.querySelector(".navbar")?.classList.add("scrolled");
        });
    });

    // Demo behavior only for "Add to Cart" buttons
    document.querySelectorAll(".btn-primary2").forEach(btn => {
        btn.addEventListener("click", () => {
            alert("Add to Cart clicked (Demo only)");
        });
    });
    </script>
</body>
</html>