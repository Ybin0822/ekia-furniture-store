<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'suggestions' => []]);
    exit;
}

try {
    $sql = "SELECT p.product_id, p.product_name, p.photo, p.price, c.name as category_name
            FROM product p
            LEFT JOIN category c ON p.category_id = c.category_id
            WHERE p.product_name LIKE :query
            LIMIT 8";
    
    $stmt = $_db->prepare($sql);
    $stmt->execute([':query' => '%' . $query . '%']);
    $products = $stmt->fetchAll(PDO::FETCH_OBJ);
    
    $suggestions = [];
    foreach ($products as $p) {
        $suggestions[] = [
            'product_id' => $p->product_id,
            'product_name' => $p->product_name,
            'photo' => $p->photo,
            'price' => (float)$p->price,
            'category_name' => $p->category_name
        ];
    }
    
    echo json_encode(['success' => true, 'suggestions' => $suggestions]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}