<?php 
namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\AjobmartUserModel;
use App\Models\AjobmartEmailOtpModel;
use App\Models\AjobmartAuthOtpModel;

class Auth extends BaseController
{
    protected AjobmartUserModel $userModel;
    protected AjobmartEmailOtpModel $otpModel;
    protected AjobmartAuthOtpModel $authOtpModel;

    public function __construct()
    {
        $this->userModel = new AjobmartUserModel();
        $this->otpModel  = new AjobmartEmailOtpModel();
        $this->authOtpModel = new AjobmartAuthOtpModel();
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
    $password = (string) $this->request->getPost('password');

    if ($identifier === '' || $password === '') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter your login details.'
        ]);
    }

    $type = $this->getIdentifierType($identifier);

    if (!$type) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid User ID, email or mobile number.'
        ]);
    }

    $user = $this->findCustomerByIdentifier($identifier, $type);

    if (!$user || !password_verify($password, $user['password'])) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid login details.'
        ]);
    }

    return $this->completeCustomerLogin($user);
}


/**
 * COMPLETE CUSTOMER LOGIN
 * Shared by password login and OTP login.
 */
private function completeCustomerLogin(array $user, string $message = 'Login successful.')
{
    if (strtolower((string) ($user['status'] ?? '')) !== 'active') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Your customer account is inactive. Please contact support.'
        ]);
    }

    // Allow accounts verified by either contact method.
    if (
        (int) ($user['email_verified'] ?? 0) !== 1 &&
        (int) ($user['mobile_verified'] ?? 0) !== 1
    ) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please verify your email address or mobile number.'
        ]);
    }

    $pendingReferrerId = (int) $this->session->get(
        'ajobmart_pending_referrer_id'
    );

    if (
        $pendingReferrerId > 0 &&
        $pendingReferrerId !== (int) $user['id'] &&
        empty($user['referred_by_customer_id'])
    ) {
        $referrer = $this->db->table('ajobmart_users')
            ->select('id')
            ->where('id', $pendingReferrerId)
            ->where('status', 'active')
            ->where('reference_status', 'approved')
            ->get()
            ->getRowArray();

        if ($referrer) {
            $this->db->table('ajobmart_users')
                ->where('id', (int) $user['id'])
                ->where('referred_by_customer_id', null)
                ->update([
                    'referred_by_customer_id' => (int) $referrer['id'],
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

            $user['referred_by_customer_id'] = (int) $referrer['id'];
        }
    }

    $this->session->remove([
        'ajobmart_pending_referrer_id',
        'ajobmart_pending_referrer_user_id',
        'ajobmart_login_otp_customer_id',
        'ajobmart_login_otp_identifier',
        'ajobmart_login_otp_type'
    ]);

    $this->session->regenerate(true);

    $customerImageUrl = !empty($user['profile_image'])
        ? site_url('shared-images/' . ltrim($user['profile_image'], '/'))
        : base_url('assets/images/default-user.png');

    $this->session->set([
        'ajobmart_customer_logged_in' => true,
        'ajobmart_customer_db_id' => (int) $user['id'],
        'ajobmart_customer_user_id' => $user['user_id'],
        'ajobmart_customer_name' => $user['name'],
        'ajobmart_customer_email' => $user['email'],
        'ajobmart_customer_mobile' => $user['mobile'],
        'ajobmart_customer_coupon_amount' => $user['total_coupon_amount'],
        'ajobmart_customer_reference_status' => $user['reference_status'] ?? 'pending',
        'ajobmart_customer_image' => $customerImageUrl
    ]);

    $this->createCustomerRememberToken((int) $user['id']);

    return $this->response->setJSON([
        'status' => true,
        'message' => $message,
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




/**
 * CHECK WHETHER CUSTOMER EXISTS
 * Accepts User ID, email or mobile.
 */
public function checkCustomer()
{
    $identifier = trim((string) $this->request->getPost('identifier'));

    if ($identifier === '') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter your User ID, mobile number or email.'
        ]);
    }

    $type = $this->getIdentifierType($identifier);

    if (!$type) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter a valid email, 10-digit mobile number or User ID.'
        ]);
    }

    $user = $this->findCustomerByIdentifier($identifier, $type);

    if (!$user) {
        return $this->response->setJSON([
            'status' => true,
            'exists' => false,
            'identifier' => $identifier,
            'identifier_type' => $type,
            'message' => 'No account found. Please verify your contact to register.'
        ]);
    }

    if (($user['status'] ?? '') !== 'active') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Your customer account is inactive. Please contact support.'
        ]);
    }

    return $this->response->setJSON([
        'status' => true,
        'exists' => true,
        'identifier' => $identifier,
        'identifier_type' => $type,
        'message' => 'Welcome back to Ajobmart.'
    ]);
}


/**
 * SEND REGISTRATION OTP
 * OTP is sent to the email/mobile initially entered.
 */

public function sendUnifiedRegistrationOtp()
{
    $identifier = trim(
        (string) $this->request->getPost('identifier')
    );

    $type = $this->getIdentifierType($identifier);

    if (!$type) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'Invalid email address or mobile number.'
        ]);
    }

    // Registration must use a new contact.
    $existing = $this->findCustomerByIdentifier(
        $identifier,
        $type
    );

    if ($existing) {
        return $this->response->setJSON([
            'status'  => false,
            'message' => 'An account already exists with this contact.'
        ]);
    }

    // Generate and send OTP.
    $result = $this->createAndSendAuthOtp(
        $identifier,
        $type,
        'registration'
    );

    // Always return a proper JSON response.
    return $this->response->setJSON($result);
}



/**
 * VERIFY REGISTRATION OTP
 */
public function verifyUnifiedRegistrationOtp()
{
    $identifier = trim((string) $this->request->getPost('identifier'));
    $otp = trim((string) $this->request->getPost('otp'));
    $type = $this->getIdentifierType($identifier);

    if (
        !$type ||
        !preg_match('/^[0-9]{6}$/', $otp)
    ) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter a valid six-digit OTP.'
        ]);
    }

    // Check again to prevent registering a contact that was
    // registered by another customer after the OTP was sent.
    if ($this->findCustomerByIdentifier($identifier, $type)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This contact is already registered.'
        ]);
    }

    $result = $this->verifyAuthOtp(
        $identifier,
        $type,
        'registration',
        $otp
    );

    if (!$result['status']) {
        return $this->response->setJSON($result);
    }

    $this->session->set([
        'ajobmart_unified_registration_identifier' => $identifier,
        'ajobmart_unified_registration_type' => $type,
        'ajobmart_unified_registration_verified_at' => time()
    ]);

    return $this->response->setJSON([
        'status' => true,
        'message' => 'Contact verified successfully.'
    ]);
}


/**
 * COMPLETE UNIFIED REGISTRATION
 */
public function completeUnifiedRegistration()
{
    $identifier = (string) $this->session->get(
        'ajobmart_unified_registration_identifier'
    );

    $type = (string) $this->session->get(
        'ajobmart_unified_registration_type'
    );

    $verifiedAt = (int) $this->session->get(
        'ajobmart_unified_registration_verified_at'
    );

    if (
        !$identifier ||
        !in_array($type, ['email', 'mobile'], true) ||
        !$verifiedAt ||
        (time() - $verifiedAt) > 600
    ) {
        $this->clearUnifiedRegistrationSession();

        return $this->response->setJSON([
            'status' => false,
            'message' => 'Verification expired. Please verify your contact again.'
        ]);
    }

    $name = trim((string) $this->request->getPost('name'));
    $email = strtolower(trim((string) $this->request->getPost('email')));
    $mobile = preg_replace('/\D+/', '', (string) $this->request->getPost('mobile'));
    $password = (string) $this->request->getPost('password');
    $reference = trim((string) $this->request->getPost('reference'));

    if ($name === '') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Name is required.'
        ]);
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter a valid email address.'
        ]);
    }

    if (!preg_match('/^[0-9]{10}$/', $mobile)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter a valid 10-digit mobile number.'
        ]);
    }

    if (strlen($password) < 6) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Password must contain at least 6 characters.'
        ]);
    }

    // The verified contact must match the contact submitted.
    if (
        ($type === 'email' && $email !== $identifier) ||
        ($type === 'mobile' && $mobile !== $identifier)
    ) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'The verified contact cannot be changed.'
        ]);
    }

    // Check both contact fields for duplicates.
    if ($this->userModel->findByEmail($email)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This email is already registered.'
        ]);
    }

    if ($this->userModel->findByMobile($mobile)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This mobile number is already registered.'
        ]);
    }

    // Apply pending referral only if the referrer is valid.
    $referredByCustomerId = null;

    $pendingReferrerId = (int) $this->session->get(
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

    $userId = 'AJM' . strtoupper(
        substr(bin2hex(random_bytes(5)), 0, 7)
    );

    $now = date('Y-m-d H:i:s');

    $inserted = $this->userModel->createAccount([
        'user_id' => $userId,
        'name' => $name,
        'mobile' => $mobile,
        'email' => $email,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'reference' => $reference ?: null,
        'reference_status' => 'pending',
        'referred_by_customer_id' => $referredByCustomerId,
        'status' => 'active',
        'email_verified' => $type === 'email' ? 1 : 0,
        'mobile_verified' => $type === 'mobile' ? 1 : 0,
        'created_at' => $now,
        'updated_at' => $now
    ]);

    if (!$inserted) {
        log_message('error', 'Unified customer registration failed: ' . json_encode($this->userModel->errors()));

        return $this->response->setJSON([
            'status' => false,
            'message' => 'Unable to create account. Please try again.'
        ]);
    }

    $this->clearUnifiedRegistrationSession();

    $this->session->remove([
        'ajobmart_pending_referrer_id',
        'ajobmart_pending_referrer_user_id'
    ]);

    // Get newly registered customer
    // Get newly registered customer ID.
    $customerId = (int) $this->userModel->getInsertID();

    if ($customerId <= 0) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Account created, but customer ID could not be retrieved.'
        ]);
    }

    // Retrieve newly registered customer.
    $user = $this->userModel->find($customerId);

    if (!$user) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Account created, but customer details could not be retrieved.'
        ]);
    }

    // Convert model object into array because
    // completeCustomerLogin() accepts an array.
    $userData = (array) $user;

    // Reuse the existing login functionality.
    $this->clearUnifiedRegistrationSession();

    return $this->completeCustomerLogin(
        $userData,
        'Registration successful! Welcome to Ajobmart.'
    );
}


/**
 * SEND OTP FOR EXISTING CUSTOMER LOGIN
 */
public function sendLoginOtp()
{
    $identifier = trim((string) $this->request->getPost('user'));
    $type = $this->getIdentifierType($identifier);

    if (!$type) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter a valid login identifier.'
        ]);
    }

    $user = $this->findCustomerByIdentifier($identifier, $type);

    if (!$user) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Customer account not found.'
        ]);
    }

    if (($user['status'] ?? '') !== 'active') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Your customer account is inactive.'
        ]);
    }

    // For email login, send to the registered email.
    // For mobile or User ID login, prefer verified mobile;
    // otherwise use the verified registered email.
    $contact = $this->getVerifiedLoginContact($user, $type);

    if (!$contact) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'No verified email or mobile number is available for OTP login.'
        ]);
    }

    $result = $this->createAndSendAuthOtp(
        $contact['value'],
        $contact['type'],
        'login'
    );

    if ($result['status']) {
        $this->session->set([
            'ajobmart_login_otp_customer_id' => (int) $user['id'],
            'ajobmart_login_otp_identifier' => $contact['value'],
            'ajobmart_login_otp_type' => $contact['type']
        ]);

        $result['message'] = 'Login OTP sent to your registered ' .
            ($contact['type'] === 'email' ? 'email address.' : 'mobile number.');
    }

    return $this->response->setJSON($result);
}


/**
 * VERIFY LOGIN OTP AND LOG IN CUSTOMER
 */
public function verifyLoginOtp()
{
    $otp = trim((string) $this->request->getPost('otp'));

    $customerId = (int) $this->session->get(
        'ajobmart_login_otp_customer_id'
    );

    $identifier = (string) $this->session->get(
        'ajobmart_login_otp_identifier'
    );

    $type = (string) $this->session->get(
        'ajobmart_login_otp_type'
    );

    if (
        !$customerId ||
        !$identifier ||
        !in_array($type, ['email', 'mobile'], true) ||
        !preg_match('/^[0-9]{6}$/', $otp)
    ) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Login verification session expired. Please request a new OTP.'
        ]);
    }

    $result = $this->verifyAuthOtp(
        $identifier,
        $type,
        'login',
        $otp
    );

    if (!$result['status']) {
        return $this->response->setJSON($result);
    }

    $user = $this->db->table('ajobmart_users')
        ->where('id', $customerId)
        ->get()
        ->getRowArray();

    $this->session->remove([
        'ajobmart_login_otp_customer_id',
        'ajobmart_login_otp_identifier',
        'ajobmart_login_otp_type'
    ]);

    if (!$user || ($user['status'] ?? '') !== 'active') {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Customer account is unavailable.'
        ]);
    }

    return $this->completeCustomerLogin($user);
}



/**
 * DETERMINE IDENTIFIER TYPE
 */
private function getIdentifierType(string $identifier): ?string
{
    if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        return 'email';
    }

    if (preg_match('/^[0-9]{10}$/', $identifier)) {
        return 'mobile';
    }

    if (preg_match('/^AJM[A-Z0-9]{1,27}$/i', $identifier)) {
        return 'user_id';
    }

    return null;
}


/**
 * FIND CUSTOMER BY IDENTIFIER
 */
private function findCustomerByIdentifier(
    string $identifier,
    string $type
): ?array {
    $builder = $this->db->table('ajobmart_users');

    if ($type === 'email') {
        $builder->where('email', strtolower($identifier));
    } elseif ($type === 'mobile') {
        $builder->where('mobile', $identifier);
    } else {
        $builder->where('user_id', strtoupper($identifier));
    }

    $user = $builder->get()->getRowArray();

    return $user ?: null;
}


/**
 * SELECT VERIFIED CONTACT FOR LOGIN OTP
 */
private function getVerifiedLoginContact(
    array $user,
    string $inputType
): ?array {
    if (
        $inputType === 'email' &&
        (int) ($user['email_verified'] ?? 0) === 1 &&
        !empty($user['email'])
    ) {
        return [
            'type' => 'email',
            'value' => strtolower($user['email'])
        ];
    }

    if (
        $inputType === 'mobile' &&
        (int) ($user['mobile_verified'] ?? 0) === 1 &&
        !empty($user['mobile'])
    ) {
        return [
            'type' => 'mobile',
            'value' => $user['mobile']
        ];
    }

    // User ID login prefers verified mobile.
    if (
        (int) ($user['mobile_verified'] ?? 0) === 1 &&
        !empty($user['mobile'])
    ) {
        return [
            'type' => 'mobile',
            'value' => $user['mobile']
        ];
    }

    if (
        (int) ($user['email_verified'] ?? 0) === 1 &&
        !empty($user['email'])
    ) {
        return [
            'type' => 'email',
            'value' => strtolower($user['email'])
        ];
    }

    return null;
}


/**
 * CREATE AND SEND AUTHENTICATION OTP
 */
private function createAndSendAuthOtp(
    string $identifier,
    string $type,
    string $purpose
): array {
    // Enforce 60-second resend cooldown.
    $previous = $this->authOtpModel->findLatestPending(
        $identifier,
        $purpose
    );

    if (
        $previous &&
        (time() - strtotime($previous->created_at)) < 60
    ) {
        return [
            'status' => false,
            'message' => 'Please wait before requesting another OTP.'
        ];
    }

    $this->authOtpModel->invalidatePreviousOtps(
        $identifier,
        $purpose
    );

    $otp = (string) random_int(100000, 999999);
    $now = time();

    $otpId = $this->authOtpModel->insert([
        'identifier' => $identifier,
        'identifier_type' => $type,
        'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
        'purpose' => $purpose,
        'expires_at' => date('Y-m-d H:i:s', $now + 300),
        'verified_at' => null,
        'attempts' => 0,
        'created_at' => date('Y-m-d H:i:s', $now)
    ]);

    if (!$otpId) {
        return [
            'status' => false,
            'message' => 'Unable to generate OTP. Please try again.'
        ];
    }

    if ($type === 'email') {
        $sent = $this->sendEmailOtp(
            $identifier,
            $otp,
            $purpose,
            'customer'
        );
    } else {
        $sent = $this->sendMobileOtp($identifier, $otp);
    }

    if (!$sent) {
        $this->authOtpModel->delete((int) $otpId);

        return [
            'status' => false,
            'message' => 'Unable to send OTP. Please try again.'
        ];
    }

    return [
        'status' => true,
        'message' => 'OTP sent successfully.'
    ];
}


/**
 * VERIFY HASHED AUTHENTICATION OTP
 */
private function verifyAuthOtp(
    string $identifier,
    string $type,
    string $purpose,
    string $otp
): array {
    $row = $this->authOtpModel
        ->where('identifier', $identifier)
        ->where('identifier_type', $type)
        ->where('purpose', $purpose)
        ->where('verified_at', null)
        ->orderBy('id', 'DESC')
        ->first();

    if (!$row) {
        return [
            'status' => false,
            'message' => 'Invalid OTP. Please request a new OTP.'
        ];
    }

    if (strtotime($row->expires_at) < time()) {
        return [
            'status' => false,
            'message' => 'OTP has expired. Please request a new OTP.'
        ];
    }

    if ((int) $row->attempts >= 5) {
        return [
            'status' => false,
            'message' => 'Maximum OTP attempts reached. Please request a new OTP.'
        ];
    }

    // Count every verification attempt.
    $this->authOtpModel->incrementAttempts((int) $row->id);

    if (!password_verify($otp, $row->otp_hash)) {
        return [
            'status' => false,
            'message' => 'Invalid OTP.'
        ];
    }

    if (!$this->authOtpModel->markVerified((int) $row->id)) {
        return [
            'status' => false,
            'message' => 'Unable to verify OTP. Please try again.'
        ];
    }

    return [
        'status' => true,
        'message' => 'OTP verified successfully.'
    ];
}


/**
 * SEND SMS THROUGH SMSGATEWAYHUB
 *
 * Configure credentials in .env.
 * The message must match your approved DLT template.
 */
private function sendMobileOtp(string $mobile, string $otp): bool
{
    $apiKey = (string) env('SMSGATEWAYHUB_API_KEY');
    $senderId = (string) env('SMSGATEWAYHUB_SENDER_ID');
    $entityId = (string) env('SMSGATEWAYHUB_ENTITY_ID');
    $templateId = (string) env('SMSGATEWAYHUB_TEMPLATE_ID');

    if (!$apiKey || !$senderId || !$entityId || !$templateId) {
        log_message('error', 'SMSGatewayHub configuration is incomplete.');
        return false;
    }

    $number = preg_replace('/\D+/', '', $mobile);

    if (strlen($number) === 10) {
        $number = '91' . $number;
    }

    // Replace this text with the exact approved DLT template.
    $message = 'Your Ajobmart OTP is ' . $otp .
        '. Valid for 5 minutes. Do not share it.';

    $params = [
        'APIKey' => $apiKey,
        'senderid' => $senderId,
        'channel' => env('SMSGATEWAYHUB_CHANNEL', '2'),
        'DCS' => '0',
        'flashsms' => '0',
        'number' => $number,
        'text' => $message,
        'route' => env('SMSGATEWAYHUB_ROUTE', '1'),
        'EntityId' => $entityId,
        'dlttemplateid' => $templateId
    ];

    $url = 'https://www.smsgatewayhub.com/api/mt/SendSMS?' .
        http_build_query($params);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ]);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false || $curlError || $httpCode < 200 || $httpCode >= 300) {
        log_message('error', 'SMSGatewayHub delivery request failed. HTTP: ' . $httpCode);
        return false;
    }

    // Provider responses vary by account/API configuration.
    // Inspect the response format against your SMSGatewayHub account
    // before treating every HTTP 200 as a successful SMS delivery.
    log_message('info', 'SMSGatewayHub returned HTTP ' . $httpCode);

    return true;
}


/**
 * CLEAR TEMPORARY REGISTRATION SESSION
 */
private function clearUnifiedRegistrationSession(): void
{
    $this->session->remove([
        'ajobmart_unified_registration_identifier',
        'ajobmart_unified_registration_type',
        'ajobmart_unified_registration_verified_at'
    ]);
}

}
