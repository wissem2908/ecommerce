<?php
// ajax/products/review.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!isLoggedIn()) jsonResponse(false, 'You must be logged in to leave a review.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid CSRF token.');

$productId = (int)($_POST['product_id'] ?? 0);
$rating    = (int)($_POST['rating']     ?? 0);
$comment   = sanitize($_POST['comment'] ?? '');

if (!$productId) jsonResponse(false, 'Invalid product.');
if ($rating < 1 || $rating > 5) jsonResponse(false, 'Rating must be between 1 and 5.');

$pdo  = getPDO();
$user = currentUser();

// Check product exists
$chk = $pdo->prepare("SELECT id FROM products WHERE id=?");
$chk->execute([$productId]);
if (!$chk->fetch()) jsonResponse(false, 'Product not found.');

// Prevent duplicate review
$dup = $pdo->prepare("SELECT id FROM reviews WHERE product_id=? AND user_id=?");
$dup->execute([$productId, $_SESSION['user_id']]);
if ($dup->fetch()) jsonResponse(false, 'You have already reviewed this product.');

$ins = $pdo->prepare("
    INSERT INTO reviews(product_id,user_id,author_name,rating,comment)
    VALUES(?,?,?,?,?)
");
$ins->execute([$productId, $_SESSION['user_id'], $user['name'], $rating, $comment ?: null]);

jsonResponse(true, 'Review submitted! Thank you.');
