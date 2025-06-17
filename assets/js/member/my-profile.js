document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide notifications after 5 seconds
    const notifications = document.querySelectorAll('.notification-slide');
    notifications.forEach(notification => {
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transform = 'translateX(100%)';
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    });

    // Submit Button Loading Effect
    const form = document.querySelector('form[action="my_profile.php"]');
    const submitBtn = form.querySelector('button[type="submit"]');
    
    form.addEventListener('submit', function(e) {
        // Comment this out in production if not demo
        e.preventDefault();
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
        submitBtn.disabled = true;
        
        setTimeout(() => {
            submitBtn.innerHTML = '<i class="fas fa-check mr-2"></i>Updated!';
            setTimeout(() => {
                submitBtn.innerHTML = '<i class="fas fa-save mr-2"></i>Update Profile';
                submitBtn.disabled = false;
            }, 2000);
        }, 1500);
    });

    // Profile Photo Preview
    document.getElementById('profile_photo').addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const photoContainer = document.querySelector('.profile-photo-container');
                photoContainer.innerHTML = `
                    <img src="${e.target.result}" alt="Profile Photo" class="profile-photo">
                    <div class="photo-overlay" onclick="document.getElementById('profile_photo').click()">
                        <i class="fas fa-camera text-white text-2xl"></i>
                    </div>
                `;
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });

    // Form section hover effects
    const formSections = document.querySelectorAll('.form-section');
    formSections.forEach(section => {
        section.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 25px 35px -5px rgba(0, 0, 0, 0.15)';
        });
        section.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 20px 25px -5px rgba(0, 0, 0, 0.1)';
        });
    });
});