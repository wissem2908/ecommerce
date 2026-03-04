<?php
// pages/login.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Login — ' . SITE_NAME;

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/pages/account.php');
    exit;
}

$error    = '';
$redirect = sanitize($_GET['redirect'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission.';
    } else {
        $email    = sanitize($_POST['email']    ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            $stmt = getPDO()->prepare("SELECT id, name, email, password FROM users WHERE email=?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                session_regenerate_id(true);
                $dest = ($redirect && strpos($redirect, SITE_URL) === 0) ? $redirect : SITE_URL . '/pages/account.php';
                header("Location: $dest");
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
  <div class="auth-card" data-aos="fade-up">

    <!-- Logo -->
    <div class="auth-logo">
      <a href="<?= SITE_URL ?>/" class="nav-logo">
        <i class="fas fa-shopping-bag"></i> Shop<span>DZ</span>
      </a>
    </div>

    <h2 class="auth-title">Welcome Back!</h2>
    <p class="auth-subtitle">Sign in to your account to continue</p>

    <?php if ($error): ?>
      <div class="alert alert-danger mb-3">
        <i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($_GET['registered'])): ?>
      <div class="alert alert-success mb-3">
        <i class="fas fa-check-circle me-2"></i>
        Account created! Please log in.
      </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
      <?php if ($redirect): ?>
        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label">Email Address</label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-envelope"></i></span>
          <input type="email" name="email" class="form-control"
                 placeholder="you@example.com"
                 value="<?= e($_POST['email'] ?? '') ?>"
                 required autofocus>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-lock"></i></span>
          <input type="password" name="password" id="passwordInput" class="form-control"
                 placeholder="••••••••" required>
          <button type="button" class="password-toggle" id="togglePassword">
            <i class="fas fa-eye"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 btn-lg">
        <i class="fas fa-sign-in-alt me-2"></i> Login
      </button>
    </form>

    <div class="auth-divider"><span>or</span></div>

    <p class="text-center text-muted-c" style="font-size:14px">
      Don't have an account?
      <a href="<?= SITE_URL ?>/pages/register.php" class="fw-600">Create one free</a>
    </p>
    <p class="text-center" style="font-size:13px">
      <a href="<?= SITE_URL ?>/pages/order_tracking.php" class="text-muted-c">
        <i class="fas fa-search me-1"></i>Track an order without account
      </a>
    </p>
  </div>
</div>

<style>
.auth-wrapper {
  min-height: calc(100vh - 200px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem 1rem;
  background: linear-gradient(135deg, #EFF6FF 0%, #F8FAFC 100%);
}
.auth-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 2.5rem;
  width: 100%;
  max-width: 440px;
  box-shadow: var(--shadow-lg);
}
.auth-logo { text-align: center; margin-bottom: 1.5rem; }
.auth-title {
  font-family: var(--font-heading);
  font-size: 1.75rem;
  font-weight: 800;
  text-align: center;
  margin-bottom: .4rem;
}
.auth-subtitle { text-align: center; color: var(--text-muted); font-size: 14px; margin-bottom: 1.8rem; }
.auth-divider {
  text-align: center;
  position: relative;
  margin: 1.2rem 0;
  color: var(--text-muted);
  font-size: 13px;
}
.auth-divider::before, .auth-divider::after {
  content: '';
  position: absolute;
  top: 50%;
  width: 42%;
  height: 1px;
  background: var(--border);
}
.auth-divider::before { left: 0; }
.auth-divider::after  { right: 0; }
.auth-divider span { background: var(--surface); padding: 0 .75rem; position: relative; }
.password-toggle {
  position: absolute;
  right: .85rem; top: 50%;
  transform: translateY(-50%);
  border: none; background: none;
  color: var(--text-muted);
  cursor: pointer;
  font-size: 14px;
  transition: color var(--transition);
}
.password-toggle:hover { color: var(--primary); }
.input-group-icon .form-control { padding-right: 2.6rem; }
</style>

<script>
document.getElementById('togglePassword')?.addEventListener('click', function () {
  const inp  = document.getElementById('passwordInput');
  const icon = this.querySelector('i');
  const show = inp.type === 'password';
  inp.type   = show ? 'text' : 'password';
  icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
