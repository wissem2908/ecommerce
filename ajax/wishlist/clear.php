<?php
// ajax/wishlist/clear.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Invalid method.');
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) jsonResponse(false, 'Invalid CSRF token.');

if (isLoggedIn()) {
    getPDO()->prepare("DELETE FROM wishlist WHERE user_id=?")->execute([$_SESSION['user_id']]);
} else {
    $_SESSION['wishlist'] = [];
}

jsonResponse(true, 'Wishlist cleared', ['wishlist_count' => 0]);
