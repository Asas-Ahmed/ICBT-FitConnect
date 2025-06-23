document.addEventListener("DOMContentLoaded", function () {
    // --- Navbar Scroll Handling ---
    const navbar = document.querySelector(".navbar");
    if (navbar) {
        navbar.classList.add("scrolled");
        window.addEventListener('scroll', () => navbar.classList.add("scrolled"));
    }

    // --- Sidenav Scroll Handling ---
    const sidenav = document.getElementById('member_sidenav');
    if (sidenav) {
        sidenav.addEventListener('wheel', function (e) {
            const atTop = sidenav.scrollTop === 0;
            const atBottom = Math.abs(sidenav.scrollHeight - sidenav.scrollTop - sidenav.clientHeight) < 1;

            if ((e.deltaY < 0 && atTop) || (e.deltaY > 0 && atBottom)) {
                // Let event bubble to allow body scroll
                return;
            }

            // Prevent body scroll and scroll only sidenav
            e.preventDefault();
            sidenav.scrollTop += e.deltaY;
        }, { passive: false });
    }

    // --- Force reload on back/forward navigation ---
    window.addEventListener('pageshow', function (event) {
        const navType = window.performance?.getEntriesByType('navigation')[0]?.type;
        if (event.persisted || navType === 'back_forward') {
            window.location.reload();
        }
    });

    // --- Display Logic ---
    const bookingTableBody = document.querySelector('.min-w-full tbody');
    const noBookingsMessage = document.getElementById('no-bookings');
    const bookingTableContainer = document.getElementById('booking-table-container');

    if (bookingTableBody && noBookingsMessage && bookingTableContainer) {
        if (bookingTableBody.children.length > 0) {
            noBookingsMessage.style.display = 'none';
            bookingTableContainer.style.display = 'block';
        } else {
            noBookingsMessage.style.display = 'block';
            bookingTableContainer.style.display = 'none';
        }
    }

    const bookingForm = document.getElementById('booking-form');
    const noAvailableClassesMessage = document.getElementById('no-available-classes');

    if (noAvailableClassesMessage) {
        noAvailableClassesMessage.style.display = bookingForm ? 'none' : 'block';
    }

    // --- Table hover effects ---
    const tableRows = document.querySelectorAll('.table-row');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', () => row.style.transform = 'scale(1.005)');
        row.addEventListener('mouseleave', () => row.style.transform = 'scale(1)');
    });

    // --- Auto-scroll to messages ---
    const successMessage = document.getElementById('success-message');
    const errorMessage = document.getElementById('error-message');

    if (successMessage) {
        successMessage.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else if (errorMessage) {
        errorMessage.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
});