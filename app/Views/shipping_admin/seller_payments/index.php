
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$money = static function ($amount) {
    return '₹' . number_format((float) ($amount ?? 0), 2);
};

$stats = $stats ?? [];
$payments = $payments ?? [];
$status = $status ?? 'upcoming';

$isReady = $status === 'ready';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="admin-page-title">Seller Payments</h3>
        <p class="admin-page-subtitle mb-0">
            Manage seller earnings and combined seller payments.
        </p>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <?php if ($isReady): ?>
            <a href="<?= site_url('shipping-admin/seller-payments/export') ?>"
               class="btn btn-success">
                <i class="bi bi-file-earmark-excel me-1"></i>
                Download Excel Sheet
            </a>
        <?php endif; ?>

        <a href="<?= site_url('shipping-admin/seller-payments/history') ?>"
           class="btn btn-outline-primary">
            <i class="bi bi-clock-history me-1"></i>
            Payment History
        </a>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Summary cards -->
<div class="row g-3 mb-4">

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="admin-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-secondary small mb-2">
                        Pending Seller Earnings
                    </div>
                    <div class="fs-4 fw-bold">
                        <?= $money($stats['pending_amount'] ?? 0) ?>
                    </div>
                    <div class="small text-secondary">
                        <?= (int) ($stats['pending_count'] ?? 0) ?> payment records
                    </div>
                </div>
                <div class="admin-stat-icon bg-warning-subtle text-warning">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="admin-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-secondary small mb-2">
                        Already Paid
                    </div>
                    <div class="fs-4 fw-bold">
                        <?= $money($stats['paid_amount'] ?? 0) ?>
                    </div>
                    <div class="small text-secondary">
                        <?= (int) ($stats['paid_count'] ?? 0) ?> payment records
                    </div>
                </div>
                <div class="admin-stat-icon bg-success-subtle text-success">
                    <i class="bi bi-check-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="admin-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-secondary small mb-2">
                        Total Seller Earnings
                    </div>
                    <div class="fs-4 fw-bold">
                        <?= $money($stats['total_amount'] ?? 0) ?>
                    </div>
                    <div class="small text-secondary">
                        All recorded seller earnings
                    </div>
                </div>
                <div class="admin-stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-wallet2"></i>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Tabs -->
<div class="admin-card p-3 mb-4">
    <div class="d-flex flex-wrap gap-2">

        <a href="<?= site_url('shipping-admin/seller-payments?status=upcoming') ?>"
           class="btn <?= $status === 'upcoming' ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="bi bi-hourglass-split me-1"></i>
            Upcoming Payments
        </a>

        <a href="<?= site_url('shipping-admin/seller-payments?status=ready') ?>"
           class="btn <?= $isReady ? 'btn-primary' : 'btn-outline-secondary' ?>">
            <i class="bi bi-check-circle me-1"></i>
            Ready to Pay
        </a>

        <a href="<?= site_url(
            'shipping-admin/seller-payments/pending-batches'
        ) ?>" class="btn btn-warning">

            <i class="bi bi-clock-history me-1"></i>
            Pending Batches

        </a>

        <a href="<?= site_url('shipping-admin/seller-payments/history') ?>"
           class="btn btn-outline-secondary">
            <i class="bi bi-clock-history me-1"></i>
            Already Paid
        </a>

    </div>
</div>

<!-- Payment table -->
<div class="admin-card">

    <div class="p-3 p-md-4 border-bottom">
        <h5 class="fw-bold mb-1">
            <?= $isReady ? 'Seller-wise Ready Payments' : 'Upcoming Order Payments' ?>
        </h5>

        <div class="small text-secondary">
            <?php if ($isReady): ?>
                Each seller appears once. The amount combines all eligible,
                unpaid order payouts not already reserved in another batch.
            <?php else: ?>
                Order payouts waiting for verified delivery, the seven-day
                waiting period, or COD remittance.
            <?php endif; ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th>Seller</th>

                    <?php if ($isReady): ?>
                        <th>Eligible Orders</th>
                        <th>Bank Details</th>
                        <th>Bank Verification</th>
                        <th class="text-end">Combined Amount</th>
                        <th class="text-end">Action</th>
                    <?php else: ?>
                        <th>Order</th>
                        <th>Payment Method</th>
                        <th>Delivery Date</th>
                        <th>Eligible Date</th>
                        <th>Bank Verification</th>
                        <th class="text-end">Seller Earning</th>
                        <th class="text-end">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>

            <tbody>

            <?php if (!empty($payments)): ?>

                <?php foreach ($payments as $payment): ?>

                    <?php
                    $sellerName = $payment['business_name']
                        ?: ($payment['owner_name'] ?? '')
                        ?: 'Seller #' . ($payment['seller_id'] ?? '');

                    $bankStatus = $payment['bank_verification_status']
                        ?? 'not_added';

                    $bankBadge = match ($bankStatus) {
                        'verified' => 'bg-success-subtle text-success',
                        'rejected' => 'bg-danger-subtle text-danger',
                        'pending'  => 'bg-warning-subtle text-warning',
                        default    => 'bg-secondary-subtle text-secondary',
                    };

                    $eligibleDate = !empty($payment['eligible_at'])
                        ? date('d M Y', strtotime($payment['eligible_at']))
                        : 'Awaiting delivery';

                    $deliveredDate = !empty($payment['delivered_at'])
                        ? date('d M Y', strtotime($payment['delivered_at']))
                        : 'Not delivered';
                    ?>

                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= esc($sellerName) ?>
                            </div>
                            <div class="small text-secondary">
                                <?= esc($payment['email'] ?? '') ?>
                            </div>
                            <div class="small text-secondary">
                                Seller ID: <?= (int) $payment['seller_id'] ?>
                            </div>
                        </td>

                        <?php if ($isReady): ?>

                            <td>
                                <span class="badge bg-primary-subtle text-primary">
                                    <?= (int) ($payment['payout_count'] ?? 0) ?> Orders
                                </span>
                            </td>

                            <td>
                                <?php if (!empty($payment['bank_name'])): ?>
                                    <div class="fw-semibold">
                                        <?= esc($payment['account_holder_name'] ?? '') ?>
                                    </div>
                                    <div class="small text-secondary">
                                        <?= esc($payment['bank_name']) ?>
                                    </div>
                                    <div class="small">
                                        A/C: ****<?= esc($payment['account_last_four'] ?? '') ?>
                                    </div>
                                    <div class="small text-secondary">
                                        IFSC: <?= esc($payment['ifsc_code'] ?? '') ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-danger small">
                                        Bank details not added
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge <?= $bankBadge ?>">
                                    <?= esc(ucfirst(str_replace('_', ' ', $bankStatus))) ?>
                                </span>
                            </td>

                            <td class="text-end fw-bold text-success">
                                <?= $money($payment['total_amount'] ?? 0) ?>
                            </td>

                            <td class="text-end">
                                <a href="<?= site_url(
                                    'shipping-admin/seller-payments/seller/' .
                                    (int) $payment['seller_id']
                                ) ?>"
                                   class="btn btn-sm btn-primary">
                                    View Orders & Pay
                                    <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </td>

                        <?php else: ?>

                            <td>
                                <div class="fw-semibold">
                                    <?= esc($payment['order_number'] ?? ('#' . $payment['order_id'])) ?>
                                </div>
                                <div class="small text-secondary">
                                    Order ID: <?= (int) $payment['order_id'] ?>
                                </div>
                            </td>

                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?= esc(strtoupper($payment['payment_method'] ?? '')) ?>
                                </span>

                                <?php if (($payment['payment_method'] ?? '') === 'cod'): ?>
                                    <div class="small text-secondary mt-1">
                                        <?= esc(ucfirst($payment['order_payment_status'] ?? 'pending')) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td><?= esc($deliveredDate) ?></td>

                            <td><?= esc($eligibleDate) ?></td>

                            <td>
                                <span class="badge <?= $bankBadge ?>">
                                    <?= esc(ucfirst(str_replace('_', ' ', $bankStatus))) ?>
                                </span>
                            </td>

                            <td class="text-end fw-bold">
                                <?= $money($payment['payout_amount'] ?? 0) ?>
                            </td>

                            <td class="text-end">
                                <a href="<?= site_url(
                                    'shipping-admin/seller-payments/' .
                                    (int) $payment['id']
                                ) ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    View Details
                                    <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </td>

                        <?php endif; ?>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="<?= $isReady ? 6 : 8 ?>"
                        class="text-center text-secondary py-5">

                        <i class="bi bi-wallet2 fs-2 d-block mb-2"></i>

                        <?php if ($isReady): ?>
                            No sellers are currently ready for payment.
                        <?php else: ?>
                            No upcoming seller payments found.
                        <?php endif; ?>

                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
