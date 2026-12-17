
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$money = static fn($amount) =>
    '₹' . number_format((float) ($amount ?? 0), 2);
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="admin-page-title">Seller Payment Details</h3>
        <p class="admin-page-subtitle mb-0">
            Review eligible orders before creating a combined payment.
        </p>
    </div>

    <a href="<?= site_url('shipping-admin/seller-payments?status=ready') ?>"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger">
        <?= esc(session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>

<div class="admin-card p-3 p-md-4 mb-4">
    <h5 class="fw-bold mb-3">
        <?= esc($seller['business_name'] ?: $seller['owner_name'] ?: 'Seller') ?>
    </h5>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="small text-secondary">Seller ID</div>
            <div class="fw-semibold"><?= (int) $seller['seller_id'] ?></div>
        </div>

        <div class="col-md-6">
            <div class="small text-secondary">Email</div>
            <div><?= esc($seller['email'] ?? '-') ?></div>
        </div>

        <div class="col-md-6">
            <div class="small text-secondary">Bank</div>
            <div class="fw-semibold"><?= esc($seller['bank_name'] ?? '-') ?></div>
            <div class="small text-secondary">
                Account: ****<?= esc($seller['account_last_four'] ?? '') ?>
            </div>
            <div class="small text-secondary">
                IFSC: <?= esc($seller['ifsc_code'] ?? '-') ?>
            </div>
        </div>

        <div class="col-md-6">
            <div class="small text-secondary">Bank Verification</div>
            <span class="badge bg-success-subtle text-success">
                <?= esc(ucfirst($seller['bank_verification_status'] ?? 'not added')) ?>
            </span>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="admin-card p-3">
            <div class="small text-secondary">Eligible Orders</div>
            <div class="fs-4 fw-bold"><?= (int) $payoutCount ?></div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="admin-card p-3">
            <div class="small text-secondary">Combined Seller Payment</div>
            <div class="fs-4 fw-bold text-success">
                <?= $money($totalAmount) ?>
            </div>
        </div>
    </div>
</div>

<div class="admin-card">
    <div class="p-3 border-bottom">
        <h5 class="fw-bold mb-1">Orders Included in This Payment</h5>
        <div class="small text-secondary">
            These order payouts will be reserved together in one batch.
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Payment Method</th>
                    <th>Delivered Date</th>
                    <th>Eligible Date</th>
                    <th class="text-end">Seller Earning</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold">
                                    <?= esc($order['order_number'] ?? ('#' . $order['order_id'])) ?>
                                </div>
                                <div class="small text-secondary">
                                    Payout ID: <?= (int) $order['id'] ?>
                                </div>
                            </td>

                            <td>
                                <?= esc(strtoupper($order['payment_method'] ?? '-')) ?>
                            </td>

                            <td>
                                <?= !empty($order['delivered_at'])
                                    ? esc(date('d M Y', strtotime($order['delivered_at'])))
                                    : '-' ?>
                            </td>

                            <td>
                                <?= !empty($order['eligible_at'])
                                    ? esc(date('d M Y', strtotime($order['eligible_at'])))
                                    : '-' ?>
                            </td>

                            <td class="text-end fw-bold">
                                <?= $money($order['payout_amount']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="text-center text-secondary py-5">
                            No eligible orders are available for this seller.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>

            <?php if (!empty($orders)): ?>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">Total Payment</th>
                        <th class="text-end text-success">
                            <?= $money($totalAmount) ?>
                        </th>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <?php if (!empty($orders)): ?>
        <div class="p-3 border-top d-flex justify-content-end">
            <form method="post"
                  action="<?= site_url('shipping-admin/seller-payments/batch/create/' . (int) $seller['seller_id']) ?>"
                  onsubmit="return confirm('Create one payment batch for <?= (int) $payoutCount ?> orders totalling <?= esc($money($totalAmount)) ?>?');">

                <?= csrf_field() ?>

                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-wallet2 me-1"></i>
                    Create Combined Payment Batch
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
