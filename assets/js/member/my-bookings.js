// Add some interactive functionality
document.addEventListener('DOMContentLoaded', function() {
    // Simulate form submission feedback
    const bookingForm = document.getElementById('booking-form');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const successMsg = document.getElementById('success-message');
            successMsg.style.display = 'block';
            successMsg.querySelector('p').textContent = 'Class booked successfully!';
            successMsg.scrollIntoView({ behavior: 'smooth' });
            
            // Reset form
            this.reset();
            
            setTimeout(() => {
                successMsg.style.display = 'none';
            }, 5000);
        });
    }
    
    // Add hover effects to table rows
    const tableRows = document.querySelectorAll('.table-row');
    tableRows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.01)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});