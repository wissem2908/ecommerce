<?php
// ajax/products/recently_viewed.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

$idsRaw = sanitize($_GET['ids'] ?? '');
if (!$idsRaw) jsonResponse(false, 'No IDs provided.');

$ids = array_filter(array_map('intval', explode(',', $idsRaw)));
if (empty($ids)) jsonResponse(false, 'No valid IDs.');

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$pdo  = getPDO();
$stmt = $pdo->prepare("
    SELECT p.*, c.name AS cat_name, c.slug AS cat_slug,
           COALESCE(pi.image_path,'assets/images/placeholder.jpg') AS image,
           ROUND(p.price*(1-p.discount/100),2) AS final_price,
           (SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.id) AS avg_rating,
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id) AS review_count
    FROM products p
    LEFT JOIN categories c ON c.id=p.category_id
    LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1
    WHERE p.id IN ($placeholders) AND p.stock>0
    LIMIT 8
");
$stmt->execute($ids);
$products = $stmt->fetchAll();

if (empty($products)) jsonResponse(false, 'No products found.');

// Build HTML
ob_start();
foreach ($products as $p):
    $finalPrice = (float)$p['final_price'];
    $hasDisc    = $p['discount'] > 0;
    $stars      = round((float)($p['avg_rating'] ?? 0));
?>
<div class="col-6 col-md-3" data-aos="fade-up">
  <?php include __DIR__ . '/../../includes/product_card.php'; ?>
</div>
<?php endforeach;
$html = ob_get_clean();

jsonResponse(true, '', ['html' => $html]);
