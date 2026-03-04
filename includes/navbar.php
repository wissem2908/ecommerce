<?php
// includes/navbar.php
$pdo        = getPDO();
$categories = $pdo->query("SELECT id, name, slug FROM categories ORDER BY name")->fetchAll();
$user       = currentUser();

// Determine active category
$activeCat = $_GET['category'] ?? '';
?>

<!-- Topbar -->
<div class="topbar d-none d-md-block">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <i class="fas fa-truck me-1"></i> Free delivery on orders over 5000 DZD
        <span class="topbar-divider">|</span>
        <i class="fas fa-phone me-1"></i> +213 XX XXX XXXX
      </div>
      <div>
        <?php if ($user): ?>
          Welcome, <strong><?= e($user['name']) ?></strong>!
          <span class="topbar-divider">|</span>
          <a href="<?= SITE_URL ?>/pages/order_tracking.php"><i class="fas fa-box me-1"></i>Track Order</a>
        <?php else: ?>
          <a href="<?= SITE_URL ?>/pages/login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a>
          <span class="topbar-divider">|</span>
          <a href="<?= SITE_URL ?>/pages/register.php">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Main Navbar -->
<nav class="main-nav">
  <div class="container">
    <div class="d-flex align-items-center gap-3">

      <!-- Mobile toggle -->
      <button id="drawerToggle" class="nav-toggle d-lg-none" aria-label="Menu">
        <i class="fas fa-bars"></i>
      </button>

      <!-- Logo -->
      <a href="<?= SITE_URL ?>/" class="nav-logo flex-shrink-0">
        <i class="fas fa-shopping-bag"></i> Shop<span>DZ</span>
      </a>

      <!-- Search -->
      <div class="nav-search-form flex-grow-1 d-none d-md-block" style="position:relative">
        <input type="text" id="navSearchInput" placeholder="Search products…" autocomplete="off">
        <button type="button" aria-label="Search"><i class="fas fa-search"></i></button>
        <div id="search-results-dropdown" style="display:none"></div>
      </div>

      <!-- Actions -->
      <div class="nav-actions ms-auto flex-shrink-0">

        <!-- Wishlist -->
        <a href="<?= SITE_URL ?>/pages/wishlist.php" class="nav-action-btn" title="Wishlist">
          <i class="fas fa-heart"></i>
          <span class="badge wishlist-count" style="<?= $wishCnt > 0 ? '' : 'display:none' ?>">
            <?= $wishCnt ?>
          </span>
        </a>

        <!-- Cart -->
        <a href="<?= SITE_URL ?>/pages/cart.php" class="nav-action-btn" title="Cart">
          <i class="fas fa-shopping-cart"></i>
          <span class="badge cart-count" style="<?= $cartCnt > 0 ? '' : 'display:none' ?>">
            <?= $cartCnt ?>
          </span>
        </a>

        <!-- User menu -->
        <?php if ($user): ?>
          <div class="user-dropdown dropdown">
            <button class="dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></span>
              <span class="d-none d-lg-inline"><?= e(explode(' ', $user['name'])[0]) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <a class="dropdown-item" href="<?= SITE_URL ?>/pages/account.php">
                  <i class="fas fa-user fa-fw"></i> My Account
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="<?= SITE_URL ?>/pages/account.php?tab=orders">
                  <i class="fas fa-box fa-fw"></i> My Orders
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="<?= SITE_URL ?>/pages/wishlist.php">
                  <i class="fas fa-heart fa-fw"></i> Wishlist
                </a>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item text-danger" href="<?= SITE_URL ?>/ajax/auth/logout.php">
                  <i class="fas fa-sign-out-alt fa-fw"></i> Logout
                </a>
              </li>
            </ul>
          </div>
        <?php else: ?>
          <a href="<?= SITE_URL ?>/pages/login.php" class="btn btn-primary btn-sm d-none d-md-flex" style="border-radius:8px;font-size:13px">
            <i class="fas fa-sign-in-alt"></i> Login
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- Category Nav -->
<div class="category-nav d-none d-lg-block">
  <div class="container">
    <ul>
      <li><a href="<?= SITE_URL ?>/pages/shop.php" class="<?= $activeCat === '' ? 'active' : '' ?>">
        <i class="fas fa-border-all me-1"></i> All Products
      </a></li>
      <?php foreach ($categories as $cat): ?>
        <li>
          <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($cat['slug']) ?>"
             class="<?= $activeCat === $cat['slug'] ? 'active' : '' ?>">
            <?= e($cat['name']) ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>

<!-- Mobile Drawer -->
<div id="drawerOverlay" class="drawer-overlay"></div>
<div id="mobileDrawer" class="mobile-drawer" aria-hidden="true">
  <div class="drawer-header">
    <a href="<?= SITE_URL ?>/" class="nav-logo">
      <i class="fas fa-shopping-bag"></i> Shop<span>DZ</span>
    </a>
    <button id="drawerClose" class="drawer-close" aria-label="Close">
      <i class="fas fa-times"></i>
    </button>
  </div>

  <!-- Mobile search -->
  <div class="p-3 pb-0">
    <div class="nav-search-form" style="max-width:100%">
      <input type="text" placeholder="Search products…" id="mobileSearchInput" autocomplete="off">
      <button type="button" aria-label="Search"><i class="fas fa-search"></i></button>
    </div>
  </div>

  <nav class="drawer-nav">
    <a href="<?= SITE_URL ?>/"><i class="fas fa-home fa-fw"></i> Home</a>
    <a href="<?= SITE_URL ?>/pages/shop.php"><i class="fas fa-store fa-fw"></i> Shop</a>
    <?php foreach ($categories as $cat): ?>
      <a href="<?= SITE_URL ?>/pages/shop.php?category=<?= e($cat['slug']) ?>" style="padding-left:2.5rem;font-size:13px">
        <i class="fas fa-tag fa-fw"></i> <?= e($cat['name']) ?>
      </a>
    <?php endforeach; ?>
    <div class="divider"></div>
    <a href="<?= SITE_URL ?>/pages/wishlist.php"><i class="fas fa-heart fa-fw"></i> Wishlist</a>
    <a href="<?= SITE_URL ?>/pages/cart.php"><i class="fas fa-shopping-cart fa-fw"></i> Cart</a>
    <a href="<?= SITE_URL ?>/pages/order_tracking.php"><i class="fas fa-box fa-fw"></i> Track Order</a>
    <a href="<?= SITE_URL ?>/pages/contact.php"><i class="fas fa-envelope fa-fw"></i> Contact</a>
    <div class="divider"></div>
    <?php if ($user): ?>
      <a href="<?= SITE_URL ?>/pages/account.php"><i class="fas fa-user fa-fw"></i> My Account</a>
      <a href="<?= SITE_URL ?>/ajax/auth/logout.php" style="color:var(--danger)">
        <i class="fas fa-sign-out-alt fa-fw"></i> Logout
      </a>
    <?php else: ?>
      <a href="<?= SITE_URL ?>/pages/login.php"><i class="fas fa-sign-in-alt fa-fw"></i> Login</a>
      <a href="<?= SITE_URL ?>/pages/register.php"><i class="fas fa-user-plus fa-fw"></i> Register</a>
    <?php endif; ?>
  </nav>
</div>
