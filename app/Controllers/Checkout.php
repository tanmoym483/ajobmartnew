<?php

namespace App\Controllers;

use App\Controllers\BaseController;

use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;
use App\Libraries\ShippingQuoteService;


use App\Models\OrderModel;

use App\Models\CartModel;

class Checkout extends BaseController
{
    protected $cartModel;
    protected $orderModel;
    protected $layout = 'layouts/default_checkout';


    public function __construct()
    {
        $this->cartModel = new CartModel();
        $this->orderModel = new OrderModel();
    }

    
    private function razorpayApi(): Api
    {
        return new Api(
            env('RAZORPAY_KEY_ID'),
            env('RAZORPAY_KEY_SECRET')
        );
    }

    /**
     * Get the current platform fee settings.
     *
     * Assumed table columns:
     * platform_fee, is_active
     */
    private function getPlatformFeeSettings(): array
    {
        $settings = $this->db
            ->table('ajobmart_platform_settings')
            ->select('platform_fee, is_active')
            ->get()
            ->getRowArray();

        $displayFee = max(
            0,
            (float) ($settings['platform_fee'] ?? 0)
        );

        $isActive = (int) ($settings['is_active'] ?? 0) === 1;

        return [
            'display_fee' => round($displayFee, 2),
            'is_active'   => $isActive,
            'effective_fee' => $isActive ? round($displayFee, 2) : 0.00,
        ];
    }


    private function checkoutContext(): array
{
    $mode = $this->request->getVar('mode');
    $productId = (int) $this->request->getVar('product_id');

    // URL lost the Buy Now details: use the cookie
    if ($mode === null && $this->request->getGet('address_id') === null) {
        $productId = (int) $this->request->getCookie('aj_buynow');
        $mode = $productId > 0 ? 'buynow' : 'cart';
    }

    return $mode === 'buynow' ? ['buynow', $productId] : ['cart', 0];
}

private function getCheckoutItems(int $customerId, string $mode, int $productId): array
{
    $items = $this->cartModel->getCustomerCart($customerId);

    if ($mode !== 'buynow') {
        return $items; // cart mode: unchanged
    }

    return array_values(array_filter(
        $items,
        static fn($i) => (int) $i['product_id'] === $productId
    ));
}


    
    public function index()
    {
        $customerId = (int) session()->get('ajobmart_customer_db_id');

        if (
            $customerId <= 0 ||
            ! session()->get('ajobmart_customer_logged_in')
        ) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Please log in to continue checkout.');
        }

        [$mode, $buyNowProductId] = $this->checkoutContext();

        $cartItems = $this->getCheckoutItems($customerId, $mode, $buyNowProductId);

        if (empty($cartItems)) {
            return redirect()->to(site_url('/'))->with('error',
                $mode === 'buynow' ? 'This product is not available for checkout.' : 'Your cart is empty.');
        }

        $addressId = (int) $this->request->getGet('address_id');

        $addressQuery = $this->db
            ->table('ajobmart_customer_addresses')
            ->where('customer_id', $customerId);

        if ($addressId > 0) {
            $addressQuery->where('id', $addressId);
        } else {
            $addressQuery
                ->orderBy('is_default', 'DESC')
                ->orderBy('id', 'DESC');
        }

        $address = $addressQuery->get()->getRowArray();

        if (! $address) {
            return redirect()->to(site_url('/'))
                ->with('error', 'Please select a valid delivery address.');
        }

        // Product price and discount calculations
        $subtotal = 0.0;
        $totalMrp = 0.0;
        $includedShipping = 0.0;
        $totalSelling = 0.0;
        $wowProductDiscount = 0.0;
        $wowProductDiscountCod = 0.0;
        $wowEligibleSubtotal = 0.0;

        foreach ($cartItems as $item) {

            $quantity = max(0, (int) ($item['quantity'] ?? 0));

            $price = (float) ($item['listing_price'] ?? 0);
            $mrp = (float) ($item['mrp'] ?? 0);
            $allowance = (float) ($item['shipping_allowance'] ?? 0);
            $sellingPrice = (float) ($item['selling_price'] ?? 0);

            if (
                $quantity <= 0 ||
                $price < 0 ||
                $mrp < 0 ||
                $allowance < 0
            ) {
                return redirect()->to(site_url('/'))
                    ->with('error', 'Your cart contains an invalid item.');
            }

            $subtotal += $price * $quantity;
            $totalMrp += $mrp * $quantity;
            $includedShipping += $allowance * $quantity;
            $totalSelling += $sellingPrice * $quantity;

            // Only eligible WOW products
            if ((int) ($item['wow_offer_applied'] ?? 0) === 1) {

                $onlineUnitDiscount = floor($price * 20 / 100);
                $codUnitDiscount = floor($price * 10 / 100);

                $wowProductDiscount += $onlineUnitDiscount * $quantity;
                $wowProductDiscountCod += $codUnitDiscount * $quantity;
            }
        }



        // Total savings from MRP and product WOW discount
        $totalSavings = max(
            0,
            $totalMrp - $subtotal 
        );

        $user = $this->db
            ->table('ajobmart_users')
            ->select('total_coupon_amount')
            ->where('id', $customerId)
            ->get()
            ->getRowArray();

        $availableCashback = max(
            0,
            (float) ($user['total_coupon_amount'] ?? 0)
        );

        // 4. CALCULATE CASHBACK DISCOUNT

        $couponDiscount = $totalSelling >= 100
            ? round(min($availableCashback, $totalSelling * 0.10), 2)
            : 0;

        $remainingCashback = max(
            0,
            $availableCashback - $couponDiscount
        );

        // Coupon discount
        $breakdown = session()->get('AJ_CART_BREAKDOWN') ?? [];

        // $couponDiscount = min(
        //     $subtotal,
        //     max(0, (float) ($breakdown['couponDiscount'] ?? 0))
        // );

        // Platform fee
        // Platform fee from database
        $platformSettings = $this->getPlatformFeeSettings();

        $platformFeeDisplay = $platformSettings['display_fee'];
        $platformFeeActive  = $platformSettings['is_active'];
        $platformFee        = $platformSettings['effective_fee'];

        // Shipping needs to be recalculated for this address.
        // Replace this placeholder with your ShippingModel quote result.
        // Calculate shipping for BOTH Cart and Buy Now.
        $shippingError = null;
        $actualShipping = 0.00;
        $deliveryFee = 0.00;

        $shippingResult = (new ShippingQuoteService())->calculate(
            $cartItems,
            (string) $address['pincode']
        );

        if (!empty($shippingResult['success'])) {

            $actualShipping = round(
                (float) ($shippingResult['total_actual_shipping'] ?? 0),
                2
            );

            $deliveryFee = round(
                (float) ($shippingResult['total_customer_shipping'] ?? 0),
                2
            );

        } else {
            $shippingError = $shippingResult['message']
                ?? 'Shipping arrangements are pending confirmation.';
        }

        if ($mode === 'buynow') {
            $quote = (new ShippingQuoteService())->calculate($cartItems, (string) $address['pincode']);

            if (!empty($quote['success'])) {
                $actualShipping = round((float) $quote['total_actual_shipping'], 2);
                $deliveryFee    = round((float) $quote['total_customer_shipping'], 2);
            } else {
                $shippingError = $quote['message'] ?? 'Unable to calculate shipping.';
            }
        }

        $addresses = $mode === 'buynow'
            ? $this->db->table('ajobmart_customer_addresses')
                ->where('customer_id', $customerId)
                ->orderBy('is_default', 'DESC')->orderBy('id', 'DESC')
                ->get()->getResultArray()
            : [];

        $sellingTotal = max(
            0, 
            $totalSelling +
            $deliveryFee +
            $platformFee -
            $couponDiscount);

        $finalTotal = max(
            0,
            $subtotal -
            $wowProductDiscount +
            $deliveryFee +
            $platformFee -
            $couponDiscount
        );

        return $this->view('checkout/index', [
            'cartItems'        => $cartItems,
            'address'          => $address,
            'subtotal'         => round($subtotal, 2),
            'selling_total'    => round($totalSelling, 2),
            'includedShipping' => round($includedShipping, 2),
            'actualShipping'   => round($actualShipping, 2),
            'deliveryFee'      => round($deliveryFee, 2),
            'couponDiscount'   => round($couponDiscount, 2),
            'platformFee'       => round($platformFee, 2),
            'platformFeeDisplay' => round($platformFeeDisplay, 2),
            'platformFeeActive'  => $platformFeeActive,
            'sellsTotal'       => round($sellingTotal, 2),
            'finalTotal'       => round($finalTotal, 2),
            'totalMrp'            => round($totalMrp, 2),
            'totalSavings'        => round($totalSavings, 2),
            'wowEligibleSubtotal' => round($wowEligibleSubtotal, 2),
            'wowProductDiscount' => round($wowProductDiscount, 2),
            'wowProductDiscountCod' => round($wowProductDiscountCod, 2),
            'mode' => $mode,
            'buyNowProductId' => $buyNowProductId,
            'shippingError' => $shippingError,
            'addresses' => $addresses,
        ]);
    }



    

public function placeOrder()
{
    $customerId = (int) session('ajobmart_customer_db_id');

    if (
        $customerId <= 0 ||
        !session('ajobmart_customer_logged_in')
    ) {
        return redirect()->to(site_url('/'))
            ->with('error', 'Please log in before placing your order.');
    }

    $paymentMethod = (string) $this->request->getPost('payment_method');
    $paymentGateway = $this->request->getPost('payment_gateway');

    // Only Razorpay is implemented for online payments at this stage.
    if ($paymentMethod === 'online') {
        if ($paymentGateway !== 'razorpay') {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Currently, Razorpay is the supported online payment gateway.');
        }
    } elseif ($paymentMethod === 'cod') {
        $paymentGateway = null;
    } else {
        return redirect()->back()
            ->withInput()
            ->with('error', 'Invalid payment method.');
    }

    $addressId = (int) $this->request->getPost('address_id');

    if ($addressId <= 0) {
        return redirect()->back()
            ->with('error', 'Please select a delivery address.');
    }

    // Load the customer's real cart.
    [$mode, $buyNowProductId] = $this->checkoutContext();

    $cartItems = $this->getCheckoutItems($customerId, $mode, $buyNowProductId);

    if (empty($cartItems)) {
        return redirect()->to(site_url('checkout'))->with('error', 'Nothing to check out.');
    }

    // Validate cart quantities and calculate product totals from listing_price.
    $subtotal = 0.0;
    $includedShipping = 0.0;
    $sellingtotal = 0.0;

    foreach ($cartItems as $item) {
        $quantity = (int) ($item['quantity'] ?? 0);
        $price = (float) ($item['listing_price'] ?? 0);
        $sellingprice = (float) ($item['selling_price'] ?? 0);
        $allowance = (float) ($item['shipping_allowance'] ?? 0);
        $stock = (int) ($item['stock_quantity'] ?? 0);
        $minimum = max(1, (int) ($item['min_order_quantity'] ?? 1));

        if (
            $quantity < $minimum ||
            $price < 0 ||
            $allowance < 0 ||
            $stock < $quantity
        ) {
            return redirect()->back()
                ->with('error', 'A product in your cart has an invalid quantity or insufficient stock.');
        }

        // if (
        //     isset($item['status']) &&
        //     strtolower((string) $item['status']) !== 'active'
        // ) {
        //     return redirect()->back()
        //         ->with('error', 'A product in your cart is no longer available.');
        // }

        // if (
        //     isset($item['approval_status']) &&
        //     strtolower((string) $item['approval_status']) !== 'approved'
        // ) {
        //     return redirect()->back()
        //         ->with('error', 'A product in your cart is not approved for purchase.');
        // }

        $subtotal += $price * $quantity;
        $includedShipping += $allowance * $quantity;
        $sellingtotal += $sellingprice * $quantity;
    }

    $subtotal = round($subtotal, 2);
    $includedShipping = round($includedShipping, 2);
    $sellingtotal = round($sellingtotal, 2);

    $sellingwithincludedshipping = $sellingtotal + $includedShipping;

    if ($subtotal <= 0) {
        return redirect()->back()
            ->with('error', 'Invalid order subtotal.');
    }

    // Verify the address belongs to this customer.
    $address = $this->db
        ->table('ajobmart_customer_addresses')
        ->where('id', $addressId)
        ->where('customer_id', $customerId)
        ->get()
        ->getRowArray();

    if (!$address) {
        return redirect()->back()
            ->with('error', 'Invalid delivery address.');
    }

    // Recalculate shipping on the server using the saved address PIN.
    $shippingService = new ShippingQuoteService();

    $shippingResult = $shippingService->calculate(
        $cartItems,
        (string) $address['pincode']
    );

    // Invalid destination or invalid checkout input must still be rejected.
    if (empty($shippingResult['success'])) {
        return redirect()->back()
            ->with(
                'error',
                $shippingResult['message'] ?? 'Invalid delivery address.'
            );
    }

    // A pending-review shipment has no confirmed courier cost.
    // Ajobmart absorbs the eventual cost if no customer charge was collected.
    $shippingCharge = round(
        max(
            0,
            (float) ($shippingResult['total_customer_shipping'] ?? 0)
        ),
        2
    );

    $actualShipping = round(
        (float) ($shippingResult['total_actual_shipping'] ?? 0),
        2
    );

    $sellerShipments = $shippingResult['seller_shipments'] ?? [];

    if (empty($sellerShipments)) {
        return redirect()->back()
            ->with('error', 'Unable to prepare seller shipment records.');
    }

    // Coupon discount
    $user = $this->db
        ->table('ajobmart_users')
        ->select('total_coupon_amount')
        ->where('id', $customerId)
        ->get()
        ->getRowArray();

    $availableCashback = max(
        0,
        (float) ($user['total_coupon_amount'] ?? 0)
    );

    // 4. CALCULATE CASHBACK DISCOUNT

    $couponDiscount = $sellingtotal >= 100
        ? min($availableCashback, $sellingtotal / 6)
        : 0;

    $remainingCashback = max(
        0,
        $availableCashback - $couponDiscount
    );

    
    // Get current platform fee directly from database
    $platformSettings = $this->getPlatformFeeSettings();

    $platformFeeDisplay = $platformSettings['display_fee'];
    $platformFeeActive  = $platformSettings['is_active'];
    $platformFee        = $platformSettings['effective_fee'];

    // ========================================
    // WOW DISCOUNT CALCULATION
    // ========================================

    $wowDiscountRate = $paymentMethod === 'online' ? 20 : 10;

    $wowEligibleSubtotal = 0.0;
    $productWowDiscount = 0.0;
    $paymentWowDiscount = 0.0;

    foreach ($cartItems as $item) {

        // Only products with WOW offer enabled
        if ((int) ($item['wow_offer_applied'] ?? 0) !== 1) {
            continue;
        }

        $price = (float) ($item['listing_price'] ?? 0);
        $quantity = (int) ($item['quantity'] ?? 0);

        $wowEligibleSubtotal += $price * $quantity;

        // Product WOW discount: per-unit calculation
        $unitWowDiscount = floor(
            $price * $wowDiscountRate / 100
        );

        $productWowDiscount += $unitWowDiscount * $quantity;
    }

    // Separate payment-method WOW discount,
    // matching the checkout JavaScript calculation.
    $paymentWowDiscount = floor(
        $wowEligibleSubtotal * $wowDiscountRate / 100
    );

    $productWowDiscount = round($productWowDiscount, 2);
    $paymentWowDiscount = round($paymentWowDiscount, 2);

    // Total WOW discount
    $totalWowDiscount = round(
        $productWowDiscount,
        2
    );

    // Final payable amount after cashback and WOW discount
    $totalAmount = round(
        max(
            0,
            $subtotal +
            $shippingCharge +
            $platformFee -
            $couponDiscount -
            $productWowDiscount
        ),
        2
    );


    if ($totalAmount <= 0) {
        return redirect()->back()
            ->with('error', 'Invalid order amount.');
    }

    $orderNumber = 'AJM-' . date('Ymd') . '-'
        . strtoupper(bin2hex(random_bytes(4)));

    // Generate permanent, secure QR token for this order.
    $qrToken = bin2hex(random_bytes(32));

    // ------------------------------------------
    // GET CUSTOMER'S PERMANENT REFERRER
    // ------------------------------------------
    $buyerReferral = $this->db->table('ajobmart_users buyer')
        ->select([
            'referrer.id AS referrer_id',
            'referrer.user_id AS referrer_user_id',
            'referrer.name AS referrer_name'
        ])
        ->join(
            'ajobmart_users referrer',
            'referrer.id = buyer.referred_by_customer_id',
            'left'
        )
        ->where('buyer.id', $customerId)
        ->get()
        ->getRowArray();

    $referredByCustomerId = !empty($buyerReferral['referrer_id'])
        ? (int) $buyerReferral['referrer_id']
        : null;

    $referredByUserId = $buyerReferral['referrer_user_id'] ?? null;
    $referredByName = $buyerReferral['referrer_name'] ?? null;
    
    $orderData = [
        'order_number'       => $orderNumber,
        'user_id'            => $customerId,
        
        'referred_by_customer_id' => $referredByCustomerId,
        'referred_by_user_id'     => $referredByUserId,
        'referred_by_name'        => $referredByName,

        'address_id'         => $addressId,
        'subtotal'           => $subtotal,
        'shipping_charge'    => $shippingCharge,
        'actual_shipping'    => $actualShipping,
        'included_shipping'  => $includedShipping,
        'cashback_deduct'    => $couponDiscount,
        'platform_fee'       => $platformFee,
        'total_amount'       => $totalAmount,
        'payment_method'     => $paymentMethod,
        'payment_gateway'    => $paymentGateway,
        'payment_status'     => 'pending',
        'order_status' => $paymentMethod === 'cod'
            ? 'confirmed'
            : 'pending_payment',
        'wow_eligible_subtotal' => $wowEligibleSubtotal,
        'product_wow_discount' => $productWowDiscount,
        'payment_wow_discount' => $paymentWowDiscount,
        'wow_discount_rate' => $wowDiscountRate,
        'qr_token' => $qrToken,
    ];

    // echo '<pre>'; print_r($shippingResult['seller_shipments']); die;


    $orderId = $this->orderModel->createOrderWithItems(
        $orderData,
        $cartItems,
        $shippingResult['seller_shipments']
    );



    if (!$orderId) {
        return redirect()->back()
            ->with('error', 'Unable to create your order. Please try again.');
    }

    // COD: confirm order, deduct cashback and clear cart.
    if ($paymentMethod === 'cod') {

        $this->db->transBegin();

        try {

            // 1. Confirm COD order
            $updated = $this->orderModel->updateOrder($orderId, [
                'payment_status' => 'pending',
                'order_status'   => 'confirmed',
            ]);

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to confirm COD order.'
                );
            }

            // 2. Deduct cashback for COD order
            $cashbackBalanceAfter = null;

            if ($couponDiscount > 0) {

                // Add order ID for cashback transaction
                $cashbackOrder = $orderData;
                $cashbackOrder['id'] = $orderId;

                $cashbackBalanceAfter = $this->deductOrderCashback(
                    $cashbackOrder,
                    $customerId,
                    null
                );
            }

            // 3. Clear customer cart
            $cartCleared = $this->cartModel->removeCustomerProducts(
                $customerId,
                array_column($cartItems, 'product_id')
            );

            if (!$cartCleared) {
                throw new \RuntimeException(
                    'Unable to clear customer cart.'
                );
            }

            // 4. Validate transaction
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException(
                    'COD order transaction failed.'
                );
            }

            // 5. Commit transaction
            $this->db->transCommit();

            // 6. Update cashback session after successful commit
            if ($cashbackBalanceAfter !== null) {

                session()->set(
                    'ajobmart_customer_coupon_amount',
                    $cashbackBalanceAfter
                );
            }

                        // 7. Push notification (after commit; must never break the order)
            try {
                (new \App\Libraries\PushService())->sendToUser($customerId, [
                    'title' => 'Order placed',
                    'body'  => 'Your COD order ' . $orderNumber . ' of ₹'
                               . number_format($totalAmount, 2) . ' is confirmed.',
                    'url'   => '/my-orders',
                    'tag'   => 'order-' . $orderNumber,
                ]);
            } catch (\Throwable $pushError) {
                log_message('error', 'Order push failed: ' . $pushError->getMessage());
            }

            return redirect()->to(site_url('my-orders'))
                ->with(
                    'success',
                    'Your COD order has been placed successfully.'
                );

        } catch (\Throwable $e) {

            $this->db->transRollback();

            log_message(
                'error',
                'COD order confirmation failed: ' . $e->getMessage()
            );

            return redirect()->to(site_url('checkout'))
                ->with(
                    'error',
                    'Unable to confirm your COD order.'
                );
        }
    }


    // Razorpay: create the gateway order.
    try {
        $keyId = trim((string) env('RAZORPAY_KEY_ID'));
        $keySecret = trim((string) env('RAZORPAY_KEY_SECRET'));

        if ($keyId === '' || $keySecret === '') {
            throw new \RuntimeException('Razorpay credentials are missing.');
        }

        $amountInPaise = (int) round($totalAmount * 100);

        $razorpayOrder = $this->razorpayApi()->order->create([
            'receipt' => $orderNumber,
            'amount' => $amountInPaise,
            'currency' => 'INR',
            'notes' => [
                'internal_order_id' => (string) $orderId,
                'order_number' => $orderNumber,
            ],
        ]);

        $razorpayOrderId = (string) $razorpayOrder['id'];

        if ($razorpayOrderId === '') {
            throw new \RuntimeException('Razorpay did not return an order ID.');
        }

        $this->db->transBegin();

        $updated = $this->orderModel->updateOrder($orderId, [
            'razorpay_order_id' => $razorpayOrderId,
        ]);

        $paymentAttemptId = $this->orderModel->addPaymentAttempt([
            'order_id' => $orderId,
            'payment_gateway' => 'razorpay',
            'gateway_order_id' => $razorpayOrderId,
            'amount' => $totalAmount,
            'currency' => 'INR',
            'payment_status' => 'pending',
        ]);

        if (
            !$updated ||
            !$paymentAttemptId ||
            $this->db->transStatus() === false
        ) {
            throw new \RuntimeException('Unable to save Razorpay payment details.');
        }

        $this->db->transCommit();

        return $this->view('checkout/razorpay', [
            'keyId' => $keyId,
            'razorpayOrderId' => $razorpayOrderId,
            'internalOrderId' => $orderId,
            'paymentAttemptId' => $paymentAttemptId,
            'amount' => $amountInPaise,
            'customerName' => session('ajobmart_customer_name'),
            'customerEmail' => session('ajobmart_customer_email'),
            'customerMobile' => session('ajobmart_customer_mobile'),
        ]);
    } catch (\Throwable $e) {

        // Roll back any active Razorpay database transaction.
        if ($this->db->transStatus() !== false) {
            $this->db->transRollback();
        }

        // Cancel the unpaid order and restore deducted stock.
        $restored = $this->orderModel->cancelUnpaidOrderAndRestoreStock(
            (int) $orderId,
            'failed'
        );

        if (!$restored) {
            log_message(
                'error',
                'Unable to restore stock for Razorpay order ID: ' . $orderId
            );
        }

        log_message(
            'error',
            'Razorpay initiation failed for order '
            . $orderId . ': ' . $e->getMessage()
        );

        return redirect()->to(site_url('checkout'))
            ->with('error', 'Unable to initiate Razorpay payment. Please try again.');
    }
}


public function verifyRazorpayPayment()
{
    $customerId = (int) session('ajobmart_customer_db_id');

    if (
        $customerId <= 0 ||
        !session('ajobmart_customer_logged_in')
    ) {
        return redirect()->to(site_url('login'))
            ->with('error', 'Please log in to verify your payment.');
    }

    $paymentId = trim((string) $this->request->getPost('razorpay_payment_id'));
    $razorpayOrderId = trim((string) $this->request->getPost('razorpay_order_id'));
    $signature = trim((string) $this->request->getPost('razorpay_signature'));
    $internalOrderId = (int) $this->request->getPost('internal_order_id');

    if (
        $paymentId === '' ||
        $razorpayOrderId === '' ||
        $signature === '' ||
        $internalOrderId <= 0
    ) {
        return redirect()->to(site_url('checkout/payment-failed'))
            ->with('error', 'Invalid payment response.');
    }

    $order = $this->orderModel->getCustomerOrder(
        $internalOrderId,
        $customerId
    );

    if (!$order) {
        return redirect()->to(site_url('checkout/payment-failed'))
            ->with('error', 'Order not found.');
    }

    // Do not accept a gateway order ID supplied only by the browser.
    if (
        empty($order['razorpay_order_id']) ||
        !hash_equals(
            (string) $order['razorpay_order_id'],
            $razorpayOrderId
        )
    ) {
        return redirect()->to(site_url('checkout/payment-failed'))
            ->with('error', 'Payment order mismatch.');
    }

    // Find the matching payment attempt saved on the server.
    $paymentAttempt = $this->db
        ->table('ajobmart_order_payments')
        ->where('order_id', $internalOrderId)
        ->where('payment_gateway', 'razorpay')
        ->where('gateway_order_id', $razorpayOrderId)
        ->orderBy('id', 'DESC')
        ->get()
        ->getRowArray();

    if (!$paymentAttempt) {
        return redirect()->to(site_url('checkout/payment-failed'))
            ->with('error', 'Payment attempt not found.');
    }

    // Idempotency: don't process a previously paid order again.
    if (
        ($order['payment_status'] ?? '') === 'paid' &&
        !empty($order['razorpay_payment_id']) &&
        hash_equals((string) $order['razorpay_payment_id'], $paymentId)
    ) {
        return redirect()->to(site_url('checkout/payment-success'));
    }

    try {
        $api = $this->razorpayApi();

        $api->utility->verifyPaymentSignature([
            'razorpay_order_id' => $razorpayOrderId,
            'razorpay_payment_id' => $paymentId,
            'razorpay_signature' => $signature,
        ]);

        // Fetch the payment from Razorpay, not from browser-submitted values.
        $payment = $api->payment->fetch($paymentId);

        $gatewayPaymentOrderId = (string) ($payment['order_id'] ?? '');
        $gatewayAmount = (int) ($payment['amount'] ?? 0);
        $gatewayCurrency = strtoupper((string) ($payment['currency'] ?? ''));
        $gatewayStatus = strtolower((string) ($payment['status'] ?? ''));

        $expectedAmount = (int) round(
            ((float) $order['total_amount']) * 100
        );

        if (!hash_equals($razorpayOrderId, $gatewayPaymentOrderId)) {
            throw new \RuntimeException('Payment belongs to another Razorpay order.');
        }

        if ($gatewayAmount !== $expectedAmount) {
            throw new \RuntimeException('Payment amount mismatch.');
        }

        if ($gatewayCurrency !== 'INR') {
            throw new \RuntimeException('Payment currency mismatch.');
        }

        if ($gatewayStatus !== 'captured') {
            throw new \RuntimeException('Payment has not been captured.');
        }

        // Update order, payment attempt and cart in one database transaction.
        $this->db->transBegin();

        try {

        // 1. GET CASHBACK DEDUCTION SAVED IN THIS ORDER

        $cashbackDeduct = round(
            max(0, (float) ($order['cashback_deduct'] ?? 0)),
            2
        );

        // 2. DEDUCT CASHBACK ONLY AFTER SUCCESSFUL PAYMENT

        if ($cashbackDeduct > 0) {

            $cashbackBalanceAfter = $this->deductOrderCashback(
                $order,
                $customerId,
                $paymentId
            );
        }


        // 3. UPDATE ORDER STATUS

        $orderUpdated = $this->orderModel->updateOrder($internalOrderId, [
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
            'razorpay_payment_id' => $paymentId,
        ]);

        // 4. UPDATE PAYMENT ATTEMPT

        $attemptUpdated = $this->orderModel->updatePaymentAttempt(
            (int) $paymentAttempt['id'],
            [
                'gateway_payment_id' => $paymentId,
                'payment_status' => 'paid',
                'failure_reason' => null,
            ]
        );

        // 5. CLEAR CUSTOMER CART

        $orderProductIds = array_column(
            $this->orderModel->getOrderItems($internalOrderId), 'product_id'
        );
        $cartCleared = $this->cartModel->removeCustomerProducts($customerId, $orderProductIds);

        if (
            !$orderUpdated ||
            !$attemptUpdated ||
            !$cartCleared ||
            $this->db->transStatus() === false
        ) {
            throw new \RuntimeException(
                'Unable to finalize paid order.'
            );
        }

        // 6. COMMIT EVERYTHING

        $this->db->transCommit();

        // Update cashback session only when cashback was deducted.

        if ($cashbackDeduct > 0) {

            session()->set(
                'ajobmart_customer_coupon_amount',
                $cashbackBalanceAfter
            );
        }

                // Push notification (after commit; must never break the order)
        try {
            (new \App\Libraries\PushService())->sendToUser($customerId, [
                'title' => 'Payment received',
                'body'  => 'Payment received for order ' . $order['order_number']
                           . '. Your order is confirmed.',
                'url'   => '/my-orders',
                'tag'   => 'order-' . $order['order_number'],
            ]);
        } catch (\Throwable $pushError) {
            log_message('error', 'Payment push failed: ' . $pushError->getMessage());
        }

        return redirect()->to(site_url('checkout/payment-success'));
            } catch (\Throwable $e) {

        $this->db->transRollback();

        throw $e;
    }
    } catch (\Throwable $e) {
        $this->db->transRollback();

        log_message(
            'error',
            'Razorpay verification failed for order '
            . $internalOrderId . ': ' . $e->getMessage()
        );

        return redirect()->to(site_url('checkout/payment-failed'))
            ->with('error', 'Payment verification failed. If money was deducted, please contact support.');
    }
}


/**
 * Deduct cashback and save its transaction history.
 *
 * IMPORTANT:
 * Call this method only inside an active database transaction.
 *
 * @return float Updated cashback balance.
 */
private function deductOrderCashback(
    array $order,
    int $customerId,
    ?string $paymentId = null
): float {
    $orderId = (int) ($order['id'] ?? 0);

    $amount = round(
        max(0, (float) ($order['cashback_deduct'] ?? 0)),
        2
    );

    if ($orderId <= 0 || $customerId <= 0) {
        throw new \RuntimeException('Invalid cashback transaction reference.');
    }

    // No cashback deduction required.
    if ($amount <= 0) {
        return 0.00;
    }

    // Prevent duplicate cashback deductions for this order.
    $existingTransaction = $this->db
        ->table('ajobmart_cashback_transactions')
        ->where('order_id', $orderId)
        ->where('transaction_type', 'debit')
        ->get()
        ->getRowArray();

    if ($existingTransaction) {
        return (float) $existingTransaction['balance_after'];
    }

    // Lock the customer's cashback balance.
    $user = $this->db->query(
        "SELECT total_coupon_amount
         FROM ajobmart_users
         WHERE id = ?
         FOR UPDATE",
        [$customerId]
    )->getRowArray();

    if (!$user) {
        throw new \RuntimeException('Customer cashback account not found.');
    }

    $balanceBefore = round(
        max(0, (float) $user['total_coupon_amount']),
        2
    );

    if ($balanceBefore < $amount) {
        throw new \RuntimeException('Insufficient cashback balance.');
    }

    $balanceAfter = round($balanceBefore - $amount, 2);

    // Update the customer's cashback balance.
    $updated = $this->db
        ->table('ajobmart_users')
        ->where('id', $customerId)
        ->update([
            'total_coupon_amount' => $balanceAfter
        ]);

    if (!$updated || $this->db->transStatus() === false) {
        throw new \RuntimeException('Unable to update cashback balance.');
    }

    // Insert cashback transaction history.
    $inserted = $this->db
        ->table('ajobmart_cashback_transactions')
        ->insert([
            'user_id'            => $customerId,
            'order_id'           => $orderId,
            'order_number'       => $order['order_number'],
            'transaction_type'   => 'debit',
            'amount'             => $amount,
            'balance_before'     => $balanceBefore,
            'balance_after'      => $balanceAfter,
            'payment_gateway'    => $order['payment_gateway'] ?? null,
            'gateway_payment_id' => $paymentId,
            'description'        => 'Cashback redeemed against order ' .
                                    $order['order_number'],
        ]);

    if (!$inserted || $this->db->transStatus() === false) {
        throw new \RuntimeException('Unable to save cashback transaction.');
    }

    return $balanceAfter;
}


public function paymentSuccess()
{
    return view('checkout/payment_success');
}

public function paymentFailed()
{
    return view('checkout/payment_failed');
}


}
