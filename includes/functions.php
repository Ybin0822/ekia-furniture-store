<?php
// ============================================================================
// Cookies functions (LJQ)
// ============================================================================
function isCookieEnabled() {
    return count($_COOKIE) > 0;
}
function setCookieFunc($name, $value, $days = 30) {
    $expire = time() + ($days * 24 * 60 * 60);
    setcookie($name, $value, $expire, "/", "", true, true);
}
function getCookie($name) {
    return isset($_COOKIE[$name]) ? $_COOKIE[$name] : null;
}

function setRememberMeCookie($remember_me, $_db, $user_id) {
    if ($remember_me) {
        // randomly generate token
        $token = bin2hex(random_bytes(32));

        $expiry = time() + 30*24*60*60;

        // set cookie
        setCookieFunc("remember_token", $token, 30);

        // set session
        session('user_id', $user_id);

        // insert database
        $sql = "UPDATE user SET remember_me_cookie = :token, remember_expire = :exp WHERE user_id = :id";
        $stmt = $_db->prepare($sql);
        $stmt->bindParam(':token', $token);
        $stmt->bindParam(':exp', $expiry);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();
    }else {
        // remove cookie
        setCookieFunc("remember_token", "", -1);

        // remove database record
        $sql = "UPDATE user SET remember_me_cookie = NULL, remember_expire = NULL WHERE user_id = :id";
        $stmt = $_db->prepare($sql);
        $stmt->bindParam(':id', $user_id);
        $stmt->execute();

        session('user_id', $user_id);
    }
}

function removeRememberMeCookie($_db, $user_id) {
    if($user_id) {
        setCookieFunc("remember_token", "", -1);

        $sql = "UPDATE user SET remember_me_cookie = NULL, remember_expire = NULL WHERE user_id = :id";
        $stmt = $_db->prepare($sql);
        $stmt->execute([':id' => $user_id]);
    }
}

// ============================================================================
// General Page Functions
// ============================================================================
// --------------------------------LJQ-------------------------------------------
// Is GET request?
function is_get() {
    return $_SERVER['REQUEST_METHOD'] == 'GET';
}

// Is POST request?
function is_post() {
    return $_SERVER['REQUEST_METHOD'] == 'POST';
}

// Obtain GET parameter
function get($key, $value = null) {
    $value = $_GET[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value); // if is array, trim each element, else trim the single value
}

// Obtain POST parameter
function post($key, $value = null) {
    $value = $_POST[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

// Obtain REQUEST (GET and POST) parameter
function req($key, $value = null) {
    $value = $_REQUEST[$key] ?? $value;
    return is_array($value) ? array_map('trim', $value) : trim($value);
}

function session($key, $value = null) {
    // set
    if (func_num_args() === 2) {
        $_SESSION[$key] = $value;
        return;
    }

    // get
    $val = $_SESSION[$key] ?? null;

    if (is_array($val)) {
        return array_map(function($v) {
            return is_string($v) ? trim($v) : $v;
        }, $val);
    }

    if (is_string($val)) {
        return trim($val);
    }

    return $val;
}

// Set or Get Toast Message
function toast_msg($key, $value = null) {
    if ($value != null) {
        $_SESSION["$key"] = $value;
    }
    else{
        $value = $_SESSION["$key"] ?? null;
        unset($_SESSION["$key"]);
        return $value;
    }
}
// ------------------------------------------------------------------------------
// ==============================================================================
// Database validation
// ==============================================================================
// --------------------------------LJQ-------------------------------------------
function is_duplicated($db, $column, $value, $table) {
    $sql = "SELECT COUNT(*) FROM `$table` WHERE `$column` = :value";

    $stmt = $db->prepare($sql);
    $stmt->bindParam(':value', $value);
    $stmt->execute();

    return $stmt->fetchColumn() > 1;
}

function role($db, $user_id) {
    $sql = "SELECT role
            FROM user
            WHERE user_id = :id
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_OBJ);
    return $result->role;
}
// ------------------------------------------------------------------------------
// ==============================================================================
// Database Operations
// ==============================================================================
// --------------------------------LJQ-------------------------------------------
function getMemberDetails($_db, $user_id) {
    updateReviewCount($_db, $user_id);
    updateOrderCount($_db, $user_id);
    updateWishlistCount($_db, $user_id);
    updateBrowsedItemCount($_db, $user_id);
    //updateEarnedPoints($_db, $user_id);

    $sql = "SELECT u.*, m.*
            FROM member AS m
            JOIN user AS u
                ON u.user_id = m.member_id
            WHERE m.member_id = :id
            LIMIT 1";

    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_OBJ);

    if ($result) {
        return $result;
    }

    $sql = "SELECT *
            FROM user
            WHERE user_id = :id AND role = 'member'
            LIMIT 1";

    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_OBJ);
}


function getAdminDetails($_db, $user_id) {
    $sql = "SELECT *
            FROM user
            WHERE user_id = :id AND role = 'admin'
            LIMIT 1";

    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetch(PDO::FETCH_OBJ);
}
function updateReviewCount(PDO $db, $member_id) {
    // 1. get review_count from product_review
    $sql1 = "SELECT COUNT(*) AS total FROM product_review WHERE member_id = :member_id";
    $stmt1 = $db->prepare($sql1);
    $stmt1->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt1->execute();
    $result = $stmt1->fetch(PDO::FETCH_OBJ);
    $count = $result->total;

    // 2. update review_count in member
    $sql2 = "UPDATE member SET review_count = :count WHERE member_id = :member_id";
    $stmt2 = $db->prepare($sql2);
    $stmt2->bindParam(':count', $count, PDO::PARAM_INT);
    $stmt2->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt2->execute();
}

function updateOrderCount(PDO $db, $member_id) {
    // 1. Count orders
    $sql1 = "SELECT COUNT(*) AS total FROM orders WHERE member_id = :member_id";
    $stmt1 = $db->prepare($sql1);
    $stmt1->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt1->execute();
    $count = $stmt1->fetch(PDO::FETCH_OBJ)->total;

    // 2. Update into member table
    $sql2 = "UPDATE member SET order_count = :count WHERE member_id = :member_id";
    $stmt2 = $db->prepare($sql2);
    $stmt2->bindParam(':count', $count, PDO::PARAM_INT);
    $stmt2->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt2->execute();
}

function updateWishlistCount(PDO $db, $member_id) {
    // 1. Count wishlisted items
    $sql1 = "SELECT COUNT(*) AS total FROM wishlist WHERE member_id = :member_id";
    $stmt1 = $db->prepare($sql1);
    $stmt1->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt1->execute();
    $count = $stmt1->fetch(PDO::FETCH_OBJ)->total;

    // 2. Update into member
    $sql2 = "UPDATE member SET wished_item_count = :count WHERE member_id = :member_id";
    $stmt2 = $db->prepare($sql2);
    $stmt2->bindParam(':count', $count, PDO::PARAM_INT);
    $stmt2->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt2->execute();
}

function updateBrowsedItemCount(PDO $db, $member_id) {
    // 1. Count browsed items
    $sql1 = "SELECT COUNT(*) AS total FROM browse_history WHERE member_id = :member_id";
    $stmt1 = $db->prepare($sql1);
    $stmt1->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt1->execute();
    $count = $stmt1->fetch(PDO::FETCH_OBJ)->total;

    // 2. Update into member
    $sql2 = "UPDATE member SET browsed_item_count = :count WHERE member_id = :member_id";
    $stmt2 = $db->prepare($sql2);
    $stmt2->bindParam(':count', $count, PDO::PARAM_INT);
    $stmt2->bindParam(':member_id', $member_id, PDO::PARAM_INT);
    $stmt2->execute();
}

// function updateEarnedPoints(PDO $db, $member_id) {
//     // 1. Sum all earned_points from orders table
//     $sql1 = "SELECT COALESCE(SUM(earned_points), 0) AS total 
//              FROM orders
//              WHERE member_id = :member_id";
//     $stmt1 = $db->prepare($sql1);
//     $stmt1->bindParam(':member_id', $member_id, PDO::PARAM_INT);
//     $stmt1->execute();
//     $result = $stmt1->fetch(PDO::FETCH_OBJ);
//     $totalPoints = $result->total;

//     // 2. Update the total_points in member table
//     $sql2 = "UPDATE member 
//              SET reward_points = :totalPoints 
//              WHERE member_id = :member_id";
//     $stmt2 = $db->prepare($sql2);
//     $stmt2->bindParam(':totalPoints', $totalPoints, PDO::PARAM_INT);
//     $stmt2->bindParam(':member_id', $member_id, PDO::PARAM_INT);
//     $stmt2->execute();
// }
// ---------------------------------------------------------------------------------------
function getSelectedAddress($db, $member_id) {
    // choose the selected
    $sql = "SELECT * FROM delivery_address 
            WHERE member_id = :mid 
            AND status = 'selected'
            LIMIT 1";

    $stmt = $db->prepare($sql);
    $stmt->bindParam(':mid', $member_id, PDO::PARAM_INT);
    $stmt->execute();
    $selected = $stmt->fetch(PDO::FETCH_OBJ);
    

    if ($selected) {
        return $selected;
    }

    // if no default address, choose the top
    $sql2 = "SELECT * FROM delivery_address 
             WHERE member_id = :mid 
             ORDER BY delivery_addr_id ASC
             LIMIT 1";

    $stmt = $db->prepare($sql2);
    $stmt->bindParam(':mid', $member_id, PDO::PARAM_INT);
    $stmt->execute();
    $fallback = $stmt->fetch(PDO::FETCH_OBJ);

    if ($fallback) {
        return $fallback;
    }

    // no address at all
    return null;
}

// get all addresses
function getAllAddresses($db, $member_id) {
    $sql = "SELECT * FROM delivery_address 
            WHERE member_id = :mid
            ORDER BY status DESC, delivery_addr_id ASC";

    $stmt = $db->prepare($sql);
    $stmt->bindParam(':mid', $member_id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

// get all phones
function getAllPhoneNo($db) {
    $sql = "SELECT phone_number FROM user";

    $stmt = $db->prepare($sql);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
}

function recordBrowsedItem(PDO $_db, int $member_id, int $product_id)
{
    // 1. Insert or update browse history time
    $sql = "
        INSERT INTO browse_history (member_id, product_id, browse_date_time)
        VALUES (:member_id, :product_id, NOW())
        ON DUPLICATE KEY UPDATE browse_date_time = NOW()
    ";

    $stmt = $_db->prepare($sql);
    $stmt->bindValue(':member_id', $member_id, PDO::PARAM_INT);
    $stmt->bindValue(':product_id', $product_id, PDO::PARAM_INT);
    $stmt->execute();

    // 2. Update browsed_item_count
    $sql = "
        UPDATE member
        SET browsed_item_count = (
            SELECT COUNT(*) FROM browse_history WHERE member_id = :member_id
        )
        WHERE member_id = :member_id
    ";

    $stmt = $_db->prepare($sql);
    $stmt->bindValue(':member_id', $member_id, PDO::PARAM_INT);
    $stmt->execute();
}

// ------------------------------------------------------------------------------
// ==============================================================================
// Get Products with Filter & Sort (NYB)
// ==============================================================================
function getProducts($db, $sort = 'none', $categories = [], $search = '') {
    $sql = "SELECT 
                p.*, 
                c.name as category_name,
                (SELECT variant_id FROM product_variant WHERE product_id = p.product_id LIMIT 1) as first_variant_id,
                COALESCE(AVG(pr.rating), 0) as avg_rating, 
                COUNT(pr.review_id) as review_count
            FROM product p
            LEFT JOIN category c ON p.category_id = c.category_id
            LEFT JOIN product_review pr ON p.product_id = pr.product_id
            WHERE 1=1 ";

    $params = [];

    // 2. Filter by Category
    if (!empty($categories)) {
        if (!is_array($categories)) {
            $categories = [$categories];
        }
        $placeholders = implode(',', array_fill(0, count($categories), '?'));
        $sql .= " AND c.name IN ($placeholders)";
        foreach ($categories as $cat) {
            $params[] = $cat;
        }
    }

    // 3. Filter by Search
    if (!empty($search)) {
        $sql .= " AND p.product_name LIKE ?";
        $params[] = '%' . $search . '%';
    }

    // 4. Grouping
    $sql .= " GROUP BY p.product_id";

    // 5. Sorting
    switch ($sort) {
        case 'price_low_to_high':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_high_to_low':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'customer_rating':
            $sql .= " ORDER BY avg_rating DESC";
            break;
        case 'none':
        default:
            $sql .= " ORDER BY p.product_id ASC";
            break;
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getAllCategories($db) {
    $sql = "SELECT * FROM category ORDER BY category_id ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

// ============================================================================
// Product Detail Functions
// ============================================================================

function getProductById($_db, $product_id) {
    $sql = "SELECT p.*, 
                   COALESCE(AVG(pr.rating), 0) as avg_rating, 
                   COUNT(pr.review_id) as review_count
            FROM product p
            LEFT JOIN product_review pr ON p.product_id = pr.product_id
            WHERE p.product_id = :id
            GROUP BY p.product_id
            LIMIT 1";
            
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_OBJ);
}

function getProductVariants($_db, $product_id) {
    $sql = "SELECT * FROM product_variant WHERE product_id = :id ORDER BY variant_id ASC";
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getProductPhotos($_db, $product_id) {
    $sql = "SELECT * FROM product_photo WHERE product_id = :id";
    
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}
// ============================================================================
// Product Review
// ============================================================================
function getAllReviews($_db, $product_id, $sort = 'most_recent') {
    $orderBy = "r.review_date DESC"; // Most recent
    switch ($sort) {
        case 'oldest':
            $orderBy = "r.review_date ASC";
            break;
        case 'highest_rated':
            $orderBy = "r.rating DESC, r.review_date DESC";
            break;
        case 'lowest_rated':
            $orderBy = "r.rating ASC, r.review_date DESC";
            break;
        default:
            $orderBy = "r.review_date DESC"; // Default
    }

    $sql = "SELECT r.*, u.name 
            FROM product_review r
            JOIN user u ON r.member_id = u.user_id
            WHERE r.product_id = :id
            ORDER BY $orderBy";
            
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getTopReviews($_db, $product_id) {
    $sql = "SELECT r.*, u.name, u.avatar_url 
            FROM product_review r
            JOIN user u ON r.member_id = u.user_id
            WHERE r.product_id = :id
            ORDER BY r.rating DESC, r.review_date DESC
            LIMIT 3";
            
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getReviewDistribution($_db, $product_id) {
    $sql = "SELECT rating, COUNT(*) as count 
            FROM product_review 
            WHERE product_id = :id 
            GROUP BY rating 
            ORDER BY rating DESC";
            
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}

function getUserInfo($_db, $user_id) {
    if (!$user_id) return null;

    $sql = "SELECT name, avatar_url FROM user WHERE user_id = :id";
    $stmt = $_db->prepare($sql);
    $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetch(PDO::FETCH_OBJ);
}

// Wistlist Functions
function getWishlistItems($db, $member_id) {
    $stm = $db->prepare('
        SELECT 
            w.wishlist_id,
            w.product_id,
            w.date,
            p.product_name,
            p.price,
            p.short_desc,
            (SELECT photo_url FROM product_photo WHERE product_id = p.product_id LIMIT 1) as photo_url
        FROM wishlist w
        JOIN product p ON w.product_id = p.product_id
        WHERE w.member_id = ?
        ORDER BY w.date DESC
    ');
    $stm->execute([$member_id]);
    return $stm->fetchAll();
}

/**
 * Check if a product is in user's wishlist
 */
function isInWishlist($db, $member_id, $product_id) {
    $stm = $db->prepare('
        SELECT COUNT(*) as count
        FROM wishlist
        WHERE member_id = ? AND product_id = ?
    ');
    $stm->execute([$member_id, $product_id]);
    $result = $stm->fetch();
    return $result->count > 0;
}

/**
 * Get wishlist count for a member
 */
function getWishlistCount($db, $member_id) {
    $stm = $db->prepare('
        SELECT COUNT(*) as count
        FROM wishlist
        WHERE member_id = ?
    ');
    $stm->execute([$member_id]);
    $result = $stm->fetch();
    return $result->count;
}
?>
