/* assets/js/cart.js */
document.addEventListener('DOMContentLoaded', () => {
  const siteUrl = document.querySelector('meta[name="site-url"]')?.content || '';
  const csrf    = document.querySelector('meta[name="csrf-token"]')?.content || '';

  /* ── Qty change ─────────────────────────────────────────────────────────── */
  let qtyTimer = null;
  document.addEventListener('change', e => {
    const inp = e.target.closest('.cart-qty-input');
    if (!inp) return;
    clearTimeout(qtyTimer);
    qtyTimer = setTimeout(() => updateCartItem(inp), 500);
  });

  function updateCartItem(inp) {
    const cartId = inp.dataset.cartId;
    const qty    = parseInt(inp.value) || 1;
    const isDb   = inp.dataset.isDb === '1';

    $.post(`${siteUrl}/ajax/cart/update.php`, {
      cart_id:    cartId,
      quantity:   qty,
      is_db:      isDb ? 1 : 0,
      csrf_token: csrf
    }, data => {
      if (data.success) {
        // Update line total
        const lineEl = document.getElementById(`line-total-${cartId}`);
        if (lineEl) lineEl.textContent = data.line_total;
        // Update summary
        document.getElementById('cartSubtotal').textContent = data.subtotal;
        document.getElementById('cartTotal').textContent    = data.subtotal;
        App.updateCartCount(data.cart_count);
      } else {
        App.showToast('error', data.message || 'Update failed');
        inp.value = inp.defaultValue;
      }
    }, 'json');
  }

  /* ── Remove item ────────────────────────────────────────────────────────── */
  document.addEventListener('click', e => {
    const btn = e.target.closest('.cart-remove-btn');
    if (!btn) return;

    Swal.fire({
      title:            'Remove item?',
      text:             'Are you sure you want to remove this item from your cart?',
      icon:             'question',
      showCancelButton: true,
      confirmButtonText:'Remove',
      cancelButtonText: 'Keep it',
      confirmButtonColor: '#EF4444',
    }).then(result => {
      if (!result.isConfirmed) return;

      $.post(`${siteUrl}/ajax/cart/remove.php`, {
        cart_id:    btn.dataset.cartId,
        is_db:      btn.dataset.isDb,
        csrf_token: csrf
      }, data => {
        if (data.success) {
          const row = document.getElementById(`cart-item-${btn.dataset.cartId}`);
          if (row) {
            row.style.transition = 'all .3s';
            row.style.opacity    = '0';
            row.style.transform  = 'translateX(30px)';
            setTimeout(() => row.remove(), 300);
          }
          document.getElementById('cartSubtotal').textContent = data.subtotal;
          document.getElementById('cartTotal').textContent    = data.subtotal;
          App.updateCartCount(data.cart_count);
          App.showToast('success', 'Item removed from cart');

          // Show empty state if no items left
          if (data.cart_count === 0) {
            setTimeout(() => location.reload(), 600);
          }
        }
      }, 'json');
    });
  });

  /* ── Clear cart ─────────────────────────────────────────────────────────── */
  document.getElementById('clearCartBtn')?.addEventListener('click', () => {
    Swal.fire({
      title:            'Clear cart?',
      text:             'This will remove all items from your cart.',
      icon:             'warning',
      showCancelButton: true,
      confirmButtonText:'Clear',
      confirmButtonColor:'#EF4444',
    }).then(result => {
      if (!result.isConfirmed) return;
      $.post(`${siteUrl}/ajax/cart/clear.php`, { csrf_token: csrf }, data => {
        if (data.success) location.reload();
      }, 'json');
    });
  });
});
