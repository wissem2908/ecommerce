<?php
// pages/order_tracking.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Track Order — ' . SITE_NAME;

$pdo   = getPDO();
$order = null;
$items = [];
$err   = '';

$orderNum = sanitize($_GET['order'] ?? '');
if ($orderNum) {
    $stmt = $pdo->prepare("
        SELECT o.*, w.name AS wilaya_name
        FROM orders o
        JOIN wilayas w ON w.id=o.wilaya_id
        WHERE o.order_number=?
    ");
    $stmt->execute([$orderNum]);
    $order = $stmt->fetch();

    if ($order) {
        $itemStmt = $pdo->prepare("
            SELECT oi.*, p.slug
            FROM order_items oi
            LEFT JOIN products p ON p.id=oi.product_id
            WHERE oi.order_id=?
        ");
        $itemStmt->execute([$order['id']]);
        $items = $itemStmt->fetchAll();
    } else {
        $err = 'No order found with that number. Please check and try again.';
    }
}

$statusSteps = [
    'pending'   => 0,
    'confirmed' => 1,
    'shipped'   => 2,
    'delivered' => 3,
    'cancelled' => -1,
];
$currentStep = $statusSteps[$order['status'] ?? 'pending'] ?? 0;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="fas fa-search me-2"></i>Track Your Order</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Order Tracking</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-4">
  <div class="row justify-content-center">
    <div class="col-lg-8">

      <!-- Search form -->
      <div class="tracking-search-card mb-4" data-aos="fade-up">
        <h5 class="font-heading fw-700 mb-3">
          <i class="fas fa-box me-2 text-primary"></i>Enter Order Number
        </h5>
        <form method="GET" action="" class="d-flex gap-2">
          <input type="text" name="order" class="form-control form-control-lg"
                 placeholder="e.g. DZ20250101ABC123"
                 value="<?= e($orderNum) ?>"
                 required maxlength="30">
          <button type="submit" class="btn btn-primary btn-lg px-4">
            <i class="fas fa-search me-1"></i> Track
          </button>
        </form>
        <?php if ($err): ?>
          <div class="alert alert-danger mt-3 mb-0">
            <i class="fas fa-exclamation-circle me-2"></i><?= e($err) ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Order result -->
      <?php if ($order): ?>
        <div class="tracking-result" data-aos="fade-up" data-aos-delay="100">

          <!-- Header -->
          <div class="tracking-header">
            <div>
              <span class="tracking-label">Order Number</span>
              <h4 class="tracking-number"><?= e($order['order_number']) ?></h4>
            </div>
            <span class="status-badge status-<?= e($order['status']) ?>">
              <?= ucfirst(e($order['status'])) ?>
            </span>
          </div>

          <!-- Progress steps -->
          <?php if ($order['status'] !== 'cancelled'): ?>
            <div class="tracking-steps-wrap">
              <?php
              $steps = [
                ['fas fa-check-circle', 'Order Placed'],
                ['fas fa-phone',        'Confirmed'],
                ['fas fa-truck',        'Shipped'],
                ['fas fa-home',         'Delivered'],
              ];
              ?>
              <div class="order-steps">
                <?php foreach ($steps as $i => [$icon, $label]): ?>
                  <?php
                  $cls = '';
                  if ($i < $currentStep)      $cls = 'done';
                  elseif ($i === $currentStep) $cls = 'active';
                  ?>
                  <div class="step <?= $cls ?>">
                    <div class="step-icon">
                      <?php if ($cls === 'done'): ?>
                        <i class="fas fa-check"></i>
                      <?php else: ?>
                        <i class="<?= $icon ?>"></i>
                      <?php endif; ?>
                    </div>
                    <div class="step-label"><?= $label ?></div>
                  </div>
                  <?php if ($i < count($steps)-1): ?>
                    <div style="flex:1;height:2px;background:<?= $i < $currentStep ? 'var(--success)' : 'var(--border)' ?>;margin-bottom:20px;transition:background .4s"></div>
                  <?php endif; ?>
                <?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="alert alert-danger mx-4 mt-3">
              <i class="fas fa-times-circle me-2"></i> This order has been <strong>cancelled</strong>.
            </div>
          <?php endif; ?>

          <!-- Details -->
          <div class="row g-3 p-4">
            <div class="col-md-6">
              <div class="tracking-info-card">
                <h6><i class="fas fa-user me-2 text-primary"></i>Customer</h6>
                <p><?= e($order['full_name']) ?></p>
                <p><?= e($order['phone']) ?></p>
                <p><?= e($order['email']) ?></p>
              </div>
            </div>
            <div class="col-md-6">
              <div class="tracking-info-card">
                <h6><i class="fas fa-map-marker-alt me-2 text-primary"></i>Delivery Address</h6>
                <p><?= e($order['wilaya_name']) ?></p>
                <p><?= e($order['address']) ?></p>
              </div>
            </div>
          </div>

          <!-- Items -->
          <div class="tracking-items px-4 pb-3">
            <h6 class="font-heading fw-700 mb-3">
              <i class="fas fa-box me-2 text-primary"></i>Items Ordered
            </h6>
            <?php foreach ($items as $item): ?>
              <div class="tracking-item">
                <span><?= e($item['name']) ?></span>
                <span>×<?= (int)$item['quantity'] ?></span>
                <span><?= formatPrice((float)$item['price'] * (int)$item['quantity']) ?></span>
              </div>
            <?php endforeach; ?>
            <div class="tracking-item">
              <span>Delivery — <?= e($order['wilaya_name']) ?></span>
              <span></span>
              <span><?= formatPrice((float)$order['delivery_price']) ?></span>
            </div>
            <div class="tracking-item fw-700" style="font-size:15px; border-top:2px solid var(--border); padding-top:.75rem; margin-top:.25rem">
              <span>Total</span>
              <span></span>
              <span class="text-primary"><?= formatPrice((float)$order['total_price']) ?></span>
            </div>
          </div>

          <!-- Footer -->
          <div class="tracking-footer">
            <small class="text-muted-c">
              <i class="fas fa-clock me-1"></i>
              Order placed on <?= date('F j, Y \a\t g:i A', strtotime($order['created_at'])) ?>
            </small>
          </div>
        </div>
      <?php endif; ?>

      <!-- Guest info -->
      <?php if (!isLoggedIn() && !$order): ?>
        <div class="alert alert-info mt-4 text-center">
          <i class="fas fa-info-circle me-2"></i>
          Have an account? <a href="<?= SITE_URL ?>/pages/login.php">Login</a> to view all your orders at once.
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
.tracking-search-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 1.5rem;
}
.tracking-result {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  overflow: hidden;
}
.tracking-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  padding: 1.2rem 1.5rem;
  background: var(--bg);
  border-bottom: 1px solid var(--border);
}
.tracking-label { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: var(--text-muted); font-weight: 700; }
.tracking-number { font-family: var(--font-heading); font-size: 1.3rem; font-weight: 800; color: var(--primary); margin: 0; }
.tracking-steps-wrap { padding: 2rem 1.5rem 1rem; }
.tracking-info-card {
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  padding: 1rem;
}
.tracking-info-card h6 { font-size: 13px; font-weight: 700; margin-bottom: .6rem; }
.tracking-info-card p  { font-size: 13.5px; color: var(--text-muted); margin: 0 0 .25rem; }
.tracking-items { border-top: 1px solid var(--border); padding-top: 1rem; }
.tracking-item {
  display: grid;
  grid-template-columns: 1fr auto auto;
  gap: 1rem;
  align-items: center;
  padding: .5rem 0;
  font-size: 13.5px;
  border-bottom: 1px dashed var(--border);
}
.tracking-item:last-child { border-bottom: none; }
.tracking-footer {
  padding: .85rem 1.5rem;
  background: var(--bg);
  border-top: 1px solid var(--border);
  text-align: center;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
