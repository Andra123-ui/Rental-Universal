<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use App\Libraries\BookingItemLifecycle;
use App\Libraries\BookingMoney;

class BookingDetailController extends BaseController
{
    private const CLOSED = ['CANCELLED', 'EXPIRED'];

    private const PAY_METHODS = [
        'CASH' => 'Tunai', 'TRANSFER' => 'Transfer bank', 'QRIS' => 'QRIS',
        'EWALLET' => 'E-wallet', 'CARD' => 'Kartu', 'OTHER' => 'Lainnya',
    ];
    private const PAY_TYPES = [
        'RENTAL' => 'Sewa', 'DEPOSIT' => 'Deposit', 'CHARGE' => 'Biaya tambahan',
    ];
    private const CHARGE_TYPES = [
        'EXTRA' => 'Tambahan', 'LATE_FEE' => 'Denda keterlambatan', 'DELIVERY' => 'Antar/jemput',
        'DAMAGE' => 'Kerusakan', 'OTHER' => 'Lainnya',
    ];
    private const ASSIGN_TYPES = [
        'DELIVERY' => 'Antar', 'PICKUP' => 'Jemput', 'DRIVER' => 'Driver',
        'TECHNICIAN' => 'Teknisi', 'OTHER' => 'Lainnya',
    ];
    private const CONDITIONS = [
        'GOOD' => 'Baik', 'MINOR_DAMAGE' => 'Lecet ringan', 'DAMAGED' => 'Rusak', 'MISSING' => 'Hilang / tidak lengkap',
    ];

    private $conn;
    private ?int $branchId = null;
    private array $transactionUploads = [];

    // ===================================================================
    // GET /backoffice/bookings/{id}
    // ===================================================================
    public function show(string $seg)
    {
        $this->boot();

        $bk = $this->loadBooking($seg);
        if (!$bk) {
            return redirect()->to(site_url('backoffice/bookings'))->with('error', 'Booking tidak ditemukan.');
        }

        $db     = $this->conn;
        $id     = (int) $bk['id'];
        $manage = admin_can('booking.manage');
        $operationsManage = admin_can('operations.manage') || $manage;
        $canFinanceView = admin_can('payment.view') || admin_can('payment.manage')
            || admin_can('payment.verify') || admin_can('payment.refund')
            || admin_can('deposit.view') || admin_can('deposit.manage')
            || admin_can('charge.view') || admin_can('charge.manage') || $manage;
        $canViewInvoice = admin_can('document.view') || admin_can('payment.view') || $manage;

        $customer = $db->table('customers')->where('id', $bk['customer_id'])->get()->getRowArray();
        $account  = $db->table('customer_accounts')->where('customer_id', $bk['customer_id'])->get()->getRowArray();
        $doc      = $db->table('customer_documents')->where('customer_id', $bk['customer_id'])
            ->orderBy('id', 'DESC')->get()->getRowArray();
        $branch   = $bk['branch_id']
            ? $db->table('branches')->where('id', $bk['branch_id'])->get()->getRowArray() : null;
        $createdBy = $bk['created_by_user_id']
            ? $db->table('users')->where('id', $bk['created_by_user_id'])->get()->getRow('name') : null;

        $items = $db->table('booking_items')->where('booking_id', $id)->orderBy('id')->get()->getResultArray();
        foreach ($items as &$item) {
            $item['enc'] = id_encode((int) $item['id']);
            if (empty($item['fulfillment_method'])) {
                $item['fulfillment_method'] = $bk['fulfillment_method'] ?? 'SELF_PICKUP';
            }
        }
        unset($item);

        $allocs = $db->table('booking_resource_allocations a')
            ->select('a.*, i.item_name_snapshot, r.resource_name, r.resource_code')
            ->join('booking_items i', 'i.id = a.booking_item_id')
            ->join('resources r', 'r.id = a.resource_id', 'left')
            ->where('i.booking_id', $id)->orderBy('a.id')->get()->getResultArray();
        $activeAlloc = 0;
        foreach ($allocs as $a) {
            if (!in_array($a['allocation_status'], ['CANCELLED', 'RELEASED'], true)) {
                $activeAlloc++;
            }
        }

        $payments = $db->table('payments p')
            ->select('p.*, u.name AS received_by')
            ->join('users u', 'u.id = p.received_by_user_id', 'left')
            ->where('p.booking_id', $id)->orderBy('p.id', 'DESC')->get()->getResultArray();
        foreach ($payments as &$p) {
            $p['enc'] = id_encode((int) $p['id']);
        }
        unset($p);

        $charges = $db->table('booking_charges c')
            ->select('c.*, i.item_name_snapshot AS booking_item_name')
            ->join('booking_items i', 'i.id = c.booking_item_id', 'left')
            ->where('c.booking_id', $id)->orderBy('c.id', 'DESC')->get()->getResultArray();
        foreach ($charges as &$c) {
            $c['enc'] = id_encode((int) $c['id']);
        }
        unset($c);

        // === Riwayat transaksi deposit — HANYA dari payments ===
        $depositPayments = $db->table('payments p')
            ->select('p.*, u.name AS received_by')
            ->join('users u', 'u.id = p.received_by_user_id', 'left')
            ->where('p.booking_id', $id)
            ->where('p.payment_type', 'DEPOSIT')
            ->orderBy('p.paid_at', 'ASC')->orderBy('p.id', 'ASC')
            ->get()->getResultArray();
        foreach ($depositPayments as &$dp) {
            $dp['enc'] = id_encode((int) $dp['id']);
        }
        unset($dp);

        $depIn  = 0.0;
        $depOut = 0.0;
        $depReceivedAt = null;
        $depRefundedAt = null;
    foreach ($depositPayments as $dp) {
    if (strtoupper((string) $dp['status']) !== 'PAID') {
        continue;
    }
    $when = $dp['paid_at'] ?: $dp['created_at'];
    if (strtoupper((string) $dp['direction']) === 'OUT') {
        $depOut += (float) $dp['amount'];
        $depRefundedAt = $when; // urut ASC, jadi yang terakhir = refund terbaru
    } else {
        $depIn += (float) $dp['amount'];
        if ($depReceivedAt === null) {
            $depReceivedAt = $when; // penerimaan pertama
        }
    }
}

        // Potongan deposit dihitung dari kerusakan yang sudah dibebankan
        $depWithheld = (float) ($db->table('damages')
            ->selectSum('charged_amount', 'total')
            ->where('booking_id', $id)
            ->whereIn('status', ['CHARGED', 'INVOICED', 'PAID'])
            ->get()->getRow('total') ?? 0);

        $depRequired = (float) $bk['deposit_total'];
        $depNet      = max(0.0, $depRequired - $depWithheld);
        $depRefunded = $depOut;
        $depPending  = max(0.0, $depNet - $depRefunded);
        $depRefundable = max(0.0, $depIn - $depRefunded - $depWithheld);

        if ($depRequired <= 0) {
            $depStatus = 'NONE';
        } elseif ($depPending <= 0.01) {
            $depStatus = 'REFUNDED';
        } elseif ($depRefunded > 0) {
            $depStatus = 'PARTIAL';
        } elseif ($depIn > 0) {
            $depStatus = 'HELD';
        } else {
            $depStatus = 'PENDING';
        }

        $depSummary = [
    'required'    => $depRequired,
    'held'        => $depIn,
    'withheld'    => $depWithheld,
    'refunded'    => $depRefunded,
    'pending'     => $depPending,
    'refundable'  => $depRefundable,
    'status'      => $depStatus,
    'received_at' => $depReceivedAt,
    'refunded_at' => $depRefundedAt,
];

        $deposit = null; // kompatibilitas view lama — tidak dipakai lagi

        $assignments = $db->table('assignments a')
            ->select('a.*, i.item_name_snapshot AS booking_item_name')
            ->join('booking_items i', 'i.id = a.booking_item_id', 'left')
            ->where('a.booking_id', $id)->orderBy('a.id', 'DESC')->get()->getResultArray();
        foreach ($assignments as &$s) {
            $s['enc'] = id_encode((int) $s['id']);
        }
        unset($s);

        $handovers = $db->table('handovers h')
            ->select('h.*, u.name AS handled_by')
            ->join('users u', 'u.id = h.handled_by_user_id', 'left')
            ->where('h.booking_id', $id)->orderBy('h.id')->get()->getResultArray();
        $hasPickup = $hasReturn = false;
        foreach ($handovers as &$h) {
            $hasPickup = $hasPickup || $h['handover_type'] === 'PICKUP';
            $hasReturn = $hasReturn || $h['handover_type'] === 'RETURN';
            $h['details'] = $db->table('handover_details d')
                ->select('d.*, i.item_name_snapshot, r.resource_name')
                ->join('booking_items i', 'i.id = d.booking_item_id')
                ->join('resources r', 'r.id = d.resource_id', 'left')
                ->where('d.handover_id', $h['id'])->orderBy('d.id')->get()->getResultArray();
        }
        unset($h);
        $handoverEvents = [];
        foreach ($handovers as $handover) {
            foreach ($handover['details'] as $detail) {
                $handoverEvents[] = [
                    'booking_item_id' => $detail['booking_item_id'],
                    'handover_type'   => $handover['handover_type'],
                ];
            }
        }
        $itemLifecycle = BookingItemLifecycle::summarize($items, $handoverEvents, (string) $bk['status']);

        $documents = $db->table('booking_documents')->where('booking_id', $id)->orderBy('id', 'DESC')->get()->getResultArray();
        $damages   = $db->table('damages')->where('booking_id', $id)->orderBy('id', 'DESC')->get()->getResultArray();

        $timeline = [[
            'at' => $bk['created_at'], 'title' => 'Booking dibuat',
            'sub' => 'Sumber ' . $bk['booking_source'], 'who' => $createdBy ?: 'Customer',
        ]];
        $hist = $db->table('booking_status_history s')
            ->select('s.*, u.name AS who')
            ->join('users u', 'u.id = s.changed_by_user_id', 'left')
            ->where('s.booking_id', $id)->get()->getResultArray();
        foreach ($hist as $r) {
            $timeline[] = [
                'at' => $r['changed_at'],
                'title' => ($r['old_status'] === $r['new_status'])
                    ? 'Perubahan booking (status tetap ' . $r['new_status'] . ')'
                    : 'Status ' . ($r['old_status'] ?: '-') . ' → ' . $r['new_status'],
                'sub' => (string) $r['note'], 'who' => $r['who'] ?: 'Sistem',
            ];
        }
        $logs = $db->table('activity_logs a')
            ->select('a.event_type, a.description, a.created_at, u.name AS who')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->where('a.entity_type', 'booking')->where('a.entity_id', $id)
            ->whereNotIn('a.event_type', ['BOOKING_CONFIRMED', 'BOOKING_CANCELLED'])
            ->get()->getResultArray();
        foreach ($logs as $r) {
            $timeline[] = [
                'at' => $r['created_at'], 'title' => (string) $r['description'],
                'sub' => '', 'who' => $r['who'] ?: 'Sistem',
            ];
        }
        usort($timeline, static fn ($a, $b) => strcmp($b['at'], $a['at']));

        $uq = $db->table('users u')
            ->select('u.id, u.name, r.name AS role_name')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.status', 'ACTIVE')->where('u.deleted_at', null);
        if (!empty($bk['branch_id'])) {
            $uq->groupStart()->where('u.branch_id', (int) $bk['branch_id'])->orWhere('u.branch_id', null)->groupEnd();
        }
        $users = $uq->orderBy('u.name')->get()->getResultArray();

        $resourceQuery = $db->table('resources')
            ->select('id, resource_name, resource_code, branch_id')
            ->whereIn('resource_type', ['PERSON', 'STAFF'])
            ->where('status', 'AVAILABLE')
            ->where('deleted_at', null);
        if (!empty($bk['branch_id'])) {
            $resourceQuery->groupStart()
                ->where('branch_id', (int) $bk['branch_id'])
                ->orWhere('branch_id', null)
                ->groupEnd();
        }
        $resources = $resourceQuery->orderBy('resource_name')->get()->getResultArray();

        $st   = $bk['status'];
        $open = !in_array($st, self::CLOSED, true);
        $can  = [
            'manage'  => $manage,
            'confirm' => ($manage || admin_can('booking.approve')) && $st === 'PENDING' && $activeAlloc > 0,
            'cancel'  => ($manage || admin_can('booking.cancel')) && in_array($st, ['PENDING', 'CONFIRMED'], true),
            'pay'     => ($manage || admin_can('payment.manage')) && $open && (float) $bk['balance_due'] > 0,
            'refund'  => $this->may('payment.refund') && $st !== 'EXPIRED' && (float) $bk['paid_total'] > 0,
            'verify'  => $this->may('payment.verify'),
            'charge'  => $this->may('charge.manage') && $open,
            'assign'  => $operationsManage && $open && $st !== 'COMPLETED',
            'pickup'  => $operationsManage && in_array($st, ['CONFIRMED', 'ONGOING'], true)
                && count(array_filter($itemLifecycle['items'], static fn ($state) => !$state['picked_up'])) > 0,
            'return'  => $operationsManage && $st === 'ONGOING'
                && count(array_filter($itemLifecycle['items'], static fn ($state) => $state['picked_up'] && !$state['returned'])) > 0,
        ];

        $paidRows = 0;
        foreach ($payments as $p) {
            if ($p['status'] === 'PAID') {
                $paidRows++;
            }
        }

        return view('backoffice/booking/show', [
            'title'           => $bk['invoice_no'],
            'nav'             => 'booking',
            'seg'             => $seg,
            'bk'              => $bk,
            'customer'        => $customer,
            'account'         => $account,
            'doc'             => $doc,
            'branch'          => $branch,
            'createdBy'       => $createdBy,
            'items'           => $items,
            'itemProgress'    => $itemLifecycle['items'],
            'allocs'          => $allocs,
            'activeAlloc'     => $activeAlloc,
            'payments'        => $payments,
            'legacyPaid'      => $paidRows === 0 && (float) $bk['paid_total'] > 0,
            'charges'         => $charges,
            'deposit'         => $deposit,
            'depositPayments' => $depositPayments,
            'depSummary'      => $depSummary,
            'assignments'     => $assignments,
            'handovers'       => $handovers,
            'documents'       => $documents,
            'damages'         => $damages,
            'timeline'        => $timeline,
            'users'           => $users,
            'resources'       => $resources,
            'can'             => $can,
            'canFinanceView'  => $canFinanceView,
            'canViewInvoice'  => $canViewInvoice,
            'payMethods'      => self::PAY_METHODS,
            'payTypes'        => self::PAY_TYPES,
            'chargeTypes'     => self::CHARGE_TYPES,
            'assignTypes'     => self::ASSIGN_TYPES,
            'conditions'      => self::CONDITIONS,
            'rescheduleUrl'   => ($this->may('booking.update') && in_array($st, ['PENDING', 'CONFIRMED'], true))
                ? site_url('backoffice/bookings/' . $seg . '/ubah') : null,
            'invoiceUrl'      => site_url('backoffice/bookings/' . $seg . '/invoice'),
        ]);
    }

    // ===================================================================
    // GET /backoffice/bookings/{id}/invoice
    // ===================================================================
    public function invoice(string $seg)
    {
        $this->boot();

        $bk = $this->loadBooking($seg);
        if (!$bk) {
            return redirect()->to(site_url('backoffice/bookings'))->with('error', 'Booking tidak ditemukan.');
        }

        $id = (int) $bk['id'];
        $db = $this->conn;

        return view('backoffice/booking/invoice', [
            'bk'       => $bk,
            'business' => function_exists('site_business') ? (array) site_business() : [],
            'branch'   => $bk['branch_id'] ? $db->table('branches')->where('id', $bk['branch_id'])->get()->getRowArray() : null,
            'items'    => $db->table('booking_items')->where('booking_id', $id)->where('status !=', 'CANCELLED')->orderBy('id')->get()->getResultArray(),
            'charges'  => $db->table('booking_charges c')
                ->select('c.*, i.item_name_snapshot AS booking_item_name')
                ->join('booking_items i', 'i.id = c.booking_item_id', 'left')
                ->where('c.booking_id', $id)->whereNotIn('c.status', BookingMoney::CHARGE_OFF)
                ->orderBy('c.id')->get()->getResultArray(),
        ]);
    }

    // ===================================================================
    // POST /backoffice/bookings/{id}/payment
    // ===================================================================
    public function payment(string $seg)
    {
        $this->boot();
        $id = $this->resolveId($seg);
        if (!$id) {
            return $this->gone();
        }

        $returnUrl = null;
        if ($this->request->getPost('return_to_payments') === '1') {
            $returnUrl = site_url('backoffice/payments');
        } elseif ($this->request->getPost('return_to_deposits') === '1') {
            $returnUrl = site_url('backoffice/deposits');
        } elseif ($this->request->getPost('return_to_payment_detail') === '1') {
            $detailSeg = (string) $this->request->getPost('payment_detail_segment');
            $returnUrl = $detailSeg !== '' ? site_url('backoffice/payments/' . rawurlencode($detailSeg)) : site_url('backoffice/payments');
        }

        return $this->tx($seg, 'payments', function () use ($id) {
            $bk = $this->lock($id);

            $dir    = $this->request->getPost('direction') === 'OUT' ? 'OUT' : 'IN';
            $amount = $this->num($this->request->getPost('amount'));
            $method = (string) $this->request->getPost('method');

            if ($amount === null || $amount <= 0 || $amount > 999999999999) {
                throw new \DomainException('Nominal pembayaran tidak valid.');
            }
            if (!isset(self::PAY_METHODS[$method])) {
                throw new \DomainException('Pilih metode pembayaran.');
            }

            if ($dir === 'OUT' && !$this->may('payment.refund')) {
                throw new \DomainException('Anda tidak punya izin membuat refund (payment.refund).');
            }
            if ($dir === 'IN' && !admin_can('payment.manage') && !admin_can('booking.manage')) {
                throw new \DomainException('Anda tidak punya izin mencatat pembayaran masuk.');
            }

            if ($dir === 'IN') {
                if (in_array($bk['status'], self::CLOSED, true)) {
                    throw new \DomainException('Booking sudah ' . $bk['status'] . ', tidak bisa menerima pembayaran.');
                }
                $type = (string) $this->request->getPost('payment_type');
                $type = isset(self::PAY_TYPES[$type]) ? $type : 'RENTAL';
                if ($amount > (float) $bk['balance_due'] + 0.009) {
                    throw new \DomainException('Nominal melebihi sisa tagihan (Rp ' . number_format((float) $bk['balance_due'], 0, ',', '.') . ').');
                }
                if ($type === 'DEPOSIT') {
                    $received = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
                        ->where('booking_id', $id)->where('payment_type', 'DEPOSIT')
                        ->where('direction', 'IN')->where('status', 'PAID')->get()->getRow('total') ?? 0);
                    $depositRemaining = max(0.0, (float) $bk['deposit_total'] - $received);
                    if ($amount > $depositRemaining + 0.009) {
                        throw new \DomainException('Nominal melebihi deposit yang masih harus diterima (Rp ' . number_format($depositRemaining, 0, ',', '.') . ').');
                    }
                }
            } else {
                if ($bk['status'] === 'EXPIRED') {
                    throw new \DomainException('Booking EXPIRED tidak bisa direfund.');
                }
                $rawType = (string) $this->request->getPost('payment_type');
                $type    = ($rawType === 'DEPOSIT') ? 'DEPOSIT' : 'REFUND';
                if ($type === 'DEPOSIT') {
                    if ((float) $bk['balance_due'] > 0.009) {
                        throw new \DomainException(
                            'Deposit belum bisa dikembalikan. Lunasi seluruh sisa tagihan, termasuk biaya tambahan, terlebih dahulu (Rp '
                            . number_format((float) $bk['balance_due'], 0, ',', '.') . ').'
                        );
                    }
                    $received = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
                        ->where('booking_id', $id)->where('payment_type', 'DEPOSIT')
                        ->where('direction', 'IN')->where('status', 'PAID')->get()->getRow('total') ?? 0);
                    $alreadyReturned = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
                        ->where('booking_id', $id)->where('payment_type', 'DEPOSIT')
                        ->where('direction', 'OUT')->where('status', 'PAID')->get()->getRow('total') ?? 0);
                    $withheld = (float) ($this->conn->table('damages')->selectSum('charged_amount', 'total')
                        ->where('booking_id', $id)->whereIn('status', ['CHARGED', 'INVOICED', 'PAID'])->get()->getRow('total') ?? 0);
                    $depositRemaining = max(0.0, $received - $alreadyReturned - $withheld);
                    if ($amount > $depositRemaining + 0.009) {
                        throw new \DomainException('Refund melebihi saldo deposit yang tersedia (Rp ' . number_format($depositRemaining, 0, ',', '.') . ').');
                    }
                } else {
                    $received = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
                        ->where('booking_id', $id)->where('direction', 'IN')->where('status', 'PAID')
                        ->whereNotIn('payment_type', ['DEPOSIT'])->get()->getRow('total') ?? 0);
                    $alreadyReturned = (float) ($this->conn->table('payments')->selectSum('amount', 'total')
                        ->where('booking_id', $id)->where('direction', 'OUT')->where('status', 'PAID')
                        ->whereNotIn('payment_type', ['DEPOSIT'])->get()->getRow('total') ?? 0);
                    $refundRemaining = max(0.0, $received - $alreadyReturned);
                    if ($amount > $refundRemaining + 0.009) {
                        throw new \DomainException('Refund melebihi saldo pembayaran yang dapat dikembalikan (Rp ' . number_format($refundRemaining, 0, ',', '.') . ').');
                    }
                }
            }

            $this->money()->ensureLegacy($bk);

            $paidAt = $this->parseDt($this->request->getPost('paid_at')) ?? date('Y-m-d H:i:s');
            $this->conn->table('payments')->insert([
                'booking_id'          => $id,
                'payment_no'          => $this->paymentNo(),
                'payment_type'        => $type,
                'direction'           => $dir,
                'method'              => $method,
                'provider'            => null,
                'reference_no'        => $this->str('reference_no', 120),
                'amount'              => $amount,
                'status'              => 'PAID',
                'paid_at'             => $paidAt,
                'received_by_user_id' => $this->uid(),
                'notes'               => $this->str('notes', 255),
            ]);

            // Tidak ada syncSecurityDeposit — deposit dihitung dari payments

            if ($dir === 'IN' && $bk['status'] === 'PENDING') {
                $this->conn->table('bookings')->where('id', $id)->update(['expires_at' => null]);
            }

            $this->money()->recalc($id);
            $label = $dir === 'IN' ? 'Pembayaran' : 'Refund';
            $this->logActivity('BOOKING_PAYMENT', $id, $dir === 'IN' ? 'payment_in' : 'payment_out',
                "{$label} Rp " . number_format($amount, 0, ',', '.') . " ({$method}) untuk {$bk['invoice_no']}"
                . ($type === 'DEPOSIT' ? ' — Deposit' : ''));

            return "{$label} Rp " . number_format($amount, 0, ',', '.') . ' dicatat.';
        }, $returnUrl);
    }

    // POST /backoffice/bookings/{id}/payment/{pid}/verify
    public function verifyPayment(string $seg, string $pseg)
    {
        return $this->decidePayment($seg, $pseg, true);
    }

    // POST /backoffice/bookings/{id}/payment/{pid}/reject
    public function rejectPayment(string $seg, string $pseg)
    {
        return $this->decidePayment($seg, $pseg, false);
    }

    private function decidePayment(string $seg, string $pseg, bool $approve)
    {
        $this->boot();
        $id  = $this->resolveId($seg);
        $pid = id_decode($pseg);
        if (!$id || !$pid) {
            return $this->gone();
        }

        $returnUrl = $this->request->getPost('return_to_payment_detail') === '1'
            ? site_url('backoffice/payments/' . $pseg)
            : ($this->request->getPost('return_to_payments') === '1' ? site_url('backoffice/payments') : null);

        return $this->tx($seg, 'payments', function () use ($id, $pid, $approve) {
            $bk = $this->lock($id);

            if (!$this->may('payment.verify')) {
                throw new \DomainException('Anda tidak punya izin memverifikasi pembayaran (payment.verify).');
            }

            if ($approve && $bk['payment_status'] === 'PAID') {
                throw new \DomainException('Booking sudah lunas. Pembayaran pending lainnya tidak dapat diverifikasi.');
            }

            $pay = $this->conn->table('payments')->where('id', (int) $pid)->where('booking_id', $id)
                ->where('status', 'PENDING')->get()->getRowArray();
            if (!$pay) {
                throw new \DomainException('Pembayaran tidak ditemukan atau sudah diproses.');
            }

            if ($approve) {
                $this->money()->ensureLegacy($bk);
                $paidAt = $pay['paid_at'] ?: date('Y-m-d H:i:s');
                $this->conn->table('payments')->where('id', $pay['id'])->update([
                    'status'              => 'PAID',
                    'paid_at'             => $paidAt,
                    'received_by_user_id' => $this->uid(),
                ]);
                $this->money()->recalc($id);
                $this->logActivity('BOOKING_PAYMENT', $id, 'payment_verify', "Verifikasi pembayaran {$pay['payment_no']} ({$bk['invoice_no']})");
                return "Pembayaran {$pay['payment_no']} diverifikasi.";
            }

            $this->conn->table('payments')->where('id', $pay['id'])->update(['status' => 'FAILED']);
            $this->logActivity('BOOKING_PAYMENT', $id, 'payment_reject', "Tolak pembayaran {$pay['payment_no']} ({$bk['invoice_no']})");
            return "Pembayaran {$pay['payment_no']} ditolak.";
        }, $returnUrl);
    }

    // ===================================================================
    // POST /backoffice/bookings/{id}/charge
    // ===================================================================
    public function charge(string $seg)
    {
        $this->boot();
        if (!$this->may('charge.manage')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mengelola biaya booking.');
        }
        $id = $this->resolveId($seg);
        if (!$id) {
            return $this->gone();
        }

        $returnUrl = $this->request->getPost('return_to_charges') === '1' ? site_url('backoffice/charges') : null;
        return $this->tx($seg, 'charges', function () use ($id) {
            $bk = $this->lock($id);

            if (in_array($bk['status'], self::CLOSED, true)) {
                throw new \DomainException('Booking sudah ' . $bk['status'] . ', tidak bisa menambah biaya.');
            }

            $type = (string) $this->request->getPost('charge_type');
            $desc = $this->str('description', 255);
            $qty  = $this->num($this->request->getPost('quantity'));
            $unit = $this->num($this->request->getPost('unit_price'));
            $itemSeg = (string) $this->request->getPost('booking_item_id');
            $itemId = $itemSeg !== '' ? id_decode($itemSeg) : null;

            if (!isset(self::CHARGE_TYPES[$type])) {
                throw new \DomainException('Pilih jenis biaya.');
            }
            if (!$itemId) {
                throw new \DomainException('Pilih item booking yang dikenai biaya.');
            }
            if ($desc === null) {
                throw new \DomainException('Keterangan biaya wajib diisi.');
            }
            if ($qty === null || $qty <= 0 || $qty > 100000 || $unit === null || $unit <= 0 || $unit > 999999999999) {
                throw new \DomainException('Jumlah dan harga satuan harus lebih dari 0.');
            }
            $item = $this->conn->table('booking_items')->where('id', (int) $itemId)
                ->where('booking_id', $id)->where('status !=', 'CANCELLED')->get()->getRowArray();
            if (!$item) {
                throw new \DomainException('Item booking tidak valid atau sudah dibatalkan.');
            }

            $amount = round($qty * $unit, 2);

            $this->conn->table('booking_charges')->insert([
                'booking_id'         => $id,
                'booking_item_id'    => (int) $itemId,
                'charge_type'        => $type,
                'description'        => $desc,
                'quantity'           => $qty,
                'unit_price'         => $unit,
                'amount'             => $amount,
                'status'             => 'PENDING',
                'created_by_user_id' => $this->uid(),
            ]);

            $this->money()->recalc($id);
            $this->logActivity('BOOKING_CHARGE', $id, 'charge_add',
                "Tambah biaya {$type} Rp " . number_format($amount, 0, ',', '.') . " pada {$bk['invoice_no']}: {$desc}");

            return 'Biaya Rp ' . number_format($amount, 0, ',', '.') . ' ditambahkan.';
        }, $returnUrl);
    }

    // POST /backoffice/bookings/{id}/charge/{cid}/void
    public function voidCharge(string $seg, string $cseg)
    {
        $this->boot();
        if (!$this->may('charge.manage')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk mengelola biaya booking.');
        }
        $id  = $this->resolveId($seg);
        $cid = id_decode($cseg);
        if (!$id || !$cid) {
            return $this->gone();
        }

        $returnUrl = $this->request->getPost('return_to_charges') === '1' ? site_url('backoffice/charges') : null;
        return $this->tx($seg, 'charges', function () use ($id, $cid) {
            $bk = $this->lock($id);

            $ch = $this->conn->table('booking_charges')->where('id', (int) $cid)->where('booking_id', $id)
                ->whereNotIn('status', BookingMoney::CHARGE_OFF)->get()->getRowArray();
            if (!$ch) {
                throw new \DomainException('Biaya tidak ditemukan atau sudah dibatalkan.');
            }

            $this->conn->table('booking_charges')->where('id', $ch['id'])->update(['status' => 'WAIVED']);
            if (preg_match('/^\[DAMAGE:(\d+)\]\s*/', (string) $ch['description'], $match)) {
                $this->conn->table('damages')->where('id', (int) $match[1])
                    ->where('booking_id', $id)->where('status', 'INVOICED')
                    ->update(['status' => 'RESOLVED', 'charged_amount' => 0, 'resolved_at' => date('Y-m-d H:i:s')]);
            }
            $this->money()->recalc($id);
            $this->logActivity('BOOKING_CHARGE', $id, 'charge_void',
                "Batalkan biaya Rp " . number_format((float) $ch['amount'], 0, ',', '.') . " pada {$bk['invoice_no']}: {$ch['description']}");

            return 'Biaya dibatalkan.';
        }, $returnUrl);
    }

    // ===================================================================
    // POST /backoffice/bookings/{id}/assign
    // ===================================================================
    public function assign(string $seg)
    {
        $this->boot();
        $id = $this->resolveId($seg);
        if (!$id) {
            return $this->gone();
        }

        return $this->tx($seg, 'assignment', function () use ($id) {
            $bk = $this->lock($id);

            if (in_array($bk['status'], ['CANCELLED', 'EXPIRED', 'COMPLETED'], true)) {
                throw new \DomainException('Booking sudah ' . $bk['status'] . ', tidak bisa menugaskan.');
            }

            $type   = (string) $this->request->getPost('assignment_type');
            $userId = (int) $this->request->getPost('user_id');
            $resourceId = (int) $this->request->getPost('resource_id');
            $itemId = id_decode((string) $this->request->getPost('booking_item_id'));
            $item = $itemId
                ? $this->conn->table('booking_items')->where('id', (int) $itemId)
                    ->where('booking_id', $id)->where('status !=', 'CANCELLED')->get()->getRowArray()
                : null;
            if (!$item) {
                throw new \DomainException('Pilih item aktif dari booking ini untuk ditugaskan.');
            }
            $start  = $this->parseDt($this->request->getPost('start_at')) ?? $this->storedDt($item['start_at'] ?? null);
            $end    = $this->parseDt($this->request->getPost('end_at')) ?? $this->storedDt($item['end_at'] ?? null);

            if (!isset(self::ASSIGN_TYPES[$type])) {
                throw new \DomainException('Pilih jenis tugas.');
            }
            if (($userId > 0) === ($resourceId > 0)) {
                throw new \DomainException('Pilih tepat satu petugas atau resource person.');
            }
            if (!$start || !$end || $end <= $start) {
                throw new \DomainException('Rentang waktu tugas harus valid dan selesai setelah mulai.');
            }

            $assignee = null;
            $assigneeField = '';
            $assigneeId = 0;
            if ($userId > 0) {
                $uq = $this->conn->table('users')->select('id, name')->where('id', $userId)
                    ->where('status', 'ACTIVE')->where('deleted_at', null);
                if (!empty($bk['branch_id'])) {
                    $uq->groupStart()->where('branch_id', (int) $bk['branch_id'])->orWhere('branch_id', null)->groupEnd();
                }
                $assignee = $uq->get()->getRowArray();
                $assigneeField = 'user_id';
                $assigneeId = $userId;
            } else {
                $rq = $this->conn->table('resources')->select('id, resource_name, resource_code')
                    ->where('id', $resourceId)->whereIn('resource_type', ['PERSON', 'STAFF'])
                    ->where('status', 'AVAILABLE')->where('deleted_at', null);
                if (!empty($bk['branch_id'])) {
                    $rq->groupStart()->where('branch_id', (int) $bk['branch_id'])->orWhere('branch_id', null)->groupEnd();
                }
                $resource = $rq->get()->getRowArray();
                if ($resource) {
                    $assignee = ['id' => $resource['id'], 'name' => trim($resource['resource_name'] . ' ' . $resource['resource_code'])];
                }
                $assigneeField = 'resource_id';
                $assigneeId = $resourceId;
            }
            if (!$assignee) {
                throw new \DomainException('Petugas tidak ditemukan, tidak aktif, atau bukan resource person cabang ini.');
            }

            $conflict = $this->conn->table('assignments')
                ->where($assigneeField, $assigneeId)
                ->whereIn('status', ['PLANNED', 'IN_PROGRESS'])
                ->groupStart()->where('start_at <', $end)->orWhere('start_at', null)->groupEnd()
                ->groupStart()->where('end_at >', $start)->orWhere('end_at', null)->groupEnd()
                ->countAllResults();
            if ($conflict > 0) {
                throw new \DomainException('Petugas/resource sudah memiliki tugas yang bentrok pada rentang waktu ini.');
            }

            $this->conn->table('assignments')->insert([
                'booking_id'             => $id,
                'booking_item_id'        => (int) $itemId,
                'assignment_type'        => $type,
                'user_id'                => $userId > 0 ? (int) $assignee['id'] : null,
                'resource_id'            => $resourceId > 0 ? (int) $assignee['id'] : null,
                'assignee_name_snapshot' => $assignee['name'],
                'start_at'               => $start,
                'end_at'                 => $end,
                'status'                 => 'PLANNED',
                'notes'                  => $this->str('notes', 1000),
                'assigned_by_user_id'    => $this->uid(),
            ]);

            $this->logActivity('BOOKING_ASSIGN', $id, 'assign', "Tugaskan {$assignee['name']} ({$type}) pada {$bk['invoice_no']}");

            return "{$assignee['name']} ditugaskan.";
        });
    }

    // POST /backoffice/bookings/{id}/assign/{aid}/cancel
    public function cancelAssign(string $seg, string $aseg)
    {
        $this->boot();
        $id  = $this->resolveId($seg);
        $aid = id_decode($aseg);
        if (!$id || !$aid) {
            return $this->gone();
        }

        return $this->tx($seg, 'assignment', function () use ($id, $aid) {
            $bk = $this->lock($id);

            $this->conn->table('assignments')->where('id', (int) $aid)->where('booking_id', $id)
                ->whereIn('status', ['PLANNED', 'IN_PROGRESS'])->update(['status' => 'CANCELLED']);

            if ($this->conn->affectedRows() === 0) {
                throw new \DomainException('Penugasan tidak ditemukan atau sudah selesai.');
            }

            $this->logActivity('BOOKING_ASSIGN', $id, 'assign_cancel', "Batalkan penugasan pada {$bk['invoice_no']}");

            return 'Penugasan dibatalkan.';
        });
    }

    // ===================================================================
    // POST /backoffice/bookings/{id}/handover
    // ===================================================================
    public function handover(string $seg)
    {
        $this->boot();
        $id = $this->resolveId($seg);
        if (!$id) {
            return $this->gone();
        }

        $itemSeg = (string) $this->request->getPost('booking_item_id');
        $returnUrl = $this->request->getPost('return_to_handover_form') === '1'
            ? site_url('backoffice/handovers/' . $seg . '?item=' . rawurlencode($itemSeg))
            : null;

        $this->transactionUploads = [];
        return $this->tx($seg, 'handover', function () use ($id, $itemSeg) {
            $bk = $this->lock($id);

            $type = (string) $this->request->getPost('handover_type');
            if (!in_array($type, ['PICKUP', 'RETURN'], true)) {
                throw new \DomainException('Jenis handover tidak valid.');
            }

            $itemId = id_decode($itemSeg);
            $item = $itemId
                ? $this->conn->table('booking_items')->where('id', (int) $itemId)
                    ->where('booking_id', $id)->where('status !=', 'CANCELLED')->get()->getRowArray()
                : null;
            if (!$item) {
                throw new \DomainException('Pilih item aktif dari booking ini untuk serah terima.');
            }

            $items = $this->conn->table('booking_items')->where('booking_id', $id)
                ->where('status !=', 'CANCELLED')->orderBy('id')->get()->getResultArray();
            $events = $this->conn->table('handover_details d')
                ->select('d.booking_item_id, h.handover_type')
                ->join('handovers h', 'h.id = d.handover_id')
                ->where('h.booking_id', $id)->get()->getResultArray();
            $lifecycle = BookingItemLifecycle::summarize($items, $events, (string) $bk['status']);
            $itemState = $lifecycle['items'][(int) $itemId] ?? null;
            if (!$itemState) {
                throw new \DomainException('Status serah-terima item tidak dapat ditentukan.');
            }

            if (!BookingItemLifecycle::allows($itemState, (string) $bk['status'], $type)) {
                throw new \DomainException($type === 'PICKUP'
                    ? 'Pickup item ini belum dapat dicatat atau sudah pernah dilakukan.'
                    : 'Return hanya dapat dicatat untuk item yang sudah di-pickup dan belum dikembalikan.');
            }

            $resourceId = $this->conn->table('booking_resource_allocations')
                ->select('resource_id')->where('booking_item_id', (int) $itemId)
                ->whereNotIn('allocation_status', ['CANCELLED', 'RELEASED'])
                ->orderBy('id')->get()->getRow('resource_id');

            $actual = $this->parseDt($this->request->getPost('actual_at')) ?? date('Y-m-d H:i:s');
            $signaturePath = $this->storeHandoverUpload($this->request->getFile('signature'), (string) $id);

            $this->conn->table('handovers')->insert([
                'booking_id'             => $id,
                'handover_type'          => $type,
                'scheduled_at'           => null,
                'actual_at'              => $actual,
                'handled_by_user_id'     => $this->uid(),
                'customer_receiver_name' => $this->str('receiver_name', 150),
                'location'               => $this->str('location', 255),
                'signature_path'         => $signaturePath,
                'notes'                  => $this->str('notes', 2000),
            ]);
            $hid = (int) $this->conn->insertID();

            $rows = (array) $this->request->getPost('items');
            $in = (array) ($rows[$itemId] ?? []);
            $cond = (string) ($in['condition'] ?? 'GOOD');
            $cond = isset(self::CONDITIONS[$cond]) ? $cond : 'GOOD';
            $note = isset($in['notes']) ? mb_substr(trim((string) $in['notes']), 0, 1000) : '';
            $meter = $this->num($in['meter'] ?? null);
            $photoPath = $this->storeHandoverUpload(
                $this->request->getFile('handover_photos.' . (int) $itemId),
                (string) $id
            );

            $this->conn->table('handover_details')->insert([
                'handover_id'      => $hid,
                'booking_item_id'  => (int) $itemId,
                'resource_id'      => $resourceId ? (int) $resourceId : null,
                'quantity'         => $item['quantity'],
                'condition_status' => $cond,
                'condition_notes'  => $note !== '' ? $note : null,
                'meter_value'      => $meter,
                'accessory_notes'  => isset($in['accessory']) && trim((string) $in['accessory']) !== ''
                    ? mb_substr(trim((string) $in['accessory']), 0, 1000) : null,
                'photo_path'       => $photoPath,
            ]);
            $detailId = (int) $this->conn->insertID();
            $badCount = 0;

            if ($type === 'RETURN' && $cond !== 'GOOD') {
                $badCount = 1;
                $this->conn->table('damages')->insert([
                    'booking_id'         => $id,
                    'handover_detail_id' => $detailId,
                    'resource_id'        => $resourceId ? (int) $resourceId : null,
                    'damage_type'        => $cond,
                    'description'        => $note !== '' ? $note : (self::CONDITIONS[$cond] . ' — ' . $item['item_name_snapshot']),
                    'estimated_cost'     => 0,
                    'charged_amount'     => 0,
                    'status'             => 'REPORTED',
                    'created_by_user_id' => $this->uid(),
                ]);
            }

            $events[] = ['booking_item_id' => (int) $itemId, 'handover_type' => $type];
            $updatedLifecycle = BookingItemLifecycle::summarize($items, $events, (string) $bk['status']);
            $new = $updatedLifecycle['status'];
            if ($new !== $bk['status']) {
                $this->conn->table('bookings')->where('id', $id)->where('status', $bk['status'])->update(['status' => $new]);
                if ($this->conn->affectedRows() === 0) {
                    throw new \DomainException('Status booking berubah saat diproses. Muat ulang halaman.');
                }

                $this->history(
                    $id,
                    (string) $bk['status'],
                    $new,
                    "{$type} item {$item['item_name_snapshot']} (serah-terima per item)"
                );
            }

            $this->logActivity(
                'BOOKING_HANDOVER',
                $id,
                'handover',
                "Handover {$type} item {$item['item_name_snapshot']} pada {$bk['invoice_no']}" . ($badCount ? ' (item bermasalah)' : '')
            );

            $message = ($type === 'PICKUP' ? 'Pickup' : 'Return') . " item {$item['item_name_snapshot']} berhasil dicatat.";
            $message .= $new !== $bk['status']
                ? " Status booking berubah menjadi {$new}."
                : " Status booking tetap {$new} karena item lain masih berjalan.";
            if ($badCount) {
                $message .= ' Laporan kerusakan dibuat; tambahkan biaya pada item ini di tab Biaya jika perlu.';
            }
            return $message;
        }, $returnUrl);
    }

    // ===================================================================
    // POST /backoffice/bookings/{id}/note
    // ===================================================================
    public function note(string $seg)
    {
        $this->boot();
        $id = $this->resolveId($seg);
        if (!$id) {
            return $this->gone();
        }

        return $this->tx($seg, 'items', function () use ($id) {
            $bk   = $this->lock($id);
            $text = $this->str('note', 1000);
            if ($text === null) {
                throw new \DomainException('Catatan tidak boleh kosong.');
            }

            $line = '[' . date('d/m/Y H:i') . ' · ' . (string) session()->get('admin_name') . '] ' . $text;
            $new  = trim(((string) $bk['internal_notes']) . "\n" . $line);

            $this->conn->table('bookings')->where('id', $id)->update(['internal_notes' => $new]);
            $this->logActivity('BOOKING_NOTE', $id, 'note', "Catatan internal pada {$bk['invoice_no']}");

            return 'Catatan disimpan.';
        });
    }

    // ===================================================================
    // Helper
    // ===================================================================

    private function boot(): void
    {
        helper('backoffice');

        if (!function_exists('id_encode') || !function_exists('id_decode')) {
            throw new \RuntimeException('Helper id_encode/id_decode belum dimuat di BookingDetailController::boot().');
        }

        $this->conn     = db_connect();
        $this->branchId = session()->get('admin_branch_id') ? (int) session()->get('admin_branch_id') : null;
    }

    private function may(string $code): bool
    {
        return admin_can($code) || admin_can('booking.manage');
    }

    private function money(): BookingMoney
    {
        return new BookingMoney($this->conn);
    }

    private function loadBooking(string $seg): ?array
    {
        $id = id_decode($seg);
        if (!$id) {
            return null;
        }

        $q = $this->conn->table('bookings')->where('id', (int) $id);
        if ($this->branchId) {
            $q->where('branch_id', $this->branchId);
        }

        return $q->get()->getRowArray() ?: null;
    }

    private function resolveId(string $seg): ?int
    {
        $bk = $this->loadBooking($seg);
        return $bk ? (int) $bk['id'] : null;
    }

    private function lock(int $id): array
    {
        $row = $this->conn->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$id])->getRowArray();
        if (!$row) {
            throw new \DomainException('Booking tidak ditemukan.');
        }
        return $row;
    }

    private function tx(string $seg, string $tab, callable $fn, ?string $returnUrl = null)
    {
        $this->conn->transBegin();
        try {
            $msg = $fn();
            $this->conn->transCommit();
            $this->transactionUploads = [];
            return $this->done($seg, $tab, 'success', (string) $msg, $returnUrl);
        } catch (\DomainException $e) {
            $this->conn->transRollback();
            $this->cleanupTransactionUploads();
            return $this->done($seg, $tab, 'error', $e->getMessage(), $returnUrl);
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            $this->cleanupTransactionUploads();
            log_message('error', 'BookingDetail gagal: ' . $e->getMessage());
            return $this->done($seg, $tab, 'error', 'Terjadi kesalahan saat menyimpan. Coba lagi.', $returnUrl);
        }
    }

    private function cleanupTransactionUploads(): void
    {
        foreach ($this->transactionUploads as $path) {
            if (is_file($path) && !unlink($path)) {
                log_message('error', 'Gagal membersihkan upload transaksi: ' . $path);
            }
        }
        $this->transactionUploads = [];
    }

    private function storeHandoverUpload(?\CodeIgniter\HTTP\Files\UploadedFile $file, string $directory): ?string
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$file->isValid() || $file->hasMoved() || $file->getSize() > 4 * 1024 * 1024) {
            throw new \DomainException('File foto/tanda tangan tidak valid atau melebihi 4 MB.');
        }
        $mime = $file->getMimeType();
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new \DomainException('Foto dan tanda tangan harus berupa JPG, PNG, atau WebP.');
        }

        $target = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'handovers' . DIRECTORY_SEPARATOR . $directory;
        if (!is_dir($target) && !mkdir($target, 0750, true) && !is_dir($target)) {
            throw new \RuntimeException('Direktori upload serah terima tidak dapat dibuat.');
        }
        $name = $file->getRandomName();
        $file->move($target, $name);
        $absolutePath = $target . DIRECTORY_SEPARATOR . $name;
        $this->transactionUploads[] = $absolutePath;
        return 'uploads/handovers/' . $directory . '/' . $name;
    }

    private function done(string $seg, string $tab, string $type, string $msg, ?string $returnUrl = null)
    {
        $url = $returnUrl ?? (site_url('backoffice/bookings/' . $seg) . '?tab=' . $tab);
        return redirect()->to($url)->with($type, $msg);
    }

    private function gone()
    {
        return redirect()->to(site_url('backoffice/bookings'))->with('error', 'Booking tidak ditemukan.');
    }

    private function uid(): int
    {
        return (int) session()->get('admin_id');
    }

    private function str(string $field, int $max): ?string
    {
        $v = $this->request->getPost($field);
        $v = is_string($v) ? trim($v) : '';
        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private function num($v): ?float
    {
        if (!is_string($v) && !is_int($v) && !is_float($v)) {
            return null;
        }
        $v = trim((string) $v);
        return is_numeric($v) ? (float) $v : null;
    }

    private function parseDt($v): ?string
    {
        if (!is_string($v) || $v === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d\TH:i', $v);
        return ($d && $d->format('Y-m-d\TH:i') === $v) ? $d->format('Y-m-d H:i:00') : null;
    }

    private function storedDt($value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $time = strtotime($value);
        return $time === false ? null : date('Y-m-d H:i:00', $time);
    }

    private function paymentNo(): string
    {
        return 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    private function history(int $bookingId, ?string $old, string $new, string $note): void
    {
        $this->conn->table('booking_status_history')->insert([
            'booking_id'         => $bookingId,
            'old_status'         => $old,
            'new_status'         => $new,
            'changed_by_user_id' => $this->uid(),
            'note'               => mb_substr($note, 0, 255),
        ]);
    }

    private function logActivity(string $event, int $bookingId, string $action, string $desc): void
    {
        $this->conn->table('activity_logs')->insert([
            'user_id'     => $this->uid(),
            'event_type'  => $event,
            'module'      => 'booking',
            'entity_type' => 'booking',
            'entity_id'   => $bookingId,
            'action'      => $action,
            'description' => mb_substr($desc, 0, 1000),
            'ip_address'  => $this->request->getIPAddress(),
            'user_agent'  => mb_substr((string) $this->request->getUserAgent(), 0, 500),
        ]);
    }
}