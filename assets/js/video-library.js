const searchInput = document.querySelector('input[type="text"]');
const categoryButtons = document.querySelectorAll('#categories button');
const videoCards = document.querySelectorAll('.video-card');  // Changed selector from '.video' to '.video-card'

let selectedCategory = '';

// Filter the videos based on search query and category
function filterVideos() {
  const searchQuery = searchInput.value.toLowerCase();

  videoCards.forEach(video => {
    const title = video.getAttribute('data-title').toLowerCase();
    const trainer = video.getAttribute('data-trainer').toLowerCase();
    const category = video.getAttribute('data-category').toLowerCase();

    const matchesSearch = title.includes(searchQuery) || trainer.includes(searchQuery);
    const matchesCategory = !selectedCategory || category === selectedCategory.toLowerCase();

    if (matchesSearch && matchesCategory) {
      video.style.display = '';
    } else {
      video.style.display = 'none';
    }
  });
}

// Run filter when typing in search box
searchInput.addEventListener('input', filterVideos);

// Run filter when clicking category buttons
categoryButtons.forEach(button => {
  button.addEventListener('click', () => {
    // Toggle category selection
    const categoryText = button.textContent.trim().toLowerCase();  // Trim and lowercase text

    if (selectedCategory === categoryText) {
      selectedCategory = '';  // Unselect if the same category is clicked again
      categoryButtons.forEach(btn => btn.style.background = '');
    } else {
      selectedCategory = categoryText;
      categoryButtons.forEach(btn => btn.style.background = '');
      button.style.background = '#ddd';  // Highlight the selected category
    }
    filterVideos();  // Apply the filter after selecting category
  });
});