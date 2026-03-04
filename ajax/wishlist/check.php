<?php
// ajax/wishlist/check.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

$productId = (int)($_GET['product_id'] ?? $_POST['product_id'] ?? 0);
if (!$productId) jsonResponse(false, 'Invalid product.');

if (isLoggedIn()) {
    $stmt = getPDO()->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $stmt->execute([$_SESSION['user_id'], $productId]);
    $inWishlist = (bool)$stmt->fetch();
} else {
    $inWishlist = in_array($productId, array_column($_SESSION['wishlist'] ?? [], 'product_id'));
}

jsonResponse(true, '', ['in_wishlist' => $inWishlist]);
