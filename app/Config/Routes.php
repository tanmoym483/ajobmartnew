<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
// $routes->get('/', 'Home::index');
$routes->match(['GET', 'HEAD'], '/', 'Home::index');
// $routes->get('home', 'Home::index');

$routes->post(
    'auth/sendRegistrationOtp',
    'Auth::sendRegistrationOtp'
);

$routes->post(
    'auth/verifyRegistrationOtp',
    'Auth::verifyRegistrationOtp'
);

$routes->post(
    'auth/register',
    'Auth::register'
);


$routes->post('auth/login', 'Auth::login');


$routes->post(
    'auth/sendForgotPasswordOtp',
    'Auth::sendForgotPasswordOtp'
);

$routes->post(
    'auth/verifyForgotPasswordOtp',
    'Auth::verifyForgotPasswordOtp'
);

$routes->post(
    'auth/resetPassword',
    'Auth::resetPassword'
);


$routes->get('auth/customerLogout', 'Auth::customerLogout');

$routes->get('fetchpopularproduct', 'Product::fetchpopularproduct');

$routes->get('shared-images/(:any)', 'SharedImages::show/$1');


$routes->get('welcome-register', 'WelcomeRegistration::index');

$routes->post(
    'welcome-registration/send-otp',
    'WelcomeRegistration::sendOtp'
);

$routes->post(
    'welcome-registration/verify-otp',
    'WelcomeRegistration::verifyOtp'
);

$routes->post(
    'welcome-registration/register',
    'WelcomeRegistration::register'
);


$routes->get(
    'qr-code/download-pdf',
    'QrCodeController::downloadPdf'
);

$routes->group('cart', static function ($routes) {
    $routes->get('/', 'Cart::index');
    $routes->get('fetch', 'Cart::fetch');
    $routes->post('add', 'Cart::add');
    $routes->post('update', 'Cart::update');
    $routes->post('remove', 'Cart::remove');
    $routes->get('cashback-balance', 'Cart::cashbackBalance');
});

$routes->post('cart/update-wow-offer', 'Cart::updateWowOffer');
$routes->post('cart/sync-guest', 'Cart::syncGuestCart');


$routes->get(
    'product-details/(:num)',
    'ProductDetails::index/$1'
);


$routes->get(
    'shipping/customer-addresses',
    'Shipping::customerAddresses'
);

$routes->get('shipping/customer-address', 'Shipping::customerAddress');
$routes->post('shipping/estimate', 'Shipping::estimate');
$routes->post('shipping/save-address', 'Shipping::saveAddress');
$routes->post(
    'customer/shipping/save-detected-address',
    'Shipping::saveDetectedAddress'
);


$routes->get('checkout', 'Checkout::index');
// $routes->post('checkout/payment/verify', 'Checkout::verifyPayment');


$routes->post('checkout/place-order', 'Checkout::placeOrder');
$routes->post('checkout/razorpay/verify', 'Checkout::verifyRazorpayPayment');
$routes->get('checkout/payment-success', 'Checkout::paymentSuccess');
$routes->get('checkout/payment-failed', 'Checkout::paymentFailed');


$routes->get(
    'shipping/testShadowfax',
    'Shipping::testShadowfax'
);



$routes->get('my-orders', 'Orders::index');
$routes->get('my-orders/(:num)', 'Orders::details/$1');
$routes->post(
    'my-orders/(:num)/cancel-request',
    'Orders::requestCancellation/$1'
);


$routes->group('home-products', static function ($routes) {
    $routes->get('new-arrivals', 'HomeProducts::newArrivals');
    $routes->get('best-deals', 'HomeProducts::bestDeals');
    $routes->get('trending', 'HomeProducts::trending');

    $routes->get('under-99', 'HomeProducts::under99');
    $routes->get('under-199', 'HomeProducts::under199');
    $routes->get('discount-30', 'HomeProducts::discount30');
    $routes->get('discount-50', 'HomeProducts::discount50');
    $routes->get('more-products', 'HomeProducts::moreProducts');
    $routes->get('top-offer', 'HomeProducts::topOffer');
});
$routes->get('home-products/category/(:num)', 'HomeProducts::byCategory/$1');


$routes->get('products/search', 'Product::searchResults');
$routes->get('products/search-data', 'Product::searchData');
$routes->get('products/search-suggestions', 'Product::searchSuggestions');

$routes->get(
    'my-reference-customers',
    'CustomerReference::index'
);

$routes->get(
    'my-reference-customers/(:num)/purchases',
    'CustomerReference::purchases/$1'
);

$routes->get(
    'categories',
    'ProductDetails::categoryListing'
);

$routes->get(
    'home-products/search',
    'HomeProducts::search'
);

$routes->get('search', 'CustomerSearch::index');


$routes->post('api/push/subscribe', 'Push::subscribe');

$routes->get('share-target', 'Pwa::share');
$routes->get('protocol', 'Pwa::protocol');


// Unified customer authentication
$routes->post('auth/check-customer', 'Auth::checkCustomer');

$routes->post(
    'auth/send-registration-otp',
    'Auth::sendUnifiedRegistrationOtp'
);

$routes->post(
    'auth/verify-registration-otp',
    'Auth::verifyUnifiedRegistrationOtp'
);

$routes->post(
    'auth/complete-registration',
    'Auth::completeUnifiedRegistration'
);

$routes->post('auth/send-login-otp', 'Auth::sendLoginOtp');

$routes->post('auth/verify-login-otp', 'Auth::verifyLoginOtp');

// Homepage section-wise product listing
$routes->get(
    'products/section/(:segment)',
    'ProductDetails::sectionListing/$1'
);

$routes->get(
    'products/section-data/(:segment)',
    'ProductDetails::sectionProducts/$1'
);

// Customer Profile
$routes->get(
    'customer-profile',
    'CustomerProfile::index'
);

$routes->post(
    'customer-profile/update',
    'CustomerProfile::update'
);

$routes->get(
    'my-orders/(:num)/invoice',
    'Orders::invoice/$1'
);

$routes->get('order/qr/(:segment)', 'OrderQr::details/$1');


$routes->get(
    'my-transactions',
    'CustomerTransactions::index'
);

$routes->post(
    'customer-profile/send-verification-otp',
    'CustomerProfile::sendProfileVerificationOtp'
);

$routes->post(
    'customer-profile/verify-contact-otp',
    'CustomerProfile::verifyProfileContactOtp'
);
/*
|--------------------------------------------------------------------------
| Customer Wishlist
|--------------------------------------------------------------------------
*/

$routes->group('wishlist', static function ($routes) {
    $routes->get('/', 'Wishlist::index');
    $routes->get('fetch', 'Wishlist::fetch');
    $routes->post('toggle', 'Wishlist::toggle');
    $routes->post('sync', 'Wishlist::syncGuestWishlist');
    $routes->post('remove', 'Wishlist::remove');
    $routes->post('guest-products', 'Wishlist::guestProducts');
});

$routes->get('help-center', static function () {
    return view('help_center');
});

$routes->post('customer-profile/change-password', 'CustomerProfile::changePassword');
$routes->get('pages/(:segment)', 'Pages::show/$1');
$routes->get('popup-image/(:segment)', 'PopupImage::show/$1');
