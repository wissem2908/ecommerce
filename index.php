<?php
// index.php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'ShopDZ — Algeria\'s Online Store';
$extraCss  = ['home.css'];
$extraJs   = ['home.js'];

$pdo = getPDO();

// Featured products
$featured = $pdo->query("
    SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
           COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
           ROUND(p.price * (1 - p.discount/100), 2) AS final_price,
           (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id = p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
    WHERE p.is_featured = 1 AND p.stock > 0
    LIMIT 8
")->fetchAll();

// Categories with product count
$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY product_count DESC
")->fetchAll();

// New arrivals
$newArrivals = $pdo->query("
    SELECT p.*, COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
           ROUND(p.price * (1 - p.discount/100), 2) AS final_price
    FROM products p
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_primary = 1
    WHERE p.stock > 0
    ORDER BY p.created_at DESC
    LIMIT 4
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- ── Hero ──────────────────────────────────────────────────────────────── -->
<section class="hero-section">
  <div class="hero-bg"></div>
  <div class="container hero-content">
    <div class="row align-items-center min-vh-hero">
      <div class="col-lg-6" data-aos="fade-right">
        <span class="hero-tag">🔥 New Collection 2025</span>
        <h1 class="hero-title">
          Shop Everything<br>
          <span class="hero-accent">Delivered Everywhere</span>
        </h1>
        <p class="hero-subtitle">
          Discover thousands of products with fast delivery to all 58 wilayas across Algeria. Quality guaranteed.
        </p>
        <div class="hero-actions">
          <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-cta btn-lg px-4">
            <i class="fas fa-shopping-bag"></i> Shop Now
          </a>
          <a href="<?= SITE_URL ?>/pages/shop.php?featured=1" class="btn btn-outline-light btn-lg px-4">
            <i class="fas fa-star"></i> Featured
          </a>
        </div>
        <div class="hero-stats mt-4">
          <div class="hero-stat"><strong>500+</strong><span>Products</span></div>
          <div class="hero-stat-div"></div>
          <div class="hero-stat"><strong>58</strong><span>Wilayas</span></div>
          <div class="hero-stat-div"></div>
          <div class="hero-stat"><strong>10k+</strong><span>Happy Customers</span></div>
        </div>
      </div>
      <div class="col-lg-6 d-none d-lg-flex justify-content-center" data-aos="fade-left" data-aos-delay="150">
        <div class="hero-illustration">
          <div class="hero-circle hero-circle-1"></div>
          <div class="hero-circle hero-circle-2"></div>
          <div class="hero-float-card hero-float-card-1">
            <i class="fas fa-check-circle text-success"></i>
            <span>Order Confirmed!</span>
          </div>
          <div class="hero-float-card hero-float-card-2">
            <i class="fas fa-truck text-primary"></i>
            <span>Fast Delivery</span>
          </div>
          <img src="<?= SITE_URL ?>/assets/images/hero-product.png"
               alt="Featured product" class="hero-product-img"
               onerror="this.src='<?= SITE_URL ?>/assets/images/placeholder.jpg'">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ── Features strip ────────────────────────────────────────────────────── -->
<section class="features-strip">
  <div class="container">
    <div class="row g-3">
      <?php
      $features = [
        ['fas fa-truck',        'Fast Delivery',    'To all 58 Algerian wilayas'],
        ['fas fa-shield-alt',   'Secure Shopping',  '100% safe transactions'],
        ['fas fa-undo',         'Easy Returns',     '7-day return policy'],
        ['fas fa-headset',      '24/7 Support',     'We\'re always here to help'],
      ];
      foreach ($features as $i => [$icon, $title, $desc]):
      ?>
        <div class="col-6 col-lg-3" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
          <div class="feature-card">
            <div class="feature-icon"><i class="<?= $icon ?>"></i></div>
            <div>
              <h6><?= $title ?></h6>
              <p><?= $desc ?></p>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Categories ─────────────────────────────────────────────────────────── -->
<section class="section-pad">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4" data-aos="fade-up">
      <div>
        <h2 class="section-title">Shop by Category</h2>
        <div class="section-divider"></div>
      </div>
      <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-outline-primary btn-sm">
        View All <i class="fas fa-arrow-right ms-1"></i>
      </a>
    </div>
    <div class="row g-3">
      <?php foreach (array_slice($categories, 0, 6) as $i => $cat): ?>
        <div class="col-6 col-md-4 col-lg-2" data-aos="zoom-in" data-aos-delay="<?= $i * 60 ?>">
          <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($cat['slug']) ?>" class="category-card">
            <div class="category-icon">
              <?php
              $catIcons = [
                'electronics' => 'fas fa-laptop',
                'clothing'    => 'fas fa-tshirt',
                'home-garden' => 'fas fa-home',
                'sports'      => 'fas fa-dumbbell',
                'books'       => 'fas fa-book',
                'beauty'      => 'fas fa-spa',
              ];
              ?>
              <i class="<?= $catIcons[$cat['slug']] ?? 'fas fa-tag' ?>"></i>
            </div>
            <h6><?= e($cat['name']) ?></h6>
            <span><?= $cat['product_count'] ?> items</span>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Featured Products ───────────────────────────────────────────────────── -->
<section class="section-pad bg-light-section">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end mb-4" data-aos="fade-up">
      <div>
        <h2 class="section-title">Featured Products</h2>
        <div class="section-divider"></div>
        <p class="section-subtitle mb-0">Handpicked top picks just for you</p>
      </div>
      <a href="<?= SITE_URL ?>/pages/shop.php?featured=1" class="btn btn-outline-primary btn-sm">
        See All <i class="fas fa-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-3 g-md-4" id="featuredGrid">
      <?php foreach ($featured as $i => $p):
        $finalPrice = (float)$p['final_price'];
        $hasDisc    = $p['discount'] > 0;
        $stars      = round((float)($p['avg_rating'] ?? 0));
      ?>
        <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="<?= ($i % 4) * 70 ?>">
          <?php include __DIR__ . '/includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Promo Banner ────────────────────────────────────────────────────────── -->
<section class="promo-section">
  <div class="container">
    <div class="promo-banner" data-aos="zoom-in">
      <div class="promo-content">
        <span class="promo-tag">Limited Time Offer</span>
        <h2>Get <span>15% OFF</span> on Electronics</h2>
        <p>Use code <strong>TECH15</strong> at checkout. Valid for all electronics category.</p>
        <a href="<?= SITE_URL ?>/pages/shop.php?category=electronics" class="btn btn-cta btn-lg mt-2">
          <i class="fas fa-bolt"></i> Shop Electronics
        </a>
      </div>
      <div class="promo-decoration">
        <i class="fas fa-laptop promo-icon"></i>
      </div>
    </div>
  </div>
</section>

<!-- ── New Arrivals ────────────────────────────────────────────────────────── -->
<section class="section-pad">
  <div class="container">
    <div data-aos="fade-up">
      <h2 class="section-title">New Arrivals</h2>
      <div class="section-divider"></div>
    </div>
    <div class="row g-3 mt-1">
      <?php foreach ($newArrivals as $i => $p):
        $finalPrice = (float)$p['final_price'];
        $hasDisc    = $p['discount'] > 0;
        $stars      = 5;
      ?>
        <div class="col-6 col-md-3" data-aos="fade-up" data-aos-delay="<?= $i * 80 ?>">
          <?php include __DIR__ . '/includes/product_card.php'; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Recently Viewed ─────────────────────────────────────────────────────── -->
<section class="section-pad bg-light-section" id="recentlyViewedSection" style="display:none">
  <div class="container">
    <h2 class="section-title" data-aos="fade-up">Recently Viewed</h2>
    <div class="section-divider" data-aos="fade-up"></div>
    <div id="recentlyViewedGrid" class="row g-3 mt-1"></div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
