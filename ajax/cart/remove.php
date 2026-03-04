<?php
// ajax/cart/remove.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid CSRF token.');

$cartId = $_POST['cart_id'] ?? '';
$isDb   = (bool)($_POST['is_db'] ?? 0);
$pdo    = getPDO();

if ($isDb && isLoggedIn()) {
    $del = $pdo->prepare("DELETE FROM cart WHERE id=? AND user_id=?");
    $del->execute([$cartId, $_SESSION['user_id']]);

    $sub = $pdo->prepare("SELECT COALESCE(SUM(ROUND(p.price*(1-p.discount/100),2)*c.quantity),0) FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?");
    $sub->execute([$_SESSION['user_id']]);
    $subtotal = (float)$sub->fetchColumn();
} else {
    unset($_SESSION['cart'][$cartId]);
    $subtotal = 0;
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $s = $pdo->prepare("SELECT ROUND(price*(1-discount/100),2) FROM products WHERE id=?");
        $s->execute([$item['product_id']]);
        $subtotal += (float)$s->fetchColumn() * $item['quantity'];
    }
}

jsonResponse(true, 'Removed', [
    'cart_count' => getCartCount(),
    'subtotal'   => formatPrice($subtotal),
]);
