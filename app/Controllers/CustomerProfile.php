<?php

namespace App\Controllers;

use App\Controllers\BaseController;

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
}
