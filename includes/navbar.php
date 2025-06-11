<header>
    <!-- Navbar -->
    <nav class="navbar">
        <!-- Logo Section -->
        <a class="navbar-brand" href="<?php echo BASE_URL; ?>index.php">
            <img src="<?php echo BASE_URL; ?>assets/images/logowithbg.png" alt="ICBT FitConnect">
        </a>

        <!-- Menu Toggle Checkbox (For Hamburger Menu) -->
        <input type="checkbox" id="menu-toggle" class="menu-toggle">

        <!-- Hamburger Menu Icon (Visible on Small Screens) -->
        <label for="menu-toggle" class="menu-icon">
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
        </label>

        <!-- Navigation Section (Centered) -->
        <div class="nav">
            <a class="nav-link <?php echo ($currentPage == 'home') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>index.php">Home</a>
            <a class="nav-link <?php echo ($currentPage == 'about') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/about.php">About Us</a>
            <a class="nav-link <?php echo ($currentPage == 'contact') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/contact.php">Contact Us</a>
            <a class="nav-link <?php echo ($currentPage == 'pricing') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/pricing.php">Pricing</a>
            <a class="nav-link <?php echo ($currentPage == 'store') ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pages/store.php">Store</a>

            <!-- More Dropdown -->
            <div class="dropdown">
                <a class="nav-link dropdown-toggle" href="#">
                    More <i class="fa-solid fa-chevron-down"></i>
                </a>
                <div class="dropdown-menu">
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/faq.php">FAQs</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/contact.php#feedback">Feedback</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/virtual-training.php">Virtual Training</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/video-library.php">Video Library</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/community.php">Community</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>pages/heatmap.php">Heatmap</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>member/dashboard.php">Member Portal</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>trainer/dashboard.php">Trainer Portal</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>admin/dashboard.php">Admin Portal</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>policies/privacy-policy.php">Privacy Policy</a>
                    <a class="dropdown-item" href="<?php echo BASE_URL; ?>policies/terms-conditions.php">Terms & Conditions</a>
                </div>
            </div>
        </div>

        <!-- Login or Logout Button Section -->
        <?php
        if (isset($_SESSION['user_id'])) { // User is logged in
            echo '<form action="' . BASE_URL . 'auth/logout.php" method="POST" style="display:inline;">
                    <button type="submit" onclick="return confirm(\'Are you sure you want to log out?\');" class="btn-logout">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </button>
                </form>';
        } else {
            // User is not logged in
            echo '<a class="btn-login" href="' . BASE_URL . 'auth/login.php">
                    <i class="fa-solid fa-user"></i> Login
                </a>';
        }      
        ?>
    </nav>
</header>