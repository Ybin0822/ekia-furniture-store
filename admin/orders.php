//admin order_history

<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/auth.php';

// Check if user is admin
$user_id = getUserId();

if ($user_id == 0) {
    header("Location: ../login.php");
    exit;
}

$user_role = role($_db, $user_id);

if ($user_role !== 'admin') {
    header("Location: ../index.php");
    exit;
}

$_title = 'Order Management - EKIA Admin';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $_POST['status'];
    
    // Validate status
    $valid_statuses = ['Paid', 'Packaged', 'Delivered'];
    if (in_array($new_status, $valid_statuses)) {
        $stmt = $_db->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
        $stmt->execute([$new_status, $order_id]);
        $success_message = "Order #$order_id status updated to $new_status";
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "
    SELECT 
        o.order_id,
        o.member_id,
        o.total_amount,
        o.earned_points,
        o.order_date,
        o.status,
        u.name as customer_name,
        u.email as customer_email,
        p.payment_method,
        da.address as delivery_address,
        COUNT(DISTINCT oi.order_item_id) as item_count
    FROM orders o
    JOIN user u ON o.member_id = u.user_id
    LEFT JOIN payment p ON o.order_id = p.order_id
    LEFT JOIN delivery_address da ON o.delivery_addr_id = da.delivery_addr_id
    LEFT JOIN order_item oi ON o.order_id = oi.order_id
    WHERE 1=1
";

$params = [];

// Add status filter
if ($status_filter != 'all') {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}

// Add search filter
if (!empty($search)) {
    $sql .= " AND (o.order_id LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

$sql .= " GROUP BY o.order_id ORDER BY o.order_date DESC";

$stmt = $_db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_OBJ);

// Get statistics
$stats_sql = "
    SELECT 
        status,
        COUNT(*) as count,
        SUM(total_amount) as total_revenue
    FROM orders
    GROUP BY status
";
$stats_stmt = $_db->query($stats_sql);
$stats = $stats_stmt->fetchAll(PDO::FETCH_OBJ);

$status_counts = ['Paid' => 0, 'Packaged' => 0, 'Delivered' => 0, 'Cancelled' => 0];
$status_revenue = ['Paid' => 0, 'Packaged' => 0, 'Delivered' => 0, 'Cancelled' => 0];
foreach ($stats as $stat) {
    if (isset($status_counts[$stat->status])) {
        $status_counts[$stat->status] = $stat->count;
        $status_revenue[$stat->status] = $stat->total_revenue;
    }
}

include '../includes/header.php';
?>

<main class="admin-main">
    <div class="admin-container">
        
        <div class="page-header">
            <h1>📦 Order Management</h1>
            <a href="product_admin.php" class="btn btn-secondary">Back to Admin Panel</a>
        </div>

        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card stat-paid">
                <div class="stat-content">
                    <div class="stat-label">Paid Orders</div>
                    <div class="stat-value"><?= $status_counts['Paid'] ?></div>
                    <div class="stat-revenue">RM <?= number_format($status_revenue['Paid'], 2) ?></div>
                </div>
            </div>
            
            <div class="stat-card stat-packaged">
                <div class="stat-content">
                    <div class="stat-label">Packaged Orders</div>
                    <div class="stat-value"><?= $status_counts['Packaged'] ?></div>
                    <div class="stat-revenue">RM <?= number_format($status_revenue['Packaged'], 2) ?></div>
                </div>
            </div>
            
            <div class="stat-card stat-delivered">
                <div class="stat-content">
                    <div class="stat-label">Delivered Orders</div>
                    <div class="stat-value"><?= $status_counts['Delivered'] ?></div>
                    <div class="stat-revenue">RM <?= number_format($status_revenue['Delivered'], 2) ?></div>
                </div>
            </div>
            <div class="stat-card stat-cancelled">
                <div class="stat-content">
                    <div class="stat-label">Cancelled Orders</div>
                    <div class="stat-value"><?= $status_counts['Cancelled'] ?></div>
                    <div class="stat-revenue">RM <?= number_format($status_revenue['Cancelled'], 2) ?></div>
                </div>
            </div>
        </div>

        <div class="filters-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Status:</label>
                    <select name="status" onchange="this.form.submit()">
                        <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>All Orders</option>
                        <option value="Paid" <?= $status_filter == 'Paid' ? 'selected' : '' ?>>Paid</option>
                        <option value="Packaged" <?= $status_filter == 'Packaged' ? 'selected' : '' ?>>Packaged</option>
                        <option value="Delivered" <?= $status_filter == 'Delivered' ? 'selected' : '' ?>>Delivered</option>
                        <option value="Cancelled" <?= $status_filter == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                
                <div class="filter-group search-group">
                    <label>Search:</label>
                    <input type="text" name="search" placeholder="Order ID, Customer name or email..." value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary">🔍 Search</button>
                    <?php if (!empty($search)): ?>
                        <a href="orders.php" class="btn btn-secondary">Clear</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="orders-table-container">
            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <p>No orders found.</p>
                </div>
            <?php else: ?>
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Total Amount</th>
                            <th>Payment Method</th>
                            <th>Order Date</th>
                            <th>Status</th>
                            <th class="text-right"></t>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr class="order-row status-<?= strtolower($order->status) ?>">
                                <td class="order-id">
                                    <strong>#<?= str_pad($order->order_id, 6, '0', STR_PAD_LEFT) ?></strong>
                                </td>
                                <td class="customer-info">
                                    <div class="customer-name"><?= htmlspecialchars($order->customer_name) ?></div>
                                    <div class="customer-email"><?= htmlspecialchars($order->customer_email) ?></div>
                                </td>
                                <td class="item-count"><?= $order->item_count ?> item(s)</td>
                                <td class="amount">
                                    <strong>RM <?= number_format($order->total_amount, 2) ?></strong>
                                    <div class="points-info">+<?= number_format($order->earned_points) ?> pts</div>
                                </td>
                                <td class="payment-method"><?= htmlspecialchars($order->payment_method ?? 'N/A') ?></td>
                                <td class="order-date"><?= date('d M Y', strtotime($order->order_date)) ?></td>
                                <td class="status">
                                    <span class="status-badge status-<?= strtolower($order->status) ?>">
                                        <?= htmlspecialchars($order->status) ?>
                                    </span>
                                </td>
                                <td class="actions-cell">
                                    <div class="actions-wrapper">
                                        <button class="btn-small btn-neutral" onclick="viewOrderDetails(<?= $order->order_id ?>)">
                                            View
                                        </button>
                                        <button class="btn-small btn-neutral" onclick="openStatusModal(<?= $order->order_id ?>, '<?= $order->status ?>')">
                                            Update Status
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</main>

<div id="statusModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeStatusModal()">&times;</span>
        <h2>Update Order Status</h2>
        
        <form method="POST" action="">
            <input type="hidden" name="order_id" id="modal_order_id">
            
            <div class="form-group">
                <label>Current Status:</label>
                <p id="current_status" class="current-status-display"></p>
            </div>
            
            <div class="form-group">
                <label>New Status:</label>
                <select name="status" id="new_status" required class="status-select">
                    <option value="Paid"> Paid</option>
                    <option value="Packaged"> Packaged</option>
                    <option value="Delivered"> Delivered</option>
                </select>
            </div>
            
            <div class="modal-actions">
                <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                <button type="button" class="btn btn-secondary" onclick="closeStatusModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div id="detailsModal" class="modal">
    <div class="modal-content modal-large">
        <span class="close" onclick="closeDetailsModal()">&times;</span>
        <h2>Order Details</h2>
        <div id="order_details_content">
            <p>Loading...</p>
        </div>
    </div>
</div>

<script>
function openStatusModal(orderId, currentStatus) {
    document.getElementById('modal_order_id').value = orderId;
    document.getElementById('current_status').textContent = currentStatus;
    document.getElementById('new_status').value = currentStatus;
    document.getElementById('statusModal').classList.add('show');
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.remove('show');
}

function viewOrderDetails(orderId) {
    document.getElementById('detailsModal').classList.add('show');
    
    // Load order details via AJAX
    fetch('../ajax/admin_order_details.php?order_id=' + orderId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('order_details_content').innerHTML = data.html;
            } else {
                document.getElementById('order_details_content').innerHTML = '<p>Error loading order details.</p>';
            }
        })
        .catch(error => {
            document.getElementById('order_details_content').innerHTML = '<p>Error loading order details.</p>';
        });
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.remove('show');
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.classList.remove('show');
    }
}
</script>

<?php include '../includes/footer.php'; ?>