<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';

$user_id = getUserId();
if (!$user_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to add items to wishlist',
        'requires_login' => true
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$product_id = $input['product_id'] ?? null;

if (!$product_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product ID'
    ]);
    exit;
}

try {
    $checkStm = $_db->prepare('
        SELECT wishlist_id 
        FROM wishlist 
        WHERE member_id = ? AND product_id = ?
    ');
    $checkStm->execute([$user_id, $product_id]);
    $existing = $checkStm->fetch();
    
    if ($existing) {
        $deleteStm = $_db->prepare('
            DELETE FROM wishlist 
            WHERE wishlist_id = ?
        ');
        $deleteStm->execute([$existing->wishlist_id]);
        
        $updateStm = $_db->prepare('
            UPDATE member 
            SET wished_item_count = GREATEST(0, wished_item_count - 1)
            WHERE member_id = ?
        ');
        $updateStm->execute([$user_id]);
        
        echo json_encode([
            'success' => true,
            'action' => 'removed',
            'message' => 'Removed from wishlist',
            'debug' => [
                'user_id' => $user_id,
                'product_id' => $product_id,
                'wishlist_id' => $existing->wishlist_id
            ]
        ]);
    } else {
        $insertStm = $_db->prepare('
            INSERT INTO wishlist (member_id, product_id, date) 
            VALUES (?, ?, CURDATE())
        ');
        $insertStm->execute([$user_id, $product_id]);
        
        $updateStm = $_db->prepare('
            UPDATE member 
            SET wished_item_count = wished_item_count + 1 
            WHERE member_id = ?
        ');
        $updateStm->execute([$user_id]);
        
        echo json_encode([
            'success' => true,
            'action' => 'added',
            'message' => 'Added to wishlist',
            'debug' => [
                'user_id' => $user_id,
                'product_id' => $product_id
            ]
        ]);
    }
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}