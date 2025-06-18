// Edit payment function
function editPayment(id, currentStatus) {
    document.getElementById('edit_payment_id').value = id;
    document.getElementById('edit_status').value = currentStatus;
    document.getElementById('editPaymentModal').classList.remove('hidden');
}

// Close payment modal
function closePaymentModal() {
    document.getElementById('editPaymentModal').classList.add('hidden');
}

// Search functionality for payment table
document.getElementById('searchPayments').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#paymentsTableBody tr');
    let visibleRows = 0;
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            row.style.display = '';
            visibleRows++;
        } else {
            row.style.display = 'none';
        }
    });
    
    // Show/hide no results message
    document.getElementById('noPayments').classList.toggle('hidden', visibleRows > 0);
});