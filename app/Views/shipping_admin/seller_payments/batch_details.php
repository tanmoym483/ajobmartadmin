
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$money = static fn($amount) =>
    '₹' . number_format((float) ($amount ?? 0), 2);

$sellerName = $batch['business_name']
    ?: ($batch['owner_name'] ?? '')
    ?: 'Seller #' . $batch['seller_id'];

$isPaid = $batch['payment_status'] === 'paid';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="admin-page-title">Payment Batch</h3>
        <p class="admin-page-subtitle mb-0">
            <?= esc($batch['batch_number']) ?>
        </p>
    </div>

    <a href="<?= site_url('shipping-admin/seller-payments?status=ready') ?>"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success">
        <?= esc(session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger">
        <?= esc(session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>

<div class="admin-card p-3 p-md-4 mb-4">
    <div class="row g-3">
        <div class="col-md-6">
            <div class="small text-secondary">Seller</div>
            <div class="fw-semibold"><?= esc($sellerName) ?></div>
            <div class="small text-secondary"><?= esc($batch['email'] ?? '') ?></div>
        </div>

        <div class="col-md-6">
            <div class="small text-secondary">Batch Number</div>
            <div class="fw-semibold"><?= esc($batch['batch_number']) ?></div>
        </div>

        <div class="col-md-6">
            <div class="small text-secondary">Bank Account</div>
            <div class="fw-semibold"><?= esc($batch['account_holder_name'] ?? '-') ?></div>
            <div><?= esc($batch['bank_name'] ?? '-') ?></div>
            <div class="small text-secondary">
                A/C: ****<?= esc($batch['account_last_four'] ?? '') ?>
            </div>
            <div class="small text-secondary">
                IFSC: <?= esc($batch['ifsc_code'] ?? '-') ?>
            </div>
        </div>

        <div class="col-md-6">
            <div class="small text-secondary">Payment Status</div>
            <?php if ($isPaid): ?>
                <span class="badge bg-success">Paid</span>
            <?php else: ?>
                <span class="badge bg-warning-subtle text-warning">Pending Transfer</span>
            <?php endif; ?>

            <div class="small text-secondary mt-2">
                Orders: <?= (int) $batch['payout_count'] ?>
            </div>
        </div>
    </div>
</div>

<div class="admin-card p-3 p-md-4 mb-4">
    <div class="small text-secondary">Combined Seller Transfer Amount</div>
    <div class="display-6 fw-bold text-success">
        <?= $money($batch['total_amount']) ?>
    </div>
    <div class="small text-secondary">
        Transfer this amount once to the seller's verified bank account.
    </div>
</div>

<div class="admin-card mb-4">
    <div class="p-3 border-bottom">
        <h5 class="fw-bold mb-0">Included Order Payouts</h5>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order</th>
                    <th>Payment Method</th>
                    <th>Delivered</th>
                    <th class="text-end">Amount</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= esc($item['order_number'] ?? ('#' . $item['order_id'])) ?>
                            </div>
                            <div class="small text-secondary">
                                Payout ID: <?= (int) $item['payout_id'] ?>
                            </div>
                        </td>

                        <td><?= esc(strtoupper($item['payment_method'] ?? '-')) ?></td>

                        <td>
                            <?= !empty($item['delivered_at'])
                                ? esc(date('d M Y', strtotime($item['delivered_at'])))
                                : '-' ?>
                        </td>

                        <td class="text-end fw-semibold">
                            <?= $money($item['payout_amount']) ?>
                        </td>

                        <td>
                            <?php if ($item['payout_status'] === 'paid'): ?>
                                <span class="badge bg-success">Paid</span>
                            <?php else: ?>
                                <span class="badge bg-warning-subtle text-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isPaid): ?>

    <div class="alert alert-success">
        <h6 class="fw-bold">Payment confirmed</h6>
        <div>UTR: <?= esc($batch['transaction_reference'] ?? '-') ?></div>
        <div>
            Paid at:
            <?= !empty($batch['paid_at'])
                ? esc(date('d M Y h:i A', strtotime($batch['paid_at'])))
                : '-' ?>
        </div>
        <?php if (!empty($batch['payment_note'])): ?>
            <div>Note: <?= esc($batch['payment_note']) ?></div>
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="admin-card p-3 p-md-4">
        <h5 class="fw-bold mb-2">Confirm Bank Transfer</h5>

        <p class="small text-secondary">
            First complete the actual bank transfer. Then enter the UTR below.
            Confirming this form will mark every order in this batch as paid.
        </p>

        <form method="post"
              action="<?= site_url('shipping-admin/seller-payments/batch/pay/' . (int) $batch['id']) ?>"
              onsubmit="return confirm('Have you successfully transferred <?= esc($money($batch['total_amount'])) ?> to this seller? Confirming will mark all included orders as paid.');">

            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    UTR / Transaction Reference
                </label>
                <input type="text"
                       name="transaction_reference"
                       class="form-control"
                       maxlength="150"
                       value="<?= esc(old('transaction_reference')) ?>"
                       placeholder="Enter bank UTR"
                       required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Payment Note (Optional)
                </label>
                <textarea name="payment_note"
                          class="form-control"
                          rows="3"
                          placeholder="Optional payment note"><?= esc(old('payment_note')) ?></textarea>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-check-circle me-1"></i>
                Confirm Payment
            </button>
        </form>
    </div>

<?php endif; ?>

<?= $this->endSection() ?>
