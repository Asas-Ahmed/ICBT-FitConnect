// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Set today's date as default
    document.getElementById('date').valueAsDate = new Date();
    
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);
});

// Form Validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                } else {
                    showLoading();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Loading Animation
function showLoading() {
    document.getElementById('loadingOverlay').style.display = 'flex';
    const submitBtn = document.querySelector('button[name="add_payment"]');
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
    submitBtn.disabled = true;
}

function hideLoading() {
    document.getElementById('loadingOverlay').style.display = 'none';
}

// Status Update
function updateStatus(selectElement) {
    showLoading();
    const form = selectElement.closest('form');
    
    // Add confirmation for certain status changes
    const currentStatus = selectElement.value;
    if (currentStatus === 'Failed') {
        if (!confirm(`Are you sure you want to mark this subscription as ${currentStatus}?`)) {
            selectElement.selectedIndex = 0; // Reset to previous value
            hideLoading();
            return;
        }
    }
    
    form.submit();
}

// Scroll to Form
function scrollToForm() {
    document.getElementById('paymentForm').scrollIntoView({ 
        behavior: 'smooth',
        block: 'start'
    });
    document.getElementById('member_id').focus();
}

// Update Amount based on Plan
function updateAmount(selectElement) {
    const amountInput = document.getElementById('amount');
    const selectedValue = selectElement.value;
    amountInput.value = selectedValue || '0.00';
}

// Search and Filter Functionality
document.getElementById('searchInput').addEventListener('input', filterTable);
document.getElementById('statusFilter').addEventListener('change', filterTable);
document.getElementById('methodFilter').addEventListener('change', filterTable);
document.getElementById('dateFilter').addEventListener('change', filterTable);

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const statusFilter = document.getElementById('statusFilter').value;
    const methodFilter = document.getElementById('methodFilter').value;
    const dateFilter = document.getElementById('dateFilter').value;
    
    const table = document.getElementById('paymentsTable');
    const tbody = table.getElementsByTagName('tbody')[0];
    const rows = tbody.getElementsByTagName('tr');
    
    let visibleCount = 0;
    
    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        if (row.children.length === 1) continue; // Skip empty state row
        
        const receipt = row.children[0].textContent.toLowerCase();
        const member = row.children[1].textContent.toLowerCase();
        const method = row.children[4].textContent.toLowerCase();
        const date = row.children[5].textContent;
        const status = row.children[6].querySelector('select').value;
        
        let showRow = true;
        
        // Search filter
        if (searchTerm && !receipt.includes(searchTerm) && !member.includes(searchTerm)) {
            showRow = false;
        }
        
        // Status filter
        if (statusFilter && status !== statusFilter) {
            showRow = false;
        }
        
        // Method filter
        if (methodFilter && !method.includes(methodFilter)) {
            showRow = false;
        }
        
        // Date filter
        if (dateFilter && !date.includes(formatDate(dateFilter))) {
            showRow = false;
        }
        
        row.style.display = showRow ? '' : 'none';
        if (showRow) visibleCount++;
    }
    
    document.getElementById('recordCount').textContent = `${visibleCount} records`;
}

// Clear Filters
document.getElementById('clearFilters').addEventListener('click', function() {
    document.getElementById('searchInput').value = '';
    document.getElementById('statusFilter').value = '';
    document.getElementById('methodFilter').value = '';
    document.getElementById('dateFilter').value = '';
    filterTable();
});

// Helper function to format date
function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { 
        month: 'short', 
        day: '2-digit', 
        year: 'numeric' 
    });
}

// View Payment Details
function viewPayment(paymentId) {
    const modal = new bootstrap.Modal(document.getElementById('paymentDetailsModal'));
    document.getElementById('paymentDetailsContent').innerHTML = `
        <div class="text-center py-4">
            <i class="fas fa-spinner fa-spin fa-2x text-primary mb-3"></i>
            <p>Loading subscription details...</p>
        </div>
    `;
    modal.show();
    
    // Simulate loading
    setTimeout(() => {
        // Fetch payment data dynamically (simulated here)
        const payment = paymentsData.find(p => p.payment_id == paymentId) || {};
        const plan = payment.amount == 2000 ? 'Basic' : (payment.amount == 3500 ? 'Standard' : (payment.amount == 5000 ? 'Premium' : 'N/A'));
        document.getElementById('paymentDetailsContent').innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6 class="fw-bold">Subscription Information</h6>
                    <p><strong>Payment ID:</strong> ${paymentId}</p>
                    <p><strong>Receipt No:</strong> ${payment.receipt_no || 'REC' + paymentId + '2025'}</p>
                    <p><strong>Plan:</strong> ${plan}</p>
                    <p><strong>Status:</strong> <span class="badge ${payment.status === 'Paid' ? 'bg-success' : (payment.status === 'Pending' ? 'bg-warning' : 'bg-danger')}">${payment.status || 'N/A'}</span></p>
                </div>
                <div class="col-md-6">
                    <h6 class="fw-bold">Member Information</h6>
                    <p><strong>Name:</strong> ${payment.member_name || 'N/A'}</p>
                    <p><strong>Email:</strong> ${payment.member_email || 'N/A'}</p>
                </div>
            </div>
            <hr>
            <div class="text-end">
                <button class="btn btn-primary" onclick="printReceipt('${payment.receipt_no || 'REC' + paymentId + '2025'}')">
                    <i class="fas fa-print me-2"></i>Print Receipt
                </button>
            </div>
        `;
    }, 1000);
}

// Print Receipt
function printReceipt(receiptNo) {
    window.open(`print-receipt.php?receipt=${receiptNo}`, '_blank');
}

// Edit Payment
function editPayment(paymentId) {
    alert('Edit functionality would be implemented here for Subscription ID: ' + paymentId);
}

// Form reset confirmation
document.querySelector('button[type="reset"]').addEventListener('click', function(e) {
    if (!confirm('Are you sure you want to reset the form? All entered data will be lost.')) {
        e.preventDefault();
    }
});