<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class Push extends BaseController
{
    public function subscribe()
    {
        // Only logged-in customers can register push subscriptions.
        if (!session()->get('ajobmart_customer_logged_in')) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'ok' => false,
                    'message' => 'Please login to enable notifications.'
                ]);
        }

        $customerId = (int) session()->get('ajobmart_customer_db_id');

        if ($customerId <= 0) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'ok' => false,
                    'message' => 'Invalid customer session.'
                ]);
        }

        // Read subscription JSON.
        $data = $this->request->getJSON(true);

        if (
            !is_array($data) ||
            empty($data['endpoint']) ||
            empty($data['keys']['p256dh']) ||
            empty($data['keys']['auth'])
        ) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'ok' => false,
                    'message' => 'Invalid push subscription data.'
                ]);
        }

        $endpoint = trim($data['endpoint']);
        $p256dh   = trim($data['keys']['p256dh']);
        $auth     = trim($data['keys']['auth']);

        // Validate endpoint URL.
        if (
            !filter_var($endpoint, FILTER_VALIDATE_URL) ||
            !in_array(strtolower((string) parse_url($endpoint, PHP_URL_SCHEME)), ['https'], true)
        ) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'ok' => false,
                    'message' => 'Invalid subscription endpoint.'
                ]);
        }

        if (
            strlen($endpoint) > 2048 ||
            strlen($p256dh) > 255 ||
            strlen($auth) > 255
        ) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'ok' => false,
                    'message' => 'Subscription data is too long.'
                ]);
        }

        $db = \Config\Database::connect();

        $endpointHash = hash('sha256', $endpoint);

        $table = $db->table('push_subscriptions');

        $existing = $table
            ->where('endpoint_hash', $endpointHash)
            ->get()
            ->getRowArray();

        $row = [
            'user_id'       => $customerId,
            'endpoint'      => $endpoint,
            'endpoint_hash' => $endpointHash,
            'p256dh'        => $p256dh,
            'auth'          => $auth,
        ];

        if ($existing) {
            $table
                ->where('endpoint_hash', $endpointHash)
                ->update($row);
        } else {
            $table->insert($row);
        }

        return $this->response->setJSON([
            'ok' => true,
            'message' => 'Push subscription saved successfully.'
        ]);
    }
}
