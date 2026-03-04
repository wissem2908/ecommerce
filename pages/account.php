<?php
// pages/account.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'My Account — ' . SITE_NAME;
requireLogin();

$pdo  = getPDO();
$user = currentUser();
$tab  = sanitize($_GET['tab'] ?? 'profile');

$message = '';
$error   = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid token.';
    } else {
        $name  = sanitize($_POST['name']  ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (!$name || strlen($name) < 3) {
            $error = 'Name must be at least 3 characters.';
        } else {
            $upd = $pdo->prepare("UPDATE users SET name=?, phone=? WHERE id=?");
            $upd->execute([$name, $phone ?: null, $user['id']]);
            $_SESSION['user_name'] = $name;
            $message = 'Profile updated successfully!';
            $user    = currentUser(); // Refresh
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid token.';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $stmt->execute([$user['id']]);
        $stored = $stmt->fetchColumn();

        if (!password_verify($current, $stored)) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => 12]);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $user['id']]);
            $message = 'Password changed successfully!';
        }
    }
}

// Orders
$orderStmt = $pdo->prepare("
    SELECT o.*, w.name AS wilaya_name,
           COUNT(oi.id) AS item_count
    FROM orders o
    JOIN wilayas w ON w.id=o.wilaya_id
    LEFT JOIN order_items oi ON oi.order_id=o.id
    WHERE o.user_id=?
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 20
");
$orderStmt->execute([$user['id']]);
$orders = $orderStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="fas fa-user me-2"></i>My Account</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Account</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-4">
  <div class="row g-4">

    <!-- Sidebar -->
    <div class="col-lg-3">
      <div class="account-sidebar">
        <div class="account-user-info">
          <div class="account-avatar"><?= strtoupper(substr($user['name'],0,1)) ?></div>
          <div>
            <strong><?= e($user['name']) ?></strong>
            <small><?= e($user['email']) ?></small>
          </div>
        </div>
        <nav class="account-nav">
          <a href="?tab=profile"  class="<?= $tab==='profile' ?'active':'' ?>">
            <i class="fas fa-user fa-fw"></i> Profile
          </a>
          <a href="?tab=orders"   class="<?= $tab==='orders'  ?'active':'' ?>">
            <i class="fas fa-box fa-fw"></i> My Orders
            <?php if (count($orders)): ?><span class="account-badge"><?= count($orders) ?></span><?php endif; ?>
          </a>
          <a href="?tab=password" class="<?= $tab==='password'?'active':'' ?>">
            <i class="fas fa-key fa-fw"></i> Password
          </a>
          <a href="<?= SITE_URL ?>/pages/wishlist.php">
            <i class="fas fa-heart fa-fw"></i> Wishlist
          </a>
          <a href="<?= SITE_URL ?>/ajax/auth/logout.php" class="text-danger">
            <i class="fas fa-sign-out-alt fa-fw"></i> Logout
          </a>
        </nav>
      </div>
    </div>

    <!-- Content -->
    <div class="col-lg-9">

      <?php if ($message): ?>
        <div class="alert alert-success mb-3">
          <i class="fas fa-check-circle me-2"></i><?= e($message) ?>
        </div>
      <?php endif; ?>
      <?php if ($error): ?>
        <div class="alert alert-danger mb-3">
          <i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?>
        </div>
      <?php endif; ?>

      <!-- ── Profile tab ──────────────────────────────────────────────────── -->
      <?php if ($tab === 'profile'): ?>
        <div class="account-card" data-aos="fade-up">
          <div class="account-card-header">
            <i class="fas fa-user text-primary"></i>
            <h5 class="mb-0">Personal Information</h5>
          </div>
          <div class="account-card-body">
            <form method="POST">
              <input type="hidden" name="csrf_token"     value="<?= e(generateCsrfToken()) ?>">
              <input type="hidden" name="update_profile" value="1">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Full Name</label>
                  <input type="text" name="name" class="form-control"
                         value="<?= e($user['name']) ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email</label>
                  <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                  <small class="text-muted-c">Email cannot be changed</small>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Phone</label>
                  <input type="tel" name="phone" class="form-control"
                         value="<?= e($user['phone'] ?? '') ?>" placeholder="0X XX XX XX XX">
                </div>
              </div>
              <div class="mt-3">
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-save me-1"></i> Save Changes
                </button>
              </div>
            </form>
          </div>
        </div>

      <!-- ── Orders tab ───────────────────────────────────────────────────── -->
      <?php elseif ($tab === 'orders'): ?>
        <div class="account-card" data-aos="fade-up">
          <div class="account-card-header">
            <i class="fas fa-box text-primary"></i>
            <h5 class="mb-0">My Orders</h5>
          </div>
          <div class="account-card-body p-0">
            <?php if (empty($orders)): ?>
              <div class="empty-state p-4">
                <div class="empty-icon"><i class="fas fa-box"></i></div>
                <h4>No orders yet</h4>
                <p>Start shopping to see your orders here.</p>
                <a href="<?= SITE_URL ?>/pages/shop.php" class="btn btn-primary">Shop Now</a>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="orders-table">
                  <thead>
                    <tr>
                      <th>Order #</th>
                      <th>Date</th>
                      <th>Items</th>
                      <th>Total</th>
                      <th>Status</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($orders as $order): ?>
                      <tr>
                        <td><strong><?= e($order['order_number']) ?></strong></td>
                        <td><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                        <td><?= (int)$order['item_count'] ?> item<?= $order['item_count']>1?'s':'' ?></td>
                        <td><strong class="text-primary"><?= formatPrice((float)$order['total_price']) ?></strong></td>
                        <td>
                          <span class="status-badge status-<?= e($order['status']) ?>">
                            <?= ucfirst(e($order['status'])) ?>
                          </span>
                        </td>
                        <td>
                          <a href="<?= SITE_URL ?>/pages/order_tracking.php?order=<?= urlencode($order['order_number']) ?>"
                             class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-search"></i>
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

      <!-- ── Password tab ─────────────────────────────────────────────────── -->
      <?php elseif ($tab === 'password'): ?>
        <div class="account-card" data-aos="fade-up">
          <div class="account-card-header">
            <i class="fas fa-key text-primary"></i>
            <h5 class="mb-0">Change Password</h5>
          </div>
          <div class="account-card-body">
            <form method="POST" style="max-width:400px">
              <input type="hidden" name="csrf_token"      value="<?= e(generateCsrfToken()) ?>">
              <input type="hidden" name="change_password" value="1">
              <div class="mb-3">
                <label class="form-label">Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
              </div>
              <div class="mb-3">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" class="form-control"
                       placeholder="Min. 8 characters" required>
              </div>
              <div class="mb-4">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
              </div>
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-key me-1"></i> Change Password
              </button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
.account-sidebar { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); overflow:hidden; position:sticky; top:88px; }
.account-user-info { display:flex; align-items:center; gap:.85rem; padding:1.2rem; background:linear-gradient(135deg,var(--primary),#1D4ED8); color:#fff; }
.account-avatar { width:48px; height:48px; border-radius:50%; background:rgba(255,255,255,.2); border:2px solid rgba(255,255,255,.4); display:flex; align-items:center; justify-content:center; font-weight:800; font-size:20px; flex-shrink:0; }
.account-user-info strong { display:block; font-size:14px; font-weight:700; }
.account-user-info small  { font-size:11px; opacity:.8; word-break:break-all; }
.account-nav { padding:.5rem 0; }
.account-nav a { display:flex; align-items:center; gap:.7rem; padding:.7rem 1.2rem; font-size:13.5px; font-weight:500; color:var(--text); text-decoration:none; transition:all var(--transition); position:relative; }
.account-nav a:hover,.account-nav a.active { background:var(--bg); color:var(--primary); }
.account-nav a.active { border-left:3px solid var(--primary); }
.account-nav a.text-danger { color:var(--danger) !important; }
.account-nav a.text-danger:hover { background:#FEF2F2; }
.account-badge { margin-left:auto; background:var(--primary); color:#fff; font-size:10px; font-weight:700; padding:1px 6px; border-radius:99px; }
.account-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius); overflow:hidden; }
.account-card-header { display:flex; align-items:center; gap:.75rem; padding:1rem 1.5rem; background:var(--bg); border-bottom:1px solid var(--border); }
.account-card-body { padding:1.5rem; }
.orders-table { width:100%; border-collapse:collapse; }
.orders-table th { background:var(--bg); font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--text-muted); padding:.75rem 1.2rem; text-align:left; border-bottom:1px solid var(--border); }
.orders-table td { padding:.85rem 1.2rem; font-size:13.5px; border-bottom:1px solid var(--border); }
.orders-table tr:last-child td { border-bottom:none; }
.orders-table tr:hover td { background:var(--bg); }
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
