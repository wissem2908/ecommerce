<?php
// pages/contact.php
require_once __DIR__ . '/../config/config.php';
$pageTitle = 'Contact Us — ' . SITE_NAME;

$success = false;
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission.';
    } else {
        $name    = sanitize($_POST['name']    ?? '');
        $email   = sanitize($_POST['email']   ?? '');
        $subject = sanitize($_POST['subject'] ?? '');
        $message = sanitize($_POST['message'] ?? '');

        if (!$name || !$email || !$subject || !$message) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // In production: send email via mail() or a service
            // For now, simulate success
            $success = true;
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
  <div class="container">
    <h1><i class="fas fa-envelope me-2"></i>Contact Us</h1>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb mb-0 mt-2">
        <li class="breadcrumb-item"><a href="<?= SITE_URL ?>/">Home</a></li>
        <li class="breadcrumb-item active">Contact</li>
      </ol>
    </nav>
  </div>
</div>

<div class="container py-5">
  <div class="row g-4 justify-content-center">

    <!-- Contact info cards -->
    <div class="col-lg-4">
      <div data-aos="fade-right">
        <h2 class="section-title mb-1">Get In Touch</h2>
        <div class="section-divider mb-3"></div>
        <p class="text-muted-c mb-4">
          Have a question or need help with your order? Our team is here for you.
        </p>

        <?php
        $contacts = [
          ['fas fa-phone',       'Phone',   '+213 XX XXX XXXX',     'tel:+21300000000'],
          ['fas fa-envelope',    'Email',   'support@shopdz.dz',    'mailto:support@shopdz.dz'],
          ['fas fa-map-marker-alt','Address','Algiers, Algeria',    '#'],
          ['fas fa-clock',       'Hours',   'Mon–Sat: 8am – 6pm',   '#'],
        ];
        foreach ($contacts as [$icon, $label, $value, $href]):
        ?>
          <div class="contact-info-card mb-3" data-aos="fade-up">
            <div class="ci-icon"><i class="<?= $icon ?>"></i></div>
            <div>
              <span class="ci-label"><?= $label ?></span>
              <a href="<?= $href ?>" class="ci-value"><?= $value ?></a>
            </div>
          </div>
        <?php endforeach; ?>

        <!-- Social links -->
        <div class="mt-4">
          <h6 class="font-heading fw-700 mb-2">Follow Us</h6>
          <div class="d-flex gap-2">
            <?php foreach ([['fab fa-facebook-f','#'],['fab fa-instagram','#'],['fab fa-twitter','#'],['fab fa-whatsapp','#']] as [$icon,$href]): ?>
              <a href="<?= $href ?>" class="social-chip" target="_blank" rel="noopener">
                <i class="<?= $icon ?>"></i>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Contact form -->
    <div class="col-lg-7">
      <div class="contact-form-card" data-aos="fade-left">
        <h3 class="font-heading fw-700 mb-4">Send a Message</h3>

        <?php if ($success): ?>
          <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i>
            <strong>Message sent!</strong> We'll get back to you within 24 hours.
          </div>
        <?php endif; ?>

        <?php if ($error): ?>
          <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle me-2"></i><?= e($error) ?>
          </div>
        <?php endif; ?>

        <?php if (!$success): ?>
          <form method="POST" action="" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(generateCsrfToken()) ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Full Name *</label>
                <input type="text" name="name" class="form-control"
                       value="<?= e($_POST['name'] ?? (currentUser()['name'] ?? '')) ?>"
                       placeholder="Your name" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control"
                       value="<?= e($_POST['email'] ?? (currentUser()['email'] ?? '')) ?>"
                       placeholder="your@email.com" required>
              </div>
              <div class="col-12">
                <label class="form-label">Subject *</label>
                <select name="subject" class="form-select" required>
                  <option value="">— Select a subject —</option>
                  <option value="Order Issue"   <?= ($_POST['subject']??'')==='Order Issue'?'selected':'' ?>>Order Issue</option>
                  <option value="Delivery"      <?= ($_POST['subject']??'')==='Delivery'?'selected':'' ?>>Delivery Question</option>
                  <option value="Return"        <?= ($_POST['subject']??'')==='Return'?'selected':'' ?>>Return & Refund</option>
                  <option value="Product Query" <?= ($_POST['subject']??'')==='Product Query'?'selected':'' ?>>Product Query</option>
                  <option value="Other"         <?= ($_POST['subject']??'')==='Other'?'selected':'' ?>>Other</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Message *</label>
                <textarea name="message" class="form-control" rows="5"
                          placeholder="Describe your issue or question in detail…"
                          required maxlength="2000"><?= e($_POST['message'] ?? '') ?></textarea>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-primary btn-lg">
                  <i class="fas fa-paper-plane me-2"></i> Send Message
                </button>
              </div>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<style>
.contact-info-card {
  display: flex;
  align-items: flex-start;
  gap: 1rem;
  padding: .9rem 1.1rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  transition: all var(--transition);
}
.contact-info-card:hover { border-color: var(--primary); box-shadow: var(--shadow); }
.ci-icon {
  width: 44px; height: 44px;
  border-radius: 10px;
  background: var(--primary-light);
  color: var(--primary);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  flex-shrink: 0;
}
.ci-label { font-size: 11px; text-transform: uppercase; letter-spacing: .07em; color: var(--text-muted); font-weight: 700; display: block; }
.ci-value { font-size: 14px; font-weight: 600; color: var(--text); text-decoration: none; }
.ci-value:hover { color: var(--primary); }
.contact-form-card {
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 2rem 2.5rem;
  box-shadow: var(--shadow);
}
.social-chip {
  width: 40px; height: 40px;
  border-radius: 10px;
  background: var(--bg);
  border: 1.5px solid var(--border);
  color: var(--text-muted);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 16px;
  text-decoration: none;
  transition: all var(--transition);
}
.social-chip:hover { background: var(--primary); border-color: var(--primary); color: #fff; }
@media (max-width: 576px) {
  .contact-form-card { padding: 1.5rem; }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
