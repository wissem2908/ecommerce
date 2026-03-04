/* assets/js/home.js */
document.addEventListener('DOMContentLoaded', () => {
  // Load recently viewed
  const rvSection = document.getElementById('recentlyViewedSection');
  const rvGrid    = document.getElementById('recentlyViewedGrid');

  if (rvSection && rvGrid) {
    const ids = JSON.parse(localStorage.getItem('rv') || '[]');
    if (ids.length >= 1) {
      rvSection.style.display = 'block';
      App.loadRecentlyViewed(rvGrid);
    }
  }
});
