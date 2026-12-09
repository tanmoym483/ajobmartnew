<?php 
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AjobmartUserModel;
use App\Models\AjobmartEmailOtpModel;

class Auth extends BaseController
{
    protected AjobmartUserModel $userModel;
    protected AjobmartEmailOtpModel $otpModel;

    public function __construct()
    {
        $this->userModel = new AjobmartUserModel();
        $this->otpModel  = new AjobmartEmailOtpModel();
    }

    /**
     * SEND REGISTRATION OTP
     */
    public function sendRegistrationOtp()
    {
        $email = strtolower(trim(
            (string) $this->request->getPost('email')
        ));

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Please enter a valid email address.'
            ]);
        }

        // Check existing account
        if ($this->userModel->findByEmail($email)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'An account already exists with this email.'
            ]);
        }

        // Generate six-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Invalidate previous OTPs
        if (!$this->otpModel->invalidatePreviousOtps($email)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Unable to generate OTP. Please try again.'
            ]);
        }

        // OTP expires after 10 minutes
        $now = time();

        $expiresAt = date(
            'Y-m-d H:i:s',
            $now + (10 * 60)
        );

        // Save OTP
        $otpId = $this->otpModel->insert([
            'email'      => $email,
            'otp'        => $otp,
            'expires_at' => $expiresAt,
            'verified'   => 0,
            'created_at' => date('Y-m-d H:i:s', $now)
        ]);

        if (!$otpId) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Unable to generate OTP. Please try again.'
            ]);
        }

        // Send email using your existing BaseController method
        $sent = $this->sendEmailOtp(
            $email,
            $otp,
            'registration',
            'customer'
        );

        if (!$sent) {
            // Delete only the OTP created for this request
            $this->otpModel->deleteOtp((int) $otpId);

            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Unable to send verification email. Please try again.'
            ]);
        }

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'OTP has been sent to your email address.'
        ]);
    }

    /**
     * VERIFY REGISTRATION OTP
     */
    public function verifyRegistrationOtp()
    {
        $email = strtolower(trim(
            (string) $this->request->getPost('email')
        ));

        $otp = trim(
            (string) $this->request->getPost('otp')
        );

        if (
            !$email ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            !preg_match('/^[0-9]{6}$/', $otp)
        ) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Please enter a valid email address and six-digit OTP.'
            ]);
        }

        // Find latest pending OTP
        $otpRow = $this->otpModel->findLatestPendingOtp(
            $email,
            $otp
        );



        if (!$otpRow) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Invalid OTP.'
            ]);
        }

        // Check expiration
        if (strtotime($otpRow->expires_at) < time()) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'OTP has expired. Please request a new OTP.'
            ]);
        }

        // Mark OTP verified
        if (!$this->otpModel->markVerified((int) $otpRow->id)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Unable to verify OTP. Please try again.'
            ]);
        }

        // Store verified email temporarily
        $this->session->set(
            'ajobmart_verified_registration_email',
            $email
        );

        log_message('debug', 'OTP Session ID: ' . session_id());

        log_message(
            'debug',
            'OTP Session Email: ' .
            (string) $this->session->get(
                'ajobmart_verified_registration_email'
            )
        );

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Email verified successfully.'
        ]);
    }

    /**
     * FINAL REGISTRATION
     */
    public function register()
    {

    log_message('debug', 'Register Session ID: ' . session_id());

log_message(
    'debug',
    'Register Session Email: ' .
    (string) $this->session->get(
        'ajobmart_verified_registration_email'
    )
);
        $email = strtolower(trim(
            (string) $this->request->getPost('email')
        ));



        $name = trim(
            (string) $this->request->getPost('name')
        );

        $mobile = trim(
            (string) $this->request->getPost('mobile')
        );

        $password = (string) $this->request->getPost('password');

        $referenceNumber = trim(
            (string) $this->request->getPost('reference')
        );



        // Verify email was actually verified
        $verifiedEmail = $this->session->get(
            'ajobmart_verified_registration_email'
        );


        if (!$verifiedEmail || $verifiedEmail !== $email) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Please verify your email first.'
            ]);
        }

        // Validate name
        if ($name === '') {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Name is required.'
            ]);
        }

        // Validate email
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Please enter a valid email address.'
            ]);
        }

        // Validate mobile
        if (!preg_match('/^[0-9]{10}$/', $mobile)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Please enter a valid 10-digit mobile number.'
            ]);
        }

        // Validate password
        if (strlen($password) < 6) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Password must contain at least 6 characters.'
            ]);
        }


        // Validate Reference number
        // if (!preg_match('/^[0-9]{10}$/', $referenceNumber)) {
        //     return $this->response->setJSON([
        //         'status'  => false,
        //         'message' => 'Please enter a valid 10-digit reference mobile number.'
        //     ]);
        // }

        // Check email
        if ($this->userModel->findByEmail($email)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'This email is already registered.'
            ]);
        }

        // Check mobile
        if ($this->userModel->findByMobile($mobile)) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'This mobile number is already registered.'
            ]);
        }

        // ------------------------------------------
        // VALIDATE PENDING PRODUCT REFERRAL
        // ------------------------------------------
        $referredByCustomerId = null;

        $pendingReferrerId = (int) session()->get(
            'ajobmart_pending_referrer_id'
        );

        if ($pendingReferrerId > 0) {

            $referrer = $this->db->table('ajobmart_users')
                ->select('id')
                ->where('id', $pendingReferrerId)
                ->where('status', 'active')
                ->where('reference_status', 'approved')
                ->get()
                ->getRowArray();

            if ($referrer) {
                $referredByCustomerId = (int) $referrer['id'];
            }
        }

        // Generate User ID
        $userId = 'AJM' . strtoupper(
            substr(bin2hex(random_bytes(5)), 0, 7)
        );

        // Hash password
        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $now = date('Y-m-d H:i:s');

        // Insert account through model
        $inserted = $this->userModel->createAccount([
            'user_id'        => $userId,
            'name'           => $name,
            'mobile'         => $mobile,
            'email'          => $email,
            'password'       => $hashedPassword,
            'reference'      => $referenceNumber,
            'reference_status' => 'pending',
            'referred_by_customer_id' => $referredByCustomerId,
            'status'         => 'active',
            'email_verified' => 1,
            'created_at'     => $now,
            'updated_at'     => $now
        ]);

        if (!$inserted) {
            return $this->response->setJSON([
                'status'  => false,
                'message' => 'Unable to create account. Please try again.'
            ]);
        }

        // Remove temporary registration and referral sessions.
        session()->remove([
            'ajobmart_verified_registration_email',
            'ajobmart_pending_referrer_id',
            'ajobmart_pending_referrer_user_id'
        ]);

        return $this->response->setJSON([
            'status'  => true,
            'message' => 'Your Ajobmart account has been created successfully.',
            'user_id' => $userId
        ]);
    }

    
public function login()
{
    $identifier = trim((string) $this->request->getPost('user'));
    $password   = (string) $this->request->getPost('password');

    if ($identifier === '' || $password === '') {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Please enter your login details.'
        ]);
    }

    // Search only the Ajobmart customer table.
    $db = \Config\Database::connect();

    $user = $db->table('ajobmart_users')
        ->groupStart()
            ->where('user_id', strtoupper($identifier))
            ->orWhere('email', strtolower($identifier))
            ->orWhere('mobile', $identifier)
        ->groupEnd()
        ->get()
        ->getRowArray();

        if (!$user) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Invalid User ID, email, mobile number.'
        ]);
    }
    // Use the same password_hash() format as registration.
    if (!password_verify($password, $user['password'])) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Invalid password.'
        ]);
    }

    // Reject inactive or unverified customer accounts.
    if (strtolower((string) ($user['status'] ?? '')) !== 'active') {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Your customer account is inactive. Please contact support.'
        ]);
    }

    if ((int) ($user['email_verified'] ?? 0) !== 1) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Please verify your email before logging in.'
        ]);
    }

    // ------------------------------------------
    // APPLY PENDING PRODUCT REFERRAL AFTER LOGIN
    // ------------------------------------------

    $pendingReferrerId = (int) $this->session->get(
        'ajobmart_pending_referrer_id'
    );

    if (
        $pendingReferrerId > 0 &&
        $pendingReferrerId !== (int) $user['id'] &&
        empty($user['referred_by_customer_id'])
    ) {

        // Verify that the referrer is active and approved.
        $referrer = $db->table('ajobmart_users')
            ->select('id')
            ->where('id', $pendingReferrerId)
            ->where('status', 'active')
            ->where('reference_status', 'approved')
            ->get()
            ->getRowArray();

        if ($referrer) {

            // Assign referral only if the customer has no existing referrer.
            $db->table('ajobmart_users')
                ->where('id', (int) $user['id'])
                ->where('referred_by_customer_id', null)
                ->update([
                    'referred_by_customer_id' => (int) $referrer['id'],
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            // Update local user data.
            $user['referred_by_customer_id'] = (int) $referrer['id'];
        }
    }

    // Remove pending referral after successful login.
    $this->session->remove([
        'ajobmart_pending_referrer_id',
        'ajobmart_pending_referrer_user_id'
    ]);

    // Regenerate session ID after successful authentication.
    $this->session->regenerate(true);

    $customerImageUrl = !empty($user['profile_image'])
            ? site_url('shared-images/' . ltrim($user['profile_image'], '/'))
            : base_url('assets/images/default-user.png');


    // Create customer-specific session.
    $this->session->set([
        'ajobmart_customer_logged_in' => true,
        'ajobmart_customer_db_id'     => (int) $user['id'],
        'ajobmart_customer_user_id'   => $user['user_id'],
        'ajobmart_customer_name'      => $user['name'],
        'ajobmart_customer_email'     => $user['email'],
        'ajobmart_customer_mobile'    => $user['mobile'],
        'ajobmart_customer_coupon_amount' => $user['total_coupon_amount'],
        'ajobmart_customer_reference_status' => $user['reference_status'] ?? 'pending',
        'ajobmart_customer_image'      => $customerImageUrl,

    ]);

    // Keep customer logged in across browser sessions.
    $this->createCustomerRememberToken((int) $user['id']);

    return $this->response->setJSON([
        'status'   => true,
        'message'  => 'Login successful.',
        'redirect' => site_url('/')
    ]);
}


/**
 * SEND FORGOT PASSWORD OTP
 */
public function sendForgotPasswordOtp()
{
    $email = strtolower(trim(
        (string) $this->request->getPost('email')
    ));

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Please enter a valid email address.'
        ]);
    }

    // Only registered customer accounts can reset passwords.
    $user = $this->userModel->findByEmail($email);

    // Use a generic response to avoid revealing registered emails.
    if (!$user) {
        return $this->response->setJSON([
            'status'  => true,
            'message' => 'If this email is registered, an OTP will be sent.'
        ]);
    }

    if (!$this->otpModel->invalidatePreviousOtps($email)) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Unable to generate OTP. Please try again.'
        ]);
    }

    $otp = (string) random_int(100000, 999999);
    $now = time();

    $otpId = $this->otpModel->insert([
        'email'      => $email,
        'otp'        => $otp,
        'expires_at' => date('Y-m-d H:i:s', $now + 600),
        'verified'   => 0,
        'created_at' => date('Y-m-d H:i:s', $now)
    ]);

    if (!$otpId) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Unable to generate OTP. Please try again.'
        ]);
    }

    // Use the existing email sender.
    $sent = $this->sendEmailOtp(
        $email,
        $otp,
        'password_reset',
        'customer'
    );

    if (!$sent) {
        $this->otpModel->deleteOtp((int) $otpId);

        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Unable to send OTP. Please try again.'
        ]);
    }

    return $this->response->setJSON([
        'status'  => true,
        'message' => 'If this email is registered, an OTP will be sent.'
    ]);
}


/**
 * VERIFY FORGOT PASSWORD OTP
 */
public function verifyForgotPasswordOtp()
{
    $email = strtolower(trim(
        (string) $this->request->getPost('email')
    ));

    $otp = trim(
        (string) $this->request->getPost('otp')
    );

    if (
        !$email ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9]{6}$/', $otp)
    ) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Please enter a valid email and six-digit OTP.'
        ]);
    }

    // Confirm that the customer account still exists.
    if (!$this->userModel->findByEmail($email)) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Invalid or expired OTP.'
        ]);
    }

    $otpRow = $this->otpModel->findLatestPendingOtp(
        $email,
        $otp
    );

    if (!$otpRow) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Invalid OTP.'
        ]);
    }

    if (strtotime($otpRow->expires_at) < time()) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'OTP has expired. Please request a new OTP.'
        ]);
    }

    if (!$this->otpModel->markVerified((int) $otpRow->id)) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Unable to verify OTP. Please try again.'
        ]);
    }

    // Authorize password reset for this email only.
    $this->session->set([
        'ajobmart_password_reset_email' => $email,
        'ajobmart_password_reset_time'  => time()
    ]);

    return $this->response->setJSON([
        'status'  => true,
        'message' => 'OTP verified successfully.'
    ]);
}


/**
 * RESET CUSTOMER PASSWORD
 */
public function resetPassword()
{
    $email = (string) $this->session->get(
        'ajobmart_password_reset_email'
    );

    $verifiedAt = (int) $this->session->get(
        'ajobmart_password_reset_time'
    );

    // Reset authorization expires after 10 minutes.
    if (
        !$email ||
        !$verifiedAt ||
        (time() - $verifiedAt) > 600
    ) {
        $this->session->remove([
            'ajobmart_password_reset_email',
            'ajobmart_password_reset_time'
        ]);

        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Password reset session expired. Please verify your OTP again.'
        ]);
    }

    $password = (string) $this->request->getPost('password');

    $confirmPassword = (string) $this->request->getPost(
        'confirm_password'
    );

    if (strlen($password) < 6) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Password must contain at least 6 characters.'
        ]);
    }

    if ($password !== $confirmPassword) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Passwords do not match.'
        ]);
    }

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    $db = \Config\Database::connect();

    $updated = $db->table('ajobmart_users')
        ->where('email', $email)
        ->update([
            'password'    => $hashedPassword,
            'updated_at'  => date('Y-m-d H:i:s')
        ]);

    if (!$updated) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Unable to update password. Please try again.'
        ]);
    }

    // Revoke all remembered devices after password change.
    $resetUser = $db->table('ajobmart_users')
        ->select('id')
        ->where('email', $email)
        ->get()
        ->getRowArray();

    if ($resetUser) {
        $db->table('ajobmart_customer_remember_tokens')
            ->where('customer_id', (int) $resetUser['id'])
            ->delete();
    }

    // Remove reset authorization after successful password change.
    $this->session->remove([
        'ajobmart_password_reset_email',
        'ajobmart_password_reset_time'
    ]);

    return $this->response->setJSON([
        'status'  => true,
        'message' => 'Your password has been changed successfully. Please log in.'
    ]);
}



    public function customerLogout()
    {
        // Revoke the remember token for this browser/device.
        $this->removeCustomerRememberToken();

        // Remove customer authentication session.
        $this->session->remove([
            'ajobmart_customer_logged_in',
            'ajobmart_customer_db_id',
            'ajobmart_customer_user_id',
            'ajobmart_customer_name',
            'ajobmart_customer_email',
            'ajobmart_customer_mobile',
            'ajobmart_customer_image',
            'ajobmart_customer_coupon_amount',
            'ajobmart_customer_reference_status',
        ]);

        return $this->response->redirect(site_url('/'));
    }

    /**
     * Create a persistent remember-me token for this customer.
     */
    private function createCustomerRememberToken(int $customerId): void
    {
        $db = \Config\Database::connect();

        // Random selector and secret validator.
        $selector  = bin2hex(random_bytes(16));
        $validator = bin2hex(random_bytes(32));

        $expiresAt = date('Y-m-d H:i:s', time() + (365 * 24 * 60 * 60));

        $inserted = $db->table('ajobmart_customer_remember_tokens')->insert([
            'customer_id' => $customerId,
            'selector'    => $selector,
            'token_hash'  => hash('sha256', $validator),
            'expires_at'  => $expiresAt,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        if (!$inserted) {
            log_message('error', 'Unable to create customer remember token.');
            return;
        }

        // Persistent cookie: selector:validator
        $cookieValue = $selector . ':' . $validator;

        $this->response->setCookie(
            'ajobmart_remember',
            $cookieValue,
            365 * 24 * 60 * 60,
            '',
            '/',
            '',
            $this->request->isSecure(),
            true,
            'Lax'
        );
    }


    /**
     * Remove the current device's remember token.
     */
    private function removeCustomerRememberToken(): void
    {
        $cookie = (string) $this->request->getCookie('ajobmart_remember');

        if ($cookie !== '') {
            $parts = explode(':', $cookie, 2);

            if (count($parts) === 2) {
                $selector = $parts[0];

                if (preg_match('/^[a-f0-9]{32}$/', $selector)) {
                    \Config\Database::connect()
                        ->table('ajobmart_customer_remember_tokens')
                        ->where('selector', $selector)
                        ->delete();
                }
            }
        }

        $this->response->deleteCookie('ajobmart_remember', '', '/', '');
    }
}
