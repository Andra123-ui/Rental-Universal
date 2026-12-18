<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use App\Libraries\WhatsappNotifier;

/**
 * COM-01 — Log notifikasi transaksi (WhatsApp / email / SMS / sistem).
 * OTP tidak pernah dicatat di sini; pesan bertemplate OTP/login/verifikasi
 * disembunyikan dari preview dan tidak bisa di-retry.
 */
class NotificationController extends BaseController
{
    private const PER_PAGE = 25;

    private const CHANNELS = ['WHATSAPP', 'EMAIL', 'SMS', 'SYSTEM'];
    private const STATUSES = ['QUEUED', 'SENT', 'FAILED'];

    private $conn;
    private ?int $branchId = null;

    // ===================================================================
    // GET /backoffice/notifications
    // ===================================================================
    public function index()
    {
        $this->boot();

        $f = $this->filters();

        $total = $this->base($f, true)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $this->base($f, true)
            ->select('n.*, b.invoice_no, c.name AS customer_name')
            ->orderBy('n.created_at', 'DESC')->orderBy('n.id', 'DESC')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)
            ->get()->getResultArray();

        $canRetry = admin_can('notification.retry');
        foreach ($rows as &$r) {
            $sensitive         = $this->isSensitive($r['template_code']);
            $r['enc']          = id_encode((int) $r['id']);
            $r['sensitive']    = $sensitive;
            $r['preview']      = $sensitive ? null : mb_substr((string) $r['message'], 0, 1500);
            $r['can_retry']    = $canRetry && !$sensitive && $r['status'] === 'FAILED' && $r['channel'] === 'WHATSAPP';
            $r['booking_url']  = $r['booking_id'] ? site_url('backoffice/bookings/' . id_encode((int) $r['booking_id'])) : null;
            $r['customer_url'] = ($r['customer_id'] && (admin_can('customer.view') || admin_can('customer.manage') || admin_can('booking.view')))
                ? site_url('backoffice/customers/' . id_encode((int) $r['customer_id'])) : null;
        }
        unset($r);

        // Hitungan per status mengikuti filter lain (kecuali filter status itu sendiri)
        $counts = array_fill_keys(self::STATUSES, 0);
        $cq = $this->base($f, false)->select('n.status, COUNT(*) AS total', false)->groupBy('n.status')->get()->getResultArray();
        foreach ($cq as $c) {
            $counts[$c['status']] = (int) $c['total'];
        }

        $channels = array_values(array_unique(array_merge(
            self::CHANNELS,
            array_column($this->conn->table('notifications')->select('channel')->distinct()->get()->getResultArray(), 'channel')
        )));

        $get = $this->request->getGet();
        unset($get['page']);

        return view('backoffice/notifications/index', [
            'title'    => 'Notifikasi',
            'nav'      => 'notifikasi',
            'rows'     => $rows,
            'f'        => $f,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'counts'   => $counts,
            'channels' => $channels,
            'statuses' => self::STATUSES,
            'canRetry' => $canRetry,
            'pageUrl'  => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // ===================================================================
    // POST /backoffice/notifications/retry/{id}
    // ===================================================================
    public function retry(string $seg)
    {
        $this->boot();

        $id = id_decode($seg);
        if (!$id) {
            return $this->back('error', 'Notifikasi tidak ditemukan.');
        }

        $row = $this->base($this->emptyFilters(), true)
            ->select('n.*')->where('n.id', (int) $id)->get()->getRowArray();
        if (!$row) {
            return $this->back('error', 'Notifikasi tidak ditemukan.');
        }
        if ($this->isSensitive($row['template_code'])) {
            return $this->back('error', 'Pesan OTP / verifikasi tidak boleh dikirim ulang dari sini.');
        }
        if ($row['channel'] !== 'WHATSAPP') {
            return $this->back('error', 'Kirim ulang baru tersedia untuk channel WhatsApp.');
        }
        if ($row['status'] !== 'FAILED') {
            return $this->back('error', 'Hanya notifikasi berstatus FAILED yang bisa dikirim ulang.');
        }

        // Kunci atomik: hanya satu request yang berhasil memindahkan FAILED -> QUEUED
        $this->conn->table('notifications')->where('id', (int) $id)->where('status', 'FAILED')
            ->update(['status' => 'QUEUED', 'error_message' => null]);
        if ($this->conn->affectedRows() === 0) {
            return $this->back('error', 'Notifikasi sudah diproses oleh permintaan lain.');
        }

        $r = (new WhatsappNotifier())->send((string) $row['recipient'], (string) $row['message']);

        $this->conn->table('notifications')->where('id', (int) $id)->update($r['ok']
            ? ['status' => 'SENT', 'sent_at' => date('Y-m-d H:i:s'), 'error_message' => null]
            : ['status' => 'FAILED', 'error_message' => $r['error']]);

        $this->conn->table('activity_logs')->insert([
            'user_id'     => (int) session()->get('admin_id'),
            'event_type'  => 'NOTIFICATION_RETRY',
            'module'      => 'notification',
            'entity_type' => 'notification',
            'entity_id'   => (int) $id,
            'action'      => 'retry',
            'description' => 'Kirim ulang notifikasi #' . (int) $id . ' (' . ($row['template_code'] ?: 'tanpa template') . ') — ' . ($r['ok'] ? 'berhasil' : 'gagal'),
            'ip_address'  => $this->request->getIPAddress(),
            'user_agent'  => mb_substr((string) $this->request->getUserAgent(), 0, 500),
        ]);

        return $r['ok']
            ? $this->back('success', 'Notifikasi berhasil dikirim ulang.')
            : $this->back('error', 'Kirim ulang gagal: ' . $r['error']);
    }

    // ===================================================================
    // POST /backoffice/notifications/send
    // ===================================================================
    public function send()
    {
        $this->boot();

        $recipient = trim((string) $this->request->getPost('recipient'));
        $template  = strtoupper(trim((string) $this->request->getPost('template_code')));
        $message   = trim((string) $this->request->getPost('message'));

        if ($recipient === '' || strlen(preg_replace('/\D+/', '', $recipient)) < 8) {
            return $this->back('error', 'Nomor WhatsApp tujuan tidak valid.');
        }
        if ($message === '') {
            return $this->back('error', 'Isi pesan wajib diisi.');
        }
        if ($template === '' || !preg_match('/^[A-Z0-9_]{2,40}$/', $template)) {
            $template = 'MANUAL_TEST';
        }
        if ($this->isSensitive($template)) {
            $template = 'MANUAL_ADMIN';
        }

        $r = (new WhatsappNotifier())->sendAndLog(null, null, $template, $recipient, $message);

        $this->conn->table('activity_logs')->insert([
            'user_id'     => (int) session()->get('admin_id'),
            'event_type'  => 'NOTIFICATION_SEND',
            'module'      => 'notification',
            'entity_type' => 'notification',
            'entity_id'   => (int) ($r['id'] ?? 0),
            'action'      => 'send',
            'description' => 'Kirim notifikasi WA ke ' . $recipient . ' (' . $template . ') — ' . ($r['ok'] ? 'berhasil' : 'gagal'),
            'ip_address'  => $this->request->getIPAddress(),
            'user_agent'  => mb_substr((string) $this->request->getUserAgent(), 0, 500),
        ]);

        return $r['ok']
            ? $this->back('success', 'Notifikasi WhatsApp berhasil dikirim dan dicatat.')
            : $this->back('error', 'Notifikasi dicatat sebagai FAILED: ' . ($r['error'] ?? 'Gagal mengirim.'));
    }

    // ===================================================================
    // Query
    // ===================================================================

    private function filters(): array
    {
        $g    = $this->request->getGet();
        $date = static fn ($v): string => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : '';
        $code = static fn ($v): string => (is_string($v) && preg_match('/^[A-Z_]{1,30}$/', $v)) ? $v : '';

        return [
            'q'       => mb_substr(is_string($g['q'] ?? null) ? trim($g['q']) : '', 0, 100),
            'channel' => $code($g['channel'] ?? ''),
            'status'  => $code($g['status'] ?? ''),
            'from'    => $date($g['from'] ?? ''),
            'to'      => $date($g['to'] ?? ''),
        ];
    }

    private function emptyFilters(): array
    {
        return ['q' => '', 'channel' => '', 'status' => '', 'from' => '', 'to' => ''];
    }

    /** Builder dasar tanpa select; pemanggil menambah select sendiri. */
    private function base(array $f, bool $withStatus)
    {
        $b = $this->conn->table('notifications n')
            ->join('bookings b', 'b.id = n.booking_id', 'left')
            ->join('customers c', 'c.id = n.customer_id', 'left');

        // Admin cabang hanya melihat notifikasi dari booking cabangnya
        if ($this->branchId) {
            $b->where('b.branch_id', $this->branchId);
        }
        if ($f['q'] !== '') {
            $b->groupStart()
                ->like('n.recipient', $f['q'])
                ->orLike('n.template_code', $f['q'])
                ->orLike('b.invoice_no', $f['q'])
                ->orLike('c.name', $f['q'])
                ->groupEnd();
        }
        if ($f['channel'] !== '') {
            $b->where('n.channel', $f['channel']);
        }
        if ($withStatus && $f['status'] !== '') {
            $b->where('n.status', $f['status']);
        }
        if ($f['from'] !== '') {
            $b->where('n.created_at >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $b->where('n.created_at <', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00');
        }

        return $b;
    }

    /** Template yang memuat kode verifikasi tidak boleh ditampilkan / dikirim ulang. */
    private function isSensitive(?string $template): bool
    {
        return $template !== null && preg_match('/otp|login|verif|kode|code|password/i', $template) === 1;
    }

    private function boot(): void
    {
        helper(['backoffice', 'report']);

        $this->conn     = db_connect();
        $this->branchId = session()->get('admin_branch_id') ? (int) session()->get('admin_branch_id') : null;
    }

    private function back(string $type, string $message)
    {
        return redirect()->back()->with($type, $message);
    }
}
