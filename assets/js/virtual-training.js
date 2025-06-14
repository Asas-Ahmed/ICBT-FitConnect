// Define Modal and Buttons
const modal = document.getElementById('sessionModal');
const closeBtn = document.querySelector('.close-btn');
const joinBtns = document.querySelectorAll('.btn-primary2');
const sessionName = document.getElementById('sessionName');
const sessionInstructor = document.getElementById('sessionInstructor');
const sessionDate = document.getElementById('sessionDate');
const sessionTime = document.getElementById('sessionTime');
const confirmJoin = document.getElementById('confirmJoin');

// Open Modal and Fill with Session Info
joinBtns.forEach((btn, index) => {
    btn.addEventListener('click', function() {
        // Add session details based on the button clicked
        switch(index) {
            case 0:
                sessionName.textContent = "HIIT Power Hour";
                sessionInstructor.textContent = "Coach Anjali";
                sessionDate.textContent = "June 20, 2025";
                sessionTime.textContent = "6:00 PM - 7:00 PM";
                break;
            case 1:
                sessionName.textContent = "Yoga for Flexibility";
                sessionInstructor.textContent = "Coach Priya";
                sessionDate.textContent = "June 22, 2025";
                sessionTime.textContent = "8:00 AM - 9:00 AM";
                break;
            case 2:
                sessionName.textContent = "Cardio Kickstart";
                sessionInstructor.textContent = "Coach Max";
                sessionDate.textContent = "June 25, 2025";
                sessionTime.textContent = "5:00 PM - 6:00 PM";
                break;
            case 3:
                sessionName.textContent = "Pilates Fundamentals";
                sessionInstructor.textContent = "Coach Emma";
                sessionDate.textContent = "June 27, 2025";
                sessionTime.textContent = "7:00 AM - 8:00 AM";
                break;
            case 4:
                sessionName.textContent = "Strength Training for Beginners";
                sessionInstructor.textContent = "Coach Liam";
                sessionDate.textContent = "June 30, 2025";
                sessionTime.textContent = "10:00 AM - 11:00 AM";
                break;
            case 5:
                sessionName.textContent = "Morning Meditation & Stretch";
                sessionInstructor.textContent = "Coach Sarah";
                sessionDate.textContent = "July 2, 2025";
                sessionTime.textContent = "6:30 AM - 7:15 AM";
                break;
        }

        // Show the modal
        modal.style.display = 'block';
    });
});

// Close Modal
closeBtn.addEventListener('click', function() {
    modal.style.display = 'none';
});

// Confirm Join
confirmJoin.addEventListener('click', function() {
    alert('You have successfully joined the session!');
    modal.style.display = 'none';
});

// Close Modal if clicked outside
window.addEventListener('click', function(event) {
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});