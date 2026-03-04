<?php
// pages/wishlist.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Wishlist — ' . SITE_NAME;

$pdo = getPDO();

if (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
               COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
               ROUND(p.price*(1-p.discount/100),2) AS final_price,
               (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id) AS review_count
        FROM wishlist w
        JOIN products p ON p.id=w.product_id
        LEFT JOIN categories c ON c.id=p.category_id
        LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
        WHERE w.user_id=?
        ORDER BY w.added_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $wishItems = $stmt->fetchAll();
} else {
    $wishItems = [];
    $guestIds  = array_column($_SESSION['wishlist'] ?? [], 'product_id');
    if (!empty($guestIds)) {
        $placeholders = implode(',', array_fill(0, count($guestIds), '?'));
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
                   COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
                   ROUND(p.price*(1-p.discount/100),2) AS final_price,
                   (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.id) AS avg_rating,
                   (SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id) AS review_count
            FROM products p
            LEFT JOIN categories c ON c.id=p.category_id
            LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
            WHERE p.id IN ($placeholders)
        ");
        $stmt->execute($guestIds);
        $wishItems = $stmt->fetchAll();
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="fas fa-heart me-2"></i>My Wishlist</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Wishlist</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-4">

  <?php if (empty($wishItems)): ?>
    <div class="empty-state">
      <div class="empty-icon"><i class="fas fa-heart"></i></div>
      <h4>Your wishlist is empty</h4>
      <p>Save products you love to buy them later.</p>
      <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-primary btn-lg">
        <i class="fas fa-store me-2"></i> Browse Products
      </a>
    </div>
  <?php else: ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <p class="text-muted-c mb-0"><?= count($wishItems) ?> saved item<?= count($wishItems)>1?'s':'' ?></p>
      <button class="btn btn-sm btn-outline-danger" id="clearWishlistBtn">
        <i class="fas fa-trash me-1"></i> Clear All
      </button>
    </div>

    <div class="row g-3" id="wishlistGrid">
      <?php foreach ($wishItems as $p):
        $finalPrice = (float)$p['final_price'];
        $hasDisc    = $p['discount'] > 0;
        $stars      = round((float)($p['avg_rating'] ?? 0));
      ?>
        <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" id="wish-item-<?= (int)$p['id'] ?>">
          <?php include __DIR__ . '/../includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="mt-4 text-center">
      <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-outline-primary">
        <i class="fas fa-plus me-1"></i> Add More Products
      </a>
    </div>
  <?php endif; ?>

  <?php if (!isLoggedIn()): ?>
    <div class="alert alert-info mt-4">
      <i class="fas fa-info-circle me-2"></i>
      <a href="<?= SITE_URL ?>/pages/login.php">Login</a> to save your wishlist permanently across devices.
    </div>
  <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const siteUrl = document.querySelector('meta[name="site-url"]')?.content || '';
  const csrf    = document.querySelector('meta[name="csrf-token"]')?.content || '';

  // Remove individual item from wishlist removes card
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-wishlist]');
    if (!btn) return;
    const pid = btn.dataset.wishlist;
    setTimeout(() => {
      $.post(`${siteUrl}/ajax/wishlist/check.php`, { product_id: pid }, data => {
        if (data.success && !data.in_wishlist) {
          const card = document.getElementById(`wish-item-${pid}`);
          if (card) {
            card.style.transition = 'all .35s';
            card.style.opacity    = '0';
            card.style.transform  = 'scale(.9)';
            setTimeout(() => {
              card.remove();
              const grid = document.getElementById('wishlistGrid');
              if (grid && !grid.querySelector('.col-6')) location.reload();
            }, 380);
          }
        }
      }, 'json');
    }, 300);
  });

  // Clear all
  document.getElementById('clearWishlistBtn')?.addEventListener('click', () => {
    Swal.fire({
      title:            'Clear wishlist?',
      text:             'All saved items will be removed.',
      icon:             'warning',
      showCancelButton: true,
      confirmButtonText:'Clear',
      confirmButtonColor:'#EF4444',
    }).then(result => {
      if (!result.isConfirmed) return;
      if (<?= isLoggedIn() ? 'true' : 'false' ?>) {
        $.post(`${siteUrl}/ajax/wishlist/clear.php`, { csrf_token: csrf }, data => {
          if (data.success) location.reload();
        }, 'json');
      } else {
        sessionStorage.removeItem('wishlist');
        location.reload();
      }
    });
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
