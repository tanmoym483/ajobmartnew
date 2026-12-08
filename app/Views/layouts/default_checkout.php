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

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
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



    <style>
    
#ajOnlinePaymentOptions label {
    transition: border-color .2s, background-color .2s;
    border-color: #dee2e6 !important;
}

#ajOnlinePaymentOptions label:has(input:checked) {
    border-color: #0d6efd !important;
    background-color: #f0f6ff;
}

#ajOnlinePaymentOptions img {
    flex-shrink: 0;
    border-radius: 6px;
}



/* ==========================================
   AJOBMART - ANIMATED CHECKOUT BACKGROUND
========================================== */

body {
    background: linear-gradient(
        -45deg,
        #eef4ff,
        #f8f3ff,
        #eafaf7,
        #fff5eb
    );
    background-size: 400% 400%;
    animation: ajCheckoutBackground 16s ease infinite;
    color: #212529;
}

@keyframes ajCheckoutBackground {
    0%   { background-position: 0% 50%; }
    50%  { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* Checkout cards */
.container.py-4 .card {
    background: rgba(255, 255, 255, 0.94);
    border: 1px solid rgba(255, 255, 255, 0.9);
    border-radius: 16px;
    box-shadow: 0 8px 28px rgba(40, 55, 90, 0.08);
    overflow: hidden;
    transition:
        transform 0.3s ease,
        box-shadow 0.3s ease,
        border-color 0.3s ease;
    animation: ajCardAppear 0.65s ease both;
}

/* Gentle hover effect */
@media (hover: hover) {
    .container.py-4 .card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 34px rgba(40, 55, 90, 0.13);
        border-color: rgba(99, 102, 241, 0.22);
    }
}

@keyframes ajCardAppear {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Card headings */
.container.py-4 .card-header {
    background: linear-gradient(110deg, #ffffff, #f5f7ff);
    color: #26344a;
    border-bottom: 1px solid #edf0f5;
    padding: 16px 18px;
}

/* Card content */
.container.py-4 .card-body {
    padding: 18px;
}

/* Animated gateway selection cards */
#ajOnlinePaymentOptions label,
#ajPaymentMethodCard label[for="ajPaymentCod"] {
    background: #ffffff;
    border: 1px solid #e1e7f0 !important;
    border-radius: 12px;
    transition:
        background 0.25s ease,
        border-color 0.25s ease,
        transform 0.25s ease,
        box-shadow 0.25s ease;
}

#ajOnlinePaymentOptions label:hover,
#ajPaymentMethodCard label[for="ajPaymentCod"]:hover {
    background: #f7f9ff;
    border-color: #a5b4fc !important;
    transform: translateX(3px);
}

#ajOnlinePaymentOptions label:has(input:checked) {
    background: linear-gradient(110deg, #eef4ff, #f8f5ff);
    border-color: #6366f1 !important;
    box-shadow: 0 4px 14px rgba(99, 102, 241, 0.12);
}

/* Gateway logos */
#ajOnlinePaymentOptions img {
    flex-shrink: 0;
    border-radius: 8px;
    background: #fff;
    padding: 3px;
}

/* Product image thumbnails */
.container.py-4 .card-body img {
    background: #fff;
}

/* Order summary emphasis */
.container.py-4 .card-body hr {
    border-color: #e7eaf0;
    opacity: 1;
}

/* Checkout button */
#ajCheckoutForm button[type="submit"] {
    min-height: 48px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    background: linear-gradient(100deg, #2563eb, #6d5ce8);
    box-shadow: 0 5px 14px rgba(59, 91, 219, 0.2);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

#ajCheckoutForm button[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(59, 91, 219, 0.28);
}

/* Mobile layout */
@media (max-width: 576px) {
    .container.py-4 {
        padding-top: 16px !important;
    }

    .container.py-4 .card {
        border-radius: 13px;
    }

    .container.py-4 .card-body {
        padding: 14px;
    }
}

/* Accessibility: respect reduced-motion preferences */
@media (prefers-reduced-motion: reduce) {
    body,
    .container.py-4 .card {
        animation: none !important;
    }

    .container.py-4 .card,
    #ajOnlinePaymentOptions label,
    #ajPaymentMethodCard label[for="ajPaymentCod"],
    #ajCheckoutForm button[type="submit"] {
        transition: none !important;
    }
}



</style>

    <!-- <style>

        #ajobmart-splash {
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: #ffffff;
    display: flex;
    justify-content: center;
    align-items: center;
    transition: opacity 0.4s ease, visibility 0.4s ease;
}

#ajobmart-splash.hide {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}

.splash-content {
    text-align: center;
    animation: splashAppear 0.7s ease;
}

.splash-logo {
    width: 110px;
    height: 110px;
    object-fit: contain;
    border-radius: 20px;
}

.splash-content h1 {
    margin: 15px 0 5px;
    font-size: 32px;
    font-weight: 800;
    color: #ed6b23;
}

.splash-content p {
    color: #666;
    font-size: 14px;
}

.splash-loader {
    width: 35px;
    height: 35px;
    margin: 22px auto 0;
    border: 4px solid #f3d9ca;
    border-top-color: #ed6b23;
    border-radius: 50%;
    animation: splashSpin 0.8s linear infinite;
}

@keyframes splashSpin {
    to { transform: rotate(360deg); }
}

@keyframes splashAppear {
    from {
        opacity: 0;
        transform: scale(0.92);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}
    </style> -->
</head>

<body>





<div>
<?= $content ?>
</div>


<?= view('layouts/modals') ?>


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





<script>

const bannerSwiper = new Swiper('.aj-home-banner-swiper', {

    slidesPerView: 1,
    slidesPerGroup: 1,

    spaceBetween: 10,

    loop: true,

    autoplay: {
        delay: 4000,
        disableOnInteraction: false
    },

    pagination: {
        el: '.aj-home-banner-swiper .swiper-pagination',
        clickable: true
    },

    breakpoints: {

        576: {
            slidesPerView: 2,
            slidesPerGroup: 2,
            spaceBetween: 12
        },

        992: {
            slidesPerView: 3,
            slidesPerGroup: 3,
            spaceBetween: 15
        }

    }

});

$(document).on('click', '#ajLoginRegisterBtn', function (e) {

    e.preventDefault();

    // Close profile modal first
    const profileModalElement =
        document.getElementById('profileModal');

    if (profileModalElement) {

        const profileModal =
            bootstrap.Modal.getInstance(profileModalElement);

        if (profileModal) {
            profileModal.hide();
        }
    }

    // Wait for profile modal to close
    setTimeout(function () {

        showLoginPopup();

    }, 700);

});


/* =========================================================
   LOGIN POPUP
========================================================= */


function showLoginPopup() {
    Swal.fire({
        title: 'Welcome to Ajobmart',

        html: `
            <div class="aj-login-scroll">
                <div class="aj-login-form">

                    <div class="aj-login-icon">
                        <i class="bi bi-person-circle"></i>
                    </div>

                    <p class="aj-login-subtitle">
                        Login to your Ajobmart account
                    </p>

                    <div class="aj-login-input-group">
                        <i class="bi bi-person"></i>
                        <input
                            type="text"
                            id="ajLoginUser"
                            class="aj-login-input"
                            placeholder="User ID / Email / Mobile"
                            autocomplete="username"
                        >
                    </div>

                    <div class="aj-login-input-group">
                        <i class="bi bi-lock"></i>
                        <input
                            type="password"
                            id="ajLoginPassword"
                            class="aj-login-input"
                            placeholder="Enter password"
                            autocomplete="current-password"
                        >

                        <button
                            type="button"
                            class="aj-password-toggle"
                            id="ajTogglePassword"
                            aria-label="Show password"
                        >
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <div class="aj-login-forgot">
                        <a
                            href="javascript:void(0);"
                            id="ajForgotPassword"
                        >
                            Forgot Password?
                        </a>
                    </div>
                </div>
            </div>
        `,

        showCloseButton: true,
        closeButtonHtml: '<i class="bi bi-x-lg"></i>',
        closeButtonAriaLabel: 'Close login',

        confirmButtonText:
            '<i class="bi bi-box-arrow-in-right"></i> Login',

        showCancelButton: false,
        focusConfirm: false,
        allowOutsideClick: () => !Swal.isLoading(),
        allowEscapeKey: true,
        showLoaderOnConfirm: true,

        showClass: {
            popup: 'aj-login-slide-in'
        },

        customClass: {
            popup: 'aj-login-swal',
            closeButton: 'aj-login-close',
            confirmButton: 'aj-login-confirm'
        },

        preConfirm: function () {
            const user = $('#ajLoginUser').val().trim();
            const password = $('#ajLoginPassword').val();

            if (!user) {
                Swal.showValidationMessage(
                    'Please enter your User ID, Email or Mobile number'
                );
                return false;
            }

            if (!password) {
                Swal.showValidationMessage(
                    'Please enter your password'
                );
                return false;
            }

            const postData = {
                user: user,
                password: password
            };

            // Include a CSRF token if CodeIgniter CSRF protection is enabled.
            postData['<?= csrf_token() ?>'] = '<?= csrf_hash() ?>';

            return $.ajax({
                url: '<?= site_url('auth/login') ?>',
                type: 'POST',
                dataType: 'json',
                data: postData,

                // Needed if frontend and backend use separate origins.
                xhrFields: {
                    withCredentials: true
                }

            }).then(function (response) {
                if (!response.status) {
                    Swal.showValidationMessage(
                        response.message || 'Customer login failed.'
                    );
                    return false;
                }

                return response;

            }).catch(function (xhr) {
                let message = 'Unable to login. Please try again.';

                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                } else if (xhr.status === 403) {
                    message = 'Request rejected. Refresh the page and try again.';
                }

                Swal.showValidationMessage(message);
                return false;
            });
        },

        didOpen: function () {
            const actions = Swal.getActions();

            if (actions) {
                const registerLink = document.createElement('a');

                registerLink.href = 'javascript:void(0);';
                registerLink.id = 'ajCreateAccountLink';
                registerLink.className = 'aj-create-account-link';
                registerLink.innerHTML =
                    'New to Ajobmart? <strong>Create Account</strong>';

                actions.appendChild(registerLink);
            }

            // Show/hide password.
            const togglePassword = document.getElementById('ajTogglePassword');
            const passwordInput = document.getElementById('ajLoginPassword');

            if (togglePassword && passwordInput) {

                togglePassword.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();

                    const showing = passwordInput.type === 'text';

                    passwordInput.type = showing ? 'password' : 'text';

                    const icon = this.querySelector('i');

                    if (icon) {
                        icon.classList.toggle('bi-eye', showing);
                        icon.classList.toggle('bi-eye-slash', !showing);
                    }

                    this.setAttribute(
                        'aria-label',
                        showing ? 'Show password' : 'Hide password'
                    );
                });
            }

            // Connect to your existing registration popup, if defined.
            $('#ajCreateAccountLink').on('click', function () {
                Swal.close();

                if (typeof window.showRegisterPopup === 'function') {
                    window.showRegisterPopup();
                }
            });

            // Connect this to your existing forgot-password flow if available.
            $('#ajForgotPassword').on('click', function () {
                if (typeof window.showForgotPasswordPopup === 'function') {
                    Swal.close();
                    window.showForgotPasswordPopup();
                } else {
                    Swal.showValidationMessage(
                        'Forgot password setup is not connected yet.'
                    );
                }
            });
        }

    
    }).then(function (result) {

        if (result.isConfirmed && result.value && result.value.status) {

            const buyNowUrl = window.ajLoginReturnUrl ||
            sessionStorage.getItem('ajBuyNowReturnUrl');

        // Normal login: preserve existing redirect
        if (window.ajLoginReturnToCart !== true && !buyNowUrl) {
            window.location.href =
                result.value.redirect || '<?= site_url('/') ?>';
            return;
        }

        // Guest checkout login: synchronize cart first
        ajSyncGuestCartAfterLogin()
            .then(function () {

                window.ajLoginReturnToCart = false;
                window.ajLoginReturnUrl = null;
                sessionStorage.removeItem('ajBuyNowReturnUrl');

                window.location.href = buyNowUrl || '<?= site_url('checkout') ?>';

            })
            .catch(function (error) {
                console.error('Guest cart synchronization:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Cart Sync Failed',
                    text: error.message || 'Unable to save your cart. Please try again.'
                });
            });
        }
    });

}


window.showForgotPasswordPopup = function () {

    const csrfName = '<?= csrf_token() ?>';
    const csrfHash = '<?= csrf_hash() ?>';

    function sendRequest(url, data) {
        data[csrfName] = csrfHash;

        return $.ajax({
            url: url,
            type: 'POST',
            dataType: 'json',
            data: data,
            xhrFields: {
                withCredentials: true
            }
        });
    }

    // STEP 1: Enter registered email
    Swal.fire({
        title: 'Forgot Password?',
        html: `
            <p>Enter your registered email address.</p>
            <input
                type="email"
                id="ajForgotEmail"
                class="swal2-input"
                placeholder="Enter your email"
                autocomplete="email"
            >
        `,
        confirmButtonText: 'Send OTP',
        showCancelButton: true,
        focusConfirm: false,

        preConfirm: function () {
            const email = $('#ajForgotEmail').val().trim();

            if (!email) {
                Swal.showValidationMessage('Please enter your email.');
                return false;
            }

            return sendRequest(
                '<?= site_url('auth/sendForgotPasswordOtp') ?>',
                { email: email }
            ).then(function (response) {
                if (!response.status) {
                    Swal.showValidationMessage(
                        response.message || 'Unable to send OTP.'
                    );
                    return false;
                }

                return { email: email };
            }).catch(function (xhr) {
                Swal.showValidationMessage(
                    xhr.responseJSON?.message ||
                    'Unable to send OTP. Please try again.'
                );
                return false;
            });
        }
    }).then(function (result) {

        if (!result.isConfirmed || !result.value) {
            return;
        }

        const email = result.value.email;

        // STEP 2: Verify OTP
        Swal.fire({
            title: 'Verify OTP',
            html: `
                <p>Enter the 6-digit OTP sent to your email.</p>
                <input
                    type="text"
                    id="ajForgotOtp"
                    class="swal2-input"
                    placeholder="Enter 6-digit OTP"
                    maxlength="6"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                >
                <p class="text-muted small">
                    OTP expires after 10 minutes.
                </p>
            `,
            confirmButtonText: 'Verify OTP',
            showCancelButton: true,
            focusConfirm: false,

            preConfirm: function () {
                const otp = $('#ajForgotOtp').val().trim();

                if (!/^[0-9]{6}$/.test(otp)) {
                    Swal.showValidationMessage(
                        'Please enter a valid 6-digit OTP.'
                    );
                    return false;
                }

                return sendRequest(
                    '<?= site_url('auth/verifyForgotPasswordOtp') ?>',
                    {
                        email: email,
                        otp: otp
                    }
                ).then(function (response) {
                    if (!response.status) {
                        Swal.showValidationMessage(
                            response.message || 'Invalid OTP.'
                        );
                        return false;
                    }

                    return true;
                }).catch(function (xhr) {
                    Swal.showValidationMessage(
                        xhr.responseJSON?.message ||
                        'OTP verification failed.'
                    );
                    return false;
                });
            }
        }).then(function (otpResult) {

            if (!otpResult.isConfirmed || !otpResult.value) {
                return;
            }

            // STEP 3: Set new password
            Swal.fire({
                title: 'Create New Password',
                html: `
                    <input
                        type="password"
                        id="ajNewPassword"
                        class="swal2-input"
                        placeholder="New password"
                        autocomplete="new-password"
                    >

                    <input
                        type="password"
                        id="ajConfirmNewPassword"
                        class="swal2-input"
                        placeholder="Confirm new password"
                        autocomplete="new-password"
                    >

                    <div class="text-start small text-muted mt-2">
                        Password must contain at least 6 characters.
                    </div>
                `,
                confirmButtonText: 'Reset Password',
                showCancelButton: false,
                allowOutsideClick: false,
                focusConfirm: false,

                preConfirm: function () {
                    const password = $('#ajNewPassword').val();
                    const confirmPassword = $(
                        '#ajConfirmNewPassword'
                    ).val();

                    if (!password || password.length < 6) {
                        Swal.showValidationMessage(
                            'Password must contain at least 6 characters.'
                        );
                        return false;
                    }

                    if (password !== confirmPassword) {
                        Swal.showValidationMessage(
                            'Passwords do not match.'
                        );
                        return false;
                    }

                    return sendRequest(
                        '<?= site_url('auth/resetPassword') ?>',
                        {
                            password: password,
                            confirm_password: confirmPassword
                        }
                    ).then(function (response) {
                        if (!response.status) {
                            Swal.showValidationMessage(
                                response.message ||
                                'Unable to reset password.'
                            );
                            return false;
                        }

                        return response;
                    }).catch(function (xhr) {
                        Swal.showValidationMessage(
                            xhr.responseJSON?.message ||
                            'Unable to reset password.'
                        );
                        return false;
                    });
                }
            }).then(function (resetResult) {

                if (resetResult.isConfirmed && resetResult.value?.status) {

                    Swal.fire({
                        icon: 'success',
                        title: 'Password Changed!',
                        text: 'Your password has been reset successfully.',
                        confirmButtonText: 'Login Now'
                    }).then(function () {
                        showLoginPopup();
                    });
                }
            });
        });
    });
};


window.ajSyncGuestCartAfterLogin = function () {

    const guestCartKey = 'ajobmart_guest_cart_v1';

    let guestItems = [];

    try {
        guestItems = JSON.parse(
            localStorage.getItem(guestCartKey) || '[]'
        );
    } catch (error) {
        return Promise.reject(
            new Error('Unable to read your guest cart.')
        );
    }

    // No guest products: nothing to synchronize
    if (!Array.isArray(guestItems) || guestItems.length === 0) {
        return Promise.resolve(true);
    }

    console.log('Guest Cart Data:', guestItems);
console.log('Guest Cart JSON:', JSON.stringify(guestItems, null, 2));
    return $.ajax({
        url: '<?= site_url('cart/sync-guest') ?>',
        type: 'POST',
        dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify({
            items: guestItems
        })
    }).then(function (response) {

        if (!response.status) {
            throw new Error(
                response.message || 'Cart synchronization failed.'
            );
        }

        // Remove guest cart only after server confirms success
        localStorage.removeItem(guestCartKey);

        return true;
    });
};




/* =========================================
   CREATE ACCOUNT LINK
========================================= */

$(document).on(
    'click',
    '#ajCreateAccountLink',
    function (e) {

        e.preventDefault();

        Swal.close();

        setTimeout(function () {

            showRegisterPopup();

        }, 250);

    }
);


/* =========================================================
   PASSWORD SHOW / HIDE
========================================================= */

$(document).on(
    'click',
    '#ajTogglePassword',
    function () {

        const input =
            $('#ajLoginPassword');

        const icon =
            $(this).find('i');


        if (
            input.attr('type') ===
            'password'
        ) {

            input.attr(
                'type',
                'text'
            );

            icon
                .removeClass('bi-eye')
                .addClass('bi-eye-slash');

        } else {

            input.attr(
                'type',
                'password'
            );

            icon
                .removeClass('bi-eye-slash')
                .addClass('bi-eye');

        }

    }
);


/* =========================================================
   REGISTER POPUP
========================================================= */

function showRegisterPopup() {

    Swal.fire({

        title: 'Create Ajobmart Account',

        html: `

            <div class="aj-register-scroll">

                <!-- STEP 1 : EMAIL -->
                <div id="ajRegisterStep1">

                    <div class="aj-login-icon">
                        <i class="bi bi-envelope-check"></i>
                    </div>

                    <p class="aj-login-subtitle">
                        Enter your email address to create your account
                    </p>

                    <div class="aj-login-input-group">

                        <i class="bi bi-envelope"></i>

                        <input
                            type="email"
                            id="ajRegisterEmail"
                            class="aj-login-input"
                            placeholder="Email address"
                            autocomplete="email"
                        >

                    </div>

                    <button
                        type="button"
                        id="ajSendOtpBtn"
                        class="aj-register-action-btn"
                    >
                        <i class="bi bi-send"></i>
                        Send OTP
                    </button>

                </div>


                <!-- STEP 2 : OTP -->
                <div
                    id="ajRegisterStep2"
                    style="display:none;"
                >

                    <div class="aj-login-icon">

                        <i class="bi bi-shield-check"></i>

                    </div>

                    <p class="aj-login-subtitle">

                        We have sent a verification code to

                        <strong id="ajOtpEmailText"></strong>

                    </p>


                    <div class="aj-login-input-group">

                        <i class="bi bi-key"></i>

                        <input
                            type="text"
                            id="ajRegisterOtp"
                            class="aj-login-input"
                            placeholder="Enter 6-digit OTP"
                            maxlength="6"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                        >

                    </div>


                    <button
                        type="button"
                        id="ajVerifyOtpBtn"
                        class="aj-register-action-btn"
                    >

                        <i class="bi bi-check-circle"></i>

                        Verify OTP

                    </button>


                    <div class="aj-otp-resend">

                        <span id="ajOtpTimer">
                            Didn't receive the OTP?
                        </span>

                        <a
                            href="javascript:void(0);"
                            id="ajResendOtpBtn"
                            style="display:none;"
                        >
                            Resend OTP
                        </a>

                    </div>

                </div>


                <!-- STEP 3 : ACCOUNT DETAILS -->
                <div
                    id="ajRegisterStep3"
                    style="display:none;"
                >

                    <div class="aj-login-icon">

                        <i class="bi bi-person-plus"></i>

                    </div>


                    <p class="aj-login-subtitle">

                        Email verified successfully.
                        Complete your account details.

                    </p>


                    <!-- NAME -->

                    <div class="aj-login-input-group">

                        <i class="bi bi-person"></i>

                        <input
                            type="text"
                            id="ajRegisterName"
                            class="aj-login-input"
                            placeholder="Full name"
                            autocomplete="name"
                        >

                    </div>


                    <!-- MOBILE -->

                    <div class="aj-login-input-group">

                        <i class="bi bi-phone"></i>

                        <input
                            type="tel"
                            id="ajRegisterMobile"
                            class="aj-login-input"
                            placeholder="Mobile number"
                            maxlength="10"
                            inputmode="numeric"
                            autocomplete="tel"
                        >

                    </div>


                    <!-- PASSWORD -->

                    <div class="aj-login-input-group">

                        <i class="bi bi-lock"></i>

                        <input
                            type="password"
                            id="ajRegisterPassword"
                            class="aj-login-input"
                            placeholder="Create password"
                            autocomplete="new-password"
                        >

                    </div>


                    <!-- CONFIRM PASSWORD -->

                    <div class="aj-login-input-group">

                        <i class="bi bi-lock-fill"></i>

                        <input
                            type="password"
                            id="ajRegisterConfirmPassword"
                            class="aj-login-input"
                            placeholder="Confirm password"
                            autocomplete="new-password"
                        >

                    </div>

                    <div class="aj-login-input-group">

                        <i class="bi bi-person"></i>

                        <input
                            type="tel"
                            id="ajReference"
                            class="aj-login-input"
                            placeholder="Reference No."
                            maxlength="10"
                            inputmode="numeric"
                            autocomplete="tel"
                        >

                    </div>

                </div>

            </div>

        `,


        /* =========================================
           CLOSE BUTTON
        ========================================= */

        showCloseButton: true,

        closeButtonHtml:
            '<i class="bi bi-x-lg"></i>',

        closeButtonAriaLabel:
            'Close registration',


        /* =========================================
           CONFIRM BUTTON
        ========================================= */

        showConfirmButton: false,

        showCancelButton: true,

        cancelButtonText:
            'Back to Login',

        reverseButtons: false,

        focusConfirm: false,

        allowOutsideClick: false,

        allowEscapeKey: true,


        customClass: {

            popup:
                'aj-login-swal aj-register-swal',

            closeButton:
                'aj-login-close',

            cancelButton:
                'aj-login-register'

        },


        didOpen: function () {

            startRegisterEmailStep();

        }

    }).then(function (result) {

        if (
            result.dismiss ===
            Swal.DismissReason.cancel
        ) {

            Swal.close();

            setTimeout(function () {

                showLoginPopup();

            }, 250);

        }

    });

}

function startRegisterEmailStep() {

    $('#ajRegisterStep1').show();

    $('#ajRegisterStep2').hide();

    $('#ajRegisterStep3').hide();

}


$(document).on(
    'click',
    '#ajSendOtpBtn',
    function () {

        const email =
            $('#ajRegisterEmail')
                .val()
                .trim()
                .toLowerCase();


        if (email === '') {

            Swal.showValidationMessage(
                'Please enter your email address'
            );

            return;

        }


        const emailPattern =
            /^[^\s@]+@[^\s@]+\.[^\s@]+$/;


        if (!emailPattern.test(email)) {

            Swal.showValidationMessage(
                'Please enter a valid email address'
            );

            return;

        }


        const button =
            $('#ajSendOtpBtn');


        button.prop('disabled', true);

        button.html(
            '<i class="bi bi-hourglass-split"></i> Sending...'
        );


        $.ajax({

            url: "<?= site_url('auth/sendRegistrationOtp') ?>",

            type: 'POST',

            dataType: 'json',

            data: {

                email: email,

                

            },


            success: function (response) {

                if (response.status) {

                    $('#ajRegisterStep1')
                        .hide();

                    $('#ajRegisterStep2')
                        .show();

                    $('#ajOtpEmailText')
                        .text(email);


                    startOtpTimer();


                } else {

                    Swal.showValidationMessage(
                        response.message ||
                        'Unable to send OTP'
                    );

                }

            },


            error: function () {

                Swal.showValidationMessage(
                    'Something went wrong. Please try again.'
                );

            },


            complete: function () {

                button.prop(
                    'disabled',
                    false
                );

                button.html(
                    '<i class="bi bi-send"></i> Send OTP'
                );

            }

        });

    }
);


let ajOtpCountdown = null;


function startOtpTimer() {

    let seconds = 60;


    $('#ajResendOtpBtn')
        .hide();


    $('#ajOtpTimer')
        .show()
        .text(
            'Resend OTP in ' +
            seconds +
            ' seconds'
        );


    clearInterval(
        ajOtpCountdown
    );


    ajOtpCountdown =
        setInterval(function () {

            seconds--;


            $('#ajOtpTimer')
                .text(
                    'Resend OTP in ' +
                    seconds +
                    ' seconds'
                );


            if (seconds <= 0) {

                clearInterval(
                    ajOtpCountdown
                );


                $('#ajOtpTimer')
                    .hide();


                $('#ajResendOtpBtn')
                    .show();

            }

        }, 1000);

}

$(document).on(
    'click',
    '#ajVerifyOtpBtn',
    function () {

        const email =
            $('#ajRegisterEmail')
                .val()
                .trim()
                .toLowerCase();

        const otp =
            $('#ajRegisterOtp')
                .val()
                .trim();


        if (!/^[0-9]{6}$/.test(otp)) {

            Swal.showValidationMessage(
                'Please enter the 6-digit OTP'
            );

            return;

        }


        const button =
            $('#ajVerifyOtpBtn');


        button.prop(
            'disabled',
            true
        );


        button.html(
            '<i class="bi bi-hourglass-split"></i> Verifying...'
        );


        $.ajax({

            url:
                '<?= site_url('auth/verifyRegistrationOtp') ?>',

            type: 'POST',

            dataType: 'json',


            data: {

                email: email,

                otp: otp,

                

            },


            success: function (response) {

                if (response.status) {

                    clearInterval(
                        ajOtpCountdown
                    );


                    $('#ajRegisterStep2')
                        .hide();

                    $('#ajRegisterStep3')
                        .show();


                    /*
                     * Hide Cancel button after
                     * email verification.
                     */

                    $('.aj-register-swal .swal2-cancel')
                        .hide();


                    /*
                     * Show Create Account button.
                     */

                    $('.aj-register-swal .swal2-actions')
                        .prepend(`
                            <button
                                type="button"
                                id="ajFinalCreateAccountBtn"
                                class="swal2-confirm aj-login-confirm"
                            >
                                <i class="bi bi-person-plus"></i>
                                Create Account
                            </button>
                        `);

                } else {

                    Swal.showValidationMessage(
                        response.message ||
                        'Invalid OTP'
                    );

                }

            },


            error: function () {

                Swal.showValidationMessage(
                    'Unable to verify OTP. Please try again.'
                );

            },


            complete: function () {

                button.prop(
                    'disabled',
                    false
                );

                button.html(
                    '<i class="bi bi-check-circle"></i> Verify OTP'
                );

            }

        });

    }
);

$(document).on(
    'click',
    '#ajResendOtpBtn',
    function () {

        const email =
            $('#ajRegisterEmail')
                .val()
                .trim()
                .toLowerCase();


        const button =
            $('#ajResendOtpBtn');


        button
            .prop('disabled', true)
            .text('Sending...');


        $.ajax({

            url:
                '<?= site_url('auth/sendRegistrationOtp') ?>',

            type: 'POST',

            dataType: 'json',

            data: {

                email: email,


            },


            success: function (response) {

                if (response.status) {

                    Swal.showValidationMessage(
                        'A new OTP has been sent to your email.'
                    );


                    startOtpTimer();

                } else {

                    Swal.showValidationMessage(
                        response.message ||
                        'Unable to resend OTP'
                    );

                }

            },


            error: function () {

                Swal.showValidationMessage(
                    'Unable to resend OTP.'
                );

            },


            complete: function () {

                button.prop(
                    'disabled',
                    false
                );

            }

        });

    }
);

$(document).on(
    'click',
    '#ajFinalCreateAccountBtn',
    function () {

        const email =
            $('#ajRegisterEmail')
                .val()
                .trim()
                .toLowerCase();

        const name =
            $('#ajRegisterName')
                .val()
                .trim();

        const mobile =
            $('#ajRegisterMobile')
                .val()
                .trim();

        const password =
            $('#ajRegisterPassword')
                .val();

        const confirmPassword =
            $('#ajRegisterConfirmPassword')
                .val();
        
        const referenceNumber =
            $('#ajReference')
                .val();


        if (name === '') {

            Swal.showValidationMessage(
                'Please enter your name'
            );

            return;

        }


        if (!/^[0-9]{10}$/.test(mobile)) {

            Swal.showValidationMessage(
                'Please enter a valid 10-digit mobile number'
            );

            return;

        }


        if (password.length < 6) {

            Swal.showValidationMessage(
                'Password must be at least 6 characters'
            );

            return;

        }


        if (password !== confirmPassword) {

            Swal.showValidationMessage(
                'Passwords do not match'
            );

            return;

        }

        if (!/^[0-9]{10}$/.test(referenceNumber)) {

            Swal.showValidationMessage(
                'Please enter a valid 10-digit reference mobile number'
            );

            return;

        }


        const button =
            $('#ajFinalCreateAccountBtn');


        button.prop(
            'disabled',
            true
        );


        button.html(
            '<i class="bi bi-hourglass-split"></i> Creating Account...'
        );


        $.ajax({

            url:
                '<?= site_url('auth/register') ?>',

            type: 'POST',

            dataType: 'json',


            data: {

                email: email,

                name: name,

                mobile: mobile,

                password: password,

                reference: referenceNumber,


            },


            success: function (response) {

                if (response.status) {

                    Swal.fire({

                        icon: 'success',

                        title: 'Account Created!',

                        text:
                            response.message ||
                            'Your Ajobmart account has been created successfully.',

                        confirmButtonText:
                            'Login Now',

                        customClass: {

                            popup:
                                'aj-login-swal',

                            confirmButton:
                                'aj-login-confirm'

                        }

                    }).then(function () {

                        showLoginPopup();

                    });

                } else {

                    Swal.showValidationMessage(
                        response.message ||
                        'Unable to create account'
                    );

                    button.prop(
                        'disabled',
                        false
                    );

                    button.html(
                        '<i class="bi bi-person-plus"></i> Create Account'
                    );

                }

            },


            error: function () {

                Swal.showValidationMessage(
                    'Something went wrong. Please try again.'
                );


                button.prop(
                    'disabled',
                    false
                );


                button.html(
                    '<i class="bi bi-person-plus"></i> Create Account'
                );

            }

        });

    }
);


</script>
</body>

</html>