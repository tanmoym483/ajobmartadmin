
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pending Seller Payments</h4>
            <p class="text-muted mb-0">
                Resume payment batches that have not yet been confirmed.
            </p>
        </div>

        <a href="<?= site_url('shipping-admin/seller-payments?status=ready') ?>"
           class="btn btn-outline-secondary">
            Back to Ready Payments
        </a>
    </div>

    <div class="admin-card p-3 p-md-4">

        <?php if (empty($batches)): ?>

            <div class="text-center py-5">
                <h5>No pending payment batches</h5>
                <p class="text-muted mb-0">
                    All created payment batches have been completed.
                </p>
            </div>

        <?php else: ?>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>Batch Number</th>
                            <th>Seller</th>
                            <th>Orders</th>
                            <th>Amount</th>
                            <th>Created</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($batches as $batch): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= esc($batch['batch_number']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <strong>
                                        <?= esc(
                                            $batch['business_name']
                                            ?: $batch['owner_name']
                                        ) ?>
                                    </strong>
                                    <br>
                                    <small class="text-muted">
                                        <?= esc($batch['email']) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= (int) $batch['payout_count'] ?>
                                </td>

                                <td>
                                    <strong>
                                        ₹<?= number_format(
                                            (float) $batch['total_amount'],
                                            2
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= esc($batch['created_at']) ?>
                                </td>

                                <td>
                                    <span class="badge bg-warning text-dark">
                                        <?= esc(ucfirst($batch['payment_status'])) ?>
                                    </span>
                                </td>

                                <td>
                                    <a href="<?= site_url(
                                        'shipping-admin/seller-payments/batch/'
                                        . (int) $batch['id']
                                    ) ?>"
                                       class="btn btn-sm btn-primary">
                                        Resume Payment
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

        <?php endif; ?>

    </div>

</div>

<?= $this->endSection() ?>
