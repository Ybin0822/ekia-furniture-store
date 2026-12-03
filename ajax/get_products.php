<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
header('Content-Type: application/json');

// Accept GET params: sort, category[], search
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'none';
$categories = isset($_GET['category']) ? (array)$_GET['category'] : [];
$search = isset($_GET['search']) ? trim($_GET['search']) : ''; 

try {
    $products = getProducts($_db, $sort, $categories, $search);
    $out = [];
    foreach ($products as $p) {
        $out[] = [
            'product_id' => (int)$p->product_id,
            'product_name' => $p->product_name,
            'short_desc' => $p->short_desc,
            'price' => (float)$p->price,
            'photo' => $p->photo,
            'avg_rating' => isset($p->avg_rating) ? (float)$p->avg_rating : 0,
            'review_count' => isset($p->review_count) ? (int)$p->review_count : 0,
            'variant_color' => $p->variant_color ?? null,
            'first_variant_id' => isset($p->first_variant_id) ? (int)$p->first_variant_id : null 
        ];
    }

    echo json_encode([
        'success' => true,
        'total' => count($out),
        'products' => $out
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}