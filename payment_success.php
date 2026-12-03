<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/auth.php';

$_title = 'Payment Success - EKIA Online Furniture Store';

$user_id = getUserId();

if ($user_id == 0) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    header("Location: order_history.php");
    exit;
}

// Verify order belongs to user
$stmt = $_db->prepare("SELECT * FROM orders WHERE order_id = ? AND member_id = ?");
$stmt->execute([$order_id, $user_id]);
$order = $stmt->fetch(PDO::FETCH_OBJ);

if (!$order) {
    header("Location: order_history.php");
    exit;
}

// Get payment details
$stmt = $_db->prepare("SELECT * FROM payment WHERE order_id = ?");
$stmt->execute([$order_id]);
$payment = $stmt->fetch(PDO::FETCH_OBJ);

// Get current member points
$stmt = $_db->prepare("SELECT reward_points FROM member WHERE member_id = ?");
$stmt->execute([$user_id]);
$member = $stmt->fetch(PDO::FETCH_OBJ);
$current_points = $member ? $member->reward_points : 0;

include 'includes/header.php';
?>

<main class="site-main">
    <div class="container">
        <div class="success-page">
            
            <div class="success-icon">✓</div>
            
            <h1>Payment Successful!</h1>
            <p class="success-message">Thank you for your purchase. Your order has been confirmed.</p>
            
            <div class="order-info-card">
                <div class="info-row">
                    <span class="label">Order ID:</span>
                    <span class="value">#<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Order Date:</span>
                    <span class="value"><?= date('d M Y', strtotime($order->order_date)) ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Payment Method:</span>
                    <span class="value"><?= htmlspecialchars($payment->payment_method ?? 'N/A') ?></span>
                </div>
                <div class="info-row">
                    <span class="label">Total Paid:</span>
                    <span class="value amount">RM <?= number_format($order->total_amount, 2) ?></span>
                </div>
            </div>
            
            <div class="points-card">
                <div class="points-header">
                    <span class="points-icon">⭐</span>
                    <h3>Reward Points</h3>
                </div>
                <div class="points-content">
                    <div class="points-row">
                        <span>Points Earned from this Order:</span>
                        <span class="points-earned">+<?= number_format($order->earned_points) ?> pts</span>
                    </div>
                    <div class="points-row current-balance">
                        <span>Your Current Balance:</span>
                        <span class="points-balance"><?= number_format($current_points) ?> pts</span>
                    </div>
                </div>
            </div>
            
            <div class="success-actions">
                <a href="order_history.php" class="btn btn-primary">
                    View Order History
                </a>
                <a href="product.php" class="btn btn-secondary">
                    Continue Shopping
                </a>
            </div>
            
        </div>
    </div>
</main>



<?php include 'includes/footer.php'; ?>