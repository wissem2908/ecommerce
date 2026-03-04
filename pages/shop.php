<?php
// pages/shop.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Shop — ' . SITE_NAME;
$extraCss  = ['shop.css'];
$extraJs   = ['shop.js'];

$pdo = getPDO();

// Filters
$search   = sanitize($_GET['q']       ?? '');
$catSlug  = sanitize($_GET['category'] ?? '');
$sort     = sanitize($_GET['sort']     ?? 'newest');
$minPrice = (float)($_GET['min_price'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 200000);
$page     = max(1, (int)($_GET['page'] ?? 1));
$featured = isset($_GET['featured']);
$perPage  = ITEMS_PER_PAGE;
$offset   = ($page - 1) * $perPage;

// Category
$activeCat = null;
if ($catSlug) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$catSlug]);
    $activeCat = $stmt->fetch();
    if ($activeCat) $pageTitle = e($activeCat['name']) . ' — ' . SITE_NAME;
}

// Build WHERE
$conditions = ["p.stock > 0"];
$params     = [];

if ($catSlug && $activeCat) {
    $conditions[] = "c.slug = ?";
    $params[]     = $catSlug;
}
if ($search) {
    $conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $params[]     = "%$search%";
    $params[]     = "%$search%";
}
if ($featured)  { $conditions[] = "p.is_featured = 1"; }
if ($minPrice > 0) { $conditions[] = "ROUND(p.price*(1-p.discount/100),2) >= ?"; $params[] = $minPrice; }
if ($maxPrice > 0 && $maxPrice < 200000) { $conditions[] = "ROUND(p.price*(1-p.discount/100),2) <= ?"; $params[] = $maxPrice; }

$where = implode(' AND ', $conditions);

// Sort
$orderBy = match($sort) {
    'price_asc'  => 'final_price ASC',
    'price_desc' => 'final_price DESC',
    'discount'   => 'p.discount DESC',
    'popular'    => 'review_count DESC',
    default      => 'p.created_at DESC',
};

// Count
$countSql  = "SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE $where";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total     = (int)$countStmt->fetchColumn();
$totalPages = (int)ceil($total / $perPage);

// Products
$sql = "
    SELECT p.*,
           c.name AS cat_name, c.slug AS cat_slug,
           COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
           ROUND(p.price*(1-p.discount/100),2) AS final_price,
           (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id) AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
    WHERE $where
    ORDER BY $orderBy
    LIMIT $perPage OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// All categories for sidebar
$categories = $pdo->query("SELECT c.*, COUNT(p.id) AS cnt FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id ORDER BY c.name")->fetchAll();

// Price range
$priceRange = $pdo->query("SELECT MIN(ROUND(price*(1-discount/100),2)) AS mn, MAX(ROUND(price*(1-discount/100),2)) AS mx FROM products WHERE stock>0")->fetch();

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Page Header -->
<div class="page-header">
  <div class="container">
    <h1><?= $activeCat ? e($activeCat['name']) : ($search ? 'Search: "' . e($search) . '"' : 'All Products') ?></h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Shop</li>
        <?php if ($activeCat): ?>
          <li class="breadcrumb-item active"><?= e($activeCat['name']) ?></li>
        <?php endif; ?>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-4">
  <div class="row g-4">

    <!-- ── Sidebar ─────────────────────────────────────────────────────────── -->
    <div class="col-lg-3">
      <div class="shop-sidebar" id="shopSidebar">

        <!-- Mobile close -->
        <div class="sidebar-header d-lg-none">
          <h5 class="mb-0">Filters</h5>
          <button class="btn-icon" id="closeSidebar"><i class="fas fa-times"></i></button>
        </div>

        <!-- Search -->
        <div class="sidebar-section">
          <h6 class="sidebar-title">Search</h6>
          <form action="" method="GET">
            <div class="input-group-icon">
              <span class="icon"><i class="fas fa-search"></i></span>
              <input type="text" name="q" class="form-control" placeholder="Product name…"
                     value="<?= e($search) ?>">
            </div>
          </form>
        </div>

        <!-- Categories -->
        <div class="sidebar-section">
          <h6 class="sidebar-title">Categories</h6>
          <ul class="sidebar-cats">
            <li>
              <a href="<?= SITE_URL ?>/pages/shop.php" class="<?= !$catSlug ? 'active' : '' ?>">
                <i class="fas fa-border-all me-2"></i> All Categories
                <span><?= $pdo->query("SELECT COUNT(*) FROM products WHERE stock>0")->fetchColumn() ?></span>
              </a>
            </li>
            <?php foreach ($categories as $cat): ?>
              <li>
                <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($cat['slug']) ?>"
                   class="<?= $catSlug === $cat['slug'] ? 'active' : '' ?>">
                  <?= e($cat['name']) ?>
                  <span><?= $cat['cnt'] ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <!-- Price range -->
        <div class="sidebar-section">
          <h6 class="sidebar-title">Price Range</h6>
          <div class="price-range-wrap">
            <div class="price-inputs">
              <input type="number" id="priceMin" class="form-control" placeholder="Min"
                     value="<?= $minPrice ?: '' ?>" min="0">
              <span>–</span>
              <input type="number" id="priceMax" class="form-control" placeholder="Max"
                     value="<?= $maxPrice < 200000 ? $maxPrice : '' ?>" min="0">
            </div>
            <button class="btn btn-primary btn-sm w-100 mt-2" id="applyPriceFilter">
              Apply
            </button>
          </div>
          <div class="price-hint mt-1">
            Range: <?= formatPrice((float)$priceRange['mn']) ?> – <?= formatPrice((float)$priceRange['mx']) ?>
          </div>
        </div>

        <!-- Featured -->
        <div class="sidebar-section">
          <a href="<?= SITE_URL ?>/pages/shop.php?featured=1"
             class="btn btn-sm w-100 <?= $featured ? 'btn-primary' : 'btn-outline-primary' ?>">
            <i class="fas fa-star me-1"></i> Featured Only
          </a>
        </div>
      </div>
    </div>

    <!-- ── Products ────────────────────────────────────────────────────────── -->
    <div class="col-lg-9">

      <!-- Toolbar -->
      <div class="shop-toolbar mb-3">
        <div class="d-flex align-items-center gap-2">
          <button class="btn btn-outline-secondary btn-sm d-lg-none" id="openSidebar">
            <i class="fas fa-filter me-1"></i> Filters
          </button>
          <p class="mb-0 text-muted-c" style="font-size:13px">
            Showing <strong><?= count($products) ?></strong> of <strong><?= $total ?></strong> products
          </p>
        </div>
        <div class="d-flex align-items-center gap-2">
          <!-- View mode -->
          <div class="view-btns">
            <button class="view-btn active" data-view="grid" title="Grid view">
              <i class="fas fa-th"></i>
            </button>
            <button class="view-btn" data-view="list" title="List view">
              <i class="fas fa-list"></i>
            </button>
          </div>
          <!-- Sort -->
          <select class="form-select form-select-sm" id="sortSelect" style="width:160px">
            <option value="newest"     <?= $sort==='newest'     ?'selected':'' ?>>Newest</option>
            <option value="price_asc"  <?= $sort==='price_asc'  ?'selected':'' ?>>Price: Low–High</option>
            <option value="price_desc" <?= $sort==='price_desc' ?'selected':'' ?>>Price: High–Low</option>
            <option value="discount"   <?= $sort==='discount'   ?'selected':'' ?>>Best Discount</option>
            <option value="popular"    <?= $sort==='popular'    ?'selected':'' ?>>Most Popular</option>
          </select>
        </div>
      </div>

      <!-- Active filters -->
      <?php if ($search || $catSlug || $featured || $minPrice || $maxPrice < 200000): ?>
        <div class="active-filters mb-3">
          <span class="filter-label">Active filters:</span>
          <?php if ($search): ?>
            <span class="filter-tag">
              Search: "<?= e($search) ?>"
              <a href="?<?= http_build_query(array_diff_key($_GET, ['q'=>1])) ?>"><i class="fas fa-times"></i></a>
            </span>
          <?php endif; ?>
          <?php if ($catSlug): ?>
            <span class="filter-tag">
              <?= e($activeCat['name'] ?? $catSlug) ?>
              <a href="?<?= http_build_query(array_diff_key($_GET, ['category'=>1])) ?>"><i class="fas fa-times"></i></a>
            </span>
          <?php endif; ?>
          <?php if ($featured): ?>
            <span class="filter-tag">
              Featured
              <a href="?<?= http_build_query(array_diff_key($_GET, ['featured'=>1])) ?>"><i class="fas fa-times"></i></a>
            </span>
          <?php endif; ?>
          <a href="<?= SITE_URL ?>/pages/shop.php" class="filter-clear">Clear all</a>
        </div>
      <?php endif; ?>

      <!-- Products grid -->
      <div class="row g-3" id="productsGrid">
        <?php if (empty($products)): ?>
          <div class="col-12">
            <div class="empty-state">
              <div class="empty-icon"><i class="fas fa-search"></i></div>
              <h4>No products found</h4>
              <p>Try adjusting your filters or search terms.</p>
              <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-primary">Browse All Products</a>
            </div>
          </div>
        <?php else: ?>
          <?php foreach ($products as $p):
            $finalPrice = (float)$p['final_price'];
            $hasDisc    = $p['discount'] > 0;
            $stars      = round((float)($p['avg_rating'] ?? 0));
          ?>
            <div class="col-6 col-md-4 product-col" data-aos="fade-up">
              <?php include __DIR__ . '/../includes/product_card.php'; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Pagination -->
      <?php if ($totalPages > 1): ?>
        <nav aria-label="Products pagination" class="mt-4">
          <ul class="pagination justify-content-center">
            <?php if ($page > 1): ?>
              <li class="page-item">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$page-1])) ?>">
                  <i class="fas fa-chevron-left"></i>
                </a>
              </li>
            <?php endif; ?>

            <?php
            $start = max(1, $page-2);
            $end   = min($totalPages, $page+2);
            for ($i = $start; $i <= $end; $i++):
            ?>
              <li class="page-item <?= $i===$page?'active':'' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$i])) ?>">
                  <?= $i ?>
                </a>
              </li>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
              <li class="page-item">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$page+1])) ?>">
                  <i class="fas fa-chevron-right"></i>
                </a>
              </li>
            <?php endif; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Sidebar overlay (mobile) -->
<div id="sidebarOverlay" class="drawer-overlay"></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
