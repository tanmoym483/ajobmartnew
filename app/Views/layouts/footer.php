<!-- =========================================
     FOOTER
========================================= -->

<?php
$ajFooterGroups = [
    'Company' => [
        'about-stox-biniyog' => 'About Stox Biniyog',
        'about-ajobmart'     => 'About Ajobmart',
        'company-details'    => 'Company Details',
    ],
    'Help' => [
        'faqs'                => 'FAQs',
        'customer-support'    => 'Customer Support',
        'grievance-redressal' => 'Grievance Redressal',
    ],
    'Policies' => [
        'terms-and-conditions' => 'Terms & Conditions',
        'cancellation-policy'  => 'Cancellation Policy',
        'payment-policy'       => 'Payment Policy',
        'seller-terms'         => 'Seller Terms',
        'account-deletion'     => 'Account Deletion',
    ],
];
?>

<style>
    .aj-footer-company { max-width: 1200px; margin: 0 auto; padding: 18px 16px; border-top: 1px solid rgba(128,128,128,.25); }
    .aj-footer-company-row { display: flex; flex-wrap: wrap; gap: 6px 18px; margin-bottom: 8px; font-size: 14px; }
    .aj-footer-company-row strong { min-width: 80px; }
    .aj-footer-company-row a { color: inherit; opacity: .8; text-decoration: none; }
    .aj-footer-company-row a:hover { opacity: 1; text-decoration: underline; }
    .aj-footer-operator { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 14px; font-size: 14px; }
    .aj-footer-operator img { width: 36px; height: 36px; object-fit: contain; background: #fff; border-radius: 8px; padding: 3px; }
    .aj-footer-operator a { color: inherit; }
</style>

<footer class="aj-footer">

    <div class="aj-footer-container">


        <!-- ABOUT -->

        <div class="aj-footer-column aj-footer-about">

            <a href="<?= base_url('/') ?>" class="aj-footer-logo">

                <span class="aj-logo-icon">
                    <img class="ajobmartlogo" src="<?= base_url('public/assets/favicon/android-chrome-512x512.png') ?>" alt="">
                </span>

                <span>Ajobmart</span>

            </a>

            <p>
                Your everyday online marketplace for
                quality products, great prices and
                a simple shopping experience.
            </p>

            <div class="aj-social-links">
                <a href="#"><i class="bi bi-facebook"></i></a>
                <a href="#"><i class="bi bi-instagram"></i></a>
                <a href="#"><i class="bi bi-youtube"></i></a>
                <a href="#"><i class="bi bi-twitter-x"></i></a>
            </div>

        </div>


        <!-- SHOP -->

        <div class="aj-footer-column">
            <h4>Shop</h4>
            <a href="#">Electronics</a>
            <a href="#">Grocery</a>
            <a href="#">Fashion</a>
            <a href="#">Medicine</a>
            <a href="#">Home & Living</a>
        </div>


        <!-- ACCOUNT -->

        <div class="aj-footer-column">
            <h4>Account</h4>
            <a href="<?= site_url('customer-profile') ?>">My Profile</a>
            <a href="<?= site_url('my-orders') ?>">My Orders</a>
            <a href="#">Shopping Cart</a>
            <a href="<?= site_url('wishlist/') ?>">Wishlist</a>
            <a href="#">Notifications</a>
        </div>


        <!-- SUPPORT -->

        <div class="aj-footer-column">
            <h4>Customer Support</h4>
            <a href="<?= site_url('help-center') ?>">Help Center</a>
            <a href="<?= site_url('pages/contact-us') ?>">Contact Us</a>
            <a href="<?= site_url('pages/shipping-policy') ?>">Shipping Information</a>
            <a href="<?= site_url('pages/return-refund-policy') ?>">Returns & Refunds</a>
            <a href="<?= site_url('pages/privacy-policy') ?>">Privacy Policy</a>
        </div>


        <!-- CONTACT -->

        <div class="aj-footer-column">
            <h4>Contact</h4>
            <p class="aj-contact-item"><i class="bi bi-telephone"></i> +91 8479911370</p>
            <p class="aj-contact-item"><i class="bi bi-envelope"></i> info@ajobmart.com</p>
            <p class="aj-contact-item"><i class="bi bi-geo-alt"></i> India</p>
        </div>

    </div>


    <!-- COMPANY, HELP AND POLICY LINKS -->

    <div class="aj-footer-company">

        <?php foreach ($ajFooterGroups as $title => $links): ?>
            <div class="aj-footer-company-row">
                <strong><?= esc($title) ?></strong>
                <?php foreach ($links as $slug => $name): ?>
                    <a href="<?= site_url('pages/' . $slug) ?>"><?= esc($name) ?></a>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>

        <div class="aj-footer-operator">
            <img src="<?= base_url('public/assets/images/stox-logo.jpg') ?>" alt="Stox Biniyog logo">
            <span>
                Operated by
                <a href="<?= site_url('pages/about-stox-biniyog') ?>"><strong>Stox Biniyog</strong></a>
            </span>
        </div>

    </div>


    <div class="aj-footer-bottom">
        <span>© <?= date('Y') ?> Ajobmart. All Rights Reserved by <a href="<?= site_url('pages/about-stox-biniyog') ?>"><strong>Stox Biniyog</strong></a>.</span>
        <span>Made for better shopping.</span>
    </div>

</footer>