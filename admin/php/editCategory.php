<?php
require_once '../../includes/auth.php';
require_once '../includes/function_admin.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['category_id']) || !isset($input['category_name'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Category ID and name are required.'
    ]);
    exit;
}

$categoryId = (int)$input['category_id'];
$categoryName = trim($input['category_name']);

if (empty($categoryName)) {
    echo json_encode([
        'success' => false,
        'message' => 'Category name cannot be empty.'
    ]);
    exit;
}

try {
    // Check if category exists
    $checkSql = "SELECT category_id FROM category WHERE category_id = ?";
    $checkStmt = $_db->prepare($checkSql);
    $checkStmt->execute([$categoryId]);
    
    if (!$checkStmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Category not found.'
        ]);
        exit;
    }
    
    // Check if new name already exists (excluding current category)
    $dupSql = "SELECT category_id FROM category WHERE name = ? AND category_id != ?";
    $dupStmt = $_db->prepare($dupSql);
    $dupStmt->execute([$categoryName, $categoryId]);
    
    if ($dupStmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'A category with this name already exists.'
        ]);
        exit;
    }
    
    // Update category
    $sql = "UPDATE category SET name = ? WHERE category_id = ?";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$categoryName, $categoryId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Category updated successfully.'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to update category: ' . $e->getMessage()
    ]);
}
?>