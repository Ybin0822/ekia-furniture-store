<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$user_id = getUserId();

// Check if user is logged in
if ($user_id == 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login to add items to cart',
        'redirect' => ''
    ]);
    exit;
}

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$variant_id = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

// ✅ VALIDATION
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit;
}

// ✅ CRITICAL: variant_id is required and must be valid
if ($variant_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Product variant is required. Please refresh the page and try again.']);
    exit;
}

if ($quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid quantity']);
    exit;
}

try {
    // ✅ Verify the variant exists and belongs to this product
    $stmt = $_db->prepare("
        SELECT pv.variant_id, pv.stock_quantity 
        FROM product_variant pv 
        WHERE pv.variant_id = ? AND pv.product_id = ?
    ");
    $stmt->execute([$variant_id, $product_id]);
    $variant = $stmt->fetch(PDO::FETCH_OBJ);
    
    if (!$variant) {
        echo json_encode(['success' => false, 'message' => 'Invalid product variant. Please refresh and try again.']);
        exit;
    }
    
    // Check stock availability
    if ($variant->stock_quantity < $quantity) {
        echo json_encode(['success' => false, 'message' => 'Insufficient stock. Only ' . $variant->stock_quantity . ' available.']);
        exit;
    }
    
    // Get or create cart
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE member_id = ?");
    $stmt->execute([$user_id]);
    $cart = $stmt->fetch(PDO::FETCH_OBJ);
    
    if (!$cart) {
        // Create new cart
        $stmt = $_db->prepare("INSERT INTO cart (member_id) VALUES (?)");
        $stmt->execute([$user_id]);
        $cart_id = $_db->lastInsertId();
    } else {
        $cart_id = $cart->cart_id;
    }
    
    // Check if item already exists in cart (same product AND same variant)
    $stmt = $_db->prepare("
        SELECT cart_item_id, quantity 
        FROM cart_item 
        WHERE cart_id = ? AND product_id = ? AND variant_id = ?
    ");
    $stmt->execute([$cart_id, $product_id, $variant_id]);
    $existing = $stmt->fetch(PDO::FETCH_OBJ);
    
    if ($existing) {
        // Update quantity
        $new_qty = $existing->quantity + $quantity;
        
        // Check if new quantity exceeds stock
        if ($new_qty > $variant->stock_quantity) {
            echo json_encode([
                'success' => false, 
                'message' => 'Cannot add more. Stock limit: ' . $variant->stock_quantity . '. Current in cart: ' . $existing->quantity
            ]);
            exit;
        }
        
        $stmt = $_db->prepare("UPDATE cart_item SET quantity = ? WHERE cart_item_id = ?");
        $stmt->execute([$new_qty, $existing->cart_item_id]);
        $message = 'Cart updated! Quantity increased to ' . $new_qty . '.';
    } else {
        // Insert new item - NOW with validated variant_id
        $stmt = $_db->prepare("
            INSERT INTO cart_item (cart_id, product_id, variant_id, quantity) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$cart_id, $product_id, $variant_id, $quantity]);
        $message = 'Item added to cart successfully!';
    }
    
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (PDOException $e) {
    // Log the error for debugging
    error_log("Add to cart error: " . $e->getMessage());
    
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>