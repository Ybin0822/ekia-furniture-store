<?php
// php/addProduct.php
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

// Check if user is admin
$user_id = getUserId();
if (!$user_id) {
    header("Location: ../../auth/login.php");
    exit;
}

$user_role = role($_db, $user_id);
if ($user_role !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

// Check if form is submitted
if (!is_post()) {
    header("Location: ../product_admin.php");
    exit;
}

try {
    // Start transaction
    $_db->beginTransaction();
    
    // ==================================================
    // 1. Get form data
    // ==================================================
    $product_name = post('product_name');
    $category_id = post('category_id');
    $variant_color = post('variant_color');
    $stock_quantity = post('stock_quantity');
    $short_desc = post('short_desc');
    $description = post('description');
    $price = post('price');
    
    // Validate required fields
    if (empty($product_name) || empty($category_id) || empty($variant_color) || 
        empty($short_desc) || empty($description) || empty($price)) {
        throw new Exception("All required fields must be filled.");
    }
    
    // ==================================================
    // 2. Handle main image upload
    // ==================================================
    $main_image_path = null;

    // Server-side image resizing removed — use CSS to control displayed image sizes on the frontend.
    
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
        $main_image = $_FILES['main_image'];
        
        // Validate file type
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];
        if (!in_array($main_image['type'], $allowed_types)) {
            throw new Exception("Invalid main image file type. Only JPG, PNG, GIF, WEBP, and AVIF are allowed.");
        }
        
        // Validate file size (max 5MB)
        if ($main_image['size'] > 5 * 1024 * 1024) {
            throw new Exception("Main image file size must be less than 5MB.");
        }
        
        // Create slug helper and compute base filename by category + variant color
        function slugify($text) {
            // Convert to ASCII where possible, replace non-alnum characters with underscore
            $text = @iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text;
            $text = preg_replace('/[^\p{L}\p{Nd}_-]+/u', '_', $text);
            $text = preg_replace('/_+/', '_', $text);
            $text = trim($text, '_-');
            $text = strtolower($text);
            return $text;
        }

        // Get category name for filename
        $catStmt = $_db->prepare("SELECT name FROM category WHERE category_id = :id LIMIT 1");
        $catStmt->bindParam(':id', $category_id, PDO::PARAM_INT);
        $catStmt->execute();
        $category_name = $catStmt->fetchColumn() ?: 'category';

        $base_name = slugify($category_name . '_' . $variant_color);

        // Generate filename based on category and variant + unique id (e.g., sofa_dark_grey_ab12cd.avif)
        $extension = pathinfo($main_image['name'], PATHINFO_EXTENSION);
        $unique = uniqid();
        $main_image_filename = $base_name . '_' . $unique . '.' . $extension;
        
        // Set upload directory
        $upload_dir = '../../images/product/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $main_image_destination = $upload_dir . $main_image_filename;
        
        // Move uploaded file (unique filename avoids collisions)
        if (!move_uploaded_file($main_image['tmp_name'], $main_image_destination)) {
            throw new Exception("Failed to upload main image.");
        }

        // Do not perform server-side resizing — use CSS to control display sizes
        $main_image_path = 'images/product/' . $main_image_filename; 
    } else {
        throw new Exception("Main image is required.");
    }
    
    // ==================================================
    // 3. Insert into product table
    // ==================================================
    $sql = "INSERT INTO product (product_name, short_desc, description, price, photo, category_id) 
            VALUES (:product_name, :short_desc, :description, :price, :photo, :category_id)";
    
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':product_name', $product_name);
    $stmt->bindParam(':short_desc', $short_desc);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':photo', $main_image_path);
    $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert product into database.");
    }
    
    // Get the generated product_id
    $product_id = $_db->lastInsertId();
    
    // ==================================================
    // 4. Insert into product_variant table
    // ==================================================
    $sql = "INSERT INTO product_variant (product_id, color, stock_quantity) 
            VALUES (:product_id, :color, :stock_quantity)";
    
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->bindParam(':color', $variant_color);
    $stmt->bindParam(':stock_quantity', $stock_quantity, PDO::PARAM_INT);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert product variant into database.");
    }
    
    // Get the generated variant_id
    $variant_id = $_db->lastInsertId();
    
    // ==================================================
    // 5. Insert main image into product_photo table
    // ==================================================
    $sql = "INSERT INTO product_photo (product_id, photo_url, variant_id) 
            VALUES (:product_id, :photo_url, :variant_id)";
    
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->bindParam(':photo_url', $main_image_path);
    $stmt->bindParam(':variant_id', $variant_id, PDO::PARAM_INT);
    
    if (!$stmt->execute()) {
        throw new Exception("Failed to insert main image into product_photo table.");
    }
    
    // ==================================================
    // 6. Handle additional images upload
    // ==================================================
    // Only proceed if at least one additional image has a non-empty name
    if (isset($_FILES['additional_images']) && array_filter($_FILES['additional_images']['name'])) {
        $additional_images = $_FILES['additional_images'];
        $image_count = count($additional_images['name']);
        
        for ($i = 0; $i < $image_count; $i++) {
            // Skip if no file or error
            if (empty($additional_images['name'][$i]) || $additional_images['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            
            // Validate file type
            $file_type = $additional_images['type'][$i];
            if (!in_array($file_type, $allowed_types)) {
                continue; // Skip invalid files
            }
            
            // Validate file size (max 5MB)
            if ($additional_images['size'][$i] > 5 * 1024 * 1024) {
                continue; // Skip oversized files
            }
            
            // Generate filename using base_name + sequence + unique id (start from 2)
            $extension = pathinfo($additional_images['name'][$i], PATHINFO_EXTENSION);
            $seq = $i + 2; // additional images numbered 2,3,...
            $unique = uniqid();
            $additional_image_filename = $base_name . $seq . '_' . $unique . '.' . $extension;
            
            $additional_image_destination = $upload_dir . $additional_image_filename;
            
            // Move uploaded file
            if (move_uploaded_file($additional_images['tmp_name'][$i], $additional_image_destination)) {
                // Store relative path and insert directly (no server-side resize)
                $additional_image_path = 'images/product/' . $additional_image_filename;

                // Insert into product_photo table (one row per additional image)
                $sql = "INSERT INTO product_photo (product_id, photo_url, variant_id) 
                        VALUES (:product_id, :photo_url, :variant_id)";

                $stmt = $_db->prepare($sql);
                $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
                $stmt->bindParam(':photo_url', $additional_image_path);
                $stmt->bindParam(':variant_id', $variant_id, PDO::PARAM_INT);
                $stmt->execute();
            }
        }
    }
    
    // ==================================================
    // 7. Commit transaction
    // ==================================================
    $_db->commit();
    
    // Set success message
    toast_msg('success', 'Product added successfully!');
    header("Location: ../product_admin.php");
    exit;
    
} catch (Exception $e) {
    // Rollback transaction on error
    if ($_db->inTransaction()) {
        $_db->rollBack();
    }
    
    // Delete uploaded files if any
    if (isset($main_image_path) && file_exists('../' . $main_image_path)) {
        unlink('../' . $main_image_path);
    }
    
    // Set error message
    toast_msg('error', 'Error: ' . $e->getMessage());
    
    // Redirect back to product admin page
    header("Location: ../product_admin.php");
    exit;
}
?>