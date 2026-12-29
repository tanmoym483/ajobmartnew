<?php
// title => [ slug => [name, description, icon] ]
$sections = [
    'Company Information' => [
        'about-stox-biniyog' => ['About Stox Biniyog', 'Our parent company', 'bi-building'],
        'about-ajobmart'     => ['About Ajobmart', 'Discover our marketplace', 'bi-shop'],
        'company-details'    => ['Company Details', 'Business information', 'bi-card-text'],
        'contact-us'         => ['Contact Us', 'Get in touch with us', 'bi-telephone'],
    ],
    'Help & Support' => [
        'faqs'                => ['FAQs', 'Frequently asked questions', 'bi-question-circle'],
        'customer-support'    => ['Customer Support', 'Order and account assistance', 'bi-headset'],
        'grievance-redressal' => ['Grievance Redressal', 'Submit a formal complaint', 'bi-shield-check'],
    ],
    'Policies & Legal' => [
        'privacy-policy'       => ['Privacy Policy', 'View our policy and information', 'bi-shield-lock'],
        'terms-and-conditions' => ['Terms & Conditions', 'View our policy and information', 'bi-file-earmark-text'],
        'shipping-policy'      => ['Shipping Policy', 'View our policy and information', 'bi-truck'],
        'return-refund-policy' => ['Return & Refund Policy', 'View our policy and information', 'bi-arrow-repeat'],
        'cancellation-policy'  => ['Cancellation Policy', 'View our policy and information', 'bi-x-circle'],
        'payment-policy'       => ['Payment Policy', 'View our policy and information', 'bi-credit-card'],
        'seller-terms'         => ['Seller Terms', 'View our policy and information', 'bi-shop-window'],
        'account-deletion'     => ['Account Deletion', 'View our policy and information', 'bi-person-x'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Help &amp; Information | Ajobmart</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #f5f6f8; }
        .aj-help-top { position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .aj-help-wrap { max-width: 960px; margin: 0 auto; padding: 0 12px; }
        .aj-help-top .aj-help-wrap { display: flex; align-items: center; gap: 12px; height: 56px; }
        .aj-help-top a { color: #212529; font-size: 1.35rem; }
        .aj-help-top h1 { font-size: 1.1rem; margin: 0; }
        .aj-help-title { font-size: .8rem; font-weight: 700; text-transform: uppercase; color: #6b7280; margin: 22px 4px 8px; }
        .aj-help-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 10px; }
        .aj-help-item { display: flex; align-items: center; gap: 12px; padding: 14px; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; color: #212529; text-decoration: none; }
        .aj-help-item:hover { border-color: #0d6efd; }
        .aj-help-icon { flex: 0 0 40px; height: 40px; display: grid; place-items: center; border-radius: 10px; background: #eef4ff; color: #0d6efd; font-size: 1.15rem; }
        .aj-help-text { flex: 1; min-width: 0; }
        .aj-help-text strong { display: block; font-size: .95rem; }
        .aj-help-text span { display: block; font-size: .8rem; color: #6b7280; }
    </style>
</head>
<body>

    <header class="aj-help-top">
        <div class="aj-help-wrap">
            <a href="<?= site_url('/') ?>" aria-label="Back to home"><i class="bi bi-arrow-left"></i></a>
            <h1>Help &amp; Information</h1>
        </div>
    </header>

    <main class="aj-help-wrap pb-4">
        <?php foreach ($sections as $title => $links): ?>
            <h2 class="aj-help-title"><?= esc($title) ?></h2>
            <div class="aj-help-grid">
                <?php foreach ($links as $slug => [$name, $description, $icon]): ?>
                    <a class="aj-help-item" href="<?= site_url('pages/' . $slug) ?>">
                        <div class="aj-help-icon"><i class="bi <?= esc($icon) ?>"></i></div>
                        <div class="aj-help-text">
                            <strong><?= esc($name) ?></strong>
                            <span><?= esc($description) ?></span>
                        </div>
                        <i class="bi bi-chevron-right"></i>
                    </a>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
    </main>

</body>
</html>