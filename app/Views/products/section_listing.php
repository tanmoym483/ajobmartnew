
<div class="aj-container aj-section-listing">

    <div class="aj-listing-heading">
        <div>
            <span class="aj-listing-label">AJOBMART COLLECTION</span>
            <h1><?= esc($title) ?></h1>
            <p>Explore products selected for this collection.</p>
        </div>

        <a href="<?= site_url('/') ?>" class="aj-listing-back">
            <i class="bi bi-arrow-left"></i> Back to Home
        </a>
    </div>

    <div class="aj-listing-toolbar">
        <div id="ajListingCount">Loading products...</div>

        <div class="aj-listing-sort">
            <label for="ajListingSort">Sort by:</label>
            <select id="ajListingSort">
                <option value="default">Recommended</option>
                <option value="newest">Newest First</option>
                <option value="price-low">Price: Low to High</option>
                <option value="price-high">Price: High to Low</option>
                <option value="discount">Highest Discount</option>
            </select>
        </div>
    </div>

    <div id="ajSectionProductGrid" class="aj-section-product-grid">
        <div class="aj-listing-loading">
            <span class="spinner-border spinner-border-sm"></span>
            Loading products...
        </div>
    </div>

    <div id="ajListingEmpty" class="aj-listing-empty" style="display:none;">
        <i class="bi bi-bag-x"></i>
        <h3>No products found</h3>
        <p>There are currently no products available in this collection.</p>
        <a href="<?= site_url('/') ?>">Continue Shopping</a>
    </div>

    <div class="aj-listing-load-more-wrap">
        <button type="button" id="ajListingLoadMore" style="display:none;">
            Load More Products
        </button>

        <div id="ajListingEnd" style="display:none;">
            You have viewed all available products.
        </div>
    </div>

</div>

<style>
.aj-section-listing {
    padding-top: 22px;
    padding-bottom: 40px;
    min-height: 450px;
}

.aj-listing-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 18px;
    margin-bottom: 18px;
    background: #fff;
    border: 1px solid #eee;
    border-radius: 12px;
}

.aj-listing-label {
    color: #ed7415;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
}

.aj-listing-heading h1 {
    margin: 5px 0;
    font-size: 25px;
    font-weight: 800;
    color: #252525;
}

.aj-listing-heading p {
    margin: 0;
    color: #777;
    font-size: 13px;
}

.aj-listing-back {
    color: #ed7415;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    white-space: nowrap;
}

.aj-listing-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 16px;
    font-size: 13px;
    color: #666;
}

.aj-listing-sort {
    display: flex;
    align-items: center;
    gap: 8px;
}

.aj-listing-sort select {
    border: 1px solid #ddd;
    border-radius: 7px;
    padding: 8px 10px;
    background: #fff;
    color: #333;
    outline: none;
}

.aj-section-product-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
}

.aj-section-product-card {
    min-width: 0;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e9e9e9;
    border-radius: 10px;
    transition: box-shadow .2s ease, transform .2s ease;
}

.aj-section-product-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 16px rgba(0,0,0,.09);
}

.aj-section-product-card a {
    display: block;
    color: inherit;
    text-decoration: none;
}

.aj-section-product-image {
    width: 100%;
    aspect-ratio: 1 / 1;
    background: #fff;
    padding: 9px;
}

.aj-section-product-image img {
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.aj-section-product-info {
    padding: 10px;
}

.aj-section-product-name {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 36px;
    font-size: 13px;
    line-height: 18px;
    color: #333;
}

.aj-section-product-price {
    margin-top: 7px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}

.aj-section-product-price strong {
    color: #222;
    font-size: 16px;
    font-weight: 800;
}

.aj-section-product-price del {
    color: #999;
    font-size: 11px;
}

.aj-section-product-discount {
    margin-top: 5px;
    color: #159447;
    font-size: 11px;
    font-weight: 700;
}

.aj-listing-loading,
.aj-listing-empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 45px 15px;
    color: #777;
}

.aj-listing-empty i {
    display: block;
    font-size: 42px;
    margin-bottom: 10px;
}

.aj-listing-empty h3 {
    color: #333;
}

.aj-listing-empty a {
    display: inline-block;
    margin-top: 10px;
    color: #ed7415;
    font-weight: 700;
    text-decoration: none;
}

.aj-listing-load-more-wrap {
    text-align: center;
    padding: 25px 0;
}

#ajListingLoadMore {
    padding: 11px 25px;
    border: 0;
    border-radius: 7px;
    background: #ed7415;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}

#ajListingEnd {
    color: #888;
    font-size: 13px;
}

@media (min-width: 1200px) {
    .aj-section-product-grid {
        grid-template-columns: repeat(6, minmax(0, 1fr));
    }
}

@media (max-width: 767px) {
    .aj-section-listing {
        padding-top: 12px;
    }

    .aj-listing-heading {
        padding: 13px;
    }

    .aj-listing-heading h1 {
        font-size: 19px;
    }

    .aj-listing-heading p {
        font-size: 11px;
    }

    .aj-listing-back {
        font-size: 11px;
    }

    .aj-section-product-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .aj-section-product-image {
        padding: 5px;
    }

    .aj-section-product-info {
        padding: 7px;
    }

    .aj-section-product-name {
        font-size: 11px;
        line-height: 15px;
        min-height: 30px;
    }

    .aj-section-product-price strong {
        font-size: 13px;
    }

    .aj-section-product-price del {
        font-size: 10px;
    }

    .aj-listing-toolbar {
        align-items: flex-start;
        font-size: 11px;
    }

    .aj-listing-sort {
        gap: 4px;
    }

    .aj-listing-sort select {
        max-width: 135px;
        padding: 7px 5px;
        font-size: 11px;
    }
}
</style>

<script>
(function () {

    const section = <?= json_encode($section) ?>;

    const grid = document.getElementById('ajSectionProductGrid');
    const countBox = document.getElementById('ajListingCount');
    const sortSelect = document.getElementById('ajListingSort');
    const loadMoreBtn = document.getElementById('ajListingLoadMore');
    const emptyBox = document.getElementById('ajListingEmpty');
    const endBox = document.getElementById('ajListingEnd');

    let page = 1;
    let loading = false;
    let hasMore = true;
    let totalLoaded = 0;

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

    function formatPrice(value) {
        return '₹' + Number(value || 0).toLocaleString('en-IN', {
            maximumFractionDigits: 2
        });
    }

    function renderProduct(product) {

        const name = escapeHtml(product.product_name);
        const id = Number(product.id);
        const price = Number(product.listing_price || 0);
        const mrp = Number(product.mrp || 0);

        const discount = mrp > price && mrp > 0
            ? Math.round(((mrp - price) / mrp) * 100)
            : 0;

        const imagePath = product.image_path
            ? '<?= site_url('shared-images/') ?>' +
              String(product.image_path).replace(/^\/+/, '')
            : '<?= base_url('assets/images/default-product.png') ?>';

        const imageUrl = escapeHtml(imagePath);

        return `
            <div class="aj-section-product-card">
                <a href="<?= site_url('product-details/') ?>${id}">

                    <div class="aj-section-product-image">
                        <img
                            src="${imageUrl}"
                            alt="${name}"
                            loading="lazy"
                            onerror="this.onerror=null;this.src='<?= base_url('assets/images/default-product.png') ?>';"
                        >
                    </div>

                    <div class="aj-section-product-info">

                        <div class="aj-section-product-name">
                            ${name}
                        </div>

                        <div class="aj-section-product-price">
                            <strong>${formatPrice(price)}</strong>
                            ${mrp > price
                                ? `<del>${formatPrice(mrp)}</del>`
                                : ''}
                        </div>

                        ${discount > 0
                            ? `<div class="aj-section-product-discount">
                                ${discount}% OFF
                               </div>`
                            : ''}

                    </div>

                </a>
            </div>
        `;
    }

    async function loadProducts(reset = false) {

        if (loading || (!hasMore && !reset)) return;

        if (reset) {
            page = 1;
            hasMore = true;
            totalLoaded = 0;

            grid.innerHTML = `
                <div class="aj-listing-loading">
                    <span class="spinner-border spinner-border-sm"></span>
                    Loading products...
                </div>
            `;

            emptyBox.style.display = 'none';
            endBox.style.display = 'none';
            loadMoreBtn.style.display = 'none';
        }

        loading = true;
        loadMoreBtn.disabled = true;
        loadMoreBtn.textContent = 'Loading...';

        try {

            const url = new URL(
                '<?= site_url('products/section-data/') ?>' + section,
                window.location.origin
            );

            url.searchParams.set('page', page);
            url.searchParams.set('sort', sortSelect.value);

            const response = await fetch(url.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (!response.ok) {
                throw new Error('Unable to load products.');
            }

            const result = await response.json();

            if (!result.status) {
                throw new Error(result.message || 'Unable to load products.');
            }

            if (reset) {
                grid.innerHTML = '';
            }

            if (result.products.length > 0) {
                grid.insertAdjacentHTML(
                    'beforeend',
                    result.products.map(renderProduct).join('')
                );
            }

            totalLoaded += result.products.length;

            countBox.textContent =
                totalLoaded + ' products displayed';

            hasMore = result.has_more;
            page++;

            if (totalLoaded === 0) {
                emptyBox.style.display = 'block';
                countBox.textContent = '0 products';
            }

            loadMoreBtn.style.display = hasMore ? 'inline-block' : 'none';
            endBox.style.display =
                (!hasMore && totalLoaded > 0) ? 'block' : 'none';

        } catch (error) {

            if (totalLoaded === 0) {
                grid.innerHTML = `
                    <div class="aj-listing-loading">
                        ${escapeHtml(error.message)}
                    </div>
                `;
            } else {
                alert(error.message);
            }

        } finally {

            loading = false;
            loadMoreBtn.disabled = false;
            loadMoreBtn.textContent = 'Load More Products';
        }
    }

    loadMoreBtn.addEventListener('click', function () {
        loadProducts(false);
    });

    sortSelect.addEventListener('change', function () {
        loadProducts(true);
    });

    loadProducts(true);

})();
</script>
