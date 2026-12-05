
<div class="container py-4">

    <!-- Page Heading -->
    <div class="d-flex align-items-center gap-3 mb-4">

        <a href="<?= site_url('/') ?>"
           class="btn btn-outline-secondary rounded-circle"
           style="width:42px;height:42px;">
            <i class="bi bi-arrow-left"></i>
        </a>

        <div>
            <h4 class="mb-1">Reference Customers</h4>
            <small class="text-muted">
                Customers registered through your reference
            </small>
        </div>

    </div>

    <!-- Total Customers -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body d-flex align-items-center gap-3">

            <div class="rounded-circle d-flex align-items-center justify-content-center"
                 style="width:55px;height:55px;background:#fff3e8;color:#f58220;">

                <i class="bi bi-people-fill fs-4"></i>

            </div>

            <div>
                <div class="text-muted small">
                    Total Reference Customers
                </div>

                <h3 class="mb-0 fw-bold">
                    <?= number_format($totalReferred) ?>
                </h3>
            </div>

        </div>
    </div>

    <!-- Customer List -->
    <div class="card border-0 shadow-sm rounded-3">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">My Referred Customers</h5>
        </div>

        <div class="card-body p-0">

            <?php if (!empty($referredCustomers)): ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Customer</th>
                                <th>Customer ID</th>
                                <th>Mobile</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Joined Date</th>
                                <th>Products Purchased</th>
                                <th>Total Product Spend</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($referredCustomers as $index => $customer): ?>

                                <tr>

                                    <td class="ps-3">
                                        <?= $index + 1 ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= esc($customer['name']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= esc($customer['user_id']) ?>
                                    </td>

                                    <td>
                                        <?= esc($customer['mobile']) ?>
                                    </td>

                                    <td>
                                        <?= esc($customer['email']) ?>
                                    </td>

                                    <td>
                                        <?php if ($customer['status'] === 'active'): ?>
                                            <span class="badge bg-success">
                                                Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">
                                                <?= esc(ucfirst($customer['status'] ?? 'Unknown')) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?= !empty($customer['created_at'])
                                            ? date('d M Y', strtotime($customer['created_at']))
                                            : '-' ?>
                                    </td>
                                    <?php
                                    $summary = $purchaseSummary[$customer['id']] ?? [];

                                    $productQuantity = (int) ($summary['products_purchased'] ?? 0);
                                    $productSpend = (float) ($summary['product_spend'] ?? 0);
                                    ?>

                                    <td>
                                        <strong><?= number_format($productQuantity) ?></strong>
                                    </td>

                                    <td>
                                        <strong>
                                            ₹<?= number_format($productSpend, 2) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <a
                                            href="<?= site_url('my-reference-customers/' . $customer['id'] . '/purchases') ?>"
                                            class="btn btn-sm btn-outline-warning"
                                        >
                                            <i class="bi bi-eye"></i>
                                            View Purchases
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="text-center py-5">

                    <i class="bi bi-people text-muted"
                       style="font-size:45px;"></i>

                    <h5 class="mt-3">
                        No Reference Customers Yet
                    </h5>

                    <p class="text-muted mb-0">
                        Customers who register through your referral
                        link will appear here.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
