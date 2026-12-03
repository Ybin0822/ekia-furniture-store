<?php
require_once '../../includes/auth.php';
require_once '../includes/function_admin.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['category_name']) || empty(trim($input['category_name']))) {
    echo json_encode([
        'success' => false,
        'message' => 'Category name is required.'
    ]);
    exit;
}

$categoryName = trim($input['category_name']);

try {
    // Check if category already exists
    $checkSql = "SELECT category_id FROM category WHERE name = ?";
    $checkStmt = $_db->prepare($checkSql);
    $checkStmt->execute([$categoryName]);
    
    if ($checkStmt->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'Category already exists.'
        ]);
        exit;
    }
    
    // Insert new category
    $sql = "INSERT INTO category (name, description) VALUES (?, NULL)";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$categoryName]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Category added successfully.',
        'category_id' => $_db->lastInsertId()
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Failed to add category: ' . $e->getMessage()
    ]);
}
?>