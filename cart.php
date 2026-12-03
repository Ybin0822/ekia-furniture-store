<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
// require "db.php"; // PDO connection

// --------------------------
// Initialize Variables
// --------------------------
// For testing, hardcode the member ID:
$user_id = getUserId();

// Redirect if not logged in (Optional: remove if you want guest access)
if ($user_id == 0) {
    header("Location: login.php");
    exit;
}

$shipping = 15.00; 
$message = "";

// ------------------------------------
// 2. HANDLE FORM SUBMISSIONS (POST)
// ------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // --- A. Remove Item ---
    if (isset($_POST['remove_item'])) {
        $idToRemove = $_POST['remove_item'];
        
        // Use $_db instead of $pdo
        $stmt = $_db->prepare("DELETE FROM cart_item WHERE cart_item_id = ?");
        $stmt->execute([$idToRemove]);
        
        $message = "Item removed from cart.";
    } 
    
    // --- B. Update Quantities ---
    elseif (isset($_POST['update_cart'])) {
        $quantities = $_POST['quantity'] ?? []; // Array of [cart_item_id => number]
        
        foreach ($quantities as $id => $qty) {
            $qty = (int)$qty;
            if ($qty > 0) {
                // Use $_db instead of $pdo
                $stmt = $_db->prepare("UPDATE cart_item SET quantity = ? WHERE cart_item_id = ?");
                $stmt->execute([$qty, $id]);
            }
        }
        $message = "Cart updated successfully.";
    }
}

// --------------------------
// 3. FETCH CART DATA (GET)
// --------------------------

// A. Get the Cart ID for this member
// Use $_db
$stmt = $_db->prepare("SELECT cart_id FROM cart WHERE member_id = ?");
$stmt->execute([$user_id]);
$cart = $stmt->fetch();

if (!$cart) {
    $items = [];
} else {
    $cartID = $cart->cart_id;  // ← Change from $cart['cart_id'] to $cart->cart_id

    // B. Get Items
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
    $stmt->execute([$cartID]);
    $items = $stmt->fetchAll();
}

// ------------------------------------
// 4. PERFORM CALCULATIONS
// ------------------------------------
$subtotal = 0;
$totalItems = 0;

foreach ($items as $item) {
    $lineTotal = $item->price * $item->quantity;  // ← Change to object notation
    $subtotal += $lineTotal;
    $totalItems += $item->quantity;  // ← Change to object notation
}

$grandTotal = $subtotal + $shipping;

if ($totalItems == 0) {
    $grandTotal = 0;
    $shipping = 0;
}

$_title = 'My Shopping Cart - EKIA Online Furniture Store';
include 'includes/header.php'; 
?>

<main class="site-main">
    <div class="container">
        <h1>My Shopping Cart</h1>

        <?php if (!empty($items)): ?>
            <!-- Search Bar -->
            <div class="cart-search-container">
                <div class="search-wrapper">
                    <span class="search-icon">🔍</span>
                    <input type="text" 
                        id="cartSearch" 
                        placeholder="Search by product name" 
                        autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-btn" style="display: none;">
                        <span>✕</span>
                    </button>
                    <span class="results-badge">
                    <span id="visibleCount"><?= count($items) ?></span> / <?= count($items) ?> items
                    </span>
                </div>
            </div>
        <?php endif; ?>

            <form method="POST" action="cart.php" id="cartForm">

            <div class="cart-layout">
                
                <div class="cart-items-list">
                    <?php if (empty($items)): ?>
                        <p>Your cart is empty.</p>
                        <a href="product.php" class="btn btn-primary">Continue Shopping</a>
                    <?php else: ?>
                        <?php foreach ($items as $item): 
                            $itemSubtotal = $item->quantity * $item->price;
                        ?>
                            <div class="cart-item" data-item-id="<?= $item->cart_item_id ?>" data-price="<?= $item->price ?>">
                                <div class="item-select">
                                    <input type="checkbox" name="selectedItems[]" value="<?= $item->cart_item_id ?>" checked>
                                </div>

                                <a href="product_detail.php?id=<?= $item->product_id ?>">
                                    <img src="<?= htmlspecialchars($item->photo) ?>" alt="<?= htmlspecialchars($item->product_name) ?>">
                                </a>

                                <div class="item-info">
                                    <h3>
                                        <a href="product_detail.php?id=<?= $item->product_id ?>">
                                            <?= htmlspecialchars($item->product_name) ?>
                                        </a>
                                    </h3>
                                    <?php if (!empty($item->variant_color)): ?>
                                        <p class="variant-info">Color: <?= htmlspecialchars($item->variant_color) ?></p>
                                    <?php endif; ?>
                                    <p>Price: RM <?= number_format($item->price, 2) ?></p>
                                    
                                    <div class="quantity-control">
                                        <label for="qty-<?= $item->cart_item_id ?>">Qty:</label>
                                        <button type="button" class="qty-btn minus" data-item-id="<?= $item->cart_item_id ?>">−</button>
                                        <input type="number" 
                                               id="qty-<?= $item->cart_item_id ?>"
                                               name="quantity[<?= $item->cart_item_id ?>]" 
                                               class="quantity-input" 
                                               value="<?= $item->quantity ?>" 
                                               min="1"
                                               readonly>
                                        <button type="button" class="qty-btn plus" data-item-id="<?= $item->cart_item_id ?>">+</button>
                                    </div>
                                    
                                    <p>Subtotal: <strong class="item-subtotal">RM <?= number_format($itemSubtotal, 2) ?></strong></p>
                                </div>

                                <div class="item-actions">
                                    <button type="submit" name="remove_item" value="<?= $item->cart_item_id ?>" class="remove-btn">
                                        Remove
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if (!empty($items)): ?>
                <aside class="cart-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-line">
                        <span>Subtotal (<span id="total-items"><?= $totalItems ?></span> items)</span>
                        <span id="subtotal-amount">RM <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="summary-line">
                        <span>Shipping</span>
                        <span id="shipping-amount">RM <?= number_format($shipping, 2) ?></span>
                    </div>
                    <div class="summary-line total">
                        <span>Total</span>
                        <span id="grand-total">RM <?= number_format($grandTotal, 2) ?></span>
                    </div>

                    <button type="button" onclick="history.back()" class="update-btn">← Previous Page</button>
                    
                    <button type="submit" formaction="checkout.php" class="checkout-btn">
                        CHECKOUT
                    </button>
                </aside>
                <?php endif; ?>

            </div>
        </form>
    </div>
</main>

<script>
    const cartConfig = {
        shippingFee: <?= $shipping ?>,
        totalItems: <?= count($items) ?>
    };
</script>
<script src="<?= $pathPrefix ?>/js/cart.js"></script>

<?php include 'includes/footer.php'; ?>