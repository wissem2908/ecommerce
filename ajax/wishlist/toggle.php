<?php
// ajax/wishlist/toggle.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid CSRF token.');

$productId = (int)($_POST['product_id'] ?? 0);
if (!$productId) jsonResponse(false, 'Invalid product.');

$pdo = getPDO();

// Validate product exists
$chk = $pdo->prepare("SELECT id FROM products WHERE id=?");
$chk->execute([$productId]);
if (!$chk->fetch()) jsonResponse(false, 'Product not found.');

if (isLoggedIn()) {
    $uid = $_SESSION['user_id'];
    $exists = $pdo->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $exists->execute([$uid, $productId]);

    if ($exists->fetch()) {
        $del = $pdo->prepare("DELETE FROM wishlist WHERE user_id=? AND product_id=?");
        $del->execute([$uid, $productId]);
        $inWishlist = false;
        $message    = 'Removed from wishlist';
    } else {
        $ins = $pdo->prepare("INSERT INTO wishlist(user_id,product_id) VALUES(?,?)");
        $ins->execute([$uid, $productId]);
        $inWishlist = true;
        $message    = 'Added to wishlist!';
    }
} else {
    // Session wishlist (guest)
    if (!isset($_SESSION['wishlist'])) $_SESSION['wishlist'] = [];
    $key = array_search($productId, array_column($_SESSION['wishlist'], 'product_id'));

    if ($key !== false) {
        array_splice($_SESSION['wishlist'], $key, 1);
        $inWishlist = false;
        $message    = 'Removed from wishlist';
    } else {
        $_SESSION['wishlist'][] = ['product_id' => $productId];
        $inWishlist = true;
        $message    = 'Added to wishlist!';
    }
}

jsonResponse(true, $message, [
    'in_wishlist'     => $inWishlist,
    'wishlist_count'  => getWishlistCount(),
]);
