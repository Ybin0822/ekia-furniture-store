<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';

$user_id = getUserId();
if (!$user_id) {
    echo json_encode([
        'success' => true,
        'inWishlist' => false
    ]);
    exit;
}

$product_id = $_GET['product_id'] ?? null;

if (!$product_id) {
    echo json_encode([
        'success' => false,
        'inWishlist' => false
    ]);
    exit;
}

try {
    $inWishlist = isInWishlist($_db, $user_id, $product_id);
    
    echo json_encode([
        'success' => true,
        'inWishlist' => $inWishlist
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'inWishlist' => false,
        'message' => $e->getMessage()
    ]);
}