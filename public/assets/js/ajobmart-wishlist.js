
(function () {
    'use strict';

    const config = window.AJ_WISHLIST_CONFIG;

    if (!config) {
        console.error('Ajobmart Wishlist: Configuration missing.');
        return;
    }

    const STORAGE_KEY = 'ajobmart_guest_wishlist_v1';

    let wishlistIds = [];
    let wishlistProducts = [];
    let requestRunning = false;

    function getGuestWishlist() {
        try {
            const data = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');

            return [...new Set(
                data.map(Number).filter(id => Number.isInteger(id) && id > 0)
            )];
        } catch (error) {
            return [];
        }
    }

    function saveGuestWishlist() {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(wishlistIds));
    }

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

    function updateWishlistButtons() {
        document.querySelectorAll('.aj-wishlist-btn[data-product-id]').forEach(button => {
            const productId = Number(button.dataset.productId);
            const active = wishlistIds.includes(productId);
            const icon = button.querySelector('i');

            button.classList.toggle('active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');

            if (icon) {
                icon.className = active ? 'bi bi-heart-fill' : 'bi bi-heart';
            }
        });

        const count = wishlistIds.length;

        ['ajHeaderWishlistCount', 'ajMobileWishlistCount'].forEach(id => {
            const element = document.getElementById(id);

            if (!element) return;

            element.textContent = count;
            element.style.display = count > 0 ? 'flex' : 'none';
        });

        const pageCount = document.getElementById('ajWishlistPageCount');

        if (pageCount) {
            pageCount.textContent = count + (count === 1 ? ' Item' : ' Items');
        }
    }

    async function request(url, data = null, method = 'GET') {
        const options = {
            method,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        if (data) {
            const payload = new URLSearchParams();

            Object.entries(data).forEach(([key, value]) => {
                payload.append(key, value);
            });

            if (config.csrfName && config.csrfHash) {
                payload.append(config.csrfName, config.csrfHash);
            }

            options.headers['Content-Type'] =
                'application/x-www-form-urlencoded; charset=UTF-8';

            options.body = payload.toString();
        }

        const response = await fetch(url, options);
        const result = await response.json();

        if (!response.ok || result.success === false) {
            throw new Error(result.message || 'Wishlist request failed.');
        }

        if (result.csrfHash) {
            config.csrfHash = result.csrfHash;
        }

        return result;
    }

    function renderEmpty(container, message = 'Your wishlist is empty.') {
        container.innerHTML = `
            <div class="aj-wishlist-empty">
                <i class="bi bi-heart"></i>
                <h4>${escapeHtml(message)}</h4>
                <p>Save products you like and find them here later.</p>
                <a href="${escapeHtml(config.homeUrl || '/')}"
                   class="btn btn-primary">
                    Continue Shopping
                </a>
            </div>
        `;
    }

    function getImageUrl(product) {
        if (product.image_url) {
            return product.image_url;
        }

        if (product.image_path) {
            return config.sharedImageBase
                ? config.sharedImageBase + encodeURIComponent(
                    product.image_path.replace(/^\/+/, '')
                )
                : '';
        }

        return config.defaultImage || '';
    }

    function renderProducts(products) {
        const container = document.getElementById('ajWishlistProducts');

        if (!container) return;

        wishlistProducts = products || [];

        if (!wishlistProducts.length) {
            renderEmpty(container);
            return;
        }

        container.innerHTML = wishlistProducts.map(product => {
            const id = Number(product.product_id);
            const name = escapeHtml(product.product_name);
            const image = escapeHtml(getImageUrl(product));
            const price = Number(product.listing_price || 0);
            const mrp = Number(product.mrp || 0);
            const imageUrl = escapeHtml(getImageUrl(product));

            return `
                <div class="aj-wishlist-card" data-product-id="${id}">
                     <a href="${config.productUrlBase}${id}"
           class="aj-wishlist-product-image">

            <img src="${imageUrl}"
                 alt="${name}"
                 loading="lazy"
                 onerror="this.onerror=null;this.src='${config.defaultImage}'">
        </a>

                    <div class="aj-wishlist-product-info">
                        <a href="${escapeHtml(
                            config.productUrlBase || ''
                        )}${id}"
                           class="aj-wishlist-product-name">
                            ${name}
                        </a>

                        <div class="aj-wishlist-price">
                            ₹${price.toFixed(2)}
                        </div>

                        <div class="aj-wishlist-actions">
                            <button type="button"
                                    class="aj-wishlist-move-cart"
                                    data-product-id="${id}">
                                <i class="bi bi-cart-plus"></i>
                                Move to Cart
                            </button>

                            <button type="button"
                                    class="aj-wishlist-remove"
                                    data-product-id="${id}"
                                    aria-label="Remove from wishlist">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    async function loadWishlistPage() {
        const container = document.getElementById('ajWishlistProducts');

        if (!container) return;

        try {
            if (config.loggedIn) {
                const result = await request(config.fetchUrl);

                wishlistProducts = result.products || [];

                wishlistIds = wishlistProducts.map(
                    product => Number(product.product_id)
                );

                updateWishlistButtons();
                renderProducts(wishlistProducts);
            } else {
                wishlistIds = getGuestWishlist();
                updateWishlistButtons();

                if (!wishlistIds.length) {
                    renderProducts([]);
                    return;
                }

                // Guest product details are loaded by the public product endpoint.
                if (!config.guestProductsUrl) {
                    renderEmpty(container, 'Guest wishlist product loading is not configured.');
                    return;
                }

                const result = await request(
                    config.guestProductsUrl,
                    { product_ids: JSON.stringify(wishlistIds) },
                    'POST'
                );

                renderProducts(result.products || []);
            }

        } catch (error) {
            console.error('Wishlist loading error:', error);

            container.innerHTML = `
                <div class="aj-wishlist-empty">
                    <i class="bi bi-exclamation-circle"></i>
                    <h4>Could not load wishlist</h4>
                    <p>${escapeHtml(error.message)}</p>
                    <button type="button" class="btn btn-primary"
                            onclick="window.ajWishlistRefresh()">
                        Try Again
                    </button>
                </div>
            `;
        }
    }

    async function toggleWishlist(productId, button) {
        if (requestRunning) return;

        productId = Number(productId);

        if (!Number.isInteger(productId) || productId <= 0) return;

        requestRunning = true;

        if (button) button.disabled = true;

        const wasSaved = wishlistIds.includes(productId);

        try {
            if (config.loggedIn) {
                const result = await request(config.toggleUrl, {
                    product_id: productId
                }, 'POST');

                wishlistIds = result.added
                    ? [...new Set([...wishlistIds, productId])]
                    : wishlistIds.filter(id => id !== productId);
            } else {
                wishlistIds = wasSaved
                    ? wishlistIds.filter(id => id !== productId)
                    : [...wishlistIds, productId];

                saveGuestWishlist();
            }

            updateWishlistButtons();

            if (document.getElementById('ajWishlistProducts')) {
                await loadWishlistPage();
            }

        } catch (error) {
            console.error(error);
            alert(error.message);
        } finally {
            requestRunning = false;

            if (button) button.disabled = false;
        }
    }

    async function removeWishlistProduct(productId) {
        productId = Number(productId);

        if (!productId || requestRunning) return;

        const button = document.querySelector(
            `.aj-wishlist-remove[data-product-id="${productId}"]`
        );

        requestRunning = true;

        if (button) button.disabled = true;

        try {
            if (config.loggedIn) {
                const result = await request(config.removeUrl, {
                    product_id: productId
                }, 'POST');

                if (!result.success) {
                    throw new Error(result.message);
                }
            }

            wishlistIds = wishlistIds.filter(id => id !== productId);

            if (!config.loggedIn) {
                saveGuestWishlist();
            }

            wishlistProducts = wishlistProducts.filter(
                product => Number(product.product_id) !== productId
            );

            updateWishlistButtons();
            renderProducts(wishlistProducts);

        } catch (error) {
            alert(error.message);
        } finally {
            requestRunning = false;
        }
    }



async function moveWishlistProduct(productId, button) {
    productId = Number(productId);

    if (!productId || requestRunning) return;

    const product = wishlistProducts.find(
        item => Number(item.product_id) === productId
    );

    if (!product) {
        alert('Product information is not available.');
        return;
    }

    if (typeof window.ajCartMoveFromWishlist !== 'function') {
        alert('Cart is not ready. Please refresh the page.');
        return;
    }

    requestRunning = true;

    if (button) {
        button.disabled = true;
        button.innerHTML = '<span>Adding...</span>';
    }

    try {
        // Wait until the existing cart confirms success.
        await window.ajCartMoveFromWishlist(product);

        // Now remove the product from the wishlist.
        // Synchronize the latest CSRF token from the cart request.
        if (
            window.AJ_CART_CONFIG &&
            window.AJ_CART_CONFIG.csrfHash
        ) {
            config.csrfHash = window.AJ_CART_CONFIG.csrfHash;
        }

        // Now remove the product from the wishlist.
        if (config.loggedIn) {
            const removeResult = await request(
                config.removeUrl,
                {
                    product_id: productId
                },
                'POST'
            );

            if (!removeResult.success) {
                throw new Error(
                    removeResult.message || 'Could not remove product from wishlist.'
                );
            }
        } else {
            wishlistIds = wishlistIds.filter(
                id => id !== productId
            );
            saveGuestWishlist();
        }

        wishlistIds = wishlistIds.filter(
            id => id !== productId
        );

        wishlistProducts = wishlistProducts.filter(
            item => Number(item.product_id) !== productId
        );

        updateWishlistButtons();
        renderProducts(wishlistProducts);

        if (window.Swal) {
            Swal.fire({
                icon: 'success',
                title: 'Moved to Cart!',
                text: 'Product added to your cart successfully.',
                toast: true,
                position: 'bottom',
                showConfirmButton: false,
                timer: 2200
            });
        }

    } catch (error) {
        console.error('Move to cart error:', error);

        if (window.Swal) {
            Swal.fire({
                icon: 'warning',
                text: error.message || 'Unable to move product to cart.'
            });
        } else {
            alert(error.message || 'Unable to move product to cart.');
        }

    } finally {
        requestRunning = false;
    }
}


    document.addEventListener('click', function (event) {
        const heart = event.target.closest('.aj-wishlist-btn');

        if (heart) {
            event.preventDefault();
            event.stopPropagation();

            toggleWishlist(heart.dataset.productId, heart);
            return;
        }

        const moveCart = event.target.closest('.aj-wishlist-move-cart');

        if (moveCart) {
            event.preventDefault();

            moveWishlistProduct(
                moveCart.dataset.productId,
                moveCart
            );

            return;
        }

        const remove = event.target.closest('.aj-wishlist-remove');

        if (remove) {
            removeWishlistProduct(remove.dataset.productId);
            return;
        }
    });

    window.ajWishlistRefresh = loadWishlistPage;

    window.ajWishlistGetIds = function () {
        return [...wishlistIds];
    };

    window.ajWishlistIsSaved = function (productId) {
        return wishlistIds.includes(Number(productId));
    };

    window.ajWishlistUpdateButtons = updateWishlistButtons;

    fetchWishlistInitial();

    async function fetchWishlistInitial() {
        if (!config.loggedIn) {
            wishlistIds = getGuestWishlist();
            updateWishlistButtons();
        } else {
            try {
                const result = await request(config.fetchUrl);
                wishlistProducts = result.products || [];
                wishlistIds = wishlistProducts.map(
                    product => Number(product.product_id)
                );
                updateWishlistButtons();
            } catch (error) {
                console.error('Wishlist initialization error:', error);
            }
        }

        await loadWishlistPage();
    }

})();
