<?php
// config/config.php
define('SITE_NAME',    'ShopDZ');
define('SITE_URL',     'http://localhost/ecommerce');
define('CURRENCY',     'DZD');
define('ITEMS_PER_PAGE', 12);
define('SESSION_NAME', 'ecommerce_session');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

require_once __DIR__ . '/db.php';

// ── CSRF ──────────────────────────────────────────────────────────────────────
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Auth helpers ──────────────────────────────────────────────────────────────
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    static $user = null;
    if ($user === null) {
        $pdo  = getPDO();
        $stmt = $pdo->prepare("SELECT id, name, email, phone FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/pages/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

// ── XSS ──────────────────────────────────────────────────────────────────────
function e(mixed $val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── Price formatting ──────────────────────────────────────────────────────────
function formatPrice(float $price): string {
    return number_format($price, 2, '.', ',') . ' ' . CURRENCY;
}

function discountedPrice(float $price, float $discount): float {
    return $discount > 0 ? $price * (1 - $discount / 100) : $price;
}

// ── Cart count ────────────────────────────────────────────────────────────────
function getCartCount(): int {
    if (isLoggedIn()) {
        $pdo  = getPDO();
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return (int)$stmt->fetchColumn();
    }
    $cart = $_SESSION['cart'] ?? [];
    return array_sum(array_column($cart, 'quantity'));
}

function getWishlistCount(): int {
    if (isLoggedIn()) {
        $pdo  = getPDO();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return (int)$stmt->fetchColumn();
    }
    return count($_SESSION['wishlist'] ?? []);
}

// ── JSON response helper ──────────────────────────────────────────────────────
function jsonResponse(bool $success, string $message, array $data = []): never {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// ── Sanitize input ────────────────────────────────────────────────────────────
function sanitize(string $val): string {
    return trim(strip_tags($val));
}

// ── Slug generator ────────────────────────────────────────────────────────────
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}
