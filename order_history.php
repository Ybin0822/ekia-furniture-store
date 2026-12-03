
<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
$logged_in = requireLogin();

$_title = 'Order History - EKIA Online Furniture Store';

$user_id = getUserId();
$is_logged_in = ($user_id) ? true : false;
$message = '';
$error = '';

if ($is_logged_in) {
    $user_role = role($_db, $user_id);
    if ($user_role == 'admin') {
        header("Location: admin/orders.php"); 
        exit;
    }
}

// Handle order cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_order'])) {
    $cancel_order_id = (int)$_POST['order_id'];
    
    // FIX: Fetch both earned_points AND points_used
    $stmt = $_db->prepare("
        SELECT status, total_amount, earned_points, points_used 
        FROM orders 
        WHERE order_id = ? AND member_id = ?
    ");
    $stmt->execute([$cancel_order_id, $user_id]);
    $order_to_cancel = $stmt->fetch(PDO::FETCH_OBJ);
    
    if ($order_to_cancel && $order_to_cancel->status == 'Paid') {
        try {
            $_db->beginTransaction();
            
            // Update order status to Cancelled
            $stmt = $_db->prepare("UPDATE orders SET status = 'Cancelled' WHERE order_id = ?");
            $stmt->execute([$cancel_order_id]);
            
            // FIX: Calculate correct point adjustment
            // User should get back: points_used (what they spent)
            // User should lose: earned_points (what they gained from this order)
            // Net change: +points_used - earned_points
            
            $points_to_refund = $order_to_cancel->points_used;      // Give back points used for discount
            $points_to_deduct = $order_to_cancel->earned_points;    // Take back points earned
            $net_points_change = $points_to_refund - $points_to_deduct;
            
            echo "<!-- 
            CANCELLATION POINTS CALCULATION:
            ================================
            Points Used for Discount: {$points_to_refund}
            Points Earned from Order: {$points_to_deduct}
            Net Points Change: {$net_points_change}
            ================================
            -->\n";
            
            // Update member points: add back used points, subtract earned points
            $stmt = $_db->prepare("
                UPDATE member 
                SET reward_points = reward_points + ? 
                WHERE member_id = ?
            ");
            $stmt->execute([$net_points_change, $user_id]);
            
            // Verify the update
            $stmt = $_db->prepare("SELECT reward_points FROM member WHERE member_id = ?");
            $stmt->execute([$user_id]);
            $verify = $stmt->fetch(PDO::FETCH_OBJ);
            
            $_db->commit();
            
            $message = "Order #" . str_pad($cancel_order_id, 6, '0', STR_PAD_LEFT) . " has been cancelled successfully. ";
            
            if ($points_to_refund > 0) {
                $message .= number_format($points_to_refund) . " points have been refunded to your account. ";
            }
            if ($points_to_deduct > 0) {
                $message .= number_format($points_to_deduct) . " earned points have been deducted.";
            }
            
        } catch (Exception $e) {
            $_db->rollBack();
            $error = "Failed to cancel order: " . $e->getMessage();
        }
    } else {
        $error = "This order cannot be cancelled.";
    }
}

// Pagination setup
$items_per_page = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Get total number of orders for pagination
$stmt = $_db->prepare("SELECT COUNT(*) FROM orders WHERE member_id = ?");
$stmt->execute([$user_id]);
$total_orders = $stmt->fetchColumn();
$total_pages = ceil($total_orders / $items_per_page);

// Fetch orders for this member with pagination
$stmt = $_db->prepare("
    SELECT 
        o.order_id,
        o.order_date,
        o.total_amount,
        o.earned_points,
        o.points_used,
        o.status,
        COUNT(oi.order_item_id) as item_count,
        p.payment_method,
        p.payment_date,
        da.address
    FROM orders o
    LEFT JOIN order_item oi ON o.order_id = oi.order_id
    LEFT JOIN payment p ON o.order_id = p.order_id
    LEFT JOIN delivery_address da ON o.delivery_addr_id = da.delivery_addr_id
    WHERE o.member_id = :member_id
    GROUP BY o.order_id
    ORDER BY o.order_date DESC
    LIMIT :limit OFFSET :offset
");

$stmt->bindValue(':member_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':limit', $items_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

$orders = $stmt->fetchAll(PDO::FETCH_OBJ);

include 'includes/header.php';
if (!$logged_in) {
    echo '<main class="site-main"></main>';
    include 'includes/footer.php';
    return; 
}
?>

<main class="site-main">
    <div class="container">
        <h1>📦 My Order History</h1>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <p>You haven't placed any orders yet.</p>
                <a href="product.php" class="btn btn-primary">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="order-history-list">
                <?php foreach ($orders as $order): ?>
                    <div class="order-card status-<?= strtolower($order->status) ?>">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?= str_pad($order->order_id, 6, '0', STR_PAD_LEFT) ?></h3>
                                <p class="order-date">
                                    Placed on <?= date('d M Y', strtotime($order->order_date)) ?>
                                </p>
                            </div>
                            <div class="order-status">
                                <?php
                                $status_class = '';
                                $status_icon = '';
                                switch($order->status) {
                                    case 'Paid':
                                        $status_class = 'badge-paid';
                                        $status_icon = '💳';
                                        break;
                                    case 'Packaged':
                                        $status_class = 'badge-packaged';
                                        $status_icon = '📦';
                                        break;
                                    case 'Delivered':
                                        $status_class = 'badge-delivered';
                                        $status_icon = '✓';
                                        break;
                                    case 'Cancelled':
                                        $status_class = 'badge-cancelled';
                                        $status_icon = '✗';
                                        break;
                                    default:
                                        $status_class = 'badge-default';
                                        $status_icon = '•';
                                }
                                ?>
                                <span class="badge <?= $status_class ?>">
                                    <?= $status_icon ?> <?= htmlspecialchars($order->status) ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-body">
                            <div class="order-details">
                                <div class="detail-item">
                                    <span class="label">Items:</span>
                                    <span class="value"><?= $order->item_count ?> item(s)</span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Total Amount:</span>
                                    <span class="value">RM <?= number_format($order->total_amount, 2) ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="label">Payment Method:</span>
                                    <span class="value"><?= htmlspecialchars($order->payment_method ?? 'N/A') ?></span>
                                </div>
                                
                                <!-- FIX: Show points information more clearly -->
                                <div class="detail-item">
                                    <span class="label">Points Activity:</span>
                                    <span class="value">
                                        <?php if ($order->status == 'Cancelled'): ?>
                                            <?php if ($order->points_used > 0): ?>
                                                <span class="points-refunded">
                                                    ↑ <?= number_format($order->points_used) ?> pts refunded
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($order->earned_points > 0): ?>
                                                <span class="points-deducted">
                                                    ↓ <?= number_format($order->earned_points) ?> pts deducted
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php if ($order->points_used > 0): ?>
                                                <span class="points-used">
                                                    Used: <?= number_format($order->points_used) ?> pts
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($order->earned_points > 0): ?>
                                                <span class="points-earned">
                                                    🎁 +<?= number_format($order->earned_points) ?> pts
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                
                                <div class="detail-item full-width">
                                    <span class="label">Delivery Address:</span>
                                    <span class="value"><?= htmlspecialchars($order->address) ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="order-footer">
                            <a href="order_detail.php?order_id=<?= $order->order_id ?>" class="btn btn-secondary">
                                View Details
                            </a>
                            
                            <?php if ($order->status == 'Paid'): ?>
                                <button class="btn btn-danger cancel-order-trigger" 
                                        data-order-id="<?= $order->order_id ?>" 
                                        data-points-used="<?= $order->points_used ?>" 
                                        data-points-earned="<?= $order->earned_points ?>">
                                    Cancel Order
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>" class="page-link">« Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?= $i ?>" class="page-link <?= $i == $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?= $page + 1 ?>" class="page-link">Next »</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>

<!-- Cancel Confirmation Modal -->
<div id="cancelModal" class="modal">
    <div class="modal-content">
        <h2>Cancel Order</h2>
        <p>Are you sure you want to cancel this order?</p>
        <div id="pointsWarning" class="warning-text"></div>
        
        <form method="POST" action="" id="cancelForm">
            <input type="hidden" name="order_id" id="cancel_order_id">
            <div class="modal-actions">
                <button type="submit" name="cancel_order" class="btn btn-danger">Yes, Cancel Order</button>
                <button type="button" class="btn btn-secondary close-modal-btn">No, Keep Order</button>
            </div>
        </form>
    </div>
</div>


<script src="<?= $pathPrefix ?>/js/orderHistory.js"></script>


<?php include 'includes/footer.php'; ?>