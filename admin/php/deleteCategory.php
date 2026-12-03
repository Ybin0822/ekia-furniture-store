<?php
require_once '../../includes/auth.php';
require_once '../includes/function_admin.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['category_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Category ID is required.'
    ]);
    exit;
}

$categoryId = (int)$input['category_id'];

try {
    // Check if category has products
    $checkSql = "SELECT COUNT(*) as product_count FROM product WHERE category_id = ?";
    $checkStmt = $_db->prepare($checkSql);
    $checkStmt->execute([$categoryId]);
    $result = $checkStmt->fetch();
    
    if ($result->product_count > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Cannot delete category. It has ' . $result->product_count . ' product(s) associated with it. Please reassign or delete the products first.'
        ]);
        exit;
    }
    
    // Delete category
    $sql = "DELETE FROM category WHERE category_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$categoryId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true,
            'message' => 'Category deleted successfully.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Category not found or already deleted.'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete category: ' . $e->getMessage()
    ]);
}
?>