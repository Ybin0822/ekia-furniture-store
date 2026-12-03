<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/auth.php';

$_title = 'Payment - EKIA Online Furniture Store';

// Get user ID
$user_id = getUserId();

// Redirect if not logged in
if ($user_id == 0) {
    header("Location: login.php");
    exit;
}

// Get order ID from URL
$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    header("Location: order_history.php");
    exit;
}

$error = "";
$success = "";

// Get order info from session (includes points discount info)
$order_info = $_SESSION['last_order_info'] ?? null;

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_payment'])) {
    $payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
    
    if (empty($payment_method)) {
        $error = "Please select a payment method.";
    } else {
        try {
            // Check if payment already exists
            $stmt = $_db->prepare("SELECT payment_id FROM payment WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $existing = $stmt->fetch(PDO::FETCH_OBJ);
            
            if ($existing) {
                // Update existing payment
                $stmt = $_db->prepare("
                    UPDATE payment 
                    SET payment_method = ?, payment_date = NOW() 
                    WHERE order_id = ?
                ");
                $stmt->execute([$payment_method, $order_id]);
            } else {
                // Insert new payment
                $stmt = $_db->prepare("
                    INSERT INTO payment (order_id, payment_method, payment_date)
                    VALUES (?, ?, NOW())
                ");
                $stmt->execute([$order_id, $payment_method]);
            }
            
            // Clear the session data
            unset($_SESSION['last_order_info']);
            
            // Redirect to success page
            header("Location: payment_success.php?order_id=" . $order_id);
            exit;
            
        } catch (Exception $e) {
            $error = "Error processing payment: " . $e->getMessage();
        }
    }
}

// Fetch order details - verify it belongs to this user
$stmt = $_db->prepare("
    SELECT 
        o.*,
        da.address
    FROM orders o
    LEFT JOIN delivery_address da ON o.delivery_addr_id = da.delivery_addr_id
    WHERE o.order_id = :order_id AND o.member_id = :member_id
    LIMIT 1
");
$stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
$stmt->bindValue(':member_id', $user_id, PDO::PARAM_INT);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_OBJ);

// If order not found or doesn't belong to user
if (!$order) {
    header("Location: order_history.php");
    exit;
}

// Fetch order items
$stmt = $_db->prepare("
    SELECT 
        oi.*,
        p.product_name,
        p.photo
    FROM order_item oi
    JOIN product p ON oi.product_id = p.product_id
    WHERE oi.order_id = :order_id
");
$stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_OBJ);

// Calculate subtotal from order items (fallback if session not available)
$calculated_subtotal = 0;
foreach ($order_items as $item) {
    $calculated_subtotal += $item->price * $item->quantity;
}

// Use session data if available, otherwise calculate from order
$subtotal = $order_info['subtotal'] ?? $calculated_subtotal;
$shipping = $order_info['shipping'] ?? 15.00;
$points_used = $order_info['points_used'] ?? 0;
$points_discount = $order_info['points_discount'] ?? 0;

include 'includes/header.php';
?>

<main class="site-main">
    <div class="container">
        <div class="payment-page">
            
            <h1>💳 Complete Your Payment</h1>
            <p class="page-subtitle">Order #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="payment-layout">
                
                <!-- Left: Order Summary -->
                <div class="order-summary-card">
                    <h2>📦 Order Summary</h2>
                    
                    <div class="order-items">
                        <?php foreach ($order_items as $item): ?>
                            <div class="summary-item">
                                <img src="<?= htmlspecialchars($item->photo) ?>" alt="<?= htmlspecialchars($item->product_name) ?>">
                                <div class="item-details">
                                    <h4><?= htmlspecialchars($item->product_name) ?></h4>
                                    <p>Qty: <?= $item->quantity ?> × RM <?= number_format($item->price, 2) ?></p>
                                </div>
                                <div class="item-price">
                                    RM <?= number_format($item->price * $item->quantity, 2) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-totals">
                        <div class="total-row">
                            <span>Subtotal</span>
                            <span>RM <?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="total-row">
                            <span>Shipping</span>
                            <span>RM <?= number_format($shipping, 2) ?></span>
                        </div>
                        
                        <?php if ($points_discount > 0): ?>
                            <div class="total-row discount-row">
                                <span>
                                    Reward Points Discount
                                    <small class="discount-detail">(<?= number_format($points_used) ?> points used)</small>
                                </span>
                                <span class="discount-amount">- RM <?= number_format($points_discount, 2) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="total-row grand-total">
                            <span>Total to Pay</span>
                            <span>RM <?= number_format($order->total_amount, 2) ?></span>
                        </div>
                        
                        <?php if ($order->earned_points > 0): ?>
                            <div class="points-earned-info">
                                <span>You'll earn <strong><?= number_format($order->earned_points) ?> points</strong> from this order!</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="delivery-info">
                        <h4>📍 Delivery Address</h4>
                        <p><?= nl2br(htmlspecialchars($order->address)) ?></p>
                    </div>
                </div>

                <!-- Right: Payment Form -->
                <div class="payment-form-card">
                    <h2>Select Payment Method</h2>
                    
                    <form method="POST" action="" id="paymentForm">
                        
                        <!-- E-Wallet Options -->
                        <div class="payment-section">
                            <h3>E-Wallet</h3>
                            <div class="payment-options">
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="E-Wallet (TNG)" required>
                                    <div class="option-content">
                                        <span class="option-name">Touch 'n Go</span>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="GrabPay">
                                    <div class="option-content">
                                        <span class="option-name">GrabPay</span>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="Boost">
                                    <div class="option-content">
                                        <span class="option-name">Boost</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Online Banking Options -->
                        <div class="payment-section">
                            <h3>Online Banking</h3>
                            <div class="payment-options">
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="Online Banking">
                                    <div class="option-content">
                                        <span class="option-name">FPX Online Banking</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Card Options -->
                        <div class="payment-section">
                            <h3>Card Payment</h3>
                            <div class="payment-options">
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="Credit Card">
                                    <div class="option-content">
                                        <span class="option-name">Credit Card</span>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="Debit Card">
                                    <div class="option-content">
                                        <span class="option-name">Debit Card</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="confirm_payment" class="btn btn-primary btn-large">
                                Confirm Payment - RM <?= number_format($order->total_amount, 2) ?>
                            </button>
                        </div>
                        </form>
                </div>

            </div>
        </div>
    </div>
</main>


<?php include 'includes/footer.php'; ?>