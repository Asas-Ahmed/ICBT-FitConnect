// Edit attendance function
function editAttendance(id, currentStatus) {
    document.getElementById('edit_attendance_id').value = id;
    document.getElementById('edit_status').value = currentStatus;
    document.getElementById('editAttendanceModal').classList.remove('hidden');
}

// Close attendance modal
function closeAttendanceModal() {
    document.getElementById('editAttendanceModal').classList.add('hidden');
}

// Open QR scanner
function openQRScanner() {
    document.getElementById('qrScannerModal').classList.remove('hidden');
    initQRScanner();
}

// Close QR scanner
function closeQRScanner() {
    document.getElementById('qrScannerModal').classList.add('hidden');
    if (window.qrScanner) {
        window.qrScanner.stop().then(() => {
            window.qrScanner = null;
        }).catch(err => {
            console.error("Failed to stop QR scanner:", err);
        });
    }
}

// Initialize QR scanner
function initQRScanner() {
    const qrReader = document.getElementById('qr-reader');
    qrReader.innerHTML = ''; // Clear loading message
    
    function onScanSuccess(decodedText, decodedResult) {
        // Expected format: "member_id:class_id"
        const parts = decodedText.split(':');
        if (parts.length === 2 && !isNaN(parts[0]) && !isNaN(parts[1])) {
            const memberId = parseInt(parts[0]);
            const classId = parseInt(parts[1]);
            
            // Verify member exists
            fetch('verify_member.php?member_id=' + memberId)
                .then(response => response.json())
                .then(data => {
                    if (data.exists) {
                        // Submit check-in form
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = 'manage_attendance.php';
                        
                        const actionInput = document.createElement('input');
                        actionInput.type = 'hidden';
                        actionInput.name = 'action';
                        actionInput.value = 'checkin';
                        form.appendChild(actionInput);
                        
                        const memberInput = document.createElement('input');
                        memberInput.type = 'hidden';
                        memberInput.name = 'member_id';
                        memberInput.value = memberId;
                        form.appendChild(memberInput);
                        
                        const classInput = document.createElement('input');
                        classInput.type = 'hidden';
                        classInput.name = 'class_id';
                        classInput.value = classId;
                        form.appendChild(classInput);
                        
                        document.body.appendChild(form);
                        form.submit();
                    } else {
                        document.getElementById('qr-result').innerHTML = `
                            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg">
                                <p>Invalid member ID: ${memberId}</p>
                            </div>
                        `;
                    }
                });
        } else {
            document.getElementById('qr-result').innerHTML = `
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-lg">
                    <p>Invalid QR code format. Expected: member_id:class_id</p>
                </div>
            `;
        }
    }

    const html5QrcodeScanner = new Html5QrcodeScanner(
        "qr-reader", 
        { fps: 10, qrbox: 250 },
        /* verbose= */ false
    );
    
    window.qrScanner = html5QrcodeScanner;
    html5QrcodeScanner.render(onScanSuccess);
}

// Search functionality for attendance table
document.getElementById('searchAttendance').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#attendanceTableBody tr');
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
    document.getElementById('noAttendance').classList.toggle('hidden', visibleRows > 0);
});