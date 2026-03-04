<?php
// ajax/cart/update.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid CSRF token.');

$cartId  = $_POST['cart_id'] ?? '';
$qty     = max(1, (int)($_POST['quantity'] ?? 1));
$isDb    = (bool)($_POST['is_db'] ?? 0);
$pdo     = getPDO();

if ($isDb && isLoggedIn()) {
    // Verify ownership
    $chk = $pdo->prepare("SELECT c.id, p.stock FROM cart c JOIN products p ON p.id=c.product_id WHERE c.id=? AND c.user_id=?");
    $chk->execute([$cartId, $_SESSION['user_id']]);
    $row = $chk->fetch();
    if (!$row) jsonResponse(false, 'Item not found.');
    if ($qty > $row['stock']) $qty = $row['stock'];

    $upd = $pdo->prepare("UPDATE cart SET quantity=? WHERE id=?");
    $upd->execute([$qty, $cartId]);

    // Recalculate
    $totStmt = $pdo->prepare("
        SELECT SUM(ROUND(p.price*(1-p.discount/100),2)*c.quantity) AS sub
        FROM cart c JOIN products p ON p.id=c.product_id WHERE c.user_id=?
    ");
    $totStmt->execute([$_SESSION['user_id']]);
    $subtotal = (float)$totStmt->fetchColumn();

    // Line total
    $lineSql = $pdo->prepare("
        SELECT ROUND(p.price*(1-p.discount/100),2)*c.quantity AS line
        FROM cart c JOIN products p ON p.id=c.product_id WHERE c.id=?
    ");
    $lineSql->execute([$cartId]);
    $lineTotal = (float)$lineSql->fetchColumn();
} else {
    // Session cart
    if (!isset($_SESSION['cart'][$cartId])) jsonResponse(false, 'Item not found.');
    $_SESSION['cart'][$cartId]['quantity'] = $qty;

    $subtotal  = 0;
    $lineTotal = 0;
    foreach ($_SESSION['cart'] as $k => $item) {
        $s = $pdo->prepare("SELECT ROUND(price*(1-discount/100),2) AS fp FROM products WHERE id=?");
        $s->execute([$item['product_id']]);
        $fp = (float)$s->fetchColumn();
        $subtotal += $fp * $item['quantity'];
        if ($k === $cartId) $lineTotal = $fp * $item['quantity'];
    }
}

jsonResponse(true, 'Updated', [
    'cart_count' => getCartCount(),
    'line_total' => formatPrice($lineTotal),
    'subtotal'   => formatPrice($subtotal),
]);
