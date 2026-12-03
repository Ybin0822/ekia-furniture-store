<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/auth.php';

$_title = 'Order Details - EKIA Online Furniture Store';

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

// Fetch order details - verify it belongs to this user
$stmt = $_db->prepare("
    SELECT 
        o.*,
        p.payment_method,
        p.payment_date,
        da.address
    FROM orders o
    LEFT JOIN payment p ON o.order_id = p.order_id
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

// FIX: Fetch order items with correct variant info AND variant-specific photo
$stmt = $_db->prepare("
    SELECT 
        oi.*,
        p.product_name,
        pv.color as variant_color,
        pv.variant_id as actual_variant_id,
        COALESCE(
            (SELECT photo_url FROM product_photo WHERE variant_id = oi.variant_id LIMIT 1), 
            p.photo
        ) as photo
    FROM order_item oi
    JOIN product p ON oi.product_id = p.product_id
    LEFT JOIN product_variant pv ON oi.variant_id = pv.variant_id
    WHERE oi.order_id = :order_id
");
$stmt->bindValue(':order_id', $order_id, PDO::PARAM_INT);
$stmt->execute();
$order_items = $stmt->fetchAll(PDO::FETCH_OBJ);

// Calculate totals from order (includes any discounts already applied)
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item->price * $item->quantity;
}

// Shipping is always 15.00
$shipping = 15.00;

// The order total_amount already includes discounts, so we need to calculate the discount
$discount = ($subtotal + $shipping) - $order->total_amount;

include 'includes/header.php';
?>

<main class="site-main">
    <div class="container">
        <div class="breadcrumb">
            <a href="order_history.php">← Back to Order History</a>
        </div>

        <h1>📦 Order Details</h1>
        
        <div class="order-detail-container" style="overflow: auto;">
            <!-- Order Summary Card -->
            <div class="order-summary-card">
                <div class="card-header">
                    <h2>Order #<?= str_pad($order->order_id, 6, '0', STR_PAD_LEFT) ?></h2>
                    <span class="badge badge-<?= strtolower($order->status) ?>">
                        <?= htmlspecialchars($order->status) ?>
                    </span>
                </div>
                
                <div class="card-body">
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="label">Order Date:</span>
                            <span class="value"><?= date('d M Y, g:i A', strtotime($order->order_date)) ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="label">Payment Method:</span>
                            <span class="value"><?= htmlspecialchars($order->payment_method ?? 'N/A') ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="label">Payment Date:</span>
                            <span class="value">
                                <?= $order->payment_date ? date('d M Y', strtotime($order->payment_date)) : 'N/A' ?>
                            </span>
                        </div>
                        
                        <div class="info-item">
                            <span class="label">Points Earned:</span>
                            <span class="value">🎁 <?= number_format($order->earned_points) ?> points</span>
                        </div>
                    </div>
                    
                    <div class="delivery-address">
                        <h3>📍 Delivery Address</h3>
                        <p><?= nl2br(htmlspecialchars($order->address)) ?></p>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="order-items-section">
                <h2>Items Ordered</h2>
                
                <div class="items-list">
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item-card">
                            <div class="item-image">
                                <a href="product_detail.php?id=<?= $item->product_id ?>">
                                    <img src="<?= htmlspecialchars($item->photo) ?>" 
                                         alt="<?= htmlspecialchars($item->product_name) ?>">
                                </a>
                            </div>
                            
                            <div class="item-details">
                                <h3>
                                    <a href="product_detail.php?id=<?= $item->product_id ?>">
                                        <?= htmlspecialchars($item->product_name) ?>
                                    </a>
                                </h3>
                                
                                <?php if (!empty($item->variant_color)): ?>
                                    <p class="item-variant">
                                        <span class="variant-label">Color:</span> 
                                        <span class="variant-value"><?= htmlspecialchars($item->variant_color) ?></span>
                                    </p>
                                <?php endif; ?>
                                
                                <p class="item-price">RM <?= number_format($item->price, 2) ?></p>
                                <p class="item-quantity">Quantity: <?= $item->quantity ?></p>
                            </div>
                            
                            <div class="item-total">
                                <p class="label">Subtotal</p>
                                <p class="amount">RM <?= number_format($item->price * $item->quantity, 2) ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Order Total -->
            <div class="order-total-section">
                <div class="total-breakdown">
                    <div class="total-row">
                        <span>Subtotal</span>
                        <span>RM <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="total-row">
                        <span>Shipping</span>
                        <span>RM <?= number_format($shipping, 2) ?></span>
                    </div>
                    
                    <?php if ($discount > 0): ?>
                    <div class="total-row discount-row">
                        <span>Reward Points Discount</span>
                        <span class="discount-amount">- RM <?= number_format($discount, 2) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="total-row grand-total">
                        <span>Total Paid</span>
                        <span>RM <?= number_format($order->total_amount, 2) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>



<?php include 'includes/footer.php'; ?>