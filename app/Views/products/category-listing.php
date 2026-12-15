
<?php
$categories = $categories ?? [];
?>

<style>
.aj-category-page {
    padding: 22px 0 45px;
    background: #f8fafc;
    min-height: 70vh;
}

/* Desktop: category sidebar on the left, products on the right. */
.aj-category-layout {
    display: grid;
    grid-template-columns: 245px minmax(0, 1fr);
    gap: 18px;
    align-items: start;
}

.aj-category-sidebar,
.aj-category-products {
    background: #fff;
    border: 1px solid #e8edf2;
    border-radius: 12px;
}

.aj-category-sidebar {
    display: block;
    min-width: 0;
    padding: 15px;
    align-self: start;
    position: sticky;
    top: 90px;
}

.aj-category-sidebar h5 {
    font-size: 16px;
    font-weight: 700;
    margin: 0;
}

.aj-category-sidebar-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 12px;
}

.aj-category-collapse-toggle {
    flex: 0 0 30px;
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e5e7eb;
    border-radius: 7px;
    background: #fff;
    color: #374151;
    cursor: pointer;
}

.aj-category-collapse-toggle:hover {
    background: #fff1f2;
    color: #e11d48;
}

/* Collapsed mode: keep category icons visible and hide category names. */
.aj-category-layout.aj-category-sidebar-collapsed {
    grid-template-columns: 68px minmax(0, 1fr);
}

.aj-category-sidebar-collapsed .aj-category-sidebar {
    padding: 10px 6px;
}

.aj-category-sidebar-collapsed .aj-category-sidebar h5,
.aj-category-sidebar-collapsed .aj-category-name {
    display: none;
}

.aj-category-sidebar-collapsed .aj-category-sidebar-header {
    justify-content: center;
    margin-bottom: 10px;
}

.aj-category-sidebar-collapsed .aj-category-option {
    justify-content: center;
    padding: 11px 3px;
}

.aj-category-sidebar-collapsed .aj-category-arrow {
    display: none;
}

.aj-category-icon {
    flex: 0 0 20px;
    width: 20px;
    text-align: center;
    font-size: 17px;
}

/* Category selector: category icon followed by the category name. */
.aj-category-option {
    display: flex;
    align-items: center;
    justify-content: flex-start;
    gap: 7px;
    width: 100%;
    padding: 10px 8px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    text-align: left;
    font-size: 14px;
    color: #374151;
    margin-bottom: 4px;
    cursor: pointer;
}

.aj-category-option:hover,
.aj-category-option.active {
    background: #fff1f2;
    color: #e11d48;
    font-weight: 600;
}

.aj-category-arrow {
    flex: 0 0 14px;
    font-size: 12px;
    transition: transform .2s ease;
}

.aj-category-option.active .aj-category-arrow {
    transform: rotate(90deg);
}

.aj-category-name {
    min-width: 0;
    overflow-wrap: anywhere;
}

.aj-category-products {
    padding: 18px;
    min-width: 0;
}

.aj-category-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
}

.aj-category-heading h4 {
    font-size: 20px;
    font-weight: 700;
    margin: 0;
}

.aj-category-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.aj-category-product {
    display: flex;
    flex-direction: column;
    border: 1px solid #edf0f3;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
    color: inherit;
    text-decoration: none;
    min-width: 0;
    transition: box-shadow .2s, transform .2s;
}

.aj-category-product:hover {
    color: inherit;
    text-decoration: none;
    box-shadow: 0 5px 18px rgba(0,0,0,.08);
    transform: translateY(-2px);
}

.aj-category-product-link {
    display: block;
    color: inherit;
    text-decoration: none;
}

.aj-category-product-link:hover {
    color: inherit;
    text-decoration: none;
}

.aj-category-product-image {
    display: block;
    width: 100%;
    aspect-ratio: 1 / 1;
    object-fit: contain;
    background: #fff;
    padding: 9px;
}

.aj-category-product-info {
    padding: 10px;
}

.aj-category-product-name {
    font-size: 14px;
    font-weight: 600;
    color: #252525;
    line-height: 1.4;
    min-height: 39px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.aj-category-product-price {
    margin-top: 7px;
    font-weight: 700;
    color: #15803d;
    font-size: 16px;
}

.aj-category-product-mrp {
    color: #888;
    text-decoration: line-through;
    font-size: 12px;
    margin-left: 5px;
    font-weight: 400;
}

.aj-category-add-cart {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: calc(100% - 16px);
    margin: 0 8px 9px;
    padding: 8px 10px;
    border: 1px solid #e11d48;
    border-radius: 7px;
    background: #fff;
    color: #e11d48;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background .2s ease, color .2s ease;
}

.aj-category-add-cart:hover {
    background: #e11d48;
    color: #fff;
}

.aj-category-add-cart:disabled {
    opacity: .65;
    cursor: wait;
}

.aj-category-add-cart i {
    font-size: 15px;
}

.aj-category-empty {
    text-align: center;
    padding: 55px 15px;
    color: #777;
    grid-column: 1 / -1;
}

.aj-category-load-more {
    display: block;
    margin: 25px auto 5px;
    padding: 10px 28px;
    border: 0;
    border-radius: 7px;
    background: #e11d48;
    color: #fff;
    font-weight: 600;
    cursor: pointer;
}

.aj-category-load-more:disabled {
    opacity: .6;
    cursor: not-allowed;
}

/* The old mobile drawer/filter is intentionally disabled. */
.aj-mobile-category-filter,
.aj-category-overlay {
    display: none !important;
}

@media (max-width: 767px) {
    .aj-category-page {
        padding: 10px 0 30px;
    }

    /* Keep both columns visible on mobile. */
    .aj-category-layout {
        display: grid;
        grid-template-columns: 31% minmax(0, 1fr);
        gap: 6px;
        align-items: start;
    }

    .aj-category-sidebar {
        display: block !important;
        position: sticky;
        top: 65px;
        width: auto;
        padding: 8px 4px;
        border-radius: 8px;
        overflow: hidden;
    }

    .aj-category-sidebar-header {
        margin-bottom: 8px;
        gap: 3px;
    }

    .aj-category-sidebar h5 {
        font-size: 12px;
        line-height: 1.3;
    }

    .aj-category-collapse-toggle {
        flex-basis: 25px;
        width: 25px;
        height: 25px;
    }

    .aj-category-icon {
        flex-basis: 16px;
        width: 16px;
        font-size: 14px;
    }

    .aj-category-layout.aj-category-sidebar-collapsed {
        grid-template-columns: 48px minmax(0, 1fr);
    }

    .aj-category-sidebar-collapsed .aj-category-sidebar {
        padding: 7px 3px;
    }

    .aj-category-sidebar-collapsed .aj-category-option {
        padding: 9px 2px;
    }

    .aj-category-option {
        gap: 4px;
        padding: 9px 3px;
        font-size: 11px;
        line-height: 1.3;
        margin-bottom: 3px;
    }

    .aj-category-arrow {
        flex-basis: 11px;
        font-size: 10px;
    }

    .aj-category-name {
        overflow-wrap: anywhere;
    }

    .aj-category-products {
        padding: 9px 5px;
        border-radius: 8px;
    }

    .aj-category-heading {
        align-items: flex-start;
        margin-bottom: 10px;
        gap: 4px;
    }

    .aj-category-heading h4 {
        font-size: 15px;
        line-height: 1.3;
    }

    .aj-category-heading small {
        font-size: 10px;
    }

    .aj-category-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 5px;
    }

    .aj-category-product {
        border-radius: 7px;
    }

    .aj-category-product-image {
        padding: 5px;
    }

    .aj-category-product-info {
        padding: 6px;
    }

    .aj-category-product-name {
        font-size: 11px;
        line-height: 1.35;
        min-height: 30px;
    }

    .aj-category-product-price {
        font-size: 12px;
        margin-top: 5px;
    }

    .aj-category-product-mrp {
        display: block;
        font-size: 10px;
        margin: 2px 0 0;
    }

    .aj-category-add-cart {
        width: calc(100% - 10px);
        margin: 0 5px 6px;
        padding: 6px 3px;
        gap: 5px;
        font-size: 11px;
        border-radius: 6px;
    }

    .aj-category-add-cart i {
        font-size: 13px;
    }

    .aj-category-empty {
        padding: 30px 5px;
        font-size: 12px;
    }

    .aj-category-load-more {
        width: 100%;
        padding: 9px 8px;
        font-size: 12px;
        margin-top: 15px;
    }
}

.aj-category-add-cart,
.aj-product-cart-action .aj-add-cart {
    width: 100%;
    min-height: 36px;
    border: 1px solid #dc3545;
    border-radius: 6px;
    background: #fff;
    color: #dc3545;
    font-size: 13px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}

.aj-category-add-cart:hover {
    background: #dc3545;
    color: #fff;
}

.aj-product-cart-action .aj-cart-quantity {
    width: 100%;
    min-height: 36px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border: 1px solid #198754;
    border-radius: 6px;
    overflow: hidden;
}

.aj-product-cart-action .aj-cart-qty-btn {
    width: 36px;
    height: 36px;
    border: 0;
    background: #198754;
    color: #fff;
    font-size: 20px;
    font-weight: 600;
}

.aj-product-cart-action .aj-cart-qty-value {
    font-size: 14px;
    font-weight: 700;
}


.aj-category-product .aj-product-cart-action {
    display: block !important;
    width: 100%;
    padding: 0 8px 9px;
}

.aj-category-product .aj-category-add-cart {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
    width: 100%;
    min-height: 36px;
    margin: 0;
    padding: 8px 5px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 1px solid #dc3545;
    border-radius: 6px;
    background: #fff;
    color: #dc3545;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

.aj-category-product .aj-category-add-cart:hover {
    background: #dc3545;
    color: #fff;
}

.aj-category-product .aj-cart-quantity {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
    width: 100%;
    min-height: 36px;
    justify-content: space-between;
    align-items: center;
    border: 1px solid #198754;
    border-radius: 6px;
    overflow: hidden;
}

@media (max-width: 767px) {
    .aj-category-product .aj-product-cart-action {
        padding: 0 5px 6px;
    }

    .aj-category-product .aj-category-add-cart {
        min-height: 32px;
        font-size: 11px;
    }
}
</style>

<div class="aj-category-page">
    <div class="container">

        <div class="aj-category-layout">

            <!-- CATEGORY SIDEBAR: ALWAYS VISIBLE ON DESKTOP AND MOBILE -->
            <aside class="aj-category-sidebar" id="ajCategorySidebar">

                <div class="aj-category-sidebar-header">
                    <h5>Shop by Category</h5>

                    <button
                        type="button"
                        class="aj-category-collapse-toggle"
                        id="ajCategoryCollapseToggle"
                        aria-label="Collapse category names"
                        aria-expanded="true"
                        title="Collapse category names"
                    >
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                </div>

                <div id="ajCategoryList">

                    <?php foreach ($categories as $category): ?>

                        <button
                            type="button"
                            class="aj-category-option"
                            data-category-id="<?= (int) $category['id'] ?>"
                            data-category-name="<?= esc($category['name'], 'attr') ?>"
                            aria-pressed="false"
                            title="<?= esc($category['name'], 'attr') ?>"
                        >
                            <i class="bi bi-chevron-right aj-category-arrow" aria-hidden="true"></i>
                            <i class="bi bi-grid aj-category-icon" aria-hidden="true"></i>

                            <span class="aj-category-name">
                                <?= esc($category['name']) ?>
                            </span>
                        </button>

                    <?php endforeach; ?>

                </div>

            </aside>

            <!-- PRODUCT SECTION -->
            <main class="aj-category-products">

                <div class="aj-category-heading">
                    <h4 id="ajCategoryTitle">Select a Category</h4>
                    <small class="text-muted" id="ajCategoryStatus"></small>
                </div>

                <div class="aj-category-grid" id="ajCategoryProductGrid">
                    <div class="aj-category-empty">
                        Please select a category to view products.
                    </div>
                </div>

                <button type="button"
                        class="aj-category-load-more"
                        id="ajCategoryLoadMore"
                        style="display:none;">
                    Load More
                </button>

            </main>

        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const categoryList = document.getElementById('ajCategoryList');
    const productGrid = document.getElementById('ajCategoryProductGrid');
    const categoryTitle = document.getElementById('ajCategoryTitle');
    const categoryStatus = document.getElementById('ajCategoryStatus');
    const loadMoreButton = document.getElementById('ajCategoryLoadMore');
    const categoryLayout = document.querySelector('.aj-category-layout');
    const collapseToggle = document.getElementById('ajCategoryCollapseToggle');

    collapseToggle.addEventListener('click', function () {
        const isCollapsed = categoryLayout.classList.toggle('aj-category-sidebar-collapsed');
        const icon = collapseToggle.querySelector('i');

        if (isCollapsed) {
            icon.className = 'bi bi-chevron-right';
            collapseToggle.setAttribute('aria-expanded', 'false');
            collapseToggle.setAttribute('aria-label', 'Show category names');
            collapseToggle.setAttribute('title', 'Show category names');
        } else {
            icon.className = 'bi bi-chevron-left';
            collapseToggle.setAttribute('aria-expanded', 'true');
            collapseToggle.setAttribute('aria-label', 'Hide category names');
            collapseToggle.setAttribute('title', 'Hide category names');
        }
    });

    let selectedCategoryId = 0;
    let currentPage = 1;
    let loading = false;

    const categoryUrl = <?= json_encode(site_url('home-products/category/')) ?>;
    const imageBaseUrl = <?= json_encode(site_url('shared-images/')) ?>;
    const productDetailsUrl = <?= json_encode(site_url('product-details/')) ?>;

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function getProductImage(path) {
        if (!path) {
            return <?= json_encode(base_url('assets/images/default-product.png')) ?>;
        }

        if (/^https?:\/\//i.test(path)) {
            return path;
        }

        return imageBaseUrl + String(path).replace(/^\/+/, '');
    }

    function renderProducts(products, append = false) {

        if (!append) {
            productGrid.innerHTML = '';
        }

        if (!products || products.length === 0) {
            if (!append) {
                productGrid.innerHTML =
                    '<div class="aj-category-empty">' +
                    'No products found in this category.' +
                    '</div>';
            }
            return;
        }

        products.forEach(function (product) {

            const id = Number(product.id);
            const name = escapeHtml(product.product_name);
            const image = escapeHtml(getProductImage(product.image_path));

            const price = Number(product.listing_price || 0);
            const mrp = Number(product.mrp || 0);

            const card = document.createElement('div');

            card.className = 'aj-category-product';
            card.dataset.productId = id;

            card.innerHTML = `
                <a href="${productDetailsUrl + id}"
                   class="aj-category-product-link"
                   aria-label="View ${name} details">
                    <img
                        class="aj-category-product-image"
                        src="${image}"
                        alt="${name}"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='<?= esc(base_url('assets/images/default-product.png'), 'attr') ?>';"
                    >
                </a>

                <div class="aj-category-product-info">
                    <a href="${productDetailsUrl + id}"
                       class="aj-category-product-link">
                        <div class="aj-category-product-name">
                            ${name}
                        </div>
                    </a>

                    <div class="aj-category-product-price">
                        ₹${price.toFixed(2)}

                        ${mrp > price ? `
                            <span class="aj-category-product-mrp">
                                ₹${mrp.toFixed(2)}
                            </span>
                        ` : ''}
                    </div>
                </div>

                <div class="aj-product-cart-action"
                    data-product-id="${id}">

                    <button type="button"
                            class="aj-category-add-cart wowofferbtn"
                            data-product-id="${id}"
                            data-wow-offer-applied="0">

                        <span>Add to Cart</span>
                        <i class="bi bi-cart-plus"></i>

                    </button>

                </div>
            `;

            productGrid.appendChild(card);
        });
    }

    async function loadCategoryProducts(categoryId, page = 1) {

        if (loading) return;

        loading = true;
        loadMoreButton.disabled = true;

        if (page === 1) {
            productGrid.innerHTML =
                '<div class="aj-category-empty">Loading products...</div>';

            categoryStatus.textContent = '';
        }

        try {

            const response = await fetch(
                categoryUrl + encodeURIComponent(categoryId) +
                '?page=' + encodeURIComponent(page),
                {
                    method: 'GET',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Unable to load products.');
            }

            const result = await response.json();

            if (!result.status) {
                throw new Error(result.message || 'Product loading failed.');
            }

            // Register the products with Ajobmart's existing cart system.
            if (typeof window.ajCartRegisterProducts === 'function') {
                window.ajCartRegisterProducts(result.products || []);
            }

            renderProducts(result.products || [], page > 1);

            // Refresh cart button state after rendering the new product cards.
            if (typeof window.ajCartRefresh === 'function') {
                window.ajCartRefresh();
            }

            currentPage = page;

            loadMoreButton.style.display =
                result.has_more ? 'block' : 'none';

        } catch (error) {

            if (page === 1) {
                productGrid.innerHTML =
                    '<div class="aj-category-empty">' +
                    escapeHtml(error.message) +
                    '</div>';
            }

            loadMoreButton.style.display = 'none';

        } finally {

            loading = false;
            loadMoreButton.disabled = false;
        }
    }

    categoryList.addEventListener('click', function (event) {

        const button = event.target.closest('.aj-category-option');

        if (!button) return;

        selectedCategoryId = Number(button.dataset.categoryId);

        document.querySelectorAll('.aj-category-option')
            .forEach(function (item) {
                const isActive = item === button;
                item.classList.toggle('active', isActive);
                item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });

        categoryTitle.textContent = button.dataset.categoryName || 'Products';

        currentPage = 1;

        loadCategoryProducts(selectedCategoryId, 1);
    });

    loadMoreButton.addEventListener('click', function () {

        if (!selectedCategoryId || loading) return;

        loadCategoryProducts(selectedCategoryId, currentPage + 1);
    });

    // Automatically load the first category.
    const firstCategory = categoryList.querySelector('.aj-category-option');

    if (firstCategory) {
        firstCategory.click();
    } else {
        categoryTitle.textContent = 'All Categories';
        productGrid.innerHTML =
            '<div class="aj-category-empty">No categories are available.</div>';
    }

});
</script>
