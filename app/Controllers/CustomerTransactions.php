<?php

namespace App\Controllers;
use App\Controllers\BaseController;


class CustomerTransactions extends BaseController
{
    public function index()
    {
        // Customer authentication
        if (!$this->session->get('ajobmart_customer_logged_in')) {
            return redirect()->to(site_url('/'));
        }

        $customerId = (int) $this->session->get(
            'ajobmart_customer_db_id'
        );

        if ($customerId <= 0) {
            return redirect()->to(site_url('/'));
        }

        // Fetch current customer balance from database
        $customer = $this->db->table('ajobmart_users')
            ->select('total_coupon_amount')
            ->where('id', $customerId)
            ->get()
            ->getRowArray();

        if (!$customer) {
            return redirect()->to(site_url('/'));
        }

        // 1. Customer coupon credits
        $couponRows = $this->db->table('ajobmart_user_coupons')
            ->select([
                'id',
                'coupon_code',
                'discount_amount',
                'status',
                'created_at'
            ])
            ->where('user_id', $customerId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        $transactions = [];

        foreach ($couponRows as $coupon) {
            $transactions[] = [
                'id' => (int) $coupon['id'],
                'type' => 'credit',
                'source' => 'coupon',
                'title' => 'Coupon Received',
                'description' => 'Coupon: ' . $coupon['coupon_code'],
                'amount' => (float) $coupon['discount_amount'],
                'status' => $coupon['status'],
                'created_at' => $coupon['created_at'],
            ];
        }

        // 2. Cashback credits and debits
        $cashbackRows = $this->db->table(
                'ajobmart_cashback_transactions'
            )
            ->select([
                'id',
                'order_id',
                'order_number',
                'transaction_type',
                'amount',
                'balance_before',
                'balance_after',
                'payment_gateway',
                'description',
                'created_at'
            ])
            ->where('user_id', $customerId)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($cashbackRows as $row) {
            $isCredit = $row['transaction_type'] === 'credit';

            $transactions[] = [
                'id' => (int) $row['id'],
                'type' => $row['transaction_type'],
                'source' => 'cashback',
                'title' => $isCredit
                    ? 'Cashback Received'
                    : 'Cashback Used',
                'description' => $row['description']
                    ?: 'Order: ' . $row['order_number'],
                'amount' => (float) $row['amount'],
                'balance_before' => (float) $row['balance_before'],
                'balance_after' => (float) $row['balance_after'],
                'status' => 'completed',
                'created_at' => $row['created_at'],
            ];
        }

        // 3. Combine and sort newest first
        usort($transactions, function ($a, $b) {
            $dateCompare = strtotime($b['created_at'] ?? '')
                <=> strtotime($a['created_at'] ?? '');

            if ($dateCompare !== 0) {
                return $dateCompare;
            }

            return $b['id'] <=> $a['id'];
        });

        // 4. Calculate displayed totals
        $totalCredit = 0;
        $totalDebit = 0;

        foreach ($transactions as $transaction) {
            if ($transaction['type'] === 'credit') {
                $totalCredit += $transaction['amount'];
            } else {
                $totalDebit += $transaction['amount'];
            }
        }

        $data = [
            'pageTitle' => 'My Transactions',
            'currentBalance' => (float) (
                $customer['total_coupon_amount'] ?? 0
            ),
            'totalCredit' => $totalCredit,
            'totalDebit' => $totalDebit,
            'transactions' => $transactions,
        ];

        return $this->view(
            'customer/transactions/index',
            $data
        );
    }
}
