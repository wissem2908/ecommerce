<?php
// includes/product_card.php
// Expected variables: $p (product array), $finalPrice, $hasDisc, $stars
$wishlist = [];
if (isLoggedIn()) {
    static $wlCache = null;
    if ($wlCache === null) {
        $stmt = getPDO()->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $wlCache = array_column($stmt->fetchAll(), 'product_id');
    }
    $wishlist = $wlCache;
} else {
    $wishlist = array_column($_SESSION['wishlist'] ?? [], 'product_id');
}
$inWishlist = in_array((int)$p['id'], array_map('intval', $wishlist));
?>
<div class="product-card h-100">
  <!-- Wish button -->
  <button class="btn-icon product-card__wish <?= $inWishlist ? 'active' : '' ?>"
          data-wishlist="<?= (int)$p['id'] ?>"
          aria-label="Toggle wishlist"
          title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>">
    <i class="<?= $inWishlist ? 'fas' : 'far' ?> fa-heart"></i>
  </button>

  <!-- Image -->
  <a href="<?= SITE_URL ?>/pages/product.php?slug=<?= e($p['slug']) ?>" class="product-card__image-wrap d-block">
    <?php if ($hasDisc): ?>
      <span class="product-card__badge badge-discount">-<?= (int)$p['discount'] ?>%</span>
    <?php elseif (!empty($p['is_featured'])): ?>
      <span class="product-card__badge badge-featured">Featured</span>
    <?php endif; ?>
    <img src="<?= SITE_URL ?>/<?= e($p['image']) ?>"
         alt="<?= e($p['name']) ?>"
         loading="lazy"
         onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.jpg'">
  </a>

  <!-- Quick actions overlay -->
  <div class="product-card__actions">
    <button class="btn btn-sm btn-primary" data-add-cart="<?= (int)$p['id'] ?>" title="Add to cart">
      <i class="fas fa-cart-plus"></i>
      <span class="d-none d-sm-inline">Add to Cart</span>
    </button>
    <a href="<?= SITE_URL ?>/pages/product.php?slug=<?= e($p['slug']) ?>"
       class="btn btn-sm btn-light" title="Quick view">
      <i class="fas fa-eye"></i>
    </a>
  </div>

  <!-- Body -->
  <div class="product-card__body">
    <?php if (!empty($p['cat_name'])): ?>
      <div class="product-card__category"><?= e($p['cat_name']) ?></div>
    <?php endif; ?>

    <a href="<?= SITE_URL ?>/pages/product.php?slug=<?= e($p['slug']) ?>" class="text-decoration-none">
      <h3 class="product-card__name"><?= e($p['name']) ?></h3>
    </a>

    <!-- Stars -->
    <?php if (!empty($p['avg_rating'])): ?>
      <div class="product-card__stars mb-1">
        <?php for ($s = 1; $s <= 5; $s++): ?>
          <i class="fa-star <?= $s <= round((float)$p['avg_rating']) ? 'fas' : 'far' ?>"></i>
        <?php endfor; ?>
        <span>(<?= (int)($p['review_count'] ?? 0) ?>)</span>
      </div>
    <?php endif; ?>

    <!-- Price -->
    <div class="product-card__price">
      <span class="price-current"><?= formatPrice($finalPrice) ?></span>
      <?php if ($hasDisc): ?>
        <span class="price-original"><?= formatPrice((float)$p['price']) ?></span>
        <span class="price-save">Save <?= (int)$p['discount'] ?>%</span>
      <?php endif; ?>
    </div>

    <!-- Stock indicator -->
    <?php if ((int)$p['stock'] <= 5): ?>
      <div class="mt-1" style="font-size:11px;color:var(--danger);font-weight:600">
        <i class="fas fa-exclamation-circle me-1"></i>Only <?= (int)$p['stock'] ?> left!
      </div>
    <?php endif; ?>
  </div>
</div>
