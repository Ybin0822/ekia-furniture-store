<?php
require_once '../includes/auth.php'; 

$user_id = getUserId();
if (!$user_id) {
    header("Location: ../auth/login.php");
    exit;
}

if (!is_post()) {
    toast_msg("error", "Invalid request.");
    header("Location: ../index.php");
    exit;
}

$product_id  = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating      = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$review_text = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

if ($product_id <= 0 || $rating <= 0 || empty($review_text)) {
    toast_msg("toast-msg", "Missing required fields.");
    header("Location: ../product_detail.php?id=$product_id&error=missing_fields");
    exit;
}

// =================================================================
$sql = "SELECT p.payment_id
        FROM payment p
        JOIN orders o ON p.order_id = o.order_id
        JOIN order_item oi ON o.order_id = oi.order_id
        WHERE o.member_id = :uid 
          AND oi.product_id = :pid
        ORDER BY p.payment_date DESC 
        LIMIT 1"; // if user has purchased the product again +1 review allowed

$stmt = $_db->prepare($sql);
$stmt->bindParam(':uid', $user_id, PDO::PARAM_INT);
$stmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
$stmt->execute();

$purchase = $stmt->fetch(PDO::FETCH_OBJ);

// if no purchase found
if (!$purchase) {
    toast_msg("toast-msg", "You must purchase this item to verify your review.");
    header("Location: ../product_detail.php?id=$product_id&error=not_purchased");
    exit;
}

$valid_payment_id = $purchase->payment_id;

// =================================================================
// Check if user has already reviewed this product
// =================================================================
$checkSql = "SELECT review_id FROM product_review 
             WHERE member_id = :uid AND product_id = :pid";
$checkStmt = $_db->prepare($checkSql);
$checkStmt->bindParam(':uid', $user_id, PDO::PARAM_INT);
$checkStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
$checkStmt->execute();

if ($checkStmt->rowCount() > 0) {
    toast_msg("toast-msg", "You already review before.");
    header("Location: ../product_detail.php?id=$product_id&error=already_reviewed");
    exit;
}

// =================================================================
// Add the review to the database
// =================================================================
try {
    $insertSql = "INSERT INTO product_review 
                  (product_id, member_id, payment_id, rating, review_text, review_date) 
                  VALUES 
                  (:pid, :uid, :pay_id, :rating, :text, NOW())";
                  
    $insertStmt = $_db->prepare($insertSql);
    $insertStmt->bindParam(':pid', $product_id, PDO::PARAM_INT);
    $insertStmt->bindParam(':uid', $user_id, PDO::PARAM_INT);
    $insertStmt->bindParam(':pay_id', $valid_payment_id, PDO::PARAM_INT); // 必须填入 payment_id
    $insertStmt->bindParam(':rating', $rating, PDO::PARAM_INT);
    $insertStmt->bindParam(':text', $review_text, PDO::PARAM_STR);
    
    $insertStmt->execute();
    
    // Success
    toast_msg("toast-msg", "Review submitted successfully!");
    header("Location: ../product_detail.php?id=$product_id&msg=review_success");
    exit;

} catch (PDOException $e) {
    toast_msg("toast-msg", "Review submitted unsuccessfully!");
    header("Location: ../product_detail.php?id=$product_id&error=db_error");
    exit;
}