<?php
// pages/cart.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Shopping Cart — ' . SITE_NAME;
$extraCss  = ['cart.css'];
$extraJs   = ['cart.js'];

$pdo = getPDO();

// Merge session cart into DB on login
if (isLoggedIn() && !empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $varId = $item['variant_id'] ?: null;
        // Check if exists
        $chkSql = $varId
            ? "SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND variant_id=?"
            : "SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND variant_id IS NULL";
        $chkParams = $varId
            ? [$_SESSION['user_id'], $item['product_id'], $varId]
            : [$_SESSION['user_id'], $item['product_id']];
        $chkStmt = $pdo->prepare($chkSql);
        $chkStmt->execute($chkParams);
        $existing = $chkStmt->fetch();

        if ($existing) {
            $upd = $pdo->prepare("UPDATE cart SET quantity=quantity+? WHERE id=?");
            $upd->execute([$item['quantity'], $existing['id']]);
        } else {
            $ins = $pdo->prepare("INSERT INTO cart(user_id,product_id,variant_id,quantity) VALUES(?,?,?,?)");
            $ins->execute([$_SESSION['user_id'], $item['product_id'], $varId, $item['quantity']]);
        }
    }
    unset($_SESSION['cart']);
}

// Fetch cart items
if (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT ci.id, ci.product_id, ci.variant_id, ci.quantity,
               p.name, p.slug, p.price, p.discount, p.stock,
               ROUND(p.price*(1-p.discount/100),2) AS unit_price,
               COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
               pv.name AS var_name, pv.value AS var_value, pv.price_mod
        FROM cart ci
        JOIN products p ON p.id = ci.product_id
        LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
        LEFT JOIN product_variants pv ON pv.id = ci.variant_id
        WHERE ci.user_id = ?
        ORDER BY ci.added_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll();
} else {
    $cartItems = [];
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $stmt = $pdo->prepare("
            SELECT p.id AS product_id, p.name, p.slug, p.price, p.discount, p.stock,
                   ROUND(p.price*(1-p.discount/100),2) AS unit_price,
                   COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
                   pv.name AS var_name, pv.value AS var_value, pv.price_mod
            FROM products p
            LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
            LEFT JOIN product_variants pv ON pv.id = ?
            WHERE p.id = ?
        ");
        $stmt->execute([$item['variant_id'], $item['product_id']]);
        $row = $stmt->fetch();
        if ($row) {
            $row['id']         = $item['cart_key'];
            $row['variant_id'] = $item['variant_id'];
            $row['quantity']   = $item['quantity'];
            $cartItems[]       = $row;
        }
    }
}

$subtotal = 0;
foreach ($cartItems as $item) {
    $unitPrice = (float)$item['unit_price'] + (float)($item['price_mod'] ?? 0);
    $subtotal += $unitPrice * (int)$item['quantity'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="fas fa-shopping-cart me-2"></i>Shopping Cart</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Cart</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-4">

  <?php if (empty($cartItems)): ?>
    <div class="empty-state">
      <div class="empty-icon"><i class="fas fa-shopping-cart"></i></div>
      <h4>Your cart is empty</h4>
      <p>Looks like you haven't added anything yet.</p>
      <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-primary btn-lg">
        <i class="fas fa-store me-2"></i>Start Shopping
      </a>
    </div>

  <?php else: ?>
    <div class="row g-4">

      <!-- Cart items -->
      <div class="col-lg-8">

        <!-- Toolbar -->
        <div class="cart-toolbar">
          <span><?= count($cartItems) ?> item<?= count($cartItems)>1?'s':'' ?> in your cart</span>
          <button class="btn btn-sm btn-outline-danger" id="clearCartBtn">
            <i class="fas fa-trash me-1"></i> Clear Cart
          </button>
        </div>

        <div id="cartItemsList">
          <?php foreach ($cartItems as $item):
            $unitPrice = (float)$item['unit_price'] + (float)($item['price_mod'] ?? 0);
            $lineTotal = $unitPrice * (int)$item['quantity'];
          ?>
            <div class="cart-item" id="cart-item-<?= e($item['id']) ?>">
              <!-- Image -->
              <a href="<?= SITE_URL ?>/pages/product.php?slug=<?= e($item['slug']) ?>"
                 class="cart-item__img-wrap">
                <img src="<?= SITE_URL ?>/<?= e($item['image']) ?>"
                     alt="<?= e($item['name']) ?>"
                     loading="lazy"
                     onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.jpg'">
              </a>

              <!-- Info -->
              <div class="cart-item__info">
                <a href="<?= SITE_URL ?>/pages/product.php?slug=<?= e($item['slug']) ?>"
                   class="cart-item__name"><?= e($item['name']) ?></a>

                <?php if ($item['var_name']): ?>
                  <div class="cart-item__variant">
                    <i class="fas fa-tag me-1"></i>
                    <?= e($item['var_name']) ?>: <?= e($item['var_value']) ?>
                  </div>
                <?php endif; ?>

                <div class="cart-item__price-unit"><?= formatPrice($unitPrice) ?> each</div>

                <div class="cart-item__controls">
                  <div class="qty-control">
                    <button type="button" class="qty-btn" data-dir="down"><i class="fas fa-minus"></i></button>
                    <input type="number"
                           class="cart-qty-input"
                           value="<?= (int)$item['quantity'] ?>"
                           min="1"
                           max="<?= (int)$item['stock'] ?>"
                           data-cart-id="<?= e($item['id']) ?>"
                           data-is-db="<?= isLoggedIn()?'1':'0' ?>">
                    <button type="button" class="qty-btn" data-dir="up"><i class="fas fa-plus"></i></button>
                  </div>

                  <div class="cart-item__line-total">
                    <span id="line-total-<?= e($item['id']) ?>"><?= formatPrice($lineTotal) ?></span>
                  </div>

                  <button class="btn-icon cart-remove-btn"
                          data-cart-id="<?= e($item['id']) ?>"
                          data-is-db="<?= isLoggedIn()?'1':'0' ?>"
                          title="Remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Continue shopping -->
        <div class="mt-3">
          <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-outline-primary">
            <i class="fas fa-arrow-left me-1"></i> Continue Shopping
          </a>
        </div>
      </div>

      <!-- Order summary -->
      <div class="col-lg-4">
        <div class="order-summary-card">
          <h5 class="font-heading fw-700 mb-4">Order Summary</h5>

          <div class="summary-row">
            <span>Subtotal (<?= count($cartItems) ?> items)</span>
            <span id="cartSubtotal"><?= formatPrice($subtotal) ?></span>
          </div>
          <div class="summary-row">
            <span>Delivery</span>
            <span class="text-muted-c">Calculated at checkout</span>
          </div>
          <div class="summary-row mt-2">
            <span class="fw-700 summary-total">Total</span>
            <span class="fw-700 summary-total" id="cartTotal"><?= formatPrice($subtotal) ?></span>
          </div>

          <a href="<?= SITE_URL ?>/pages/checkout.php"
             class="btn btn-cta w-100 btn-lg mt-4">
            <i class="fas fa-lock me-2"></i> Proceed to Checkout
          </a>

          <?php if (!isLoggedIn()): ?>
            <div class="alert alert-info mt-3 mb-0" style="font-size:13px">
              <i class="fas fa-info-circle me-1"></i>
              <a href="<?= SITE_URL ?>/pages/login.php">Login</a> to save your cart permanently.
            </div>
          <?php endif; ?>

          <!-- Trust badges -->
          <div class="trust-mini mt-3">
            <div><i class="fas fa-lock text-success me-1"></i> Secure checkout</div>
            <div><i class="fas fa-money-bill-wave text-primary me-1"></i> Cash on delivery</div>
            <div><i class="fas fa-truck me-1" style="color:var(--cta)"></i> Delivery to all wilayas</div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<input type="hidden" id="currencySymbol" value="DZD">

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
