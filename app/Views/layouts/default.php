<?php
$isCustomerLoggedIn = session()->get('ajobmart_customer_logged_in');
$customerName = session()->get('ajobmart_customer_name') ?? 'Customer';

// Use a default image when the customer has no uploaded profile image.
$customerImage = session()->get('ajobmart_customer_image')
    ?: base_url('assets/images/default-user.png');
?>

<?php
// Coupon / cashback balance
$couponAmount = 0;

if ($isCustomerLoggedIn) {
    // Replace this with the actual database balance when available.
    $couponAmount = (float) (session()->get('ajobmart_customer_coupon_amount') ?? 0);
}
?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d6efd">
    <link rel="manifest" href="/manifest.webmanifest">

<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' })
        .catch(function (error) {
            console.error('AjobMart SW registration error:', error);
        });
}
</script>

    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
        <!-- Open Graph / Facebook / WhatsApp -->
        <?php
    $shareTitle = $og_title ?? 'Ajobmart';
    $shareDescription = $og_description ?? 'Shop online at Ajobmart.';
    $shareImage = $og_image ?? base_url('public/assets/favicon/android-chrome-512x512.png');
    $shareUrl = $og_url ?? current_url();
    ?>

    <!-- Open Graph -->
    <meta property="og:type" content="product">
    <meta property="og:site_name" content="Ajobmart">

    <meta property="og:title" content="<?= esc($shareTitle, 'attr') ?>">
    <meta property="og:description" content="<?= esc($shareDescription, 'attr') ?>">
    
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="1200">
    <meta property="og:image:type" content="image/webp">

    <meta property="og:image" content="<?= esc($shareImage, 'attr') ?>">
    <meta property="og:image:secure_url" content="<?= esc($shareImage, 'attr') ?>">
    <meta property="og:image:alt" content="<?= esc($shareTitle, 'attr') ?>">

    <meta property="og:url" content="<?= esc($shareUrl, 'attr') ?>">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= esc($shareTitle, 'attr') ?>">
    <meta name="twitter:description" content="<?= esc($shareDescription, 'attr') ?>">
    <meta name="twitter:image" content="<?= esc($shareImage, 'attr') ?>">

    <title>
        <?= esc($title ?? 'Ajobmart') ?>
    </title>

    <link rel="icon" type="image/png"
      href="<?= base_url('public/assets/favicon/android-chrome-512x512.png') . '?v=2'; ?>">

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Bootstrap Icons -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet"
    >

    <link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">

    <!-- Ajobmart CSS -->
    <link
        rel="stylesheet"
        href="<?= base_url('public/assets/css/ajobmart.css') ?>"
    >
    <link
        rel="stylesheet"
        href="<?= base_url('public/assets/css/ajobmarthome.css') ?>"
    >
    <link
        rel="stylesheet"
        href="<?= base_url('public/assets/css/style.css') ?>"
    >

    <link
        rel="stylesheet"
        href="<?= base_url('public/assets/css/deliverystyle.css') ?>"
    >

    <link
        rel="stylesheet"
        href="<?= base_url('public/assets/css/productdetails.css') ?>"
    >

    <link rel="stylesheet" href="<?= base_url('public/assets/css/header.css') ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/css/deliverybar.css') ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/css/searchheader.css') ?>">
<link rel="stylesheet" href="<?= base_url('public/assets/css/category_nav.css') ?>">

    <link rel="stylesheet" href="<?= base_url('public/assets/css/header-background.css') ?>">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/recentlyview.css') ?>">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/trendingview.css') ?>">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/topoffer.css') ?>">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/logo.css') ?>">
    <link rel="stylesheet" href="<?= base_url('public/assets/css/logoicons.css') ?>">
    <link rel="stylesheet"
      href="<?= base_url('public/assets/css/aj-static-pages.css') ?>">


    <style>
    .aj-delivery-animation {
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .aj-delivery-gif {
        width: 110px;
        height: 75px;
        object-fit: contain;
        display: block;
    }

    /* Celebration background for the top header */
    .aj-header-top {
        background: url('<?= base_url('public/assets/images/header-bg-dark.gif') ?>') center / cover no-repeat !important;
    }

    .aj-header-top > *,
    .aj-header-top > * > * {
        background: transparent !important;
    }

    .aj-header-top,
    .aj-header-top > * > span,
    .aj-header-top > * > a,
    .aj-header-top > * > a > i {
        color: #fff !important;
    }

    /* Same celebration background for the sticky header */
.aj-sticky-header {
    background: url('<?= base_url('public/assets/images/header-bg-dark.gif') ?>') center / cover no-repeat !important;
}

.aj-sticky-header > *,
.aj-sticky-header > * > * {
    background: transparent !important;
}

/* Keep the search box white so typed text is readable */
/* .aj-sticky-header input,
.aj-sticky-header .input-group {
    background: #fff !important;
    color: #111 !important;
} */

/* White category names and icons */
.aj-sticky-header > :last-child a,
.aj-sticky-header > :last-child span,
.aj-sticky-header > :last-child i {
    color: #fff !important;
}
</style>
</head>

<body>

<?php if (trim(uri_string(), '/') === ''): // home page only ?>
        <?= view('partials/popup_banner', [
            'popup' => (new \App\Models\PopupBannerModel())->getPopup(),
        ]) ?>
    <?php endif; ?>


    <div class="aj-site-layout">

        <!-- TOP HEADER: Scrolls normally -->
        <div class="aj-header-top">

            <?= view('layouts/header', [
                'isCustomerLoggedIn' => $isCustomerLoggedIn,
                'customerName'       => $customerName,
                'customerImage'      => $customerImage,
                'couponAmount'       => $couponAmount,
            ]) ?>

            <?= view('layouts/deliverybar') ?>

            <!-- Animated Ajobmart Delivery Biker -->
            <div class="aj-delivery-animation" aria-hidden="true">
                <img
                    src="<?= base_url('public/assets/images/ajobmartdelivery_new_logo.gif') ?>"
                    alt=""
                    class="aj-delivery-gif"
                >
            </div>
        </div>


        <!-- STICKY HEADER: Remains at top while scrolling -->
        <div class="aj-sticky-header" id="ajStickyHeader">

            <?= view('layouts/searchheader') ?>

            <?= view('layouts/category_navigation') ?>

        </div>


        <!-- PAGE CONTENT: Scrolls underneath the sticky header -->
        <main class="aj-page-content" id="ajPageContent">

            <?= $content ?>

        </main>

    </div>
    <?= view('layouts/modals') ?>

    <?= view('layouts/footer') ?>


<?= view('layouts/mobile_bottom_nav', [
    'isCustomerLoggedIn' => $isCustomerLoggedIn,
    'customerName'       => $customerName,
    'customerImage'      => $customerImage,
    'couponAmount'       => $couponAmount,
]) ?>


<div id="ajobmart-splash">
    <div class="splash-content">
        <!-- <img
            src="<?= base_url('public/assets/favicon/android-chrome-512x512.png') ?>"
            alt="Ajobmart Logo"
            class="splash-logo"
        > -->
        <!-- <h1>Ajobmart</h1>
        <p>Your shopping destination</p> -->

        <div class="splash-loader"></div>
    </div>
</div>

<?php if (session('ajobmart_customer_logged_in')): ?>
<div id="push-banner" style="display:none;padding:10px 14px;background:#f3f0ff;border-bottom:1px solid #ddd;text-align:center;font-size:14px;">
  Get order updates and offers on this device.
  <button id="push-enable-btn" type="button"
          style="margin-left:8px;padding:8px 16px;min-height:40px;border:0;border-radius:8px;background:#5b10f1;color:#fff;font-size:14px;">
    Enable notifications
  </button>
  <button id="push-later-btn" type="button"
          style="margin-left:4px;padding:8px 12px;min-height:40px;border:0;background:none;color:#555;font-size:14px;">
    Not now
  </button>
</div>
<?php endif; ?>




<script>
(function () {
    var top = document.querySelector('.aj-header-top');
    var sticky = document.getElementById('ajStickyHeader');
    if (!top || !sticky) return;

    // The GIF's own size
    var IMG_W = 1050, IMG_H = 350;

    function place(el, size, position) {
        el.style.setProperty('background-size', size, 'important');
        el.style.setProperty('background-position', position, 'important');
    }

    // Stretch one picture over both sections, then show each its own part
    function align() {
        var width = top.offsetWidth;
        var topHeight = top.offsetHeight;
        var height = topHeight + sticky.offsetHeight;
        var scale = Math.max(width / IMG_W, height / IMG_H);
        var w = IMG_W * scale, h = IMG_H * scale;
        var x = (width - w) / 2, y = (height - h) / 2;
        var size = w + 'px ' + h + 'px';

        place(top, size, x + 'px ' + y + 'px');
        place(sticky, size, x + 'px ' + (y - topHeight) + 'px');
    }

    window.addEventListener('load', align);
    window.addEventListener('resize', align);

    // Realign if the header's height changes, for example when the delivery bar loads
    if (window.ResizeObserver) {
        var observer = new ResizeObserver(align);
        observer.observe(top);
        observer.observe(sticky);
    }

    align();
})();
</script>
<script>
const site_url = <?= json_encode(rtrim(site_url(), '/') . '/') ?>;


window.AJ_CART_CONFIG = {
    loggedIn: <?= session()->get('ajobmart_customer_logged_in') ? 'true' : 'false' ?>,

    siteUrl: <?= json_encode(rtrim(site_url(), '/') . '/') ?>,

    fetchUrl: <?= json_encode(site_url('cart/fetch')) ?>,
    addUrl: <?= json_encode(site_url('cart/add')) ?>,
    updateUrl: <?= json_encode(site_url('cart/update')) ?>,
    removeUrl: <?= json_encode(site_url('cart/remove')) ?>,
    checkoutUrl: <?= json_encode(site_url('checkout')) ?>,
    cashbackBalanceUrl: <?= json_encode(site_url('cart/cashback-balance')) ?>,

    shippingCustomerAddressUrl:
        <?= json_encode(site_url('shipping/customer-address')) ?>,

    shippingCustomerAddressesUrl:
    <?= json_encode(site_url('shipping/customer-addresses')) ?>,

    shippingEstimateUrl:
        <?= json_encode(site_url('shipping/estimate')) ?>,

    shippingSaveAddressUrl:
        <?= json_encode(site_url('shipping/save-address')) ?>,

    shippingSaveDetectedAddressUrl : <?= json_encode(site_url('customer/shipping/save-detected-address')) ?>,
    
    wowOfferUrl: <?= json_encode(site_url('cart/update-wow-offer')) ?>,
    // cartUrl: '<?= site_url("cart") ?>',

    googleMapsApiKey:
    <?= json_encode(env('GOOGLE_MAPS_BROWSER_KEY') ?: '') ?>,

    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>,
    csrfHeader: 'X-CSRF-TOKEN'
};
</script>

<script>
window.AJOBMART_CONFIG = <?= json_encode([
    'csrfName' => csrf_token(),
    'csrfHash' => csrf_hash(),

    'urls' => [
        // Existing password login
        'login' => site_url('auth/login'),

        // Unified authentication
        'checkCustomer' => site_url('auth/check-customer'),

        'sendLoginOtp' => site_url('auth/send-login-otp'),
        'verifyLoginOtp' => site_url('auth/verify-login-otp'),

        'sendUnifiedRegistrationOtp' => site_url('auth/send-registration-otp'),
        'verifyUnifiedRegistrationOtp' => site_url('auth/verify-registration-otp'),
        'completeUnifiedRegistration' => site_url('auth/complete-registration'),

        // Existing forgot password
        'sendForgotPasswordOtp' => site_url('auth/sendForgotPasswordOtp'),
        'verifyForgotPasswordOtp' => site_url('auth/verifyForgotPasswordOtp'),
        'resetPassword' => site_url('auth/resetPassword'),

        // Existing guest cart synchronization
        'syncGuestCart' => site_url('cart/sync-guest'),

        // Existing navigation
        'home' => site_url('/'),
        'checkout' => site_url('checkout'),

        // Legacy registration endpoints (temporarily retained)
        'sendRegistrationOtp' => site_url('auth/sendRegistrationOtp'),
        'verifyRegistrationOtp' => site_url('auth/verifyRegistrationOtp'),
        'register' => site_url('auth/register'),
    ]
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>



<script>
window.AJ_SEARCH_CONFIG = {
    searchUrl: <?= json_encode(site_url('home-products/search')) ?>,
    searchPageUrl: <?= json_encode(site_url('search')) ?>,
    imageBaseUrl: <?= json_encode(site_url('shared-images/')) ?>,
    productDetailsUrl: <?= json_encode(site_url('product-details/')) ?>,
    fallbackImageUrl: <?= json_encode(base_url('public/assets/images/default-user.png')) ?>
};

console.log('Ajobmart search config:', window.AJ_SEARCH_CONFIG);
</script>


<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js"></script>


<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<script src="<?= base_url('public/assets/js/ajobmart-cart.js') ?>"></script>
<script src="<?= base_url('public/assets/js/ajobmart.js') ?>"></script>
<script src="<?= base_url('public/assets/js/aj-shipping.js') ?>"></script>
<script src="<?= base_url('public/assets/js/mobilenav.js') ?>"></script>
<script src="<?= base_url('public/assets/js/aj-google-maps.js') ?>"></script>
<script src="<?= base_url('public/assets/js/headerbackground.js') ?>"></script>

<script src="<?= base_url('public/assets/js/ajobmart-common.js') ?>"></script>
<script src="<?= base_url('public/assets/js/aj-product-search.js') ?>?v=1"></script>
<script>window.VAPID_PUBLIC_KEY = '<?= esc(env('vapid.publicKey')) ?>';</script>


<?php
$isWishlistCustomerLoggedIn = (bool) session()->get(
    'ajobmart_customer_logged_in'
);
?>

<script>
window.AJ_WISHLIST_CONFIG = {
    loggedIn: <?= $isWishlistCustomerLoggedIn ? 'true' : 'false' ?>,

    fetchUrl: <?= json_encode(site_url('wishlist/fetch')) ?>,
    toggleUrl: <?= json_encode(site_url('wishlist/toggle')) ?>,
    removeUrl: <?= json_encode(site_url('wishlist/remove')) ?>,

    homeUrl: <?= json_encode(site_url('/')) ?>,

    productUrlBase: <?= json_encode(site_url('product-details/')) ?>,

    csrfName: <?= json_encode(csrf_token()) ?>,
    csrfHash: <?= json_encode(csrf_hash()) ?>,

    defaultImage: <?= json_encode(base_url('assets/images/default-product.png')) ?>,

    sharedImageBase: <?= json_encode(site_url('shared-images/')) ?>,

    guestProductsUrl: <?= json_encode(site_url('wishlist/guest-products')) ?>
};
</script>

<script src="<?= base_url('public/assets/js/ajobmart-wishlist.js') ?>"></script>

 

<script>
window.AJ_PUSH = {
    base: '/',
    subscribeUrl: <?= json_encode(site_url('api/push/subscribe')) ?>
};
</script>

<script src="<?= base_url('public/assets/js/push.js') ?>"></script>





</body>

</html>