<?php
require_once '../includes/auth.php';
include 'includes/function_admin.php';

$categories = getAllCategories($_db);
$existingColors = getAllProductVariant($_db);
$selectedSort = get('sort', 'none');
$selectedCategories = get('category', []);
$searchQuery = get('search', ''); 
$products = getProducts($_db, $selectedSort, $selectedCategories, $searchQuery);
$totalItems = count($products);

include '../includes/header.php'; 
?>


<main class="product-page">
    <div class="admin-top-bar">
        <a class="btn-add" onclick="openAddProductModal(); return false;">Add New Product</a>
    </div>

    <div class="content-wrapper">
        <aside class="sidebar">
            <div class="item-count"><?= $totalItems ?> Items</div>
            
            <h2 class="filter-header">Filter and sort</h2>
            <form method="GET" class="filter-form" id="filter-form">
                <?php if (!empty($searchQuery)): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>">
                <?php endif; ?>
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
                        <?php if (!empty($categories)) : ?>
                            <?php foreach ($categories as $cat) : ?>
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

                        <!-- Manage Category Button -->
                        <button type="button" class="btn-manage-category" onclick="openManageCategoryModal()">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14M5 12h14" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Manage Categories
                        </button>
                    </div>
                </div>

            </form>
        </aside>

        <section class="product-grid" id="admin-product-grid">
            <!-- Admin product list is loaded via AJAX -->
            <div id="admin-product-loading" style="text-align:center; padding:60px 0; color:var(--text-color2);">Loading products…</div>
        </section>

    </div>
</main>

<!-- Manage Category Modal -->
<section id="manage-category-modal" class="pd-modal-overlay">
    <div class="add-product-modal-box manage-category-modal-box">
        <button class="modal-close-btn-simple" onclick="closeManageCategoryModal()">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <h2 class="modal-title">Manage Categories</h2>

        <!-- Add New Category Form -->
        <div class="add-category-section">
            <h3 class="section-title">Add New Category</h3>
            <form id="add-category-form" class="add-category-form">
                <div class="form-group-inline">
                    <input type="text" id="new-category-name" name="category_name" placeholder="Category name" required>
                    <button type="submit" class="btn-submit">Add</button>
                </div>
                <span class="err" id="add-category-err"></span>
            </form>
        </div>

        <!-- Category List -->
        <div class="category-list-section">
            <h3 class="section-title">Existing Categories</h3>
            <div id="categories-list" class="categories-list">
                <div style="padding:20px;text-align:center;color:#666">Loading categories…</div>
            </div>
        </div>
    </div>
</section>

<!-- Add Product Modal -->
<section id="add-product-modal" class="pd-modal-overlay">
    <div class="add-product-modal-box">
        
        <!-- Close Button -->
        <button class="modal-close-btn-simple" onclick="closeAddProductModal()">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <h2 class="modal-title">Add New Product</h2>

        <form id="add-product-form" action="php/addProduct.php" method="POST" enctype="multipart/form-data" novalidate>
            <div class="add-product-layout">
                
                <!-- Left Side - Image Upload -->
                <div class="add-product-left">
                    <h3 class="section-title">Product Images</h3>
                    
                    <!-- Main Image Upload -->
                    <div class="main-image-upload">
                        <label for="main-image-input" class="upload-area" id="main-upload-area">
                            <div class="upload-placeholder">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                <p>Click to upload main image</p>
                                <span class="upload-hint">Recommended: 800x800px</span>
                            </div>
                            <img id="main-image-preview" class="image-preview hidden" src="" alt="Main preview">
                        </label>
                        <input type="file" id="main-image-input" name="main_image" accept="image/*" hidden>
                        <span class="err" id="main-image-err"></span>
                    </div>

                    <!-- Additional Images Upload -->
                    <div class="additional-images-section">
                        <h4 class>Additional Images (Optional)</h4>
                        <div class="additional-images-grid" id="additional-images-grid">
                            <!-- Additional image slots will be added here -->
                            <label class="add-image-slot" onclick="addImageSlot()">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                <span>Add Image</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Product Details -->
                <div class="add-product-right">
                    <h3 class="section-title">Product Details</h3>
                    
                    <!-- Product Name -->
                    <div class="form-group">
                        <label for="product-name">Product Name <span class="required">*</span></label>
                        <input type="text" id="product-name" name="product_name" placeholder="e.g., KIVIK 3-seat sofa" required>
                        <span class="err" id="product-name-err"></span>
                    </div>

                    <!-- Category -->
                    <div class="form-group">
                        <label for="category">Category <span class="required">*</span></label>
                        <select id="category" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat->category_id ?>">
                                    <?= htmlspecialchars($cat->name) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="err" id="category-err"></span>
                    </div>

                    <!-- Variant/Color -->
                    <div class="form-group">
                        <label for="variant-color">Variant Color <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="variant-color" 
                            name="variant_color" 
                            placeholder="e.g., Dark Grey, Bomstad Black, White" 
                            required>
                        <span class="hint-text">Enter the color/variant name for this product</span>
                        <span class="err" id="variant-color-err"></span>
                    </div>

                    <!-- Stock Quantity -->
                    <div class="form-group">
                        <label for="stock-quantity">Stock Quantity <span class="required">*</span></label>
                        <input type="number" id="stock-quantity" name="stock_quantity" min="0" value="0" required>
                        <span class="err" id="stock-quantity-err"></span>
                    </div>

                    <!-- Short Description -->
                    <div class="form-group">
                        <label for="short-desc">Short Description <span class="required">*</span></label>
                        <input type="text" id="short-desc" name="short_desc" placeholder="Brief product description (max 255 chars)" maxlength="255" required>
                        <span class="err" id="short-desc-err"></span>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label for="description">Full Description <span class="required">*</span></label>
                        <textarea id="description" name="description" rows="4" placeholder="Detailed product description..." required></textarea>
                        <span class="err" id="description-err"></span>
                    </div>

                    <!-- Price -->
                    <div class="form-group">
                        <label for="price">Price (RM) <span class="required">*</span></label>
                        <input type="number" id="price" name="price" step="0.01" min="0" placeholder="0.00" required>
                        <span class="err" id="price-err"></span>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeAddProductModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Add Product</button>
                    </div>
                </div>

            </div>
        </form>

    </div>
</section>

<!-- Edit Product Modal -->
<section id="edit-product-modal" class="pd-modal-overlay">
    <div class="add-product-modal-box">
        <button class="modal-close-btn-simple" onclick="closeEditProductModal()">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <h2 class="modal-title">Edit Product</h2>

        <form id="edit-product-form" action="php/editProduct.php" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="product_id" id="edit-product-id-input" value="">
            <input type="hidden" name="variant_id" id="edit-variant-id-input" value="">

            <div class="add-product-layout">
                <!-- Left: image area -->
                <div class="add-product-left">
                    <h3 class="section-title">Product Images</h3>

                    <div class="main-image-upload">
                        <label for="edit-main-image-input" class="upload-area" id="edit-main-upload-area">
                            <div class="upload-placeholder">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                <p>Click to upload main image</p>
                                <span class="upload-hint">Recommended: 800x800px</span>
                            </div>
                            <img id="edit-main-image-preview" class="image-preview hidden" src="" alt="Main preview">
                        </label>
                        <input type="file" id="edit-main-image-input" name="main_image" accept="image/*" hidden>
                        <span class="err" id="edit-main-image-err"></span>

                    </div>

                    <div class="additional-images-section">
                        <h4>Additional Images (Optional)</h4>
                        <div class="additional-images-grid" id="edit-additional-images-grid">
                            <!-- Filled by JS -->
                            <label class="add-image-slot" onclick="editAddImageSlot()">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                <span>Add Image</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right: product details + additional images -->
                <div class="add-product-right">
                    <h3 class="section-title">Product Details</h3>

                    <div class="form-group">
                        <label for="edit-product-id-field">Product ID</label>
                        <input type="text" id="edit-product-id-field" value="" readonly tabindex="-1" aria-readonly="true">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit-product-name">Product Name <span class="required">*</span></label>
                        <input type="text" id="edit-product-name" name="product_name" placeholder="e.g., KIVIK 3-seat sofa" required>
                        <span class="err" id="edit-product-name-err"></span>
                    </div>

                    <div class="form-group">
                        <label for="edit-category">Category <span class="required">*</span></label>
                        <select id="edit-category" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat->category_id ?>"><?= htmlspecialchars($cat->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="err" id="edit-category-err"></span>
                    </div>

                    <!-- Variant/Color -->
                    <div class="form-group">
                        <label for="edit-variant-color">Variant Color <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="edit-variant-color" 
                            name="variant_color" 
                            placeholder="e.g., Dark Grey, Bomstad Black, White" 
                            required>
                        <span class="hint-text">Enter the color/variant name for this product</span>
                        <span class="err" id="edit-variant-color-err"></span>
                    </div>

                    <!-- Stock Quantity -->
                    <div class="form-group">
                        <label for="edit-stock-quantity">Stock Quantity <span class="required">*</span></label>
                        <input type="number" id="edit-stock-quantity" name="stock_quantity" min="0" value="0" required>
                        <span class="err" id="edit-stock-quantity-err"></span>
                    </div>

                    <div class="form-group">
                        <label for="edit-short-desc">Short Description <span class="required">*</span></label>
                        <input type="text" id="edit-short-desc" name="short_desc" maxlength="255" required>
                        <span class="err" id="edit-short-desc-err"></span>
                    </div>

                    <div class="form-group">
                        <label for="edit-description">Full Description <span class="required">*</span></label>
                        <textarea id="edit-description" name="description" rows="4" required></textarea>
                        <span class="err" id="edit-description-err"></span>
                    </div>

                    <div class="form-group">
                        <label for="edit-price">Price (RM) <span class="required">*</span></label>
                        <input type="number" id="edit-price" name="price" step="0.01" min="0" required>
                        <span class="err" id="edit-price-err"></span>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeEditProductModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Update Details</button>
                    </div>
                </div>

            </div>
        </form>

    </div>
</section>

<!-- Add Color Modal -->
<section id="add-color-modal" class="pd-modal-overlay">
    <div class="add-product-modal-box add-color-modal-box">
        <button class="modal-close-btn-simple" onclick="closeAddColorModal()">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <h2 class="modal-title">Add Color — Existing Variants</h2>

        <div id="existing-variants-list" class="variants-list">
            <div style="padding:20px;text-align:center;color:#666">Loading…</div>
        </div>

        <!-- Add New Variant Button -->
        <div style="display: flex; justify-content: center; margin-top: 10px;">
            <button type="button" class="btn-add-new-variant" id="btn-add-new-variant-trigger">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
            </button>
        </div>
    </div>
</section>

<!-- Edit Variant Modal (for editing a single variant's color/stock/images) -->
<section id="edit-variant-modal" class="pd-modal-overlay">
    <div class="add-product-modal-box">
        <button class="modal-close-btn-simple" onclick="closeEditVariantModal()">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <h2 class="modal-title">Edit Variant</h2>

        <form id="edit-variant-form" action="php/editVariant.php" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="variant_id" id="edit-variant-id" value="">
            <input type="hidden" name="product_id" id="edit-variant-product-id" value="">

            <div class="add-product-layout">
                
                <!-- Left Side - Image Upload -->
                <div class="add-product-left">
                    <h3 class="section-title">Variant Images</h3>
                    
                    <!-- Main Image Upload -->
                    <div class="main-image-upload">
                        <label for="variant-main-image-input" class="upload-area" id="variant-main-upload-area">
                            <div class="upload-placeholder">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                <p>Click to upload main image</p>
                                <span class="upload-hint">Recommended: 800x800px</span>
                            </div>
                            <img id="variant-main-image-preview" class="image-preview hidden" src="" alt="Main preview">
                        </label>
                        <input type="file" id="variant-main-image-input" name="main_image" accept="image/*" hidden>
                        <span class="err" id="variant-main-image-err"></span>
                    </div>

                    <!-- Additional Images Upload -->
                    <div class="additional-images-section">
                        <h4>Additional Images (Optional)</h4>
                        <div class="additional-images-grid" id="variant-additional-images-grid">
                            <label class="add-image-slot" onclick="variantAddImageSlot()">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                <span>Add Image</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Variant Details -->
                <div class="add-product-right">
                    <h3 class="section-title">Variant Details</h3>
                    
                    <!-- Variant/Color -->
                    <div class="form-group">
                        <label for="variant-color-input">Variant Color <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="variant-color-input" 
                            name="variant_color" 
                            placeholder="e.g., Dark Grey, Bomstad Black, White" 
                            required>
                        <span class="hint-text">Enter the color/variant name for this product</span>
                        <span class="err" id="variant-color-err"></span>
                    </div>

                    <!-- Stock Quantity -->
                    <div class="form-group">
                        <label for="variant-stock-input">Stock Quantity <span class="required">*</span></label>
                        <input type="number" id="variant-stock-input" name="stock_quantity" min="0" value="0" required>
                        <span class="err" id="variant-stock-err"></span>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeEditVariantModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Update Variant</button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</section>

<!-- Add New Variant Modal -->
<section id="add-variant-modal" class="pd-modal-overlay">
    <div class="add-product-modal-box">
        <button class="modal-close-btn-simple" onclick="closeAddVariantModal()">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>

        <h2 class="modal-title">Add New Variant</h2>

        <form id="add-variant-form" action="php/addVariant.php" method="POST" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="product_id" id="add-variant-product-id" value="">

            <div class="add-product-layout">
                
                <!-- Left Side - Image Upload -->
                <div class="add-product-left">
                    <h3 class="section-title">Variant Images</h3>
                    
                    <!-- Main Image Upload -->
                    <div class="main-image-upload">
                        <label for="add-variant-main-image-input" class="upload-area" id="add-variant-main-upload-area">
                            <div class="upload-placeholder">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                                    <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                    <polyline points="21 15 16 10 5 21"></polyline>
                                </svg>
                                <p>Click to upload main image</p>
                                <span class="upload-hint">Recommended: 800x800px</span>
                            </div>
                            <img id="add-variant-main-image-preview" class="image-preview hidden" src="" alt="Main preview">
                        </label>
                        <input type="file" id="add-variant-main-image-input" name="main_image" accept="image/*" hidden required>
                        <span class="err" id="add-variant-main-image-err"></span>
                    </div>

                    <!-- Additional Images Upload -->
                    <div class="additional-images-section">
                        <h4>Additional Images (Optional)</h4>
                        <div class="additional-images-grid" id="add-variant-additional-images-grid">
                            <label class="add-image-slot" onclick="addVariantAddImageSlot()">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                </svg>
                                <span>Add Image</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Variant Details -->
                <div class="add-product-right">
                    <h3 class="section-title">Variant Details</h3>
                    
                    <!-- Variant/Color -->
                    <div class="form-group">
                        <label for="add-variant-color-input">Variant Color <span class="required">*</span></label>
                        <input 
                            type="text" 
                            id="add-variant-color-input" 
                            name="variant_color" 
                            placeholder="e.g., Dark Grey, Bomstad Black, White" 
                            required>
                        <span class="hint-text">Enter the color/variant name for this product</span>
                        <span class="err" id="add-variant-color-err"></span>
                    </div>

                    <!-- Stock Quantity -->
                    <div class="form-group">
                        <label for="add-variant-stock-input">Stock Quantity <span class="required">*</span></label>
                        <input type="number" id="add-variant-stock-input" name="stock_quantity" min="0" value="0" required>
                        <span class="err" id="add-variant-stock-err"></span>
                    </div>

                    <!-- Submit Buttons -->
                    <div class="form-actions">
                        <button type="button" class="btn-cancel" onclick="closeAddVariantModal()">Cancel</button>
                        <button type="submit" class="btn-submit">Add Variant</button>
                    </div>
                </div>

            </div>
        </form>
    </div>
</section>

<script src="/admin/js/product_admin.js"></script>

<?php
include '../includes/footer.php'; 
?>