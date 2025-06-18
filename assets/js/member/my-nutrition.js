// Motivational quotes for nutrition
const motivationalQuotes = [
    "Your body is your temple. Keep it pure and clean for the soul to reside in. 💪",
    "Take care of your body. It's the only place you have to live. 🌟",
    "Let food be thy medicine and medicine be thy food. 🥗",
    "Health is not about the weight you lose, but about the life you gain. ✨",
    "Eat well, train hard, stay consistent. Results will follow. 🔥",
    "Nutrition is not a diet, it's a lifestyle. Make it count! 🎯"
];

const motivationalWords = [
    "STRONGER", "HEALTHIER", "FOCUSED", "COMMITTED", "ENERGIZED", "CONFIDENT"
];

// Add smooth scrolling and form validation
document.addEventListener('DOMContentLoaded', function() {
    // Initialize gentle animations
    startMotivationalTextCycle();
    startQuoteCycle();
    
    // Form validation
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input[required], textarea[required]');
    
    inputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (this.value.trim() === '') {
                this.classList.add('border-red-500');
                this.classList.remove('border-gray-300');
            } else {
                this.classList.remove('border-red-500');
                this.classList.add('border-green-500');
            }
        });
    });
    
    // Success burst animation on form submission
    form.addEventListener('submit', function(e) {
        setTimeout(() => {
            createSuccessBurst();
        }, 100);
    });
    
    // Smooth scroll for any anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
});

function startMotivationalTextCycle() {
    const textElement = document.getElementById('motivationalText');
    let currentIndex = 0;
    
    setInterval(() => {
        currentIndex = (currentIndex + 1) % motivationalWords.length;
        textElement.textContent = motivationalWords[currentIndex];
    }, 6000);
}

function startQuoteCycle() {
    const quoteElement = document.getElementById('nutritionQuote');
    let currentIndex = 0;
    
    setInterval(() => {
        currentIndex = (currentIndex + 1) % motivationalQuotes.length;
        quoteElement.textContent = motivationalQuotes[currentIndex];
    }, 10000);
}

function createSuccessBurst() {
    const burst = document.createElement('div');
    burst.className = 'success-burst';
    
    // Create multiple burst stars
    for (let i = 0; i < 6; i++) {
        const star = document.createElement('i');
        star.className = 'burst-star fas fa-star';
        
        // Position stars in a circle
        const angle = (i / 6) * 2 * Math.PI;
        const distance = 40;
        star.style.left = Math.cos(angle) * distance + 'px';
        star.style.top = Math.sin(angle) * distance + 'px';
        
        burst.appendChild(star);
    }
    
    document.body.appendChild(burst);
    
    // Remove burst after animation
    setTimeout(() => {
        if (burst.parentNode) {
            burst.parentNode.removeChild(burst);
        }
    }, 2000);
}

// Add encouraging hover effects to cards
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.card-hover');
    
    cards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            // Add a subtle glow effect
            this.style.boxShadow = '0 0 20px rgba(59, 130, 246, 0.2)';
        });
        
        card.addEventListener('mouseleave', function() {
            // Reset to original shadow
            this.style.boxShadow = '';
        });
    });
});