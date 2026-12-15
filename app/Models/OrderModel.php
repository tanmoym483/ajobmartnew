<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table = 'ajobmart_orders';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;

    protected $allowedFields = [
        'order_number',
        'user_id',
        'referred_by_customer_id',
        'referred_by_user_id',
        'referred_by_name',
        'address_id',
        'subtotal',
        'shipping_charge',
        'actual_shipping',
        'cashback_deduct',
        'platform_fee',
        'included_shipping',
        'total_amount',

        // WOW discount details
        'wow_eligible_subtotal',
        'product_wow_discount',
        'payment_wow_discount',
        'wow_discount_rate',

        'purchase_type',

        'payment_method',
        'payment_gateway',
        'payment_status',
        'order_status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'stock_deducted',
        'stock_restored',
        'qr_token',
    ];

    protected $useTimestamps = true;

    /**
     * Create order, insert items, insert shipments
     * and deduct stock in ONE transaction.
     */
    public function createOrderWithItems(
        array $orderData,
        array $cartItems,
        array $shipments = []
    ): int|false {

        $db = $this->db;

        $db->transBegin();

        try {

            if (empty($cartItems)) {
                throw new \RuntimeException('Order items are empty.');
            }

            // Initialize stock tracking.
            $orderData['stock_deducted'] = 0;
            $orderData['stock_restored'] = 0;

            // 1. CREATE ORDER
            if (!$this->insert($orderData)) {
                throw new \RuntimeException('Order insert failed.');
            }

            $orderId = (int) $this->getInsertID();

            if ($orderId <= 0) {
                throw new \RuntimeException('Invalid order ID.');
            }

            // 2. INSERT ORDER ITEMS
            foreach ($cartItems as $item) {

                $productId = (int) ($item['product_id'] ?? 0);
                $quantity  = (int) ($item['quantity'] ?? 0);
                $price     = (float) ($item['listing_price'] ?? 0);
                $allowance = (float) ($item['shipping_allowance'] ?? 0);

                if (
                    $productId <= 0 ||
                    $quantity <= 0 ||
                    $price < 0 ||
                    $allowance < 0
                ) {
                    throw new \RuntimeException('Invalid order item.');
                }

                // Get seller and selling price from the actual product record.
                $product = $db->table('ajobmart_products')
                    ->select('id, seller_id, selling_price')
                    ->where('id', $productId)
                    ->get()
                    ->getRowArray();

                if (!$product || (int) $product['seller_id'] <= 0) {
                    throw new \RuntimeException(
                        'Product seller information is missing for product ID: ' . $productId
                    );
                }

                $sellerId = (int) $product['seller_id'];
                $sellerEarningPrice = (float) $product['selling_price'];

                if ($sellerEarningPrice < 0) {
                    throw new \RuntimeException('Invalid seller earning price.');
                }

                $inserted = $db->table('ajobmart_order_items')
                    ->insert([
                        'order_id'                  => $orderId,
                        'product_id'                => $productId,
                        'seller_id'                 => $sellerId,
                        'product_name'              => (string) (
                            $item['product_name'] ?? 'Product'
                        ),
                        'product_image'             => (string) (
                            $item['image_path'] ?? ''
                        ),
                        'quantity'                  => $quantity,

                        // Existing customer-facing order price
                        'unit_price'                => $price,
                        'unit_shipping_allowance'   => $allowance,
                        'line_total'                => round($price * $quantity, 2),

                        // Seller earning snapshot
                        'seller_earning_unit_price' => $sellerEarningPrice,
                    ]);

                if (!$inserted) {
                    throw new \RuntimeException(
                        'Unable to insert order item for product ID: ' . $productId
                    );
                }
            }

            // 2A. CREATE SELLER PAYMENT RECORDS
            $sellerEarnings = $db->table('ajobmart_order_items')
                ->select(
                    'seller_id, SUM(seller_earning_unit_price * quantity) AS payout_amount',
                    false
                )
                ->where('order_id', $orderId)
                ->groupBy('seller_id')
                ->get()
                ->getResultArray();

            foreach ($sellerEarnings as $earning) {

                $db->table('ajobmart_seller_payouts')->insert([
                    'seller_id'      => (int) $earning['seller_id'],
                    'order_id'       => $orderId,
                    'payout_amount'  => round((float) $earning['payout_amount'], 2),
                    'payment_status' => 'pending',
                    'created_at'     => date('Y-m-d H:i:s'),
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);

                if ($db->affectedRows() !== 1) {
                    throw new \RuntimeException(
                        'Unable to create seller payment record.'
                    );
                }
            }

            // 3. DEDUCT PRODUCT STOCK
            foreach ($cartItems as $item) {

                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];

                // Atomic deduction: stock cannot become negative.
                $db->table('ajobmart_products')
                    ->set(
                        'stock_quantity',
                        'stock_quantity - ' . $quantity,
                        false
                    )
                    ->set('updated_at', date('Y-m-d H:i:s'))
                    ->where('id', $productId)
                    ->where('stock_quantity >=', $quantity)
                    ->update();

                if ($db->affectedRows() !== 1) {
                    throw new \RuntimeException(
                        'Insufficient stock for product ID: ' . $productId
                    );
                }
            }

            // 4. MARK STOCK AS DEDUCTED
            $updated = $db->table('ajobmart_orders')
                ->where('id', $orderId)
                ->update([
                    'stock_deducted' => 1
                ]);

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to update stock deduction status.'
                );
            }

            // 5. INSERT SELLER SHIPMENTS

            // Get actual seller IDs from the inserted order items.
            $actualSellerRows = $db->table('ajobmart_order_items')
                ->select('seller_id')
                ->where('order_id', $orderId)
                ->groupBy('seller_id')
                ->get()
                ->getResultArray();

            $actualSellerIds = array_map(
                static fn($row) => (int) $row['seller_id'],
                $actualSellerRows
            );

            if (empty($actualSellerIds)) {
                throw new \RuntimeException(
                    'No sellers found for this order.'
                );
            }

            // Every seller must have exactly one shipment.
            if (count($shipments) !== count($actualSellerIds)) {
                throw new \RuntimeException(
                    'Every seller must have exactly one shipment record.'
                );
            }

            $shipmentSellerIds = [];

            foreach ($shipments as $shipment) {

                $sellerId = (int) ($shipment['seller_id'] ?? 0);

                if (
                    $sellerId <= 0 ||
                    !in_array($sellerId, $actualSellerIds, true) ||
                    in_array($sellerId, $shipmentSellerIds, true)
                ) {
                    throw new \RuntimeException(
                        'Invalid or duplicate seller shipment.'
                    );
                }

                $shipmentSellerIds[] = $sellerId;

                $originPin = trim(
                    (string) ($shipment['origin_pincode'] ?? '')
                );

                $destinationPin = trim(
                    (string) ($shipment['destination_pincode'] ?? '')
                );

                if (
                    !preg_match('/^[1-9][0-9]{5}$/', $originPin) ||
                    !preg_match('/^[1-9][0-9]{5}$/', $destinationPin)
                ) {
                    throw new \RuntimeException(
                        'Invalid shipment PIN code for seller ID: ' . $sellerId
                    );
                }

                $weightGrams = (int) ($shipment['weight_grams'] ?? 0);
                $itemQuantity = (int) ($shipment['item_quantity'] ?? 0);

                if ($weightGrams <= 0 || $itemQuantity <= 0) {
                    throw new \RuntimeException(
                        'Invalid shipment weight or quantity for seller ID: ' . $sellerId
                    );
                }

                $courierCode = strtolower(trim(
                    (string) ($shipment['courier_code'] ?? '')
                ));

                $courierName = trim(
                    (string) ($shipment['courier_name'] ?? '')
                );

                $courierStatus = $shipment['courier_status']
                    ?? ($courierCode !== '' ? 'courier_selected' : 'pending_review');

                $allowedCourierStatuses = [
                    'courier_selected',
                    'pending_review',
                ];

                if (!in_array($courierStatus, $allowedCourierStatuses, true)) {
                    throw new \RuntimeException(
                        'Invalid courier selection status.'
                    );
                }

                $allowedCouriers = [
                    'dtdc',
                    'shadowfax',
                    'india_post',
                ];

                if ($courierStatus === 'courier_selected') {

                    if (
                        $courierCode === '' ||
                        !in_array($courierCode, $allowedCouriers, true)
                    ) {
                        throw new \RuntimeException(
                            'Invalid selected courier for seller ID: ' . $sellerId
                        );
                    }

                } else {

                    // Pending-review shipments must not have a selected courier.
                    $courierCode = '';
                    $courierName = '';
                }

                $actualShipping = (float) (
                    $shipment['actual_shipping'] ?? 0
                );

                $shippingAllowance = (float) (
                    $shipment['shipping_allowance'] ?? 0
                );

                $customerShipping = (float) (
                    $shipment['customer_shipping'] ?? 0
                );

                if (
                    !is_finite($actualShipping) ||
                    !is_finite($shippingAllowance) ||
                    !is_finite($customerShipping) ||
                    $actualShipping < 0 ||
                    $shippingAllowance < 0 ||
                    $customerShipping < 0 ||
                    $customerShipping > $actualShipping
                ) {
                    throw new \RuntimeException(
                        'Invalid shipping amounts for seller ID: ' . $sellerId
                    );
                }

                $quoteOutcomes = $shipment['quote_outcomes'] ?? [];

                $quoteOutcomesJson = json_encode(
                    $quoteOutcomes,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                if ($quoteOutcomesJson === false) {
                    throw new \RuntimeException(
                        'Unable to encode courier quote outcomes.'
                    );
                }

                $insertData = [
                    'order_id' => $orderId,
                    'seller_id' => $sellerId,

                    'origin_pincode' => $originPin,
                    'destination_pincode' => $destinationPin,

                    'weight_grams' => $weightGrams,
                    'item_quantity' => $itemQuantity,

                    'courier_code' => $courierCode !== ''
                        ? $courierCode
                        : null,

                    'courier_name' => $courierName !== ''
                        ? $courierName
                        : null,

                    'selection_reason' => $shipment['selection_reason'] ?? null,

                    'zone_code' => $shipment['zone_code'] ?? null,

                    'courier_status' => $courierStatus,

                    'quote_outcomes' => $quoteOutcomesJson,

                    'awb_number' => null,
                    'booking_status' => 'not_booked',

                    'actual_shipping' => round($actualShipping, 2),

                    'shipping_allowance' => round(
                        $shippingAllowance,
                        2
                    ),

                    'customer_shipping' => round(
                        $customerShipping,
                        2
                    ),
                ];

                if (!$db->table('ajobmart_order_shipments')->insert($insertData)) {
                    throw new \RuntimeException(
                        'Unable to insert shipment for seller ID: ' . $sellerId
                    );
                }
            }

            // Final verification: no seller shipment can be missing.
            $missingSellerIds = array_diff(
                $actualSellerIds,
                $shipmentSellerIds
            );

            if (!empty($missingSellerIds)) {
                throw new \RuntimeException(
                    'Shipment information is missing for one or more sellers.'
                );
            }



            // 6. CHECK AND COMMIT
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Order transaction failed.');
            }

            $db->transCommit();

            return $orderId;

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Create Ajobmart order failed: ' . $e->getMessage()
            );

            return false;
        }
    }

    /**
     * Restore stock for a cancelled, unpaid order.
     *
     * The order status and stock restoration are updated
     * in the same transaction.
     */
    public function cancelUnpaidOrderAndRestoreStock(
        int $orderId,
        string $paymentStatus = 'failed'
    ): bool {

        $db = $this->db;

        $db->transBegin();

        try {

            $order = $db->query(
                "SELECT id, payment_status, order_status,
                        stock_deducted, stock_restored
                 FROM ajobmart_orders
                 WHERE id = ?
                 FOR UPDATE",
                [$orderId]
            )->getRowArray();

            if (!$order) {
                throw new \RuntimeException('Order not found.');
            }

            // Never use this method for paid orders.
            if (strtolower((string) $order['payment_status']) === 'paid') {
                throw new \RuntimeException(
                    'Paid orders require a separate refund and cancellation process.'
                );
            }

            // Already cancelled: no second restoration.
            if (strtolower((string) $order['order_status']) === 'cancelled') {

                if ((int) $order['stock_restored'] === 1) {
                    $db->transCommit();
                    return true;
                }
            }

            // Restore stock only if it was deducted.
            if (
                (int) $order['stock_deducted'] === 1 &&
                (int) $order['stock_restored'] === 0
            ) {

                $items = $db->table('ajobmart_order_items')
                    ->where('order_id', $orderId)
                    ->get()
                    ->getResultArray();

                if (empty($items)) {
                    throw new \RuntimeException('Order items not found.');
                }

                foreach ($items as $item) {

                    $productId = (int) $item['product_id'];
                    $quantity = (int) $item['quantity'];

                    if ($productId <= 0 || $quantity <= 0) {
                        throw new \RuntimeException('Invalid order item.');
                    }

                    $db->table('ajobmart_products')
                        ->set(
                            'stock_quantity',
                            'stock_quantity + ' . $quantity,
                            false
                        )
                        ->set('updated_at', date('Y-m-d H:i:s'))
                        ->where('id', $productId)
                        ->update();

                    if ($db->affectedRows() !== 1) {
                        throw new \RuntimeException(
                            'Unable to restore stock for product ID: ' . $productId
                        );
                    }
                }

                $restored = $db->table('ajobmart_orders')
                    ->where('id', $orderId)
                    ->where('stock_restored', 0)
                    ->update([
                        'stock_restored' => 1
                    ]);

                if (!$restored) {
                    throw new \RuntimeException(
                        'Unable to mark stock as restored.'
                    );
                }
            }

            // Cancel the order.
            $cancelled = $db->table('ajobmart_orders')
                ->where('id', $orderId)
                ->update([
                    'order_status' => 'cancelled',
                    'payment_status' => $paymentStatus,
                ]);

            if (!$cancelled || $db->transStatus() === false) {
                throw new \RuntimeException('Unable to cancel order.');
            }

            $db->transCommit();

            return true;

        } catch (\Throwable $e) {

            $db->transRollback();

            log_message(
                'error',
                'Order cancellation / stock restoration failed for order '
                . $orderId . ': ' . $e->getMessage()
            );

            return false;
        }
    }

    public function addPaymentAttempt(array $paymentData): int|false
    {
        if (!$this->db->table('ajobmart_order_payments')->insert($paymentData)) {
            return false;
        }

        return (int) $this->db->insertID();
    }

    public function updatePaymentAttempt(
        int $paymentAttemptId,
        array $data
    ): bool {

        return $this->db->table('ajobmart_order_payments')
            ->where('id', $paymentAttemptId)
            ->update($data);
    }

    public function updateOrder(int $orderId, array $data): bool
    {
        return $this->update($orderId, $data);
    }

    public function getCustomerOrder(
        int $orderId,
        int $customerId
    ): ?array {

        return $this->where('id', $orderId)
            ->where('user_id', $customerId)
            ->first();
    }

    public function getOrderItems(int $orderId): array
    {
        return $this->db->table('ajobmart_order_items')
            ->where('order_id', $orderId)
            ->get()
            ->getResultArray();
    }

    public function getOrderShipments(int $orderId): array
    {
        return $this->db->table('ajobmart_order_shipments')
            ->where('order_id', $orderId)
            ->get()
            ->getResultArray();
    }
}
