<?php
// includes/header.php
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/../config/config.php';
}
$csrf     = generateCsrfToken();
$cartCnt  = getCartCount();
$wishCnt  = getWishlistCount();
$pageTitle = ($pageTitle ?? SITE_NAME);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e($csrf) ?>">
  <meta name="site-url"   content="<?= SITE_URL ?>">
  <title><?= e($pageTitle) ?></title>

  <!-- Favicon placeholder -->
  <link rel="icon" href="<?= SITE_URL ?>/assets/images/favicon.png" type="image/png">

  <!-- Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Font Awesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

  <!-- AOS -->
  <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">

  <!-- Select2 -->
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">

  <!-- SweetAlert2 -->
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

  <!-- Site CSS -->
  <link href="<?= SITE_URL ?>/assets/css/main.css"   rel="stylesheet">
  <link href="<?= SITE_URL ?>/assets/css/navbar.css" rel="stylesheet">
  <?php if (!empty($extraCss)): foreach ($extraCss as $css): ?>
  <link href="<?= SITE_URL ?>/assets/css/<?= e($css) ?>" rel="stylesheet">
  <?php endforeach; endif; ?>
</head>
<body>
<?php require_once __DIR__ . '/navbar.php'; ?>
