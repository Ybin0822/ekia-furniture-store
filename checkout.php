<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/auth.php';

$_title = 'Checkout - EKIA Online Furniture Store';

// Get user ID
$user_id = getUserId();

// Get member's reward points
$stmt = $_db->prepare("SELECT reward_points FROM member WHERE member_id = ?");
$stmt->execute([$user_id]);
$member = $stmt->fetch();
$available_points = $member ? $member->reward_points : 0;

// Redirect if not logged in
if ($user_id == 0) {
    header("Location: login.php");
    exit;
}

$message = "";
$error = "";
$shipping = 15.00;

// ------------------------------------
// Handle Form Submission
// ------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['place_order'])) {
    
    $selected_address_id = isset($_POST['delivery_address']) ? (int)$_POST['delivery_address'] : 0;
    $selected_items = isset($_POST['selectedItems']) ? $_POST['selectedItems'] : [];
    
    // Validation
    if (empty($selected_items)) {
        $error = "Please select at least one item to checkout.";
    } elseif ($selected_address_id <= 0) {
        $error = "Please select a delivery address.";
    } else {
        // Process order
        try {
            $_db->beginTransaction();
            
            echo "<!-- DEBUG: Transaction started -->\n";
            
            $placeholders = implode(',', array_fill(0, count($selected_items), '?'));

            // FIX: Include variant_id in the query
            $stmt = $_db->prepare("
                SELECT ci.*, p.price, ci.variant_id
                FROM cart_item ci
                JOIN product p ON ci.product_id = p.product_id
                WHERE ci.cart_item_id IN ($placeholders)
            ");
            $stmt->execute($selected_items);
            $items_to_order = $stmt->fetchAll(PDO::FETCH_OBJ);

            echo "<!-- DEBUG: Found " . count($items_to_order) . " items -->\n";

            $subtotal = 0;
            foreach ($items_to_order as $item) {
                $subtotal += $item->price * $item->quantity;
            }

            // Handle reward points discount
            $use_points = isset($_POST['use_points']) ? 1 : 0;
            $points_discount = 0;
            $points_used = 0;

            echo "<!-- DEBUG BEFORE CALCULATION: Available Points = $available_points, Use Points Checked = $use_points -->\n";

            if ($use_points && $available_points >= 100) {
                $points_used = $available_points;
                $points_discount = floor($points_used / 100); // 100 points = RM 1
                echo "<!-- DEBUG DISCOUNT CALCULATION: Points Used = $points_used, Discount = RM $points_discount -->\n";
            }

            $total_amount = $subtotal + $shipping - $points_discount;
            if ($total_amount < 0) $total_amount = 0;

            $earned_points = floor($total_amount); // 1 point per RM 1

            echo "<!-- 
            POINTS CALCULATION SUMMARY:
            ============================
            Starting Points: $available_points
            Points Used: $points_used
            Points Discount: RM $points_discount
            Order Subtotal: RM $subtotal
            Shipping: RM $shipping
            Total After Discount: RM $total_amount
            Points Earned: $earned_points
            Formula: ($available_points - $points_used) + $earned_points
            Calculated New Points: " . (($available_points - $points_used) + $earned_points) . "
            ============================
            -->\n";

            $total_amount = $subtotal + $shipping - $points_discount;
            if ($total_amount < 0) $total_amount = 0;

            $earned_points = floor($total_amount); // 1 point per RM 1

            echo "<!-- DEBUG: Subtotal=$subtotal, Discount=$points_discount, Total=$total_amount, Points Used=$points_used, Points Earned=$earned_points -->\n";
            
            // 2. Insert into orders table
            $stmt = $_db->prepare("
                INSERT INTO orders (member_id, total_amount, earned_points, points_used, order_date, delivery_addr_id)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $result = $stmt->execute([
                $user_id, 
                $total_amount, 
                $earned_points, 
                $points_used,  // <- ADD THIS: Store how many points were used
                $selected_address_id
            ]);
            $order_id = $_db->lastInsertId();
            
            echo "<!-- DEBUG: Order created with ID=$order_id -->\n";
            
            if (!$order_id) {
                throw new Exception("Failed to create order");
            }
            
            foreach ($items_to_order as $item) {
                // FIX: Use the variant_id from cart_item instead of getting the first one
                $variant_id = $item->variant_id;
                
                // Verify the variant exists (optional safety check)
                $stmt = $_db->prepare("SELECT variant_id FROM product_variant WHERE variant_id = ?");
                $stmt->execute([$variant_id]);
                $variant = $stmt->fetch(PDO::FETCH_OBJ);
                
                if (!$variant) {
                    throw new Exception("Invalid variant ID: " . $variant_id);
                }
                
                $stmt = $_db->prepare("
                    INSERT INTO order_item (order_id, product_id, variant_id, quantity, price)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $result = $stmt->execute([$order_id, $item->product_id, $variant_id, $item->quantity, $item->price]);
                
                echo "<!-- DEBUG: Added order_item for product {$item->product_id}, variant {$variant_id} -->\n";
            }
            
            // 4. Create payment record (IMPORTANT!)
            $stmt = $_db->prepare("
                INSERT INTO payment (order_id, payment_method, payment_date)
                VALUES (?, 'Pending', NOW())
            ");
            $stmt->execute([$order_id]);
            
            echo "<!-- DEBUG: Payment record created -->\n";
            
            // 5. Remove ordered items from cart
            $placeholders = implode(',', array_fill(0, count($selected_items), '?'));
            $stmt = $_db->prepare("DELETE FROM cart_item WHERE cart_item_id IN ($placeholders)");
            $stmt->execute($selected_items);
            
            echo "<!-- DEBUG: Removed items from cart -->\n";
            
            // 6. Update member statistics (deduct used points, add earned points)
            $new_points = ($available_points - $points_used) + $earned_points;
            $stmt = $_db->prepare("
                UPDATE member 
                SET order_count = order_count + 1,
                    reward_points = ?
                WHERE member_id = ?
            ");

            $result = $stmt->execute([$new_points, $user_id]);

            if (!$result) {
                throw new Exception("Failed to update member points");
            }

            // Verify the update
            $stmt = $_db->prepare("SELECT reward_points FROM member WHERE member_id = ?");
            $stmt->execute([$user_id]);
            $verify = $stmt->fetch();
            $actual_db_points = $verify ? $verify->reward_points : 'ERROR';

            echo "<!-- 
            POINTS UPDATE VERIFICATION:
            ============================
            Expected New Points: $new_points
            Actual DB Points: $actual_db_points
            Match: " . ($new_points == $actual_db_points ? 'YES ✓' : 'NO ✗ MISMATCH!') . "
            ============================
            -->\n";

            echo "<!-- DEBUG: Updated member - Old Points: $available_points, Used: $points_used, Earned: $earned_points, New: $new_points -->\n";
            
            $_db->commit();
            
            echo "<!-- DEBUG: Transaction committed successfully -->\n";
            
            $_SESSION['last_order_info'] = [
                'order_id' => $order_id,
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'points_used' => $points_used,
                'points_discount' => $points_discount,
                'total_amount' => $total_amount,
                'earned_points' => $earned_points
            ];
            
            // Redirect to payment page
            header("Location: payment.php?order_id=" . $order_id);
            exit;
            
        } catch (Exception $e) {
            $_db->rollBack();
            $error = "Error placing order: " . $e->getMessage();
            echo "<!-- DEBUG ERROR: " . $e->getMessage() . " -->\n";
            echo "<!-- DEBUG ERROR TRACE: " . $e->getTraceAsString() . " -->\n";
        }
    }
}

// ------------------------------------
// Fetch Cart Data
// ------------------------------------

// Get cart items (only show items that were selected in cart.php)
$stmt = $_db->prepare("SELECT cart_id FROM cart WHERE member_id = ?");
$stmt->execute([$user_id]);
$cart = $stmt->fetch();

if (!$cart) {
    $items = [];
} else {
    $cart_id = $cart->cart_id;
    
    // FIX: Include variant_id and join with product_variant to get color
    $stmt = $_db->prepare("
        SELECT ci.cart_item_id, ci.quantity, ci.variant_id,
               p.product_id, p.product_name, p.price, 
               -- ✅ FIX: Check for variant photo first, fallback to default product photo
               COALESCE(
                   (SELECT photo_url FROM product_photo WHERE variant_id = ci.variant_id LIMIT 1), 
                   p.photo
               ) as photo,
               pv.color, pv.variant_id as actual_variant_id
        FROM cart_item ci
        JOIN product p ON ci.product_id = p.product_id
        LEFT JOIN product_variant pv ON ci.variant_id = pv.variant_id
        WHERE ci.cart_id = ?
    ");
    $stmt->execute([$cart_id]);
    $items = $stmt->fetchAll(PDO::FETCH_OBJ);
}

// Get delivery addresses
$addresses = getAllAddresses($_db, $user_id);
$selected_address = getSelectedAddress($_db, $user_id);

// Calculate totals
$subtotal = 0;
$total_items = 0;
foreach ($items as $item) {
    $subtotal += $item->price * $item->quantity;
    $total_items += $item->quantity;
}
$grand_total = $subtotal + $shipping;

include 'includes/header.php';
?>

<main class="site-main">
    <div class="container">
        <h1>Checkout</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if (empty($items)): ?>
            <div class="empty-state">
                <p>Your cart is empty. Please add items before checkout.</p>
                <a href="product.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        <?php else: ?>
            
        <form method="POST" action="checkout.php" id="checkoutForm">
            <div class="checkout-layout">
                
                <!-- Left Column: Items & Address -->
                <div class="checkout-main">
                    
                    <!-- Delivery Address Section -->
                    <div class="section-card">
                        <h2>📍 Delivery Address</h2>
                        
                        <?php if (empty($addresses)): ?>
                            <p class="text-muted">No delivery address found. Please add one.</p>
                            <a href="profile.php#addresses" class="btn btn-secondary">Add Address</a>
                        <?php else: ?>
                            <div class="address-list">
                                <?php foreach ($addresses as $addr): ?>
                                    <label class="address-card <?= $selected_address && $addr->delivery_addr_id == $selected_address->delivery_addr_id ? 'selected' : '' ?>">
                                        <input type="radio" 
                                               name="delivery_address" 
                                               value="<?= $addr->delivery_addr_id ?>"
                                               <?= $selected_address && $addr->delivery_addr_id == $selected_address->delivery_addr_id ? 'checked' : '' ?>
                                               required>
                                        <div class="address-content">
                                            <p><?= nl2br(htmlspecialchars($addr->address)) ?></p>
                                            <?php if ($addr->status == 'selected'): ?>
                                                <span class="badge badge-primary">Default</span>
                                            <?php endif; ?>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Order Items Section -->
                    <div class="section-card">
                        <h2>📦 Order Items (<?= count($items) ?>)</h2>
                        
                        <div class="checkout-items-list">
                            <?php foreach ($items as $item): ?>
                                <div class="checkout-item">
                                    <input type="checkbox" 
                                           name="selectedItems[]" 
                                           value="<?= $item->cart_item_id ?>" 
                                           checked 
                                           class="item-checkbox"
                                           data-price="<?= $item->price ?>"
                                           data-quantity="<?= $item->quantity ?>">
                                    
                                    <img src="<?= htmlspecialchars($item->photo) ?>" 
                                         alt="<?= htmlspecialchars($item->product_name) ?>">
                                    
                                    <div class="item-details">
                                        <h3><?= htmlspecialchars($item->product_name) ?></h3>
                                        <?php if (!empty($item->color)): ?>
                                            <p class="text-muted">Color: <?= htmlspecialchars($item->color) ?></p>
                                        <?php endif; ?>
                                        <p>RM <?= number_format($item->price, 2) ?> × <?= $item->quantity ?></p>
                                    </div>
                                    
                                    <div class="item-total">
                                        <strong>RM <?= number_format($item->price * $item->quantity, 2) ?></strong>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <!-- Reward Points Section -->
                    <div class="section-card">
                        <h2>⭐ Reward Points</h2>
                        
                        <div class="points-info-box">
                            <div class="points-available">
                                <span class="points-label">Available Points:</span>
                                <span class="points-value"><?= number_format($available_points) ?> points</span>
                            </div>
                            
                            <?php 
                            $max_discount = floor($available_points / 100);
                            ?>
                            
                            <?php if ($available_points >= 100): ?>
                                <div class="points-discount-info">
                                    <p>You can use your points for a discount of up to <strong>RM <?= number_format($max_discount, 2) ?></strong></p>
                                    <p class="points-rate">Conversion rate: 100 points = RM 1.00</p>
                                </div>
                                
                                <label class="use-points-checkbox">
                                    <input type="checkbox" name="use_points" id="usePointsCheckbox">
                                    <span>Use all my reward points for discount</span>
                                </label>
                            <?php else: ?>
                                <p class="points-insufficient">You need at least 100 points to use as discount. Keep shopping to earn more points! 🎁</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Right Column: Order Summary -->
                <aside class="checkout-summary">
                    <div class="summary-card">
                        <h2>Order Summary</h2>
                        
                        <div class="summary-line">
                            <span>Subtotal (<span id="item-count"><?= $total_items ?></span> items)</span>
                            <span id="subtotal-display">RM <?= number_format($subtotal, 2) ?></span>
                        </div>

                        <div class="summary-line">
                            <span>Shipping Fee</span>
                            <span id="shipping-display">RM <?= number_format($shipping, 2) ?></span>
                        </div>

                        <div class="summary-line discount-line" id="discount-line" style="display: none;">
                            <span>Reward Points Discount</span>
                            <span id="discount-display" class="discount-amount">- RM 0.00</span>
                        </div>

                        <div class="summary-line points-earned-line" id="points-earned-line">
                            <span>Points You'll Earn</span>
                            <span id="points-earned-display" class="points-earned">+<?= number_format(floor($subtotal + $shipping)) ?> pts</span>
                        </div>

                        <hr>

                        <div class="summary-line total">
                            <span>Total</span>
                            <span id="total-display">RM <?= number_format($grand_total, 2) ?></span>
                        </div>
                        
                        <button type="submit" name="place_order" class="btn btn-primary btn-block">
                            Place Order
                        </button>
                        
                        <a href="cart.php" class="btn btn-secondary btn-block">
                            Back to Cart
                        </a>
                    </div>
                </aside>
                
            </div>
        </form>
        
        <?php endif; ?>
    </div>
</main>



<script>
    const checkoutConfig = {
        shippingFee: <?= $shipping ?>,
        availablePoints: <?= $available_points ?>
    };
</script>
<script src="<?= $pathPrefix ?>/js/checkout.js"></script>

<?php include 'includes/footer.php'; ?>