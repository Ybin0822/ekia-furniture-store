<?php
function getAllProductVariant($_db) {
    $sql = "SELECT DISTINCT color FROM product_variant ORDER BY color ASC";
    $stmt = $_db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function getAllCategoriesAdmin($_db) {
    try {
        $sql = "SELECT category_id, name, description FROM category ORDER BY name ASC";
        $result = $_db->query($sql);
        
        $categories = [];
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $categories[] = [
                'category_id' => $row['category_id'],
                'name' => $row['name'],
                'description' => $row['description']
            ];
        }
        
        return [
            'success' => true,
            'categories' => $categories
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Failed to fetch categories: ' . $e->getMessage()
        ];
    }
}

function getProductWithDetails($_db, $product_id) {
    try {
        if ($product_id <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid product id'
            ];
        }

        $stmt = $_db->prepare("SELECT * FROM product WHERE product_id = :id LIMIT 1");
        $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            return [
                'success' => false,
                'message' => 'Product not found'
            ];
        }

        $stmt = $_db->prepare("SELECT * FROM product_variant WHERE product_id = :id");
        $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $variants = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $_db->prepare("SELECT * FROM product_photo WHERE product_id = :id");
        $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $byVariant = [];
        foreach ($photos as $p) {
            $vid = $p['variant_id'] ? (int)$p['variant_id'] : 0;
            if (!isset($byVariant[$vid])) {
                $byVariant[$vid] = [];
            }
            $byVariant[$vid][] = $p['photo_url'];
        }

        $main_variant_id = null;
        foreach ($photos as $p) {
            if ($p['photo_url'] === $product['photo']) {
                $main_variant_id = $p['variant_id'] ? (int)$p['variant_id'] : 0;
                break;
            }
        }

        return [
            'success' => true,
            'product' => $product,
            'variants' => $variants,
            'photos' => $byVariant,
            'main_variant_id' => $main_variant_id
        ];

    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

?>