<?php
// pages/checkout.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Checkout — ' . SITE_NAME;
$extraCss  = ['checkout.css'];
$extraJs   = ['checkout.js'];

$pdo = getPDO();

// Handle Buy Now
$buyNowProduct = null;
if (isset($_GET['buy_now'])) {
    $bnId = (int)$_GET['buy_now'];
    $stmt = $pdo->prepare("SELECT p.*, COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image, ROUND(p.price*(1-p.discount/100),2) AS final_price FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 WHERE p.id=? AND p.stock>0");
    $stmt->execute([$bnId]);
    $buyNowProduct = $stmt->fetch();
}

// Get cart items
if ($buyNowProduct) {
    $cartItems = [[
        'product_id' => $buyNowProduct['id'],
        'name'       => $buyNowProduct['name'],
        'image'      => $buyNowProduct['image'],
        'unit_price' => (float)$buyNowProduct['final_price'],
        'quantity'   => 1,
        'variant_id' => (int)($_GET['variant_id'] ?? 0) ?: null,
        'var_name'   => null,
        'var_value'  => null,
    ]];
} elseif (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT ci.id, ci.product_id, ci.variant_id, ci.quantity,
               p.name, ROUND(p.price*(1-p.discount/100),2) AS unit_price,
               COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
               pv.name AS var_name, pv.value AS var_value, pv.price_mod
        FROM cart ci
        JOIN products p ON p.id=ci.product_id
        LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
        LEFT JOIN product_variants pv ON pv.id=ci.variant_id
        WHERE ci.user_id=?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll();
} else {
    $cartItems = [];
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $s = $pdo->prepare("SELECT p.id, p.name, ROUND(p.price*(1-p.discount/100),2) AS unit_price, COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image, pv.name AS var_name, pv.value AS var_value, pv.price_mod FROM products p LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 LEFT JOIN product_variants pv ON pv.id=? WHERE p.id=?");
        $s->execute([$item['variant_id'], $item['product_id']]);
        $row = $s->fetch();
        if ($row) {
            $row['quantity']   = $item['quantity'];
            $row['variant_id'] = $item['variant_id'];
            $cartItems[]       = $row;
        }
    }
}

if (empty($cartItems)) {
    header('Location: ' . SITE_URL . '/pages/cart.php');
    exit;
}

$subtotal = 0;
foreach ($cartItems as $item) {
    $up = (float)$item['unit_price'] + (float)($item['price_mod'] ?? 0);
    $subtotal += $up * (int)$item['quantity'];
}

// Wilayas
$wilayas = $pdo->query("SELECT * FROM wilayas ORDER BY id")->fetchAll();

// Pre-fill user data
$user = currentUser();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="fas fa-lock me-2"></i>Checkout</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/pages/cart.php">Cart</a></li>
        <li class="breadcrumb-item active">Checkout</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-4">

  <!-- Steps -->
  <div class="checkout-steps mb-4" data-aos="fade-up">
    <div class="ch-step done">
      <div class="ch-step-num"><i class="fas fa-check"></i></div>
      <span>Cart</span>
    </div>
    <div class="ch-step-line done"></div>
    <div class="ch-step active">
      <div class="ch-step-num">2</div>
      <span>Shipping</span>
    </div>
    <div class="ch-step-line"></div>
    <div class="ch-step">
      <div class="ch-step-num">3</div>
      <span>Confirm</span>
    </div>
  </div>

  <form id="checkoutForm" action="<?= SITE_URL ?>/ajax/checkout/place_order.php" method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
    <?php if ($buyNowProduct): ?>
      <input type="hidden" name="buy_now" value="<?= (int)$buyNowProduct['id'] ?>">
      <input type="hidden" name="buy_now_variant" value="<?= (int)($_GET['variant_id'] ?? 0) ?>">
    <?php endif; ?>

    <div class="row g-4">

      <!-- ── Address form ───────────────────────────────────────────────────── -->
      <div class="col-lg-7" data-aos="fade-right">
        <div class="checkout-card">
          <div class="checkout-card-header">
            <i class="fas fa-map-marker-alt text-primary"></i>
            <h5 class="mb-0">Shipping Information</h5>
          </div>
          <div class="checkout-card-body">

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" class="form-control"
                       value="<?= e($user['name'] ?? '') ?>"
                       placeholder="Your full name" required maxlength="150">
                <div class="form-error" id="err-full_name"></div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Phone Number *</label>
                <div class="input-group-icon">
                  <span class="icon"><i class="fas fa-phone"></i></span>
                  <input type="tel" name="phone" class="form-control"
                         placeholder="0X XX XX XX XX" required maxlength="20">
                </div>
                <div class="form-error" id="err-phone"></div>
              </div>
              <div class="col-12">
                <label class="form-label">Email Address *</label>
                <div class="input-group-icon">
                  <span class="icon"><i class="fas fa-envelope"></i></span>
                  <input type="email" name="email" class="form-control"
                         value="<?= e($user['email'] ?? '') ?>"
                         placeholder="your@email.com" required maxlength="150">
                </div>
                <div class="form-error" id="err-email"></div>
              </div>

              <!-- Wilaya -->
              <div class="col-md-6">
                <label class="form-label">Wilaya (Province) *</label>
                <select name="wilaya_id" id="wilayaSelect" class="form-select" required>
                  <option value="">— Select your wilaya —</option>
                  <?php foreach ($wilayas as $w): ?>
                    <option value="<?= (int)$w['id'] ?>"
                            data-price="<?= (float)$w['delivery_price'] ?>">
                      <?= sprintf('%02d', $w['id']) ?>. <?= e($w['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <div class="form-error" id="err-wilaya_id"></div>
              </div>

              <div class="col-md-6">
                <label class="form-label">Delivery Price</label>
                <div class="delivery-price-display" id="deliveryPriceDisplay">
                  <i class="fas fa-truck text-primary me-2"></i>
                  <span id="deliveryPriceText">Select wilaya to see delivery cost</span>
                </div>
              </div>

              <div class="col-12">
                <label class="form-label">Full Address *</label>
                <textarea name="address" class="form-control" rows="3"
                          placeholder="Street, district, city…" required maxlength="500"></textarea>
                <div class="form-error" id="err-address"></div>
              </div>

              <div class="col-12">
                <label class="form-label">Order Notes <span class="text-muted-c">(optional)</span></label>
                <textarea name="notes" class="form-control" rows="2"
                          placeholder="Any special instructions?" maxlength="500"></textarea>
              </div>
            </div>
          </div>
        </div>

        <!-- Payment method -->
        <div class="checkout-card mt-3">
          <div class="checkout-card-header">
            <i class="fas fa-credit-card text-primary"></i>
            <h5 class="mb-0">Payment Method</h5>
          </div>
          <div class="checkout-card-body">
            <label class="payment-option selected">
              <input type="radio" name="payment_method" value="cod" checked class="d-none">
              <div class="payment-icon"><i class="fas fa-money-bill-wave"></i></div>
              <div>
                <strong>Cash on Delivery</strong>
                <p class="mb-0 text-muted-c" style="font-size:13px">Pay when your order arrives</p>
              </div>
              <i class="fas fa-check-circle payment-check"></i>
            </label>
          </div>
        </div>
      </div>

      <!-- ── Order summary ──────────────────────────────────────────────────── -->
      <div class="col-lg-5" data-aos="fade-left">
        <div class="order-summary-card">
          <h5 class="font-heading fw-700 mb-4">Order Summary</h5>

          <!-- Items -->
          <div class="checkout-items mb-3">
            <?php foreach ($cartItems as $item):
              $up = (float)$item['unit_price'] + (float)($item['price_mod'] ?? 0);
            ?>
              <div class="checkout-item">
                <div class="checkout-item-img">
                  <img src="<?= SITE_URL ?>/<?= e($item['image']) ?>"
                       alt="<?= e($item['name']) ?>"
                       loading="lazy"
                       onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.jpg'">
                  <span class="checkout-item-qty"><?= (int)$item['quantity'] ?></span>
                </div>
                <div class="checkout-item-info">
                  <span><?= e($item['name']) ?></span>
                  <?php if ($item['var_name']): ?>
                    <small><?= e($item['var_name']) ?>: <?= e($item['var_value']) ?></small>
                  <?php endif; ?>
                </div>
                <span class="checkout-item-price"><?= formatPrice($up * (int)$item['quantity']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Totals -->
          <div class="summary-row">
            <span>Subtotal</span>
            <span><?= formatPrice($subtotal) ?></span>
          </div>
          <div class="summary-row">
            <span>Delivery</span>
            <span id="summaryDelivery">TBD</span>
          </div>
          <div class="summary-row" style="padding-top:.75rem;border-top:2px solid var(--border)">
            <span class="fw-700 summary-total">Total</span>
            <span class="fw-700 summary-total" id="summaryTotal"><?= formatPrice($subtotal) ?></span>
          </div>

          <!-- Hidden inputs -->
          <input type="hidden" id="subtotalInput" name="subtotal"        value="<?= $subtotal ?>">
          <input type="hidden" id="deliveryInput" name="delivery_price"  value="0">
          <input type="hidden" id="totalInput"    name="total_price"     value="<?= $subtotal ?>">

          <button type="submit" class="btn btn-cta w-100 btn-lg mt-4" id="placeOrderBtn">
            <i class="fas fa-lock me-2"></i> Place Order
          </button>

          <div class="trust-mini mt-3">
            <div><i class="fas fa-shield-alt text-success me-1"></i> Secure & encrypted</div>
            <div><i class="fas fa-headset text-primary me-1"></i> 24/7 customer support</div>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<!-- JS vars -->
<script>
  const checkoutSubtotal = <?= json_encode($subtotal) ?>;
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
