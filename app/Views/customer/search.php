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


        <!-- SEARCH RESULTS -->
        <div
            class="row g-3"
            id="ajSearchPageResults"
        >

            <?php if ($searchQuery === ''): ?>

                <div class="col-12">
                    <div class="aj-search-page-empty text-center py-5">
                        <i class="bi bi-search fs-1 text-muted"></i>

                        <h5 class="mt-3">
                            What are you looking for?
                        </h5>

                        <p class="text-muted mb-0">
                            Enter a product name to find products on Ajobmart.
                        </p>
                    </div>
                </div>

            <?php endif; ?>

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

    const config = window.AJ_SEARCH_CONFIG;

    const searchInput =
        document.getElementById('ajSearchPageInput');

    const searchForm =
        document.getElementById('ajSearchPageForm');

    const resultsContainer =
        document.getElementById('ajSearchPageResults');

    const statusElement =
        document.getElementById('ajSearchPageStatus');


    if (!config || !searchInput || !resultsContainer || !statusElement) {
        console.error('Ajobmart search page configuration is missing.');
        return;
    }

    let debounceTimer = null;
    let searchSequence = 0;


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

        if (!path) {
            return config.fallbackImageUrl;
        }

        path = String(path).trim();

        if (/^https?:\/\//i.test(path)) {
            return path;
        }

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


    function renderProducts(products) {

        if (!Array.isArray(products) || products.length === 0) {
            showMessage('No matching products found.', 'bi-emoji-frown');
            return;
        }

        resultsContainer.innerHTML = products.map(function (product) {

            const id = Number(product.id);

            if (!id) {
                return '';
            }

            const name = escapeHtml(product.product_name);

            const image = escapeHtml(
                getImageUrl(product.image_path)
            );

            const price = Number(product.listing_price || 0);
            const mrp = Number(product.mrp || 0);

            const productUrl =
                config.productDetailsUrl + id;

            return `
                <div class="col-6 col-md-4 col-lg-3">

                    <a
                        href="${escapeHtml(productUrl)}"
                        class="text-decoration-none"
                    >

                        <div class="aj-search-page-product">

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

                        </div>

                    </a>

                </div>
            `;

        }).join('');
    }


    async function performSearch(query) {

        query = String(query || '').trim();

        const sequence = ++searchSequence;

        if (query.length < 2) {
            statusElement.textContent =
                'Enter at least 2 characters to search.';

            showMessage('Search for your favourite products.');
            return;
        }

        statusElement.textContent = 'Searching products...';

        showMessage('Please wait...', 'bi-hourglass-split');

        try {

            const url = new URL(
                config.searchUrl,
                window.location.origin
            );

            url.searchParams.set('q', query);

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Search API request failed.');
            }

            const result = await response.json();

            // Ignore outdated responses.
            if (sequence !== searchSequence) {
                return;
            }

            if (!result.status) {
                throw new Error(result.message || 'Search failed.');
            }

            const products = result.products || [];
            const total = Number(result.total || 0);

            statusElement.textContent =
                total + (total === 1
                    ? ' product found'
                    : ' products found');

            renderProducts(products);

        } catch (error) {

            if (sequence !== searchSequence) {
                return;
            }

            console.error('Search page error:', error);

            statusElement.textContent = 'Search error';

            showMessage(
                error.message || 'Unable to load products.',
                'bi-exclamation-circle'
            );
        }
    }


    // Keep the address bar (?q=...) in sync without reloading.
    function updateUrl(query) {

        const url = new URL(window.location.href);

        if (query) {
            url.searchParams.set('q', query);
        } else {
            url.searchParams.delete('q');
        }

        window.history.replaceState({}, '', url.toString());
    }


    // Search while typing.
    searchInput.addEventListener('input', function () {

        clearTimeout(debounceTimer);

        debounceTimer = setTimeout(function () {

            const query = searchInput.value.trim();

            updateUrl(query);
            performSearch(query);

        }, 300);
    });


    // Enter key / submit.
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


    // Focus the field with the cursor at the end, like a real search screen.
    searchInput.focus();

    const valueLength = searchInput.value.length;
    searchInput.setSelectionRange(valueLength, valueLength);


    // Automatically load results when the page opens.
    const initialQuery = searchInput.value.trim();

    if (initialQuery.length >= 2) {
        performSearch(initialQuery);
    }

});
</script>