<?php
namespace App\Controllers;

class Push extends BaseController
{
    public function subscribe()
    {
        $d = $this->request->getJSON(true);
        if (empty($d['endpoint']) || empty($d['keys']['p256dh']) || empty($d['keys']['auth'])) {
            return $this->response->setStatusCode(400);
        }
        $db = \Config\Database::connect();
        $row = [
            'user_id'       => session()->get('user_id') ?: null,   // use your real session key
            'endpoint'      => $d['endpoint'],
            'endpoint_hash' => hash('sha256', $d['endpoint']),
            'p256dh'        => $d['keys']['p256dh'],
            'auth'          => $d['keys']['auth'],
        ];
        $db->table('push_subscriptions')->replace($row);   // upsert by unique hash
        return $this->response->setJSON(['ok' => true]);
    }
}