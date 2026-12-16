<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Exceptions\PageNotFoundException;

class FinanceController extends BaseController
{
    private const PER_PAGE = 25;

    private $conn;
    private ?int $branchId = null;

    public function payments()
    {
        $this->boot();

        $f = $this->filters(['PENDING', 'PAID', 'FAILED', 'EXPIRED', 'REFUNDED']);
        $builder = $this->paymentQuery($f);
        $rows = $this->listPage($builder, 'Daftar Pembayaran', 'finance-payments', 'backoffice/payments', 'pembayaran', [
            ['key' => 'payment_no', 'label' => 'No. pembayaran', 'linkKey' => 'detail_url'],
            ['key' => 'invoice_no', 'label' => 'Invoice', 'linkKey' => 'booking_url'],
            ['key' => 'customer_name_snapshot', 'label' => 'Customer'],
            ['key' => 'payment_type', 'label' => 'Jenis'],
            ['key' => 'direction', 'label' => 'Arah'],
            ['key' => 'method', 'label' => 'Metode'],
            ['key' => 'amount', 'label' => 'Nominal', 'money' => true],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'paid_at', 'label' => 'Dibayar'],
        ], $f, ['PENDING', 'PAID', 'FAILED', 'EXPIRED', 'REFUNDED'], ['p.created_at', 'p.id']);

        foreach ($rows['rows'] as &$row) {
            $row['detail_url'] = site_url('backoffice/payments/' . id_encode((int) $row['id']));
            $row['booking_url'] = (admin_can('booking.view') || admin_can('booking.manage'))
                ? site_url('backoffice/bookings/' . id_encode((int) $row['booking_id'])) : null;
        }
        unset($row);

        $stats = $this->paymentQuery($f, "COUNT(*) AS total_rows, COALESCE(SUM(p.amount), 0) AS total_amount,
                COALESCE(SUM(CASE WHEN p.status = 'PAID' AND p.direction = 'IN' THEN p.amount ELSE 0 END), 0) AS paid_amount,
                SUM(CASE WHEN p.status = 'PENDING' AND b.payment_status <> 'PAID' THEN 1 ELSE 0 END) AS pending_count,
                COALESCE(SUM(CASE WHEN p.status = 'PENDING' AND b.payment_status <> 'PAID' THEN p.amount ELSE 0 END), 0) AS pending_amount")
            ->get()->getRowArray();

        $rows['stats'] = $stats ?: ['total_rows' => 0, 'total_amount' => 0, 'paid_amount' => 0, 'pending_count' => 0, 'pending_amount' => 0];
        $rows['filters'] = $f;
        $rows['branchId'] = $this->branchId;
        $rows['branchOptions'] = $this->branchOptions();
        $rows['bookingOptions'] = $this->paymentBookingOptions();
        $rows['canCreatePayment'] = admin_can('payment.manage') || admin_can('booking.manage');
        $rows['canRefund'] = admin_can('payment.refund') || admin_can('booking.manage');
        $rows['canVerify'] = admin_can('payment.verify') || admin_can('booking.manage');
        $rows['exportUrl'] = site_url('backoffice/payments/export') . ($this->request->getServer('QUERY_STRING') ? '?' . $this->request->getServer('QUERY_STRING') : '');
        $rows['paymentMethods'] = ['CASH', 'TRANSFER', 'QRIS', 'EWALLET', 'CARD', 'ONLINE', 'OTHER'];
        $rows['manualPaymentMethods'] = ['CASH', 'TRANSFER', 'QRIS', 'EWALLET', 'CARD', 'OTHER'];
        $rows['paymentTypes'] = ['RENTAL', 'RENTAL_PAYMENT', 'DEPOSIT', 'CHARGE', 'REFUND'];
        $rows['bookingPaymentUrl'] = site_url('backoffice/bookings/__BOOKING__/payment');

        return view('backoffice/finance/payments', $rows);
    }

    public function exportPayments()
    {
        $this->boot();
        $f = $this->filters(['PENDING', 'PAID', 'FAILED', 'EXPIRED', 'REFUNDED']);
        $rows = $this->paymentQuery($f, 'p.payment_no, b.invoice_no, b.customer_name_snapshot, p.payment_type,
                p.direction, p.method, p.reference_no, p.amount, p.status, p.paid_at, p.created_at')
            ->orderBy('p.created_at', 'DESC')
            ->limit(5000)
            ->get()->getResultArray();

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan file export pembayaran.');
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['No. pembayaran', 'Invoice', 'Customer', 'Jenis', 'Arah', 'Metode', 'Referensi', 'Nominal', 'Status', 'Waktu bayar', 'Dibuat']);
        foreach ($rows as $row) {
            fputcsv($stream, array_map([$this, 'csvCell'], array_values($row)));
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        if ($csv === false) {
            throw new \RuntimeException('Tidak dapat membaca hasil export pembayaran.');
        }

        return $this->response->download('pembayaran-' . date('Ymd-His') . '.csv', $csv);
    }

    public function payment(string $seg)
    {
        $this->boot();
        $id = id_decode($seg);
        if (!$id) {
            throw PageNotFoundException::forPageNotFound();
        }

        $query = $this->conn->table('payments p')
            ->select('p.*, b.id AS booking_id, b.invoice_no, b.customer_name_snapshot, b.customer_phone_snapshot,
                b.status AS booking_status, b.payment_status AS booking_payment_status,
                b.grand_total, b.paid_total, b.balance_due, b.branch_id, br.branch_name,
                u.name AS received_by')
            ->join('bookings b', 'b.id = p.booking_id')
            ->join('branches br', 'br.id = b.branch_id', 'left')
            ->join('users u', 'u.id = p.received_by_user_id', 'left')
            ->where('p.id', (int) $id);
        $this->branchScope($query, 'b.branch_id');
        $payment = $query->get()->getRowArray();

        if (!$payment) {
            throw PageNotFoundException::forPageNotFound();
        }

        $bookingSeg = id_encode((int) $payment['booking_id']);
        $paymentSeg = id_encode((int) $payment['id']);

        return view('backoffice/operations/payment_detail', [
            'title'       => 'Detail Pembayaran',
            'nav'         => 'finance-payments',
            'payment'     => $payment,
            'bookingUrl'  => (admin_can('booking.view') || admin_can('booking.manage'))
                ? site_url('backoffice/bookings/' . $bookingSeg) : null,
            'proofUrl'    => $payment['proof_path'] ? site_url('backoffice/payments/' . $paymentSeg . '/proof') : null,
            'verifyUrl'   => site_url('backoffice/bookings/' . $bookingSeg . '/payment/' . $paymentSeg . '/verify'),
            'rejectUrl'   => site_url('backoffice/bookings/' . $bookingSeg . '/payment/' . $paymentSeg . '/reject'),
            'canVerify'   => admin_can('payment.verify') || admin_can('booking.manage'),
            'canRefund'   => (admin_can('payment.refund') || admin_can('booking.manage'))
                && $payment['status'] === 'PAID' && $payment['direction'] === 'IN',
            'refundUrl'   => site_url('backoffice/bookings/' . $bookingSeg . '/payment'),
            'activity'    => $this->paymentActivity((int) $payment['booking_id']),
        ]);
    }

    public function proof(string $seg)
    {
        $this->boot();
        $id = id_decode($seg);
        if (!$id) {
            throw PageNotFoundException::forPageNotFound();
        }

        $query = $this->conn->table('payments p')
            ->select('p.proof_path')
            ->join('bookings b', 'b.id = p.booking_id')
            ->where('p.id', (int) $id);
        $this->branchScope($query, 'b.branch_id');
        $payment = $query->get()->getRowArray();

        if (!$payment || !$payment['proof_path']
            || !preg_match('#^uploads/payment_proofs/\d+/[A-Za-z0-9._-]+$#', $payment['proof_path'])) {
            throw PageNotFoundException::forPageNotFound();
        }

        $root = realpath(WRITEPATH . 'uploads/payment_proofs');
        $path = realpath(WRITEPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $payment['proof_path']));
        if (!$root || !$path || !is_file($path)
            || strpos(strtolower($path), strtolower($root . DIRECTORY_SEPARATOR)) !== 0) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Bukti pembayaran tidak dapat dibaca.');
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="bukti-pembayaran"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($contents);
    }

    public function deposits()
    {
        $this->boot();

        $statuses = ['PENDING', 'HELD', 'PARTIAL', 'REFUNDED'];
        $f = $this->filters($statuses);

        $heldExpr = "COALESCE(SUM(CASE WHEN p.status = 'PAID' AND p.direction = 'IN' THEN p.amount ELSE 0 END), 0)";
        $outExpr = "COALESCE(SUM(CASE WHEN p.status = 'PAID' AND p.direction = 'OUT' THEN p.amount ELSE 0 END), 0)";
        $withheldExpr = 'COALESCE(MAX(d.withheld), 0)';
        $pendingExpr = "GREATEST(0, {$heldExpr} - {$withheldExpr} - {$outExpr})";
        $dueExpr = "GREATEST(0, b.deposit_total - {$heldExpr})";
        $statusExpr = "CASE WHEN {$heldExpr} <= 0.01 THEN 'PENDING'
            WHEN {$heldExpr} < b.deposit_total - 0.01 AND ({$outExpr} > 0 OR {$withheldExpr} > 0) THEN 'PARTIAL'
            WHEN {$heldExpr} < b.deposit_total - 0.01 THEN 'PENDING'
            WHEN {$pendingExpr} <= 0.01 THEN 'REFUNDED'
            WHEN {$outExpr} > 0 OR {$withheldExpr} > 0 THEN 'PARTIAL'
            ELSE 'HELD' END";

        $builder = $this->conn->table('bookings b')
            ->select("b.id, b.invoice_no, b.customer_name_snapshot, b.created_at, b.deposit_total, b.balance_due, b.branch_id,
                {$heldExpr} AS held, {$outExpr} AS refunded, {$withheldExpr} AS withheld,
                {$dueExpr} AS deposit_due, {$pendingExpr} AS pending, {$statusExpr} AS deposit_status,
                GROUP_CONCAT(p.payment_no ORDER BY p.id SEPARATOR ', ') AS payment_refs,
                MAX(CASE WHEN p.direction = 'OUT' AND p.status = 'PAID' THEN p.paid_at END) AS released_at,
                MAX(d.deduction_reason) AS deduction_reason", false)
            ->join('payments p', "p.booking_id = b.id AND p.payment_type = 'DEPOSIT'", 'left', false)
            ->join("(SELECT booking_id, SUM(charged_amount) AS withheld,
                        GROUP_CONCAT(description ORDER BY id SEPARATOR '; ') AS deduction_reason
                    FROM damages WHERE status IN ('CHARGED','INVOICED','PAID') GROUP BY booking_id) d",
                'd.booking_id = b.id', 'left', false)
            ->where('b.deposit_total >', 0)
            ->groupBy([
                'b.id',
                'b.invoice_no',
                'b.customer_name_snapshot',
                'b.created_at',
                'b.deposit_total',
                'b.balance_due',
                'b.branch_id',
                'd.withheld',
                'd.deduction_reason',
            ]);

        $this->branchScope($builder, 'b.branch_id');
        $this->applyFilters($builder, $f, ['b.invoice_no', 'b.customer_name_snapshot'], null, 'b.created_at');
        if ($f['status'] !== '') {
            $builder->having('deposit_status', $f['status']);
        }

        $rows = $this->listPage($builder, 'Deposit / Jaminan', 'finance-deposits', 'backoffice/deposits', 'deposit', [
            ['key' => 'invoice_no', 'label' => 'Invoice', 'linkKey' => 'booking_url'],
            ['key' => 'customer_name_snapshot', 'label' => 'Customer'],
            ['key' => 'deposit_total', 'label' => 'Dijaminkan', 'money' => true],
            ['key' => 'held', 'label' => 'Diterima', 'money' => true],
            ['key' => 'withheld', 'label' => 'Potongan', 'money' => true],
            ['key' => 'refunded', 'label' => 'Dikembalikan', 'money' => true],
            ['key' => 'pending', 'label' => 'Belum kembali', 'money' => true],
            ['key' => 'deposit_status', 'label' => 'Status'],
        ], $f, $statuses, ['b.created_at', 'b.id'], false);

        foreach ($rows['rows'] as &$row) {
            $row['booking_enc'] = id_encode((int) $row['id']);
            $row['booking_url'] = (admin_can('booking.view') || admin_can('booking.manage'))
                ? site_url('backoffice/bookings/' . $row['booking_enc']) : null;
            $row['payment_url'] = site_url('backoffice/bookings/' . $row['booking_enc'] . '/payment');
            $row['deduct_url'] = site_url('backoffice/deposits/deduct');
            $row['close_url'] = site_url('backoffice/deposits/' . $row['booking_enc'] . '/close');
            $row['damages'] = [];
        }
        unset($row);

        $bookingIds = array_values(array_unique(array_map(static fn ($row) => (int) $row['id'], $rows['rows'])));
        if ($bookingIds) {
            $damageQuery = $this->conn->table('damages d')
                ->select('d.id, d.booking_id, d.damage_type, d.description, d.estimated_cost, d.status')
                ->join('bookings b', 'b.id = d.booking_id')
                ->whereIn('d.booking_id', $bookingIds)
                ->where('d.status', 'REVIEWED')
                ->where('d.estimated_cost >', 0)
                ->orderBy('d.id', 'DESC');
            $this->branchScope($damageQuery, 'b.branch_id');
            $damageRows = $damageQuery->get()->getResultArray();
            $damageByBooking = [];
            foreach ($damageRows as $damage) {
                $damage['enc'] = id_encode((int) $damage['id']);
                $damageByBooking[(int) $damage['booking_id']][] = $damage;
            }
            foreach ($rows['rows'] as &$row) {
                $row['damages'] = $damageByBooking[(int) $row['id']] ?? [];
            }
            unset($row);
        }

        $rows['canManage'] = admin_can('deposit.manage') || admin_can('booking.manage');
        $rows['canRefund'] = admin_can('payment.refund') || admin_can('booking.manage');
        return view('backoffice/finance/deposits', $rows);
    }

    public function charges()
    {
        $this->boot();

        $statuses = ['PENDING', 'INVOICED', 'PAID', 'WAIVED', 'VOID', 'CANCELLED'];
        $f = $this->filters($statuses);
        $builder = $this->conn->table('booking_charges c')
            ->select('c.id, c.charge_type, c.description, c.quantity, c.unit_price, c.amount, c.status, c.created_at,
                c.booking_item_id, i.item_name_snapshot, b.id AS booking_id, b.invoice_no,
                b.customer_name_snapshot, b.grand_total, b.paid_total, b.balance_due')
            ->join('bookings b', 'b.id = c.booking_id');
        $builder->join('booking_items i', 'i.id = c.booking_item_id', 'left');

        $this->branchScope($builder, 'b.branch_id');
        $this->applyFilters($builder, $f, ['b.invoice_no', 'b.customer_name_snapshot', 'c.description'], 'c.status', 'c.created_at');
        $rows = $this->listPage($builder, 'Biaya Tambahan', 'finance-charges', 'backoffice/charges', 'biaya', [
            ['key' => 'invoice_no', 'label' => 'Invoice', 'linkKey' => 'booking_url'],
            ['key' => 'customer_name_snapshot', 'label' => 'Customer'],
            ['key' => 'charge_type', 'label' => 'Jenis'],
            ['key' => 'description', 'label' => 'Keterangan'],
            ['key' => 'quantity', 'label' => 'Jumlah'],
            ['key' => 'amount', 'label' => 'Nominal', 'money' => true],
            ['key' => 'status', 'label' => 'Status'],
            ['key' => 'created_at', 'label' => 'Dibuat'],
        ], $f, $statuses, ['c.created_at', 'c.id']);

        foreach ($rows['rows'] as &$row) {
            if (preg_match('/^\[DAMAGE:(\d+)\]\s*/', (string) $row['description'], $match)) {
                $row['linked_damage_id'] = (int) $match[1];
                $row['description'] = preg_replace('/^\[DAMAGE:\d+\]\s*/', '', (string) $row['description']);
            }
            $row['booking_url'] = (admin_can('booking.view') || admin_can('booking.manage'))
                ? site_url('backoffice/bookings/' . id_encode((int) $row['booking_id'])) : null;
            $row['invoice_action'] = site_url('backoffice/charges/' . id_encode((int) $row['id']) . '/invoice');
            $row['void_action'] = site_url('backoffice/bookings/' . id_encode((int) $row['booking_id'])
                . '/charge/' . id_encode((int) $row['id']) . '/void');
        }
        unset($row);

        $rows['bookingOptions'] = $this->chargeBookingOptions();
        $rows['bookingChargeUrl'] = site_url('backoffice/bookings/__BOOKING__/charge');
        $rows['canManage'] = admin_can('charge.manage') || admin_can('booking.manage');

        return view('backoffice/finance/charges', $rows);
    }

    public function invoiceCharge(string $seg)
    {
        $this->boot();
        if (!admin_can('charge.manage') && !admin_can('booking.manage')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mengubah status biaya.');
        }

        $id = id_decode($seg);
        if (!$id) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('booking_charges c')
            ->select('c.id, c.status, c.booking_id, b.invoice_no, b.branch_id')
            ->join('bookings b', 'b.id = c.booking_id')
            ->where('c.id', (int) $id);
        $this->branchScope($query, 'b.branch_id');
        $charge = $query->get()->getRowArray();
        if (!$charge || $charge['status'] !== 'PENDING') {
            return redirect()->to(site_url('backoffice/charges'))->with('error', 'Biaya tidak ditemukan atau tidak berstatus pending.');
        }

        $this->conn->transBegin();
        try {
            $this->conn->table('booking_charges')->where('id', (int) $id)->where('status', 'PENDING')
                ->update(['status' => 'INVOICED']);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Status biaya berubah. Muat ulang halaman.');
            }
            (new \App\Libraries\BookingMoney($this->conn))->recalc((int) $charge['booking_id']);
            $this->logBookingActivity((int) $charge['booking_id'], 'BOOKING_CHARGE_INVOICED', 'charge_invoice',
                "Biaya #{$id} ditandai ditagihkan pada {$charge['invoice_no']}");
            $this->conn->transCommit();

            return redirect()->to(site_url('backoffice/charges'))->with('success', 'Biaya ditandai sudah ditagihkan.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->to(site_url('backoffice/charges'))->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal menandai biaya sebagai ditagihkan: ' . $e->getMessage());
            return redirect()->to(site_url('backoffice/charges'))->with('error', 'Terjadi kesalahan saat memperbarui biaya.');
        }
    }

    public function deductDeposit()
    {
        $this->boot();
        if (!admin_can('deposit.manage') && !admin_can('booking.manage')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mencatat potongan deposit.');
        }

        $bookingId = id_decode((string) $this->request->getPost('booking_id'));
        $damageId = id_decode((string) $this->request->getPost('damage_id'));
        $amount = $this->request->getPost('amount');
        $amount = is_numeric($amount) ? (float) $amount : 0.0;
        if (!$bookingId || !$damageId || $amount <= 0 || $amount > 999999999999) {
            return redirect()->back()->withInput()->with('error', 'Pilih laporan kerusakan dan nominal potongan yang valid.');
        }

        $query = $this->conn->table('damages d')
            ->select('d.id, d.booking_id, d.status, d.estimated_cost, b.invoice_no, b.deposit_total, b.branch_id')
            ->join('bookings b', 'b.id = d.booking_id')
            ->where('d.id', (int) $damageId)
            ->where('d.booking_id', (int) $bookingId);
        $this->branchScope($query, 'b.branch_id');
        $damage = $query->get()->getRowArray();
        if (!$damage || $damage['status'] !== 'REVIEWED' || (float) $damage['estimated_cost'] <= 0) {
            return redirect()->back()->with('error', 'Laporan kerusakan harus direview dengan estimasi biaya sebelum dipotong.');
        }
        if ($amount > (float) $damage['estimated_cost']) {
            return redirect()->back()->withInput()->with('error', 'Potongan tidak boleh melebihi estimasi biaya kerusakan.');
        }
        $received = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
            ->where('booking_id', (int) $bookingId)->where('payment_type', 'DEPOSIT')
            ->where('direction', 'IN')->where('status', 'PAID')->get()->getRow('total') ?? 0);
        $returned = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
            ->where('booking_id', (int) $bookingId)->where('payment_type', 'DEPOSIT')
            ->where('direction', 'OUT')->where('status', 'PAID')->get()->getRow('total') ?? 0);
        $alreadyWithheld = (float) ($this->conn->table('damages')->selectSum('charged_amount', 'total')
            ->where('booking_id', (int) $bookingId)->whereIn('status', ['CHARGED', 'INVOICED', 'PAID'])->get()->getRow('total') ?? 0);
        $availableDeposit = max(0.0, $received - $returned - $alreadyWithheld);
        if ($amount > $availableDeposit + 0.009) {
            return redirect()->back()->withInput()->with('error', 'Potongan melebihi saldo deposit yang tersedia (Rp ' . number_format($availableDeposit, 0, ',', '.') . ').');
        }

        $this->conn->transBegin();
        try {
            $this->conn->table('damages')->where('id', (int) $damageId)
                ->where('status', 'REVIEWED')
                ->update(['charged_amount' => $amount, 'status' => 'CHARGED']);
            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Laporan kerusakan berubah. Muat ulang halaman.');
            }
            $this->logBookingActivity((int) $bookingId, 'DEPOSIT_DEDUCTION', 'deposit_deduct',
                "Potongan deposit Rp " . number_format($amount, 0, ',', '.') . " dari kerusakan #{$damageId} pada {$damage['invoice_no']}");
            $this->conn->transCommit();

            return redirect()->to(site_url('backoffice/deposits'))->with('success', 'Potongan deposit dicatat.');
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Gagal mencatat potongan deposit: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat mencatat potongan deposit.');
        }
    }

    public function closeDeposit(string $seg)
    {
        $this->boot();
        if (!admin_can('deposit.manage') && !admin_can('booking.manage')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin menutup deposit.');
        }
        $bookingId = id_decode($seg);
        if (!$bookingId) {
            throw PageNotFoundException::forPageNotFound();
        }
        $query = $this->conn->table('bookings')->where('id', (int) $bookingId);
        $this->branchScope($query, 'branch_id');
        $booking = $query->get()->getRowArray();
        if (!$booking || (float) $booking['deposit_total'] <= 0) {
            return redirect()->to(site_url('backoffice/deposits'))->with('error', 'Booking deposit tidak ditemukan.');
        }
        $received = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
            ->where('booking_id', (int) $bookingId)->where('payment_type', 'DEPOSIT')
            ->where('direction', 'IN')->where('status', 'PAID')->get()->getRow('total') ?? 0);
        $returned = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
            ->where('booking_id', (int) $bookingId)->where('payment_type', 'DEPOSIT')
            ->where('direction', 'OUT')->where('status', 'PAID')->get()->getRow('total') ?? 0);
        $withheld = (float) ($this->conn->table('damages')->selectSum('charged_amount', 'total')
            ->where('booking_id', (int) $bookingId)->whereIn('status', ['CHARGED', 'INVOICED', 'PAID'])->get()->getRow('total') ?? 0);
        $balance = max(0.0, (float) $booking['deposit_total'] - $withheld - $returned);
        if ($received + 0.009 < (float) $booking['deposit_total'] || $balance > 0.01) {
            return redirect()->to(site_url('backoffice/deposits'))->with('error', 'Deposit hanya bisa ditutup setelah diterima penuh dan seluruh saldo sudah dikembalikan atau dipotong.');
        }
        $this->logBookingActivity((int) $bookingId, 'DEPOSIT_CLOSED', 'deposit_close',
            "Deposit {$booking['invoice_no']} ditutup setelah saldo diselesaikan.");
        return redirect()->to(site_url('backoffice/deposits'))->with('success', 'Deposit ditutup dan dicatat pada audit booking.');
    }

    private function listPage(
        BaseBuilder $builder,
        string $title,
        string $nav,
        string $path,
        string $countLabel,
        array $columns,
        array $filters,
        array $statuses,
        array $orderColumns,
        bool $dateFilters = true
    ): array {
        $total = (clone $builder)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        foreach ($orderColumns as $column) {
            $builder->orderBy($column, 'DESC');
        }
        $rows = $builder->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();

        $query = $this->request->getGet();
        unset($query['page']);

        return [
            'title'          => $title,
            'nav'            => $nav,
            'rows'           => $rows,
            'columns'        => $columns,
            'filters'        => $filters,
            'statuses'       => $statuses,
            'showDateFilter' => $dateFilters,
            'total'          => $total,
            'countLabel'     => $countLabel,
            'page'           => $page,
            'pages'          => $pages,
            'filterUrl'      => site_url($path),
            'pageUrl'        => static fn (int $next): string => site_url($path) . '?' . http_build_query(array_merge($query, ['page' => $next])),
        ];
    }

    private function filters(array $statuses): array
    {
        $get = $this->request->getGet();
        $status = is_string($get['status'] ?? null) ? strtoupper(trim($get['status'])) : '';

        return [
            'q'     => mb_substr(is_string($get['q'] ?? null) ? trim($get['q']) : '', 0, 100),
            'status'=> in_array($status, $statuses, true) ? $status : '',
            'from'  => $this->validDate($get['from'] ?? null),
            'to'    => $this->validDate($get['to'] ?? null),
            'method' => is_string($get['method'] ?? null) ? strtoupper(trim($get['method'])) : '',
            'type' => is_string($get['type'] ?? null) ? strtoupper(trim($get['type'])) : '',
            'branch' => is_string($get['branch'] ?? null) ? trim($get['branch']) : '',
        ];
    }

    private function paymentQuery(array $filters, string $select = 'p.id, p.payment_no, p.payment_type, p.direction, p.method, p.amount, p.status, p.paid_at,
                p.created_at, p.reference_no, p.provider, p.proof_path, b.id AS booking_id, b.invoice_no,
                b.customer_name_snapshot, b.payment_status AS booking_payment_status, br.branch_name'): BaseBuilder
    {
        $builder = $this->conn->table('payments p')
            ->select($select, false)
            ->join('bookings b', 'b.id = p.booking_id')
            ->join('branches br', 'br.id = b.branch_id', 'left');

        $this->branchScope($builder, 'b.branch_id');
        $this->applyFilters($builder, $filters, ['p.payment_no', 'p.reference_no', 'b.invoice_no', 'b.customer_name_snapshot'], 'p.status', 'p.created_at');
        if ($filters['method'] !== '') {
            $builder->where('p.method', $filters['method']);
        }
        if ($filters['type'] !== '') {
            $builder->where('p.payment_type', $filters['type']);
        }
        if ($this->branchId === null && ctype_digit((string) $filters['branch']) && (int) $filters['branch'] > 0) {
            $builder->where('b.branch_id', (int) $filters['branch']);
        }
        return $builder;
    }

    private function branchOptions(): array
    {
        $query = $this->conn->table('branches')->select('id, branch_name')->where('is_active', 1)->orderBy('branch_name');
        if ($this->branchId !== null) {
            $query->where('id', $this->branchId);
        }
        return $query->get()->getResultArray();
    }

    private function paymentBookingOptions(): array
    {
        $query = $this->conn->table('bookings b')
            ->select('b.id, b.invoice_no, b.customer_name_snapshot, b.status, b.balance_due, b.paid_total, b.deposit_total')
            ->whereNotIn('b.status', ['CANCELLED', 'EXPIRED'])
            ->orderBy('b.created_at', 'DESC')
            ->limit(300);
        $this->branchScope($query, 'b.branch_id');
        $rows = $query->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['enc'] = id_encode((int) $row['id']);
        }
        unset($row);
        return $rows;
    }

    private function chargeBookingOptions(): array
    {
        $query = $this->conn->table('bookings b')
            ->select('b.id, b.invoice_no, b.customer_name_snapshot, b.status, b.balance_due')
            ->whereNotIn('b.status', ['CANCELLED', 'EXPIRED'])
            ->orderBy('b.created_at', 'DESC')
            ->limit(300);
        $this->branchScope($query, 'b.branch_id');
        $rows = $query->get()->getResultArray();
        $bookingIds = array_map(static fn ($row) => (int) $row['id'], $rows);
        $itemsByBooking = [];
        if ($bookingIds) {
            $itemQuery = $this->conn->table('booking_items')
                ->select('id, booking_id, item_name_snapshot, quantity')
                ->whereIn('booking_id', $bookingIds)->where('status !=', 'CANCELLED')->orderBy('id');
            $items = $itemQuery->get()->getResultArray();
            foreach ($items as $item) {
                $item['enc'] = id_encode((int) $item['id']);
                $itemsByBooking[(int) $item['booking_id']][] = $item;
            }
        }
        foreach ($rows as &$row) {
            $row['enc'] = id_encode((int) $row['id']);
            $row['items'] = $itemsByBooking[(int) $row['id']] ?? [];
        }
        unset($row);
        return $rows;
    }

    private function paymentActivity(int $bookingId): array
    {
        return $this->conn->table('activity_logs a')
            ->select('a.event_type, a.action, a.description, a.created_at, u.name AS actor_name')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->where('a.entity_type', 'booking')
            ->where('a.entity_id', $bookingId)
            ->groupStart()->like('a.event_type', 'PAYMENT')->orLike('a.event_type', 'DEPOSIT')->groupEnd()
            ->orderBy('a.created_at', 'DESC')->limit(30)
            ->get()->getResultArray();
    }

    private function logBookingActivity(int $bookingId, string $event, string $action, string $description): void
    {
        $this->conn->table('activity_logs')->insert([
            'user_id' => (int) session()->get('admin_id'),
            'event_type' => $event,
            'module' => 'finance',
            'action' => $action,
            'entity_type' => 'booking',
            'entity_id' => $bookingId,
            'description' => $description,
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => mb_substr((string) $this->request->getUserAgent(), 0, 255),
        ]);
    }

    private function csvCell($value): string
    {
        $value = (string) $value;
        return preg_match('/^[\s]*[=+\-@]/', $value) ? "'" . $value : $value;
    }

    private function applyFilters(BaseBuilder $builder, array $filters, array $searchFields, ?string $statusField, ?string $dateField): void
    {
        if ($filters['q'] !== '') {
            $builder->groupStart();
            foreach ($searchFields as $index => $field) {
                if ($index === 0) {
                    $builder->like($field, $filters['q']);
                } else {
                    $builder->orLike($field, $filters['q']);
                }
            }
            $builder->groupEnd();
        }
        if ($statusField !== null && $filters['status'] !== '') {
            $builder->where($statusField, $filters['status']);
        }
        if ($dateField !== null && $filters['from'] !== '') {
            $builder->where($dateField . ' >=', $filters['from'] . ' 00:00:00');
        }
        if ($dateField !== null && $filters['to'] !== '') {
            $builder->where($dateField . ' <=', $filters['to'] . ' 23:59:59');
        }
    }

    private function branchScope(BaseBuilder $builder, string $field): void
    {
        if ($this->branchId !== null) {
            $builder->where($field, $this->branchId);
        }
    }

    private function validDate($value): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return '';
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year) ? $value : '';
    }

    private function boot(): void
    {
        helper('backoffice');
        $this->conn = db_connect();
        $branch = session()->get('admin_branch_id');
        $this->branchId = $branch ? (int) $branch : null;
    }
}
