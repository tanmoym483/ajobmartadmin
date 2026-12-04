# Customer Management
<?= $this->extend('shipping_admin/layouts/main') ?>

<?= $this->section('content') ?>

<style>
    .aj-reference-display {
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.aj-edit-reference {
    padding: 3px 7px;
    color: #e87922;
    background: #fff4e9;
    border: 1px solid #f5d2b5;
    border-radius: 5px;
}

.aj-edit-reference:hover {
    background: #e87922;
    color: #fff;
}

.aj-reference-edit {
    min-width: 200px;
}

.aj-reference-status {
    min-width: 120px;
    cursor: pointer;
}
</style>

<div class="container-fluid">

    <h4 class="mb-3">Customer Management</h4>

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

    <div class="card">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Mobile</th>
                            <th>Email</th>
                            <th>Password</th>
                            <th>Reference</th>
                            <th>Reference Status</th>
                            <th>Account Status</th>
                            <th>Email Verified</th>
                            <th>Coupon Amount</th>
                            <th>Created At</th>
                            <th>Updated At</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!empty($customers)): ?>

                            <?php foreach ($customers as $index => $customer): ?>

                                <?php
                                    $reference = trim((string) ($customer['reference'] ?? ''));

                                    $referenceAssigned = $reference !== '';
                                ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td><?= esc($customer['user_id']) ?></td>

                                    <td><?= esc($customer['name']) ?></td>

                                    <td><?= esc($customer['mobile']) ?></td>

                                    <td><?= esc($customer['email']) ?></td>

                                    <td>
                                        ********
                                    </td>

                                    <td style="min-width:200px;">

                                        <div class="aj-reference-display"
                                            id="ajRefDisplay<?= $customer['id'] ?>">

                                            <span class="aj-reference-text">
                                                <?= esc($customer['reference'] ?: 'Not Assigned') ?>
                                            </span>

                                            <button type="button"
                                                    class="btn btn-sm aj-edit-reference"
                                                    data-id="<?= $customer['id'] ?>"
                                                    title="Edit Reference">

                                                <i class="bi bi-pencil-square"></i>

                                            </button>

                                        </div>

                                        <div class="aj-reference-edit d-none"
                                            id="ajRefEdit<?= $customer['id'] ?>">

                                            <div class="d-flex align-items-center gap-1">

                                                <input type="text"
                                                    class="form-control form-control-sm aj-reference-input"
                                                    maxlength="100"
                                                    value="<?= esc($customer['reference'] ?? '') ?>">

                                                <button type="button"
                                                        class="btn btn-sm btn-success aj-save-reference"
                                                        data-id="<?= $customer['id'] ?>"
                                                        title="Save Reference">

                                                    <i class="bi bi-arrow-right"></i>

                                                </button>

                                                <button type="button"
                                                        class="btn btn-sm btn-secondary aj-cancel-reference"
                                                        data-id="<?= $customer['id'] ?>"
                                                        title="Cancel">

                                                    <i class="bi bi-x-lg"></i>

                                                </button>

                                            </div>

                                        </div>

                                    </td>


                                    <!-- REFERENCE STATUS SELECT -->
                                    <td style="min-width:140px;">

                                        <select class="form-select form-select-sm aj-reference-status"
                                                data-id="<?= $customer['id'] ?>">

                                            <option value="pending"
                                                <?= ($customer['reference_status'] ?? 'pending') === 'pending' ? 'selected' : '' ?>>
                                                Pending
                                            </option>

                                            <option value="approved"
                                                <?= ($customer['reference_status'] ?? '') === 'approved' ? 'selected' : '' ?>>
                                                Approved
                                            </option>

                                            <option value="rejected"
                                                <?= ($customer['reference_status'] ?? '') === 'rejected' ? 'selected' : '' ?>>
                                                Rejected
                                            </option>

                                        </select>

                                    </td>

                                    <!-- Account Status -->
                                    <td>

                                        <?php if ($customer['status'] === 'active'): ?>

                                            <span class="badge bg-success">
                                                Active
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                <?= esc(ucfirst($customer['status'] ?? 'Unknown')) ?>
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Email Verification -->
                                    <td>

                                        <?php if ((int) $customer['email_verified'] === 1): ?>

                                            <span class="badge bg-success">
                                                Verified
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">
                                                Not Verified
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Coupon Amount -->
                                    <td>
                                        ₹<?= number_format((float) $customer['total_coupon_amount'], 2) ?>
                                    </td>

                                    <td>
                                        <?= esc($customer['created_at']) ?>
                                    </td>

                                    <td>
                                        <?= esc($customer['updated_at']) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="14" class="text-center py-4">
                                    No customers found.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>



<script>
document.addEventListener('DOMContentLoaded', function () {

    const updateUrl = "<?= site_url('shipping-admin/customers/update-field') ?>";
    const csrfName  = "<?= csrf_token() ?>";
    let csrfHash    = "<?= csrf_hash() ?>";

    async function updateCustomer(customerId, field, value) {

        const formData = new FormData();

        formData.append('customer_id', customerId);
        formData.append('field', field);
        formData.append('value', value);
        formData.append(csrfName, csrfHash);

        try {

            const response = await fetch(updateUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (result.csrfHash) {
                csrfHash = result.csrfHash;
            }

            if (!response.ok || !result.status) {
                throw new Error(result.message || 'Update failed.');
            }

            return result;

        } catch (error) {

            alert(error.message || 'Something went wrong.');
            throw error;

        }
    }


    // OPEN REFERENCE EDITOR
    document.querySelectorAll('.aj-edit-reference').forEach(button => {

        button.addEventListener('click', function () {

            const id = this.dataset.id;

            document.getElementById('ajRefDisplay' + id)
                .classList.add('d-none');

            const editBox = document.getElementById('ajRefEdit' + id);

            editBox.classList.remove('d-none');

            editBox.querySelector('input').focus();

        });

    });


    // CANCEL REFERENCE EDIT
    document.querySelectorAll('.aj-cancel-reference').forEach(button => {

        button.addEventListener('click', function () {

            const id = this.dataset.id;

            document.getElementById('ajRefEdit' + id)
                .classList.add('d-none');

            document.getElementById('ajRefDisplay' + id)
                .classList.remove('d-none');

        });

    });


    // SAVE REFERENCE
    document.querySelectorAll('.aj-save-reference').forEach(button => {

        button.addEventListener('click', async function () {

            const id = this.dataset.id;

            const editBox = document.getElementById('ajRefEdit' + id);

            const input = editBox.querySelector('input');

            const value = input.value.trim();

            const display = document.getElementById('ajRefDisplay' + id);

            const saveButton = this;

            saveButton.disabled = true;

            try {

                await updateCustomer(id, 'reference', value);

                // Update displayed reference safely.
                display.querySelector('.aj-reference-text').textContent =
                    value || 'Not Assigned';

                editBox.classList.add('d-none');

                display.classList.remove('d-none');

            } catch (error) {

                // Keep editor open if saving fails.

            } finally {

                saveButton.disabled = false;

            }

        });

    });


    // UPDATE REFERENCE STATUS
    // UPDATE REFERENCE STATUS WITH CONFIRMATION
document.querySelectorAll('.aj-reference-status').forEach(select => {

    select.dataset.previous = select.value;

    select.addEventListener('change', async function () {

        const selectElement = this;
        const id = this.dataset.id;

        const selectedValue = this.value;
        const previousValue = this.dataset.previous || 'pending';

        const statusLabels = {
            pending: 'Pending',
            approved: 'Approved',
            rejected: 'Rejected'
        };

        const result = await Swal.fire({
            title: 'Confirm Reference Status?',
            text: `Are you sure you want to change reference status to ${statusLabels[selectedValue]}?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Update',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#e87922',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        });

        // Restore previous selection if cancelled
        if (!result.isConfirmed) {
            selectElement.value = previousValue;
            return;
        }

        selectElement.disabled = true;

        try {

            await updateCustomer(
                id,
                'reference_status',
                selectedValue
            );

            selectElement.dataset.previous = selectedValue;

            Swal.fire({
                icon: 'success',
                title: 'Updated!',
                text: 'Reference status updated successfully.',
                timer: 1500,
                showConfirmButton: false
            });

        } catch (error) {

            selectElement.value = previousValue;

        } finally {

            selectElement.disabled = false;

        }

    });

});

});
</script>

<?= $this->endSection() ?>
