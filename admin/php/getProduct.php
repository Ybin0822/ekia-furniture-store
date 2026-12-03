<?php
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../includes/function_admin.php';

header('Content-Type: application/json');

// 权限验证
if (!isLoggedIn() || role($_db, getUserId()) !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// 获取产品 ID
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

// 调用函数并返回结果
$result = getProductWithDetails($_db, $product_id);
echo json_encode($result);
?>