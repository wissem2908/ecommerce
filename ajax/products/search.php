<?php
// ajax/products/search.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

$q = sanitize($_GET['q'] ?? '');
if (strlen($q) < 2) jsonResponse(false, 'Query too short.');

$pdo  = getPDO();
$stmt = $pdo->prepare("
    SELECT p.id, p.name, p.slug, p.price, p.discount,
           ROUND(p.price*(1-p.discount/100),2) AS final_price,
           COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image
    FROM products p
    LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
    WHERE (p.name LIKE ? OR p.description LIKE ?) AND p.stock>0
    ORDER BY p.is_featured DESC, p.name
    LIMIT 6
");
$stmt->execute(["%$q%", "%$q%"]);
$rows = $stmt->fetchAll();

$results = array_map(fn($r) => [
    'id'            => $r['id'],
    'name'          => $r['name'],
    'slug'          => $r['slug'],
    'image'         => $r['image'],
    'price_display' => formatPrice((float)$r['final_price']),
], $rows);

jsonResponse(true, '', ['results' => $results]);
