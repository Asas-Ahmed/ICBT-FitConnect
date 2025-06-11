document.addEventListener("DOMContentLoaded", function () {
    // Select all dropdown elements, the menu toggle checkbox, and the navbar
    const dropdowns = document.querySelectorAll(".dropdown");
    const menuToggle = document.getElementById("menu-toggle");
    const navbar = document.querySelector(".navbar");

    // ===============================
    // Desktop Dropdown (Hover Effect)
    // ===============================
    dropdowns.forEach(dropdown => {
        const link = dropdown.querySelector(".dropdown-toggle");
        if (link) { // Ensure dropdown-toggle exists
            const menu = dropdown.querySelector(".dropdown-menu");
            const icon = link.querySelector("i");

            dropdown.addEventListener("mouseenter", function () {
                if (menu) menu.classList.add("show"); // Show dropdown menu
                if (icon) icon.style.transform = "rotate(180deg)"; // Rotate arrow
            });

            dropdown.addEventListener("mouseleave", function () {
                if (menu) menu.classList.remove("show"); // Hide dropdown menu
                if (icon) icon.style.transform = "rotate(0deg)"; // Reset arrow rotation
            });
        }
    });

    // ===============================
    // Mobile Dropdown (Click Effect)
    // ===============================
    dropdowns.forEach(dropdown => {
        const link = dropdown.querySelector(".dropdown-toggle");
        if (link) { // Ensure dropdown-toggle exists
            const icon = link.querySelector("i");

            link.addEventListener("click", function (e) {
                e.preventDefault(); // Prevent default anchor behavior

                // Close all other open dropdowns before toggling the clicked one
                dropdowns.forEach(d => {
                    if (d !== dropdown) {
                        d.classList.remove("active");
                        const menu = d.querySelector(".dropdown-menu");
                        if (menu) menu.classList.remove("show");
                        const icon = d.querySelector(".dropdown-toggle i");
                        if (icon) icon.style.transform = "rotate(0deg)";
                    }
                });

                // Toggle the active class for the clicked dropdown
                dropdown.classList.toggle("active");
                const menu = dropdown.querySelector(".dropdown-menu");
                if (menu) menu.classList.toggle("show");

                // Adjust arrow rotation based on dropdown state
                if (dropdown.classList.contains("active")) {
                    if (icon) icon.style.transform = "rotate(180deg)";
                } else {
                    if (icon) icon.style.transform = "rotate(0deg)";
                }
            });
        }
    });

    // ================================================
    // Close Dropdowns When Clicking Outside (Mobile)
    // ================================================
    document.addEventListener("click", function (e) {
        if (!e.target.closest(".dropdown") && !e.target.closest(".menu-icon") && !e.target.closest(".navbar")) {
            dropdowns.forEach(d => {
                d.classList.remove("active");
                const menu = d.querySelector(".dropdown-menu");
                if (menu) menu.classList.remove("show");
                const icon = d.querySelector(".dropdown-toggle i");
                if (icon) icon.style.transform = "rotate(0deg)";
            });
        }
    });

    // =====================================
    // Close Menu on Toggle Click (Mobile)
    // =====================================
    menuToggle.addEventListener("change", function () {
        if (!this.checked) { // When menu is closed
            dropdowns.forEach(d => {
                d.classList.remove("active");
                const menu = d.querySelector(".dropdown-menu");
                if (menu) menu.classList.remove("show");
                const icon = d.querySelector(".dropdown-toggle i");
                if (icon) icon.style.transform = "rotate(0deg)";
            });
        }
    });

    // =============================
    // Navbar Scroll Effect Handler
    // =============================
    if (navbar) {
        window.addEventListener("scroll", function () {
            if (window.scrollY > 50) {
                navbar.classList.add("scrolled");
            } else {
                navbar.classList.remove("scrolled");
            }
        });
    }
});