<?php
// ajax/cart/add.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Invalid request method.');
}

// CSRF
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    jsonResponse(false, 'Invalid CSRF token.');
}

$productId = (int)($_POST['product_id'] ?? 0);
$variantId = (int)($_POST['variant_id'] ?? 0) ?: null;
$quantity  = max(1, (int)($_POST['quantity'] ?? 1));

if (!$productId) jsonResponse(false, 'Invalid product.');

$pdo = getPDO();

// Validate product
$stmt = $pdo->prepare("SELECT id, name, stock FROM products WHERE id=? AND stock>0");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) jsonResponse(false, 'Product not available.');
if ($quantity > $product['stock']) jsonResponse(false, 'Not enough stock available.');

if (isLoggedIn()) {
    // DB cart
    $varCheck = $variantId
        ? "SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND variant_id=?"
        : "SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND variant_id IS NULL";
    $chkParams = $variantId
        ? [$_SESSION['user_id'], $productId, $variantId]
        : [$_SESSION['user_id'], $productId];

    $chkStmt = $pdo->prepare($varCheck);
    $chkStmt->execute($chkParams);
    $existing = $chkStmt->fetch();

    if ($existing) {
        $newQty = $existing['quantity'] + $quantity;
        if ($newQty > $product['stock']) $newQty = $product['stock'];
        $upd = $pdo->prepare("UPDATE cart SET quantity=? WHERE id=?");
        $upd->execute([$newQty, $existing['id']]);
    } else {
        $ins = $pdo->prepare("INSERT INTO cart(user_id,product_id,variant_id,quantity) VALUES(?,?,?,?)");
        $ins->execute([$_SESSION['user_id'], $productId, $variantId, $quantity]);
    }
} else {
    // Session cart
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $key = $productId . '_' . ($variantId ?? 0);
    if (isset($_SESSION['cart'][$key])) {
        $newQty = $_SESSION['cart'][$key]['quantity'] + $quantity;
        $_SESSION['cart'][$key]['quantity'] = min($newQty, $product['stock']);
    } else {
        $_SESSION['cart'][$key] = [
            'cart_key'   => $key,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity'   => $quantity,
        ];
    }
}

jsonResponse(true, 'Added to cart!', ['cart_count' => getCartCount()]);
