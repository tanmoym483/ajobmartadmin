
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$money = static function ($amount) {
    return '₹' . number_format((float) ($amount ?? 0), 2);
};

$payments = $payments ?? [];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="admin-page-title">Seller Payment History</h3>
        <p class="admin-page-subtitle mb-0">
            All seller payments recorded by the admin.
        </p>
    </div>

    <a href="<?= site_url('shipping-admin/seller-payments') ?>"
       class="btn btn-outline-primary">
        <i class="bi bi-arrow-left me-1"></i>
        Back to Seller Payments
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success">
        <?= esc(session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<div class="admin-card">

    <div class="p-3 p-md-4 border-bottom">
        <h5 class="fw-bold mb-1">Completed Seller Payments</h5>
        <div class="small text-secondary">
            Only payments with an actual recorded transaction reference appear here.
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th>Seller</th>
                    <th>Order Number</th>
                    <th>Payment Method</th>
                    <th>Transaction Reference</th>
                    <th>Paid Date</th>
                    <th class="text-end">Amount Paid</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($payments)): ?>

                <?php foreach ($payments as $payment): ?>

                    <?php
                    $sellerName = $payment['business_name']
                        ?: $payment['owner_name']
                        ?: 'Seller #' . $payment['seller_id'];
                    ?>

                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= esc($sellerName) ?>
                            </div>
                            <div class="small text-secondary">
                                <?= esc($payment['email'] ?? '') ?>
                            </div>
                        </td>

                        <td>
                            <?= esc($payment['order_number'] ?? ('#' . $payment['order_id'])) ?>
                        </td>

                        <td>
                            <?= esc(strtoupper($payment['payment_method'] ?? '')) ?>
                        </td>

                        <td>
                            <span class="fw-semibold">
                                <?= esc($payment['transaction_reference'] ?? '—') ?>
                            </span>
                        </td>

                        <td>
                            <?= !empty($payment['paid_at'])
                                ? esc(date('d M Y, h:i A', strtotime($payment['paid_at'])))
                                : '—' ?>
                        </td>

                        <td class="text-end fw-bold text-success">
                            <?= $money($payment['payout_amount']) ?>
                        </td>

                        <td class="text-end">
                            <a href="<?= site_url('shipping-admin/seller-payments/' . (int) $payment['id']) ?>"
                               class="btn btn-sm btn-outline-primary">
                                View
                            </a>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="text-center text-secondary py-5">
                        <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                        No completed seller payments yet.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
