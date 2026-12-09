
<?php
$order = $order ?? [];
$items = $items ?? [];
$address = $address ?? [];

$money = static function ($amount) {
    return 'Rs. ' . number_format((float) $amount, 2);
};

$status = ucfirst(str_replace(
    '_',
    ' ',
    (string) ($order['payment_status'] ?? 'pending')
));
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= esc($invoiceNumber) ?></title>

    <style>
        @page {
            margin: 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #252525;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #222;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: #d58b00;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            text-align: right;
        }

        .muted {
            color: #666;
        }

        .row {
            width: 100%;
        }

        .column {
            width: 48%;
            vertical-align: top;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .info-box {
            border: 1px solid #ddd;
            padding: 10px;
            margin-bottom: 15px;
            line-height: 1.7;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f1f1f1;
            text-align: left;
            padding: 9px 7px;
            border: 1px solid #ddd;
        }

        td {
            padding: 9px 7px;
            border: 1px solid #ddd;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .totals {
            width: 55%;
            margin-left: auto;
            margin-top: 15px;
        }

        .totals td {
            border: none;
            border-bottom: 1px solid #eee;
            padding: 7px;
        }

        .grand-total td {
            font-size: 13px;
            font-weight: bold;
            border-top: 2px solid #222;
        }

        .notice {
            background: #fff8e6;
            border: 1px solid #e8cf88;
            padding: 10px;
            margin-top: 18px;
            line-height: 1.6;
        }

        .footer {
            margin-top: 35px;
            text-align: center;
            color: #666;
            font-size: 9px;
        }
    </style>
</head>

<body>

    <table class="header">
        <tr>
            <td style="border:none; padding:0;">
                <div class="brand">AJOBMART</div>
                <div class="muted">Online Marketplace</div>
                <div class="muted">
                    Business / Legal Name: <?= esc($businessName) ?>
                </div>
                <div class="muted">
                    GSTIN: 19AEWFS4531A1ZT
                </div>
            </td>

            <td style="border:none; padding:0;" class="right">
                <div class="invoice-title">INVOICE</div>
                <div><strong>Invoice No:</strong>
                    <?= esc($invoiceNumber) ?>
                </div>
                <div><strong>Invoice Date:</strong>
                    <?= esc($invoiceDate) ?>
                </div>
                <div><strong>Order No:</strong>
                    <?= esc($order['order_number'] ?? $order['id']) ?>
                </div>
            </td>
        </tr>
    </table>

    <table class="row">
        <tr>
            <td class="column" style="border:none; padding:0 8px 0 0;">
                <div class="section-title">Bill To / Ship To</div>

                <div class="info-box">
                    <strong>
                        <?= esc($address['recipient_name'] ?? 'Customer') ?>
                    </strong><br>

                    Mobile:
                    <?= esc($address['mobile'] ?? '-') ?><br>

                    <?= esc($address['address_line1'] ?? '') ?><br>

                    <?= !empty($address['address_line2'])
                        ? esc($address['address_line2']) . '<br>'
                        : '' ?>

                    <?= !empty($address['landmark'])
                        ? 'Landmark: ' . esc($address['landmark']) . '<br>'
                        : '' ?>

                    <?= esc($address['city'] ?? '') ?>,
                    <?= esc($address['state'] ?? '') ?> -
                    <?= esc($address['pincode'] ?? '') ?>
                </div>
            </td>

            <td class="column" style="border:none; padding:0 0 0 8px;">
                <div class="section-title">Order Information</div>

                <div class="info-box">
                    <strong>Order Date:</strong>
                    <?= esc($order['created_at'] ?? '-') ?><br>

                    <strong>Payment Method:</strong>
                    <?= esc(strtoupper($order['payment_method'] ?? '-')) ?><br>

                    <strong>Payment Status:</strong>
                    <?= esc($status) ?><br>

                    <strong>Order Status:</strong>
                    <?= esc(ucwords(str_replace(
                        '_',
                        ' ',
                        $order['order_status'] ?? '-'
                    ))) ?>
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Product Details</div>

    <table>
        <thead>
            <tr>
                <th width="6%">#</th>
                <th>Product Description</th>
                <th width="12%" class="center">Qty</th>
                <th width="18%" class="right">Unit Price</th>
                <th width="20%" class="right">Amount</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($items as $index => $item): ?>
                <tr>
                    <td class="center"><?= $index + 1 ?></td>

                    <td><?= esc($item['product_name'] ?? 'Product') ?></td>

                    <td class="center">
                        <?= (int) ($item['quantity'] ?? 0) ?>
                    </td>

                    <td class="right">
                        <?= $money($item['unit_price'] ?? 0) ?>
                    </td>

                    <td class="right">
                        <?= $money($item['line_total'] ?? 0) ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">
                <?= $money($order['subtotal'] ?? 0) ?>
            </td>
        </tr>

        <tr>
            <td>Shipping Charge</td>
            <td class="right">
                <?= $money($order['shipping_charge'] ?? 0) ?>
            </td>
        </tr>

        <tr>
            <td>Platform Fee</td>
            <td class="right">
                <?= $money($order['platform_fee'] ?? 0) ?>
            </td>
        </tr>

        <tr>
            <td>Cashback Used</td>
            <td class="right">
                - <?= $money($order['cashback_deduct'] ?? 0) ?>
            </td>
        </tr>

        <?php if ((float) ($order['product_wow_discount'] ?? 0) > 0): ?>
            <tr>
                <td>Product WOW Discount</td>
                <td class="right">
                    - <?= $money($order['product_wow_discount']) ?>
                </td>
            </tr>
        <?php endif; ?>

        <tr class="grand-total">
            <td>Total Amount</td>
            <td class="right">
                <?= $money($order['total_amount'] ?? 0) ?>
            </td>
        </tr>
    </table>

    <div class="notice">
        <strong>GST information:</strong><br>
        This is a provisional order invoice. Ajobmart's GSTIN and
        applicable product-wise HSN and GST details have not yet been
        supplied. This document is not a GST tax invoice.
    </div>

    <div class="footer">
        Thank you for shopping with Ajobmart.<br>
        This is a computer-generated document.
    </div>

</body>
</html>
