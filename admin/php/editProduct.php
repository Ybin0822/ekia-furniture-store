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

$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
if (!$product_id) {
    toast_msg('error', 'Missing product id.');
    header('Location: ../product_admin.php');
    exit;
}

try {
    // start transaction
    $_db->beginTransaction();

    // fetch current product
    $stmt = $_db->prepare("SELECT * FROM product WHERE product_id = :id LIMIT 1");
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) throw new Exception('Product not found');

    // collect form values
    $product_name = post('product_name');
    $category_id = post('category_id');
    $variant_color = post('variant_color');
    $stock_quantity = post('stock_quantity');
    $short_desc = post('short_desc');
    $description = post('description');
    $price = post('price');
    $variant_id = isset($_POST['variant_id']) && $_POST['variant_id'] !== '' ? (int)$_POST['variant_id'] : null;
    $delete_photos = isset($_POST['delete_photos']) ? (array)$_POST['delete_photos'] : [];

    // basic validation
    if (empty($product_name) || empty($category_id) || empty($variant_color) || 
        empty($short_desc) || empty($description) || empty($price)) {
        throw new Exception('All required fields must be filled.');
    }

    // helper slugify (copied from addProduct)
    function slugify($text) {
        $text = @iconv('UTF-8', 'ASCII//TRANSLIT', $text) ?: $text;
        $text = preg_replace('/[^\p{L}\p{Nd}_-]+/u', '_', $text);
        $text = preg_replace('/_+/', '_', $text);
        $text = trim($text, '_-');
        $text = strtolower($text);
        return $text;
    }

    // get category name
    $catStmt = $_db->prepare("SELECT name FROM category WHERE category_id = :id LIMIT 1");
    $catStmt->bindParam(':id', $category_id, PDO::PARAM_INT);
    $catStmt->execute();
    $category_name = $catStmt->fetchColumn() ?: 'category';
    $base_name = slugify($category_name . '_' . $variant_color);

    // Allowed image types
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];
    $upload_dir = '../../images/product/';
    if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);

    // track newly uploaded files to cleanup on error
    $uploaded_files = [];

    // ==========================
    // Handle main image upload
    // ==========================
    $new_main_path = null;
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] === UPLOAD_ERR_OK) {
        $main_image = $_FILES['main_image'];
        if (!in_array($main_image['type'], $allowed_types)) throw new Exception('Invalid main image file type.');
        if ($main_image['size'] > 5 * 1024 * 1024) throw new Exception('Main image must be less than 5MB.');

        $extension = pathinfo($main_image['name'], PATHINFO_EXTENSION);
        $unique = uniqid();
        $main_image_filename = $base_name . '_' . $unique . '.' . $extension;
        $main_image_destination = $upload_dir . $main_image_filename;
        if (!move_uploaded_file($main_image['tmp_name'], $main_image_destination)) {
            throw new Exception('Failed to upload main image.');
        }
        $new_main_path = 'images/product/' . $main_image_filename;
        $uploaded_files[] = $main_image_destination;
    }

    // ==========================
    // Update product row (basic fields)
    // ==========================
    $sql = "UPDATE product SET product_name = :product_name, short_desc = :short_desc, description = :description, price = :price, category_id = :category_id";
    if ($new_main_path !== null) {
        $sql .= ", photo = :photo";
    }
    $sql .= " WHERE product_id = :product_id";

    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':product_name', $product_name);
    $stmt->bindParam(':short_desc', $short_desc);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
    if ($new_main_path !== null) $stmt->bindParam(':photo', $new_main_path);
    $stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    if (!$stmt->execute()) throw new Exception('Failed to update product');

    // if main image uploaded: update/insert product_photo for main image and remove old main file if necessary
    if ($new_main_path !== null) {
        $old_main = $product['photo'];
        // try to find existing photo row for old_main
        if ($old_main) {
            $ps = $_db->prepare("SELECT photo_id FROM product_photo WHERE product_id = :pid AND photo_url = :url LIMIT 1");
            $ps->bindParam(':pid', $product_id, PDO::PARAM_INT);
            $ps->bindParam(':url', $old_main);
            $ps->execute();
            $oldRow = $ps->fetch(PDO::FETCH_ASSOC);
            if ($oldRow) {
                // update that row to new path and variant association
                $u = $_db->prepare("UPDATE product_photo SET photo_url = :newurl, variant_id = :vid WHERE photo_id = :pid");
                $vidParam = $variant_id !== null ? $variant_id : 0;
                $u->bindParam(':newurl', $new_main_path);
                $u->bindParam(':vid', $vidParam, PDO::PARAM_INT);
                $u->bindParam(':pid', $oldRow['photo_id'], PDO::PARAM_INT);
                $u->execute();
                // delete old file from disk if different
                if ($old_main !== $new_main_path && file_exists('../../' . $old_main)) {
                    @unlink('../../' . $old_main);
                }
            } else {
                // insert new row for main image
                $ins = $_db->prepare("INSERT INTO product_photo (product_id, photo_url, variant_id) VALUES (:pid, :url, :vid)");
                $vidParam = $variant_id !== null ? $variant_id : 0;
                $ins->bindParam(':pid', $product_id, PDO::PARAM_INT);
                $ins->bindParam(':url', $new_main_path);
                $ins->bindParam(':vid', $vidParam, PDO::PARAM_INT);
                $ins->execute();
            }
        } else {
            // no old main recorded, insert new main photo row
            $ins = $_db->prepare("INSERT INTO product_photo (product_id, photo_url, variant_id) VALUES (:pid, :url, :vid)");
            $vidParam = $variant_id !== null ? $variant_id : 0;
            $ins->bindParam(':pid', $product_id, PDO::PARAM_INT);
            $ins->bindParam(':url', $new_main_path);
            $ins->bindParam(':vid', $vidParam, PDO::PARAM_INT);
            $ins->execute();
        }
    }

    // ==========================
    // Handle delete_photos[] from the form
    // ==========================
    foreach ($delete_photos as $del) {
        $del = trim($del);
        if ($del === '') continue;
        // delete DB row(s) for this photo
        $d = $_db->prepare("DELETE FROM product_photo WHERE product_id = :pid AND photo_url = :url");
        $d->bindParam(':pid', $product_id, PDO::PARAM_INT);
        $d->bindParam(':url', $del);
        $d->execute();

        // if deleted photo was current product main photo, clear product.photo
        if ($product['photo'] && $del === $product['photo']) {
            $c = $_db->prepare("UPDATE product SET photo = NULL WHERE product_id = :pid");
            $c->bindParam(':pid', $product_id, PDO::PARAM_INT);
            $c->execute();
        }

        // remove file from disk if exists
        if (file_exists('../../' . $del)) {
            @unlink('../../' . $del);
        }
    }

    // ==========================
    // Update or insert variant
    // ==========================
    if ($variant_id !== null) {
        // check exists
        $vs = $_db->prepare("SELECT variant_id FROM product_variant WHERE variant_id = :vid LIMIT 1");
        $vs->bindParam(':vid', $variant_id, PDO::PARAM_INT);
        $vs->execute();
        if ($vs->fetch(PDO::FETCH_ASSOC)) {
            $u = $_db->prepare("UPDATE product_variant SET color = :color, stock_quantity = :stock WHERE variant_id = :vid");
            $u->bindParam(':color', $variant_color);
            $u->bindParam(':stock', $stock_quantity, PDO::PARAM_INT);
            $u->bindParam(':vid', $variant_id, PDO::PARAM_INT);
            $u->execute();
        } else {
            // insert new variant and use its id for future photo inserts
            $ins = $_db->prepare("INSERT INTO product_variant (product_id, color, stock_quantity) VALUES (:pid, :color, :stock)");
            $ins->bindParam(':pid', $product_id, PDO::PARAM_INT);
            $ins->bindParam(':color', $variant_color);
            $ins->bindParam(':stock', $stock_quantity, PDO::PARAM_INT);
            $ins->execute();
            $variant_id = $_db->lastInsertId();
        }
    } else {
        // no variant_id provided -> create a new one
        $ins = $_db->prepare("INSERT INTO product_variant (product_id, color, stock_quantity) VALUES (:pid, :color, :stock)");
        $ins->bindParam(':pid', $product_id, PDO::PARAM_INT);
        $ins->bindParam(':color', $variant_color);
        $ins->bindParam(':stock', $stock_quantity, PDO::PARAM_INT);
        $ins->execute();
        $variant_id = $_db->lastInsertId();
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
            $additional_image_filename = $base_name . $seq . '_' . $unique . '.' . $extension;
            $dest = $upload_dir . $additional_image_filename;
            if (move_uploaded_file($additional_images['tmp_name'][$i], $dest)) {
                $path = 'images/product/' . $additional_image_filename;
                $ins = $_db->prepare("INSERT INTO product_photo (product_id, photo_url, variant_id) VALUES (:pid, :url, :vid)");
                $ins->bindParam(':pid', $product_id, PDO::PARAM_INT);
                $ins->bindParam(':url', $path);
                $vidParam = $variant_id !== null ? $variant_id : 0;
                $ins->bindParam(':vid', $vidParam, PDO::PARAM_INT);
                $ins->execute();
                $uploaded_files[] = $dest;
            }
        }
    }

    // commit
    $_db->commit();

    toast_msg('success', 'Product updated successfully.');
    header('Location: ../product_admin.php');
    exit;

} catch (Exception $e) {
    if ($_db->inTransaction()) $_db->rollBack();
    // cleanup uploaded files
    if (!empty($uploaded_files)) {
        foreach ($uploaded_files as $f) {
            if (file_exists($f)) @unlink($f);
        }
    }
    toast_msg('error', 'Error: ' . $e->getMessage());
    header('Location: ../product_admin.php');
    exit;
}

