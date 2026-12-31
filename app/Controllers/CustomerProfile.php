<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Libraries\SMSGatewayHub;

class CustomerProfile extends BaseController
{
    protected $db;
    protected $layout = 'layouts/default_header';

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * CUSTOMER PROFILE PAGE
     */
    
    public function index()
    {
        if (!$this->session->get('ajobmart_customer_logged_in')) {
            return redirect()->to(site_url('/'));
        }

        $customerId = (int) $this->session->get(
            'ajobmart_customer_db_id'
        );

        $customer = $this->db->table('ajobmart_users')
            ->where('id', $customerId)
            ->get()
            ->getRowArray();

        if (!$customer) {
            $this->session->remove([
                'ajobmart_customer_logged_in',
                'ajobmart_customer_db_id',
                'ajobmart_customer_user_id',
                'ajobmart_customer_name',
                'ajobmart_customer_email',
                'ajobmart_customer_mobile',
                'ajobmart_customer_coupon_amount',
                'ajobmart_customer_reference_status',
                'ajobmart_customer_image',
            ]);

            return redirect()->to(site_url('/'));
        }

        $customerImageUrl = !empty($customer['profile_image'])
            ? site_url('shared-images/' . ltrim($customer['profile_image'], '/'))
            : base_url('assets/images/default-user.png');

        $this->session->set(
            'ajobmart_customer_image',
            $customerImageUrl
        );

        return $this->view('customer/profile', [
            'title'            => 'My Profile',
            'customer'         => $customer,
            'customerImageUrl' => $customerImageUrl,
        ]);
    }


    /**
     * UPDATE CUSTOMER PROFILE
     */
    
public function update()
{
    if (!$this->session->get('ajobmart_customer_logged_in')) {
        return redirect()->to(site_url('/'));
    }

    $customerId = (int) $this->session->get(
        'ajobmart_customer_db_id'
    );

    $customer = $this->db->table('ajobmart_users')
        ->where('id', $customerId)
        ->get()
        ->getRowArray();

    if (!$customer) {
        return redirect()->to(site_url('/'));
    }

    $updateData = [
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    // Update name if submitted.
    $name = trim((string) $this->request->getPost('name'));

    if ($name !== '') {
        $updateData['name'] = $name;
    }

    // Profile image upload.
    $file = $this->request->getFile('profile_image');

    if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {

        if (!$file->isValid()) {
            return redirect()->back()
                ->with('error', 'Profile image upload failed.');
        }

        // Maximum 5 MB.
        if ($file->getSize() > 5 * 1024 * 1024) {
            return redirect()->back()
                ->with('error', 'Image size must not exceed 5 MB.');
        }

        // Validate actual detected MIME type.
        $allowedMimeTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $mimeType = $file->getMimeType();

        if (!isset($allowedMimeTypes[$mimeType])) {
            return redirect()->back()
                ->with('error', 'Only JPG, PNG and WebP images are allowed.');
        }

        // Existing shared upload directory from .env.
        $sharedPath = rtrim(
            (string) env('AJOBMART_SHARED_UPLOAD_PATH'),
            '/\\'
        );

        if ($sharedPath === '') {
            return redirect()->back()
                ->with('error', 'Shared image upload directory is not configured.');
        }

        $yearMonth = date('Y/m');

        $relativeDirectory = 'uploads/customer-profiles/' . $yearMonth;

        $uploadDirectory = $sharedPath . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);

        if (
            !is_dir($uploadDirectory)
            && !mkdir($uploadDirectory, 0755, true)
            && !is_dir($uploadDirectory)
        ) {
            return redirect()->back()
                ->with('error', 'Unable to create profile image directory.');
        }

        $newFileName = $file->getRandomName();

        try {
            $file->move($uploadDirectory, $newFileName);
        } catch (\Throwable $e) {
            log_message('error', 'Customer profile image upload: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Unable to upload profile image.');
        }

        // Save relative path in database.
        $updateData['profile_image'] =
            $relativeDirectory . '/' . $newFileName;
    }

    if (count($updateData) === 1) {
        return redirect()->back()
            ->with('error', 'Please enter your name or select a profile image.');
    }

    $this->db->transStart();

    $this->db->table('ajobmart_users')
        ->where('id', $customerId)
        ->update($updateData);

    $this->db->transComplete();

    if ($this->db->transStatus() === false) {
        return redirect()->back()
            ->with('error', 'Unable to update your profile.');
    }

    // Refresh session values.
    if (isset($updateData['name'])) {
        $this->session->set(
            'ajobmart_customer_name',
            $updateData['name']
        );
    }

    if (isset($updateData['profile_image'])) {
        $imageUrl = site_url(
            'shared-images/' . $updateData['profile_image']
        );

        $this->session->set(
            'ajobmart_customer_image',
            $imageUrl
        );
    }

    return redirect()->to(site_url('customer-profile'))
        ->with('success', 'Your profile has been updated successfully.');
}


/**
 * SEND PROFILE VERIFICATION OTP
 */
public function sendProfileVerificationOtp()
{
    if (!$this->session->get('ajobmart_customer_logged_in')) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please login again.'
        ]);
    }

    $customerId = (int) $this->session->get(
        'ajobmart_customer_db_id'
    );

    $type = trim((string) $this->request->getPost('type'));
    $identifier = trim((string) $this->request->getPost('identifier'));

    if (!in_array($type, ['mobile', 'email'], true)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid verification type.'
        ]);
    }

    if ($type === 'email') {
        $identifier = strtolower($identifier);

        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Please enter a valid email address.'
            ]);
        }
    } else {
        $identifier = preg_replace('/\D+/', '', $identifier);

        if (!preg_match('/^[0-9]{10}$/', $identifier)) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Please enter a valid 10-digit mobile number.'
            ]);
        }
    }

    $customer = $this->db->table('ajobmart_users')
        ->where('id', $customerId)
        ->get()
        ->getRowArray();

    if (!$customer) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Customer account not found.'
        ]);
    }

    // Do not send OTP if this contact is already verified.
    if (
        $type === 'mobile' &&
        ($customer['mobile'] ?? '') === $identifier &&
        (int) ($customer['mobile_verified'] ?? 0) === 1
    ) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This mobile number is already verified.'
        ]);
    }

    if (
        $type === 'email' &&
        strtolower((string) ($customer['email'] ?? '')) === $identifier &&
        (int) ($customer['email_verified'] ?? 0) === 1
    ) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This email address is already verified.'
        ]);
    }

    // Prevent using another customer's contact information.
    $duplicateQuery = $this->db->table('ajobmart_users')
        ->where($type, $identifier)
        ->where('id !=', $customerId);

    if ($duplicateQuery->countAllResults() > 0) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This ' . $type . ' is already registered with another account.'
        ]);
    }

    $purpose = $type === 'mobile'
        ? 'profile_mobile'
        : 'profile_email';

    // Enforce 60-second resend cooldown.
    $previous = $this->db->table('ajobmart_auth_otps')
        ->where('identifier', $identifier)
        ->where('identifier_type', $type)
        ->where('purpose', $purpose)
        ->where('verified_at', null)
        ->orderBy('id', 'DESC')
        ->get()
        ->getRowArray();

    if (
        $previous &&
        (time() - strtotime($previous['created_at'])) < 60
    ) {
        $remaining = 60 - (
            time() - strtotime($previous['created_at'])
        );

        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please wait ' . $remaining . ' seconds before requesting another OTP.'
        ]);
    }

    // Invalidate previous pending OTPs for this identifier and purpose.
    $this->db->table('ajobmart_auth_otps')
        ->where('identifier', $identifier)
        ->where('identifier_type', $type)
        ->where('purpose', $purpose)
        ->where('verified_at', null)
        ->update([
            'expires_at' => date('Y-m-d H:i:s')
        ]);

    $otp = (string) random_int(100000, 999999);
    $now = time();

    $inserted = $this->db->table('ajobmart_auth_otps')->insert([
        'identifier'      => $identifier,
        'identifier_type' => $type,
        'otp_hash'        => password_hash($otp, PASSWORD_DEFAULT),
        'purpose'         => $purpose,
        'expires_at'      => date('Y-m-d H:i:s', $now + ($type === 'mobile' ? 600 : 300)),
        'verified_at'     => null,
        'attempts'        => 0,
        'created_at'      => date('Y-m-d H:i:s', $now)
    ]);

    $otpId = $this->db->insertID();

    if (!$inserted || !$otpId) {
        return $this->profileOtpJson([
            'status' => false,
            'message' => 'Unable to generate OTP.'
        ]);
    }

    // Send OTP through existing Ajobmart services.
        // Send OTP through existing Ajobmart services.
    if ($type === 'email') {
        $sent = $this->sendEmailOtp(
            $identifier,
            $otp,
            'profile_verification',
            'customer'
        );
    } else {
        $result = (new SMSGatewayHub())->sendOtp($identifier, $otp);
        $sent   = $result['success'];
    }

    if (!$sent) {
        $this->db->table('ajobmart_auth_otps')
            ->where('id', $otpId)
            ->delete();

        return $this->response->setJSON([
            'status' => false,
            'message' => 'Unable to send OTP. Please try again.'
        ]);
    }

    return $this->response->setJSON([
        'status' => true,
        'message' => 'OTP sent successfully.',
        'type' => $type,
        'identifier' => $identifier
    ]);
}


/**
 * VERIFY PROFILE OTP AND SAVE CONTACT
 */
public function verifyProfileContactOtp()
{
    if (!$this->session->get('ajobmart_customer_logged_in')) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please login again.'
        ]);
    }

    $customerId = (int) $this->session->get(
        'ajobmart_customer_db_id'
    );

    $type = trim((string) $this->request->getPost('type'));
    $identifier = trim((string) $this->request->getPost('identifier'));
    $otp = trim((string) $this->request->getPost('otp'));

    if (!in_array($type, ['mobile', 'email'], true)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid verification type.'
        ]);
    }

    if (!preg_match('/^[0-9]{6}$/', $otp)) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Please enter the six-digit OTP.'
        ]);
    }

    if ($type === 'email') {
        $identifier = strtolower($identifier);

        if (!filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid email address.'
            ]);
        }
    } else {
        $identifier = preg_replace('/\D+/', '', $identifier);

        if (!preg_match('/^[0-9]{10}$/', $identifier)) {
            return $this->response->setJSON([
                'status' => false,
                'message' => 'Invalid mobile number.'
            ]);
        }
    }

    $purpose = $type === 'mobile'
        ? 'profile_mobile'
        : 'profile_email';

    $otpRow = $this->db->table('ajobmart_auth_otps')
        ->where('identifier', $identifier)
        ->where('identifier_type', $type)
        ->where('purpose', $purpose)
        ->where('verified_at', null)
        ->orderBy('id', 'DESC')
        ->get()
        ->getRowArray();

    if (!$otpRow) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Invalid OTP. Please request a new OTP.'
        ]);
    }

    if (strtotime($otpRow['expires_at']) < time()) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'OTP expired. Please request a new OTP.'
        ]);
    }

    if ((int) $otpRow['attempts'] >= 5) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Maximum verification attempts reached. Please request a new OTP.'
        ]);
    }

    // Count this verification attempt.
    $this->db->table('ajobmart_auth_otps')
        ->set('attempts', 'attempts + 1', false)
        ->where('id', (int) $otpRow['id'])
        ->update();

    if (!password_verify($otp, $otpRow['otp_hash'])) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'Incorrect OTP.'
        ]);
    }

    // Check duplicate contact again before saving.
    $duplicate = $this->db->table('ajobmart_users')
        ->where($type, $identifier)
        ->where('id !=', $customerId)
        ->countAllResults();

    if ($duplicate > 0) {
        return $this->response->setJSON([
            'status' => false,
            'message' => 'This contact information is already registered.'
        ]);
    }

    $this->db->transBegin();

    $this->db->table('ajobmart_auth_otps')
        ->where('id', (int) $otpRow['id'])
        ->where('verified_at', null)
        ->update([
            'verified_at' => date('Y-m-d H:i:s')
        ]);

    $updateData = [
        $type => $identifier,
        $type . '_verified' => 1,
        'updated_at' => date('Y-m-d H:i:s')
    ];

    $this->db->table('ajobmart_users')
        ->where('id', $customerId)
        ->update($updateData);

    if ($this->db->transStatus() === false) {
        $this->db->transRollback();

        return $this->response->setJSON([
            'status' => false,
            'message' => 'Unable to save verified contact information.'
        ]);
    }

    $this->db->transCommit();

    // Refresh customer session.
    if ($type === 'email') {
        $this->session->set(
            'ajobmart_customer_email',
            $identifier
        );
    } else {
        $this->session->set(
            'ajobmart_customer_mobile',
            $identifier
        );
    }

    return $this->response->setJSON([
        'status' => true,
        'message' => ucfirst($type) . ' verified successfully.',
        'type' => $type,
        'identifier' => $identifier
    ]);
}


/**
 * SEND MOBILE OTP THROUGH SMSGATEWAYHUB
 */
private function sendProfileMobileOtp(
    string $mobile,
    string $otp
): bool {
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

    // Must match your approved DLT template.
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

    if (
        $response === false ||
        $curlError ||
        $httpCode < 200 ||
        $httpCode >= 300
    ) {
        log_message(
            'error',
            'SMSGatewayHub request failed. HTTP: ' . $httpCode
        );

        return false;
    }

    $result = json_decode($response, true);

    // SMSGatewayHub success response uses ErrorCode 000.
    if (
        !is_array($result) ||
        (string) ($result['ErrorCode'] ?? '') !== '000'
    ) {
        log_message(
            'error',
            'SMSGatewayHub rejected OTP request: ' . $response
        );

        return false;
    }

    return true;
}

private function profileOtpJson(array $data)
{
    $data['csrfHash'] = csrf_hash();

    return $this->response->setJSON($data);
}

public function changePassword()
{
    $reply = fn (bool $status, string $message) => $this->response->setJSON([
        'status'   => $status,
        'message'  => $message,
        'csrfHash' => csrf_hash(),
    ]);

    $id = (int) session()->get('ajobmart_customer_db_id');

    if (! session()->get('ajobmart_customer_logged_in') || $id < 1) {
        return $reply(false, 'Please log in again.');
    }

    $new     = (string) $this->request->getPost('new_password');
    $confirm = (string) $this->request->getPost('confirm_password');

    if (strlen($new) < 8 || strlen($new) > 72) {
        return $reply(false, 'Password must be 8 to 72 characters.');
    }

    if ($new !== $confirm) {
        return $reply(false, 'Passwords do not match.');
    }

    $db   = db_connect();
    $user = $db->table('ajobmart_users')->select('mobile')->where('id', $id)->get()->getRowArray();

    if (! $user) {
        return $reply(false, 'Account not found.');
    }

    if ($new === $user['mobile']) {
        return $reply(false, 'Do not use your mobile number as the password.');
    }

    $saved = $db->table('ajobmart_users')->where('id', $id)->update([
        'password'   => password_hash($new, PASSWORD_DEFAULT),
        'updated_at' => date('Y-m-d H:i:s'),
    ]);

    return $saved
        ? $reply(true, 'Password changed successfully.')
        : $reply(false, 'Could not change the password.');
}

}
