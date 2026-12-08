<?php
$customerImage = session()->get('ajobmart_customer_image')
    ?: base_url('assets/images/default-user.png');

$name = old('name', $customer['name'] ?? '');
$userId = $customer['user_id'] ?? '';
$mobile = $customer['mobile'] ?? '';
$email = $customer['email'] ?? '';
$referenceStatus = strtolower($customer['reference_status'] ?? 'pending');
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

        <div class="d-flex align-items-center gap-3">

            <?php
                $customerImage = $customer['profile_image'] ?? '';

                $customerImageUrl = !empty($customerImage)
                    ? site_url('shared-images/' . ltrim($customerImage, '/'))
                    : base_url('assets/images/default-user.png');
                ?>

                <div class="text-center mb-4">

                    <img
                        src="<?= esc($customerImageUrl, 'attr') ?>"
                        alt="Profile Photo"
                        id="ajProfileImagePreview"
                        class="rounded-circle border"
                        style="width:110px;height:110px;object-fit:cover;"
                    >

                    <form
                        action="<?= site_url('customer-profile/update') ?>"
                        method="post"
                        enctype="multipart/form-data"
                        class="mt-3"
                    >
                        <?= csrf_field() ?>

                        <input
                            type="file"
                            name="profile_image"
                            id="ajProfileImageInput"
                            class="form-control"
                            accept="image/jpeg,image/png,image/webp"
                        >

                        <small class="text-muted d-block mt-2">
                            JPG, PNG or WebP. Maximum size: 5 MB.
                        </small>

                        <button type="submit" class="btn btn-warning mt-3">
                            <i class="bi bi-camera me-1"></i>
                            Update Profile Photo
                        </button>
                    </form>

                </div>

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



<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('ajProfileImageInput');
    const preview = document.getElementById('ajProfileImagePreview');

    if (!input || !preview) return;

    input.addEventListener('change', function () {

        const file = this.files[0];

        if (!file) return;

        if (!file.type.startsWith('image/')) {
            alert('Please select a valid image.');
            this.value = '';
            return;
        }

        preview.src = URL.createObjectURL(file);
    });

});
</script>