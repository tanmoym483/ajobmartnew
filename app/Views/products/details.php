
<?php
$productId = (int) ($product['id'] ?? 0);
$productName = $product['product_name'] ?? 'Product';

$price = (float) ($product['listing_price'] ?? 0);
$mrp = (float) ($product['mrp'] ?? 0);
$sellingPrice = (float) ($product['selling_price'] ?? 0);

$discount = ($mrp > $price && $mrp > 0)
    ? round((($mrp - $price) / $mrp) * 100)
    : 0;

$formatPrice = static function ($value) {
    return number_format((float) $value, 2);
};

$formatDimension = static function ($value) {
    return ($value !== null && $value !== '')
        ? esc((string) $value)
        : 'Not specified';
};

$imageUrl = static function ($path) {
    $path = str_replace('\\', '/', trim((string) $path));
    $path = ltrim($path, '/');

    return $path !== '' ? base_url('shared-images/' . $path) : '';
};

$features = $product['key_features'] ?? '';

if (is_string($features)) {
    $decodedFeatures = json_decode($features, true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($decodedFeatures)) {
        $features = $decodedFeatures;
    } else {
        $features = preg_split('/[\r\n]+/', $features, -1, PREG_SPLIT_NO_EMPTY);
    }
}

if (!is_array($features)) {
    $features = [];
}

$productImages = [];

foreach ($images ?? [] as $image) {
    $path = $image['image_path'] ?? '';

    if ($path !== '') {
        $url = $imageUrl($path);

        if ($url !== '') {
            $productImages[] = $url;
        }
    }
}

$stock = (int) ($product['stock_quantity'] ?? 0);
$moq = max(1, (int) ($product['min_order_quantity'] ?? 1));

$cartImagePath = '';

foreach ($images ?? [] as $cartImage) {
    $candidatePath = trim((string) ($cartImage['image_path'] ?? ''));

    if ($candidatePath !== '') {
        $cartImagePath = str_replace('\\', '/', $candidatePath);
        break;
    }
}

// Related products for cart registration.
$relatedCartProducts = [];

foreach ($relatedProducts ?? [] as $related) {
    $relatedCartProducts[] = [
        'id'                 => (int) ($related['id'] ?? 0),
        'product_id'         => (int) ($related['id'] ?? 0),
        'product_name'       => $related['product_name'] ?? 'Product',
        'listing_price'      => (float) ($related['listing_price'] ?? 0),
        'selling_price'      => (float) ($related['selling_price'] ?? 0),
        'mrp'                => (float) ($related['mrp'] ?? 0),
        'stock_quantity'     => (int) ($related['stock_quantity'] ?? 0),
        'min_order_quantity' => max(1, (int) ($related['min_order_quantity'] ?? 1)),
        'shipping_allowance' => (float) ($related['shipping_allowance'] ?? 0),
        'image_path'         => $related['image_path'] ?? '',
    ];
}
?>

<div class="container py-4 aj-product-details-page">

    <div class="row g-4 align-items-start">

        <!-- PRODUCT IMAGE GALLERY -->
        <div class="col-lg-5 col-md-6">

            <div class="aj-details-gallery">

                <div class="aj-details-main-image" id="ajImageZoomArea">

                    <?php if (!empty($productImages)): ?>

                        <img
                            id="ajDetailsMainImage"
                            src="<?= esc($productImages[0]) ?>"
                            alt="<?= esc($productName) ?>"
                            onerror="this.style.display='none';">

                        <div class="aj-image-actions">

                            <button
                                type="button"
                                class="aj-image-action-btn aj-wishlist-btn"
                                id="ajProductWishlist"
                                data-product-id="<?= $productId ?>"
                                aria-label="Add to wishlist"
                                aria-pressed="false"
                                title="Add to wishlist">

                                <i class="bi bi-heart"></i>
                            </button>

                            <button
                                type="button"
                                class="aj-image-action-btn aj-share-btn"
                                id="ajProductShare"
                                data-share-url="<?= esc($referralShareUrl, 'attr') ?>"
                                data-share-image="<?= esc($productImages[0] ?? '', 'attr') ?>"
                                title="Share product"
                                aria-label="Share product">

                                <i class="bi bi-share"></i>
                            </button>

                            <button
                                type="button"
                                class="aj-image-action-btn aj-copy-btn"
                                id="ajProductCopy"
                                data-share-url="<?= esc($referralShareUrl, 'attr') ?>"
                                title="Copy product link"
                                aria-label="Copy product link">

                                <i class="bi bi-link-45deg"></i>
                            </button>

                        </div>

                        <button
                            type="button"
                            class="aj-image-zoom-btn"
                            id="ajOpenImageZoom"
                            aria-label="Zoom product image">

                            <i class="bi bi-zoom-in"></i>
                        </button>

                    <?php else: ?>

                        <div class="aj-details-no-image">
                            <i class="bi bi-image"></i>
                            <span>No image available</span>
                        </div>

                    <?php endif; ?>

                </div>

                <?php if (count($productImages) > 1): ?>

                    <div class="aj-details-thumbnails">

                        <?php foreach ($productImages as $index => $url): ?>

                            <button
                                type="button"
                                class="aj-details-thumbnail <?= $index === 0 ? 'active' : '' ?>"
                                data-image="<?= esc($url) ?>"
                                aria-label="View product image <?= $index + 1 ?>">

                                <img
                                    src="<?= esc($url) ?>"
                                    alt="Product image <?= $index + 1 ?>"
                                    onerror="this.parentElement.style.display='none';">

                            </button>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </div>

        <!-- IMAGE ZOOM MODAL -->
        <div class="aj-image-zoom-modal" id="ajImageZoomModal">

            <button
                type="button"
                class="aj-zoom-close"
                id="ajCloseImageZoom"
                aria-label="Close zoom preview">

                <i class="bi bi-x-lg"></i>
            </button>

            <button
                type="button"
                class="aj-zoom-control aj-zoom-minus"
                id="ajZoomOut"
                aria-label="Zoom out">

                <i class="bi bi-dash-lg"></i>
            </button>

            <button
                type="button"
                class="aj-zoom-control aj-zoom-plus"
                id="ajZoomIn"
                aria-label="Zoom in">

                <i class="bi bi-plus-lg"></i>
            </button>

            <img
                id="ajZoomPreviewImage"
                src=""
                alt="Zoomed product image">

            <div class="aj-zoom-hint">
                Use + / − to zoom. Drag the image to explore.
            </div>

        </div>

        <!-- PRODUCT INFORMATION -->
        <div class="col-lg-7 col-md-6">

            <div class="aj-details-heading">

                <?php if (!empty($product['brand'])): ?>

                    <div class="aj-details-brand">

                        <?= esc($product['brand']) ?>

                        <?php if (!empty($product['sub_brand'])): ?>
                            · <?= esc($product['sub_brand']) ?>
                        <?php endif; ?>

                    </div>

                <?php endif; ?>

                <h1><?= esc($productName) ?></h1>

                <div class="aj-details-meta">

                    <?php if (!empty($product['product_condition'])): ?>

                        <span>
                            Condition: <?= esc($product['product_condition']) ?>
                        </span>

                    <?php endif; ?>

                </div>

            </div>

            <!-- PRICE -->
            <div class="aj-details-price-block">

                <div class="aj-details-price">
                    ₹<?= $formatPrice($price) ?>
                </div>

                <?php if ($mrp > $price): ?>

                    <del class="aj-details-mrp">
                        ₹<?= $formatPrice($mrp) ?>
                    </del>

                    <span class="aj-details-discount">
                        <?= (int) $discount ?>% OFF
                    </span>

                <?php endif; ?>

                <div class="aj-details-tax-note">
                    Final price and applicable taxes are confirmed at checkout.
                </div>

            </div>

            <!-- WOW OFFER -->
            <?php
            $onlineDiscountPercent = 20;
            $onlineDiscountAmount = floor($price * $onlineDiscountPercent / 100);
            $onlineOfferPrice = max(0, floor($price - $onlineDiscountAmount));

            $wowOfferApplied = (bool) ($wowOfferApplied ?? false);

            $formatOfferPrice = static function ($value) {
                return number_format((float) $value, 0);
            };
            ?>

            <div
                class="aj-wow-offer"
                id="ajWowOffer"
                data-product-id="<?= $productId ?>"
                data-original-price="<?= esc($price) ?>"
                data-offer-price="<?= esc($onlineOfferPrice) ?>"
                data-applied="<?= $wowOfferApplied ? '1' : '0' ?>">

                <div
                    class="aj-wow-offer-header"
                    id="ajWowOfferToggle"
                    role="button"
                    tabindex="0"
                    aria-expanded="false"
                    aria-controls="ajWowOfferContent">

                    <div class="aj-wow-offer-heading">

                        <span class="aj-wow-icon">
                            <i class="bi bi-stars"></i>
                        </span>

                        <div>
                            <strong>WOW OFFER!</strong>
                            <small>20% OFF on online payment</small>
                        </div>

                    </div>

                    <div class="aj-wow-header-right">

                        <div class="aj-wow-header-price">

                            <strong id="ajWowOfferPrice">
                                ₹<?= $formatOfferPrice($onlineOfferPrice) ?>
                            </strong>

                            <del>₹<?= $formatOfferPrice($price) ?></del>

                        </div>

                        <i class="bi bi-chevron-down aj-wow-arrow"></i>

                    </div>

                </div>

                <div
                    class="aj-wow-offer-content"
                    id="ajWowOfferContent"
                    hidden>

                    <div class="aj-wow-offer-details">

                        <div class="aj-wow-discount">
                            <strong>20% OFF</strong>
                        </div>

                        <p>
                            Get an additional 20% discount when you pay online
                            using an eligible payment method.
                        </p>

                    </div>

                    <button
                        type="button"
                        class="aj-wow-apply-btn ajApplyBtn"
                        id="ajWowApplyBtn"
                        <?= $wowOfferApplied ? 'hidden' : '' ?>>

                        Apply Offer

                    </button>

                    <button
                        type="button"
                        class="aj-wow-apply-btn ajRemoveBtn"
                        id="ajWowRemoveBtn"
                        <?= $wowOfferApplied ? '' : 'hidden' ?>>

                        Remove Offer

                    </button>

                    <div
                        class="aj-wow-applied-message"
                        id="ajWowAppliedMessage"
                        <?= $wowOfferApplied ? '' : 'hidden' ?>>

                        <i class="bi bi-check-circle-fill"></i>
                        Offer selected! Choose online payment at checkout.

                    </div>

                </div>

            </div>

            <!-- AVAILABILITY -->
            <div class="aj-details-availability">

                <div>

                    <span class="aj-details-label">Availability</span>

                    <?php if ($stock > 0): ?>

                        <span class="aj-stock-available">
                            <i class="bi bi-check-circle-fill"></i>
                            In stock
                        </span>

                    <?php else: ?>

                        <span class="aj-stock-unavailable">
                            Out of stock
                        </span>

                    <?php endif; ?>

                </div>

                <div>

                    <span class="aj-details-label">Minimum order</span>
                    <strong><?= $moq ?> unit(s)</strong>

                </div>

                <?php if (!empty($product['pack_of'])): ?>

                    <div>

                        <span class="aj-details-label">Pack size</span>
                        <strong><?= esc($product['pack_of']) ?></strong>

                    </div>

                <?php endif; ?>

            </div>

            <!-- DELIVERY ADDRESS -->
            <div class="border rounded p-3 mb-3 d-flex justify-content-between align-items-center gap-2">

                <div class="small">

                    <i class="bi bi-geo-alt-fill text-danger"></i>
                    <strong>Deliver to</strong>

                    <div id="ajCartPageDeliveryAddress">
                        Select delivery address
                    </div>

                </div>

                <button
                    type="button"
                    class="btn btn-sm btn-outline-primary"
                    onclick="window.ajChooseAddress()">

                    Change

                </button>

            </div>

            <!-- CART ACTIONS -->
            <div
                class="aj-product-cart-action"
                id="ajProductCartAction"
                data-product-id="<?= $productId ?>">

                <div class="aj-product-action-buttons mb-3">

                    <button
                        type="button"
                        class="aj-add-cart"
                        id="ajProductAddCart"
                        data-product-id="<?= $productId ?>"
                        <?= $stock <= 0 ? 'disabled' : '' ?>>

                        <i class="bi bi-cart-plus"></i>
                        <span>Add to Cart</span>

                        <strong id="ajAddCartAmount">
                            ₹<?= $formatOfferPrice($price) ?>
                        </strong>

                    </button>

                    <a
                        href="<?= site_url('cart') ?>"
                        class="aj-go-to-cart"
                        id="ajProductGoToCart"
                        hidden>

                        <i class="bi bi-cart-check"></i>
                        Go to Cart

                    </a>

                    <button
                        type="button"
                        class="aj-buy-now"
                        id="ajProductBuyNow"
                        <?= $stock <= 0 ? 'disabled' : '' ?>>

                        <i class="bi bi-lightning-fill"></i>

                        <span>
                            Buy At
                            <strong id="ajBuyAmount">
                                ₹<?= $formatOfferPrice($price) ?>
                            </strong>
                        </span>

                    </button>

                </div>

            </div>

        </div>

        <!-- PRODUCT DESCRIPTION / SPECIFICATIONS -->
        <div class="col-12">

            <div
                class="aj-details-accordion"
                id="ajProductDetailsAccordion">

                <!-- PRODUCT DESCRIPTION -->
                <div class="aj-details-accordion-item">

                    <button
                        type="button"
                        class="aj-details-accordion-header"
                        id="ajDescriptionToggle"
                        aria-expanded="false"
                        aria-controls="ajDescriptionPanel">

                        <span class="aj-details-accordion-title">
                            <i class="bi bi-card-text"></i>
                            Product Description
                        </span>

                        <i class="bi bi-chevron-down aj-details-accordion-arrow"></i>

                    </button>

                    <div
                        class="aj-details-accordion-panel"
                        id="ajDescriptionPanel"
                        role="region"
                        aria-labelledby="ajDescriptionToggle"
                        hidden>

                        <div class="aj-details-section">

                            <?php if (!empty($product['description'])): ?>

                                <div class="aj-details-description">
                                    <?= nl2br(esc($product['description'])) ?>
                                </div>

                            <?php else: ?>

                                <p class="text-muted mb-0">
                                    No description available.
                                </p>

                            <?php endif; ?>

                        </div>

                        <?php if (!empty($features)): ?>

                            <div class="aj-details-section">

                                <h2>Key Features</h2>

                                <ul class="aj-details-features">

                                    <?php foreach ($features as $feature): ?>

                                        <?php
                                        if (is_array($feature)) {
                                            $feature = $feature['value']
                                                ?? $feature['label']
                                                ?? implode(': ', array_map('strval', $feature));
                                        }

                                        if (trim((string) $feature) === '') {
                                            continue;
                                        }
                                        ?>

                                        <li>
                                            <i class="bi bi-check2-circle"></i>
                                            <?= esc((string) $feature) ?>
                                        </li>

                                    <?php endforeach; ?>

                                </ul>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <!-- PRODUCT SPECIFICATIONS -->
                <div class="aj-details-accordion-item">

                    <button
                        type="button"
                        class="aj-details-accordion-header"
                        id="ajSpecificationsToggle"
                        aria-expanded="false"
                        aria-controls="ajSpecificationsPanel">

                        <span class="aj-details-accordion-title">
                            <i class="bi bi-list-check"></i>
                            Product Specifications
                        </span>

                        <i class="bi bi-chevron-down aj-details-accordion-arrow"></i>

                    </button>

                    <div
                        class="aj-details-accordion-panel"
                        id="ajSpecificationsPanel"
                        role="region"
                        aria-labelledby="ajSpecificationsToggle"
                        hidden>

                        <div class="table-responsive">

                            <table class="table aj-details-spec-table">

                                <tbody>

                                    <!-- <tr>
                                        <th>Category</th>
                                        <td><?= esc($product['category'] ?: 'Not specified') ?></td>
                                    </tr> -->

                                    <tr>
                                        <th>Brand</th>
                                        <td><?= esc($product['brand'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Sub-brand</th>
                                        <td><?= esc($product['sub_brand'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>SKU</th>
                                        <td><?= esc($product['sku'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Condition</th>
                                        <td><?= esc($product['product_condition'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Pack of</th>
                                        <td><?= esc($product['pack_of'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Minimum order quantity</th>
                                        <td><?= $moq ?></td>
                                    </tr>

                                    <tr>
                                        <th>Manufacturer</th>
                                        <td><?= esc($product['manufacturer_name'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Packer</th>
                                        <td><?= esc($product['packer_name'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Country of origin</th>
                                        <td><?= esc($product['country_of_origin'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>HSN code</th>
                                        <td><?= esc($product['hsn_code'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <tr>
                                        <th>Model number</th>
                                        <td><?= esc($product['model_number_general'] ?: 'Not specified') ?></td>
                                    </tr>

                                    <!-- <tr>
                                        <th>Package length</th>
                                        <td><?= $formatDimension($product['package_length'] ?? null) ?></td>
                                    </tr>

                                    <tr>
                                        <th>Package width</th>
                                        <td><?= $formatDimension($product['package_width'] ?? null) ?></td>
                                    </tr>

                                    <tr>
                                        <th>Package height</th>
                                        <td><?= $formatDimension($product['package_height'] ?? null) ?></td>
                                    </tr> -->

                                    <tr>
                                        <th>Shipping weight</th>
                                        <td>
                                            <?= $formatDimension($product['shipping_weight'] ?? null) ?>

                                            <?php if (($product['shipping_weight'] ?? '') !== ''): ?>
                                                kg
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                    <!-- <tr>
                                        <th>Stock</th>
                                        <td>
                                            <?= $stock > 0
                                                ? $stock . ' available'
                                                : 'Out of stock' ?>
                                        </td>
                                    </tr> -->

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

                <!-- ADDITIONAL INFORMATION -->
                <?php if (!empty($attributes)): ?>

                    <div class="aj-details-accordion-item">

                        <button
                            type="button"
                            class="aj-details-accordion-header"
                            id="ajAdditionalToggle"
                            aria-expanded="false"
                            aria-controls="ajAdditionalPanel">

                            <span class="aj-details-accordion-title">
                                <i class="bi bi-info-circle"></i>
                                Additional Information
                            </span>

                            <i class="bi bi-chevron-down aj-details-accordion-arrow"></i>

                        </button>

                        <div
                            class="aj-details-accordion-panel"
                            id="ajAdditionalPanel"
                            role="region"
                            aria-labelledby="ajAdditionalToggle"
                            hidden>

                            <div class="table-responsive">

                                <table class="table aj-details-spec-table">

                                    <tbody>

                                        <?php foreach ($attributes as $attribute): ?>

                                            <tr>

                                                <th>
                                                    <?= esc(
                                                        $attribute['label']
                                                        ?? $attribute['attribute_name']
                                                        ?? ('Attribute ' . ($attribute['attribute_id'] ?? ''))
                                                    ) ?>
                                                </th>

                                                <td>
                                                    <?= esc($attribute['attribute_value'] ?? '') ?>
                                                </td>

                                            </tr>

                                        <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <!-- =========================================
         RELATED PRODUCTS
    ========================================== -->

    <?php if (!empty($relatedProducts)): ?>

        <section class="aj-related-products mt-5">

            <div class="aj-related-products-heading">

                <div>
                    <h2>Related Products</h2>
                    <p>Explore more products you may like.</p>
                </div>

            </div>

            <div class="aj-related-products-track">
    <?php foreach ($relatedProducts as $related): ?>
        <?php
        $relatedId = (int) ($related['id'] ?? 0);
        $relatedName = $related['product_name'] ?? 'Product';
        $relatedPrice = (float) ($related['listing_price'] ?? 0);
        $relatedMrp = (float) ($related['mrp'] ?? 0);
        $relatedImage = $imageUrl($related['image_path'] ?? '');
        ?>

        <div class="aj-related-product-item">
            <div class="aj-related-product-card">

                <a href="<?= site_url('product-details/' . $relatedId) ?>"
                   class="aj-related-product-image">

                    <?php if ($relatedImage !== ''): ?>
                        <img src="<?= esc($relatedImage) ?>"
                             alt="<?= esc($relatedName) ?>"
                             loading="lazy"
                             onerror="this.style.display='none';">
                    <?php else: ?>
                        <div class="aj-related-no-image">
                            <i class="bi bi-image"></i>
                        </div>
                    <?php endif; ?>

                </a>

                <div class="aj-related-product-info">

                    <a href="<?= site_url('product-details/' . $relatedId) ?>"
                       class="aj-related-product-name">
                        <?= esc($relatedName) ?>
                    </a>

                    <div class="aj-related-product-price">
                        <strong>₹<?= number_format($relatedPrice, 2) ?></strong>

                        <?php if ($relatedMrp > $relatedPrice): ?>
                            <del>₹<?= number_format($relatedMrp, 2) ?></del>
                        <?php endif; ?>
                    </div>

                    <div class="aj-product-cart-action"
                         data-product-id="<?= $relatedId ?>">

                        <button type="button"
                                class="aj-add-cart aj-category-add-cart wowofferbtn"
                                data-product-id="<?= $relatedId ?>"
                                data-wow-offer-applied="0">
                            <span>Add</span>
                            <i class="bi bi-cart-plus"></i>
                        </button>

                    </div>

                </div>
            </div>
        </div>

    <?php endforeach; ?>
</div>

        </section>

    <?php endif; ?>

    <!-- =========================================
         CUSTOMER REVIEWS
    ========================================== -->

    <!-- <section
        class="aj-product-reviews-section mt-5"
        id="ajProductReviews">

        <div class="aj-product-reviews">

            <div class="aj-product-reviews-heading">

                <div>

                    <h2>
                        <i class="bi bi-star-half"></i>
                        Customer Reviews & Ratings
                    </h2>

                    <p>
                        Feedback from customers who purchased this product.
                    </p>

                </div>

            </div>

            
            <div class="aj-review-empty-state">

                <div class="aj-review-empty-icon">
                    <i class="bi bi-chat-square-text"></i>
                </div>

                <h5>No reviews yet</h5>

                <p>
                    Be the first to share your experience with this product.
                </p>

            </div>

        </div>

    </section> -->

    <!-- Customer Reviews Horizontal Scroll -->
<div class="aj-review-scroll-wrapper mt-3">
    <div class="aj-review-demo-notice">
                <i class="bi bi-info-circle"></i>
                Sample reviews for layout demonstration only. These are not verified customer reviews.
            </div>

            <!-- Rating Summary -->
            <div class="aj-review-summary">

                <div class="aj-review-average">
                    <strong>4.5</strong>

                    <div class="aj-review-stars">
                        ★★★★★
                    </div>

                    <small>Sample rating</small>
                </div>

                <div class="aj-review-breakdown">

                    <div class="aj-review-rating-row">
                        <span>5 ★</span>
                        <div class="aj-review-progress">
                            <span style="width:75%"></span>
                        </div>
                        <span>75%</span>
                    </div>

                    <div class="aj-review-rating-row">
                        <span>4 ★</span>
                        <div class="aj-review-progress">
                            <span style="width:15%"></span>
                        </div>
                        <span>15%</span>
                    </div>

                    <div class="aj-review-rating-row">
                        <span>3 ★</span>
                        <div class="aj-review-progress">
                            <span style="width:7%"></span>
                        </div>
                        <span>7%</span>
                    </div>

                    <div class="aj-review-rating-row">
                        <span>2 ★</span>
                        <div class="aj-review-progress">
                            <span style="width:2%"></span>
                        </div>
                        <span>2%</span>
                    </div>

                    <div class="aj-review-rating-row">
                        <span>1 ★</span>
                        <div class="aj-review-progress">
                            <span style="width:1%"></span>
                        </div>
                        <span>1%</span>
                    </div>

                </div>
            </div>

    <div class="aj-review-scroll-track">

        <div class="aj-review-card">
            <div class="aj-review-user">
                <div class="aj-review-avatar">R</div>

                <div class="aj-review-user-info">
                    <strong>Rahul S.</strong>
                    <small>Sample reviewer · Demo content</small>
                </div>
            </div>

            <div class="aj-review-stars">★★★★★</div>

            <h6>Good product quality</h6>

            <p>
                The product looks good and the overall quality
                seems impressive. Nice packaging and good value
                for money.
            </p>
        </div>

        <div class="aj-review-card">
            <div class="aj-review-user">
                <div class="aj-review-avatar">A</div>

                <div class="aj-review-user-info">
                    <strong>Arpita M.</strong>
                    <small>Sample reviewer · Demo content</small>
                </div>
            </div>

            <div class="aj-review-stars">★★★★☆</div>

            <h6>Worth considering</h6>

            <p>
                The product has a nice appearance and seems
                suitable for everyday use. Overall a good
                sample review.
            </p>
        </div>

        <div class="aj-review-card">
            <div class="aj-review-user">
                <div class="aj-review-avatar">S</div>

                <div class="aj-review-user-info">
                    <strong>Soumik D.</strong>
                    <small>Sample reviewer · Demo content</small>
                </div>
            </div>

            <div class="aj-review-stars">★★★★★</div>

            <h6>Nice experience</h6>

            <p>
                Good-looking product with an attractive price.
                Would be worth considering for a future purchase.
            </p>
        </div>

    </div>

</div>


<!-- =========================================
     RECENTLY VIEWED PRODUCTS
========================================== -->

<section
    class="aj-home-section aj-recently-viewed-section"
    id="ajRecentlyViewedSection"
    style="display:none;">

    <div class="aj-related-products-heading mb-3">
        <div>
            <h2>Recently Viewed Products</h2>
            <p>Continue exploring products you viewed recently.</p>
        </div>
    </div>

    <div
        class="aj-related-products-track"
        id="ajRecentlyViewed">
    </div>

</section>

<section class="aj-v3-section aj-home-section" id="moreproducts">

            <div class="aj-moreproducts-heading">
                <!-- <img src="<?= base_url('public/assets/images/moreproducts.webp') ?>"
                alt="More Products"
                class="aj-moreproducts-heading-img"> -->
                <h3>More Products </h3>
            </div>

            <div id="moreProductsContainer"
                class="aj-v3-product-grid">

            </div>

            <!-- Loading indicator -->
            <div id="ajMoreProductsLoader"
                class="text-center py-4"
                style="display:none;">

                <span class="spinner-border spinner-border-sm"></span>
                <span class="ms-2">Loading more products...</span>

            </div>

            <!-- End message -->
            <div id="ajMoreProductsEnd"
                class="text-center py-4 text-muted small"
                style="display:none;">

                You've viewed all available products.

            </div>

            <!-- Scroll detection target -->
            <div id="ajMoreProductsSentinel"
                style="height:20px;">
            </div>

        </section>

</div>

<!-- =========================================
     PRODUCT PAGE JAVASCRIPT
========================================== -->

<script>
(function () {
    'use strict';

    if (window.ajProductGalleryInitialized) return;
    window.ajProductGalleryInitialized = true;

    const mainImage = document.getElementById('ajDetailsMainImage');
    const modal = document.getElementById('ajImageZoomModal');
    const preview = document.getElementById('ajZoomPreviewImage');

    if (!mainImage) return;

    let zoom = 1;
    let translateX = 0;
    let translateY = 0;
    let dragging = false;
    let startX = 0;
    let startY = 0;
    let startTranslateX = 0;
    let startTranslateY = 0;

    function updatePreviewTransform() {
        if (!preview) return;

        preview.style.transform =
            `translate(${translateX}px, ${translateY}px) scale(${zoom})`;
    }

    function resetZoom() {
        zoom = 1;
        translateX = 0;
        translateY = 0;
        updatePreviewTransform();
    }

    function syncZoomPreview() {
        if (modal && preview && modal.classList.contains('open')) {
            preview.src = mainImage.currentSrc || mainImage.src;
            resetZoom();
        }
    }

    function selectThumbnail(button) {
        const imageUrl = button.getAttribute('data-image');

        if (!imageUrl) return;

        const candidate = new Image();

        candidate.onload = function () {
            mainImage.src = candidate.src;
            mainImage.style.display = 'block';

            document.querySelectorAll('.aj-details-thumbnail').forEach(function (item) {
                item.classList.toggle('active', item === button);
            });

            syncZoomPreview();
        };

        candidate.onerror = function () {
            console.error('Could not load thumbnail image:', imageUrl);
        };

        candidate.src = imageUrl;
    }

    document.addEventListener('click', function (event) {
        const button = event.target.closest('.aj-details-thumbnail');

        if (!button) return;

        event.preventDefault();
        selectThumbnail(button);
    }, true);

    function openZoom() {
        if (!modal || !preview || !mainImage.src ||
            mainImage.style.display === 'none') {
            return;
        }

        preview.src = mainImage.currentSrc || mainImage.src;

        resetZoom();

        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
        document.body.classList.add('aj-image-zoom-active');

        document.dispatchEvent(new CustomEvent('aj:image-zoom-state', {
            detail: { open: true }
        }));
    }

    function closeZoom() {
        if (!modal) return;

        modal.classList.remove('open');
        document.body.style.overflow = '';
        dragging = false;

        document.body.classList.remove('aj-image-zoom-active');

        document.dispatchEvent(new CustomEvent('aj:image-zoom-state', {
            detail: { open: false }
        }));
    }

    function changeZoom(amount) {
        zoom = Math.max(1, Math.min(5, zoom + amount));

        if (zoom === 1) {
            translateX = 0;
            translateY = 0;
        }

        updatePreviewTransform();
    }

    mainImage.addEventListener('click', openZoom);

    const openButton = document.getElementById('ajOpenImageZoom');
    const closeButton = document.getElementById('ajCloseImageZoom');
    const zoomInButton = document.getElementById('ajZoomIn');
    const zoomOutButton = document.getElementById('ajZoomOut');

    if (openButton) openButton.addEventListener('click', openZoom);
    if (closeButton) closeButton.addEventListener('click', closeZoom);

    if (zoomInButton) {
        zoomInButton.addEventListener('click', function () {
            changeZoom(0.5);
        });
    }

    if (zoomOutButton) {
        zoomOutButton.addEventListener('click', function () {
            changeZoom(-0.5);
        });
    }

    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeZoom();
        });

        modal.addEventListener('wheel', function (event) {
            if (!modal.classList.contains('open')) return;

            event.preventDefault();
            changeZoom(event.deltaY < 0 ? 0.25 : -0.25);
        }, { passive: false });
    }

    if (preview) {
        preview.addEventListener('pointerdown', function (event) {
            if (zoom <= 1) return;

            dragging = true;
            startX = event.clientX;
            startY = event.clientY;
            startTranslateX = translateX;
            startTranslateY = translateY;

            if (preview.setPointerCapture) {
                preview.setPointerCapture(event.pointerId);
            }

            event.preventDefault();
        });

        preview.addEventListener('pointermove', function (event) {
            if (!dragging) return;

            translateX = startTranslateX + event.clientX - startX;
            translateY = startTranslateY + event.clientY - startY;

            updatePreviewTransform();
        });

        ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (type) {
            preview.addEventListener(type, function () {
                dragging = false;
            });
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeZoom();
    });

})();


// PRODUCT DETAILS ACCORDION
(function () {
    'use strict';

    const accordion = document.getElementById('ajProductDetailsAccordion');

    if (!accordion || accordion.dataset.initialized === 'true') {
        return;
    }

    accordion.dataset.initialized = 'true';

    accordion.addEventListener('click', function (event) {
        const button = event.target.closest('.aj-details-accordion-header');

        if (!button || !accordion.contains(button)) return;

        const panelId = button.getAttribute('aria-controls');
        const panel = document.getElementById(panelId);

        if (!panel) return;

        const isExpanded = button.getAttribute('aria-expanded') === 'true';

        accordion.querySelectorAll('.aj-details-accordion-header').forEach(function (item) {
            item.setAttribute('aria-expanded', 'false');

            const controlledPanel = document.getElementById(
                item.getAttribute('aria-controls')
            );

            if (controlledPanel) {
                controlledPanel.hidden = true;
            }
        });

        if (!isExpanded) {
            button.setAttribute('aria-expanded', 'true');
            panel.hidden = false;
        }
    });

})();


// WOW OFFER
(function () {
    'use strict';

    const offer = document.getElementById('ajWowOffer');
    const toggle = document.getElementById('ajWowOfferToggle');
    const content = document.getElementById('ajWowOfferContent');

    const applyButton = document.getElementById('ajWowApplyBtn');
    const removeButton = document.getElementById('ajWowRemoveBtn');
    const appliedMessage = document.getElementById('ajWowAppliedMessage');

    if (!offer || !toggle || !content || !applyButton || !removeButton) {
        return;
    }

    const productId = Number(offer.dataset.productId);
    const originalPrice = Number(offer.dataset.originalPrice);
    const offerPrice = Number(offer.dataset.offerPrice);
    const wowsave = originalPrice - offerPrice;

    function updateAddCartAmount(amount) {
        if (typeof window.ajUpdateProductAddCartAmount === 'function') {
            window.ajUpdateProductAddCartAmount(amount);
        }
    }

    function setOfferApplied(applied) {
        offer.dataset.applied = applied ? '1' : '0';
        offer.dataset.offerApplied = applied ? 'true' : 'false';

        applyButton.hidden = applied;
        removeButton.hidden = !applied;
        appliedMessage.hidden = !applied;

        updateAddCartAmount(applied ? offerPrice : originalPrice);

        document.dispatchEvent(new CustomEvent('aj:wow-offer-change', {
            detail: {
                product_id: productId,
                applied: applied,
                original_price: originalPrice,
                offer_price: offerPrice
            }
        }));
    }

    function toggleOffer() {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';

        toggle.setAttribute('aria-expanded', String(!isOpen));
        content.hidden = isOpen;
        offer.classList.toggle('is-open', !isOpen);
    }

    toggle.addEventListener('click', toggleOffer);

    toggle.addEventListener('keydown', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggleOffer();
        }
    });

    applyButton.addEventListener('click', function () {
        if (!Number.isFinite(offerPrice) || offerPrice < 0) {
            console.error('Invalid WOW offer price');
            return;
        }

        setOfferApplied(true);

        const discountAmount = Number(wowsave) || 0;

        if (typeof window.showWowCelebration === 'function') {
            window.showWowCelebration(discountAmount);
        }
    });

    removeButton.addEventListener('click', function () {
        setOfferApplied(false);
    });

    setOfferApplied(offer.dataset.applied === '1');

})();


// MOBILE FLOATING CART
(function () {
    'use strict';

    function initFloatingCart() {
        const cartAction = document.getElementById('ajProductCartAction');

        if (!cartAction) return;

        const mobileQuery = window.matchMedia('(max-width: 767.98px)');

        const placeholder = document.createElement('div');

        placeholder.style.width = '100%';
        placeholder.style.height = cartAction.offsetHeight + 'px';
        placeholder.style.visibility = 'hidden';
        placeholder.style.pointerEvents = 'none';

        cartAction.parentNode.insertBefore(placeholder, cartAction);

        function updateFloatingState() {
            const rect = placeholder.getBoundingClientRect();

            const zoomOpen = document.body.classList.contains(
                'aj-image-zoom-active'
            );

            const originalCartBelow = rect.top >= window.innerHeight;

            const shouldFloat =
                mobileQuery.matches &&
                originalCartBelow &&
                !zoomOpen;

            cartAction.classList.toggle('aj-mobile-floating', shouldFloat);
        }

        window.addEventListener('scroll', updateFloatingState, {
            passive: true
        });

        window.addEventListener('resize', updateFloatingState);

        if (mobileQuery.addEventListener) {
            mobileQuery.addEventListener('change', updateFloatingState);
        }

        document.addEventListener('aj:image-zoom-state', updateFloatingState);

        updateFloatingState();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFloatingCart);
    } else {
        initFloatingCart();
    }

})();

</script>

<!-- CART PRODUCT REGISTRATION -->
<script>
(function () {
    'use strict';

    function registerCurrentProduct() {

        if (typeof window.ajCartRegisterProducts !== 'function') {
            console.error(
                'Ajobmart Cart: ajCartRegisterProducts() is not available. Check ajobmart-cart.js.'
            );
            return;
        }

        window.ajCartRegisterProducts([
            {
                id: <?= json_encode($productId) ?>,
                product_id: <?= json_encode($productId) ?>,
                product_name: <?= json_encode($productName) ?>,
                listing_price: <?= json_encode($price) ?>,
                selling_price: <?= json_encode($sellingPrice) ?>,
                mrp: <?= json_encode($mrp) ?>,
                stock_quantity: <?= json_encode($stock) ?>,
                min_order_quantity: <?= json_encode($moq) ?>,
                shipping_allowance: <?= json_encode(
                    (float) ($product['shipping_allowance'] ?? 0)
                ) ?>,
                image_path: <?= json_encode($cartImagePath) ?>
            },

            ...<?= json_encode(
                $relatedCartProducts,
                JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
            ) ?>
        ]);

        console.log(
            'Ajobmart: Product and related products registered for cart:',
            <?= json_encode($productId) ?>
        );
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', registerCurrentProduct, {
            once: true
        });
    } else {
        registerCurrentProduct();
    }

    window.AJ_CURRENT_PRODUCT = <?= json_encode([
        'id'            => $productId,
        'product_name'  => $productName,
        'listing_price' => $price,
        'mrp'           => $mrp,
        'image_path'    => $cartImagePath
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

})();


// SHARE AND COPY PRODUCT
(function () {
    'use strict';

    const shareBtn = document.getElementById('ajProductShare');
    const copyBtn = document.getElementById('ajProductCopy');

    async function ajCopyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (error) {
                console.warn('Clipboard API failed:', error);
            }
        }

        const textarea = document.createElement('textarea');

        textarea.value = text;
        textarea.setAttribute('readonly', '');

        textarea.style.position = 'fixed';
        textarea.style.left = '-9999px';
        textarea.style.top = '0';

        document.body.appendChild(textarea);

        textarea.focus();
        textarea.select();
        textarea.setSelectionRange(0, textarea.value.length);

        let success = false;

        try {
            success = document.execCommand('copy');
        } catch (error) {
            console.error('Copy fallback failed:', error);
        }

        textarea.remove();

        return success;
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', async function () {
            const shareUrl = this.dataset.shareUrl || window.location.href;
            const icon = this.querySelector('i');

            const copied = await ajCopyText(shareUrl);

            if (copied) {
                if (icon) icon.className = 'bi bi-check2';

                Swal.fire({
                    icon: 'success',
                    title: 'Link Copied!',
                    text: 'Product link copied successfully. Share it with your friends.',
                    timer: 1800,
                    showConfirmButton: false
                });

                setTimeout(function () {
                    if (icon) icon.className = 'bi bi-link-45deg';
                }, 1800);

            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Copy Failed!',
                    text: 'Please copy this link manually: ' + shareUrl
                });
            }
        });
    }

    if (shareBtn) {
        shareBtn.addEventListener('click', async function () {
            const shareUrl = this.dataset.shareUrl || window.location.href;
            const imageUrl = this.dataset.shareImage || '';

            const productName = <?= json_encode($productName) ?>;

            const shareText =
                `Check out ${productName} on Ajobmart!\n${shareUrl}`;

            try {
                if (navigator.share) {
                    let shareData = {
                        title: productName,
                        text: shareText
                    };

                    if (imageUrl && navigator.canShare) {
                        try {
                            const response = await fetch(imageUrl);

                            if (!response.ok) {
                                throw new Error('Product image loading failed');
                            }

                            const blob = await response.blob();
                            const mimeType = blob.type || 'image/jpeg';

                            const extension =
                                mimeType.includes('png') ? 'png' :
                                mimeType.includes('webp') ? 'webp' : 'jpg';

                            const imageFile = new File(
                                [blob],
                                `ajobmart-product.${extension}`,
                                { type: mimeType }
                            );

                            if (navigator.canShare({ files: [imageFile] })) {
                                shareData.files = [imageFile];
                            }

                        } catch (imageError) {
                            console.warn(
                                'Product image attachment unavailable:',
                                imageError
                            );
                        }
                    }

                    if (!shareData.files) {
                        shareData.url = shareUrl;
                    }

                    await navigator.share(shareData);

                } else {
                    const copied = await ajCopyText(shareUrl);

                    Swal.fire({
                        icon: copied ? 'success' : 'error',
                        title: copied ? 'Link Copied!' : 'Sharing Unavailable',
                        text: copied
                            ? 'Product link copied successfully.'
                            : 'Unable to copy the product link.'
                    });
                }

            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Product sharing failed:', error);

                    Swal.fire({
                        icon: 'error',
                        title: 'Sharing Failed!',
                        text: 'Please try again.'
                    });
                }
            }
        });
    }

})();
</script>
