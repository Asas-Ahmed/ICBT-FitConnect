<?php
session_start(); // Start the session
require_once 'config/db.php'; // Include database configuration

// Check if the user is logged in
$isLoggedIn = isset($_SESSION['username']);
$currentPage = 'home';
?>

<?php include('includes/header.php'); ?>
    <title>Home | ICBT FitConnect</title>
</head>

<body>
    <?php include('includes/loader.php'); ?>

    <!-- Navbar -->
    <?php include('includes/navbar.php'); ?>

    <div class="page-wrapper" id="scroll-wrapper">
        <!-- Main content -->
        <main>
            <!-- Banner Section -->
            <section class="banner">
                <div class="overlay"></div>
                <div class="banner-content">
                    <h1>Welcome to ICBT FitConnect</h1>
                    <p>Stronger. Fitter. Together with FitConnect.</p>
                    <a href="auth/register.php" class="btn-primary">Join Now</a>
                </div>
            </section>

            <!-- Offer Alert Section -->
            <section id="offer-alert">
                <div class="container">
                    <h2>
                        ICBT Kandy FitConnect Launch – 27th June 2025! Save LKR 10,000!
                    </h2>
                    <p>
                        Be among the first to join FitConnect at ICBT Kandy Campus. Early registrations enjoy exclusive savings and full access from day one!
                    </p>
                    <a href="about.php" class="btn btn-secondary">
                        More Info
                    </a>
                    <a href="auth/register.php" class="btn btn-primary2">
                        Join Now
                    </a>
                </div>
            </section>

            <!-- About ICBT FitConnect Section -->
            <section id="about-fitconnect" class="about-section">
                <div class="container about-content">
                    <div class="about-text-left">
                        <h2 class="section-title">About <br> ICBT FitConnect</h2>
                    </div>
                    <div class="about-text-right">
                    <p class="section-description">
                        ICBT FitConnect is more than just a gym — it's a fitness ecosystem built specifically for the students and staff of ICBT Kandy Campus. Our mission is to empower every individual to lead a healthier lifestyle by offering a dynamic and supportive environment. Whether you're a beginner or a fitness enthusiast, FitConnect provides access to state-of-the-art equipment, certified trainers, and custom-tailored workout plans that evolve with your goals. With flexible class schedules, personal coaching, and a strong sense of community, we’re here to keep you motivated, energized, and progressing on your fitness journey. Join us and experience the future of campus wellness — right where you study.
                    </p>
                    </div>
                </div>

                <div class="features-grid enhanced-grid">
                    <div class="feature-item enhanced-item">
                        <img src="assets/images/feature1.avif" alt="Modern Equipment">
                        <p>MODERN EQUIPMENT</p>
                    </div>
                    <div class="feature-item enhanced-item">
                        <img src="assets/images/feature2.avif" alt="Certified Trainer">
                        <p>CERTIFIED TRAINER</p>
                    </div>
                    <div class="feature-item enhanced-item">
                        <img src="assets/images/feature3.avif" alt="Personalized Plans">
                        <p>PERSONALIZED PLANS</p>
                    </div>
                    <div class="feature-item enhanced-item">
                        <img src="assets/images/feature4.avif" alt="Flexible Schedules">
                        <p>FLEXIBLE SCHEDULES</p>
                    </div>
                </div>

                <div class="btn-flex-center">
                    <a href="https://maps.app.goo.gl/BuvGppwx5x4HZajJ7" target="_blank" class="view-map-btn">
                        📍 View Location on Map
                    </a>
                </div>
            </section>

            <!-- Image Carousel Section -->
            <section id="image-carousel" class="carousel-section">
                <div class="carousel-container">
                    <!-- Slide 1 -->
                    <div class="carousel-slide" style="background-image: url('assets/images/carousal1.jpg');">
                        <h2>BODY TRANSFORMATIONS THAT INSPIRE</h2>
                    </div>
                    <!-- Slide 2 -->
                    <div class="carousel-slide" style="background-image: url('assets/images/carousal2.jpg');">
                        <h2>TRAIN LIKE A CHAMPION</h2>
                    </div>
                    <!-- Slide 3 -->
                    <div class="carousel-slide" style="background-image: url('assets/images/carousal3.jpg');">
                        <h2>STRONGER TOGETHER, EVERY DAY</h2>
                    </div>
                </div>
            </section>

            <!-- Why Choose FitConnect Section -->
            <section id="why-choose-fitconnect" class="benefits-section">
                <div class="container">
                    <h2 class="section-title2">Why Choose FitConnect?</h2>

                    <div class="benefits-grid">
                        <!-- Benefit Card -->
                        <div class="benefit-card">
                            <i class="fas fa-id-card-alt fa-3x benefit-icon"></i>
                            <h4>Smart Membership</h4>
                            <p>Manage everything online – register, renew, and track your plan with ease.</p>
                        </div>

                        <div class="benefit-card">
                            <i class="fas fa-dumbbell fa-3x benefit-icon"></i>
                            <h4>Custom Workouts</h4>
                            <p>Get trainer-made workout plans tailored to your personal fitness goals.</p>
                        </div>

                        <div class="benefit-card">
                            <i class="fas fa-qrcode fa-3x benefit-icon"></i>
                            <h4>QR Check-In</h4>
                            <p>Scan and enter hassle-free. Track attendance digitally and securely.</p>
                        </div>

                        <div class="benefit-card">
                            <i class="fas fa-user-check fa-3x benefit-icon"></i>
                            <h4>Trainer Support</h4>
                            <p>Stay on track with direct feedback and regular progress reviews.</p>
                        </div>

                        <div class="benefit-card">
                            <i class="fas fa-calendar-check fa-3x benefit-icon"></i>
                            <h4>Book Classes</h4>
                            <p>Reserve spots in advance for group fitness or personal training sessions.</p>
                        </div>

                        <div class="benefit-card">
                            <i class="fas fa-chart-line fa-3x benefit-icon"></i>
                            <h4>All-in-One Dashboard</h4>
                            <p>Track progress, subscriptions, and nutrition – all from one place.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Testimonials Section -->
            <section id="testimonials" class="testimonials-section">
                <div class="container">
                    <h2 class="section-title3">What Our Members Say</h2>

                    <div class="testimonials-wrapper">
                        <div class="testimonials-slider">
                            <!-- Testimonial Card 1 -->
                            <div class="testimonial-card">
                            <p class="testimonial-text">"FitConnect changed my lifestyle! Trainers are super motivating and the classes are energetic!"</p>
                            <div class="testimonial-author">
                                <strong>Sanduni R.</strong><br>
                                <span class="stars">★★★★★</span>
                            </div>
                            </div>

                            <!-- Testimonial Card 2 -->
                            <div class="testimonial-card">
                            <p class="testimonial-text">"The best gym experience in Kandy. Love the tech integration and clean environment!"</p>
                            <div class="testimonial-author">
                                <strong>Thilina M.</strong><br>
                                <span class="stars">★★★★★</span>
                            </div>
                            </div>

                            <!-- Testimonial Card 3 -->
                            <div class="testimonial-card">
                            <p class="testimonial-text">"Easy check-ins, motivating workouts, and a supportive community. Highly recommend it!"</p>
                            <div class="testimonial-author">
                                <strong>Imesha D.</strong><br>
                                <span class="stars">★★★★★</span>
                            </div>
                            </div>

                            <!-- Testimonial Card 4 -->
                            <div class="testimonial-card">
                            <p class="testimonial-text">"Friendly staff and excellent equipment — always clean and ready to go."</p>
                            <div class="testimonial-author">
                                <strong>Nadeesha P.</strong><br>
                                <span class="stars">★★★★★</span>
                            </div>
                            </div>

                            <!-- Testimonial Card 5 -->
                            <div class="testimonial-card">
                            <p class="testimonial-text">"The community here is so supportive. It keeps me motivated every single day."</p>
                            <div class="testimonial-author">
                                <strong>Kasun L.</strong><br>
                                <span class="stars">★★★★★</span>
                            </div>
                            </div>

                            <!-- Testimonial Card 6 -->
                            <div class="testimonial-card">
                                <p class="testimonial-text">"I love how FitConnect combines technology with fitness — the app is a game changer."</p>
                                <div class="testimonial-author">
                                    <strong>Shanika W.</strong><br>
                                    <span class="stars">★★★★★</span>
                                </div>
                            </div>

                            <!-- Fake empty cards to push last real card into view -->
                            <div class="testimonial-card dummy"></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Free Trial CTA Section -->
            <section id="free-trial" class="free-trial-section">
                <div class="container">
                    <h2 class="free-trial-heading">Experience FitConnect with a Free Trial</h2>
                    <p class="free-trial-subtext">
                        Not sure yet? Try us out for free and discover how we can help you achieve your fitness goals.
                    </p>
                    <a href="pages/free-trial.php" class="btn-free-trial">Start Your Free Trial</a>
                </div>
            </section>

            <!-- FAQ Teaser Section -->
            <section id="faq-teaser" class="faq-teaser-section">
                <div class="container">
                    <h2 class="section-title4">Got Questions? We’ve Got Answers</h2>

                    <div class="faq-list">
                        <details class="faq-item">
                            <summary>How do I sign up for a membership?</summary>
                            <p>You can sign up online through our membership page or visit the gym directly.</p>
                        </details>

                        <details class="faq-item">
                            <summary>What is included in the free trial?</summary>
                            <p>The free trial gives you full access to the gym facilities and a complimentary personal training session.</p>
                        </details>

                        <details class="faq-item">
                            <summary>Can I change my workout plan later?</summary>
                            <p>Yes! Our trainers will work with you to adjust your plan as your fitness goals evolve.</p>
                        </details>
                    </div>

                    <a href="pages/faq.php" class="btn-glow faq-btn">View Full FAQ</a>
                </div>
            </section>
        </main>

        <!-- Your footer -->
        <?php include('includes/footer.php'); ?>

        <!-- Back to top button -->
        <?php include('includes/back-to-top.php'); ?>
    </div>

    <!-- Include scripts -->
    <script src="assets/js/loader.js"></script>
    <script src="assets/js/navbar.js"></script>
    <script src="assets/js/back-to-top.js"></script>
    <script src="assets/js/index.js"></script>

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