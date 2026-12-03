<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';

$user_id = getUserId();

if (!$user_id) {
    echo json_encode(['success' => true, 'wishlist' => []]);
    exit;
}

$product_ids = $_POST['product_ids'] ?? [];

if (empty($product_ids)) {
    echo json_encode(['success' => true, 'wishlist' => []]);
    exit;
}

try {
    $product_ids = array_map('intval', $product_ids);
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));

    $stm = $_db->prepare("
        SELECT product_id 
        FROM wishlist 
        WHERE member_id = ? AND product_id IN ($placeholders)
    ");

    $params = array_merge([$user_id], $product_ids);
    $stm->execute($params);

    $wishlist = $stm->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        'success' => true,
        'wishlist' => array_map('intval', $wishlist)
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}