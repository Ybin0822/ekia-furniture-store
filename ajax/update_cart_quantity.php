<?php
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Check if user is logged in
$user_id = getUserId();
if ($user_id == 0) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get POST data
$cart_item_id = isset($_POST['cart_item_id']) ? (int)$_POST['cart_item_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;

// Validate
if ($cart_item_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']);
    exit;
}

try {
    // Update quantity
    $stmt = $_db->prepare("UPDATE cart_item SET quantity = ? WHERE cart_item_id = ?");
    $success = $stmt->execute([$quantity, $cart_item_id]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Quantity updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>