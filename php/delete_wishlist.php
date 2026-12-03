<?php
header('Content-Type: application/json');
require_once '../includes/auth.php';

$user_id = getUserId();
if (!$user_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login first'
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$wishlist_ids = $input['wishlist_ids'] ?? [];

if (empty($wishlist_ids)) {
    echo json_encode([
        'success' => false,
        'message' => 'No items selected'
    ]);
    exit;
}

try {
    $placeholders = str_repeat('?,', count($wishlist_ids) - 1) . '?';
    
    $deleteStm = $_db->prepare("
        DELETE FROM wishlist 
        WHERE wishlist_id IN ($placeholders) 
        AND member_id = ?
    ");
    
    $params = array_merge($wishlist_ids, [$user_id]);
    $deleteStm->execute($params);
    
    $deletedCount = $deleteStm->rowCount();
    
    if ($deletedCount > 0) {
        $updateStm = $_db->prepare('
            UPDATE member 
            SET wished_item_count = wished_item_count - ? 
            WHERE member_id = ?
        ');
        $updateStm->execute([$deletedCount, $user_id]);
    }
    
    echo json_encode([
        'success' => true,
        'message' => $deletedCount . ' item(s) removed from wishlist',
        'deleted_count' => $deletedCount
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}