let additionalImageCount = 0;
const maxAdditionalImages = 9;

$(document).ready(function() {
    $('.section-title-wrapper').on('click', function() {
        const $wrapper = $(this);
        const targetClass = $wrapper.data('target');
        const $targetList = $('.' + targetClass);
        const $imgArrow = $wrapper.find('.toggle-arrow img.arrow-icon');
        const $svgArrow = $wrapper.find('.toggle-arrow .sort-arrow-icon');

        $targetList.slideToggle(200, function() {
            if ($targetList.is(':visible')) {
                $wrapper.data('state', 'expanded');
                $wrapper.addClass('expanded');
                if ($svgArrow.length) { $svgArrow.css('transform','rotate(180deg)'); }
                if ($imgArrow.length) { $imgArrow.attr('src', '../../images/icon/arrow_up.svg'); }
            } else {
                $wrapper.data('state', 'collapsed');
                $wrapper.removeClass('expanded');
                if ($svgArrow.length) { $svgArrow.css('transform','rotate(0deg)'); }
                if ($imgArrow.length) { $imgArrow.attr('src', '../../images/icon/arrow_down.svg'); }
            }
        });
    });

    // 初始化箭头状态
    $('.section-title-wrapper').each(function() {
        const $wrapper = $(this);
        const targetClass = $wrapper.data('target');
        const $targetList = $('.' + targetClass);
        const $imgArrow = $wrapper.find('.toggle-arrow img.arrow-icon');
        const $svgArrow = $wrapper.find('.toggle-arrow .sort-arrow-icon');
        
        if ($targetList.hasClass('hidden-options') && !$targetList.find('input:checked').length) {
            $targetList.hide();
            $wrapper.data('state', 'collapsed');
            $wrapper.removeClass('expanded');
            if ($svgArrow.length) { $svgArrow.css('transform','rotate(0deg)'); }
            if ($imgArrow.length) { $imgArrow.attr('src', '../../images/icon/arrow_down.svg'); }
        } else {
            // 如果有选中项，或者是 Sort 区域，默认展开
            $targetList.show(); 
            $wrapper.data('state', 'expanded');
            $wrapper.addClass('expanded');
            if ($svgArrow.length) { $svgArrow.css('transform','rotate(180deg)'); }
            if ($imgArrow.length) { $imgArrow.attr('src', '../../images/icon/arrow_up.svg'); }
        }
    });

    // --- Admin: AJAX product loader ---
    // ms between each admin card's reveal; increase for slower appearance
    const ADMIN_CARD_STAGGER = 45;
    function fetchAdminProducts(params = {}) {
        const formData = $('#filter-form').serializeArray();
        let qs = $.param(params || {});
        const extra = $.param(formData);
        if (extra) qs = qs ? (qs + '&' + extra) : extra;

        // subtle loading UX for admin grid
        if ($('#admin-product-grid').children().length === 0) {
            $('#admin-product-grid').html('<div id="admin-product-loading" style="text-align:center; padding:60px 0; color:var(--text-color2);">Loading products…</div>');
        } else {
            $('#admin-product-grid').addClass('loading');
        }

        $.getJSON('../../ajax/get_products.php?' + qs)
            .done(function(res) {
                $('#admin-product-grid').removeClass('loading');

                if (!res.success) {
                    $('#admin-product-grid').html('<p class="no-results">Failed to load products.</p>');
                    return;
                }

                if (res.total === 0) {
                    $('#admin-product-grid').html('<p class="no-results">No products found.</p>');
                    $('.item-count').text('0 Items');
                    return;
                }

                $('.item-count').text(res.total + ' Items');

                let html = '';
                res.products.forEach(function(p) {
                    // admin pages need different path prefixes for images/details
                    const imgSrc = '../../' + p.photo;
                    const detailHref = '../../product_detail.php?id=' + p.product_id;

                    html += `
                        <div class="product-card">
                            <div class="product-image">
                                <a href="${detailHref}">
                                    <img src="${imgSrc}" alt="${escapeHtml(p.product_name)}">
                                </a>
                            </div>
                            <div class="product-details">
                                <p class="product-name">${escapeHtml(p.product_name)}</p>
                                <p class="product-description">${escapeHtml(p.short_desc || '')}</p>
                                <div class="product-price">RM ${Number(p.price).toFixed(2)}</div>
                                <div class="admin-actions">
                                    <a class="btn-action btn-edit" data-product-id="${p.product_id}">Edit</a>
                                    <a class="btn-action btn-add-color" data-product-id="${p.product_id}">Add Color</a>
                                </div>
                                <div class="admin-actions remove-row">
                                    <a class="btn-action btn-remove" data-product-id="${p.product_id}">Remove</a>
                                </div>
                            </div>
                        </div>
                    `;
                });

                $('#admin-product-grid').html(html);

                // animate in
                requestAnimationFrame(function() {
                    $('#admin-product-grid .product-card').each(function(i) {
                        const $card = $(this);
                        setTimeout(function() { $card.addClass('show'); }, i * ADMIN_CARD_STAGGER);
                    });
                });
            })
            .fail(function() {
                $('#admin-product-grid').removeClass('loading').html('<p class="no-results">Failed to load products (server error).</p>');
            });
    }

    // Prevent direct form submit, use AJAX filters
    $('#filter-form').on('submit', function(e) { e.preventDefault(); fetchAdminProducts(); });

    // Debounce input changes to avoid rapid fetches and flashing
    let adminFetchTimer;
    $('#filter-form input').on('change', function() {
        clearTimeout(adminFetchTimer);
        adminFetchTimer = setTimeout(function() { fetchAdminProducts(); }, 200);
    });

    // Initial admin load
    fetchAdminProducts();

    // Delegate Remove handler to call delete endpoint
    $(document).on('click', '.btn-remove', function(e) {
        e.preventDefault();
        const $btn = $(this);
        const productId = $btn.data('product-id');
        if (!confirm('Are you sure you want to delete this product? This will permanently remove variants, photos, reviews and cart references.')) return;

        $btn.prop('disabled', true).text('Deleting...');

        $.post('/admin/php/deleteProduct.php', { product_id: productId }, function(res) {
            if (res && res.success) {
                alert('Product deleted successfully.');
                fetchAdminProducts();
            } else {
                alert('Delete failed: ' + (res && res.message ? res.message : 'Unknown error'));
            }
        }, 'json').fail(function() {
            alert('Server error while deleting product.');
        }).always(function() {
            $btn.prop('disabled', false).text('Remove');
        });
    });

    // Delegate Edit handler to open edit modal
    $(document).on('click', '.btn-edit', function(e) {
        e.preventDefault();
        const pid = $(this).data('product-id');
        console.log('[admin] Edit clicked, productId:', pid);
        try {
            openEditProductModal(pid);
        } catch (err) {
            console.error('[admin] Error opening edit modal', err);
            alert('Error opening edit modal: ' + (err && err.message ? err.message : err));
        }
    });

    // Delegate Add Color handler to open Add Color modal and list variants
    $(document).on('click', '.btn-add-color', function(e) {
        e.preventDefault();
        const productId = $(this).data('product-id');
        if (!productId) return;

        const $modal = $('#add-color-modal');
        const $list = $('#existing-variants-list');
        $list.html('<div style="padding:20px;text-align:center;color:#666">Loading variants…</div>');

        fetch('/admin/php/getProduct.php?product_id=' + encodeURIComponent(productId))
            .then(r => r.json())
            .then(res => {
                if (!res.success) {
                    $list.html('<div style="padding:20px;text-align:center;color:#d00">Failed to load variants.</div>');
                    return;
                }
                const variants = res.variants || [];
                const photos = res.photos || {};
                const product = res.product || {};

                if (!variants.length) {
                    $list.html('<div style="padding:20px;text-align:center;color:#666">No variants found for this product.</div>');
                } else {
                    let html = '';
                    variants.forEach(function(v) {
                        const vid = String(v.variant_id);
                        const phArr = photos[vid] || [];
                        let src = '';
                        if (phArr && phArr.length) src = '../../' + phArr[0];
                        else if (product.photo) src = '../../' + product.photo;
                        else src = '../../images/icon/placeholder.png';

                        html += `
                            <div class="variant-item" onclick="openEditVariantModal('${vid}', '${productId}')" style="cursor: pointer;">
                                <img class="variant-thumb" src="${src}" alt="">
                                <div class="variant-info">
                                    <div class="variant-color">${escapeHtml(v.color || 'N/A')}</div>
                                    <div class="variant-stock">Stock: ${escapeHtml(String(v.stock_quantity || 0))}</div>
                                </div>
                            </div>
                        `;
                    });
                    $list.html(html);
                }

                // open modal
                $modal.addClass('open');
                document.body.style.overflow = 'hidden';
            }).catch(function() {
                $list.html('<div style="padding:20px;text-align:center;color:#d00">Server error loading variants.</div>');
            });
    });


    
    // --- Wishlist Logic ---
    let wishlist = JSON.parse(localStorage.getItem('wishlist') || '[]');

    wishlist.forEach(function(productId) {
        $('.wishlist-btn[data-product-id="' + productId + '"]').addClass('active');
    });

    $('.wishlist-btn').on('click', function() {
        const $btn = $(this);
        const productId = $btn.data('product-id');
        
        $btn.toggleClass('active'); 
        
        if ($btn.hasClass('active')) {
            wishlist.push(productId);
        } else {
            wishlist = wishlist.filter(id => id !== productId);
        }
        
        wishlist = [...new Set(wishlist)];
        localStorage.setItem('wishlist', JSON.stringify(wishlist));
    });
});


// Open Modal
function openAddProductModal() {
    document.getElementById('add-product-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

// Close Modal
function closeAddProductModal() {
    if (confirm('Are you sure you want to cancel? All unsaved changes will be lost.')) {
        document.getElementById('add-product-modal').classList.remove('open');
        document.body.style.overflow = '';
        resetForm();
    }
}

// Close on overlay click
document.getElementById('add-product-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAddProductModal();
    }
});

// Close edit modal on overlay click
const editModal = document.getElementById('edit-product-modal');
if (editModal) {
    editModal.addEventListener('click', function(e) {
        if (e.target === this) closeEditProductModal();
    });
}

// Main Image Preview
document.getElementById('main-image-input').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        if (!file.type.startsWith('image/')) {
            showError('main-image-err', 'Please select a valid image file.');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('main-image-preview');
            const placeholder = document.querySelector('.upload-placeholder');
            const uploadArea = document.querySelector('.upload-area');

            preview.src = e.target.result;
            preview.classList.remove('hidden');
            placeholder.style.display = 'none';

            // Add a remove button overlay if not present
            let removeBtn = uploadArea.querySelector('.main-remove-btn');
            if (!removeBtn) {
                removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'main-remove-btn';
                removeBtn.title = 'Remove main image';
                removeBtn.innerHTML = '&times;';
                removeBtn.addEventListener('click', function() {
                    const input = document.getElementById('main-image-input');
                    input.value = '';
                    preview.src = '';
                    preview.classList.add('hidden');
                    placeholder.style.display = 'flex';
                    // fade out
                    removeBtn.style.transition = 'opacity 0.15s';
                    removeBtn.style.opacity = '0';
                    setTimeout(() => removeBtn.remove(), 160);
                });
                uploadArea.appendChild(removeBtn);
            }
        };
        reader.readAsDataURL(file);
        clearError('main-image-err');
    }
});

// Edit modal main image preview handler
const editMainInput = document.getElementById('edit-main-image-input');
if (editMainInput) {
    editMainInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) { alert('Please select an image'); return; }
        const reader = new FileReader();
        reader.onload = function(ev) {
            const preview = document.getElementById('edit-main-image-preview');
            preview.src = ev.target.result;
            preview.classList.remove('hidden');
            // ensure remove button exists
            const uploadArea = document.getElementById('edit-main-upload-area');
            if (!uploadArea.querySelector('.main-remove-btn')) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'main-remove-btn';
                btn.title = 'Remove main image';
                btn.innerHTML = '&times;';
                btn.addEventListener('click', function() {
                    try { document.getElementById('edit-main-image-input').value = ''; } catch(e){}
                    preview.src = '';
                    preview.classList.add('hidden');
                    btn.remove();
                });
                uploadArea.appendChild(btn);
            }
        };
        reader.readAsDataURL(file);
    });
}

// Add Additional Image Slot
function addImageSlot() {
    if (additionalImageCount >= maxAdditionalImages) {
        alert(`Maximum ${maxAdditionalImages} additional images allowed.`);
        return;
    }
    
    const grid = document.getElementById('additional-images-grid');
    const addBtn = grid.querySelector('.add-image-slot');
    
    const slotId = `additional-img-${Date.now()}`;
    const slot = document.createElement('div');
    slot.className = 'additional-image-item';
    slot.innerHTML = `
        <input type="file" id="${slotId}" class="additional-image-input" name="additional_images[]" accept="image/*" hidden>
        <label for="${slotId}" style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; cursor:pointer;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
        </label>
    `;
    
    grid.insertBefore(slot, addBtn);
    additionalImageCount++;
    
    // Add event listener
    const input = document.getElementById(slotId);
    input.addEventListener('change', function(e) {
        handleAdditionalImage(e, slot);
    });
}

// Handle Additional Image
function handleAdditionalImage(e, slot) {
    const file = e.target.files[0];
    if (file) {
        if (!file.type.startsWith('image/')) {
            alert('Please select a valid image file.');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            slot.style.border = '2px solid #ddd';

            // Hide the upload label so preview shows
            const label = slot.querySelector('label');
            if (label) label.style.display = 'none';

            // Keep the original input (so file will be submitted). Add or update preview img
            let img = slot.querySelector('.additional-image-preview');
            if (!img) {
                img = document.createElement('img');
                img.className = 'additional-image-preview';
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                slot.appendChild(img);
            }
            img.src = ev.target.result;

            // Add remove button if not present
            let btn = slot.querySelector('.remove-image-btn:not(.hidden)');
            if (!btn) {
                btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'remove-image-btn';
                btn.innerHTML = `
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>`;
                btn.addEventListener('click', function() { removeImageSlot(btn); });
                slot.appendChild(btn);
            }
        };
        reader.readAsDataURL(file);
    }
}

// Remove Image Slot (no confirmation, smooth fade-out)
function removeImageSlot(btn) {
    const slot = btn.closest('.additional-image-item');
    // Clear file input value if present to avoid submission
    const input = slot.querySelector('input[type="file"]');
    if (input) {
        try { input.value = ''; } catch(e) { /* ignore */ }
    }
    // fade out then remove
    slot.style.transition = 'opacity 0.18s, transform 0.18s';
    slot.style.opacity = '0';
    slot.style.transform = 'scale(0.95)';
    setTimeout(() => slot.remove(), 180);
    additionalImageCount--;
}

// Form Validation
document.getElementById('add-product-form').addEventListener('submit', function(e) {
    // Clear all errors
    document.querySelectorAll('.err').forEach(err => err.textContent = '');
    
    let isValid = true;
    
    // Validate main image
    const mainImage = document.getElementById('main-image-input').files[0];
    if (!mainImage) {
        showError('main-image-err', 'Main image is required.');
        isValid = false;
    }
    
    // Validate product name
    const productName = document.getElementById('product-name').value.trim();
    if (!productName) {
        showError('product-name-err', 'Product name is required.');
        isValid = false;
    }
    
    // Validate category
    const category = document.getElementById('category').value;
    if (!category) {
        showError('category-err', 'Please select a category.');
        isValid = false;
    }
    
    // Validate variant color
    const variantColor = document.getElementById('variant-color').value.trim();
    if (!variantColor) {
        showError('variant-color-err', 'Variant color is required.');
        isValid = false;
    }
    
    // Validate stock quantity
    const stockQuantity = document.getElementById('stock-quantity').value;
    if (!stockQuantity || stockQuantity < 0) {
        showError('stock-quantity-err', 'Please enter a valid stock quantity.');
        isValid = false;
    }
    
    // Validate short description
    const shortDesc = document.getElementById('short-desc').value.trim();
    if (!shortDesc) {
        showError('short-desc-err', 'Short description is required.');
        isValid = false;
    }
    
    // Validate description
    const description = document.getElementById('description').value.trim();
    if (!description) {
        showError('description-err', 'Full description is required.');
        isValid = false;
    }
    
    // Validate price
    const price = document.getElementById('price').value;
    if (!price || price <= 0) {
        showError('price-err', 'Please enter a valid price.');
        isValid = false;
    }
    
    if (!isValid) {
        // Prevent submit when invalid
        e.preventDefault();
        return;
    }

    // Form is valid — allow normal submission to the backend handler.
    console.log('Form is valid! Submitting to backend.');

    // Simple UX: disable submit button to prevent double-submit
    const submitBtn = document.querySelector('.btn-submit');
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Adding...';
    }
    // Do not call e.preventDefault() here so the browser will submit the form normally
});

// Helper functions
function showError(id, message) {
    document.getElementById(id).textContent = message;
}

function clearError(id) {
    document.getElementById(id).textContent = '';
}

function resetForm() {
    document.getElementById('add-product-form').reset();
    document.getElementById('main-image-preview').classList.add('hidden');
    document.querySelector('.upload-placeholder').style.display = 'flex';
    
    // Remove all additional image slots
    const grid = document.getElementById('additional-images-grid');
    const slots = grid.querySelectorAll('.additional-image-item');
    slots.forEach(slot => slot.remove());
    additionalImageCount = 0;
    
    // Clear all errors
    document.querySelectorAll('.err').forEach(err => err.textContent = '');
}


// --- Edit Product Modal Logic ---
function openEditProductModal(productId) {
    console.log('[admin] openEditProductModal start, id=', productId);

    // set id fields
    const idField = document.getElementById('edit-product-id-field');
    const idHidden = document.getElementById('edit-product-id-input');
    if (idField) idField.value = productId;
    if (idHidden) idHidden.value = productId;

    // clear previous state
    const mainPreview = document.getElementById('edit-main-image-preview');
    const mainInput = document.getElementById('edit-main-image-input');
    if (mainPreview) mainPreview.classList.add('hidden');
    if (mainInput) mainInput.value = '';
    const addGrid = document.getElementById('edit-additional-images-grid');
    if (addGrid) addGrid.querySelectorAll('.existing-item, .new-item').forEach(n => n.remove());
    const variantsList = document.getElementById('edit-variants-list');
    if (variantsList) variantsList.innerHTML = '';

    // fetch product data
    fetch('/admin/php/getProduct.php?product_id=' + encodeURIComponent(productId))
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                alert('Failed to load product: ' + (res.message || 'Unknown'));
                return;
            }
            const p = res.product;

            // basic fields
            document.getElementById('edit-product-name').value = p.product_name || '';
            document.getElementById('edit-category').value = p.category_id || '';
            document.getElementById('edit-short-desc').value = p.short_desc || '';
            document.getElementById('edit-description').value = p.description || '';
            document.getElementById('edit-price').value = p.price || '';

            // main image
            if (p.photo) {
                const preview = document.getElementById('edit-main-image-preview');
                if (preview) {
                    preview.src = '../../' + p.photo;
                    preview.classList.remove('hidden');
                }

                // add remove button if not present
                const uploadArea = document.getElementById('edit-main-upload-area');
                if (uploadArea && !uploadArea.querySelector('.main-remove-btn')) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'main-remove-btn';
                    btn.title = 'Remove main image';
                    btn.innerHTML = '&times;';
                    btn.addEventListener('click', function() {
                        // mark for deletion
                        const inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = 'delete_photos[]';
                        inp.value = p.photo;
                        const formEl = document.getElementById('edit-product-form');
                        if (formEl) formEl.appendChild(inp);

                        if (preview) {
                            preview.src = '';
                            preview.classList.add('hidden');
                        }
                        btn.remove();
                    });
                    uploadArea.appendChild(btn);
                }
            }

            // additional images: only show images for the variant that matches product main photo.
            const photos = res.photos || {};
            const mainVid = (typeof res.main_variant_id !== 'undefined' && res.main_variant_id !== null) ? String(res.main_variant_id) : null;
            let uniqueExtra = [];
            if (mainVid !== null && photos[mainVid]) {
                uniqueExtra = (photos[mainVid] || []).filter(url => url !== p.photo);
                uniqueExtra = [...new Set(uniqueExtra)];
            } else {
                // fallback to previous behavior: flatten all photos excluding main photo
                const allExtra = [];
                Object.keys(photos).forEach(function(k) {
                    (photos[k] || []).forEach(function(url) {
                        if (url !== p.photo) allExtra.push(url);
                    });
                });
                // dedupe while preserving order
                uniqueExtra = [...new Set(allExtra)];
            }
            uniqueExtra.forEach(function(url) {
                const slot = document.createElement('div');
                slot.className = 'additional-image-item existing-item';
                // create a label container so structure matches Add Product slots
                const label = document.createElement('label');
                label.style.width = '100%';
                label.style.height = '100%';
                label.style.display = 'flex';
                label.style.alignItems = 'center';
                label.style.justifyContent = 'center';
                label.style.cursor = 'pointer';

                const img = document.createElement('img');
                img.src = '../../' + url;
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                img.alt = '';

                label.appendChild(img);

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'remove-image-btn';
                btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
                btn.addEventListener('click', function() {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'delete_photos[]';
                    inp.value = url;
                    const formEl = document.getElementById('edit-product-form');
                    if (formEl) formEl.appendChild(inp);
                    slot.remove();
                });

                slot.appendChild(label);
                slot.appendChild(btn);
                if (addGrid) {
                    addGrid.prepend(slot);
                } else {
                    console.warn('edit-additional-images-grid not found, cannot insert existing image slot for', url);
                }
            });

            // Use the first variant (if any) to populate the single Variant Color / Stock fields
            const vColorEl = document.getElementById('edit-variant-color');
            const vStockEl = document.getElementById('edit-stock-quantity');
            const vIdEl = document.getElementById('edit-variant-id-input');
            if (res.variants && res.variants.length) {
                const v = res.variants[0];
                if (vColorEl) vColorEl.value = v.color || '';
                if (vStockEl) vStockEl.value = v.stock_quantity || 0;
                if (vIdEl) vIdEl.value = v.variant_id || '';
            } else {
                if (vColorEl) vColorEl.value = '';
                if (vStockEl) vStockEl.value = 0;
                if (vIdEl) vIdEl.value = '';
            }

            // show modal
            const modalEl = document.getElementById('edit-product-modal');
            if (modalEl) modalEl.classList.add('open');
            document.body.style.overflow = 'hidden';

        }).catch(function() { alert('Failed to fetch product details from server.'); });
}

function closeEditProductModal() {
    if (confirm('Are you sure you want to cancel? Unsaved changes will be lost.')) {
        document.getElementById('edit-product-modal').classList.remove('open');
        document.body.style.overflow = '';
        const formEl = document.getElementById('edit-product-form');
        if (formEl) formEl.reset();
        const addGrid = document.getElementById('edit-additional-images-grid');
        if (addGrid) addGrid.querySelectorAll('.existing-item, .new-item').forEach(n => n.remove());
        // clear variant fields
        const vColor = document.getElementById('edit-variant-color'); if (vColor) vColor.value = '';
        const vStock = document.getElementById('edit-stock-quantity'); if (vStock) vStock.value = 0;
        const vId = document.getElementById('edit-variant-id-input'); if (vId) vId.value = '';
        const mainPrev = document.getElementById('edit-main-image-preview'); if (mainPrev) mainPrev.classList.add('hidden');
        // remove any variants_json hidden input
        const vj = document.querySelector('input[name="variants_json"]'); if (vj) vj.remove();
        const idField = document.getElementById('edit-product-id-field'); if (idField) idField.value = '';
    }
}

// helper: close Add Color modal
function closeAddColorModal() {
    if (document.getElementById('add-color-modal')) {
        document.getElementById('add-color-modal').classList.remove('open');
        document.body.style.overflow = '';
        const list = document.getElementById('existing-variants-list');
        if (list) list.innerHTML = '';
    }
}

// close Add Color modal on overlay click
const addColorModalEl = document.getElementById('add-color-modal');
if (addColorModalEl) {
    addColorModalEl.addEventListener('click', function(e) {
        if (e.target === this) closeAddColorModal();
    });
}

// add image slot for edit modal
function editAddImageSlot() {
    const id = 'edit-add-' + Date.now();
    const slot = document.createElement('div');
    slot.className = 'additional-image-item new-item';
    slot.innerHTML = `
        <input type="file" id="${id}" name="additional_images[]" accept="image/*" hidden>
        <label for="${id}" style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; cursor:pointer;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
        </label>
    `;
    const grid = document.getElementById('edit-additional-images-grid');
    if (!grid) {
        console.warn('Missing edit-additional-images-grid, cannot add image slot');
        return;
    }
    grid.prepend(slot);
    const input = slot.querySelector('input[type="file"]');
    input.addEventListener('change', function(e) {
        const file = this.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            // 隐藏 label（包含 SVG）
            const label = slot.querySelector('label');
            if (label) label.style.display = 'none';
            
            const img = document.createElement('img');
            img.src = ev.target.result;
            img.style.width = '100%'; 
            img.style.height = '100%'; 
            img.style.objectFit = 'cover'; 
            img.alt = '';
            slot.appendChild(img);
            
            const btn = document.createElement('button');
            btn.type = 'button'; 
            btn.className = 'remove-image-btn'; 
            btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
            btn.addEventListener('click', function() { slot.remove(); });
            slot.appendChild(btn);
        };
        reader.readAsDataURL(file);
    });
    input.click();
}

// collect variants on edit form submit
document.getElementById('edit-product-form').addEventListener('submit', function(e) {
    const variants = [];
    const vid = document.getElementById('edit-variant-id-input') ? document.getElementById('edit-variant-id-input').value : '';
    const color = document.getElementById('edit-variant-color') ? document.getElementById('edit-variant-color').value : '';
    const stock = document.getElementById('edit-stock-quantity') ? document.getElementById('edit-stock-quantity').value : '';

    // include the single variant (if any data present)
    if (color !== '' || stock !== '' || vid !== '') {
        variants.push({ variant_id: vid, color: color, stock_quantity: stock });
    }

    // attach hidden input
    let existing = document.querySelector('input[name="variants_json"]');
    if (existing) existing.remove();
    const h = document.createElement('input'); h.type = 'hidden'; h.name = 'variants_json'; h.value = JSON.stringify(variants);
    this.appendChild(h);
    // allow normal submit (server handles files and JSON)
});

// --- Edit Variant Modal Logic ---
function openEditVariantModal(variantId, productId) {
    console.log('[admin] openEditVariantModal, variantId:', variantId, 'productId:', productId);

    // Set hidden inputs
    document.getElementById('edit-variant-id').value = variantId;
    document.getElementById('edit-variant-product-id').value = productId;

    // Clear previous state
    const mainPreview = document.getElementById('variant-main-image-preview');
    const mainInput = document.getElementById('variant-main-image-input');
    if (mainPreview) mainPreview.classList.add('hidden');
    if (mainInput) mainInput.value = '';
    
    const addGrid = document.getElementById('variant-additional-images-grid');
    if (addGrid) {
        addGrid.querySelectorAll('.existing-item, .new-item').forEach(n => n.remove());
    }

    // Fetch variant data
    fetch('/admin/php/getProduct.php?product_id=' + encodeURIComponent(productId))
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                alert('Failed to load product: ' + (res.message || 'Unknown'));
                return;
            }

            const variants = res.variants || [];
            const variant = variants.find(v => String(v.variant_id) === String(variantId));
            
            if (!variant) {
                alert('Variant not found');
                return;
            }

            // Fill variant color and stock
            document.getElementById('variant-color-input').value = variant.color || '';
            document.getElementById('variant-stock-input').value = variant.stock_quantity || 0;

            // Load images for this variant
            const photos = res.photos || {};
            const variantPhotos = photos[String(variantId)] || [];

            if (variantPhotos.length > 0) {
                // First photo as main image
                const mainPhoto = variantPhotos[0];
                const preview = document.getElementById('variant-main-image-preview');
                if (preview) {
                    preview.src = '../../' + mainPhoto;
                    preview.classList.remove('hidden');
                }

                // Add remove button for main image
                const uploadArea = document.getElementById('variant-main-upload-area');
                if (uploadArea && !uploadArea.querySelector('.main-remove-btn')) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'main-remove-btn';
                    btn.title = 'Remove main image';
                    btn.innerHTML = '&times;';
                    btn.addEventListener('click', function() {
                        const inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = 'delete_photos[]';
                        inp.value = mainPhoto;
                        document.getElementById('edit-variant-form').appendChild(inp);
                        
                        preview.src = '';
                        preview.classList.add('hidden');
                        btn.remove();
                    });
                    uploadArea.appendChild(btn);
                }

                // Additional images (skip first one since it's the main)
                const additionalPhotos = variantPhotos.slice(1);
                additionalPhotos.forEach(function(url) {
                    const slot = document.createElement('div');
                    slot.className = 'additional-image-item existing-item';
                    
                    const img = document.createElement('img');
                    img.src = '../../' + url;
                    img.style.width = '100%';
                    img.style.height = '100%';
                    img.style.objectFit = 'cover';
                    img.alt = '';

                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'remove-image-btn';
                    btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
                    btn.addEventListener('click', function() {
                        const inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = 'delete_photos[]';
                        inp.value = url;
                        document.getElementById('edit-variant-form').appendChild(inp);
                        slot.remove();
                    });

                    slot.appendChild(img);
                    slot.appendChild(btn);
                    
                    if (addGrid) {
                        const addButton = addGrid.querySelector('.add-image-slot');
                        addGrid.insertBefore(slot, addButton);
                    }
                });
            }

            // Show modal
            document.getElementById('edit-variant-modal').classList.add('open');
            document.body.style.overflow = 'hidden';

        }).catch(function(err) {
            console.error('Failed to fetch product details:', err);
            alert('Failed to fetch variant details from server.');
        });
}

function closeEditVariantModal() {
    if (confirm('Are you sure you want to cancel? Unsaved changes will be lost.')) {
        document.getElementById('edit-variant-modal').classList.remove('open');
        document.body.style.overflow = '';
        
        // Reset form
        const form = document.getElementById('edit-variant-form');
        if (form) form.reset();
        
        // Clear images
        const addGrid = document.getElementById('variant-additional-images-grid');
        if (addGrid) {
            addGrid.querySelectorAll('.existing-item, .new-item').forEach(n => n.remove());
        }
        
        const mainPreview = document.getElementById('variant-main-image-preview');
        if (mainPreview) mainPreview.classList.add('hidden');
        
        // Remove any delete photo inputs
        const deleteInputs = form.querySelectorAll('input[name="delete_photos[]"]');
        deleteInputs.forEach(inp => inp.remove());
    }
}

// Close on overlay click
const editVariantModal = document.getElementById('edit-variant-modal');
if (editVariantModal) {
    editVariantModal.addEventListener('click', function(e) {
        if (e.target === this) closeEditVariantModal();
    });
}

// Add image slot for variant modal
function variantAddImageSlot() {
    const id = 'variant-add-' + Date.now();
    const slot = document.createElement('div');
    slot.className = 'additional-image-item new-item';
    slot.innerHTML = `
        <input type="file" id="${id}" name="additional_images[]" accept="image/*" hidden>
        <label for="${id}" style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; cursor:pointer;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
        </label>
    `;
    
    const grid = document.getElementById('variant-additional-images-grid');
    if (!grid) return;
    
    const addButton = grid.querySelector('.add-image-slot');
    grid.insertBefore(slot, addButton);
    
    const input = slot.querySelector('input[type="file"]');
    input.addEventListener('change', function(e) {
        const file = this.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            // 隐藏 label（包含 SVG）
            const label = slot.querySelector('label');
            if (label) label.style.display = 'none';
            
            const img = document.createElement('img');
            img.src = ev.target.result;
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
            img.alt = '';
            
            slot.appendChild(img);
            
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'remove-image-btn';
            btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
            btn.addEventListener('click', function() {
                slot.remove();
            });
            slot.appendChild(btn);
        };
        reader.readAsDataURL(file);
    });
}

// Main image preview for variant modal
const variantMainInput = document.getElementById('variant-main-image-input');
if (variantMainInput) {
    variantMainInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            alert('Please select an image');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            const preview = document.getElementById('variant-main-image-preview');
            preview.src = ev.target.result;
            preview.classList.remove('hidden');
            
            const uploadArea = document.getElementById('variant-main-upload-area');
            if (!uploadArea.querySelector('.main-remove-btn')) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'main-remove-btn';
                btn.title = 'Remove main image';
                btn.innerHTML = '&times;';
                btn.addEventListener('click', function() {
                    variantMainInput.value = '';
                    preview.src = '';
                    preview.classList.add('hidden');
                    btn.remove();
                });
                uploadArea.appendChild(btn);
            }
        };
        reader.readAsDataURL(file);
    });
}

// --- Add New Variant Modal Logic ---
let currentProductIdForNewVariant = null;

// Open Add New Variant Modal
function openAddVariantModal(productId) {
    console.log('[admin] openAddVariantModal, productId:', productId);
    
    currentProductIdForNewVariant = productId;
    document.getElementById('add-variant-product-id').value = productId;
    
    // Clear form
    document.getElementById('add-variant-form').reset();
    
    // Clear images
    const mainPreview = document.getElementById('add-variant-main-image-preview');
    if (mainPreview) mainPreview.classList.add('hidden');
    
    const addGrid = document.getElementById('add-variant-additional-images-grid');
    if (addGrid) {
        addGrid.querySelectorAll('.additional-image-item').forEach(n => n.remove());
    }
    
    // Clear errors
    document.querySelectorAll('#add-variant-form .err').forEach(err => err.textContent = '');
    
    // Show modal
    document.getElementById('add-variant-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

// Close Add New Variant Modal
function closeAddVariantModal() {
    if (confirm('Are you sure you want to cancel? Unsaved changes will be lost.')) {
        document.getElementById('add-variant-modal').classList.remove('open');
        document.body.style.overflow = '';
        
        const form = document.getElementById('add-variant-form');
        if (form) form.reset();
        
        const addGrid = document.getElementById('add-variant-additional-images-grid');
        if (addGrid) {
            addGrid.querySelectorAll('.additional-image-item').forEach(n => n.remove());
        }
        
        const mainPreview = document.getElementById('add-variant-main-image-preview');
        if (mainPreview) mainPreview.classList.add('hidden');
        
        currentProductIdForNewVariant = null;
    }
}

// Close on overlay click
const addVariantModal = document.getElementById('add-variant-modal');
if (addVariantModal) {
    addVariantModal.addEventListener('click', function(e) {
        if (e.target === this) closeAddVariantModal();
    });
}

// Trigger Add New Variant from Add Color Modal
$(document).on('click', '#btn-add-new-variant-trigger', function() {
    const productId = currentProductIdForNewVariant || $(this).data('product-id');
    if (!productId) {
        alert('Product ID not found. Please try again.');
        return;
    }
    
    // Close Add Color Modal
    closeAddColorModal();
    
    // Open Add New Variant Modal
    setTimeout(function() {
        openAddVariantModal(productId);
    }, 200);
});

// Store product ID when opening Add Color Modal
$(document).on('click', '.btn-add-color', function(e) {
    e.preventDefault();
    const productId = $(this).data('product-id');
    if (!productId) return;
    
    currentProductIdForNewVariant = productId;
    
    // ... existing Add Color Modal code ...
});

// Add image slot for Add Variant modal
function addVariantAddImageSlot() {
    const id = 'add-variant-add-' + Date.now();
    const slot = document.createElement('div');
    slot.className = 'additional-image-item';
    slot.innerHTML = `
        <input type="file" id="${id}" name="additional_images[]" accept="image/*" hidden>
        <label for="${id}" style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; cursor:pointer;">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
        </label>
    `;
    
    const grid = document.getElementById('add-variant-additional-images-grid');
    if (!grid) return;
    
    const addButton = grid.querySelector('.add-image-slot');
    grid.insertBefore(slot, addButton);
    
    const input = slot.querySelector('input[type="file"]');
    input.addEventListener('change', function(e) {
        const file = this.files[0];
        if (!file || !file.type.startsWith('image/')) return;
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            // 隐藏 label（包含 SVG）
            const label = slot.querySelector('label');
            if (label) label.style.display = 'none';
            
            const img = document.createElement('img');
            img.src = ev.target.result;
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'cover';
            img.alt = '';
            
            slot.appendChild(img);
            
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'remove-image-btn';
            btn.innerHTML = `<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
            btn.addEventListener('click', function() {
                slot.remove();
            });
            slot.appendChild(btn);
        };
        reader.readAsDataURL(file);
    });
}

// Main image preview for Add Variant modal
const addVariantMainInput = document.getElementById('add-variant-main-image-input');
if (addVariantMainInput) {
    addVariantMainInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            alert('Please select an image');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(ev) {
            const preview = document.getElementById('add-variant-main-image-preview');
            preview.src = ev.target.result;
            preview.classList.remove('hidden');
            
            const uploadArea = document.getElementById('add-variant-main-upload-area');
            if (!uploadArea.querySelector('.main-remove-btn')) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'main-remove-btn';
                btn.title = 'Remove main image';
                btn.innerHTML = '&times;';
                btn.addEventListener('click', function() {
                    addVariantMainInput.value = '';
                    preview.src = '';
                    preview.classList.add('hidden');
                    btn.remove();
                });
                uploadArea.appendChild(btn);
            }
        };
        reader.readAsDataURL(file);
    });
}

// Manage Category Modal Logic
// --- Manage Category Modal Logic ---
function openManageCategoryModal() {
    document.getElementById('manage-category-modal').classList.add('open');
    document.body.style.overflow = 'hidden';
    loadCategories();
}

function closeManageCategoryModal() {
    document.getElementById('manage-category-modal').classList.remove('open');
    document.body.style.overflow = '';
    document.getElementById('add-category-form').reset();
    document.getElementById('add-category-err').textContent = '';
}

// Close on overlay click
const manageCategoryModal = document.getElementById('manage-category-modal');
if (manageCategoryModal) {
    manageCategoryModal.addEventListener('click', function(e) {
        if (e.target === this) closeManageCategoryModal();
    });
}

// Load categories list
function loadCategories() {
    const list = document.getElementById('categories-list');
    list.innerHTML = '<div style="padding:20px;text-align:center;color:#666">Loading categories…</div>';

    fetch('/admin/php/getCategory.php')
        .then(r => r.json())
        .then(res => {
            if (!res.success) {
                list.innerHTML = '<div style="padding:20px;text-align:center;color:#d00">Failed to load categories.</div>';
                return;
            }

            const categories = res.categories || [];
            if (categories.length === 0) {
                list.innerHTML = '<div style="padding:20px;text-align:center;color:#666">No categories found.</div>';
                return;
            }

            let html = '';
            categories.forEach(cat => {
                html += `
                    <div class="category-item" data-category-id="${cat.category_id}">
                        <span class="category-item-name">${escapeHtml(cat.name)}</span>
                        <div class="category-item-actions">
                            <button class="btn-edit-category" onclick="editCategory(${cat.category_id}, '${escapeHtml(cat.name)}')">Edit</button>
                            <button class="btn-delete-category" onclick="deleteCategory(${cat.category_id}, '${escapeHtml(cat.name)}')">Delete</button>
                        </div>
                    </div>
                `;
            });
            list.innerHTML = html;
        })
        .catch(() => {
            list.innerHTML = '<div style="padding:20px;text-align:center;color:#d00">Server error loading categories.</div>';
        });
}

// Add new category
document.getElementById('add-category-form').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const input = document.getElementById('new-category-name');
    const categoryName = input.value.trim();
    const errSpan = document.getElementById('add-category-err');
    
    if (!categoryName) {
        errSpan.textContent = 'Category name is required.';
        return;
    }
    
    errSpan.textContent = '';
    
    fetch('/admin/php/addCategory.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ category_name: categoryName })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            input.value = '';
            loadCategories();
            // Reload page to update filter
            setTimeout(() => location.reload(), 500);
        } else {
            errSpan.textContent = res.message || 'Failed to add category.';
        }
    })
    .catch(() => {
        errSpan.textContent = 'Server error.';
    });
});

// Edit category
function editCategory(categoryId, currentName) {
    const item = document.querySelector(`.category-item[data-category-id="${categoryId}"]`);
    if (!item) return;
    
    item.classList.add('editing');
    item.innerHTML = `
        <form class="category-edit-form" onsubmit="saveCategory(event, ${categoryId})">
            <input type="text" value="${escapeHtml(currentName)}" id="edit-name-${categoryId}" required>
            <button type="submit" class="btn-save-category">Save</button>
            <button type="button" class="btn-cancel-edit" onclick="loadCategories()">Cancel</button>
        </form>
    `;
    
    document.getElementById(`edit-name-${categoryId}`).focus();
}

// Save edited category
function saveCategory(e, categoryId) {
    e.preventDefault();
    
    const input = document.getElementById(`edit-name-${categoryId}`);
    const newName = input.value.trim();
    
    if (!newName) return;
    
    fetch('/admin/php/editCategory.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ category_id: categoryId, category_name: newName })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            loadCategories();
            setTimeout(() => location.reload(), 500);
        } else {
            alert(res.message || 'Failed to update category.');
        }
    })
    .catch(() => {
        alert('Server error.');
    });
}

// Delete category
function deleteCategory(categoryId, categoryName) {
    if (!confirm(`Are you sure you want to delete "${categoryName}"? This may affect existing products.`)) {
        return;
    }
    
    fetch('/admin/php/deleteCategory.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ category_id: categoryId })
    })
    .then(r => r.json())
    .then(res => {
        if (res.success) {
            loadCategories();
            setTimeout(() => location.reload(), 500);
        } else {
            alert(res.message || 'Failed to delete category.');
        }
    })
    .catch(() => {
        alert('Server error.');
    });
}

// Helper function for HTML escaping (if not already present)
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
}