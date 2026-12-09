<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CustomerRememberMe implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        // Customer is already logged in.
        if ($session->get('ajobmart_customer_logged_in')) {
            return null;
        }

        $cookie = (string) $request->getCookie('ajobmart_remember');

        if ($cookie === '') {
            return null;
        }

        $parts = explode(':', $cookie, 2);

        if (
            count($parts) !== 2 ||
            !preg_match('/^[a-f0-9]{32}$/', $parts[0]) ||
            !preg_match('/^[a-f0-9]{64}$/', $parts[1])
        ) {
            return $this->invalidateCookie($request);
        }

        [$selector, $validator] = $parts;

        $db = \Config\Database::connect();

        $token = $db->table('ajobmart_customer_remember_tokens')
            ->where('selector', $selector)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()
            ->getRowArray();

        if (!$token || !hash_equals(
            $token['token_hash'],
            hash('sha256', $validator)
        )) {
            if ($token) {
                $db->table('ajobmart_customer_remember_tokens')
                    ->where('id', $token['id'])
                    ->delete();
            }

            return $this->invalidateCookie($request);
        }

        $user = $db->table('ajobmart_users')
            ->where('id', (int) $token['customer_id'])
            ->get()
            ->getRowArray();

        // Never restore inactive or unverified accounts.
        if (
            !$user ||
            strtolower((string) ($user['status'] ?? '')) !== 'active' ||
            (int) ($user['email_verified'] ?? 0) !== 1
        ) {
            $db->table('ajobmart_customer_remember_tokens')
                ->where('id', $token['id'])
                ->delete();

            return $this->invalidateCookie($request);
        }

        // Prevent session fixation.
        $session->regenerate(true);

        $session->set([
            'ajobmart_customer_logged_in' => true,
            'ajobmart_customer_db_id'     => (int) $user['id'],
            'ajobmart_customer_user_id'   => $user['user_id'],
            'ajobmart_customer_name'      => $user['name'],
            'ajobmart_customer_email'     => $user['email'],
            'ajobmart_customer_mobile'    => $user['mobile'],
            'ajobmart_customer_coupon_amount' =>
                $user['total_coupon_amount'] ?? 0,
            'ajobmart_customer_reference_status' =>
                $user['reference_status'] ?? 'pending',
        ]);

        // Restore profile image for the shared header.
        $profileImage = trim((string) ($user['profile_image'] ?? ''));

        if ($profileImage !== '') {
            $imageUrl = preg_match('~^https?://~i', $profileImage)
                ? $profileImage
                : site_url('shared-images/' . ltrim($profileImage, '/'));
        } else {
            $imageUrl = base_url('assets/images/default-user.png');
        }

        $session->set('ajobmart_customer_image', $imageUrl);

        return null;
    }

    private function invalidateCookie(RequestInterface $request)
    {
        $response = service('response');

        $response->deleteCookie('ajobmart_remember', '', '/', '');

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
        // Nothing required after the request.
    }
}
