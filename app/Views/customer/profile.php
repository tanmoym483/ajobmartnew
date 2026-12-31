<?php
$customerImage = session()->get('ajobmart_customer_image')
    ?: base_url('assets/images/default-user.png');

$name = old('name', $customer['name'] ?? '');
$userId = $customer['user_id'] ?? '';
$mobile = $customer['mobile'] ?? '';
$email = $customer['email'] ?? '';
$referenceStatus = strtolower($customer['reference_status'] ?? 'pending');

$pwRow = db_connect()->table('ajobmart_users')
    ->select('password')
    ->where('id', (int) session()->get('ajobmart_customer_db_id'))
    ->get()->getRowArray();

$usesMobilePassword = $pwRow && $mobile !== '' && password_verify($mobile, $pwRow['password']);
?>

<style>
.aj-profile-page {
    max-width: 1050px;
    margin: 0 auto;
    padding: 20px 14px 45px;
}

.aj-profile-heading {
    font-weight: 700;
    color: #252525;
}

.aj-profile-card {
    background: #fff;
    border: 1px solid #e9e9e9;
    border-radius: 14px;
    padding: 22px;
    box-shadow: 0 3px 14px rgba(0,0,0,.04);
    margin-bottom: 18px;
}

.aj-profile-avatar {
    width: 90px;
    height: 90px;
    object-fit: cover;
    border-radius: 50%;
    border: 3px solid #f1f1f1;
}

.aj-profile-label {
    font-size: 13px;
    font-weight: 600;
    color: #666;
    margin-bottom: 7px;
}

.aj-profile-input {
    min-height: 46px;
    border-radius: 9px;
    border: 1px solid #ddd;
}

.aj-profile-input:focus {
    border-color: #f28c28;
    box-shadow: 0 0 0 3px rgba(242,140,40,.12);
}

.aj-profile-readonly {
    background: #f7f7f7;
}

.aj-profile-save {
    background: #f28c28;
    border: none;
    color: #fff;
    border-radius: 9px;
    padding: 11px 25px;
    font-weight: 600;
}

.aj-profile-save:hover {
    background: #df7717;
    color: #fff;
}

.aj-profile-status {
    text-transform: capitalize;
}

@media(max-width:576px) {
    .aj-profile-page {
        padding: 15px 10px 35px;
    }

    .aj-profile-card {
        padding: 16px;
    }

    .aj-profile-avatar {
        width: 72px;
        height: 72px;
    }
}


/* PROFILE PHOTO */

.aj-profile-photo-wrapper {
    position: relative;
    width: 100px;
    height: 100px;
    flex-shrink: 0;
}

.aj-profile-avatar {
    width: 100px;
    height: 100px;
    object-fit: cover;
    border-radius: 50%;
    border: 3px solid #f1f1f1;
    transition: transform .2s ease;
}

.aj-profile-zoom-trigger:hover {
    transform: scale(1.04);
}

.aj-profile-edit-icon {
    position: absolute;
    right: 0;
    bottom: 2px;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #f28c28;
    color: #fff;
    border: 3px solid #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 2px 7px rgba(0,0,0,.18);
    z-index: 2;
}

.aj-profile-edit-icon:hover {
    background: #df7717;
}

/* EDIT MODAL */

.aj-profile-modal-image {
    width: 150px;
    height: 150px;
    object-fit: cover;
    border-radius: 50%;
    border: 3px solid #eee;
}

.aj-profile-upload-box {
    border: 2px dashed #ddd;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    background: #fafafa;
}

.aj-profile-upload-box:hover {
    border-color: #f28c28;
}

.aj-profile-modal-save {
    background: #f28c28;
    color: white;
    border: none;
    border-radius: 9px;
    padding: 10px 22px;
    font-weight: 600;
}

.aj-profile-modal-save:hover {
    background: #df7717;
    color: white;
}

/* ZOOM MODAL */

.aj-profile-zoom-image {
    width: 100%;
    max-height: 75vh;
    object-fit: contain;
    border-radius: 10px;
}

@media(max-width:576px) {
    .aj-profile-photo-wrapper,
    .aj-profile-avatar {
        width: 80px;
        height: 80px;
    }

    .aj-profile-edit-icon {
        width: 30px;
        height: 30px;
    }
}



.aj-contact-verification-item {
    padding: 5px 0;
}

.aj-contact-verify-btn {
    background: #fff7ed;
    border: 1px solid #f28c28;
    color: #e47b17;
    border-radius: 8px;
    padding: 8px 15px;
    font-size: 13px;
    font-weight: 650;
}

.aj-contact-verify-btn:hover {
    background: #f28c28;
    color: #fff;
}

.aj-contact-otp-input {
    height: 48px;
    border-radius: 9px;
    letter-spacing: 5px;
    font-size: 20px;
    text-align: center;
    font-weight: 700;
}

.aj-contact-modal-btn {
    background: #f28c28;
    border: none;
    color: #fff;
    border-radius: 9px;
    padding: 10px 20px;
    font-weight: 650;
}

.aj-contact-modal-btn:hover {
    background: #df7717;
    color: #fff;
}

.aj-contact-message {
    font-size: 13px;
    margin-top: 12px;
}



/* =====================================
   AJOBMART PASSWORD SECURITY CARD
===================================== */

.aj-security-card {
    background: #fff;
    border: 1px solid #ededed;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 3px 14px rgba(0,0,0,.035);
    transition: box-shadow .2s ease;
}

.aj-security-card:hover {
    box-shadow: 0 5px 18px rgba(0,0,0,.06);
}

/* HEADER */

.aj-security-card-header {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 17px 20px;
    background: #fffaf5;
    border-bottom: 1px solid #f4eee7;
}

.aj-security-icon {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 12px;
    background: #fff0df;
    color: #ed831e;
    font-size: 21px;
}

.aj-security-heading {
    flex: 1;
    min-width: 0;
}

.aj-security-heading h6 {
    font-size: 15px;
    font-weight: 700;
    color: #292929;
    margin: 0 0 3px;
}

.aj-security-heading small {
    font-size: 12px;
    color: #777;
}

.aj-security-status {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: #198754;
    background: #eaf7ef;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}

/* MAIN PASSWORD ROW */

.aj-security-main {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 17px 20px;
}

.aj-security-password-icon {
    width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 11px;
    background: #f5f5f5;
    color: #555;
    font-size: 19px;
}

.aj-security-password-info {
    flex: 1;
    min-width: 0;
}

.aj-security-password-title {
    font-size: 14px;
    font-weight: 700;
    color: #333;
}

.aj-security-password-subtitle {
    font-size: 12px;
    color: #888;
    margin-top: 3px;
}

.aj-security-expand-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 1px solid #f1d7bb;
    background: #fff8f0;
    color: #e77e1c;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all .2s ease;
}

.aj-security-expand-btn:hover {
    background: #fff0df;
}

.aj-security-expand-btn i {
    transition: transform .2s ease;
}

.aj-security-expand-btn[aria-expanded="true"] i {
    transform: rotate(180deg);
}

/* EXPANDED OPTIONS */

.aj-security-options {
    padding: 5px 20px 15px;
    background: #fff;
}

.aj-security-option {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 0;
}

.aj-security-option-icon {
    width: 37px;
    height: 37px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: #f3f4f6;
    color: #666;
    border-radius: 10px;
    font-size: 16px;
}

.aj-security-orange-icon {
    background: #fff0df;
    color: #e98222;
}

.aj-security-option-content {
    flex: 1;
    min-width: 0;
}

.aj-security-option-title {
    font-size: 13px;
    font-weight: 700;
    color: #333;
}

.aj-security-option-description {
    font-size: 11px;
    color: #888;
    margin-top: 3px;
}

.aj-security-action-btn,
.aj-security-change-btn {
    border: none;
    background: transparent;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}

.aj-security-action-btn {
    color: #666;
}

.aj-security-change-btn {
    color: #e98222;
}

.aj-security-action-btn i {
    transition: transform .2s ease;
}

.aj-security-action-btn[aria-expanded="true"] i {
    transform: rotate(180deg);
}

.aj-security-change-btn:hover {
    color: #c9680d;
}

.aj-security-divider {
    border-top: 1px solid #f0f0f0;
}

/* PASSWORD DETAILS */

.aj-security-password-details {
    padding: 5px 0 12px 49px;
}

.aj-security-warning,
.aj-security-encrypted {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px;
    border-radius: 9px;
    font-size: 12px;
    line-height: 1.6;
}

.aj-security-warning {
    background: #fff8eb;
    color: #8a5b12;
}

.aj-security-encrypted {
    background: #eef8f2;
    color: #267348;
}

.aj-security-warning > i,
.aj-security-encrypted > i {
    font-size: 17px;
    margin-top: 2px;
    flex-shrink: 0;
}

.aj-security-warning p,
.aj-security-encrypted p {
    margin: 4px 0 0;
    color: #666;
}

/* MOBILE */

@media (max-width: 576px) {

    .aj-security-card {
        border-radius: 12px;
    }

    .aj-security-card-header {
        padding: 14px;
        gap: 10px;
    }

    .aj-security-heading h6 {
        font-size: 14px;
    }

    .aj-security-heading small {
        font-size: 10px;
    }

    .aj-security-status {
        font-size: 10px;
        padding: 5px 7px;
    }

    .aj-security-main {
        padding: 14px;
        gap: 9px;
    }

    .aj-security-options {
        padding-left: 14px;
        padding-right: 14px;
    }

    .aj-security-option {
        gap: 9px;
    }

    .aj-security-option-description {
        font-size: 10px;
    }

    .aj-security-password-details {
        padding-left: 0;
    }

    .aj-security-expand-btn {
        padding: 7px 9px;
    }
}

</style>

<div class="aj-profile-page">

    <div class="d-flex align-items-center gap-3 mb-4">

        <a href="<?= site_url('/') ?>"
           class="btn btn-light border rounded-circle"
           style="width:42px;height:42px;display:grid;place-items:center;">
            <i class="bi bi-arrow-left"></i>
        </a>

        <div>
            <h4 class="aj-profile-heading mb-1">My Profile</h4>
            <small class="text-muted">
                Manage your Ajobmart account information
            </small>
        </div>

    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- PROFILE HEADER -->
        
    

    <div class="aj-profile-card">

        <div class="d-flex align-items-center gap-3 flex-wrap">

            <!-- PROFILE IMAGE -->
            <div class="aj-profile-photo-wrapper">

                <img
                    src="<?= esc($customerImageUrl, 'attr') ?>"
                    alt="Profile Photo"
                    id="ajProfileImagePreview"
                    class="aj-profile-avatar aj-profile-zoom-trigger"
                    data-bs-toggle="modal"
                    data-bs-target="#ajProfileZoomModal"
                    style="cursor:zoom-in;"
                >

                <!-- EDIT PENCIL -->
                <button
                    type="button"
                    class="aj-profile-edit-icon"
                    data-bs-toggle="modal"
                    data-bs-target="#ajProfileEditModal"
                    aria-label="Edit profile photo"
                >
                    <i class="bi bi-pencil-fill"></i>
                </button>

            </div>

            <!-- CUSTOMER DETAILS -->
            <div>
                <h5 class="fw-bold mb-1">
                    <?= esc($customer['name'] ?? 'Customer') ?>
                </h5>

                <div class="text-muted small mb-2">
                    Customer ID: <?= esc($userId) ?>
                </div>

                <span class="badge bg-success-subtle text-success">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Active Account
                </span>
            </div>

        </div>

    </div>


    <!-- PERSONAL INFORMATION -->
    <div class="aj-profile-card">

        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h5 class="fw-bold mb-1">Personal Information</h5>
                <small class="text-muted">
                    Update your basic customer details
                </small>
            </div>

            <i class="bi bi-person-lines-fill fs-3 text-secondary"></i>
        </div>

        <form action="<?= site_url('customer-profile/update') ?>"
              method="post">

            <?= csrf_field() ?>

            <div class="row g-3">

                <!-- NAME -->
                <div class="col-md-6">
                    <label class="aj-profile-label">
                        Full Name
                    </label>

                    <input type="text"
                           name="name"
                           class="form-control aj-profile-input"
                           value="<?= esc($name) ?>"
                           maxlength="150"
                           required>
                </div>

                <!-- USER ID -->
                <div class="col-md-6">
                    <label class="aj-profile-label">
                        Customer User ID
                    </label>

                    <input type="text"
                           class="form-control aj-profile-input aj-profile-readonly"
                           value="<?= esc($userId) ?>"
                           readonly>
                </div>

                <!-- MOBILE -->
                <div class="col-md-6">
                    <label class="aj-profile-label">
                        Mobile Number
                    </label>

                    <input type="text"
                           class="form-control aj-profile-input aj-profile-readonly"
                           value="<?= esc($mobile) ?>"
                           readonly>

                    <small class="text-muted">
                        Mobile number changes require verification.
                    </small>
                </div>

                <!-- EMAIL -->
                <div class="col-md-6">
                    <label class="aj-profile-label">
                        Email Address
                    </label>

                    <input type="email"
                           class="form-control aj-profile-input aj-profile-readonly"
                           value="<?= esc($email) ?>"
                           readonly>

                    <small class="text-muted">
                        Email changes require OTP verification.
                    </small>
                </div>

            </div>

            <div class="mt-4">
                <button type="submit" class="btn aj-profile-save">
                    <i class="bi bi-check-circle me-1"></i>
                    Save Changes
                </button>
            </div>

        </form>

    </div>


<?php
$mobileValue = trim((string) ($customer['mobile'] ?? ''));
$emailValue = trim((string) ($customer['email'] ?? ''));

$mobileVerified = (int) ($customer['mobile_verified'] ?? 0) === 1;
$emailVerified = (int) ($customer['email_verified'] ?? 0) === 1;
?>

<!-- CONTACT VERIFICATION -->
<div class="aj-profile-card">

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h5 class="fw-bold mb-1">Contact Verification</h5>
            <small class="text-muted">
                Verify your mobile number and email address.
            </small>
        </div>

        <i class="bi bi-shield-check fs-3 text-secondary"></i>
    </div>

    <!-- MOBILE VERIFICATION -->
    <div class="aj-contact-verification-item">

        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">

            <div>
                <div class="fw-semibold">
                    <i class="bi bi-phone me-2"></i>
                    Mobile Number
                </div>

                <div class="text-muted small mt-1">
                    <?= $mobileValue !== ''
                        ? esc($mobileValue)
                        : 'No mobile number added' ?>
                </div>
            </div>

            <?php if ($mobileVerified): ?>

                <span class="badge bg-success">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Verified
                </span>

            <?php else: ?>

                <span class="badge bg-warning text-dark">
                    Not Verified
                </span>

            <?php endif; ?>

        </div>

        <?php if (!$mobileVerified): ?>

            <button
                type="button"
                class="btn aj-contact-verify-btn mt-3"
                data-type="mobile"
                data-value="<?= esc($mobileValue, 'attr') ?>"
                data-bs-toggle="modal"
                data-bs-target="#ajContactVerificationModal">

                <i class="bi bi-shield-check me-1"></i>

                <?= $mobileValue !== ''
                    ? 'Verify Mobile'
                    : 'Add & Verify Mobile' ?>

            </button>

        <?php endif; ?>

    </div>

    <hr>

    <!-- EMAIL VERIFICATION -->
    <div class="aj-contact-verification-item">

        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">

            <div>
                <div class="fw-semibold">
                    <i class="bi bi-envelope me-2"></i>
                    Email Address
                </div>

                <div class="text-muted small mt-1">
                    <?= $emailValue !== ''
                        ? esc($emailValue)
                        : 'No email address added' ?>
                </div>
            </div>

            <?php if ($emailVerified): ?>

                <span class="badge bg-success">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Verified
                </span>

            <?php else: ?>

                <span class="badge bg-warning text-dark">
                    Not Verified
                </span>

            <?php endif; ?>

        </div>

        <?php if (!$emailVerified): ?>

            <button
                type="button"
                class="btn aj-contact-verify-btn mt-3"
                data-type="email"
                data-value="<?= esc($emailValue, 'attr') ?>"
                data-bs-toggle="modal"
                data-bs-target="#ajContactVerificationModal">

                <i class="bi bi-shield-check me-1"></i>

                <?= $emailValue !== ''
                    ? 'Verify Email'
                    : 'Add & Verify Email' ?>

            </button>

        <?php endif; ?>

    </div>

</div>


    <!-- ACCOUNT INFORMATION -->
    <div class="aj-profile-card">

        <h5 class="fw-bold mb-3">
            <i class="bi bi-shield-check me-2"></i>
            Account Information
        </h5>

        <div class="row g-3">

            <div class="col-md-6">
                <div class="aj-profile-label">Account Status</div>
                <span class="badge bg-success">
                    <?= esc(ucfirst($customer['status'] ?? 'Active')) ?>
                </span>
            </div>

            <div class="col-md-6">
                <div class="aj-profile-label">Email Verification</div>

                <?php if ((int)($customer['email_verified'] ?? 0) === 1): ?>
                    <span class="badge bg-success">
                        Verified
                    </span>
                <?php else: ?>
                    <span class="badge bg-warning text-dark">
                        Not Verified
                    </span>
                <?php endif; ?>
            </div>

            <div class="col-md-6">
                <div class="aj-profile-label">Reference Status</div>

                <span class="badge
                    <?= $referenceStatus === 'approved'
                        ? 'bg-success'
                        : 'bg-warning text-dark' ?>">
                    <?= esc(ucfirst($referenceStatus)) ?>
                </span>
            </div>

            <div class="col-md-6">
                <div class="aj-profile-label">Member Since</div>
                <div>
                    <?= !empty($customer['created_at'])
                        ? esc(date('d M Y', strtotime($customer['created_at'])))
                        : '—' ?>
                </div>
            </div>

          
<!-- SETUP PASSWORD -->
<div class="col-12">
    <div class="aj-security-card">

        <div class="aj-security-card-header">

            <div class="aj-security-icon">
                <i class="bi bi-shield-lock-fill"></i>
            </div>

            <div class="aj-security-heading">
                <h6>Password & Security</h6>
                <small>Manage your account password securely</small>
            </div>

            <span class="aj-security-status">
                <i class="bi bi-check-circle-fill"></i>
                Protected
            </span>

        </div>

        <div class="aj-security-main">

            <div class="aj-security-password-icon">
                <i class="bi bi-key-fill"></i>
            </div>

            <div class="aj-security-password-info">
                <div class="aj-security-password-title">
                    Account Password
                </div>

                <div class="aj-security-password-subtitle">
                    Your password is securely managed
                </div>
            </div>

            <button
                type="button"
                class="aj-security-expand-btn"
                data-bs-toggle="collapse"
                data-bs-target="#ajPasswordOptions"
                aria-expanded="false"
                aria-controls="ajPasswordOptions">

                <span class="aj-security-expand-text">
                    Manage
                </span>

                <i class="bi bi-chevron-down"></i>

            </button>

        </div>

        <div class="collapse" id="ajPasswordOptions">

            <div class="aj-security-options">

                <!-- PASSWORD INFORMATION -->
                <div class="aj-security-option">

                    <div class="aj-security-option-icon">
                        <i class="bi bi-eye"></i>
                    </div>

                    <div class="aj-security-option-content">

                        <div class="aj-security-option-title">
                            Password Information
                        </div>

                        <div class="aj-security-option-description">
                            Check your current password status
                        </div>

                    </div>

                    <button
                        type="button"
                        class="aj-security-action-btn"
                        data-bs-toggle="collapse"
                        data-bs-target="#ajPasswordView"
                        aria-expanded="false"
                        aria-controls="ajPasswordView">

                        View
                        <i class="bi bi-chevron-down"></i>

                    </button>

                </div>

                <div class="collapse" id="ajPasswordView">

                    <div class="aj-security-password-details">

                        <?php if ($usesMobilePassword): ?>

                            <div class="aj-security-warning">
                                <i class="bi bi-exclamation-triangle-fill"></i>

                                <div>
                                    <strong>Default password detected</strong>

                                    <p>
                                        Your password is currently your mobile
                                        number:
                                        <strong><?= esc($mobile) ?></strong>.
                                    </p>

                                    <p class="mb-0">
                                        Please change it to keep your account safe.
                                    </p>
                                </div>
                            </div>

                        <?php else: ?>

                            <div class="aj-security-encrypted">
                                <i class="bi bi-shield-check"></i>

                                <div>
                                    <strong>Password is protected</strong>

                                    <p class="mb-0">
                                        Your password is encrypted and cannot
                                        be displayed. You can set a new password
                                        whenever needed.
                                    </p>
                                </div>
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <div class="aj-security-divider"></div>

                <!-- CHANGE PASSWORD -->
                <div class="aj-security-option">

                    <div class="aj-security-option-icon aj-security-orange-icon">
                        <i class="bi bi-lock-fill"></i>
                    </div>

                    <div class="aj-security-option-content">

                        <div class="aj-security-option-title">
                            Change Password
                        </div>

                        <div class="aj-security-option-description">
                            Update your password for better security
                        </div>

                    </div>

                    <button
                        type="button"
                        class="aj-security-change-btn"
                        data-bs-toggle="modal"
                        data-bs-target="#ajPasswordModal">

                        Change
                        <i class="bi bi-arrow-right"></i>

                    </button>

                </div>

            </div>

        </div>

    </div>
</div>


        </div>

        

    </div>

    <!-- ACCOUNT LINKS -->
    <div class="aj-profile-card">

        <h5 class="fw-bold mb-3">My Account</h5>

        <a href="<?= site_url('my-orders') ?>"
           class="d-flex align-items-center justify-content-between text-decoration-none text-dark py-2">

            <span>
                <i class="bi bi-box-seam me-2 text-secondary"></i>
                My Orders
            </span>

            <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <hr>

        <?php if ($referenceStatus === 'approved'): ?>

            <a href="<?= site_url('my-reference-customers') ?>"
               class="d-flex align-items-center justify-content-between text-decoration-none text-dark py-2">

                <span>
                    <i class="bi bi-people me-2 text-secondary"></i>
                    Reference Customers
                </span>

                <i class="bi bi-chevron-right text-muted"></i>
            </a>

            <hr>

        <?php endif; ?>

        <a href="<?= site_url('auth/customerLogout') ?>"
           class="d-flex align-items-center justify-content-between text-decoration-none text-danger py-2"
           onclick="return confirm('Are you sure you want to logout?');">

            <span>
                <i class="bi bi-box-arrow-right me-2"></i>
                Logout
            </span>

            <i class="bi bi-chevron-right"></i>
        </a>

    </div>

</div>



<!-- CONTACT VERIFICATION MODAL -->
<div class="modal fade"
     id="ajContactVerificationModal"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            <div class="modal-header border-0">

                <h5 class="modal-title fw-bold" id="ajContactModalTitle">
                    Verify Contact
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"></button>

            </div>

            <div class="modal-body">

                <form id="ajContactVerificationForm">

                    <?= csrf_field() ?>

                    <input type="hidden"
                           name="type"
                           id="ajContactType">

                    <div class="mb-3">

                        <label class="aj-profile-label"
                               id="ajContactIdentifierLabel">
                            Contact Information
                        </label>

                        <input type="text"
                               name="identifier"
                               id="ajContactIdentifier"
                               class="form-control aj-profile-input"
                               required>

                    </div>

                    <button type="button"
                            class="btn aj-contact-modal-btn w-100"
                            id="ajContactSendOtp">

                        Send OTP

                    </button>

                    <div id="ajContactOtpSection" class="mt-4" hidden>

                        <label class="aj-profile-label">
                            Enter 6-Digit OTP
                        </label>

                        <input type="text"
                               name="otp"
                               id="ajContactOtp"
                               class="form-control aj-contact-otp-input"
                               maxlength="6"
                               inputmode="numeric"
                               autocomplete="one-time-code"
                               placeholder="------">

                        <button type="submit"
                                class="btn aj-contact-modal-btn w-100 mt-3"
                                id="ajContactVerifyBtn">

                            Verify & Save

                        </button>

                        <button type="button"
                                class="btn btn-link w-100 mt-2"
                                id="ajContactResendOtp"
                                disabled>

                            Resend OTP

                        </button>

                        <div class="text-center small text-muted"
                             id="ajContactCountdown"></div>

                    </div>

                    <div id="ajContactMessage"
                         class="aj-contact-message"
                         role="status"></div>

                </form>

            </div>

        </div>

    </div>

</div>


<!-- EDIT PROFILE PHOTO MODAL -->

<div class="modal fade" id="ajProfileEditModal" tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            <div class="modal-header border-0">

                <h5 class="modal-title fw-bold">
                    <i class="bi bi-camera text-warning me-2"></i>
                    Edit Profile Photo
                </h5>

                <button type="button" class="btn-close"
                        data-bs-dismiss="modal"></button>

            </div>

            <form
                action="<?= site_url('customer-profile/update') ?>"
                method="post"
                enctype="multipart/form-data"
                id="ajProfileImageForm"
            >

                <?= csrf_field() ?>

                <div class="modal-body text-center">

                    <img
                        src="<?= esc($customerImageUrl, 'attr') ?>"
                        id="ajProfileModalPreview"
                        class="aj-profile-modal-image mb-4"
                        alt="Preview"
                    >

                    <div class="aj-profile-upload-box">

                        <i class="bi bi-cloud-arrow-up fs-1 text-warning"></i>

                        <p class="fw-semibold mt-2 mb-2">
                            Choose your profile photo
                        </p>

                        <input
                            type="file"
                            name="profile_image"
                            id="ajProfileImageInput"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                            required
                        >

                        <small class="text-muted d-block mt-2">
                            JPG, PNG or WebP. Maximum size: 5 MB.
                        </small>

                    </div>

                </div>

                <div class="modal-footer border-0">

                    <button type="button"
                            class="btn btn-light border"
                            data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button type="submit"
                            class="aj-profile-modal-save">
                        <i class="bi bi-check-circle me-1"></i>
                        Save Photo
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- PROFILE PHOTO ZOOM MODAL -->

<div class="modal fade" id="ajProfileZoomModal" tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content bg-dark border-0 rounded-4">

            <div class="modal-header border-0">

                <h6 class="text-white mb-0">
                    Profile Photo
                </h6>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>

            </div>

            <div class="modal-body text-center pt-0">

                <img
                    src="<?= esc($customerImageUrl, 'attr') ?>"
                    id="ajProfileZoomImage"
                    class="aj-profile-zoom-image"
                    alt="Profile Photo"
                >

            </div>

        </div>

    </div>

</div>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('ajProfileImageInput');

    const mainPreview = document.getElementById('ajProfileImagePreview');

    const modalPreview = document.getElementById('ajProfileModalPreview');

    const zoomImage = document.getElementById('ajProfileZoomImage');

    const editModal = document.getElementById('ajProfileEditModal');

    if (!input || !mainPreview || !modalPreview || !zoomImage) {
        return;
    }

    let currentObjectUrl = null;

    // IMAGE SELECTION AND PREVIEW
    input.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) return;

        const allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/webp'
        ];

        if (!allowedTypes.includes(file.type)) {
            alert('Please select a JPG, PNG or WebP image.');
            this.value = '';
            return;
        }

        // Maximum 5 MB
        if (file.size > 5 * 1024 * 1024) {
            alert('Image size must not exceed 5 MB.');
            this.value = '';
            return;
        }

        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
        }

        currentObjectUrl = URL.createObjectURL(file);

        modalPreview.src = currentObjectUrl;
        mainPreview.src = currentObjectUrl;
        zoomImage.src = currentObjectUrl;

    });

    // OPEN ZOOM WITH CURRENT IMAGE
    mainPreview.addEventListener('click', function () {
        zoomImage.src = mainPreview.src;
    });

    // RESET PREVIEW IF USER CANCELS EDITING
    if (editModal) {

        editModal.addEventListener('hidden.bs.modal', function () {

            if (!input.value) {
                modalPreview.src = mainPreview.src;
            }

        });

    }

    // CLEANUP TEMPORARY IMAGE
    window.addEventListener('beforeunload', function () {

        if (currentObjectUrl) {
            URL.revokeObjectURL(currentObjectUrl);
        }

    });

});


document.addEventListener('DOMContentLoaded', function () {

    const modal = document.getElementById('ajContactVerificationModal');
    const form = document.getElementById('ajContactVerificationForm');

    if (!modal || !form) return;

    const typeInput = document.getElementById('ajContactType');
    const identifierInput = document.getElementById('ajContactIdentifier');
    const otpInput = document.getElementById('ajContactOtp');

    const sendButton = document.getElementById('ajContactSendOtp');
    const verifyButton = document.getElementById('ajContactVerifyBtn');
    const resendButton = document.getElementById('ajContactResendOtp');

    const otpSection = document.getElementById('ajContactOtpSection');
    const messageBox = document.getElementById('ajContactMessage');
    const countdownBox = document.getElementById('ajContactCountdown');

    const title = document.getElementById('ajContactModalTitle');
    const identifierLabel = document.getElementById('ajContactIdentifierLabel');

    let countdownTimer = null;
    let remainingSeconds = 0;

    function showMessage(message, success = false) {
        messageBox.textContent = message;
        messageBox.className = 'aj-contact-message ' +
            (success ? 'text-success' : 'text-danger');
    }

    function updateCsrfHash(hash) {
        if (!hash) return;

        document.querySelectorAll(
            'input[name="<?= csrf_token() ?>"]'
        ).forEach(function (input) {
            input.value = hash;
        });
    }

    function startCountdown(seconds = 60) {

        clearInterval(countdownTimer);

        remainingSeconds = seconds;
        resendButton.disabled = true;

        countdownBox.textContent =
            'Resend available in ' + remainingSeconds + ' seconds';

        countdownTimer = setInterval(function () {

            remainingSeconds--;

            if (remainingSeconds <= 0) {

                clearInterval(countdownTimer);

                resendButton.disabled = false;
                countdownBox.textContent = 'You can request another OTP now.';

                return;
            }

            countdownBox.textContent =
                'Resend available in ' + remainingSeconds + ' seconds';

        }, 1000);
    }

    async function postRequest(url, data) {

        const csrfInput = form.querySelector(
            'input[name="<?= csrf_token() ?>"]'
        );

        if (csrfInput) {
            data.set(csrfInput.name, csrfInput.value);
        }

        const response = await fetch(url, {
            method: 'POST',
            body: data,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const result = await response.json();

        updateCsrfHash(result.csrfHash);

        if (!response.ok) {
            throw new Error(result.message || 'Request failed.');
        }

        return result;
    }

    // OPEN MODAL
    modal.addEventListener('show.bs.modal', function (event) {

        const button = event.relatedTarget;

        if (!button) return;

        const type = button.dataset.type;
        const value = button.dataset.value || '';

        typeInput.value = type;
        identifierInput.value = value;

        otpInput.value = '';
        otpSection.hidden = true;

        sendButton.hidden = false;
        sendButton.disabled = false;

        messageBox.textContent = '';
        countdownBox.textContent = '';

        clearInterval(countdownTimer);

        if (type === 'mobile') {

            title.textContent = 'Verify Mobile Number';
            identifierLabel.textContent = '10-Digit Mobile Number';

            identifierInput.type = 'tel';
            identifierInput.maxLength = 10;
            identifierInput.placeholder = 'Enter mobile number';

        } else {

            title.textContent = 'Verify Email Address';
            identifierLabel.textContent = 'Email Address';

            identifierInput.type = 'email';
            identifierInput.maxLength = 150;
            identifierInput.placeholder = 'Enter email address';

        }

    });

    // SEND OTP
    async function sendOtp() {

        const type = typeInput.value;
        const identifier = identifierInput.value.trim();

        if (!identifier) {
            showMessage('Please enter your contact information.');
            identifierInput.focus();
            return;
        }

        sendButton.disabled = true;
        showMessage('Sending OTP...', true);

        const data = new FormData();

        data.set('type', type);
        data.set('identifier', identifier);

        try {

            const result = await postRequest(
                '<?= site_url('customer-profile/send-verification-otp') ?>',
                data
            );

            if (!result.status) {
                showMessage(result.message);
                sendButton.disabled = false;
                return;
            }

            showMessage(result.message, true);

            otpSection.hidden = false;
            identifierInput.readOnly = true;

            startCountdown(60);

            otpInput.focus();

        } catch (error) {

            showMessage(error.message);
            sendButton.disabled = false;

        }
    }

    sendButton.addEventListener('click', sendOtp);

    // RESEND OTP
    resendButton.addEventListener('click', function () {
        sendOtp();
    });

    // ONLY NUMBERS IN OTP INPUT
    otpInput.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 6);
    });

    // VERIFY OTP
    form.addEventListener('submit', async function (event) {

        event.preventDefault();

        if (otpInput.value.length !== 6) {
            showMessage('Please enter the complete six-digit OTP.');
            return;
        }

        verifyButton.disabled = true;
        showMessage('Verifying OTP...', true);

        const data = new FormData();

        data.set('type', typeInput.value);
        data.set('identifier', identifierInput.value.trim());
        data.set('otp', otpInput.value);

        try {

            const result = await postRequest(
                '<?= site_url('customer-profile/verify-contact-otp') ?>',
                data
            );

            if (!result.status) {
                showMessage(result.message);
                verifyButton.disabled = false;
                return;
            }

            showMessage(result.message, true);

            clearInterval(countdownTimer);

            setTimeout(function () {
                window.location.reload();
            }, 1000);

        } catch (error) {

            showMessage(error.message);
            verifyButton.disabled = false;

        }

    });

    // RESET MODAL
    modal.addEventListener('hidden.bs.modal', function () {

        clearInterval(countdownTimer);

        form.reset();

        identifierInput.readOnly = false;
        otpSection.hidden = true;

        sendButton.hidden = false;
        sendButton.disabled = false;
        verifyButton.disabled = false;
        resendButton.disabled = true;

        messageBox.textContent = '';
        countdownBox.textContent = '';

    });

});


</script>



<div class="modal fade" id="ajPasswordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Change Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="ajPasswordForm">
                    <?= csrf_field() ?>

                    <label class="aj-profile-label" for="ajNewPassword">Enter New Password</label>
                    <div class="input-group mb-3">
                        <input type="password" name="new_password" id="ajNewPassword"
                               class="form-control aj-profile-input"
                               minlength="8" maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary aj-eye" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <label class="aj-profile-label" for="ajConfirmPassword">Confirm Password</label>
                    <div class="input-group mb-3">
                        <input type="password" name="confirm_password" id="ajConfirmPassword"
                               class="form-control aj-profile-input"
                               minlength="8" maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary aj-eye" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn aj-contact-modal-btn w-100">Update Password</button>
                    <div id="ajPasswordMessage" class="aj-contact-message" role="status"></div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('ajPasswordModal');
    const form = document.getElementById('ajPasswordForm');
    const box = document.getElementById('ajPasswordMessage');
    const button = form.querySelector('[type="submit"]');

    function show(text, ok) {
        box.textContent = text;
        box.className = 'aj-contact-message ' + (ok ? 'text-success' : 'text-danger');
    }

    form.querySelectorAll('.aj-eye').forEach(function (eye) {
        eye.addEventListener('click', function () {
            const input = eye.previousElementSibling;
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            eye.querySelector('i').className = reveal ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (form.new_password.value !== form.confirm_password.value) {
            show('Passwords do not match.');
            return;
        }

        button.disabled = true;

        try {
            const response = await fetch('<?= site_url('customer-profile/change-password') ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const result = await response.json();

            if (result.csrfHash) {
                document.querySelectorAll('input[name="<?= csrf_token() ?>"]')
                    .forEach(function (i) { i.value = result.csrfHash; });
            }

            show(result.message || 'Request failed.', result.status);

            if (result.status) {
                setTimeout(function () { window.location.reload(); }, 1200);
                return;
            }
        } catch (error) {
            show('Something went wrong. Please refresh and try again.');
        }

        button.disabled = false;
    });

    modal.addEventListener('hidden.bs.modal', function () {
        form.reset();
        box.textContent = '';
        button.disabled = false;
        form.querySelectorAll('.input-group input').forEach(function (i) { i.type = 'password'; });
        form.querySelectorAll('.aj-eye i').forEach(function (i) { i.className = 'bi bi-eye'; });
    });
});
</script>