<?php
// ajax/cart/count.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

jsonResponse(true, '', [
    'cart_count'     => getCartCount(),
    'wishlist_count' => getWishlistCount(),
]);
