/* assets/js/checkout.js */
document.addEventListener('DOMContentLoaded', () => {
  const siteUrl   = document.querySelector('meta[name="site-url"]')?.content || '';
  const csrf      = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const subtotal  = parseFloat(window.checkoutSubtotal || 0);

  /* ── Select2 wilaya ─────────────────────────────────────────────────────── */
  $('#wilayaSelect').select2({
    placeholder:       '— Select your wilaya —',
    allowClear:        true,
    width:             '100%',
    dropdownParent:    $('body'),
  });

  /* ── Wilaya → delivery price ────────────────────────────────────────────── */
  $('#wilayaSelect').on('change', function () {
    const selected = $(this).find('option:selected');
    const price    = parseFloat(selected.data('price') || 0);
    const display  = document.getElementById('deliveryPriceDisplay');
    const priceText= document.getElementById('deliveryPriceText');
    const summaryD = document.getElementById('summaryDelivery');
    const summaryT = document.getElementById('summaryTotal');
    const delInput = document.getElementById('deliveryInput');
    const totInput = document.getElementById('totalInput');

    if (this.value) {
      const total  = subtotal + price;
      const priceF = formatDZD(price);
      const totalF = formatDZD(total);

      display?.classList.add('has-price');
      if (priceText) priceText.textContent = priceF;
      if (summaryD)  summaryD.textContent  = priceF;
      if (summaryT)  summaryT.textContent  = totalF;
      if (delInput)  delInput.value        = price;
      if (totInput)  totInput.value        = total;
    } else {
      display?.classList.remove('has-price');
      if (priceText) priceText.textContent = 'Select wilaya to see delivery cost';
      if (summaryD)  summaryD.textContent  = 'TBD';
      if (summaryT)  summaryT.textContent  = formatDZD(subtotal);
      if (delInput)  delInput.value        = '0';
      if (totInput)  totInput.value        = subtotal;
    }
  });

  /* ── Form submit ────────────────────────────────────────────────────────── */
  document.getElementById('checkoutForm')?.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    const form = this;
    const btn  = document.getElementById('placeOrderBtn');

    // Client-side validation
    let valid = true;
    const required = ['full_name', 'phone', 'email', 'wilaya_id', 'address'];
    required.forEach(name => {
      const el = form.querySelector(`[name="${name}"]`);
      if (!el || !el.value.trim()) {
        showError(name, 'This field is required.');
        el?.classList.add('is-invalid');
        valid = false;
      }
    });

    if (!valid) {
      App.showToast('error', 'Please fill in all required fields.');
      return;
    }

    // Wilaya check
    const wilayaVal = document.getElementById('wilayaSelect')?.value;
    if (!wilayaVal) {
      showError('wilaya_id', 'Please select your wilaya.');
      return;
    }

    // Disable button
    btn.disabled  = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing…';

    const data = new FormData(form);

    $.ajax({
      url:      form.action,
      method:   'POST',
      data:     Object.fromEntries(data),
      dataType: 'json',
      success(res) {
        if (res.success) {
          // Clear cart counter
          App.updateCartCount(0);
          // Redirect to confirmation
          window.location = res.redirect;
        } else {
          btn.disabled  = false;
          btn.innerHTML = '<i class="fas fa-lock me-2"></i> Place Order';
          if (res.errors) {
            Object.entries(res.errors).forEach(([field, msg]) => {
              showError(field, msg);
              document.querySelector(`[name="${field}"]`)?.classList.add('is-invalid');
            });
          }
          App.showToast('error', res.message || 'Please fix the errors below.');
        }
      },
      error() {
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-lock me-2"></i> Place Order';
        App.showToast('error', 'Network error. Please try again.');
      }
    });
  });

  /* ── Helpers ────────────────────────────────────────────────────────────── */
  function showError(field, msg) {
    const el = document.getElementById(`err-${field}`);
    if (el) { el.textContent = msg; el.style.display = 'block'; }
  }

  function clearErrors() {
    document.querySelectorAll('.form-error').forEach(el => { el.textContent = ''; el.style.display = 'none'; });
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
  }

  function formatDZD(n) {
    return new Intl.NumberFormat('fr-DZ', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n) + ' DZD';
  }
});
