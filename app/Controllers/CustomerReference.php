<?php

namespace App\Controllers;
use App\Controllers\BaseController;

class CustomerReference extends BaseController
{
    protected $layout = 'layouts/default_customer_reference';

    public function index()
    {
        // Check customer login
        if (!session()->get('ajobmart_customer_logged_in')) {
            return redirect()->to(site_url('/'));
        }

        // Get logged-in customer's database ID
        $customerDbId = (int) session()->get('ajobmart_customer_db_id');

        if ($customerDbId <= 0) {
            return redirect()->to(site_url('/'));
        }

        $db = \Config\Database::connect();

        // Verify reference approval directly from database
        $customer = $db->table('ajobmart_users')
            ->select('id, name, reference_status')
            ->where('id', $customerDbId)
            ->get()
            ->getRowArray();

        if (
            !$customer ||
            strtolower(trim($customer['reference_status'] ?? '')) !== 'approved'
        ) {
            return redirect()->to(site_url('/'));
        }

        // Fetch all customers referred by this customer
        $referredCustomers = $db->table('ajobmart_users')
            ->select('id, user_id, name, mobile, email, status, email_verified, created_at')
            ->where('referred_by_customer_id', $customerDbId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        
        // Fetch paid purchase summaries for referred customers
        $summaryRows = $db->table('ajobmart_orders o')
            ->select("
                o.user_id,
                COUNT(DISTINCT o.id) AS paid_orders,
                COALESCE(SUM(oi.quantity), 0) AS products_purchased,
                COALESCE(SUM(oi.line_total), 0) AS product_spend
            ", false)
            ->join(
                'ajobmart_order_items oi',
                'oi.order_id = o.id',
                'left'
            )
            ->whereIn('o.payment_status', ['paid', 'pending'])
            ->whereIn(
                'o.user_id',
                array_column($referredCustomers, 'id') ?: [0]
            )
            ->groupBy('o.user_id')
            ->get()
            ->getResultArray();

        $purchaseSummary = [];

        foreach ($summaryRows as $row) {
            $purchaseSummary[$row['user_id']] = $row;
        }


        $data = [
            'pageTitle' => 'Reference Customers',
            'referredCustomers' => $referredCustomers,
            'totalReferred' => count($referredCustomers),
            'purchaseSummary' => $purchaseSummary,
        ];

        return $this->view('customer/reference_customers', $data);
    }


    public function purchases($referredCustomerId)
    {
        if (!session()->get('ajobmart_customer_logged_in')) {
            return redirect()->to(site_url('/'));
        }

        $customerDbId = (int) session()->get('ajobmart_customer_db_id');

        $db = \Config\Database::connect();

        // Verify referring customer is approved
        $referrer = $db->table('ajobmart_users')
            ->where('id', $customerDbId)
            ->where('reference_status', 'approved')
            ->get()
            ->getRowArray();

        if (!$referrer) {
            return redirect()->to(site_url('/'));
        }

        // Verify this customer was referred by the logged-in customer
        $referredCustomer = $db->table('ajobmart_users')
            ->where('id', (int) $referredCustomerId)
            ->where('referred_by_customer_id', $customerDbId)
            ->get()
            ->getRowArray();

        if (!$referredCustomer) {
            return redirect()->to(site_url('my-reference-customers'));
        }

        // Get purchased products from paid orders
                
        $purchases = $db->table('ajobmart_order_items oi')
            ->select("
                oi.order_id,
                oi.product_id,
                oi.product_name,
                oi.quantity,
                oi.unit_price,
                oi.line_total,

                COALESCE(
                    slb.admin_status,
                    sof.seller_status,
                    'new'
                ) AS delivery_status,

                slb.consignment_number,
                slb.booking_service,
                slb.updated_at AS shipping_updated_at,

                o.created_at AS order_date
            ")
            ->join(
                'ajobmart_orders o',
                'o.id = oi.order_id'
            )
            ->join(
                'ajobmart_products p',
                'p.id = oi.product_id',
                'left'
            )
            ->join(
                'ajobmart_shipping_label_bookings slb',
                'slb.order_id = o.id AND slb.seller_id = p.seller_id',
                'left'
            )
            ->join(
                'ajobmart_seller_order_fulfillments sof',
                'sof.order_id = o.id AND sof.seller_id = p.seller_id',
                'left'
            )
            ->where('o.user_id', (int) $referredCustomerId)
            ->whereIn('o.payment_status', ['paid', 'pending'])
            ->orderBy('o.created_at', 'DESC')
            ->get()
            ->getResultArray();


        $totalQuantity = 0;
        $totalProductSpend = 0;

        foreach ($purchases as $item) {
            $totalQuantity += (int) $item['quantity'];
            $totalProductSpend += (float) $item['line_total'];
        }

        $data = [
            'pageTitle'          => 'Customer Purchase Details',
            'referredCustomer'   => $referredCustomer,
            'purchases'          => $purchases,
            'totalQuantity'      => $totalQuantity,
            'totalProductSpend'  => $totalProductSpend,
        ];

        return $this->view(
            'customer/reference_customer_purchases',
            $data
        );
    }

}
