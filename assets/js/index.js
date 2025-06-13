// For Why Choose Us section
document.addEventListener('DOMContentLoaded', () => {
  const cards = document.querySelectorAll('.benefit-card');

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
      }
    });
  }, {
    threshold: 0.1
  });

  cards.forEach(card => {
    card.classList.add('invisible');
    observer.observe(card);
  });
});

// Animate on scroll for testimonial cards
document.addEventListener("DOMContentLoaded", () => {
  const slider = document.querySelector(".testimonials-slider");
  const cards = document.querySelectorAll(".testimonial-card");
  const wrapper = document.querySelector(".testimonials-wrapper");
  let currentIndex = 0;

  const cardWidth = 280;
  const cardMargin = 15;
  const totalCardWidth = cardWidth + cardMargin * 2;

  function updateSlider() {
    const containerWidth = wrapper.clientWidth;
    const translateX = (totalCardWidth * currentIndex) - (containerWidth / 2) + (cardWidth / 2);

    slider.style.transform = `translateX(-${translateX}px)`;

    cards.forEach((card, i) => {
      card.classList.toggle("active", i === currentIndex);
    });
  }

  function nextSlide() {
    currentIndex = (currentIndex + 1) % cards.length;
    updateSlider();
  }

  updateSlider();

  setInterval(nextSlide, 4000);

  // add click on cards to focus that card
  cards.forEach((card, i) => {
    card.addEventListener("click", () => {
      currentIndex = i;
      updateSlider();
    });
  });
});

// section hover effects for testimonials
document.addEventListener("DOMContentLoaded", () => {
  const section = document.querySelector('.testimonials-section');

  section.addEventListener("mousemove", (e) => {
    const { left, right } = section.getBoundingClientRect();
    const threshold = 100;

    if (e.clientX - left < threshold) {
      section.classList.add("hover-left");
    } else {
      section.classList.remove("hover-left");
    }

    if (right - e.clientX < threshold) {
      section.classList.add("hover-right");
    } else {
      section.classList.remove("hover-right");
    }
  });

  section.addEventListener("mouseleave", () => {
    section.classList.remove("hover-left", "hover-right");
  });
});

// Free Trial Section Animation
document.addEventListener("DOMContentLoaded", () => {
    const section = document.querySelector('.free-trial-section');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                section.classList.add('fade-in');
                observer.disconnect();
            }
        });
    });

    observer.observe(section);
});

// FAQ Section Animation
document.querySelectorAll(".faq-item summary").forEach(summary => {
    summary.addEventListener("click", function (e) {
        const details = this.parentElement;

        // Close others
        document.querySelectorAll(".faq-item").forEach(item => {
            if (item !== details) item.removeAttribute("open");
        });

        // Let the browser handle toggle for the clicked one
    });
});