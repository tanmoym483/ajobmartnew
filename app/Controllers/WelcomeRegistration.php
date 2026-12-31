<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\SMSGatewayHub;

class WelcomeRegistration extends BaseController
{
    private const OTP_TTL      = 300; // Must match "Valid for 5 minutes" in the SMS template.
    private const COOLDOWN     = 60;
    private const MAX_ATTEMPTS = 5;
    private const DAILY_LIMIT  = 5;   // SMS per mobile number in 24 hours.

    protected $db;
    protected $session;

    public function __construct()
    {
        $this->db      = \Config\Database::connect();
        $this->session = \Config\Services::session();
    }

    /**
     * QR registration landing page.
     */
    public function index()
    {
        return view('welcome_registration/index');
    }

    /**
     * Send SMS OTP.
     */
    public function sendOtp()
    {
        $mobile = trim((string) $this->request->getPost('mobile'));

        if (! preg_match('/^[6-9]\d{9}$/', $mobile)) {
            return $this->reply(false, 'Please enter a valid 10-digit mobile number.');
        }

        if ($this->isRegistered($mobile)) {
            return $this->reply(false, 'This mobile number is already registered. Please log in.');
        }

        // Limit SMS requests from one IP address (10 per hour).
        $throttleKey = 'otp_send_' . md5($this->request->getIPAddress());

        if (! service('throttler')->check($throttleKey, 10, HOUR)) {
            return $this->reply(false, 'Too many OTP requests. Please try again later.');
        }

        $lastOtp = $this->db->table('ajobmart_mobile_otps')
            ->where('mobile', $mobile)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        if ($lastOtp && (time() - strtotime($lastOtp['created_at'])) < self::COOLDOWN) {
            return $this->reply(false, 'Please wait a minute before requesting another OTP.');
        }

        $sentToday = $this->db->table('ajobmart_mobile_otps')
            ->where('mobile', $mobile)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - DAY))
            ->countAllResults();

        if ($sentToday >= self::DAILY_LIMIT) {
            return $this->reply(false, 'OTP limit reached for this number. Please try again tomorrow.');
        }

        $otp = (string) random_int(100000, 999999);

        $saved = $this->db->table('ajobmart_mobile_otps')->insert([
            'mobile'     => $mobile,
            'otp'        => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => date('Y-m-d H:i:s', time() + self::OTP_TTL),
            'attempts'   => 0,
            'verified'   => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if (! $saved) {
            return $this->reply(false, 'Could not create OTP. Please try again.');
        }

        $otpId = $this->db->insertID();
        // $sms   = (new SMSGatewayHub())->sendOtp($mobile, $otp);

        // WARNING: when on, mobile numbers are NOT verified. Anyone can register any number.
        // Use only for this welcome registration, never for login or password reset.
        $autofill = filter_var(env('OTP_AUTOFILL', false), FILTER_VALIDATE_BOOLEAN);

        if (empty($sms['success'])) {
            if ($autofill) {
                return $this->reply(true, 'Verifying your number...', [
                    'debug_otp' => $otp,
                ]);
            }

            $this->db->table('ajobmart_mobile_otps')->where('id', $otpId)->delete();

            // The gateway's own error is already logged by the library.
            return $this->reply(false, 'Unable to send OTP. Please try again.');
        }

        return $this->reply(true, 'OTP sent to your mobile number.', $autofill ? ['debug_otp' => $otp] : []);
    }

    /**
     * Verify the OTP, create the customer, award the coupon and log in.
     */
    public function verifyOtp()
    {
        $mobile = trim((string) $this->request->getPost('mobile'));
        $otp    = trim((string) $this->request->getPost('otp'));

        if (! preg_match('/^[6-9]\d{9}$/', $mobile) || ! preg_match('/^\d{6}$/', $otp)) {
            return $this->reply(false, 'Enter a valid mobile number and 6-digit OTP.');
        }

        $record = $this->db->table('ajobmart_mobile_otps')
            ->where('mobile', $mobile)
            ->where('verified', 0)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        if (! $record) {
            return $this->reply(false, 'OTP not found. Please request a new one.');
        }

        if (strtotime($record['expires_at']) < time()) {
            return $this->reply(false, 'OTP expired. Please request a new one.');
        }

        // Count the attempt before checking it, so parallel guesses cannot pass the limit.
        $this->db->table('ajobmart_mobile_otps')
            ->set('attempts', 'attempts + 1', false)
            ->where('id', $record['id'])
            ->where('attempts <', self::MAX_ATTEMPTS)
            ->update();

        if ($this->db->affectedRows() !== 1) {
            return $this->reply(false, 'Too many wrong attempts. Please request a new OTP.');
        }

        if (! password_verify($otp, $record['otp'])) {
            return $this->reply(false, 'Incorrect OTP.');
        }

        if ($this->isRegistered($mobile)) {
            return $this->reply(false, 'This mobile number is already registered. Please log in.');
        }

        $this->db->transBegin();

        try {
            // Mark the OTP as used. Only one request can succeed here.
            $this->db->table('ajobmart_mobile_otps')
                ->where('id', $record['id'])
                ->where('verified', 0)
                ->update(['verified' => 1]);

            if ($this->db->affectedRows() !== 1) {
                throw new \RuntimeException('OTP already used.');
            }

            $userId = 'AJM' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7));

            $inserted = $this->db->table('ajobmart_users')->insert([
                'user_id'             => $userId,
                'name'                => null,
                'mobile'              => $mobile,
                'email'               => null,
                // Random, unknown password: these customers log in by OTP.
                'password'            => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
                'status'              => 'active',
                'email_verified'      => 0,
                'mobile_verified'     => filter_var(env('OTP_AUTOFILL', false), FILTER_VALIDATE_BOOLEAN) ? 0 : 1,
                'total_coupon_amount' => 100,
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ]);

            if (! $inserted) {
                throw new \RuntimeException('Customer registration failed.');
            }

            $customerId = (int) $this->db->insertID();
            $couponCode = 'AJOB100-' . strtoupper(bin2hex(random_bytes(4)));

            $couponInserted = $this->db->table('ajobmart_user_coupons')->insert([
                'user_id'              => $customerId,
                'coupon_code'          => $couponCode,
                'discount_amount'      => 100.00,
                'minimum_order_amount' => 0.00,
                'status'               => 'active',
                'expires_at'           => null,
                'used_at'              => null,
                'created_at'           => date('Y-m-d H:i:s'),
            ]);

            if (! $couponInserted || $this->db->transStatus() === false) {
                throw new \RuntimeException('Welcome coupon creation failed.');
            }

            $this->db->transCommit();
                } catch (\Throwable $e) {
            $dbError = $this->db->error();
            $this->db->transRollback();

            $detail = $e->getMessage()
                . ' | DB ' . ($dbError['code'] ?? '')
                . ': ' . ($dbError['message'] ?? '');

            log_message('error', 'Ajobmart welcome registration failed: ' . $detail);

            $message = $mobile === '9XXXXXXXXX' // put your test number here
                ? 'DEBUG: ' . $detail
                : 'Registration could not be completed. Please request a new OTP.';

            return $this->reply(false, $message);
        }

        $this->session->regenerate(true);
        $this->session->set([
            'ajobmart_customer_logged_in'     => true,
            'ajobmart_customer_db_id'         => $customerId,
            'ajobmart_customer_user_id'       => $userId,
            'ajobmart_customer_name'          => $mobile, // No name yet, so show the number.
            'ajobmart_customer_email'         => '',
            'ajobmart_customer_mobile'        => $mobile,
            'ajobmart_customer_coupon_amount' => 100,
            'ajobmart_customer_reference_status' => 'pending',
            // 'ajobmart_customer_image' => ''
        ]);

        return $this->reply(true, 'Registration successful! Your ₹100 welcome coupon is ready.', [
            'coupon'   => $couponCode,
            'redirect' => site_url('/'),
        ]);
    }

    private function isRegistered(string $mobile): bool
    {
        return $this->db->table('ajobmart_users')
            ->where('mobile', $mobile)
            ->countAllResults() > 0;
    }

    /**
     * Every JSON reply carries the current CSRF hash.
     */
    private function reply(bool $status, string $message, array $extra = [])
    {
        return $this->response->setJSON($extra + [
            'status'   => $status,
            'message'  => $message,
            'csrfHash' => csrf_hash(),
        ]);
    }
}