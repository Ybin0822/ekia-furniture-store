<?php
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

if (!isLoggedIn() || role($_db, getUserId()) !== 'admin') {
    http_response_code(403);
    die('Access denied');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    toast_msg('error', 'Invalid request method.');
    header('Location: ../product_admin.php');
    exit;
}

$variant_id = isset($_POST['variant_id']) ? (int)$_POST['variant_id'] : 0;
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;

if (!$variant_id || !$product_id) {
    toast_msg('error', 'Missing variant or product id.');
    header('Location: ../product_admin.php');
    exit;
}

try {
    // start transaction
    $_db->beginTransaction();

    // fetch current variant
    $stmt = $_db->prepare("SELECT * FROM product_variant WHERE variant_id = :vid AND product_id = :pid LIMIT 1");
    $stmt->bindParam(':vid', $variant_id, PDO::PARAM_INT);
    $stmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $variant = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$variant) throw new Exception('Variant not found');

    // fetch product info for category name
    $pStmt = $_db->prepare("SELECT p.*, c.name as category_name FROM product p LEFT JOIN category c ON p.category_id = c.category_id WHERE p.product_id = :pid LIMIT 1");
    $pStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
    $pStmt->execute();
    $product = $pStmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) throw new Exception('Product not found');

    // collect form values
    $variant_color = post('variant_color');
    $stock_quantity = post('stock_quantity');
    $delete_photos = isset($_POST['delete_photos']) ? (array)$_POST['delete_photos'] : [];

    // basic validation
    if (empty($variant_color) || $stock_quantity === '' || $stock_quantity === null) {
        throw new Exception('Variant color and stock quantity are required.');
    }

    // helper slugify
    function slugify($text) {
        $text = @iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text;
        $text = preg_replace('/[^\p{L}\p{Nd}_-]+/u', '_', $text);
        $text = preg_replace('/_+/', '_', $text);
        $text = trim($text, '_-');
        $text = strtolower($text);
        return $text;
    }

    $category_name = $product['category_name'] ?: 'category';
    $base_name = slugify($category_name . '_' . $variant_color);

    // Allowed image types
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];
    $upload_dir = '../../images/product/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

    // track newly uploaded files to cleanup on error
    $uploaded_files = [];

    // ==========================
    // Update variant color and stock
    // ==========================
    $updateStmt = $_db->prepare("UPDATE product_variant SET color = :color, stock_quantity = :stock WHERE variant_id = :vid");
    $updateStmt->bindParam(':color', $variant_color);
    $updateStmt->bindParam(':stock', $stock_quantity, PDO::PARAM_INT);
    $updateStmt->bindParam(':vid', $variant_id, PDO::PARAM_INT);
    if (!$updateStmt->execute()) throw new Exception('Failed to update variant');

    // ==========================
    // Handle main image upload
    // ==========================
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
        $main_image = $_FILES['main_image'];
        if (!in_array($main_image['type'], $allowed_types)) throw new Exception('Invalid main image file type.');
        if ($main_image['size'] > 5 * 1024 * 1024) throw new Exception('Main image must be less than 5MB.');

        $extension = pathinfo($main_image['name'], PATHINFO_EXTENSION);
        $unique = uniqid();
        $main_image_filename = $base_name . '_main_' . $unique . '.' . $extension;
        $main_image_destination = $upload_dir . $main_image_filename;
        
        if (!move_uploaded_file($main_image['tmp_name'], $main_image_destination)) {
            throw new Exception('Failed to upload main image.');
        }
        
        $new_main_path = 'images/product/' . $main_image_filename;
        $uploaded_files[] = $main_image_destination;

        // Get the first photo for this variant (if exists) and update it, otherwise insert new
        $photoStmt = $_db->prepare("SELECT photo_id, photo_url FROM product_photo WHERE product_id = :pid AND variant_id = :vid ORDER BY photo_id ASC LIMIT 1");
        $photoStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
        $photoStmt->bindParam(':vid', $variant_id, PDO::PARAM_INT);
        $photoStmt->execute();
        $firstPhoto = $photoStmt->fetch(PDO::FETCH_ASSOC);

        if ($firstPhoto) {
            // Update existing first photo
            $updatePhotoStmt = $_db->prepare("UPDATE product_photo SET photo_url = :url WHERE photo_id = :photo_id");
            $updatePhotoStmt->bindParam(':url', $new_main_path);
            $updatePhotoStmt->bindParam(':photo_id', $firstPhoto['photo_id'], PDO::PARAM_INT);
            $updatePhotoStmt->execute();

            // Delete old file from disk
            $old_path = $firstPhoto['photo_url'];
            if ($old_path && file_exists('../../' . $old_path)) {
                @unlink('../../' . $old_path);
            }
        } else {
            // Insert new photo
            $insertPhotoStmt = $_db->prepare("INSERT INTO product_photo (product_id, photo_url, variant_id) VALUES (:pid, :url, :vid)");
            $insertPhotoStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
            $insertPhotoStmt->bindParam(':url', $new_main_path);
            $insertPhotoStmt->bindParam(':vid', $variant_id, PDO::PARAM_INT);
            $insertPhotoStmt->execute();
        }
    }

    // ==========================
    // Handle delete_photos[] from the form
    // ==========================
    foreach ($delete_photos as $del) {
        $del = trim($del);
        if ($del === '') continue;
        
        // Delete DB row(s) for this photo belonging to this variant
        $delStmt = $_db->prepare("DELETE FROM product_photo WHERE product_id = :pid AND variant_id = :vid AND photo_url = :url");
        $delStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
        $delStmt->bindParam(':vid', $variant_id, PDO::PARAM_INT);
        $delStmt->bindParam(':url', $del);
        $delStmt->execute();

        // Remove file from disk if exists
        if (file_exists('../../' . $del)) {
            @unlink('../../' . $del);
        }
    }

    // ==========================
    // Handle additional_images[] upload
    // ==========================
    if (isset($_FILES['additional_images']) && array_filter($_FILES['additional_images']['name'])) {
        $additional_images = $_FILES['additional_images'];
        $image_count = count($additional_images['name']);
        
        for ($i = 0; $i < $image_count; $i++) {
            if (empty($additional_images['name'][$i]) || $additional_images['error'][$i] !== UPLOAD_ERR_OK) continue;
            
            $file_type = $additional_images['type'][$i];
            if (!in_array($file_type, $allowed_types)) continue;
            if ($additional_images['size'][$i] > 5 * 1024 * 1024) continue;
            
            $extension = pathinfo($additional_images['name'][$i], PATHINFO_EXTENSION);
            $seq = $i + 2; // numbering
            $unique = uniqid();
            $additional_image_filename = $base_name . '_' . $seq . '_' . $unique . '.' . $extension;
            $dest = $upload_dir . $additional_image_filename;
            
            if (move_uploaded_file($additional_images['tmp_name'][$i], $dest)) {
                $path = 'images/product/' . $additional_image_filename;
                $insertStmt = $_db->prepare("INSERT INTO product_photo (product_id, photo_url, variant_id) VALUES (:pid, :url, :vid)");
                $insertStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
                $insertStmt->bindParam(':url', $path);
                $insertStmt->bindParam(':vid', $variant_id, PDO::PARAM_INT);
                $insertStmt->execute();
                $uploaded_files[] = $dest;
            }
        }
    }

    // commit
    $_db->commit();

    toast_msg('success', 'Variant updated successfully.');
    header('Location: ../product_admin.php');
    exit;

} catch (Exception $e) {
    if ($_db->inTransaction()) $_db->rollBack();
    
    // cleanup uploaded files on error
    if (!empty($uploaded_files)) {
        foreach ($uploaded_files as $f) {
            if (file_exists($f)) @unlink($f);
        }
    }
    
    toast_msg('error', 'Error: ' . $e->getMessage());
    header('Location: ../product_admin.php');
    exit;
}