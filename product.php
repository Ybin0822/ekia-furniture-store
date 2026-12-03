<?php
require_once 'includes/auth.php';
$_title = 'Product';

// navigate to admin dashboard if admin logged in
$user_id = getUserId();
$user_role = 'guest';
$is_logged_in = ($user_id) ? true : false; 
if ($is_logged_in) {
    $user_role = role($_db, $user_id);

    if ($user_role == 'admin') {
        header("Location: admin/product_admin.php");
        exit;
    }
}

$categories_db = getAllCategories($_db);
$selectedSort = get('sort', 'none');
$selectedCategories = get('category', []);
$searchQuery = get('search', '');

include 'includes/header.php';
?>

<!-- NOTE: product grid is now loaded via AJAX at /ajax/get_products.php -->

<main class="product-page">
    <div class="content-wrapper">
        <aside class="sidebar">
            <div class="item-count">Loading…</div>
            
            <h2 class="filter-header">Filter and sort</h2>
            <form method="GET" class="filter-form" id="filter-form">

                <div class="filter-section sort-section">
                    <div class="section-title-wrapper" data-target="sort-options" data-state="expanded">
                        <label class="section-title">Sort</label>
                        <span class="toggle-arrow">
                            <svg class="sort-arrow-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 9L12 15L18 9" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </span>
                    </div>
                    
                    <div class="options-list sort-options">
                        <label class="radio-option">
                            Price: Low to High
                            <input type="radio" name="sort" value="price_low_to_high" onchange="this.form.submit()" <?= $selectedSort == 'price_low_to_high' ? 'checked' : '' ?>>
                        </label>
                        <label class="radio-option">
                            Price: High to Low
                            <input type="radio" name="sort" value="price_high_to_low" onchange="this.form.submit()" <?= $selectedSort == 'price_high_to_low' ? 'checked' : '' ?>>
                        </label>
                        <label class="radio-option">
                            Customer Rating
                            <input type="radio" name="sort" value="customer_rating" onchange="this.form.submit()" <?= $selectedSort == 'customer_rating' ? 'checked' : '' ?>>
                        </label>
                        <input type="radio" name="sort" value="none" style="display:none;" <?= $selectedSort == 'none' || $selectedSort == '' ? 'checked' : '' ?>>
                    </div>
                </div>

                <div class="filter-section category-section">
                    <div class="section-title-wrapper" data-target="category-options" data-state="collapsed">
                        <label class="section-title">Category</label>
                        <span class="toggle-arrow">
                            <svg class="sort-arrow-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M6 9L12 15L18 9" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </span>
                    </div>
                    
                    <div class="options-list category-options hidden-options">
                        <?php if (!empty($categories_db)) : ?>
                            <?php foreach ($categories_db as $cat) : ?>
                                <label class="checkbox-option">
                                    <span class="checkbox-label"><?= htmlspecialchars($cat->name) ?></span>
                                    <input 
                                        type="checkbox" 
                                        name="category[]" 
                                        value="<?= htmlspecialchars($cat->name) ?>"
                                        onchange="this.form.submit()"
                                        <?= in_array($cat->name, $selectedCategories) ? 'checked' : '' ?>
                                    >
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </form>
        </aside>

        <section class="product-grid" id="product-grid">
            <!-- Products are rendered here via AJAX -->
            <div id="product-loading" style="text-align:center; padding:60px 0; color:var(--text-color2);">Loading products…</div>
        </section>
    </div>
</main>
<script src="/js/productList.js"></script>

<?php
include 'includes/footer.php'; 
?>