<?php

namespace App\Libraries;

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushService
{
    /** Sends a push to every saved device of one customer. Returns how many were queued. */
    public function sendToUser(int $userId, array $payload): int
    {
        $db   = \Config\Database::connect();
        $subs = $db->table('push_subscriptions')->where('user_id', $userId)->get()->getResultArray();

        if (!$subs) {
            return 0;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => env('vapid.subject'),
                'publicKey'  => env('vapid.publicKey'),
                'privateKey' => env('vapid.privateKey'),
            ],
        ], [], 5); // 5-second timeout so checkout is never slowed down

        foreach ($subs as $s) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $s['endpoint'],
                    'keys'     => ['p256dh' => $s['p256dh'], 'auth' => $s['auth']],
                ]),
                json_encode($payload, JSON_UNESCAPED_UNICODE)
            );
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                $db->table('push_subscriptions')
                   ->where('endpoint_hash', hash('sha256', $report->getEndpoint()))
                   ->delete();
            }
        }

        return count($subs);
    }
}