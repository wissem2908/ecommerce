<?php
// ajax/checkout/place_order.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? ''))  jsonResponse(false, 'Invalid CSRF token.');

$pdo = getPDO();

// ── Collect & sanitize inputs ─────────────────────────────────────────────
$fullName    = sanitize($_POST['full_name']      ?? '');
$phone       = sanitize($_POST['phone']          ?? '');
$email       = sanitize($_POST['email']          ?? '');
$wilayaId    = (int)($_POST['wilaya_id']         ?? 0);
$address     = sanitize($_POST['address']        ?? '');
$notes       = sanitize($_POST['notes']          ?? '');
$buyNowId    = (int)($_POST['buy_now']           ?? 0);
$buyNowVar   = (int)($_POST['buy_now_variant']   ?? 0) ?: null;

// ── Server-side validation ────────────────────────────────────────────────
$errors = [];
if (!$fullName || strlen($fullName) < 3)        $errors['full_name']  = 'Full name must be at least 3 characters.';
if (!$phone    || !preg_match('/^[0-9+\s\-]{8,20}$/', $phone)) $errors['phone'] = 'Enter a valid phone number.';
if (!$email    || !filter_var($email, FILTER_VALIDATE_EMAIL))   $errors['email'] = 'Enter a valid email address.';
if (!$wilayaId)                                  $errors['wilaya_id'] = 'Please select your wilaya.';
if (!$address  || strlen($address) < 10)         $errors['address']   = 'Please enter a complete address.';

if (!empty($errors)) {
    jsonResponse(false, 'Please fix the errors below.', ['errors' => $errors]);
}

// ── Validate wilaya & delivery price ─────────────────────────────────────
$wStmt = $pdo->prepare("SELECT id, name, delivery_price FROM wilayas WHERE id=?");
$wStmt->execute([$wilayaId]);
$wilaya = $wStmt->fetch();
if (!$wilaya) jsonResponse(false, 'Invalid wilaya selected.');

$deliveryPrice = (float)$wilaya['delivery_price'];

// ── Collect cart items ────────────────────────────────────────────────────
if ($buyNowId) {
    // Buy Now mode
    $stmt = $pdo->prepare("SELECT id, name, price, discount, stock, ROUND(price*(1-discount/100),2) AS fp FROM products WHERE id=? AND stock>0");
    $stmt->execute([$buyNowId]);
    $prod = $stmt->fetch();
    if (!$prod) jsonResponse(false, 'Product not available.');
    $cartItems = [[
        'product_id' => $prod['id'],
        'variant_id' => $buyNowVar,
        'name'       => $prod['name'],
        'price'      => (float)$prod['fp'],
        'quantity'   => 1,
    ]];
} elseif (isLoggedIn()) {
    $stmt = $pdo->prepare("
        SELECT ci.product_id, ci.variant_id, ci.quantity,
               p.name, ROUND(p.price*(1-p.discount/100),2) AS fp,
               COALESCE(pv.price_mod,0) AS price_mod, p.stock
        FROM cart ci
        JOIN products p ON p.id=ci.product_id
        LEFT JOIN product_variants pv ON pv.id=ci.variant_id
        WHERE ci.user_id=?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $rows = $stmt->fetchAll();
    if (empty($rows)) jsonResponse(false, 'Your cart is empty.');
    $cartItems = array_map(fn($r) => [
        'product_id' => $r['product_id'],
        'variant_id' => $r['variant_id'],
        'name'       => $r['name'],
        'price'      => (float)$r['fp'] + (float)$r['price_mod'],
        'quantity'   => (int)$r['quantity'],
    ], $rows);
} else {
    $cartItems = [];
    foreach ($_SESSION['cart'] ?? [] as $item) {
        $s = $pdo->prepare("SELECT id, name, ROUND(price*(1-discount/100),2) AS fp, COALESCE((SELECT price_mod FROM product_variants WHERE id=?),0) AS price_mod FROM products WHERE id=?");
        $s->execute([$item['variant_id'], $item['product_id']]);
        $row = $s->fetch();
        if ($row) {
            $cartItems[] = [
                'product_id' => $row['id'],
                'variant_id' => $item['variant_id'],
                'name'       => $row['name'],
                'price'      => (float)$row['fp'] + (float)$row['price_mod'],
                'quantity'   => (int)$item['quantity'],
            ];
        }
    }
    if (empty($cartItems)) jsonResponse(false, 'Your cart is empty.');
}

// ── Calculate totals ──────────────────────────────────────────────────────
$subtotal   = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cartItems));
$totalPrice = $subtotal + $deliveryPrice;

// ── Stock check ───────────────────────────────────────────────────────────
foreach ($cartItems as $item) {
    $s = $pdo->prepare("SELECT stock, name FROM products WHERE id=?");
    $s->execute([$item['product_id']]);
    $prod = $s->fetch();
    if (!$prod || $prod['stock'] < $item['quantity']) {
        jsonResponse(false, "'{$item['name']}' is out of stock or insufficient quantity.");
    }
}

// ── Create order (transaction) ────────────────────────────────────────────
try {
    $pdo->beginTransaction();

    $orderNumber = 'DZ' . date('Ymd') . strtoupper(substr(uniqid(), -6));

    $ins = $pdo->prepare("
        INSERT INTO orders
          (user_id, order_number, full_name, email, phone, address, wilaya_id,
           subtotal, delivery_price, total_price, status, notes)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
    ");
    $ins->execute([
        isLoggedIn() ? $_SESSION['user_id'] : null,
        $orderNumber, $fullName, $email, $phone, $address, $wilayaId,
        $subtotal, $deliveryPrice, $totalPrice, 'pending',
        $notes ?: null,
    ]);
    $orderId = $pdo->lastInsertId();

    // Insert order items + decrement stock
    $itmStmt = $pdo->prepare("INSERT INTO order_items(order_id,product_id,variant_id,name,price,quantity) VALUES(?,?,?,?,?,?)");
    $decStmt = $pdo->prepare("UPDATE products SET stock=stock-? WHERE id=?");

    foreach ($cartItems as $item) {
        $itmStmt->execute([$orderId, $item['product_id'], $item['variant_id'], $item['name'], $item['price'], $item['quantity']]);
        $decStmt->execute([$item['quantity'], $item['product_id']]);
    }

    // Clear cart
    if ($buyNowId) {
        // Don't clear full cart
    } elseif (isLoggedIn()) {
        $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$_SESSION['user_id']]);
    } else {
        $_SESSION['cart'] = [];
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Order error: ' . $e->getMessage());
    jsonResponse(false, 'Failed to place order. Please try again.');
}

// Store order in session for confirmation page
$_SESSION['last_order'] = [
    'id'            => $orderId,
    'order_number'  => $orderNumber,
    'total_price'   => $totalPrice,
    'delivery_price'=> $deliveryPrice,
    'wilaya'        => $wilaya['name'],
];

jsonResponse(true, 'Order placed!', [
    'redirect' => SITE_URL . '/pages/order_confirmation.php?order=' . urlencode($orderNumber),
]);
