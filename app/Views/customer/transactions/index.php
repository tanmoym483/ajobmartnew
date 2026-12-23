
<?php
$currency = function ($amount) {
    return '₹' . number_format((float) $amount, 2);
};

$formatDate = function ($date) {
    if (empty($date)) {
        return 'Date unavailable';
    }

    return date('d M Y, h:i A', strtotime($date));
};
?>

<style>
/* =========================================
   AJOBMART CUSTOMER TRANSACTION HISTORY
========================================= */

.aj-transaction-page {
    background: #f5f7fb;
    min-height: 75vh;
    padding: 25px 0 45px;
    color: #252b3b;
}

.aj-transaction-container {
    max-width: 1100px;
    width: calc(100% - 30px);
    margin: auto;
}

.aj-transaction-heading {
    margin-bottom: 22px;
}

.aj-transaction-heading h2 {
    font-size: 25px;
    font-weight: 750;
    margin: 0 0 6px;
}

.aj-transaction-heading p {
    color: #718096;
    margin: 0;
    font-size: 14px;
}

.aj-transaction-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.aj-transaction-summary-card {
    background: #fff;
    border: 1px solid #e8edf5;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 3px 12px rgba(20, 35, 65, .035);
}

.aj-transaction-summary-label {
    color: #718096;
    font-size: 13px;
    margin-bottom: 10px;
}

.aj-transaction-summary-amount {
    font-size: 25px;
    font-weight: 750;
    color: #172033;
}

.aj-transaction-summary-icon {
    width: 38px;
    height: 38px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
    font-size: 19px;
}

.aj-transaction-summary-icon.balance {
    background: #eef2ff;
    color: #4f46e5;
}

.aj-transaction-summary-icon.credit {
    background: #e8f9ef;
    color: #159447;
}

.aj-transaction-summary-icon.debit {
    background: #fff0ed;
    color: #e35b46;
}

.aj-transaction-card {
    background: #fff;
    border: 1px solid #e8edf5;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(20, 35, 65, .035);
}

.aj-transaction-card-header {
    padding: 20px;
    border-bottom: 1px solid #edf0f5;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.aj-transaction-card-header h3 {
    font-size: 18px;
    font-weight: 750;
    margin: 0;
}

.aj-transaction-count {
    background: #f0f3f8;
    padding: 5px 11px;
    border-radius: 30px;
    color: #64748b;
    font-size: 12px;
    font-weight: 650;
}

.aj-transaction-list {
    display: flex;
    flex-direction: column;
}

.aj-transaction-item {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 17px 20px;
    border-bottom: 1px solid #f0f2f6;
}

.aj-transaction-item:last-child {
    border-bottom: 0;
}

.aj-transaction-item-icon {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 12px;
    font-size: 19px;
    font-weight: 750;
}

.aj-transaction-item-icon.credit {
    background: #e9f9ef;
    color: #159447;
}

.aj-transaction-item-icon.debit {
    background: #fff0ed;
    color: #e35b46;
}

.aj-transaction-info {
    min-width: 0;
    flex: 1;
}

.aj-transaction-title {
    font-size: 14px;
    font-weight: 700;
    color: #252b3b;
    margin-bottom: 4px;
}

.aj-transaction-description {
    color: #8490a3;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.aj-transaction-date {
    color: #94a0b2;
    font-size: 12px;
    margin-top: 5px;
}

.aj-transaction-right {
    text-align: right;
    flex-shrink: 0;
}

.aj-transaction-amount {
    font-size: 16px;
    font-weight: 750;
}

.aj-transaction-amount.credit {
    color: #159447;
}

.aj-transaction-amount.debit {
    color: #e35b46;
}

.aj-transaction-status {
    display: inline-block;
    font-size: 11px;
    margin-top: 5px;
    padding: 3px 8px;
    border-radius: 20px;
    background: #f0f3f8;
    color: #64748b;
}

.aj-transaction-empty {
    text-align: center;
    padding: 55px 20px;
}

.aj-transaction-empty-icon {
    width: 65px;
    height: 65px;
    margin: 0 auto 15px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    background: #f1f4f9;
    color: #8793a5;
    font-size: 27px;
}

.aj-transaction-empty h4 {
    font-size: 17px;
    font-weight: 750;
    margin-bottom: 7px;
}

.aj-transaction-empty p {
    font-size: 13px;
    color: #8490a3;
    margin: 0;
}

@media(max-width: 700px) {
    .aj-transaction-page {
        padding: 18px 0 35px;
    }

    .aj-transaction-summary {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .aj-transaction-summary-card:first-child {
        grid-column: 1 / -1;
    }

    .aj-transaction-summary-card {
        padding: 15px;
    }

    .aj-transaction-summary-amount {
        font-size: 21px;
    }

    .aj-transaction-card-header {
        padding: 16px;
    }

    .aj-transaction-item {
        padding: 15px;
        gap: 10px;
    }

    .aj-transaction-item-icon {
        width: 38px;
        height: 38px;
    }

    .aj-transaction-amount {
        font-size: 14px;
    }
}

@media(max-width: 380px) {
    .aj-transaction-description {
        font-size: 11px;
    }

    .aj-transaction-date {
        font-size: 11px;
    }

    .aj-transaction-amount {
        font-size: 13px;
    }
}
</style>

<div class="aj-transaction-page">
    <div class="aj-transaction-container">

        <div class="aj-transaction-heading">
            <h2>My Transactions</h2>
            <p>Track your coupon credits and cashback activity.</p>
        </div>

        <!-- SUMMARY -->
        <div class="aj-transaction-summary">

            <div class="aj-transaction-summary-card">
                <div class="aj-transaction-summary-icon balance">
                    <i class="fas fa-wallet"></i>
                </div>

                <div class="aj-transaction-summary-label">
                    Available Coupon Balance
                </div>

                <div class="aj-transaction-summary-amount">
                    <?= esc($currency($currentBalance)) ?>
                </div>
            </div>

            <div class="aj-transaction-summary-card">
                <div class="aj-transaction-summary-icon credit">
                    <i class="fas fa-arrow-down"></i>
                </div>

                <div class="aj-transaction-summary-label">
                    Total Credited
                </div>

                <div class="aj-transaction-summary-amount">
                    <?= esc($currency($totalCredit)) ?>
                </div>
            </div>

            <div class="aj-transaction-summary-card">
                <div class="aj-transaction-summary-icon debit">
                    <i class="fas fa-arrow-up"></i>
                </div>

                <div class="aj-transaction-summary-label">
                    Total Debited
                </div>

                <div class="aj-transaction-summary-amount">
                    <?= esc($currency($totalDebit)) ?>
                </div>
            </div>

        </div>

        <!-- TRANSACTION HISTORY -->
        <div class="aj-transaction-card">

            <div class="aj-transaction-card-header">
                <h3>Transaction History</h3>

                <span class="aj-transaction-count">
                    <?= count($transactions) ?> Transactions
                </span>
            </div>

            <?php if (!empty($transactions)): ?>

                <div class="aj-transaction-list">

                    <?php foreach ($transactions as $transaction): ?>

                        <?php
                        $type = $transaction['type'];
                        $isCredit = $type === 'credit';
                        ?>

                        <div class="aj-transaction-item">

                            <div class="aj-transaction-item-icon <?= $isCredit ? 'credit' : 'debit' ?>">
                                <i class="fas <?= $isCredit ? 'fa-arrow-down' : 'fa-arrow-up' ?>"></i>
                            </div>

                            <div class="aj-transaction-info">

                                <div class="aj-transaction-title">
                                    <?= esc($transaction['title']) ?>
                                </div>

                                <div class="aj-transaction-description">
                                    <?= esc($transaction['description']) ?>
                                </div>

                                <div class="aj-transaction-date">
                                    <?= esc($formatDate($transaction['created_at'])) ?>
                                </div>

                            </div>

                            <div class="aj-transaction-right">

                                <div class="aj-transaction-amount <?= $isCredit ? 'credit' : 'debit' ?>">
                                    <?= $isCredit ? '+' : '-' ?><?= esc($currency($transaction['amount'])) ?>
                                </div>

                                <span class="aj-transaction-status">
                                    <?= esc($transaction['status']) ?>
                                </span>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="aj-transaction-empty">

                    <div class="aj-transaction-empty-icon">
                        <i class="fas fa-receipt"></i>
                    </div>

                    <h4>No Transactions Yet</h4>

                    <p>
                        Your coupon credits and cashback transactions
                        will appear here.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>
</div>
