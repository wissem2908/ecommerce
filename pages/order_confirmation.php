<?php
// pages/order_confirmation.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Order Confirmed — ' . SITE_NAME;

$pdo = getPDO();
$orderNum = sanitize($_GET['order'] ?? '');

// Try session first, then DB
$order = null;
if ($orderNum) {
    $stmt = $pdo->prepare("
        SELECT o.*, w.name AS wilaya_name
        FROM orders o
        JOIN wilayas w ON w.id=o.wilaya_id
        WHERE o.order_number = ?
        " . (isLoggedIn() ? "AND (o.user_id=? OR o.user_id IS NULL)" : "") . "
        LIMIT 1
    ");
    $params = [$orderNum];
    if (isLoggedIn()) $params[] = $_SESSION['user_id'];
    $stmt->execute($params);
    $order = $stmt->fetch();
}

if (!$order) {
    header('Location: ' . SITE_URL . '/');
    exit;
}

$items = $pdo->prepare("SELECT * FROM order_items WHERE order_id=?");
$items->execute([$order['id']]);
$orderItems = $items->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-7" data-aos="zoom-in">

      <!-- Success card -->
      <div class="card text-center p-4 p-md-5">
        <div class="order-confirm-icon">
          <i class="fas fa-check"></i>
        </div>

        <h2 class="font-heading fw-700 mb-2">Order Placed Successfully!</h2>
        <p class="text-muted-c mb-4">
          Thank you for your order. We'll call you to confirm delivery.<br>
          Your order number is:
        </p>

        <div class="order-number-badge mb-4">
          <span><?= e($order['order_number']) ?></span>
          <button id="copyOrderNum" class="btn btn-sm btn-outline-primary ms-2" title="Copy">
            <i class="fas fa-copy"></i>
          </button>
        </div>

        <!-- Order details -->
        <div class="confirm-details text-start mb-4">
          <div class="confirm-row">
            <span><i class="fas fa-user me-2"></i>Customer</span>
            <strong><?= e($order['full_name']) ?></strong>
          </div>
          <div class="confirm-row">
            <span><i class="fas fa-phone me-2"></i>Phone</span>
            <strong><?= e($order['phone']) ?></strong>
          </div>
          <div class="confirm-row">
            <span><i class="fas fa-map-marker-alt me-2"></i>Wilaya</span>
            <strong><?= e($order['wilaya_name']) ?></strong>
          </div>
          <div class="confirm-row">
            <span><i class="fas fa-home me-2"></i>Address</span>
            <strong><?= e($order['address']) ?></strong>
          </div>
          <div class="confirm-row">
            <span><i class="fas fa-money-bill-wave me-2"></i>Payment</span>
            <strong>Cash on Delivery</strong>
          </div>
        </div>

        <!-- Items list -->
        <div class="confirm-items text-start mb-4">
          <h6 class="font-heading fw-700 mb-3">Items Ordered</h6>
          <?php foreach ($orderItems as $item): ?>
            <div class="confirm-item">
              <span><?= e($item['name']) ?> × <?= (int)$item['quantity'] ?></span>
              <span><?= formatPrice((float)$item['price'] * (int)$item['quantity']) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="confirm-item border-top pt-2 mt-2">
            <span>Delivery to <?= e($order['wilaya_name']) ?></span>
            <span><?= formatPrice((float)$order['delivery_price']) ?></span>
          </div>
          <div class="confirm-item fw-700" style="font-size:16px">
            <span>Total</span>
            <span class="text-primary"><?= formatPrice((float)$order['total_price']) ?></span>
          </div>
        </div>

        <!-- Status tracker -->
        <div class="order-steps mb-4">
          <div class="step active">
            <div class="step-icon"><i class="fas fa-check"></i></div>
            <div class="step-label">Order<br>Placed</div>
          </div>
          <div class="step">
            <div class="step-icon"><i class="fas fa-phone"></i></div>
            <div class="step-label">Confirmed<br>by Call</div>
          </div>
          <div class="step">
            <div class="step-icon"><i class="fas fa-truck"></i></div>
            <div class="step-label">Shipped</div>
          </div>
          <div class="step">
            <div class="step-icon"><i class="fas fa-home"></i></div>
            <div class="step-label">Delivered</div>
          </div>
        </div>

        <!-- Actions -->
        <div class="d-flex gap-2 justify-content-center flex-wrap">
          <a href="<?= SITE_URL ?>/pages/order_tracking.php?order=<?= urlencode($order['order_number']) ?>"
             class="btn btn-primary">
            <i class="fas fa-search me-1"></i> Track Order
          </a>
          <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-outline-primary">
            <i class="fas fa-store me-1"></i> Continue Shopping
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
.order-number-badge {
  display: inline-flex;
  align-items: center;
  background: var(--primary-light);
  border: 1.5px dashed var(--primary);
  border-radius: var(--radius);
  padding: .75rem 1.5rem;
  font-family: var(--font-heading);
  font-size: 1.4rem;
  font-weight: 800;
  color: var(--primary);
  letter-spacing: .08em;
}
.confirm-details {
  background: var(--bg);
  border-radius: var(--radius);
  padding: 1.2rem 1.5rem;
  border: 1px solid var(--border);
}
.confirm-row {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  padding: .5rem 0;
  font-size: 13.5px;
  border-bottom: 1px dashed var(--border);
  gap: 1rem;
}
.confirm-row:last-child { border-bottom: none; }
.confirm-row span { color: var(--text-muted); }
.confirm-row strong { text-align: right; }
.confirm-items { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.2rem 1.5rem; }
.confirm-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: .45rem 0;
  font-size: 13.5px;
  border-bottom: 1px dashed var(--border);
}
.confirm-item:last-child { border-bottom: none; }
</style>

<script>
document.getElementById('copyOrderNum')?.addEventListener('click', () => {
  navigator.clipboard.writeText('<?= e($order['order_number']) ?>').then(() => {
    App.showToast('success', 'Order number copied!');
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
