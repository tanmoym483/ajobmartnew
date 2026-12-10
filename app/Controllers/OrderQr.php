<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\Exceptions\PageNotFoundException;
use App\Models\OrderModel;

class OrderQr extends BaseController
{
    protected OrderModel $orderModel;
    protected $db;

    public function __construct()
    {
        $this->orderModel = new OrderModel();
        $this->db = \Config\Database::connect();
    }

    /**
     * Display order and purchased product details
     * when the customer scans the QR code.
     */
    public function details(string $token)
    {
        $token = trim($token);

        // QR token must be a 64-character hexadecimal string.
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            throw PageNotFoundException::forPageNotFound();
        }

        // Find order using its unique QR token.
        $order = $this->db->table('ajobmart_orders')
            ->where('qr_token', $token)
            ->get()
            ->getRowArray();

        if (!$order) {
            throw PageNotFoundException::forPageNotFound(
                'Order not found.'
            );
        }

        $orderId = (int) $order['id'];

        // Get purchased products using your OrderModel method.
        $items = $this->orderModel->getOrderItems($orderId);

        // Get customer information.
        $customer = [];

        if (!empty($order['user_id'])) {
            $customer = $this->db->table('ajobmart_users')
                ->where('id', (int) $order['user_id'])
                ->get()
                ->getRowArray() ?? [];
        }

        $customerName = $customer['name']
            ?? $customer['full_name']
            ?? 'Customer';

        $mobile = (string) (
            $customer['mobile']
            ?? $customer['mobile_number']
            ?? ''
        );

        // Mask mobile number for privacy.
        $maskedMobile = '';

        if ($mobile !== '') {
            $lastFour = substr($mobile, -4);

            $maskedMobile = str_repeat(
                '*',
                max(0, strlen($mobile) - 4)
            ) . $lastFour;
        }

        // Prepare order status.
        $orderStatus = ucwords(
            str_replace(
                '_',
                ' ',
                (string) ($order['order_status'] ?? 'pending')
            )
        );

        $paymentStatus = ucwords(
            str_replace(
                '_',
                ' ',
                (string) ($order['payment_status'] ?? 'pending')
            )
        );

        return view('orders/qr_details', [
            'order'         => $order,
            'items'         => $items,
            'customerName'  => $customerName,
            'maskedMobile'  => $maskedMobile,
            'orderStatus'   => $orderStatus,
            'paymentStatus' => $paymentStatus,
        ]);
    }
}
