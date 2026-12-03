<?php
require_once 'includes/auth.php';
// -----------------------------------------------------------------
// product id & user id
// -----------------------------------------------------------------
$product_id = get('id');
$user_id = getUserId();
$is_logged_in = ($user_id) ? true : false;
$user_role = 'guest';
if ($is_logged_in) {
    $user_role = role($_db, $user_id);
}
$currentUser = null;
if ($is_logged_in) {
    $currentUser = getUserInfo($_db, $user_id);
}

$product  = getProductById($_db, $product_id);
$variants = getProductVariants($_db, $product_id);
$photos   = getProductPhotos($_db, $product_id);
$topReviews = getTopReviews($_db, $product_id);
$currentSort = isset($_GET['review_sort']) ? $_GET['review_sort'] : 'most_recent';
$allReviews = getAllReviews($_db, $product_id, $currentSort);

// review bar
$rawDist = getReviewDistribution($_db, $product_id);
$starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
if (!empty($rawDist)) {
    foreach ($rawDist as $r) {
        $starCounts[$r->rating] = $r->count;
    }
}
$totalReviewsForBars = $product->review_count > 0 ? $product->review_count : 1;

if (!$product) {
    echo "Product not found.";
    exit;
}

$mainImage = 'images/default_product.jpg'; 
if (!empty($photos)) {
    if (isset($photos[0])) {
        $mainImage = $photos[0]->photo_url;
    }
}

// ------------------------------------------------------------------

include 'includes/header.php';
?>
<script>
    recordBrowsed(<?= $user_id ?? 0 ?>, <?= $product_id ?? 0 ?>);
</script>
<div class="product-detail-page">
    <div class="pd-container">
        
        <div class="pd-gallery-section">
            <div class="pd-thumbnail-list">
                <?php 
                $defaultVariantId = !empty($variants) ? $variants[0]->variant_id : null;
                
                $displayPhotos = [];
                if (!empty($photos)) {
                    foreach ($photos as $p) {

                        if (strval($p->variant_id) === strval($defaultVariantId) || is_null($p->variant_id)) {
                            $displayPhotos[] = $p;
                        }
                    }
                }

                if (empty($displayPhotos)) {
                    $displayPhotos = $photos;
                }
                ?>

                <?php if (!empty($displayPhotos)): ?>
                    <?php foreach ($displayPhotos as $index => $photo): ?>
                        <?php 
                            $isActive = ($index === 0) ? 'active' : ''; 
                        ?>
                        <div class="pd-thumb-item <?= $isActive ?>" 
                             onclick="switchMainImage(this, '<?= $photo->photo_url ?>')">
                            <img src="<?= $photo->photo_url ?>" alt="<?= $product->product_name ?>">
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="pd-thumb-item active">
                        <img src="images/default_product.jpg" alt="No image">
                    </div>
                <?php endif; ?>
            </div>

            <div class="pd-main-image">
                <img id="mainImage" src="<?= $mainImage ?>" alt="<?= $product->product_name ?>">
            </div>
        </div>

        <div class="pd-info-section">
    
            <div class="pd-header">
                <div class="pd-title-wrapper">
                    <h1 class="pd-title"><?= $product->product_name ?></h1>
                    <?php if ($user_role !== 'admin'): ?>
                        <button class="pd-wishlist-btn wishlist-btn" data-product-id="<?= $product->product_id ?>">
                            <svg viewBox="0 0 24 24" width="28" height="28" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                            </svg>
                        </button>
                    <?php endif; ?>
                </div>
                
                <p class="pd-short-desc"><?= $product->short_desc ?></p>
                
                <div class="pd-price-wrapper">
                    <span class="currency">RM</span>
                    <span class="price"><?= number_format($product->price, 2) ?></span>
                </div>

                <div class="pd-rating">
                    <?php if (isset($product->review_count) && $product->review_count > 0) : ?>
                        <div class="stars-outer">
                            <div class="stars-inner" style="width: <?= (($product->avg_rating ?? 0) / 5) * 100 ?>%"></div>
                        </div>
                        <span class="review-count">(<?= $product->review_count ?> reviews)</span>
                    
                    <?php else : ?>
                        <span class="no-rating-text">No reviews yet</span>
                    <?php endif; ?>
                </div>
                
            </div>

            

            <div class="pd-variant-section">
                <h3 class="variant-label">Choose cover</h3>
                
                <?php
                $currentVariant = null;
                $currentColorName = "Standard";
                $maxStock = 5;
                
                if (!empty($variants)) {
                    $currentVariant = $variants[0];
                    $currentColorName = $currentVariant->color; 
                    $maxStock = $currentVariant->stock_quantity;
                }
                ?>

                <p class="variant-selected-name" id="selected-color-name"><?= $currentColorName ?></p>

                <div class="variant-grid">
                    <?php if (!empty($variants)): ?>
                        <?php foreach ($variants as $index => $variant): ?>
                            <?php 
                                $variantImage = isset($photos[0]) ? $photos[0]->photo_url : 'images/default_product.jpg';
                                if (!empty($photos)) {
                                    foreach ($photos as $p) {
                                        if (isset($p->variant_id) && strval($p->variant_id) === strval($variant->variant_id)) {
                                            $variantImage = $p->photo_url;
                                            break;
                                        }
                                    }
                                }
                                $isSelected = ($index === 0) ? 'selected' : '';

                                $safeColorName = htmlspecialchars($variant->color ?? 'Standard', ENT_QUOTES);
                                $stockQty = (int)($variant->stock_quantity ?? 0);
                            ?>
                            
                            <div class="variant-option <?= $isSelected ?>" 
                                title="<?= $safeColorName ?>"
                                data-stock="<?= $stockQty ?>"
                                onclick="updateColorName(this, '<?= $safeColorName ?>', <?= $stockQty ?>, '<?= $variant->variant_id ?>')">
                                
                                <img src="<?= $variantImage ?>" alt="<?= $safeColorName ?>">
                            </div>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: #999;">No variants available.</p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($user_role !== 'admin'): ?>
                <div class="pd-actions">
                    <div class="quantity-selector">
                        <button type="button" class="qty-btn minus" onclick="changeQty(-1)">−</button>
                        <input type="number" id="product-qty" value="1" min="1" readonly>
                        <button type="button" class="qty-btn plus" onclick="changeQty(1)">+</button>
                    </div>

                    <?php 
                    // check stock
                    $initialStock = !empty($variants) ? $variants[0]->stock_quantity : 0;
                    $isOutOfStock = ($initialStock <= 0);
                    ?>

                    <?php if ($isOutOfStock): ?>
                        <button class="pd-add-to-cart-btn out-of-stock" disabled>
                            Not Available
                        </button>
                    <?php else: ?>
                        <button class="pd-add-to-cart-btn" 
                                data-product-id="<?= $product->product_id ?>"
                                data-product-name="<?= htmlspecialchars($product->product_name) ?>">
                            Add to cart
                        </button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <div class="pd-bottom-section">
        <h3 class="pd-desc-title">Description</h3>
        
        <div class="pd-desc-text">
            <p><?= $product->description ?></p>
        </div>
    </div>
    
    <!-- Review -->
    <div class="pd-reviews-section">
        <h3 class="pd-desc-title">Customer reviews</h3>

        <div class="reviews-container">
            <div class="reviews-slider-box">
                <?php if (!empty($topReviews)): ?>
                    
                    <div class="slides-wrapper">
                        <?php foreach ($topReviews as $index => $review): ?>
                            <?php
                                $displayDate = date('d M Y', strtotime($review->review_date));
                                $displayName = $review->name;
                            ?>
                            <div class="review-slide <?= $index === 0 ? 'active' : '' ?>" data-index="<?= $index ?>">
                                <div class="review-row-user">
                                    <span class="user-name"><?= htmlspecialchars($displayName) ?></span>
                                </div>
                                <div class="review-row-rating">
                                    <div class="stars-outer">
                                        <div class="stars-inner" style="width: <?= ($review->rating / 5) * 100 ?>%"></div>
                                    </div>
                                    <span class="rating-num"><?= number_format($review->rating, 1) ?></span>
                                </div>
                                <div class="review-row-content">
                                    <p class="content-text"><?= htmlspecialchars($review->review_text) ?></p>
                                </div>
                                <div class="review-row-date">
                                    <span class="date-text"><?= $displayDate ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="slider-dots">
                        <?php foreach ($topReviews as $index => $review): ?>
                            <span class="dot <?= $index === 0 ? 'active' : '' ?>" onclick="switchReview(<?= $index ?>)"></span>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    
                    <div style="height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding: 20px;">
                        <h3 style="font-size: 2em; font-weight: 700; margin-bottom: 10px; color: var(--text-color);">No reviews yet</h3>
                        <p style="color: var(--text-color2); line-height: 1.6; margin-bottom: 20px;">
                            This product hasn't received any reviews yet.
                        </p>
                    </div>

                <?php endif; ?>
            </div>

            <div class="reviews-summary-box">
                <div class="summary-content">
                    <?php 
                        $avgRating = isset($product->avg_rating) ? (float)$product->avg_rating : 0;
                        $reviewCount = isset($product->review_count) ? (int)$product->review_count : 0;
                    ?>

                    <?php if ($reviewCount > 0): ?>
                        <div class="big-score"><?= number_format($avgRating, 1) ?></div>
                        
                        <div class="total-stars">
                            <div class="stars-outer">
                                <div class="stars-inner" style="width: <?= ($avgRating / 5) * 100 ?>%"></div>
                            </div>
                        </div>
                        
                        <p class="total-count"><?= $reviewCount ?> reviews</p>
                        
                        <button class="view-all-reviews-btn" onclick="toggleReviewsModal(true)">View all reviews</button>

                    <?php else: ?>
                        <div style="color: var(--text-color2);">
                            <div style="font-size: 3em; font-weight: 800; color: #e0e0e0; line-height: 1; margin-bottom: 10px;">😎</div>
                            <p style="font-size: 1.1em; font-weight: bold; margin-bottom: 5px;">No reviews yet</p>
                            <p style="font-size: 0.9em;">Be the first to share your thoughts!</p>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <?php if ($user_role !== 'admin'): ?>

        <div class="pd-write-review-section">
            <h3 class="pd-desc-title">Write a review</h3>
            
            <form action="/php/add_review.php" method="POST" id="reviewForm">
                <input type="hidden" name="product_id" value="<?= $product_id ?>">

                <div class="write-review-box">
                    
                    <div class="wr-user-info">
                        <div class="wr-avatar">
                            <?php if ($is_logged_in && !empty($currentUser)): ?>
                                
                                <?php if (!empty($currentUser->avatar_url)): ?>
                                    <img src="<?= htmlspecialchars($currentUser->avatar_url) ?>" 
                                         alt="Avatar" 
                                         style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
                                
                                <?php else: ?>
                                    <span><?= strtoupper(substr($currentUser->name, 0, 1)) ?></span>
                                <?php endif; ?>

                            <?php else: ?>
                                <span>?</span>
                            <?php endif; ?>
                        </div>

                        <span class="wr-username">
                            <?= ($is_logged_in && !empty($currentUser)) ? htmlspecialchars($currentUser->name) : 'Guest' ?>
                        </span>
                    </div>

                    <div class="wr-rating-group">
                        <span class="rating-label">Your rating</span>
                        <div class="star-rating-input auth-check">
                            <input type="radio" id="star5" name="rating" value="5" /><label for="star5"></label>
                            <input type="radio" id="star4" name="rating" value="4" /><label for="star4"></label>
                            <input type="radio" id="star3" name="rating" value="3" /><label for="star3"></label>
                            <input type="radio" id="star2" name="rating" value="2" /><label for="star2"></label>
                            <input type="radio" id="star1" name="rating" value="1" /><label for="star1"></label>
                        </div>
                    </div>

                    <div class="wr-input-group">
                        <textarea name="review_text" class="wr-comment-box auth-check" placeholder="Share your thoughts..."></textarea>
                    </div>

                    <button type="submit" class="wr-submit-btn">Submit review</button>

                </div>
            </form>
        </div>

    <?php endif; ?>
</div>

<section id="reviews-modal" class="pd-modal-overlay">
    <div class="pd-modal-box">
        
        <button class="modal-close-btn-simple" onclick="toggleReviewsModal(false)">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <div class="modal-layout-grid">
            <div class="modal-left-panel">
                <h2 class="modal-heading-left">Reviews</h2>
                
                <div class="modal-big-score-area">
                    <span class="score-number">
                        <?= number_format((float)$product->avg_rating, 1) ?>
                    </span>
                    
                    <div class="score-stars">
                        <div class="stars-outer">
                            <div class="stars-inner" style="width: <?= (($product->avg_rating ?? 0) / 5) * 100 ?>%"></div>
                        </div>
                        <span class="score-count"><?= $product->review_count ?> reviews</span>
                    </div>
                </div>

                <div class="rating-bars">
                    <?php 
                    foreach ($starCounts as $star => $count): 
                        $percent = ($count / $totalReviewsForBars) * 100;
                    ?>
                        <div class="bar-row">
                            <span class="star-label"><?= $star ?> stars</span>
                            
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?= $percent ?>%"></div>
                            </div>
                            
                            <span class="star-count"><?= $count ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="modal-right-panel">
                
                <div class="modal-right-header">
                    <h3 class="modal-heading-right">Customer reviews</h3>
                    
                    <div class="custom-sort-dropdown">
                        <button class="sort-trigger-btn" onclick="toggleSortMenu(event)">
                            Sort by
                            <svg class="sort-arrow-icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 9L12 15L18 9" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </button>

                        <div class="sort-options-menu" id="sortMenu">
                            <div class="sort-option-item" onclick="selectSort('most_recent')">Most recent</div>
                            <div class="sort-option-item" onclick="selectSort('oldest')">Oldest</div>
                            <div class="sort-option-item" onclick="selectSort('highest_rated')">Highest rated</div>
                            <div class="sort-option-item" onclick="selectSort('lowest_rated')">Lowest rated</div>
                        </div>
                    </div>
                </div>

                <div class="modal-review-list-container">
                    <?php if (!empty($allReviews)): ?>
                        <?php foreach ($allReviews as $review): ?>
                            <?php 
                                $modalDate = date('d M Y', strtotime($review->review_date));
                                $modalName = $review->name;
                            ?>
                            
                            <div class="modal-review-item">
                                <div class="m-review-header">
                                    <div class="m-stars">
                                        <div class="stars-outer" style="transform: scale(0.9); transform-origin: left center;">
                                            <div class="stars-inner" style="width: <?= ($review->rating / 5) * 100 ?>%"></div>
                                        </div>
                                    </div>
                                    <span class="m-date"><?= $modalDate ?></span>
                                </div>
                                <h4 class="m-user"><?= $modalName ?></h4>
                                <p class="m-text"><?= $review->review_text ?></p>
                            </div>

                        <?php endforeach; ?>
                    <?php else: ?>
                        
                        <div style="padding: 40px; text-align: center; color: #999;">
                            <p>No reviews yet.</p>
                        </div>

                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</section>
<script>
    const productConfig = {
        photos: <?= json_encode($photos) ?>,
        isLoggedIn: <?= json_encode($is_logged_in) ?>,
        initialStock: <?= !empty($variants) ? $variants[0]->stock_quantity : 10 ?>,
        initialVariantId: <?= !empty($variants) ? $variants[0]->variant_id : 'null' ?>,
    };
</script>
<script src="/js/productDetail.js"></script>

<?php include 'includes/footer.php'; ?>