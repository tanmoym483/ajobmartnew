<?php

namespace App\Libraries;

use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushService
{
    /** Sends a push to every saved device of one customer. Returns how many were delivered. */
    public function sendToUser(int $userId, array $payload): int
    {
        $db   = \Config\Database::connect();
        $subs = $db->table('push_subscriptions')->where('user_id', $userId)->get()->getResultArray();

        if (!$subs) {
            log_message('error', "PUSH: no subscriptions for user {$userId}");
            return 0;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject'    => env('vapid.subject'),
                'publicKey'  => env('vapid.publicKey'),
                'privateKey' => env('vapid.privateKey'),
            ],
        ], [], 5);

        foreach ($subs as $s) {
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $s['endpoint'],
                    'keys'     => ['p256dh' => $s['p256dh'], 'auth' => $s['auth']],
                ]),
                json_encode($payload, JSON_UNESCAPED_UNICODE)
            );
        }

        $delivered = 0;

        foreach ($webPush->flush() as $report) {
            if ($report->isSuccess()) {
                $delivered++;
            } else {
                log_message('error', 'PUSH failed: ' . $report->getReason()
                    . ' | endpoint: ' . substr($report->getEndpoint(), 0, 60));
            }

            if ($report->isSubscriptionExpired()) {
                $db->table('push_subscriptions')
                   ->where('endpoint_hash', hash('sha256', $report->getEndpoint()))
                   ->delete();
            }
        }

        log_message('error', "PUSH: user {$userId} delivered {$delivered}/" . count($subs));

        return $delivered;
    }
}