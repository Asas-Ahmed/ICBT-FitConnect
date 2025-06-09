// ===============================
// Loader Hide with Timeout Delay for Testing
// ===============================

// window.addEventListener("load", () => {
//     setTimeout(() => {
//         const loader = document.getElementById("loader-overlay");
//         if (loader) {
//             loader.style.display = "none";
//         }
//     }, 3000); // Loading delay
// });

// ===============================
// Loader Fade-Out on Page Load
// ===============================

// window.addEventListener("load", () => {
//     const loader = document.getElementById("loader-overlay");
//     if (loader) {
//         loader.style.opacity = 1;

//         // Fade out smoothly
//         const fadeOut = setInterval(() => {
//             if (loader.style.opacity > 0) {
//                 loader.style.opacity -= 0.05;
//             } else {
//                 clearInterval(fadeOut);
//                 loader.style.display = "none";
//             }
//         }, 30); // total fade time ~600ms
//     }
// });

// ===============================
// Loader Fade-Out on Page Load with Back/Forward Cache Support
// ===============================

function fadeOutLoader() {
    const loader = document.getElementById("loader-overlay");
    if (loader) {
        loader.style.opacity = 1;

        const fadeOut = setInterval(() => {
            let opacity = parseFloat(loader.style.opacity);
            if (opacity > 0) {
                loader.style.opacity = (opacity - 0.05).toFixed(2);
            } else {
                clearInterval(fadeOut);
                loader.style.display = "none";
            }
        }, 30); // ~600ms total
    }
}

function resetLoader() {
    const loader = document.getElementById("loader-overlay");
    if (loader) {
        loader.style.display = "flex";
        loader.style.opacity = 1;
    }
}

// On initial load
window.addEventListener("load", () => {
    fadeOutLoader();
});

// On back/forward (bfcache restore)
window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
        resetLoader();
        fadeOutLoader();
    }
});