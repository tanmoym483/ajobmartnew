
(function ($) {
    'use strict';

    console.log('Ajobmart Product Search JS loaded');

    const config = window.AJ_SEARCH_CONFIG;

    if (!config) {
        console.error('AJ_SEARCH_CONFIG is missing.');
        return;
    }

    const headerInput = document.getElementById('ajSearchInput');
    const modalElement = document.getElementById('ajSearchModal');
    const modalInput = document.getElementById('ajModalSearchInput');
    const resultsContainer = document.getElementById('ajSearchResults');
    const statusElement = document.getElementById('ajSearchResultStatus');

    if (!headerInput) {
        console.error('Missing #ajSearchInput');
        return;
    }

    if (!modalElement || !modalInput || !resultsContainer || !statusElement) {
        console.error('Search modal elements are missing. Check layouts/modals.php.');
        return;
    }

    if (typeof bootstrap === 'undefined') {
        console.error('Bootstrap JavaScript is not loaded.');
        return;
    }

    const searchModal = bootstrap.Modal.getOrCreateInstance(modalElement);

    let debounceTimer = null;
    let activeController = null;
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
        if (!path) return config.fallbackImageUrl;

        path = String(path).trim();

        if (/^https?:\/\//i.test(path)) return path;

        return config.imageBaseUrl + path.replace(/^\/+/, '');
    }

    function showMessage(message, icon = 'bi-search') {
        resultsContainer.innerHTML = `
            <div class="aj-search-empty">
                <i class="bi ${icon}"></i>
                <p>${escapeHtml(message)}</p>
            </div>
        `;
    }

    function renderResults(products) {
        if (!Array.isArray(products) || products.length === 0) {
            showMessage('No matching products found.', 'bi-emoji-frown');
            return;
        }

        resultsContainer.innerHTML = products.map(function (product) {
            const id = Number(product.id);

            if (!id) return '';

            const name = escapeHtml(product.product_name);
            const image = escapeHtml(getImageUrl(product.image_path));
            const price = Number(product.listing_price || 0);
            const mrp = Number(product.mrp || 0);

            return `
                <a href="${config.productDetailsUrl}${id}"
                   class="aj-search-result-item">

                    <img src="${image}"
                         alt="${name}"
                         class="aj-search-result-image"
                         loading="lazy"
                         onerror="this.onerror=null;this.src='${escapeHtml(config.fallbackImageUrl)}';">

                    <div class="aj-search-result-details">
                        <div class="aj-search-result-name">${name}</div>

                        <div class="aj-search-result-price">
                            ₹${price.toFixed(2)}

                            ${mrp > price ? `
                                <span class="aj-search-result-mrp">
                                    ₹${mrp.toFixed(2)}
                                </span>
                            ` : ''}
                        </div>
                    </div>

                    <i class="bi bi-chevron-right text-muted"></i>
                </a>
            `;
        }).join('');
    }

    async function performSearch(searchTerm) {
        const query = String(searchTerm || '').trim();
        const sequence = ++searchSequence;

        if (activeController) {
            activeController.abort();
            activeController = null;
        }

        if (query.length < 2) {
            statusElement.textContent = 'Enter at least 2 characters.';
            showMessage('Start typing to search products.');
            return;
        }

        statusElement.textContent = 'Searching products...';
        showMessage('Please wait...', 'bi-hourglass-split');

        const controller = new AbortController();
        activeController = controller;

        try {
            const url = new URL(config.searchUrl, window.location.origin);
            url.searchParams.set('q', query);

            console.log('Searching:', url.toString());

            const response = await fetch(url.toString(), {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                signal: controller.signal
            });

            if (!response.ok) {
                throw new Error('Search API returned HTTP ' + response.status);
            }

            const result = await response.json();

            if (sequence !== searchSequence) return;

            console.log('Search API response:', result);

            if (!result.status) {
                throw new Error(result.message || 'Search failed.');
            }

            const products = result.products || [];
            const total = Number(result.total || 0);

            statusElement.textContent =
                total + (total === 1 ? ' product found' : ' products found');

            renderResults(products);

        } catch (error) {
            if (error.name === 'AbortError') return;
            if (sequence !== searchSequence) return;

            console.error('Product search error:', error);

            statusElement.textContent = 'Search error';
            showMessage(error.message || 'Something went wrong.',
                'bi-exclamation-circle');

        } finally {
            if (sequence === searchSequence) {
                activeController = null;
            }
        }
    }

    function scheduleSearch(value) {
        clearTimeout(debounceTimer);

        debounceTimer = setTimeout(function () {
            performSearch(value);
        }, 300);
    }

    // Open modal when typing in header.
    // Open search modal immediately when header search is clicked.
// headerInput.addEventListener('click', function () {
//     modalInput.value = headerInput.value;
//     searchModal.show();
// });

// headerInput.addEventListener('focus', function () {
//     if (!modalElement.classList.contains('show')) {
//         modalInput.value = headerInput.value;
//         searchModal.show();
//     }
// });

// Navigate to the separate search page.
function openSearchPage() {

    const query = headerInput.value.trim();

    const url = new URL(
        config.searchPageUrl,
        window.location.origin
    );

    if (query) {
        url.searchParams.set('q', query);
    }

    window.location.href = url.toString();
}

headerInput.addEventListener('click', openSearchPage);

// Submit header search.
const searchForm = document.getElementById('ajSearchForm');

if (searchForm) {
    searchForm.addEventListener('submit', function (event) {
        event.preventDefault();
        openSearchPage();
    });
}

    // Search inside modal.
    modalInput.addEventListener('input', function () {
        headerInput.value = modalInput.value;
        scheduleSearch(modalInput.value);
    });

    // Modal opened: hide header search and focus modal search.
modalElement.addEventListener('shown.bs.modal', function () {

    document.body.classList.add('aj-search-modal-open');

    modalInput.value = headerInput.value;

    // Focus the modal search field.
    modalInput.focus();

    // Search automatically if the header already contained text.
    if (modalInput.value.trim().length >= 2) {
        scheduleSearch(modalInput.value);
    } else {
        statusElement.textContent = 'Enter a product name to search.';
        showMessage('Search for products, brands or categories.');
    }

});

// Modal closed: restore header search.
modalElement.addEventListener('hidden.bs.modal', function () {

    document.body.classList.remove('aj-search-modal-open');

    headerInput.value = modalInput.value;

    clearTimeout(debounceTimer);

    if (activeController) {
        activeController.abort();
        activeController = null;
    }

    searchSequence++;

});

    modalElement.addEventListener('hidden.bs.modal', function () {
        clearTimeout(debounceTimer);

        if (activeController) {
            activeController.abort();
            activeController = null;
        }

        searchSequence++;
    });

})(jQuery);
