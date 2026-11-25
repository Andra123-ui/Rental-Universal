<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * AUD-01 — Activity Log / Audit Trail (hanya baca).
 * Log tidak bisa diubah atau dihapus dari aplikasi. Metadata disamarkan sebelum ditampilkan.
 * Akun cabang hanya melihat aktivitas user di cabangnya. Export dibatasi permission + jumlah baris.
 */
class ActivityLogController extends BaseController
{
    private const PER_PAGE   = 30;
    private const EXPORT_MAX = 5000;

    private $conn;

    // GET /backoffice/activity-logs
    public function index()
    {
        $this->boot();

        $f = $this->filters();

        $total = $this->base($f)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $this->base($f)
            ->select('a.*, u.name AS actor_name, u.username AS actor_username')
            ->orderBy('a.created_at', 'DESC')->orderBy('a.id', 'DESC')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['link'] = $this->entityLink($r['entity_type'], $r['entity_id']);
            $meta = $r['metadata_json'] ? json_decode((string) $r['metadata_json'], true) : null;
            $r['meta'] = is_array($meta) ? json_encode(org_mask_deep($meta), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : null;
            $r['customer_event'] = stripos((string) $r['event_type'], 'CUSTOMER') === 0;
        }
        unset($r);

        $get = $this->request->getGet();
        unset($get['page']);

        $scopeUsers = $this->conn->table('users')->select('id, name')->where('deleted_at', null);
        if (!org_is_global()) {
            $scopeUsers->where('branch_id', org_branch_id());
        }

        return view('backoffice/audit/index', [
            'title'   => 'Activity Log',
            'nav'     => 'audit',
            'rows'    => $rows,
            'f'       => $f,
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'users'   => $scopeUsers->orderBy('name')->get()->getResultArray(),
            'events'  => array_column($this->conn->query('SELECT DISTINCT event_type FROM activity_logs ORDER BY event_type LIMIT 300')->getResultArray(), 'event_type'),
            'modules' => array_column($this->conn->query('SELECT DISTINCT module FROM activity_logs ORDER BY module LIMIT 100')->getResultArray(), 'module'),
            'canExport' => admin_can('audit.export'),
            'exportUrl' => site_url('backoffice/activity-logs/export') . '?' . http_build_query($get),
            'pageUrl'   => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // GET /backoffice/activity-logs/export
    public function export()
    {
        $this->boot();

        $f    = $this->filters();
        $rows = $this->base($f)
            ->select('a.created_at, u.name AS actor_name, a.event_type, a.module, a.action, a.entity_type, a.entity_id, a.description, a.ip_address')
            ->orderBy('a.created_at', 'DESC')->orderBy('a.id', 'DESC')
            ->limit(self::EXPORT_MAX)->get()->getResultArray();

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['Waktu', 'Pelaku', 'Event', 'Modul', 'Aksi', 'Entitas', 'ID Entitas', 'Deskripsi', 'IP'], ',', '"', '\\');
        foreach ($rows as $r) {
            fputcsv($fh, array_map([$this, 'csvCell'], [
                $r['created_at'], $r['actor_name'] ?: 'Sistem / customer', $r['event_type'], $r['module'], $r['action'],
                $r['entity_type'], $r['entity_id'], $r['description'], $r['ip_address'],
            ]), ',', '"', '\\');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        // Export dicatat sebagai aktivitas tersendiri
        org_log('AUDIT_EXPORT', 'audit', null, null, 'export', 'Export activity log (' . count($rows) . ' baris)');

        return $this->response->download('activity-log-' . date('Ymd-His') . '.csv', $csv);
    }

    // ------------------------------------------------------------------

    private function filters(): array
    {
        $g    = $this->request->getGet();
        $date = static fn ($v): string => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) ? $v : '';
        $code = static fn ($v): string => (is_string($v) && preg_match('/^[A-Za-z0-9_.:-]{1,80}$/', $v)) ? $v : '';

        return [
            'from'   => $date($g['from'] ?? ''),
            'to'     => $date($g['to'] ?? ''),
            'user'   => ctype_digit((string) ($g['user'] ?? '')) ? (int) $g['user'] : 0,
            'event'  => $code($g['event'] ?? ''),
            'module' => $code($g['module'] ?? ''),
            'entity' => $code($g['entity'] ?? ''),
            'entity_id' => ctype_digit((string) ($g['entity_id'] ?? '')) ? (int) $g['entity_id'] : 0,
            'q'      => mb_substr(is_string($g['q'] ?? null) ? trim($g['q']) : '', 0, 100),
        ];
    }

    private function base(array $f)
    {
        $b = $this->conn->table('activity_logs a')->join('users u', 'u.id = a.user_id', 'left');

        if (!org_is_global()) {
            $b->where('u.branch_id', org_branch_id());
        }
        if ($f['from'] !== '') {
            $b->where('a.created_at >=', $f['from'] . ' 00:00:00');
        }
        if ($f['to'] !== '') {
            $b->where('a.created_at <', date('Y-m-d', strtotime($f['to'] . ' +1 day')) . ' 00:00:00');
        }
        if ($f['user'] > 0) {
            $b->where('a.user_id', $f['user']);
        }
        if ($f['event'] !== '') {
            $b->where('a.event_type', $f['event']);
        }
        if ($f['module'] !== '') {
            $b->where('a.module', $f['module']);
        }
        if ($f['entity'] !== '') {
            $b->where('a.entity_type', $f['entity']);
        }
        if ($f['entity_id'] > 0) {
            $b->where('a.entity_id', $f['entity_id']);
        }
        if ($f['q'] !== '') {
            $b->groupStart()->like('a.description', $f['q'])->orLike('a.event_type', $f['q'])->orLike('a.ip_address', $f['q'])->groupEnd();
        }

        return $b;
    }

    /** Shortcut ke entitas terkait (hanya bila user berhak membukanya). */
    private function entityLink(?string $type, $id): ?string
    {
        if (!$type || !$id) {
            return null;
        }
        $enc = id_encode((int) $id);
        switch (strtolower($type)) {
            case 'booking':
                return admin_can('booking.view') ? site_url('backoffice/bookings/' . $enc) : null;
            case 'customer':
                return (admin_can('customer.view') || admin_can('customer.manage') || admin_can('booking.view')) ? site_url('backoffice/customers/' . $enc) : null;
            case 'user':
                return admin_can('user.manage') ? site_url('backoffice/users/ubah/' . $enc) : null;
            case 'branch':
                return admin_can('branch.manage') ? site_url('backoffice/branches/ubah/' . $enc) : null;
            case 'role':
                return admin_can('role.manage') ? site_url('backoffice/roles/ubah/' . $enc) : null;
            default:
                return null;
        }
    }

    private function csvCell($v)
    {
        if (is_string($v) && $v !== '' && strpbrk($v[0], '=+-@') !== false) {
            return "'" . $v;
        }
        return $v;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org']);
        $this->conn = db_connect();
    }
}
