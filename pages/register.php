<?php
// pages/register.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Create Account — ' . SITE_NAME;

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/pages/account.php');
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors['general'] = 'Invalid form submission.';
    } else {
        $name     = sanitize($_POST['name']     ?? '');
        $email    = sanitize($_POST['email']    ?? '');
        $phone    = sanitize($_POST['phone']    ?? '');
        $password = $_POST['password']          ?? '';
        $confirm  = $_POST['password_confirm']  ?? '';

        // Validate
        if (!$name || strlen($name) < 3)
            $errors['name']  = 'Name must be at least 3 characters.';
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL))
            $errors['email'] = 'Enter a valid email address.';
        if (!$password || strlen($password) < 8)
            $errors['password'] = 'Password must be at least 8 characters.';
        if ($password !== $confirm)
            $errors['password_confirm'] = 'Passwords do not match.';

        if (empty($errors)) {
            $pdo  = getPDO();
            $chk  = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $chk->execute([$email]);
            if ($chk->fetch()) {
                $errors['email'] = 'This email is already registered.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                $ins  = $pdo->prepare("INSERT INTO users(name,email,phone,password) VALUES(?,?,?,?)");
                $ins->execute([$name, $email, $phone ?: null, $hash]);
                header('Location: ' . SITE_URL . '/pages/login.php?registered=1');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-wrapper">
  <div class="auth-card" data-aos="fade-up">

    <div class="auth-logo">
      <a href="<?= SITE_URL ?>/" class="nav-logo">
        <i class="fas fa-shopping-bag"></i> Shop<span>DZ</span>
      </a>
    </div>

    <h2 class="auth-title">Create Account</h2>
    <p class="auth-subtitle">Join thousands of happy shoppers</p>

    <?php if (!empty($errors['general'])): ?>
      <div class="alert alert-danger mb-3"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">

      <div class="mb-3">
        <label class="form-label">Full Name *</label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-user"></i></span>
          <input type="text" name="name" class="form-control <?= isset($errors['name'])?'is-invalid':'' ?>"
                 placeholder="Your full name"
                 value="<?= e($_POST['name'] ?? '') ?>" required>
        </div>
        <?php if (isset($errors['name'])): ?>
          <div class="form-error"><?= e($errors['name']) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label">Email Address *</label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-envelope"></i></span>
          <input type="email" name="email" class="form-control <?= isset($errors['email'])?'is-invalid':'' ?>"
                 placeholder="you@example.com"
                 value="<?= e($_POST['email'] ?? '') ?>" required>
        </div>
        <?php if (isset($errors['email'])): ?>
          <div class="form-error"><?= e($errors['email']) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label">Phone <span class="text-muted-c">(optional)</span></label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-phone"></i></span>
          <input type="tel" name="phone" class="form-control"
                 placeholder="0X XX XX XX XX"
                 value="<?= e($_POST['phone'] ?? '') ?>">
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Password *</label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-lock"></i></span>
          <input type="password" name="password" id="passwordInput"
                 class="form-control <?= isset($errors['password'])?'is-invalid':'' ?>"
                 placeholder="Min. 8 characters" required>
          <button type="button" class="password-toggle" id="togglePassword">
            <i class="fas fa-eye"></i>
          </button>
        </div>
        <?php if (isset($errors['password'])): ?>
          <div class="form-error"><?= e($errors['password']) ?></div>
        <?php endif; ?>
        <div class="password-strength mt-2" id="passwordStrength"></div>
      </div>

      <div class="mb-4">
        <label class="form-label">Confirm Password *</label>
        <div class="input-group-icon">
          <span class="icon"><i class="fas fa-lock"></i></span>
          <input type="password" name="password_confirm"
                 class="form-control <?= isset($errors['password_confirm'])?'is-invalid':'' ?>"
                 placeholder="Repeat your password" required>
        </div>
        <?php if (isset($errors['password_confirm'])): ?>
          <div class="form-error"><?= e($errors['password_confirm']) ?></div>
        <?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary w-100 btn-lg">
        <i class="fas fa-user-plus me-2"></i> Create Account
      </button>
    </form>

    <div class="auth-divider"><span>or</span></div>

    <p class="text-center text-muted-c" style="font-size:14px">
      Already have an account?
      <a href="<?= SITE_URL ?>/pages/login.php" class="fw-600">Sign in</a>
    </p>
  </div>
</div>

<style>
.auth-wrapper { min-height:calc(100vh - 200px); display:flex; align-items:center; justify-content:center; padding:2rem 1rem; background:linear-gradient(135deg,#EFF6FF 0%,#F8FAFC 100%); }
.auth-card { background:var(--surface); border:1px solid var(--border); border-radius:var(--radius-lg); padding:2.5rem; width:100%; max-width:440px; box-shadow:var(--shadow-lg); }
.auth-logo { text-align:center; margin-bottom:1.5rem; }
.auth-title { font-family:var(--font-heading); font-size:1.75rem; font-weight:800; text-align:center; margin-bottom:.4rem; }
.auth-subtitle { text-align:center; color:var(--text-muted); font-size:14px; margin-bottom:1.8rem; }
.auth-divider { text-align:center; position:relative; margin:1.2rem 0; color:var(--text-muted); font-size:13px; }
.auth-divider::before,.auth-divider::after { content:''; position:absolute; top:50%; width:42%; height:1px; background:var(--border); }
.auth-divider::before { left:0; } .auth-divider::after { right:0; }
.auth-divider span { background:var(--surface); padding:0 .75rem; position:relative; }
.password-toggle { position:absolute; right:.85rem; top:50%; transform:translateY(-50%); border:none; background:none; color:var(--text-muted); cursor:pointer; font-size:14px; }
.password-toggle:hover { color:var(--primary); }
.input-group-icon .form-control { padding-right:2.6rem; }
.password-strength { height:4px; border-radius:99px; background:var(--border); transition:all .3s; overflow:hidden; }
.password-strength::after { content:''; display:block; height:100%; transition:all .3s; border-radius:99px; }
.ps-weak    .password-strength::after { width:33%; background:var(--danger); }
.ps-medium  .password-strength::after { width:66%; background:var(--warning); }
.ps-strong  .password-strength::after { width:100%; background:var(--success); }
</style>

<script>
document.getElementById('togglePassword')?.addEventListener('click', function () {
  const inp  = document.getElementById('passwordInput');
  const icon = this.querySelector('i');
  const show = inp.type === 'password';
  inp.type   = show ? 'text' : 'password';
  icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
});

document.getElementById('passwordInput')?.addEventListener('input', function () {
  const val = this.value;
  const wrap = document.querySelector('.password-strength');
  const form = this.closest('form');
  form?.classList.remove('ps-weak','ps-medium','ps-strong');
  if (!val) return;
  if (val.length < 8) form?.classList.add('ps-weak');
  else if (val.length < 12 || !/[0-9]/.test(val) || !/[A-Z]/.test(val)) form?.classList.add('ps-medium');
  else form?.classList.add('ps-strong');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
