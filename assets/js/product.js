/* assets/js/product.js */
document.addEventListener('DOMContentLoaded', () => {
  const siteUrl = document.querySelector('meta[name="site-url"]')?.content || '';

  /* ── Gallery ────────────────────────────────────────────────────────────── */
  document.querySelectorAll('.gallery-thumb').forEach(thumb => {
    thumb.addEventListener('click', () => {
      document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
      thumb.classList.add('active');
      const mainImg = document.getElementById('mainProductImage');
      if (mainImg) {
        mainImg.style.opacity = '0';
        mainImg.src = thumb.dataset.src;
        mainImg.onload = () => { mainImg.style.transition = 'opacity .3s'; mainImg.style.opacity = '1'; };
      }
    });
  });

  /* ── Variant selection ──────────────────────────────────────────────────── */
  const basePrice    = parseFloat(document.getElementById('productBasePrice')?.value || '0');
  const discount     = parseFloat(document.getElementById('productDiscount')?.value  || '0');
  const selectedVars = {};

  document.querySelectorAll('.variant-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      const name  = btn.dataset.variantName;
      const value = btn.dataset.variantValue;
      const id    = btn.dataset.variantId;
      const mod   = parseFloat(btn.dataset.priceMod || '0');

      // Deselect same group
      document.querySelectorAll(`.variant-btn[data-variant-name="${name}"]`).forEach(b => b.classList.remove('active'));
      btn.classList.add('active');

      // Update label
      const label = document.getElementById(`selected_${slugify(name)}`);
      if (label) label.textContent = value;

      // Store selection
      selectedVars[name] = { id, mod };

      // Update price display
      const totalMod  = Object.values(selectedVars).reduce((s, v) => s + v.mod, 0);
      const rawPrice  = basePrice + totalMod;
      const final     = discount > 0 ? rawPrice * (1 - discount / 100) : rawPrice;
      const priceEl   = document.querySelector('.price-big');
      if (priceEl) priceEl.textContent = formatCurrency(final) + ' DZD';

      // Update hidden input
      const firstId = Object.values(selectedVars)[0]?.id;
      const hiddenVar = document.getElementById('selectedVariantId');
      if (hiddenVar) hiddenVar.value = firstId || '';

      // Update add-to-cart variant
      const cartBtn = document.getElementById('addToCartBtn');
      if (cartBtn) cartBtn.dataset.variantId = firstId || '';

      // Buy now variant
      const buyBtn = document.getElementById('buyNowBtn');
      if (buyBtn) {
        const url = new URL(buyBtn.href);
        if (firstId) url.searchParams.set('variant_id', firstId);
        buyBtn.href = url.toString();
      }
    });
  });

  /* ── Qty sync with cart btn ─────────────────────────────────────────────── */
  document.getElementById('productQty')?.addEventListener('change', function() {
    const cartBtn = document.getElementById('addToCartBtn');
    if (cartBtn) cartBtn.dataset.qty = this.value;
  });

  /* ── Share ──────────────────────────────────────────────────────────────── */
  document.getElementById('shareBtn')?.addEventListener('click', () => {
    if (navigator.share) {
      navigator.share({ title: document.title, url: location.href }).catch(() => {});
    } else {
      navigator.clipboard.writeText(location.href).then(() => {
        App.showToast('success', 'Link copied to clipboard!');
      });
    }
  });

  /* ── Wishlist btn text update ───────────────────────────────────────────── */
  document.getElementById('wishlistBtn')?.addEventListener('click', function() {
    const isActive = this.classList.contains('active') || this.dataset.wishlist;
    // Toggle is handled by main.js, we just observe
  });
  document.addEventListener('click', e => {
    const btn = e.target.closest('#wishlistBtn');
    if (!btn) return;
    setTimeout(() => {
      $.post(`${siteUrl}/ajax/wishlist/check.php`, { product_id: btn.dataset.wishlist }, data => {
        if (data.success) {
          btn.innerHTML = data.in_wishlist
            ? '<i class="fas fa-heart me-1"></i> Remove from Wishlist'
            : '<i class="far fa-heart me-1"></i> Add to Wishlist';
          btn.className = `btn btn-outline-${data.in_wishlist ? 'danger' : 'secondary'} flex-fill`;
        }
      }, 'json');
    }, 300);
  });

  /* ── Review form ────────────────────────────────────────────────────────── */
  document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const form   = this;
    const rating = form.querySelector('input[name="rating"]:checked')?.value;
    if (!rating) { App.showToast('error', 'Please select a rating'); return; }

    const data = new FormData(form);
    $.ajax({
      url: `${siteUrl}/ajax/products/review.php`,
      method: 'POST',
      data: Object.fromEntries(data),
      dataType: 'json',
      success(res) {
        if (res.success) {
          App.showToast('success', res.message);
          form.reset();
          setTimeout(() => location.reload(), 1500);
        } else {
          App.showToast('error', res.message);
        }
      }
    });
  });

  /* ── Helper: format currency ────────────────────────────────────────────── */
  function formatCurrency(n) {
    return new Intl.NumberFormat('fr-DZ', { minimumFractionDigits: 2 }).format(n);
  }

  function slugify(s) {
    return s.toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').trim('-');
  }
});
