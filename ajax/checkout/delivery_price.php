<?php
// ajax/checkout/delivery_price.php
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json');

$wilayaId = (int)($_GET['wilaya_id'] ?? 0);
if (!$wilayaId) jsonResponse(false, 'Invalid wilaya.');

$stmt = getPDO()->prepare("SELECT id, name, delivery_price FROM wilayas WHERE id=?");
$stmt->execute([$wilayaId]);
$wilaya = $stmt->fetch();

if (!$wilaya) jsonResponse(false, 'Wilaya not found.');

jsonResponse(true, '', [
    'wilaya_id'      => $wilaya['id'],
    'wilaya_name'    => $wilaya['name'],
    'delivery_price' => (float)$wilaya['delivery_price'],
    'delivery_display' => formatPrice((float)$wilaya['delivery_price']),
]);
