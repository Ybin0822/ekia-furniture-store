<?php
require_once 'includes/auth.php';

// Check if user is logged in
$user_id = getUserId();
if (!$user_id) {
    header("Location: /");
    exit;
}

// Get user's wishlist items
$wishlistItems = getWishlistItems($_db, $user_id);

include 'includes/header.php';
?>

<main class="wishlist-page">
    <div class="wishlist-header">
        <h1>My Wishlist (<?= count($wishlistItems) ?>)</h1>
        
        <?php if (!empty($wishlistItems)): ?>
        <div class="wishlist-actions">
            <button class="select-all-btn" onclick="toggleSelectAll()">Select All</button>
            <button class="delete-selected-btn" id="deleteSelectedBtn" onclick="deleteSelected()">
                Delete Selected
            </button>
        </div>
        <?php endif; ?>
    </div>

    <?php if (empty($wishlistItems)): ?>
        <div class="empty-wishlist">
            <div class="empty-icon-wrapper">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
            </div>
            <h2>Your wishlist is empty</h2>
            <p>Discover products you'll love and add them to your wishlist</p>
            <a href="/product.php" class="browse-btn">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="wishlist-table">
            <?php foreach ($wishlistItems as $item): ?>
                <div class="wishlist-row" data-wishlist-id="<?= $item->wishlist_id ?>">
                    <div class="row-checkbox">
                        <input type="checkbox" class="item-checkbox" data-wishlist-id="<?= $item->wishlist_id ?>">
                    </div>
                    
                    <div class="row-image" onclick="window.location.href='/product_detail.php?id=<?= $item->product_id ?>'">
                        <img src="<?= htmlspecialchars($item->photo_url ?? 'images/default_product.jpg') ?>" 
                             alt="<?= htmlspecialchars($item->product_name) ?>">
                    </div>
                    
                    <div class="row-info">
                        <div class="row-name" onclick="window.location.href='/product_detail.php?id=<?= $item->product_id ?>'"><?= htmlspecialchars($item->product_name) ?></div>
                        <div class="row-price">RM <?= number_format($item->price, 2) ?></div>
                    </div>
                    
                    <div class="row-date">
                        <?= date('d/m/Y', strtotime($item->date)) ?> Added
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<script src="/js/wishlist.js"></script>

<?php include 'includes/footer.php'; ?>