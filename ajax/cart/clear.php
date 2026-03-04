<?php
// ajax/cart/clear.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid CSRF token.');

if (isLoggedIn()) {
    $del = getPDO()->prepare("DELETE FROM cart WHERE user_id=?");
    $del->execute([$_SESSION['user_id']]);
} else {
    $_SESSION['cart'] = [];
}

jsonResponse(true, 'Cart cleared', ['cart_count' => 0]);
