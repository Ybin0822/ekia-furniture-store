<?php
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Only allow admin users
if (!isLoggedIn() || role($_db, getUserId()) !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

$product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product id']);
    exit;
}

try {
    // Fetch current product row (to know main photo)
    $stmt = $_db->prepare("SELECT photo FROM product WHERE product_id = :id LIMIT 1");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    // Start transaction
    $_db->beginTransaction();

    // 1) Collect additional product_photo rows (extra images)
    $stmt = $_db->prepare("SELECT photo_url FROM product_photo WHERE product_id = :id");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $photoRows = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // 2) Delete cart items referencing this product
    $stmt = $_db->prepare("DELETE FROM cart_item WHERE product_id = :id");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $deletedCartItems = $stmt->rowCount();

    // 3) Delete product_photo rows
    $stmt = $_db->prepare("DELETE FROM product_photo WHERE product_id = :id");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $deletedPhotos = $stmt->rowCount();

    // 4) Delete product_variant rows
    $stmt = $_db->prepare("DELETE FROM product_variant WHERE product_id = :id");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $deletedVariants = $stmt->rowCount();

    // 5) Delete product_review rows
    $stmt = $_db->prepare("DELETE FROM product_review WHERE product_id = :id");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $deletedReviews = $stmt->rowCount();

    // 6) Delete the product row itself
    $stmt = $_db->prepare("DELETE FROM product WHERE product_id = :id");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $deletedProducts = $stmt->rowCount();

    // Commit transaction
    $_db->commit();

    // Files to delete: product main photo + product_photo rows
    $filesToDelete = [];
    if (!empty($product['photo'])) $filesToDelete[] = $product['photo'];
    foreach ($photoRows as $p) {
        if (!empty($p)) $filesToDelete[] = $p;
    }
    // Deduplicate and attempt to unlink
    $filesToDelete = array_values(array_unique($filesToDelete));

    $deletedFiles = [];
    $failedFiles = [];
    foreach ($filesToDelete as $relPath) {
        $full = __DIR__ . '/../../' . ltrim($relPath, '/');
        if (file_exists($full)) {
            if (@unlink($full)) {
                $deletedFiles[] = $relPath;
            } else {
                $failedFiles[] = $relPath;
            }
        }
    }

    // Return detailed report
    echo json_encode([
        'success' => true,
        'message' => 'Product deleted successfully',
        'deleted' => [
            'product_id' => $product_id,
            'products' => $deletedProducts,
            'variants' => $deletedVariants,
            'photos' => $deletedPhotos,
            'reviews' => $deletedReviews,
            'cart_items' => $deletedCartItems,
            'files_deleted' => $deletedFiles,
            'files_failed' => $failedFiles
        ]
    ]);

} catch (Exception $e) {
    if ($_db->inTransaction()) {
        $_db->rollBack();
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

