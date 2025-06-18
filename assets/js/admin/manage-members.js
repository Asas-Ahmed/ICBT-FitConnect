// members.js

// Show alerts
function showAlert(type, message) {
    const alertId = type === 'success' ? 'successAlert' : 'errorAlert';
    const messageId = type === 'success' ? 'successMessage' : 'errorMessage';

    document.getElementById(messageId).textContent = message;
    document.getElementById(alertId).classList.remove('hidden');
    setTimeout(() => {
        document.getElementById(alertId).classList.add('hidden');
    }, 5000);
}

// Count members
function updateMemberCount() {
    const totalMembers = document.querySelectorAll('#membersTableBody tr').length;
    document.getElementById('totalMembers').textContent = totalMembers;
}

// Filter rows by search
function setupSearchFilter() {
    const searchInput = document.getElementById('searchInput');
    searchInput.addEventListener('input', function () {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#membersTableBody tr').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
        });
    });
}

// Filter rows by gender
function setupGenderFilter() {
    const filter = document.getElementById('filterGender');
    filter.addEventListener('change', function () {
        const selected = this.value.toLowerCase();
        document.querySelectorAll('#membersTableBody tr').forEach(row => {
            const gender = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
            row.style.display = selected === '' || gender.includes(selected) ? '' : 'none';
        });
    });
}

// Initialize everything
function initMemberPage() {
    updateMemberCount();
    setupSearchFilter();
    setupGenderFilter();
}