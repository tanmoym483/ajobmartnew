<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;

class Pages extends BaseController
{
    protected $layout = 'layouts/defaultcart';

    private string $company = 'Stox Biniyog';
    private string $brand = 'Ajobmart';

    private string $address =
        '83, Shib Bari, Arabinda Pally, Naihati, North Twenty Four Parganas, West Bengal - 743165, India';

    private string $email = 'stoxbiniyog@gmail.com';
    private string $phone = '+91 8479911370';
    
    private string $gstin = '19AEWFS4531A1ZT';
    private string $pan = 'AEWFS4531A';

    private array $pages = [

        'about-stox-biniyog' => [
            'title' => 'About Stox Biniyog',
            'subtitle' => 'The company behind Ajobmart',
            'section' => 'Company Information',
        ],

        'about-ajobmart' => [
            'title' => 'About Ajobmart',
            'subtitle' => 'Discover our online marketplace',
            'section' => 'Company Information',
        ],

        'company-details' => [
            'title' => 'Company Details',
            'subtitle' => 'Our official business information',
            'section' => 'Company Information',
        ],

        'contact-us' => [
            'title' => 'Contact Us',
            'subtitle' => 'We are here to help',
            'section' => 'Company Information',
        ],

        'faqs' => [
            'title' => 'Frequently Asked Questions',
            'subtitle' => 'Find answers to common questions',
            'section' => 'Help & Support',
        ],

        'customer-support' => [
            'title' => 'Customer Support',
            'subtitle' => 'Get assistance with your Ajobmart account',
            'section' => 'Help & Support',
        ],

        'privacy-policy' => [
            'title' => 'Privacy Policy',
            'subtitle' => 'How we handle your information',
            'section' => 'Legal',
        ],

        'terms-and-conditions' => [
            'title' => 'Terms & Conditions',
            'subtitle' => 'Terms governing use of Ajobmart',
            'section' => 'Legal',
        ],

        'shipping-policy' => [
            'title' => 'Shipping Policy',
            'subtitle' => 'Delivery and shipping information',
            'section' => 'Legal',
        ],

        'return-refund-policy' => [
            'title' => 'Return & Refund Policy',
            'subtitle' => 'Our return and refund guidelines',
            'section' => 'Legal',
        ],

        'cancellation-policy' => [
            'title' => 'Cancellation Policy',
            'subtitle' => 'Order cancellation guidelines',
            'section' => 'Legal',
        ],

        'payment-policy' => [
            'title' => 'Payment Policy',
            'subtitle' => 'Payment methods and processing',
            'section' => 'Legal',
        ],

        'seller-terms' => [
            'title' => 'Seller Terms & Conditions',
            'subtitle' => 'Terms for marketplace sellers',
            'section' => 'Seller Information',
        ],

        'grievance-redressal' => [
            'title' => 'Grievance Redressal',
            'subtitle' => 'Customer complaint resolution',
            'section' => 'Help & Support',
        ],

        'account-deletion' => [
            'title' => 'Account Deletion',
            'subtitle' => 'Request deletion of your account',
            'section' => 'Account',
        ],
    ];

    private function contactBlock(): string
    {
        return '
            <div class="aj-page-contact">
                <p><strong>Stox Biniyog</strong></p>
                <p>Parent company and operator of Ajobmart</p>
                <p>Address: ' . esc($this->address) . '</p>
                <p>Email: <a href="mailto:' . esc($this->email) . '">' .
                    esc($this->email) . '</a></p>
                <p>Phone: <a href="tel:+918617298291">' .
                    esc($this->phone) . '</a></p>
                <p>Website: <a href="https://ajobmart.com">ajobmart.com</a></p>
            </div>
        ';
    }

    private function getContent(string $slug): string
    {
        switch ($slug) {

            case 'about-stox-biniyog':
                return '
                    <h2>Who We Are</h2>
                    <p>Stox Biniyog is a partnership firm based in Naihati,
                    West Bengal, India.</p>

                    <p>Stox Biniyog operates Ajobmart, an online marketplace
                    connecting customers and participating sellers.</p>

                    <h2>Our Business</h2>
                    <p>Our objective is to provide a convenient digital
                    marketplace where customers can discover and purchase
                    products offered by participating sellers.</p>

                    <h2>Our Commitment</h2>
                    <p>We aim to provide transparent product information,
                    accessible customer support and a convenient shopping
                    experience.</p>
                ' . $this->contactBlock();

            case 'about-ajobmart':
                return '
                    <h2>Welcome to Ajobmart</h2>
                    <p>Ajobmart is an online marketplace operated by
                    Stox Biniyog.</p>

                    <p>Our platform enables customers to explore products
                    and place orders with participating sellers.</p>

                    <h2>What We Offer</h2>
                    <ul>
                        <li>Online product discovery and shopping.</li>
                        <li>Customer accounts and order management.</li>
                        <li>Wishlist and shopping cart facilities.</li>
                        <li>Online payment and available payment options.</li>
                        <li>Order tracking and customer support.</li>
                    </ul>

                    <h2>Our Parent Company</h2>
                    <p>Ajobmart is a brand operated by Stox Biniyog,
                    a partnership firm in West Bengal, India.</p>

                    <p><a href="' . site_url('pages/about-stox-biniyog') .
                    '">Learn more about Stox Biniyog</a>.</p>
                ';

            
                case 'company-details':
                    return '
                        <h2>Legal Business Information</h2>

                        <table class="table table-bordered">
                            <tr>
                                <th>Legal Business Name</th>
                                <td>Stox Biniyog</td>
                            </tr>
                            <tr>
                                <th>Business Constitution</th>
                                <td>Partnership Firm</td>
                            </tr>
                            <tr>
                                <th>Operating Brand</th>
                                <td>Ajobmart</td>
                            </tr>
                            <tr>
                                <th>Website</th>
                                <td>ajobmart.com</td>
                            </tr>
                            <tr>
                                <th>GSTIN</th>
                                <td>' . esc($this->gstin) . '</td>
                            </tr>
                            <tr>
                                <th>PAN</th>
                                <td>' . esc($this->pan) . '</td>
                            </tr>
                            <tr>
                                <th>Business Email</th>
                                <td>' . esc($this->email) . '</td>
                            </tr>
                            <tr>
                                <th>Contact Number</th>
                                <td>' . esc($this->phone) . '</td>
                            </tr>
                            <tr>
                                <th>Business Address</th>
                                <td>' . esc($this->address) . '</td>
                            </tr>
                        </table>
                    ';


            case 'contact-us':
                return '
                    <h2>Contact Ajobmart</h2>
                    <p>For questions about products, orders, payments
                    and your account, contact our team.</p>
                ' . $this->contactBlock();

            case 'faqs':
                return '
                    <h2>Shopping</h2>

                    <details><summary>What is Ajobmart?</summary>
                    <p>Ajobmart is an online marketplace operated by
                    Stox Biniyog.</p></details>

                    <details><summary>How can I place an order?</summary>
                    <p>Browse products, add your selected products
                    to the cart and complete checkout.</p></details>

                    <details><summary>How can I check my order?</summary>
                    <p>Log in and visit the My Orders section.</p></details>

                    <h2>Returns and Refunds</h2>

                    <details><summary>Can I return a product because
                    I changed my mind?</summary>
                    <p>We do not offer general change-of-mind returns.
                    Exceptions required by applicable law and our
                    defective, incorrect or damaged product process
                    remain available.</p></details>

                    <details><summary>What if I receive a damaged
                    or incorrect product?</summary>
                    <p>Contact customer support with your order
                    number and photographs of the product and
                    packaging as soon as possible.</p></details>

                    <h2>Account</h2>

                    <details><summary>How can I delete my account?</summary>
                    <p>Visit our Account Deletion page or contact
                    customer support.</p></details>
                ';

            case 'customer-support':
                return '
                    <h2>Customer Assistance</h2>
                    <p>Contact us for assistance with:</p>
                    <ul>
                        <li>Orders and delivery.</li>
                        <li>Payment and refund queries.</li>
                        <li>Damaged or incorrect products.</li>
                        <li>Login and account problems.</li>
                        <li>Privacy and account deletion.</li>
                    </ul>

                    <p>When contacting us, include your order number
                    where applicable.</p>
                ' . $this->contactBlock();

            case 'return-refund-policy':
                return '
                    <h2>General Return Policy</h2>

                    <p>Ajobmart does not offer general returns or
                    exchanges for change of mind, personal preference
                    or a decision not to keep a correctly supplied
                    product.</p>

                    <h2>Exceptions and Consumer Rights</h2>

                    <p>This policy does not remove any rights available
                    under applicable law. If a product is defective,
                    deficient, spurious, damaged in transit, incorrect
                    or materially different from its advertised or
                    agreed description, contact us for an appropriate
                    resolution.</p>

                    <h2>Reporting a Problem</h2>

                    <p>Please contact customer support with:</p>
                    <ul>
                        <li>Your order number.</li>
                        <li>Product name.</li>
                        <li>Description of the issue.</li>
                        <li>Photographs or other supporting evidence,
                        where available.</li>
                    </ul>

                    <p>Report issues promptly after delivery.
                    Any statutory rights and applicable legal
                    timelines will prevail.</p>

                    <h2>Resolution</h2>
                    <p>Depending on the circumstances and applicable
                    law, the resolution may include replacement,
                    return, refund or another appropriate remedy.</p>

                    <h2>Refund Processing</h2>
                    <p>Approved refunds will be processed through
                    the applicable payment method or another
                    legally permissible method.</p>

                    <p>Return shipping arrangements and costs will
                    be communicated during complaint handling,
                    subject to applicable law.</p>

                    <h2>Contact</h2>
                    <p>Email: ' . esc($this->email) . '</p>
                ';

            case 'shipping-policy':
                return '
                    <h2>Order Processing</h2>
                    <p>Orders are processed after successful order
                    confirmation and applicable payment verification.</p>

                    <h2>Delivery</h2>
                    <p>Estimated delivery information, where available,
                    is displayed during checkout or order tracking.
                    Actual delivery may depend on the seller, courier,
                    destination and external circumstances.</p>

                    <h2>Delivery Address</h2>
                    <p>Customers should provide a complete and
                    accurate delivery address and PIN code.</p>

                    <h2>Delivery Problems</h2>
                    <p>For delayed, missing or damaged deliveries,
                    contact customer support with your order number.</p>
                ';

            case 'cancellation-policy':
                return '
                    <h2>Order Cancellation</h2>
                    <p>Customers may request cancellation before
                    an order is dispatched, subject to order status
                    and applicable law.</p>

                    <p>Once dispatched, cancellation may not be
                    available through the normal order process.</p>

                    <p>We will communicate any available cancellation
                    and refund options based on the order status.</p>

                    <p>No cancellation charge will be imposed
                    contrary to applicable law.</p>
                ';

            case 'payment-policy':
                return '
                    <h2>Payment Methods</h2>
                    <p>Available payment options are displayed
                    during checkout.</p>

                    <h2>Payment Confirmation</h2>
                    <p>An order may require payment confirmation
                    before processing. Please do not share your
                    OTP, PIN, password or payment credentials.</p>

                    <h2>Failed Payments</h2>
                    <p>If money is debited but an order is not
                    confirmed, contact support with the transaction
                    reference and order details.</p>

                    <h2>Refunds</h2>
                    <p>Approved refunds will be processed according
                    to applicable payment-provider procedures
                    and legal requirements.</p>
                ';

            case 'terms-and-conditions':
                return '
                    <h2>1. About Ajobmart</h2>
                    <p>Ajobmart is an online marketplace operated
                    by Stox Biniyog, a partnership firm.</p>

                    <h2>2. Eligibility and Accounts</h2>
                    <p>You must provide accurate information and
                    keep your account credentials secure.</p>

                    <h2>3. Products and Sellers</h2>
                    <p>Products may be offered by participating
                    third-party sellers. Product descriptions,
                    prices, availability and seller information
                    should be reviewed before ordering.</p>

                    <h2>4. Orders and Payments</h2>
                    <p>Orders are subject to availability,
                    verification and confirmation. Applicable
                    charges will be displayed during checkout.</p>

                    <h2>5. Delivery and Returns</h2>
                    <p>Our Shipping Policy and Return & Refund
                    Policy apply, subject to statutory rights.</p>

                    <h2>6. Acceptable Use</h2>
                    <p>Users must not misuse the platform,
                    submit fraudulent orders or interfere
                    with its operation.</p>

                    <h2>7. Changes</h2>
                    <p>These terms may be updated from time
                    to time. Updated terms will be published
                    on this page.</p>

                    <h2>8. Applicable Law</h2>
                    <p>These terms are governed by applicable
                    laws of India.</p>

                    <h2>9. Contact</h2>
                    <p>' . esc($this->email) . '</p>
                ';

            case 'privacy-policy':
                return '
                    <h2>1. Introduction</h2>
                    <p>This Privacy Policy explains how Stox Biniyog,
                    operating Ajobmart, handles personal information
                    when you use our website.</p>

                    <h2>2. Information We Collect</h2>
                    <ul>
                        <li>Name and contact information.</li>
                        <li>Account and login information.</li>
                        <li>Delivery addresses.</li>
                        <li>Order, payment-status and transaction
                        reference information.</li>
                        <li>Customer support communications.</li>
                        <li>Device, browser and usage information
                        where collected.</li>
                    </ul>

                    <h2>3. How We Use Information</h2>
                    <p>Information may be used to manage accounts,
                    process orders, arrange deliveries, provide
                    support, prevent fraud and meet legal obligations.</p>

                    <h2>4. Sharing</h2>
                    <p>Information may be shared with relevant sellers,
                    courier partners, payment service providers,
                    technology providers and authorities where
                    necessary for the stated purposes or required
                    by law.</p>

                    <h2>5. Security</h2>
                    <p>We use reasonable safeguards designed to
                    protect information. No internet transmission
                    or storage system can be guaranteed completely
                    secure.</p>

                    <h2>6. Cookies and Technologies</h2>
                    <p>Our website may use cookies and similar
                    technologies for login sessions, cart
                    functionality, security and website operation.</p>

                    <h2>7. Data Retention</h2>
                    <p>Information is retained as needed for
                    business, legal, accounting and dispute
                    resolution purposes.</p>

                    <h2>8. Your Requests</h2>
                    <p>You may contact us to request access,
                    correction or deletion of personal information,
                    subject to applicable law and retention
                    requirements.</p>

                    <h2>9. Contact</h2>
                    <p>Email: ' . esc($this->email) . '</p>
                ';

            case 'seller-terms':
                return '
                    <h2>Seller Participation</h2>
                    <p>Sellers using Ajobmart must provide accurate
                    identity, business, bank and product information.</p>

                    <h2>Product Listings</h2>
                    <p>Sellers are responsible for accurate
                    descriptions, genuine products, pricing,
                    stock and applicable legal disclosures.</p>

                    <h2>Orders and Fulfilment</h2>
                    <p>Sellers must process accepted orders,
                    package products appropriately and comply
                    with agreed shipping arrangements.</p>

                    <h2>Legal Compliance</h2>
                    <p>Sellers must comply with applicable
                    consumer, tax, product and marketplace laws.</p>

                    <h2>Payments</h2>
                    <p>Seller payouts are governed by the
                    applicable seller agreement and payout
                    procedures.</p>

                    <p>Contact: ' . esc($this->email) . '</p>
                ';

            
                case 'grievance-redressal':
                    return '
                <section class="aj-legal-section">
                    <h2>Grievance Redressal</h2>

                    <p>
                        At Ajobmart, we are committed to providing a transparent and
                        reliable shopping experience. If you have any complaints,
                        concerns or issues regarding our services, orders, products
                        or transactions, you may contact our Grievance Officer.
                    </p>

                    <h3>Grievance Officer Details</h3>

                    <div class="aj-company-contact">
                        <p><strong>Name:</strong> Raju Saha</p>
                        <p><strong>Designation:</strong> Partner, Stox Biniyog</p>
                        <p><strong>Role:</strong> Grievance Officer, Ajobmart</p>
                        <p>
                            <strong>Complaint Email:</strong>
                            <a href="mailto:info@ajobmart.com">
                                info@ajobmart.com
                            </a>
                        </p>
                        <p><strong>Business Name:</strong> Stox Biniyog</p>
                        <p><strong>Brand:</strong> Ajobmart</p>
                        <p><strong>GSTIN:</strong> ' . esc($this->gstin) . '</p>
                        <p><strong>PAN:</strong> ' . esc($this->pan) . '</p>
                        <p>
                            <strong>Business Address:</strong>
                            83, Shib Bari, Arabinda Pally, Naihati,
                            North Twenty Four Parganas, West Bengal – 743165
                        </p>
                    </div>

                    <h3>How to Submit a Complaint</h3>

                    <p>
                        You can submit your complaint by sending an email to
                        <a href="mailto:info@ajobmart.com">info@ajobmart.com</a>.
                    </p>

                    <p>To help us investigate your complaint, please include:</p>

                    <ul>
                        <li>Your name and registered contact details.</li>
                        <li>Your order ID, if the complaint relates to an order.</li>
                        <li>The product or service concerned.</li>
                        <li>A clear description of the issue.</li>
                        <li>Supporting photographs or documents, where applicable.</li>
                    </ul>

                    <h3>Complaint Handling</h3>

                    <p>
                        Our Grievance Officer will review complaints, coordinate with
                        the relevant team where necessary, and work towards resolving
                        the issue in accordance with applicable laws and regulations.
                    </p>

                    <p>
                        Any complaint will be handled fairly and transparently.
                        Applicable consumer rights and remedies will not be restricted
                        by this grievance procedure.
                    </p>

                    <h3>Important Information</h3>

                    <p>
                        For order-related concerns, customers are encouraged to provide
                        their order ID and relevant supporting information so that
                        the matter can be investigated efficiently.
                    </p>
                </section>';


            case 'account-deletion':
                return '
                    <h2>Request Account Deletion</h2>
                    <p>You may request deletion of your Ajobmart
                    account by emailing our support team.</p>

                    <p>Email:
                    <a href="mailto:' . esc($this->email) .
                    '?subject=Account%20Deletion%20Request">' .
                    esc($this->email) . '</a></p>

                    <p>Please send your request from your
                    registered email address and include
                    your customer ID if available.</p>

                    <h2>Important Information</h2>
                    <p>Some transaction, accounting and legal
                    records may need to be retained for
                    applicable statutory periods.</p>

                    <p>Account deletion does not automatically
                    cancel an existing order or remove records
                    that must legally be retained.</p>
                ';
        }

        return '';
    }

    public function show(string $slug)
    {
        if (!isset($this->pages[$slug])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $data = $this->pages[$slug];

        $data['slug'] = $slug;
        $data['content'] = $this->getContent($slug);
        $data['companyName'] = $this->company;
        $data['brandName'] = $this->brand;

        return $this->view('pages/content', $data);
    }
}
