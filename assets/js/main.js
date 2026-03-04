/* assets/js/main.js */
'use strict';

const App = {
  siteUrl: document.querySelector('meta[name="site-url"]')?.content || '',

  /* ── Init ──────────────────────────────────────────────────────────────── */
  init() {
    AOS.init({ duration: 650, once: true, offset: 60 });
    this.initNavbar();
    this.initSearch();
    this.initCartButtons();
    this.initWishlistButtons();
    this.initQtyControls();
    this.initRecentlyViewed();
    this.updateCounters();
  },

  /* ── Navbar scroll ─────────────────────────────────────────────────────── */
  initNavbar() {
    const nav = document.querySelector('.main-nav');
    if (!nav) return;
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 10);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    // Mobile drawer
    const toggleBtn  = document.getElementById('drawerToggle');
    const drawer     = document.getElementById('mobileDrawer');
    const overlay    = document.getElementById('drawerOverlay');
    const closeBtn   = document.getElementById('drawerClose');

    const openDrawer  = () => { drawer?.classList.add('open'); overlay?.classList.add('visible'); document.body.style.overflow = 'hidden'; };
    const closeDrawer = () => { drawer?.classList.remove('open'); overlay?.classList.remove('visible'); document.body.style.overflow = ''; };

    toggleBtn?.addEventListener('click', openDrawer);
    closeBtn?.addEventListener('click', closeDrawer);
    overlay?.addEventListener('click', closeDrawer);
  },

  /* ── Live search ───────────────────────────────────────────────────────── */
  initSearch() {
    const input    = document.getElementById('navSearchInput');
    const dropdown = document.getElementById('search-results-dropdown');
    if (!input || !dropdown) return;

    let timer = null;

    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { dropdown.style.display = 'none'; return; }
      timer = setTimeout(() => this.doSearch(q, dropdown), 320);
    });

    document.addEventListener('click', e => {
      if (!input.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.style.display = 'none';
      }
    });
  },

  doSearch(q, dropdown) {
    $.get(`${this.siteUrl}/ajax/products/search.php`, { q }, data => {
      if (!data.success || !data.results?.length) {
        dropdown.innerHTML = '<p class="no-results"><i class="fa fa-search me-2"></i>No results found</p>';
      } else {
        dropdown.innerHTML = data.results.map(p => `
          <a href="${this.siteUrl}/pages/product.php?slug=${p.slug}" class="search-item">
            <img src="${this.siteUrl}/${p.image}" alt="${p.name}" loading="lazy">
            <div>
              <span class="si-name">${p.name}</span>
              <span class="si-price">${p.price_display}</span>
            </div>
          </a>`).join('');
      }
      dropdown.style.display = 'block';
    }, 'json');
  },

  /* ── Add to Cart ───────────────────────────────────────────────────────── */
  initCartButtons() {
    document.addEventListener('click', e => {
      const btn = e.target.closest('[data-add-cart]');
      if (!btn) return;
      e.preventDefault();
      const productId = btn.dataset.addCart;
      const variantId = btn.dataset.variantId || null;
      const qty       = parseInt(btn.dataset.qty || '1');
      this.addToCart(productId, variantId, qty, btn);
    });
  },

  addToCart(productId, variantId, qty, btn) {
    const origHtml = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

    $.post(`${this.siteUrl}/ajax/cart/add.php`, {
      product_id: productId,
      variant_id: variantId,
      quantity:   qty,
      csrf_token: document.querySelector('meta[name="csrf-token"]')?.content
    }, data => {
      btn.disabled  = false;
      btn.innerHTML = origHtml;
      if (data.success) {
        this.updateCartCount(data.cart_count);
        this.showToast('success', data.message || 'Added to cart!');
      } else {
        this.showToast('error', data.message || 'Failed to add to cart.');
      }
    }, 'json').fail(() => {
      btn.disabled  = false;
      btn.innerHTML = origHtml;
      this.showToast('error', 'Network error, please try again.');
    });
  },

  /* ── Wishlist ──────────────────────────────────────────────────────────── */
  initWishlistButtons() {
    document.addEventListener('click', e => {
      const btn = e.target.closest('[data-wishlist]');
      if (!btn) return;
      e.preventDefault();
      this.toggleWishlist(btn.dataset.wishlist, btn);
    });
  },

  toggleWishlist(productId, btn) {
    $.post(`${this.siteUrl}/ajax/wishlist/toggle.php`, {
      product_id: productId,
      csrf_token: document.querySelector('meta[name="csrf-token"]')?.content
    }, data => {
      if (data.success) {
        btn.classList.toggle('active', data.in_wishlist);
        this.updateWishlistCount(data.wishlist_count);
        this.showToast('success', data.message);
      }
    }, 'json');
  },

  /* ── Qty controls ──────────────────────────────────────────────────────── */
  initQtyControls() {
    document.addEventListener('click', e => {
      const btn = e.target.closest('.qty-btn');
      if (!btn) return;
      const wrap = btn.closest('.qty-control');
      const inp  = wrap?.querySelector('input');
      if (!inp) return;
      let val  = parseInt(inp.value) || 1;
      const mx = parseInt(inp.max) || 999;
      val = btn.dataset.dir === 'up' ? Math.min(val + 1, mx) : Math.max(val - 1, 1);
      inp.value = val;
      inp.dispatchEvent(new Event('change', { bubbles: true }));
    });
  },

  /* ── Recently viewed ───────────────────────────────────────────────────── */
  initRecentlyViewed() {
    const pid = document.body.dataset.productId;
    if (!pid) return;
    let viewed = JSON.parse(localStorage.getItem('rv') || '[]');
    viewed     = [pid, ...viewed.filter(id => id !== pid)].slice(0, 8);
    localStorage.setItem('rv', JSON.stringify(viewed));
  },

  loadRecentlyViewed(container) {
    const ids = JSON.parse(localStorage.getItem('rv') || '[]');
    if (!ids.length || !container) return;
    $.get(`${this.siteUrl}/ajax/products/recently_viewed.php`, { ids: ids.join(',') }, data => {
      if (data.success && data.html) {
        container.innerHTML = data.html;
        AOS.refresh();
      }
    }, 'json');
  },

  /* ── Counter updates ───────────────────────────────────────────────────── */
  updateCounters() {
    $.get(`${this.siteUrl}/ajax/cart/count.php`, data => {
      if (data.success) {
        this.updateCartCount(data.cart_count);
        this.updateWishlistCount(data.wishlist_count);
      }
    }, 'json');
  },

  updateCartCount(n) {
    document.querySelectorAll('.cart-count').forEach(el => {
      el.textContent = n;
      el.style.display = n > 0 ? 'flex' : 'none';
    });
  },

  updateWishlistCount(n) {
    document.querySelectorAll('.wishlist-count').forEach(el => {
      el.textContent = n;
      el.style.display = n > 0 ? 'flex' : 'none';
    });
  },

  /* ── Toast ─────────────────────────────────────────────────────────────── */
  showToast(type, message) {
    const iconMap  = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
    const colorMap = { success: '#10B981', error: '#EF4444', info: '#2563EB', warning: '#F59E0B' };

    const el = document.createElement('div');
    el.style.cssText = `
      position:fixed; bottom:24px; right:24px; z-index:9999;
      background:#fff; border-radius:12px; padding:14px 18px;
      box-shadow:0 8px 32px rgba(0,0,0,.14); display:flex;
      align-items:center; gap:10px; font-size:14px; font-weight:500;
      color:#111827; min-width:240px; max-width:340px;
      transform:translateX(110%); transition:transform .3s cubic-bezier(.4,0,.2,1);
      border-left:4px solid ${colorMap[type] || colorMap.info};
    `;
    el.innerHTML = `<span style="font-size:18px">${iconMap[type] || iconMap.info}</span><span>${message}</span>`;
    document.body.appendChild(el);

    requestAnimationFrame(() => {
      el.style.transform = 'translateX(0)';
      setTimeout(() => {
        el.style.transform = 'translateX(110%)';
        setTimeout(() => el.remove(), 350);
      }, 3500);
    });
  },

  /* ── CSRF helper ───────────────────────────────────────────────────────── */
  getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
  }
};

document.addEventListener('DOMContentLoaded', () => App.init());
window.App = App;
