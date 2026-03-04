<?php
// pages/product.php
require_once __DIR__ . '/../config/config.php';
$extraCss = ['product.css'];
$extraJs  = ['product.js'];

$pdo  = getPDO();
$slug = sanitize($_GET['slug'] ?? '');

if (!$slug) { header('Location: ' . SITE_URL . '/pages/shop.php'); exit; }

// Fetch product
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
           ROUND(p.price*(1-p.discount/100),2) AS final_price
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE p.slug = ?
");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) { http_response_code(404); echo '404 Not Found'; exit; }

// Track recently viewed
if (session_status() === PHP_SESSION_ACTIVE) {
    $rv    = $_SESSION['recently_viewed'] ?? [];
    $rv    = array_filter($rv, fn($id) => $id !== (int)$product['id']);
    array_unshift($rv, (int)$product['id']);
    $_SESSION['recently_viewed'] = array_slice($rv, 0, 8);
}

// Images
$imgStmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order");
$imgStmt->execute([$product['id']]);
$images  = $imgStmt->fetchAll();
if (empty($images)) {
    $images = [['image_path'=>'assets/images/placeholder.jpg','is_primary'=>1]];
}

// Variants (grouped)
$varStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id=? ORDER BY name, value");
$varStmt->execute([$product['id']]);
$variants = [];
foreach ($varStmt->fetchAll() as $v) {
    $variants[$v['name']][] = $v;
}

// Reviews
$revStmt = $pdo->prepare("
    SELECT r.*, u.name AS user_name
    FROM reviews r
    LEFT JOIN users u ON u.id = r.user_id
    WHERE r.product_id = ?
    ORDER BY r.created_at DESC
    LIMIT 10
");
$revStmt->execute([$product['id']]);
$reviews  = $revStmt->fetchAll();
$avgRating = count($reviews) ? array_sum(array_column($reviews,'rating')) / count($reviews) : 0;

// Related products
$relStmt = $pdo->prepare("
    SELECT p.*, COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
           ROUND(p.price*(1-p.discount/100),2) AS final_price
    FROM products p
    LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
    WHERE p.category_id=? AND p.id!=? AND p.stock>0
    ORDER BY RAND() LIMIT 4
");
$relStmt->execute([$product['category_id'], $product['id']]);
$related = $relStmt->fetchAll();

// Wishlist check
$inWishlist = false;
if (isLoggedIn()) {
    $wStmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $wStmt->execute([$_SESSION['user_id'], $product['id']]);
    $inWishlist = (bool)$wStmt->fetch();
} else {
    $inWishlist = in_array($product['id'], array_column($_SESSION['wishlist'] ?? [], 'product_id'));
}

$pageTitle   = e($product['name']) . ' — ' . SITE_NAME;
$finalPrice  = (float)$product['final_price'];
$hasDisc     = $product['discount'] > 0;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" data-product-id="<?= (int)$product['id'] ?>">

  <!-- Breadcrumb -->
  <nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/pages/shop.php">Shop</a></li>
      <?php if ($product['cat_name']): ?>
        <li class="breadcrumb-item">
          <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($product['cat_slug']) ?>">
            <?= e($product['cat_name']) ?>
          </a>
        </li>
      <?php endif; ?>
      <li class="breadcrumb-item active"><?= e($product['name']) ?></li>
    </ol>
  </nav>

  <div class="row g-4 g-lg-5">

    <!-- ── Images ─────────────────────────────────────────────────────────── -->
    <div class="col-lg-6" data-aos="fade-right">
      <div class="gallery-main" id="galleryMain">
        <img src="<?= SITE_URL ?>/<?= e($images[0]['image_path']) ?>"
             alt="<?= e($product['name']) ?>"
             id="mainProductImage"
             onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.jpg'">
      </div>
      <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs" id="galleryThumbs">
          <?php foreach ($images as $i => $img): ?>
            <div class="gallery-thumb <?= $i===0?'active':'' ?>"
                 data-src="<?= SITE_URL ?>/<?= e($img['image_path']) ?>">
              <img src="<?= SITE_URL ?>/<?= e($img['image_path']) ?>"
                   alt="Thumbnail <?= $i+1 ?>"
                   loading="lazy"
                   onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.jpg'">
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- ── Info ───────────────────────────────────────────────────────────── -->
    <div class="col-lg-6" data-aos="fade-left">

      <?php if ($product['cat_name']): ?>
        <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($product['cat_slug']) ?>"
           class="product-detail-cat"><?= e($product['cat_name']) ?></a>
      <?php endif; ?>

      <h1 class="product-detail-title mt-1"><?= e($product['name']) ?></h1>

      <!-- Rating -->
      <?php if ($avgRating > 0): ?>
        <div class="d-flex align-items-center gap-2 mb-3">
          <div class="stars-display">
            <?php for ($s=1;$s<=5;$s++): ?>
              <i class="fas fa-star <?= $s<=$avgRating?'filled':'' ?>"></i>
            <?php endfor; ?>
          </div>
          <span style="font-size:13px;color:var(--text-muted)">
            <?= number_format($avgRating,1) ?> (<?= count($reviews) ?> reviews)
          </span>
        </div>
      <?php endif; ?>

      <!-- Price -->
      <div class="product-detail-price mb-3">
        <span class="price-big"><?= formatPrice($finalPrice) ?></span>
        <?php if ($hasDisc): ?>
          <span class="price-orig"><?= formatPrice((float)$product['price']) ?></span>
          <span class="price-save-badge">-<?= (int)$product['discount'] ?>% OFF</span>
        <?php endif; ?>
      </div>

      <!-- Stock -->
      <div class="stock-status mb-3 <?= $product['stock']<=0?'out-of-stock':($product['stock']<=5?'low-stock':'in-stock') ?>">
        <i class="fas fa-<?= $product['stock']<=0?'times-circle':($product['stock']<=5?'exclamation-circle':'check-circle') ?>"></i>
        <?php if ($product['stock'] <= 0): ?>
          Out of Stock
        <?php elseif ($product['stock'] <= 5): ?>
          Only <?= (int)$product['stock'] ?> left in stock!
        <?php else: ?>
          In Stock (<?= (int)$product['stock'] ?> available)
        <?php endif; ?>
      </div>

      <!-- Description -->
      <p class="product-detail-desc mb-4"><?= e($product['description']) ?></p>

      <!-- Variants -->
      <?php foreach ($variants as $varName => $varOptions): ?>
        <div class="variant-group mb-3">
          <label class="group-label">
            <?= e($varName) ?>:
            <span class="selected-variant-label text-primary ms-1" id="selected_<?= slugify($varName) ?>">
              — Select —
            </span>
          </label>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($varOptions as $opt): ?>
              <button type="button"
                      class="variant-btn <?= strtolower($varName)==='color'?'color-btn':'' ?>"
                      data-variant-id="<?= (int)$opt['id'] ?>"
                      data-variant-name="<?= e($varName) ?>"
                      data-variant-value="<?= e($opt['value']) ?>"
                      data-price-mod="<?= (float)$opt['price_mod'] ?>"
                      data-stock="<?= (int)$opt['stock'] ?>"
                      <?php if (strtolower($varName)==='color'): ?>
                        style="background:<?= e($opt['value']) ?>;border-color:<?= e($opt['value']) ?>"
                        title="<?= e($opt['value']) ?>"
                      <?php endif; ?>>
                <?php if (strtolower($varName)!=='color'): ?>
                  <?= e($opt['value']) ?>
                <?php endif; ?>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>

      <!-- Quantity -->
      <?php if ($product['stock'] > 0): ?>
        <div class="d-flex align-items-center gap-3 mb-4">
          <label class="form-label mb-0" style="flex-shrink:0">Quantity:</label>
          <div class="qty-control">
            <button type="button" class="qty-btn" data-dir="down"><i class="fas fa-minus"></i></button>
            <input type="number" id="productQty" value="1" min="1" max="<?= (int)$product['stock'] ?>">
            <button type="button" class="qty-btn" data-dir="up"><i class="fas fa-plus"></i></button>
          </div>
        </div>

        <!-- CTA buttons -->
        <div class="product-cta-btns">
          <button class="btn btn-primary btn-lg flex-fill"
                  id="addToCartBtn"
                  data-add-cart="<?= (int)$product['id'] ?>"
                  data-qty="1">
            <i class="fas fa-cart-plus"></i> Add to Cart
          </button>
          <a href="<?= SITE_URL ?>/pages/checkout.php?buy_now=<?= (int)$product['id'] ?>"
             class="btn btn-cta btn-lg flex-fill" id="buyNowBtn">
            <i class="fas fa-bolt"></i> Buy Now
          </a>
        </div>
      <?php else: ?>
        <button class="btn btn-secondary btn-lg w-100" disabled>
          <i class="fas fa-times-circle me-2"></i>Out of Stock
        </button>
      <?php endif; ?>

      <!-- Wishlist + Share -->
      <div class="d-flex gap-2 mt-3">
        <button class="btn btn-outline-<?= $inWishlist?'danger':'secondary' ?> flex-fill"
                data-wishlist="<?= (int)$product['id'] ?>" id="wishlistBtn">
          <i class="<?= $inWishlist?'fas':'far' ?> fa-heart me-1"></i>
          <?= $inWishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>
        </button>
        <button class="btn btn-outline-secondary px-3" id="shareBtn" title="Share">
          <i class="fas fa-share-alt"></i>
        </button>
      </div>

      <!-- Meta info -->
      <div class="product-meta mt-4">
        <div class="meta-row">
          <span class="meta-label"><i class="fas fa-tag me-2"></i>Category:</span>
          <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($product['cat_slug']) ?>">
            <?= e($product['cat_name'] ?? 'Uncategorized') ?>
          </a>
        </div>
        <div class="meta-row">
          <span class="meta-label"><i class="fas fa-truck me-2"></i>Delivery:</span>
          <span>Available to all 58 wilayas</span>
        </div>
        <div class="meta-row">
          <span class="meta-label"><i class="fas fa-undo me-2"></i>Returns:</span>
          <span>7-day return policy</span>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Tabs ───────────────────────────────────────────────────────────────── -->
  <div class="mt-5" data-aos="fade-up">
    <ul class="nav nav-tabs" id="productTabs">
      <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#descTab">Description</button>
      </li>
      <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#reviewsTab">
          Reviews (<?= count($reviews) ?>)
        </button>
      </li>
    </ul>

    <div class="tab-content pt-3">
      <!-- Description -->
      <div class="tab-pane fade show active" id="descTab">
        <div class="product-description">
          <p><?= nl2br(e($product['description'])) ?></p>
        </div>
      </div>

      <!-- Reviews -->
      <div class="tab-pane fade" id="reviewsTab">

        <?php if ($avgRating > 0): ?>
          <div class="review-summary mb-4">
            <div class="review-avg">
              <span class="avg-number"><?= number_format($avgRating,1) ?></span>
              <div>
                <div class="stars-display mb-1">
                  <?php for ($s=1;$s<=5;$s++): ?>
                    <i class="fas fa-star <?= $s<=$avgRating?'filled':'' ?>"></i>
                  <?php endfor; ?>
                </div>
                <small style="color:var(--text-muted)"><?= count($reviews) ?> reviews</small>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Review list -->
        <?php foreach ($reviews as $rev): ?>
          <div class="review-card">
            <div class="review-header">
              <div class="reviewer-avatar"><?= strtoupper(substr($rev['author_name'],0,1)) ?></div>
              <div>
                <strong><?= e($rev['author_name']) ?></strong>
                <div class="stars-display" style="font-size:12px">
                  <?php for ($s=1;$s<=5;$s++): ?>
                    <i class="fas fa-star <?= $s<=(int)$rev['rating']?'filled':'' ?>"></i>
                  <?php endfor; ?>
                </div>
              </div>
              <span class="ms-auto review-date" style="font-size:12px;color:var(--text-muted)">
                <?= date('M j, Y', strtotime($rev['created_at'])) ?>
              </span>
            </div>
            <?php if ($rev['comment']): ?>
              <p class="review-comment"><?= e($rev['comment']) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

        <!-- Review form -->
        <?php if (isLoggedIn()): ?>
          <div class="review-form-wrap mt-4">
            <h5 style="font-family:var(--font-heading);font-weight:700">Write a Review</h5>
            <form id="reviewForm" class="mt-3">
              <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
              <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">

              <div class="mb-3">
                <label class="form-label">Rating *</label>
                <div class="rating-input d-flex flex-row-reverse justify-content-end gap-1">
                  <?php for ($s=5;$s>=1;$s--): ?>
                    <input type="radio" name="rating" id="star<?=$s?>" value="<?=$s?>" class="d-none">
                    <label for="star<?=$s?>"><i class="fas fa-star"></i></label>
                  <?php endfor; ?>
                </div>
              </div>

              <div class="mb-3">
                <label class="form-label">Comment</label>
                <textarea name="comment" class="form-control" rows="3"
                          placeholder="Share your experience…" maxlength="1000"></textarea>
              </div>

              <button type="submit" class="btn btn-primary">
                <i class="fas fa-paper-plane me-1"></i> Submit Review
              </button>
            </form>
          </div>
        <?php else: ?>
          <div class="alert alert-info mt-3">
            <i class="fas fa-info-circle me-2"></i>
            <a href="<?= SITE_URL ?>/pages/login.php">Login</a> to write a review.
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ── Related Products ────────────────────────────────────────────────────── -->
  <?php if (!empty($related)): ?>
    <section class="mt-6 pt-4" data-aos="fade-up">
      <h2 class="section-title">Related Products</h2>
      <div class="section-divider mb-4"></div>
      <div class="row g-3">
        <?php foreach ($related as $p):
          $finalPrice = (float)$p['final_price'];
          $hasDisc    = $p['discount'] > 0;
          $stars      = 4;
        ?>
          <div class="col-6 col-md-3" data-aos="fade-up">
            <?php include __DIR__ . '/../includes/product_card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

</div>

<!-- Hidden inputs for JS -->
<input type="hidden" id="productBasePrice" value="<?= (float)$product['price'] ?>">
<input type="hidden" id="productDiscount"  value="<?= (float)$product['discount'] ?>">
<input type="hidden" id="selectedVariantId" value="">

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
