<?php
require_once '../includes/config.php';  // ✅ ADD THIS LINE
require_once '../includes/auth.php';

header('Content-Type: application/json');

// Check if admin
$user_id = getUserId();
if ($user_id == 0 || role($_db, $user_id) !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

try {
    // Get order details
    $stmt = $_db->prepare("
        SELECT 
            o.*,
            u.name as customer_name,
            u.email as customer_email,
            u.phone_number,
            da.address,
            p.payment_method,
            p.payment_date
        FROM orders o
        JOIN user u ON o.member_id = u.user_id
        LEFT JOIN delivery_address da ON o.delivery_addr_id = da.delivery_addr_id
        LEFT JOIN payment p ON o.order_id = p.order_id
        WHERE o.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch(PDO::FETCH_OBJ);
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    // Get order items
    $stmt = $_db->prepare("
        SELECT 
            oi.*,
            p.product_name,
            p.photo,
            pv.color
        FROM order_item oi
        JOIN product p ON oi.product_id = p.product_id
        LEFT JOIN product_variant pv ON oi.variant_id = pv.variant_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_OBJ);
    
    // Build HTML
    $html = '
    <div class="order-details">
        <div class="details-section">
            <h3>Order Information</h3>
            <div class="details-grid">
                <div class="detail-item">
                    <span class="detail-label">Order ID:</span>
                    <span class="detail-value">#' . str_pad($order->order_id, 6, '0', STR_PAD_LEFT) . '</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Order Date:</span>
                    <span class="detail-value">' . date('d M Y, g:i A', strtotime($order->order_date)) . '</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value"><span class="status-badge status-' . strtolower($order->status) . '">' . htmlspecialchars($order->status) . '</span></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Total Amount:</span>
                    <span class="detail-value"><strong>RM ' . number_format($order->total_amount, 2) . '</strong></span>
                </div>
            </div>
        </div>
        
        <div class="details-section">
            <h3>Customer Information</h3>
            <div class="details-grid">
                <div class="detail-item">
                    <span class="detail-label">Name:</span>
                    <span class="detail-value">' . htmlspecialchars($order->customer_name) . '</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value">' . htmlspecialchars($order->customer_email) . '</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Phone:</span>
                    <span class="detail-value">' . htmlspecialchars($order->phone_number) . '</span>
                </div>
            </div>
        </div>
        
        <div class="details-section">
            <h3>Delivery Address</h3>
            <p class="address-text">' . nl2br(htmlspecialchars($order->address)) . '</p>
        </div>
        
        <div class="details-section">
            <h3>Payment Information</h3>
            <div class="details-grid">
                <div class="detail-item">
                    <span class="detail-label">Payment Method:</span>
                    <span class="detail-value">' . htmlspecialchars($order->payment_method) . '</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Payment Date:</span>
                    <span class="detail-value">' . ($order->payment_date ? date('d M Y, g:i A', strtotime($order->payment_date)) : 'N/A') . '</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Points Earned:</span>
                    <span class="detail-value">+' . number_format($order->earned_points) . ' points</span>
                </div>
            </div>
        </div>
        
        <div class="details-section">
            <h3>Order Items</h3>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Variant</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>';
    
    foreach ($items as $item) {
        $subtotal = $item->price * $item->quantity;
        $html .= '
                    <tr>
                        <td>
                            <div class="item-info">
                                <img src="../' . htmlspecialchars($item->photo) . '" alt="Product" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; margin-right: 10px;">
                                <span>' . htmlspecialchars($item->product_name) . '</span>
                            </div>
                        </td>
                        <td>' . htmlspecialchars($item->color ?? 'N/A') . '</td>
                        <td>' . $item->quantity . '</td>
                        <td>RM ' . number_format($item->price, 2) . '</td>
                        <td><strong>RM ' . number_format($subtotal, 2) . '</strong></td>
                    </tr>';
    }
    
    $html .= '
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="text-align: right;"><strong>Total:</strong></td>
                        <td><strong style="color: #28a745; font-size: 1.1em;">RM ' . number_format($order->total_amount, 2) . '</strong></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    
    <style>
    .order-details {
        max-height: 70vh;
        overflow-y: auto;
    }
    
    .details-section {
        margin-bottom: 25px;
        padding-bottom: 20px;
        border-bottom: 1px solid #eee;
    }
    
    .details-section:last-child {
        border-bottom: none;
    }
    
    .details-section h3 {
        margin-top: 0;
        margin-bottom: 15px;
        color: #333;
    }
    
    .details-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
    }
    
    .detail-item {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    
    .detail-label {
        font-size: 0.9em;
        color: #666;
    }
    
    .detail-value {
        font-weight: 600;
        color: #333;
    }
    
    .address-text {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 6px;
        line-height: 1.6;
    }
    
    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    
    .items-table th {
        background: #f8f9fa;
        padding: 12px;
        text-align: left;
        font-weight: 600;
        border-bottom: 2px solid #dee2e6;
    }
    
    .items-table td {
        padding: 12px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    .item-info {
        display: flex;
        align-items: center;
    }
    
    .items-table tfoot td {
        padding-top: 15px;
        border-top: 2px solid #dee2e6;
        border-bottom: none;
    }
    </style>
    ';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    error_log("Admin order details error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>