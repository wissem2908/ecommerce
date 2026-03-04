/* assets/js/shop.js */
document.addEventListener('DOMContentLoaded', () => {
  const siteUrl = document.querySelector('meta[name="site-url"]')?.content || '';

  /* ── Sort redirect ──────────────────────────────────────────────────────── */
  document.getElementById('sortSelect')?.addEventListener('change', function () {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', this.value);
    url.searchParams.delete('page');
    window.location = url.toString();
  });

  /* ── Price filter ───────────────────────────────────────────────────────── */
  document.getElementById('applyPriceFilter')?.addEventListener('click', () => {
    const min = document.getElementById('priceMin')?.value;
    const max = document.getElementById('priceMax')?.value;
    const url = new URL(window.location.href);
    if (min) url.searchParams.set('min_price', min); else url.searchParams.delete('min_price');
    if (max) url.searchParams.set('max_price', max); else url.searchParams.delete('max_price');
    url.searchParams.delete('page');
    window.location = url.toString();
  });

  /* ── View toggle ────────────────────────────────────────────────────────── */
  const grid = document.getElementById('productsGrid');
  document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      if (btn.dataset.view === 'list') {
        grid?.classList.add('list-view');
      } else {
        grid?.classList.remove('list-view');
      }
      localStorage.setItem('shop_view', btn.dataset.view);
    });
  });

  // Restore view preference
  const savedView = localStorage.getItem('shop_view');
  if (savedView === 'list') {
    grid?.classList.add('list-view');
    document.querySelector('[data-view="list"]')?.classList.add('active');
    document.querySelector('[data-view="grid"]')?.classList.remove('active');
  }

  /* ── Mobile sidebar ─────────────────────────────────────────────────────── */
  const sidebar  = document.getElementById('shopSidebar');
  const overlay  = document.getElementById('sidebarOverlay');
  const openBtn  = document.getElementById('openSidebar');
  const closeBtn = document.getElementById('closeSidebar');

  const openSidebar  = () => { sidebar?.classList.add('open'); overlay?.classList.add('visible'); document.body.style.overflow = 'hidden'; };
  const closeSidebar = () => { sidebar?.classList.remove('open'); overlay?.classList.remove('visible'); document.body.style.overflow = ''; };

  openBtn?.addEventListener('click', openSidebar);
  closeBtn?.addEventListener('click', closeSidebar);
  overlay?.addEventListener('click', closeSidebar);
});
