// Search functionality
document.getElementById('searchInput').addEventListener('keyup', function() {
    const searchTerm = this.value.toLowerCase();
    const table = document.getElementById('attendanceTable');
    
    if (!table) return; // Handle case when no records exist
    
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');
        let found = false;

        for (let j = 0; j < cells.length - 1; j++) { // Exclude action column
            if (cells[j].textContent.toLowerCase().includes(searchTerm)) {
                found = true;
                break;
            }
        }

        row.style.display = found ? '' : 'none';
    }
});

// Add loading animation for form submissions
document.addEventListener('submit', function(e) {
    const form = e.target;
    const select = form.querySelector('select[name="status"]');
    if (select) {
        select.disabled = true;
        select.style.opacity = '0.6';
        
        // Add a small loading indicator
        const loadingSpan = document.createElement('span');
        loadingSpan.innerHTML = ' <i class="fas fa-spinner fa-spin"></i>';
        loadingSpan.className = 'loading-indicator';
        select.parentNode.appendChild(loadingSpan);
    }
});

// Add smooth scrolling
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        const target = document.querySelector(this.getAttribute('href'));
        if (target) {
            target.scrollIntoView({
                behavior: 'smooth'
            });
        }
    });
});