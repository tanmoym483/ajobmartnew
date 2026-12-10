
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Details - Ajobmart</title>

    <style>
        body {
            margin: 0;
            padding: 20px;
            background: #f5f6fa;
            font-family: Arial, sans-serif;
            color: #222;
        }

        .container {
            max-width: 750px;
            margin: 20px auto;
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,.07);
        }

        h2 { margin-top: 0; color: #198754; }

        .section {
            border-top: 1px solid #eee;
            padding: 15px 0;
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 7px 0;
        }

        .muted { color: #777; }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            padding: 10px 6px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th { background: #f8f9fa; }

        @media(max-width: 500px) {
            body { padding: 10px; }
            .container { padding: 16px; }
            table { font-size: 13px; }
        }
    </style>
</head>
<body>

<div class="container">

    <h2>Ajobmart</h2>
    <p class="muted">Verified order information</p>

    <div class="section">
        <div class="row">
            <strong>Order Number</strong>
            <span>
                <?= esc($order['order_number'] ?? $order['id']) ?>
            </span>
        </div>

        <div class="row">
            <strong>Order Status</strong>
            <span><?= esc(ucwords(str_replace('_', ' ', $order['order_status'] ?? 'Pending'))) ?></span>
        </div>

        <div class="row">
            <strong>Payment Method</strong>
            <span><?= esc(strtoupper($order['payment_method'] ?? '')) ?></span>
        </div>

        <div class="row">
            <strong>Payment Status</strong>
            <span><?= esc(ucwords(str_replace('_', ' ', $order['payment_status'] ?? 'Pending'))) ?></span>
        </div>
    </div>

    <div class="section">
        <h3>Customer Details</h3>

        <div class="row">
            <strong>Name</strong>
            <span><?= esc($customerName) ?></span>
        </div>

        <?php if ($maskedMobile !== ''): ?>
            <div class="row">
                <strong>Mobile</strong>
                <span><?= esc($maskedMobile) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3>Purchased Products</h3>

        <?php if (!empty($items)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <?= esc($item['product_name'] ?? $item['name'] ?? 'Product') ?>
                            </td>
                            <td>
                                <?= esc($item['quantity'] ?? 1) ?>
                            </td>
                            <td>
                                ₹<?= number_format((float) (
                                    $item['selling_price'] ?? $item['price'] ?? 0
                                ), 2) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="muted">No product information available.</p>
        <?php endif; ?>
    </div>

    <div class="section">
        <h3>Order Amount</h3>

        <div class="row">
            <strong>Subtotal</strong>
            <span>₹<?= number_format((float) ($order['subtotal'] ?? 0), 2) ?></span>
        </div>

        <div class="row">
            <strong>Shipping</strong>
            <span>₹<?= number_format((float) ($order['shipping_charge'] ?? 0), 2) ?></span>
        </div>

        <div class="row">
            <strong>Total Amount</strong>
            <strong>₹<?= number_format((float) ($order['total_amount'] ?? 0), 2) ?></strong>
        </div>
    </div>

    <p class="muted" style="text-align:center; font-size:12px;">
        This page displays order information associated with an Ajobmart QR code.
    </p>

</div>

</body>
</html>
