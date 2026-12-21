<?php
$searchQuery = trim((string) ($searchQuery ?? $this->request->getGet('q') ?? ''));
?>

<!-- SEARCH BAR: same markup/classes as layouts/searchheader.php -->
<div class="aj-search-wrapper aj-search-page-bar" id="ajSearchPageBar">

    <div class="aj-search-container">

        <button
            type="button"
            class="aj-search-back-btn"
            onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '<?= base_url() ?>'; }"
            aria-label="Go back"
        >
            <i class="bi bi-arrow-left"></i>
        </button>

        <form
            action="<?= site_url('search') ?>"
            method="get"
            id="ajSearchPageForm"
            class="aj-search-box"
        >
            <i class="bi bi-search aj-search-icon"></i>

            <input
                type="text"
                name="q"
                id="ajSearchPageInput"
                placeholder="Search products, brands and categories..."
                value="<?= esc($searchQuery) ?>"
                autocomplete="off"
                autofocus
            >
        </form>

        <a href="<?= site_url('cart/') ?>" class="aj-cart-icon aj--cart">
            <i class="bi bi-cart3"></i>
            <span class="aj-cart-count" style="display: none;"></span>
        </a>

    </div>

</div>


<div class="container py-3">

    <div class="aj-search-page">

        <!-- SEARCH STATUS -->
        <div
            id="ajSearchPageStatus"
            class="small text-muted mb-3"
        >
            <?php if ($searchQuery !== ''): ?>
                Searching for "<?= esc($searchQuery) ?>"...
            <?php else: ?>
                Search for your favourite products.
            <?php endif; ?>
        </div>

        <?php
        $renderDiscoverySection = static function (
            string $title,
            string $sectionUrl,
            array $products
        ): string {

            if (empty($products)) {
                return '';
            }

            ob_start();
            ?>

            <section class="aj-search-discovery-section mb-5">

                <div class="d-flex align-items-center justify-content-between mb-3">

                    <h5 class="fw-bold mb-0">
                        <?= esc($title) ?>
                    </h5>

                    <a href="<?= esc($sectionUrl) ?>"
                    class="text-decoration-none small fw-semibold">
                        View All <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

                
<div class="aj-search-horizontal-scroll">

    <?php foreach ($products as $product): ?>

        <?php
        $productId = (int) ($product['id'] ?? 0);

        $productName = $product['product_name'] ?? 'Product';

        $imagePath = trim((string) ($product['image_path'] ?? ''));

        $imageUrl = $imagePath !== ''
            ? base_url('shared-images/' . ltrim($imagePath, '/'))
            : '';

        $price = (float) ($product['listing_price'] ?? 0);

        $mrp = (float) ($product['mrp'] ?? 0);
        ?>

        <?php if ($productId <= 0) continue; ?>

                
        <div class="aj-search-horizontal-item">

            <div class="aj-search-page-product">

                <a href="<?= site_url('product-details/' . $productId) ?>"
                class="text-decoration-none">

                    <div class="aj-search-page-product-image">

                        <?php if ($imageUrl !== ''): ?>
                            <img
                                src="<?= esc($imageUrl) ?>"
                                alt="<?= esc($productName) ?>"
                                loading="lazy">
                        <?php else: ?>
                            <i class="bi bi-image fs-1 text-muted"></i>
                        <?php endif; ?>

                    </div>

                    <div class="aj-search-page-product-details">

                        <div class="aj-search-page-product-name">
                            <?= esc($productName) ?>
                        </div>

                        <div class="mt-2">

                            <span class="aj-search-page-product-price">
                                ₹<?= number_format($price, 2) ?>
                            </span>

                            <?php if ($mrp > $price): ?>
                                <span class="aj-search-page-product-mrp">
                                    ₹<?= number_format($mrp, 2) ?>
                                </span>
                            <?php endif; ?>

                        </div>

                    </div>

                </a>

                <!-- CART BUTTON / QUANTITY CONTROL -->
                <div class="aj-product-cart-action"
                    data-product-id="<?= $productId ?>">
                </div>

            </div>

        </div>


    <?php endforeach; ?>

</div>


            </section>

            <?php

            return ob_get_clean();
        };
        ?>

        <div
            id="ajSearchDiscoverSections"
            style="<?= $searchQuery !== '' ? 'display:none;' : '' ?>"
        >

            <?= $renderDiscoverySection(
                'Trending Products',
                site_url('products/section/trending'),
                $trendingProducts ?? []
            ) ?>

            <?= $renderDiscoverySection(
                'Best Deals',
                site_url('products/section/mega-deals'),
                $bestDeals ?? []
            ) ?>

            <?= $renderDiscoverySection(
                'New Arrivals',
                site_url('products/section/new-arrivals'),
                $newArrivals ?? []
            ) ?>

        </div>



        <!-- SEARCH RESULTS -->
        <div
            class="row g-3"
            id="ajSearchPageResults"
        >

            

        </div>

    </div>

</div>


<style>
/* Keep the search bar pinned at the top, like the real header */
.aj-search-page-bar {
    position: sticky;
    top: 0;
    z-index: 1020;
}

.aj-search-page {
    min-height: 450px;
}

.aj-search-page-product {
    height: 100%;
    border: 1px solid #eeeeee;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
    transition: 0.2s ease;
}

.aj-search-page-product:hover {
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    transform: translateY(-2px);
}

.aj-search-page-product-image {
    height: 190px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px;
    background: #ffffff;
}

.aj-search-page-product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.aj-search-page-product-details {
    padding: 12px;
}

.aj-search-page-product-name {
    font-size: 14px;
    font-weight: 500;
    color: #222222;
    min-height: 40px;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.aj-search-page-product-price {
    font-size: 17px;
    font-weight: 700;
    color: #198754;
}

.aj-search-page-product-mrp {
    font-size: 12px;
    color: #999999;
    text-decoration: line-through;
    margin-left: 5px;
}

.aj-search-page-empty {
    width: 100%;
}

@media (max-width: 575px) {
    .aj-search-page-product-image {
        height: 145px;
    }

    .aj-search-page-product-details {
        padding: 9px;
    }

    .aj-search-page-product-name {
        font-size: 13px;
    }

    .aj-search-page-product-price {
        font-size: 15px;
    }
}
</style>


<script>

document.addEventListener('DOMContentLoaded', function () {


    // Register PHP-rendered discovery products with the cart system.
    const discoveryProducts = <?= json_encode(
        array_merge(
            $trendingProducts ?? [],
            $bestDeals ?? [],
            $newArrivals ?? []
        ),
        JSON_HEX_TAG |
        JSON_HEX_APOS |
        JSON_HEX_AMP |
        JSON_HEX_QUOT
    ) ?>;

    if (typeof window.ajCartRegisterProducts === 'function') {
        window.ajCartRegisterProducts(discoveryProducts);
    }

    const config = window.AJ_SEARCH_CONFIG;

    const searchInput = document.getElementById('ajSearchPageInput');
    const searchForm = document.getElementById('ajSearchPageForm');
    const resultsContainer = document.getElementById('ajSearchPageResults');
    const statusElement = document.getElementById('ajSearchPageStatus');
    const discoverySections = document.getElementById(
    'ajSearchDiscoverSections'
);

    if (!config || !searchInput || !resultsContainer || !statusElement) {
        console.error('Ajobmart search page configuration is missing.');
        return;
    }

    const searchLimit = 12;

    let debounceTimer = null;
    let searchSequence = 0;
    let activeController = null;

    let currentQuery = '';
    let searchOffset = 0;
    let totalProducts = 0;
    let isLoading = false;
    let hasMoreProducts = false;

    let loadMoreObserver = null;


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


    function getImageUrl(path) {

        if (!path) return config.fallbackImageUrl;

        path = String(path).trim();

        if (/^https?:\/\//i.test(path)) return path;

        return config.imageBaseUrl + path.replace(/^\/+/, '');
    }


    function showMessage(message, icon = 'bi-search') {

        resultsContainer.innerHTML = `
            <div class="col-12">
                <div class="aj-search-page-empty text-center py-5">
                    <i class="bi ${icon} fs-1 text-muted"></i>
                    <h5 class="mt-3">${escapeHtml(message)}</h5>
                </div>
            </div>
        `;
    }


    function disconnectObserver() {

        if (loadMoreObserver) {
            loadMoreObserver.disconnect();
            loadMoreObserver = null;
        }
    }


    function renderProducts(products, append = false) {

        if (!Array.isArray(products) || products.length === 0) {

            if (!append) {
                showMessage('No matching products found.', 'bi-emoji-frown');
            }

            return;
        }

        // Register AJAX search products with the existing cart system.
        if (typeof window.ajCartRegisterProducts === 'function') {
            window.ajCartRegisterProducts(products);
        }

        const html = products.map(function (product) {

            const id = Number(product.id);

            if (!id) return '';

            const name = escapeHtml(product.product_name);
            const image = escapeHtml(getImageUrl(product.image_path));

            const price = Number(product.listing_price || 0);
            const mrp = Number(product.mrp || 0);

            const productUrl = config.productDetailsUrl + id;

            return `
                <div class="col-6 col-md-4 col-lg-3">

                    <div class="aj-search-page-product">

                        <a href="${escapeHtml(productUrl)}"
                        class="text-decoration-none">

                            <div class="aj-search-page-product-image">

                                <img
                                    src="${image}"
                                    alt="${name}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.src='${escapeHtml(config.fallbackImageUrl)}';"
                                >

                            </div>

                            <div class="aj-search-page-product-details">

                                <div class="aj-search-page-product-name">
                                    ${name}
                                </div>

                                <div class="mt-2">

                                    <span class="aj-search-page-product-price">
                                        ₹${price.toFixed(2)}
                                    </span>

                                    ${mrp > price ? `
                                        <span class="aj-search-page-product-mrp">
                                            ₹${mrp.toFixed(2)}
                                        </span>
                                    ` : ''}

                                </div>

                            </div>

                        </a>

                        <div class="aj-product-cart-action"
                            data-product-id="${id}">
                        </div>

                    </div>

                </div>
            `;


        }).join('');

        if (append) {
            resultsContainer.insertAdjacentHTML('beforeend', html);
        } else {
            resultsContainer.innerHTML = html;
        }
    }


    function updateLoadMoreIndicator() {

        const oldIndicator = document.getElementById('ajSearchPageLoadMore');

        if (oldIndicator) oldIndicator.remove();

        disconnectObserver();

        if (!hasMoreProducts) return;

        const indicator = document.createElement('div');

        indicator.id = 'ajSearchPageLoadMore';
        indicator.className = 'col-12 text-center';

        // indicator.innerHTML = `
        //     <span class="spinner-border spinner-border-sm me-2"
        //           role="status"></span>
        //     // <span class="small text-muted">Loading more products...</span>
        // `;

        resultsContainer.appendChild(indicator);

        loadMoreObserver = new IntersectionObserver(function (entries) {

            if (entries[0].isIntersecting) {
                loadMoreProducts();
            }

        }, {
            root: null,
            rootMargin: '300px',
            threshold: 0
        });

        loadMoreObserver.observe(indicator);
    }


    async function loadProducts(query, append = false, sequence = searchSequence) {

        if (isLoading) return;
        if (append && !hasMoreProducts) return;
        if (append && query !== currentQuery) return;

        isLoading = true;

        const offset = append ? searchOffset : 0;

        if (!append) {
            statusElement.textContent = 'Searching products...';
            showMessage('Please wait...', 'bi-hourglass-split');
        }

        const controller = new AbortController();
        activeController = controller;

        try {

            const url = new URL(config.searchUrl, window.location.origin);

            url.searchParams.set('q', query);
            url.searchParams.set('offset', offset);
            url.searchParams.set('limit', searchLimit);

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                signal: controller.signal
            });

            if (!response.ok) {
                throw new Error('Search API request failed.');
            }

            const result = await response.json();

            if (sequence !== searchSequence) return;

            if (!result.status) {
                throw new Error(result.message || 'Search failed.');
            }

            const products = result.products || [];

            totalProducts = Number(result.total || 0);

            renderProducts(products, append);

            searchOffset += products.length;

            hasMoreProducts =
                searchOffset < totalProducts && products.length > 0;

            statusElement.textContent =
                totalProducts + (
                    totalProducts === 1
                        ? ' product found'
                        : ' products found'
                );

            if (hasMoreProducts) {
                updateLoadMoreIndicator();
            } else {
                disconnectObserver();
            }

        } catch (error) {

            if (error.name === 'AbortError') return;
            if (sequence !== searchSequence) return;

            console.error('Search page error:', error);

            if (append) {

                statusElement.textContent =
                    'Unable to load more products.';

                hasMoreProducts = true;

                updateLoadMoreIndicator();

            } else {

                statusElement.textContent = 'Search error';

                showMessage(
                    error.message || 'Unable to load products.',
                    'bi-exclamation-circle'
                );
            }

        } finally {

            if (sequence === searchSequence) {
                isLoading = false;
                activeController = null;
            }
        }
    }


    function loadMoreProducts() {

        if (isLoading || !hasMoreProducts || currentQuery.length < 2) {
            return;
        }

        loadProducts(currentQuery, true, searchSequence);
    }


        
    function performSearch(query) {

        query = String(query || '').trim();

        const sequence = ++searchSequence;

        if (activeController) {
            activeController.abort();
            activeController = null;
        }

        disconnectObserver();

        isLoading = false;
        searchOffset = 0;
        totalProducts = 0;
        hasMoreProducts = false;

        currentQuery = query;

        // EMPTY SEARCH: SHOW DISCOVERY SECTIONS
        if (query.length === 0) {

            if (discoverySections) {
                discoverySections.style.display = '';
            }

            resultsContainer.innerHTML = '';

            statusElement.textContent =
                'Explore trending products, best deals and new arrivals.';

            return;
        }

        // USER HAS STARTED TYPING
        if (discoverySections) {
            discoverySections.style.display = 'none';
        }

        if (query.length < 2) {

            statusElement.textContent =
                'Enter at least 2 characters to search.';

            showMessage('Search for your favourite products.');

            return;
        }

        // PERFORM AJAX SEARCH
        loadProducts(query, false, sequence);
    }



    function updateUrl(query) {

        const url = new URL(window.location.href);

        if (query) {
            url.searchParams.set('q', query);
        } else {
            url.searchParams.delete('q');
        }

        window.history.replaceState({}, '', url.toString());
    }


    searchInput.addEventListener('input', function () {

        clearTimeout(debounceTimer);

        debounceTimer = setTimeout(function () {

            const query = searchInput.value.trim();

            updateUrl(query);
            performSearch(query);

        }, 300);
    });


    if (searchForm) {

        searchForm.addEventListener('submit', function (event) {

            event.preventDefault();

            clearTimeout(debounceTimer);

            const query = searchInput.value.trim();

            updateUrl(query);
            performSearch(query);

            searchInput.blur();
        });
    }


    searchInput.focus();

    const valueLength = searchInput.value.length;

    searchInput.setSelectionRange(valueLength, valueLength);

    const initialQuery = searchInput.value.trim();

    if (initialQuery.length > 0) {

        performSearch(initialQuery);

    } else {

        if (discoverySections) {
            discoverySections.style.display = '';
        }

        statusElement.textContent =
            'Explore trending products, best deals and new arrivals.';

    }

});

</script>