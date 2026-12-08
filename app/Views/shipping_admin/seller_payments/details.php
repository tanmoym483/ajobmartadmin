
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$money = static function ($amount) {
    return '₹' . number_format((float) ($amount ?? 0), 2);
};

$sellerName = $payment['business_name']
    ?: $payment['owner_name']
    ?: 'Seller #' . $payment['seller_id'];

$isDelivered = !empty($payment['delivered_at']);
$isEligible = !empty($payment['eligible_at'])
    && strtotime($payment['eligible_at']) <= time();

$isCodPaid = ($payment['payment_method'] !== 'cod')
    || ($payment['order_payment_status'] === 'paid');

$isNotCancelled = $payment['order_status'] !== 'cancelled';

$canPay = $payment['payment_status'] === 'pending'
    && $isDelivered
    && $isEligible
    && $isCodPaid
    && $isNotCancelled;
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h3 class="admin-page-title">Seller Payment Details</h3>
        <p class="admin-page-subtitle mb-0">
            Review the seller's order earnings and payment eligibility.
        </p>
    </div>

    <a href="<?= site_url('shipping-admin/seller-payments') ?>"
       class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>
        Back to Payments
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

<!-- Seller and order information -->
<div class="row g-3 mb-4">

    <div class="col-12 col-lg-6">
        <div class="admin-card p-3 p-md-4 h-100">
            <h5 class="fw-bold mb-3">Seller Information</h5>

            <div class="mb-2">
                <div class="small text-secondary">Seller Name</div>
                <div class="fw-semibold"><?= esc($sellerName) ?></div>
            </div>

            <div class="mb-2">
                <div class="small text-secondary">Email</div>
                <?= esc($payment['email'] ?? '—') ?>
            </div>

            <div class="mb-2">
                <div class="small text-secondary">Phone</div>
                <?= esc($payment['phone'] ?? '—') ?>
            </div>

            <div>
                <div class="small text-secondary">Seller ID</div>
                <?= (int) $payment['seller_id'] ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="admin-card p-3 p-md-4 h-100">
            <h5 class="fw-bold mb-3">Order Information</h5>

            <div class="mb-2">
                <div class="small text-secondary">Order Number</div>
                <div class="fw-semibold">
                    <?= esc($payment['order_number'] ?? ('#' . $payment['order_id'])) ?>
                </div>
            </div>

            <div class="mb-2">
                <div class="small text-secondary">Payment Method</div>
                <?= esc(strtoupper($payment['payment_method'] ?? '')) ?>
            </div>

            <div class="mb-2">
                <div class="small text-secondary">Order Payment Status</div>
                <?= esc(ucfirst($payment['order_payment_status'] ?? 'pending')) ?>
            </div>

            <div>
                <div class="small text-secondary">Order Status</div>
                <?= esc(ucfirst($payment['order_status'] ?? '')) ?>
            </div>
        </div>
    </div>

</div>

<!-- Earnings -->
<div class="admin-card mb-4">

    <div class="p-3 p-md-4 border-bottom">
        <h5 class="fw-bold mb-1">Seller Earnings</h5>
        <div class="small text-secondary">
            Earnings are calculated using the selling-price snapshot multiplied by quantity.
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">

            <thead class="table-light">
                <tr>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th class="text-end">Seller Price</th>
                    <th class="text-end">Total Earning</th>
                </tr>
            </thead>

            <tbody>
            <?php if (!empty($items)): ?>

                <?php foreach ($items as $item): ?>
                    <?php
                    $quantity = (int) $item['quantity'];
                    $unitPrice = (float) $item['seller_earning_unit_price'];
                    $lineEarning = $quantity * $unitPrice;
                    ?>

                    <tr>
                        <td>
                            <div class="fw-semibold">
                                <?= esc($item['product_name'] ?? 'Product') ?>
                            </div>
                            <div class="small text-secondary">
                                Product ID: <?= (int) $item['product_id'] ?>
                            </div>
                        </td>

                        <td><?= $quantity ?></td>

                        <td class="text-end">
                            <?= $money($unitPrice) ?>
                        </td>

                        <td class="text-end fw-semibold">
                            <?= $money($lineEarning) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>

            <?php else: ?>
                <tr>
                    <td colspan="4" class="text-center text-secondary py-4">
                        No order items found.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>

            <tfoot class="table-light">
                <tr>
                    <th colspan="3" class="text-end">Total Seller Earning</th>
                    <th class="text-end fs-5">
                        <?= $money($payment['payout_amount']) ?>
                    </th>
                </tr>
            </tfoot>

        </table>
    </div>
</div>

<!-- Delivery eligibility -->
<div class="admin-card p-3 p-md-4 mb-4">

    <h5 class="fw-bold mb-3">Payment Eligibility</h5>

    <div class="row g-3">

        <div class="col-12 col-md-4">
            <div class="small text-secondary">Admin Verified Delivery</div>
            <div class="fw-semibold">
                <?= $isDelivered
                    ? esc(date('d M Y, h:i A', strtotime($payment['delivered_at'])))
                    : 'Awaiting delivery' ?>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="small text-secondary">Payment Eligible Date</div>
            <div class="fw-semibold">
                <?= !empty($payment['eligible_at'])
                    ? esc(date('d M Y, h:i A', strtotime($payment['eligible_at'])))
                    : 'Not calculated' ?>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="small text-secondary">Payout Status</div>

            <?php if ($payment['payment_status'] === 'paid'): ?>
                <span class="badge bg-success">Paid</span>
            <?php elseif ($canPay): ?>
                <span class="badge bg-success">Ready to Pay</span>
            <?php else: ?>
                <span class="badge bg-warning text-dark">Upcoming / Blocked</span>
            <?php endif; ?>
        </div>

    </div>

    <?php if (!$isDelivered): ?>
        <div class="alert alert-warning mt-3 mb-0">
            Payment is waiting for admin-verified delivery.
        </div>
    <?php elseif (!$isEligible): ?>
        <div class="alert alert-warning mt-3 mb-0">
            The seven-day waiting period has not completed.
        </div>
    <?php elseif (!$isCodPaid): ?>
        <div class="alert alert-warning mt-3 mb-0">
            COD remittance has not yet been confirmed as paid.
        </div>
    <?php elseif (!$isNotCancelled): ?>
        <div class="alert alert-danger mt-3 mb-0">
            This order has been cancelled. Payment is blocked.
        </div>
    <?php endif; ?>

</div>

<!-- Record actual payment -->
<?php if ($payment['payment_status'] === 'paid'): ?>

    <div class="admin-card p-3 p-md-4">
        <h5 class="fw-bold mb-3 text-success">
            <i class="bi bi-check-circle me-1"></i>
            Payment Already Recorded
        </h5>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="small text-secondary">Transaction Reference</div>
                <div class="fw-semibold">
                    <?= esc($payment['transaction_reference'] ?? '—') ?>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="small text-secondary">Paid At</div>
                <div class="fw-semibold">
                    <?= !empty($payment['paid_at'])
                        ? esc(date('d M Y, h:i A', strtotime($payment['paid_at'])))
                        : '—' ?>
                </div>
            </div>

            <div class="col-12">
                <div class="small text-secondary">Payment Note</div>
                <?= esc($payment['payment_note'] ?? '—') ?>
            </div>
        </div>
    </div>

<?php elseif ($canPay): ?>

    <div class="admin-card p-3 p-md-4">
        <h5 class="fw-bold mb-2">Record Seller Payment</h5>

        <p class="text-secondary small">
            Transfer the amount of <?= $money($payment['payout_amount']) ?>
            to the seller first. Then enter the actual transaction reference below.
        </p>

        <form method="post"
              action="<?= site_url('shipping-admin/seller-payments/' . (int) $payment['id'] . '/pay') ?>"
              onsubmit="return confirm('Have you actually transferred this payment to the seller? Confirm only after the transfer is complete.');">

            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    UTR / Transaction Reference *
                </label>

                <input type="text"
                       name="transaction_reference"
                       class="form-control"
                       maxlength="150"
                       required
                       placeholder="Enter bank / UPI transaction reference">
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    Payment Note (Optional)
                </label>

                <textarea name="payment_note"
                          class="form-control"
                          rows="3"
                          placeholder="Optional payment details"></textarea>
            </div>

            <button type="submit" class="btn btn-success">
                <i class="bi bi-check-circle me-1"></i>
                Record Payment as Paid
            </button>

        </form>
    </div>

<?php else: ?>

    <div class="admin-card p-3 p-md-4">
        <h5 class="fw-bold mb-2">Payment Not Yet Available</h5>
        <p class="text-secondary mb-0">
            This payout cannot be marked as paid until all eligibility conditions are satisfied.
        </p>
    </div>

<?php endif; ?>

<?= $this->endSection() ?>
