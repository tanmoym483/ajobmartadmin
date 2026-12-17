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
     * Upcoming and ready-to-pay seller payments.
     */
    public function index()
    {
        $this->syncDeliveredPayouts();

        $status = $this->request->getGet('status') ?? 'upcoming';

        $builder = $this->basePayoutQuery();

        if ($status === 'ready') {

            $builder
                ->where('p.payment_status', 'pending')
                ->where('p.delivered_at IS NOT NULL', null, false)
                ->where('p.eligible_at <= NOW()', null, false)
                ->where('o.order_status !=', 'cancelled')
                ->groupStart()
                    ->where('o.payment_method !=', 'cod')
                    ->orWhere('o.payment_status', 'paid')
                ->groupEnd();

        } elseif ($status === 'paid') {

            $builder->where('p.payment_status', 'paid');

        } else {

            // Upcoming includes undelivered orders,
            // waiting-period orders and unpaid COD orders.
            $status = 'upcoming';

            $builder
                ->where('p.payment_status', 'pending')
                ->groupStart()
                    ->where('p.delivered_at IS NULL', null, false)
                    ->orWhere('p.eligible_at > NOW()', null, false)
                    ->orGroupStart()
                        ->where('o.payment_method', 'cod')
                        ->where('o.payment_status !=', 'paid')
                    ->groupEnd()
                ->groupEnd()
                ->where('o.order_status !=', 'cancelled');
        }

        $payments = $builder
            ->orderBy('p.created_at', 'DESC')
            ->get()
            ->getResultArray();

        $stats = $this->getPaymentStats();

        return view('shipping_admin/seller_payments/index', [
            'payments' => $payments,
            'status'   => $status,
            'stats'    => $stats,
        ]);
    }

    /**
     * Individual seller payout details.
     */
    public function details(int $id)
    {
        $this->syncDeliveredPayouts();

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
     * Record an actual seller payment.
     * This method does not transfer money.
     */
    public function pay(int $id)
    {
        if (!$this->request->is('post')) {
            return redirect()->to(
                site_url('shipping-admin/seller-payments')
            );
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

        $adminId = (int) session()->get('shipping_admin_id');

        if ($adminId <= 0) {
            return redirect()->to(
                site_url('shipping-admin/login')
            );
        }

        $this->db->transBegin();

        try {

            // Lock the payout row to prevent duplicate payment.
            $payment = $this->db->query(
                "SELECT
                    p.*,
                    o.payment_method,
                    o.payment_status AS order_payment_status,
                    o.order_status
                 FROM ajobmart_seller_payouts p
                 INNER JOIN ajobmart_orders o
                    ON o.id = p.order_id
                 WHERE p.id = ?
                 FOR UPDATE",
                [$id]
            )->getRowArray();

            if (!$payment) {
                throw new \RuntimeException('Payment record not found.');
            }

            if ($payment['payment_status'] === 'paid') {
                throw new \RuntimeException(
                    'This seller payment has already been recorded as paid.'
                );
            }

            if ($payment['order_status'] === 'cancelled') {
                throw new \RuntimeException(
                    'Cancelled orders cannot be paid.'
                );
            }

            if (
                empty($payment['delivered_at']) ||
                empty($payment['eligible_at'])
            ) {
                throw new \RuntimeException(
                    'Admin-verified delivery has not been recorded.'
                );
            }

            if (strtotime($payment['eligible_at']) > time()) {
                throw new \RuntimeException(
                    'The seven-day waiting period has not completed.'
                );
            }

            if (
                $payment['payment_method'] === 'cod' &&
                $payment['order_payment_status'] !== 'paid'
            ) {
                throw new \RuntimeException(
                    'COD remittance has not been confirmed as paid.'
                );
            }

            $updated = $this->db->table('ajobmart_seller_payouts')
                ->where('id', $id)
                ->where('payment_status', 'pending')
                ->update([
                    'payment_status'       => 'paid',
                    'paid_at'              => date('Y-m-d H:i:s'),
                    'transaction_reference'=> $reference,
                    'payment_note'         => $note ?: null,
                    'paid_by_admin_id'     => $adminId,
                    'updated_at'           => date('Y-m-d H:i:s'),
                ]);

            if (!$updated || $this->db->transStatus() === false) {
                throw new \RuntimeException(
                    'Unable to record seller payment.'
                );
            }

            $this->db->transCommit();

            return redirect()
                ->to(site_url('shipping-admin/seller-payments/history'))
                ->with('success', 'Seller payment recorded successfully.');

        } catch (\Throwable $e) {

            $this->db->transRollback();

            log_message(
                'error',
                'Seller payout failed: ' . $e->getMessage()
            );

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Payment history.
     */
    public function history()
    {
        $this->syncDeliveredPayouts();

        $payments = $this->basePayoutQuery()
            ->where('p.payment_status', 'paid')
            ->orderBy('p.paid_at', 'DESC')
            ->get()
            ->getResultArray();

        return view('shipping_admin/seller_payments/history', [
            'payments' => $payments,
        ]);
    }

    /**
     * Base query shared by the payment pages.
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
     * Copy verified shipping delivery dates to pending payouts.
     *
     * A seller/order is considered delivered only when all
     * non-cancelled booking records for that seller/order
     * have been marked delivered.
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

                GROUP BY
                    b.seller_id,
                    b.order_id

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
                p.eligible_at = DATE_ADD(
                    d.delivered_at,
                    INTERVAL 7 DAY
                )

            WHERE
                p.payment_status = 'pending'
                AND p.delivered_at IS NULL
        ";

        $this->db->query($sql);
    }

    /**
     * Summary cards.
     */
    
private function getPaymentStats(): array
{
    $row = $this->db->query("
        SELECT
            COALESCE(SUM(
                CASE
                    WHEN p.payment_status = 'pending'
                    THEN p.payout_amount
                    ELSE 0
                END
            ), 0) AS pending_amount,

            COALESCE(SUM(
                CASE
                    WHEN p.payment_status = 'paid'
                    THEN p.payout_amount
                    ELSE 0
                END
            ), 0) AS paid_amount,

            COALESCE(SUM(p.payout_amount), 0) AS total_amount,

            COALESCE(SUM(
                CASE
                    WHEN p.payment_status = 'pending'
                    THEN 1
                    ELSE 0
                END
            ), 0) AS pending_count,

            COALESCE(SUM(
                CASE
                    WHEN p.payment_status = 'paid'
                    THEN 1
                    ELSE 0
                END
            ), 0) AS paid_count

        FROM ajobmart_seller_payouts p

        INNER JOIN ajobmart_orders o
            ON o.id = p.order_id

        WHERE o.order_status != 'cancelled'
    ")->getRowArray();

    return $row ?? [];
}


/**
 * Export eligible, bank-verified seller payouts.
 * CSV can be opened in Microsoft Excel.
 */
public function exportReady()
{
    if (!$this->request->is('get')) {
        return redirect()->to(site_url('shipping-admin/seller-payments'));
    }

    if ((int) session()->get('shipping_admin_id') <= 0) {
        return redirect()->to(site_url('shipping-admin/login'));
    }

    $this->syncDeliveredPayouts();

    $rows = $this->db->table('ajobmart_seller_payouts p')
        ->select("
            p.id AS payout_id,
            p.order_id,
            p.seller_id,
            p.payout_amount,
            p.delivered_at,
            p.eligible_at,

            o.order_number,
            o.payment_method,

            s.owner_name,
            s.business_name,
            s.email,
            s.phone,

            bd.account_holder_name,
            bd.bank_name,
            bd.account_number_encrypted,
            bd.account_last_four,
            bd.ifsc_code,
            bd.branch_name,
            bd.account_type
        ")
        ->join('ajobmart_orders o', 'o.id = p.order_id', 'inner')
        ->join('sellers s', 's.id = p.seller_id', 'inner')
        ->join('seller_bank_details bd', 'bd.seller_id = p.seller_id', 'inner')
        ->where('p.payment_status', 'pending')
        ->where('p.delivered_at IS NOT NULL', null, false)
        ->where('p.eligible_at <= NOW()', null, false)
        ->where('o.order_status !=', 'cancelled')
        ->where('bd.verification_status', 'verified')
        ->groupStart()
            ->where('o.payment_method !=', 'cod')
            ->orWhere('o.payment_status', 'paid')
        ->groupEnd()
        ->orderBy('p.eligible_at', 'ASC')
        ->orderBy('p.id', 'ASC')
        ->get()
        ->getResultArray();

    if (empty($rows)) {
        return redirect()
            ->to(site_url('shipping-admin/seller-payments?status=ready'))
            ->with('error', 'No eligible verified seller payments found.');
    }

    $encrypter = service('encrypter');

    $stream = fopen('php://temp', 'r+');

    // UTF-8 BOM helps Excel display Indian names correctly.
    fwrite($stream, "\xEF\xBB\xBF");

    fputcsv($stream, [
        'Payout ID',
        'Order ID',
        'Order Number',
        'Seller ID',
        'Seller Name',
        'Business Name',
        'Seller Email',
        'Seller Mobile',
        'Account Holder Name',
        'Bank Name',
        'Account Number',
        'IFSC Code',
        'Branch Name',
        'Account Type',
        'Payment Method',
        'Delivered At',
        'Eligible At',
        'Payout Amount (INR)',
    ]);

    foreach ($rows as $row) {

        $encrypted = $row['account_number_encrypted'] ?? '';

        if ($encrypted === '') {
            fclose($stream);

            log_message(
                'error',
                'Seller payout export failed: encrypted bank account missing for payout ID ' .
                (int) $row['payout_id']
            );

            return redirect()
                ->to(site_url('shipping-admin/seller-payments?status=ready'))
                ->with('error', 'A verified seller account is missing encrypted bank details.');
        }

        try {
            $cipherText = base64_decode($encrypted, true);

            if ($cipherText === false) {
                throw new \RuntimeException('Invalid encrypted account data.');
            }

            $accountNumber = $encrypter->decrypt($cipherText);

        } catch (\Throwable $e) {
            fclose($stream);

            log_message(
                'error',
                'Seller payout export decryption failed for payout ID ' .
                (int) $row['payout_id'] . ': ' . $e->getMessage()
            );

            return redirect()
                ->to(site_url('shipping-admin/seller-payments?status=ready'))
                ->with('error', 'Unable to decrypt a seller bank account. Check encryption configuration.');
        }

        $sellerName = $row['business_name']
            ?: $row['owner_name']
            ?: 'Seller #' . $row['seller_id'];

        // Prevent spreadsheet formula injection in text fields.
        $safe = static function ($value) {
            $value = (string) ($value ?? '');

            if (preg_match('/^[\s]*[=+\-@]/', $value)) {
                return "'" . $value;
            }

            return $value;
        };

        fputcsv($stream, [
            (int) $row['payout_id'],
            (int) $row['order_id'],
            $safe($row['order_number']),
            (int) $row['seller_id'],
            $safe($sellerName),
            $safe($row['business_name']),
            $safe($row['email']),
            $safe($row['phone']),
            $safe($row['account_holder_name']),
            $safe($row['bank_name']),
            $safe($accountNumber),
            $safe($row['ifsc_code']),
            $safe($row['branch_name']),
            $safe($row['account_type']),
            strtoupper($safe($row['payment_method'])),
            $row['delivered_at'],
            $row['eligible_at'],
            number_format((float) $row['payout_amount'], 2, '.', ''),
        ]);
    }

    rewind($stream);
    $csv = stream_get_contents($stream);
    fclose($stream);

    $filename = 'ajobmart-seller-payouts-' . date('Y-m-d-His') . '.csv';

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


}
