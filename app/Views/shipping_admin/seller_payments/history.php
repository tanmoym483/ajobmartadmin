
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$money = static fn($amount) =>
    '₹' . number_format((float) ($amount ?? 0), 2);
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="admin-page-title">Seller Payment History</h3>
        <p class="admin-page-subtitle mb-0">
            Combined payments transferred to sellers.
        </p>
    </div>

    <a href="<?= site_url('shipping-admin/seller-payments') ?>"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Seller Payments
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success">
        <?= esc(session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<div class="admin-card">
    <div class="p-3 border-bottom">
        <h5 class="fw-bold mb-0">Completed Seller Transfers</h5>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Batch Number</th>
                    <th>Seller</th>
                    <th>Orders</th>
                    <th>Payment Date</th>
                    <th>UTR / Reference</th>
                    <th class="text-end">Amount Paid</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($payments)): ?>

                    <?php foreach ($payments as $payment): ?>
                        <?php
                        $sellerName = $payment['business_name']
                            ?: ($payment['owner_name'] ?? '')
                            ?: 'Seller #' . $payment['seller_id'];
                        ?>

                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <?= esc($payment['batch_number']) ?>
                                </div>
                                <span class="badge bg-success">Paid</span>
                            </td>

                            <td>
                                <div class="fw-semibold"><?= esc($sellerName) ?></div>
                                <div class="small text-secondary">
                                    <?= esc($payment['email'] ?? '') ?>
                                </div>
                            </td>

                            <td><?= (int) $payment['payout_count'] ?></td>

                            <td>
                                <?= !empty($payment['paid_at'])
                                    ? esc(date('d M Y h:i A', strtotime($payment['paid_at'])))
                                    : '-' ?>
                            </td>

                            <td><?= esc($payment['transaction_reference'] ?? '-') ?></td>

                            <td class="text-end fw-bold text-success">
                                <?= $money($payment['total_amount']) ?>
                            </td>

                            <td class="text-end">
                                <a href="<?= site_url(
                                    'shipping-admin/seller-payments/batch/' .
                                    (int) $payment['id']
                                ) ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    View Batch
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center text-secondary py-5">
                            <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                            No completed seller payment batches found.
                        </td>
                    </tr>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
