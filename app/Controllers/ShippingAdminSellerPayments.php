<?php

namespace App\Controllers;

use App\Controllers\BaseController;

class ShippingAdminSellerPayments extends BaseController
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Upcoming payments and seller-wise ready payments.
     */
    public function index()
    {
        $this->syncDeliveredPayouts();

        $status = $this->request->getGet('status') ?? 'upcoming';

        if ($status === 'ready') {
            $payments = $this->getReadySellerSummary();
        } else {
            $status = 'upcoming';

            $payments = $this->basePayoutQuery()
                ->where('p.payment_status', 'pending')
                ->where('o.order_status !=', 'cancelled')
                ->where(
                    "NOT EXISTS (
                        SELECT 1
                        FROM ajobmart_seller_payment_batch_items bi
                        WHERE bi.payout_id = p.id
                    )",
                    null,
                    false
                )
                ->groupStart()
                    ->where('p.delivered_at IS NULL', null, false)
                    ->orWhere('p.eligible_at IS NULL', null, false)
                    ->orWhere('p.eligible_at > NOW()', null, false)
                    ->orGroupStart()
                        ->where('o.payment_method', 'cod')
                        ->where('o.payment_status !=', 'paid')
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('p.created_at', 'DESC')
                ->get()
                ->getResultArray();
        }

        return view('shipping_admin/seller_payments/index', [
            'payments' => $payments,
            'status'   => $status,
            'stats'    => $this->getPaymentStats(),
        ]);
    }

    /**
     * List eligible payouts grouped by seller.
     */
    private function getReadySellerSummary(): array
    {
        $sql = "
            SELECT
                p.seller_id,
                s.business_name,
                s.owner_name,
                s.email,
                s.phone,

                COUNT(p.id) AS payout_count,
                SUM(p.payout_amount) AS total_amount,

                bd.account_holder_name,
                bd.bank_name,
                bd.account_last_four,
                bd.ifsc_code,
                bd.branch_name,
                bd.account_type,
                bd.verification_status AS bank_verification_status

            FROM ajobmart_seller_payouts p

            INNER JOIN ajobmart_orders o
                ON o.id = p.order_id

            INNER JOIN sellers s
                ON s.id = p.seller_id

            INNER JOIN seller_bank_details bd
                ON bd.seller_id = p.seller_id

            WHERE
                p.payment_status = 'pending'
                AND p.delivered_at IS NOT NULL
                AND p.eligible_at <= NOW()
                AND o.order_status != 'cancelled'
                AND bd.verification_status = 'verified'

                AND (
                    o.payment_method != 'cod'
                    OR o.payment_status = 'paid'
                )

                AND NOT EXISTS (
                    SELECT 1
                    FROM ajobmart_seller_payment_batch_items bi
                    WHERE bi.payout_id = p.id
                )

            GROUP BY
                p.seller_id,
                s.business_name,
                s.owner_name,
                s.email,
                s.phone,
                bd.account_holder_name,
                bd.bank_name,
                bd.account_last_four,
                bd.ifsc_code,
                bd.branch_name,
                bd.account_type,
                bd.verification_status

            ORDER BY total_amount DESC
        ";

        return $this->db->query($sql)->getResultArray();
    }

    /**
     * View one seller's eligible orders before creating a batch.
     */
    public function sellerDetails(int $sellerId)
    {
        $this->syncDeliveredPayouts();

        $seller = $this->db->table('sellers s')
            ->select("
                s.id AS seller_id,
                s.business_name,
                s.owner_name,
                s.email,
                s.phone,
                bd.account_holder_name,
                bd.bank_name,
                bd.account_last_four,
                bd.ifsc_code,
                bd.branch_name,
                bd.account_type,
                bd.verification_status AS bank_verification_status
            ")
            ->join(
                'seller_bank_details bd',
                'bd.seller_id = s.id',
                'left'
            )
            ->where('s.id', $sellerId)
            ->get()
            ->getRowArray();

        if (!$seller) {
            return redirect()
                ->to(site_url('shipping-admin/seller-payments?status=ready'))
                ->with('error', 'Seller not found.');
        }

        $orders = $this->getEligiblePayoutsForSeller($sellerId);

        $total = array_sum(array_map(
            static fn($row) => (float) $row['payout_amount'],
            $orders
        ));

        return view('shipping_admin/seller_payments/seller_details', [
            'seller'       => $seller,
            'orders'       => $orders,
            'totalAmount'  => $total,
            'payoutCount'  => count($orders),
        ]);
    }

    /**
     * Return eligible, unpaid and unreserved payouts for one seller.
     */
    private function getEligiblePayoutsForSeller(int $sellerId): array
    {
        return $this->basePayoutQuery()
            ->where('p.seller_id', $sellerId)
            ->where('p.payment_status', 'pending')
            ->where('p.delivered_at IS NOT NULL', null, false)
            ->where('p.eligible_at <= NOW()', null, false)
            ->where('o.order_status !=', 'cancelled')
            ->where('bd.verification_status', 'verified')
            ->where(
                "NOT EXISTS (
                    SELECT 1
                    FROM ajobmart_seller_payment_batch_items bi
                    WHERE bi.payout_id = p.id
                )",
                null,
                false
            )
            ->groupStart()
                ->where('o.payment_method !=', 'cod')
                ->orWhere('o.payment_status', 'paid')
            ->groupEnd()
            ->orderBy('p.eligible_at', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Create a batch for all currently eligible payouts of one seller.
     * Payouts are reserved, not marked paid.
     */
    public function createBatch(int $sellerId)
    {
        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('shipping-admin/seller-payments')
            );
        }

        $adminId = (int) session()->get('shipping_admin_id');

        if ($adminId <= 0) {
            return redirect()->to(site_url('shipping-admin/login'));
        }

        $this->syncDeliveredPayouts();

        $this->db->transBegin();

        try {
            // Lock eligible payout rows to prevent simultaneous batches.
            $sql = "
                SELECT
                    p.id,
                    p.order_id,
                    p.seller_id,
                    p.payout_amount

                FROM ajobmart_seller_payouts p

                INNER JOIN ajobmart_orders o
                    ON o.id = p.order_id

                INNER JOIN seller_bank_details bd
                    ON bd.seller_id = p.seller_id

                WHERE
                    p.seller_id = ?
                    AND p.payment_status = 'pending'
                    AND p.delivered_at IS NOT NULL
                    AND p.eligible_at <= NOW()
                    AND o.order_status != 'cancelled'
                    AND bd.verification_status = 'verified'

                    AND (
                        o.payment_method != 'cod'
                        OR o.payment_status = 'paid'
                    )

                    AND NOT EXISTS (
                        SELECT 1
                        FROM ajobmart_seller_payment_batch_items bi
                        WHERE bi.payout_id = p.id
                    )

                ORDER BY p.id ASC
                FOR UPDATE
            ";

            $payouts = $this->db->query($sql, [$sellerId])
                ->getResultArray();

            if (empty($payouts)) {
                throw new \RuntimeException(
                    'This seller has no eligible unpaid orders available for a batch.'
                );
            }

            $totalAmount = 0;

            foreach ($payouts as $payout) {
                $totalAmount += (float) $payout['payout_amount'];
            }

            $batchNumber = 'AJMPAY-' . date('Ymd') . '-' .
                strtoupper(bin2hex(random_bytes(4)));

            $now = date('Y-m-d H:i:s');

            $this->db->table('ajobmart_seller_payment_batches')
                ->insert([
                    'batch_number'        => $batchNumber,
                    'seller_id'           => $sellerId,
                    'total_amount'        => number_format($totalAmount, 2, '.', ''),
                    'payout_count'        => count($payouts),
                    'payment_method'      => 'manual',
                    'payment_status'      => 'pending',
                    'created_by_admin_id' => $adminId,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);

            $batchId = (int) $this->db->insertID();

            if ($batchId <= 0) {
                throw new \RuntimeException('Unable to create payment batch.');
            }

            foreach ($payouts as $payout) {
                $this->db->table('ajobmart_seller_payment_batch_items')
                    ->insert([
                        'batch_id'     => $batchId,
                        'payout_id'    => $payout['id'],
                        'payout_amount'=> $payout['payout_amount'],
                        'created_at'   => $now,
                    ]);
            }

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException(
                    'Unable to reserve the seller orders for payment.'
                );
            }

            $this->db->transCommit();

            return redirect()
                ->to(site_url('shipping-admin/seller-payments/batch/' . $batchId))
                ->with(
                    'success',
                    'Payment batch created. Transfer the combined amount and then confirm the UTR.'
                );

        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message(
                'error',
                'Seller payment batch creation failed: ' . $e->getMessage()
            );

            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * View a batch and its included orders.
     */
    public function batchDetails(int $batchId)
    {
        $batch = $this->db->table('ajobmart_seller_payment_batches b')
            ->select("
                b.*,
                s.business_name,
                s.owner_name,
                s.email,
                s.phone,
                bd.account_holder_name,
                bd.bank_name,
                bd.account_last_four,
                bd.ifsc_code,
                bd.branch_name,
                bd.account_type,
                bd.verification_status AS bank_verification_status
            ")
            ->join('sellers s', 's.id = b.seller_id', 'left')
            ->join(
                'seller_bank_details bd',
                'bd.seller_id = b.seller_id',
                'left'
            )
            ->where('b.id', $batchId)
            ->get()
            ->getRowArray();

        if (!$batch) {
            return redirect()
                ->to(site_url('shipping-admin/seller-payments?status=ready'))
                ->with('error', 'Payment batch not found.');
        }

        $items = $this->db->table('ajobmart_seller_payment_batch_items bi')
            ->select("
                bi.payout_id,
                bi.payout_amount,
                p.order_id,
                p.delivered_at,
                p.eligible_at,
                p.payment_status AS payout_status,
                o.order_number,
                o.payment_method,
                o.payment_status AS order_payment_status
            ")
            ->join(
                'ajobmart_seller_payouts p',
                'p.id = bi.payout_id',
                'inner'
            )
            ->join(
                'ajobmart_orders o',
                'o.id = p.order_id',
                'inner'
            )
            ->where('bi.batch_id', $batchId)
            ->orderBy('p.order_id', 'ASC')
            ->get()
            ->getResultArray();

        return view('shipping_admin/seller_payments/batch_details', [
            'batch' => $batch,
            'items' => $items,
        ]);
    }

    /**
     * Confirm the actual combined bank transfer.
     * Only this method marks the included order payouts as paid.
     */
    public function payBatch(int $batchId)
    {
        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('shipping-admin/seller-payments/batch/' . $batchId)
            );
        }

        $adminId = (int) session()->get('shipping_admin_id');

        if ($adminId <= 0) {
            return redirect()->to(site_url('shipping-admin/login'));
        }

        $reference = trim(
            (string) $this->request->getPost('transaction_reference')
        );

        $note = trim(
            (string) $this->request->getPost('payment_note')
        );

        if ($reference === '' || strlen($reference) > 150) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Enter a valid UTR or transaction reference.');
        }

        $this->db->transBegin();

        try {
            $batch = $this->db->query(
                "SELECT *
                 FROM ajobmart_seller_payment_batches
                 WHERE id = ?
                 FOR UPDATE",
                [$batchId]
            )->getRowArray();

            if (!$batch) {
                throw new \RuntimeException('Payment batch not found.');
            }

            if ($batch['payment_status'] === 'paid') {
                throw new \RuntimeException(
                    'This batch has already been marked as paid.'
                );
            }

            $items = $this->db->query(
                "SELECT
                    bi.payout_id,
                    bi.payout_amount,
                    p.payment_status,
                    p.order_id,
                    p.seller_id,
                    o.order_status,
                    o.payment_method,
                    o.payment_status AS order_payment_status

                 FROM ajobmart_seller_payment_batch_items bi

                 INNER JOIN ajobmart_seller_payouts p
                    ON p.id = bi.payout_id

                 INNER JOIN ajobmart_orders o
                    ON o.id = p.order_id

                 WHERE bi.batch_id = ?

                 FOR UPDATE",
                [$batchId]
            )->getResultArray();

            if (empty($items)) {
                throw new \RuntimeException(
                    'This batch does not contain any payout records.'
                );
            }

            if (count($items) !== (int) $batch['payout_count']) {
                throw new \RuntimeException(
                    'Batch payout count does not match its reserved records. Contact support.'
                );
            }

            $actualTotal = 0;

            foreach ($items as $item) {
                if ((int) $item['seller_id'] !== (int) $batch['seller_id']) {
                    throw new \RuntimeException(
                        'A payout in this batch belongs to a different seller.'
                    );
                }

                if ($item['payment_status'] !== 'pending') {
                    throw new \RuntimeException(
                        'One or more order payouts are no longer pending. Payment confirmation stopped.'
                    );
                }

                if ($item['order_status'] === 'cancelled') {
                    throw new \RuntimeException(
                        'A batch contains a cancelled order. Payment confirmation stopped.'
                    );
                }

                if (
                    $item['payment_method'] === 'cod' &&
                    $item['order_payment_status'] !== 'paid'
                ) {
                    throw new \RuntimeException(
                        'COD remittance is not confirmed for one of the orders.'
                    );
                }

                $actualTotal += (float) $item['payout_amount'];
            }

            if (abs($actualTotal - (float) $batch['total_amount']) > 0.01) {
                throw new \RuntimeException(
                    'Batch total does not match its reserved payout amounts.'
                );
            }

            $now = date('Y-m-d H:i:s');

            foreach ($items as $item) {
                $updated = $this->db->table('ajobmart_seller_payouts')
                    ->where('id', $item['payout_id'])
                    ->where('payment_status', 'pending')
                    ->update([
                        'payment_status'        => 'paid',
                        'paid_at'               => $now,
                        'transaction_reference' => $reference,
                        'payment_note'          => $note ?: null,
                        'paid_by_admin_id'      => $adminId,
                        'updated_at'            => $now,
                    ]);

                if (!$updated || $this->db->affectedRows() !== 1) {
                    throw new \RuntimeException(
                        'Unable to update an order payout. The transaction has been stopped.'
                    );
                }
            }

            $this->db->table('ajobmart_seller_payment_batches')
                ->where('id', $batchId)
                ->where('payment_status !=', 'paid')
                ->update([
                    'payment_status'       => 'paid',
                    'transaction_reference'=> $reference,
                    'payment_note'         => $note ?: null,
                    'paid_at'              => $now,
                    'updated_at'            => $now,
                ]);

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException(
                    'Unable to confirm the batch payment.'
                );
            }

            $this->db->transCommit();

            return redirect()
                ->to(site_url('shipping-admin/seller-payments/history'))
                ->with(
                    'success',
                    'Combined seller payment recorded successfully. All included orders are now marked paid.'
                );

        } catch (\Throwable $e) {
            $this->db->transRollback();

            log_message(
                'error',
                'Seller batch payment confirmation failed: ' . $e->getMessage()
            );

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Prevent the old individual payout action from bypassing batches.
     */
    public function pay(int $id)
    {
        return redirect()
            ->to(site_url('shipping-admin/seller-payments'))
            ->with(
                'error',
                'Individual order payments are disabled. Use the seller-wise payment batch.'
            );
    }

    /**
     * Existing individual payout detail page.
     */
    public function details(int $id)
    {
        $payment = $this->basePayoutQuery()
            ->where('p.id', $id)
            ->get()
            ->getRowArray();

        if (!$payment) {
            return redirect()
                ->to(site_url('shipping-admin/seller-payments'))
                ->with('error', 'Payment record not found.');
        }

        $items = $this->db->table('ajobmart_order_items')
            ->where('order_id', $payment['order_id'])
            ->where('seller_id', $payment['seller_id'])
            ->get()
            ->getResultArray();

        return view('shipping_admin/seller_payments/details', [
            'payment' => $payment,
            'items'   => $items,
        ]);
    }

    /**
     * Seller-wise batch payment history.
     */
    public function history()
    {
        $batches = $this->db->table('ajobmart_seller_payment_batches b')
            ->select("
                b.*,
                s.business_name,
                s.owner_name,
                s.email,
                s.phone
            ")
            ->join('sellers s', 's.id = b.seller_id', 'left')
            ->where('b.payment_status', 'paid')
            ->orderBy('b.paid_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('shipping_admin/seller_payments/history', [
            'payments' => $batches,
        ]);
    }

    /**
     * Common payout query.
     */
    private function basePayoutQuery()
    {
        return $this->db->table('ajobmart_seller_payouts p')
            ->select("
                p.*,
                o.order_number,
                o.payment_method,
                o.payment_status AS order_payment_status,
                o.order_status,
                s.owner_name,
                s.business_name,
                s.email,
                s.phone,
                bd.account_holder_name,
                bd.bank_name,
                bd.account_last_four,
                bd.ifsc_code,
                bd.branch_name,
                bd.account_type,
                bd.verification_status AS bank_verification_status
            ")
            ->join(
                'ajobmart_orders o',
                'o.id = p.order_id',
                'inner'
            )
            ->join(
                'sellers s',
                's.id = p.seller_id',
                'left'
            )
            ->join(
                'seller_bank_details bd',
                'bd.seller_id = p.seller_id',
                'left'
            );
    }

    /**
     * Sync verified delivery dates into pending payouts.
     */
    private function syncDeliveredPayouts(): void
    {
        $sql = "
            UPDATE ajobmart_seller_payouts p

            INNER JOIN (
                SELECT
                    b.seller_id,
                    b.order_id,
                    MAX(b.delivered_at) AS delivered_at

                FROM ajobmart_shipping_label_bookings b

                WHERE b.admin_status != 'cancelled'

                GROUP BY b.seller_id, b.order_id

                HAVING
                    COUNT(*) > 0
                    AND SUM(
                        CASE
                            WHEN b.admin_status = 'delivered'
                             AND b.delivered_at IS NOT NULL
                            THEN 1
                            ELSE 0
                        END
                    ) = COUNT(*)
            ) d
                ON d.seller_id = p.seller_id
               AND d.order_id = p.order_id

            SET
                p.delivered_at = d.delivered_at,
                p.eligible_at = DATE_ADD(d.delivered_at, INTERVAL 7 DAY)

            WHERE
                p.payment_status = 'pending'
                AND p.delivered_at IS NULL
        ";

        $this->db->query($sql);
    }

    /**
     * Dashboard summary cards.
     */
    private function getPaymentStats(): array
    {
        $row = $this->db->query("
            SELECT
                COALESCE(SUM(
                    CASE WHEN p.payment_status = 'pending'
                    THEN p.payout_amount ELSE 0 END
                ), 0) AS pending_amount,

                COALESCE(SUM(
                    CASE WHEN p.payment_status = 'paid'
                    THEN p.payout_amount ELSE 0 END
                ), 0) AS paid_amount,

                COALESCE(SUM(p.payout_amount), 0) AS total_amount,

                COALESCE(SUM(
                    CASE WHEN p.payment_status = 'pending'
                    THEN 1 ELSE 0 END
                ), 0) AS pending_count,

                COALESCE(SUM(
                    CASE WHEN p.payment_status = 'paid'
                    THEN 1 ELSE 0 END
                ), 0) AS paid_count

            FROM ajobmart_seller_payouts p

            INNER JOIN ajobmart_orders o
                ON o.id = p.order_id

            WHERE o.order_status != 'cancelled'
        ")->getRowArray();

        return $row ?? [];
    }

    /**
     * Export one row per seller, with combined eligible amount.
     * CSV format is compatible with Microsoft Excel.
     */
    public function exportReady()
    {
        if ((int) session()->get('shipping_admin_id') <= 0) {
            return redirect()->to(site_url('shipping-admin/login'));
        }

        $this->syncDeliveredPayouts();

        $sellers = $this->getReadySellerSummary();

        if (empty($sellers)) {
            return redirect()
                ->to(site_url('shipping-admin/seller-payments?status=ready'))
                ->with('error', 'No eligible verified seller payments found.');
        }

        $encrypter = service('encrypter');
        $stream = fopen('php://temp', 'r+');

        fwrite($stream, "\xEF\xBB\xBF");

        fputcsv($stream, [
            'Seller ID',
            'Seller Name',
            'Business Name',
            'Email',
            'Mobile',
            'Account Holder',
            'Bank Name',
            'Account Number',
            'IFSC',
            'Branch',
            'Account Type',
            'Eligible Orders',
            'Combined Amount (INR)',
        ]);

        $safe = static function ($value) {
            $value = (string) ($value ?? '');

            if (preg_match('/^[\s]*[=+\-@]/', $value)) {
                return "'" . $value;
            }

            return $value;
        };

        foreach ($sellers as $seller) {
            $bank = $this->db->table('seller_bank_details')
                ->select('account_number_encrypted')
                ->where('seller_id', $seller['seller_id'])
                ->where('verification_status', 'verified')
                ->get()
                ->getRowArray();

            if (empty($bank['account_number_encrypted'])) {
                fclose($stream);

                return redirect()
                    ->to(site_url('shipping-admin/seller-payments?status=ready'))
                    ->with('error', 'Encrypted bank details are missing for a seller.');
            }

            try {
                $cipherText = base64_decode(
                    $bank['account_number_encrypted'],
                    true
                );

                if ($cipherText === false) {
                    throw new \RuntimeException('Invalid encrypted account data.');
                }

                $accountNumber = $encrypter->decrypt($cipherText);

            } catch (\Throwable $e) {
                fclose($stream);

                log_message(
                    'error',
                    'Seller account decryption failed for seller ' .
                    (int) $seller['seller_id'] . ': ' . $e->getMessage()
                );

                return redirect()
                    ->to(site_url('shipping-admin/seller-payments?status=ready'))
                    ->with('error', 'Unable to decrypt a seller bank account. Check encryption configuration.');
            }

            $sellerName = $seller['business_name']
                ?: $seller['owner_name']
                ?: 'Seller #' . $seller['seller_id'];

            fputcsv($stream, [
                (int) $seller['seller_id'],
                $safe($sellerName),
                $safe($seller['business_name']),
                $safe($seller['email']),
                $safe($seller['phone']),
                $safe($seller['account_holder_name']),
                $safe($seller['bank_name']),
                $safe($accountNumber),
                $safe($seller['ifsc_code']),
                $safe($seller['branch_name']),
                $safe($seller['account_type']),
                (int) $seller['payout_count'],
                number_format((float) $seller['total_amount'], 2, '.', ''),
            ]);
        }

        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        $filename = 'ajobmart-seller-payments-' . date('Y-m-d-His') . '.csv';

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader(
                'Content-Disposition',
                'attachment; filename="' . $filename . '"'
            )
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setHeader('Pragma', 'no-cache')
            ->setBody($csv);
    }



    /**
     * Show batches waiting for payment confirmation.
     */
    public function pendingBatches()
    {
        $batches = $this->db->table('ajobmart_seller_payment_batches b')
            ->select("
                b.*,
                s.business_name,
                s.owner_name,
                s.email,
                s.phone
            ")
            ->join('sellers s', 's.id = b.seller_id', 'left')
            ->whereIn('b.payment_status', ['pending', 'processing'])
            ->orderBy('b.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('shipping_admin/seller_payments/pending_batches', [
            'batches' => $batches,
        ]);
    }

}
