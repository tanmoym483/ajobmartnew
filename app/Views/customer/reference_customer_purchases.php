
<div class="container py-4">

    <!-- Heading -->
    <div class="d-flex align-items-center gap-3 mb-4">

        <a href="<?= site_url('my-reference-customers') ?>"
           class="btn btn-outline-secondary rounded-circle"
           style="width:42px;height:42px;">
            <i class="bi bi-arrow-left"></i>
        </a>

        <div>
            <h4 class="mb-1">Purchase Details</h4>
            <small class="text-muted">
                <?= esc($referredCustomer['name']) ?>
            </small>
        </div>

    </div>

    <!-- Purchase Summary -->
    <div class="row g-3 mb-4">

        <div class="col-6 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <small class="text-muted">Products Purchased</small>
                    <h3 class="fw-bold mb-0">
                        <?= number_format($totalQuantity) ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-6 col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-body">
                    <small class="text-muted">Total Product Spend</small>
                    <h3 class="fw-bold mb-0 text-success">
                        ₹<?= number_format($totalProductSpend, 2) ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <!-- Customer Details -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body">

            <h5 class="mb-3">Customer Information</h5>

            <div class="row g-3">

                <div class="col-md-4">
                    <small class="text-muted">Customer Name</small>
                    <div class="fw-semibold">
                        <?= esc($referredCustomer['name']) ?>
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Customer ID</small>
                    <div class="fw-semibold">
                        <?= esc($referredCustomer['user_id']) ?>
                    </div>
                </div>

                <div class="col-md-4">
                    <small class="text-muted">Mobile</small>
                    <div class="fw-semibold">
                        <?= esc($referredCustomer['mobile']) ?>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <!-- Purchased Products -->
    <div class="card border-0 shadow-sm rounded-3">

        <div class="card-header bg-white py-3">
            <h5 class="mb-0">Purchased Products</h5>
        </div>

        <div class="card-body p-0">

            <?php if (!empty($purchases)): ?>

                
<div class="table-responsive">

    <table class="table table-hover align-middle mb-0">

        <thead class="table-light">
            <tr>
                <th class="ps-3">#</th>
                <th>Order ID</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Total</th>
                <th>Delivery Status</th>
                <th>Order Date</th>
            </tr>
        </thead>

        <tbody>

            <?php foreach ($purchases as $index => $item): ?>

                
            <?php
            $status = strtolower(trim($item['delivery_status'] ?? 'new'));

            $statusConfig = [
                'new' => [
                    'label' => 'Order Placed',
                    'class' => 'bg-warning text-dark'
                ],
                'pending_review' => [
                    'label' => 'Awaiting Approval',
                    'class' => 'bg-warning text-dark'
                ],
                'approved' => [
                    'label' => 'Approved',
                    'class' => 'bg-info text-dark'
                ],
                'booked' => [
                    'label' => 'Booked',
                    'class' => 'bg-primary'
                ],
                'processing' => [
                    'label' => 'Processing',
                    'class' => 'bg-primary'
                ],
                'shipped' => [
                    'label' => 'Shipped',
                    'class' => 'bg-info text-dark'
                ],
                'delivered' => [
                    'label' => 'Delivered',
                    'class' => 'bg-success'
                ],
                'rejected' => [
                    'label' => 'Rejected',
                    'class' => 'bg-danger'
                ],
                'cancelled' => [
                    'label' => 'Cancelled',
                    'class' => 'bg-danger'
                ],
            ];

            $statusInfo = $statusConfig[$status] ?? [
                'label' => ucfirst(str_replace('_', ' ', $status)),
                'class' => 'bg-secondary'
            ];
            ?>


                <tr>

                    <td class="ps-3">
                        <?= $index + 1 ?>
                    </td>

                    <td>
                        #<?= esc($item['order_id']) ?>
                    </td>

                    <td>
                        <strong>
                            <?= esc($item['product_name']) ?>
                        </strong>
                    </td>

                    <td>
                        <?= number_format($item['quantity']) ?>
                    </td>

                    <td>
                        ₹<?= number_format($item['unit_price'], 2) ?>
                    </td>

                    <td>
                        <strong>
                            ₹<?= number_format($item['line_total'], 2) ?>
                        </strong>
                    </td>

                    <td>
                        <span class="badge rounded-pill <?= esc($statusInfo['class']) ?>">
                            <?= esc($statusInfo['label']) ?>
                        </span>

                        <?php if (!empty($item['consignment_number'])): ?>
                            <div class="small text-muted mt-1">
                                CN: <?= esc($item['consignment_number']) ?>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td>
                        <?= !empty($item['order_date'])
                            ? date('d M Y', strtotime($item['order_date']))
                            : '-' ?>
                    </td>

                </tr>

            <?php endforeach; ?>

        </tbody>

        <tfoot class="table-light">
            <tr>
                <th colspan="3" class="text-end">
                    Total
                </th>

                <th>
                    <?= number_format($totalQuantity) ?>
                </th>

                <th></th>

                <th>
                    ₹<?= number_format($totalProductSpend, 2) ?>
                </th>

                <th colspan="2"></th>
            </tr>
        </tfoot>

    </table>

</div>


            <?php else: ?>

                <div class="text-center py-5">

                    <i class="bi bi-cart-x text-muted"
                       style="font-size:45px;"></i>

                    <h5 class="mt-3">No Purchases Yet</h5>

                    <p class="text-muted mb-0">
                        This customer has not completed any paid orders yet.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
