
<?php
$currentUri = trim(uri_string(), '/');

// Homepage detection
$isHomePage = ($currentUri === '' || $currentUri === 'home');
?>

<div class="aj-search-wrapper" id="ajSearchWrapper">

    <div class="aj-search-container">

        <?php if (!$isHomePage): ?>
            <button
                type="button"
                class="aj-search-back-btn"
                onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '<?= base_url() ?>'; }"
                aria-label="Go back"
            >
                <i class="bi bi-arrow-left"></i>
            </button>
        <?php endif; ?>

        <form
            action="#"
            method="get"
            id="ajSearchForm"
            class="aj-search-box"
        >

            <i class="bi bi-search aj-search-icon"></i>

            <input
                type="text"
                name="search"
                id="ajSearchInput"
                placeholder="Search products, brands and categories..."
                autocomplete="off"
            >

        </form>

    </div>

</div>

<div
    id="ajSearchPlaceholder"
    class="aj-search-placeholder"
></div>
