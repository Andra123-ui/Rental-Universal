<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * BLK-01 — Blackout / Blokir Jadwal   /backoffice/blackouts
 *
 * Memblokir item / resource / cabang pada periode tertentu (maintenance, libur, event internal).
 * Sebelum blokir FULL diaktifkan, sistem menampilkan booking yang bertabrakan dan meminta
 * konfirmasi eksplisit; blackout TIDAK membatalkan booking yang sudah ada.
 * Blackout tidak dihapus: dibatalkan (status CANCELLED) agar jejaknya tetap ada.
 */
class BlackoutController extends BaseController
{
    private const PER_PAGE   = 25;
    private const DEAD_ALLOC = "('CANCELLED','RELEASED','RETURNED')";

    // Blackout yang cocok dengan resource r (alias bp = blackout, r = resource)
    private const MATCH_SQL = "(
        (bp.resource_id IS NOT NULL AND r.id = bp.resource_id)
        OR (bp.resource_id IS NULL AND bp.catalog_item_id IS NOT NULL AND r.catalog_item_id = bp.catalog_item_id
            AND (bp.branch_id IS NULL OR r.branch_id = bp.branch_id))
        OR (bp.resource_id IS NULL AND bp.catalog_item_id IS NULL AND bp.branch_id IS NOT NULL AND r.branch_id = bp.branch_id)
    )";

    private $conn;

    // GET /backoffice/blackouts
    public function index()
    {
        $this->boot();

        $g = $this->request->getGet();
        $f = [
            'status' => in_array($g['status'] ?? '', ['ACTIVE', 'CANCELLED'], true) ? $g['status'] : '',
            'period' => in_array($g['period'] ?? '', ['upcoming', 'current', 'past', 'all'], true) ? $g['period'] : 'upcoming',
            'item'   => ctype_digit((string) ($g['item'] ?? '')) ? (int) $g['item'] : 0,
            'resource' => ctype_digit((string) ($g['resource'] ?? '')) ? (int) $g['resource'] : 0,
            'branch' => ctype_digit((string) ($g['branch'] ?? '')) ? (int) $g['branch'] : 0,
        ];

        $dead = self::DEAD_ALLOC;

        $b = $this->conn->table('blackout_periods bp')
            ->select("bp.*, ci.name AS item_name, r.resource_code, r.resource_name, br.branch_name, u.name AS creator,
                (SELECT COUNT(DISTINCT a.id) FROM booking_resource_allocations a JOIN resources r ON r.id = a.resource_id
                  WHERE a.allocation_status NOT IN $dead AND a.start_at < bp.end_at AND a.end_at > bp.start_at
                    AND r.deleted_at IS NULL AND " . self::MATCH_SQL . ") AS conflict_n", false)
            ->join('catalog_items ci', 'ci.id = bp.catalog_item_id', 'left')
            ->join('resources r', 'r.id = bp.resource_id', 'left')
            ->join('branches br', 'br.id = bp.branch_id', 'left')
            ->join('users u', 'u.id = bp.created_by_user_id', 'left');

        if (org_branch_id()) {
            $bid = (int) org_branch_id();
            $b->groupStart()->where('bp.branch_id', $bid)->orWhere('r.branch_id', $bid)->groupEnd();
        } elseif ($f['branch'] > 0) {
            $b->where('bp.branch_id', $f['branch']);
        }
        if ($f['status'] !== '') {
            $b->where('bp.status', $f['status']);
        }
        if ($f['item'] > 0) {
            $b->where('bp.catalog_item_id', $f['item']);
        }
        if ($f['resource'] > 0) {
            $b->where('bp.resource_id', $f['resource']);
        }
        if ($f['period'] === 'upcoming') {
            $b->where('bp.end_at >', date('Y-m-d H:i:s'));
        } elseif ($f['period'] === 'current') {
            $b->where('bp.start_at <=', date('Y-m-d H:i:s'))->where('bp.end_at >', date('Y-m-d H:i:s'));
        } elseif ($f['period'] === 'past') {
            $b->where('bp.end_at <=', date('Y-m-d H:i:s'));
        }

        $total = (clone $b)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $b->orderBy('bp.start_at', $f['period'] === 'past' ? 'DESC' : 'ASC')->orderBy('bp.id', 'DESC')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['enc'] = id_encode((int) $r['id']);
        }
        unset($r);

        $get = $this->request->getGet();
        unset($get['page']);

        return view('backoffice/blackouts/index', [
            'title'     => 'Blackout / Blokir Jadwal',
            'nav'       => 'blackout',
            'rows'      => $rows,
            'f'         => $f,
            'total'     => $total,
            'page'      => $page,
            'pages'     => $pages,
            'items'     => $this->items(),
            'resources' => $this->resources(),
            'branches'  => org_branch_id() ? [] : $this->branches(),
            'canManage' => $this->canManage(),
            'pageUrl'   => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // GET /backoffice/blackouts/baru
    public function create()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $res  = (int) ($this->request->getGet('resource') ?? 0);
        $item = (int) ($this->request->getGet('item') ?? 0);

        return view('backoffice/blackouts/form', [
            'title'     => 'Tambah Blackout',
            'nav'       => 'blackout',
            'b'         => [
                'target' => $res ? 'resource:' . $res : ($item ? 'item:' . $item : ''),
                'branch_id' => org_branch_id() ?: 0, 'start_at' => '', 'end_at' => '',
                'block_type' => 'FULL', 'capacity_reduction' => '', 'reason' => '',
            ],
            'items'     => $this->items(),
            'resources' => $this->resources(),
            'branches'  => $this->branches(),
            'lockBranch' => (bool) org_branch_id(),
            'conflicts' => session()->getFlashdata('conflicts') ?: [],
        ]);
    }

    // POST /backoffice/blackouts/simpan
    public function store()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        [$d, $errors] = $this->input();
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        // Konflik dengan booking yang sudah ada
        if ($d['block_type'] === 'FULL') {
            $conf = $this->conflicts($d['catalog_item_id'], $d['resource_id'], $d['branch_id'], $d['start_at'], $d['end_at']);
            if ($conf && empty($this->request->getPost('confirm_conflicts'))) {
                return redirect()->back()->withInput()->with('conflicts', $conf)
                    ->with('error', count($conf) . ' alokasi booking bertabrakan dengan periode ini. Tinjau daftar di bawah, lalu centang konfirmasi untuk tetap memblokir.');
            }
        }

        $this->conn->table('blackout_periods')->insert($d + [
            'status' => 'ACTIVE', 'created_by_user_id' => (int) session()->get('admin_id'),
        ]);
        $id = (int) $this->conn->insertID();

        org_log('BLACKOUT_CREATED', 'availability', 'blackout', $id, 'create',
            "Blackout {$d['block_type']} {$d['start_at']} s/d {$d['end_at']}: {$d['reason']}", ['target' => $this->targetMeta($d)]);

        return redirect()->to(site_url('backoffice/blackouts'))->with('success', 'Blackout dibuat. Booking yang sudah ada tidak dibatalkan otomatis.');
    }

    // POST /backoffice/blackouts/batal/{id}
    public function cancel(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $bp = $this->find($seg);
        if (!$bp || $bp['status'] !== 'ACTIVE') {
            return redirect()->back()->with('error', 'Blackout tidak ditemukan atau sudah dibatalkan.');
        }

        $this->conn->table('blackout_periods')->where('id', (int) $bp['id'])->update(['status' => 'CANCELLED']);
        org_log('BLACKOUT_CANCELLED', 'availability', 'blackout', (int) $bp['id'], 'cancel', "Batalkan blackout #{$bp['id']} ({$bp['start_at']} s/d {$bp['end_at']})");

        return redirect()->back()->with('success', 'Blackout dibatalkan; jadwal terbuka kembali.');
    }

    // POST /backoffice/blackouts/aktifkan/{id}
    public function reactivate(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $bp = $this->find($seg);
        if (!$bp || $bp['status'] !== 'CANCELLED') {
            return redirect()->back()->with('error', 'Blackout tidak ditemukan atau masih aktif.');
        }
        if (strtotime($bp['end_at']) <= time()) {
            return redirect()->back()->with('error', 'Periode blackout sudah lewat; buat blackout baru bila perlu.');
        }

        if ($bp['block_type'] === 'FULL' && empty($this->request->getPost('confirm_conflicts'))) {
            $conf = $this->conflicts($bp['catalog_item_id'], $bp['resource_id'], $bp['branch_id'], $bp['start_at'], $bp['end_at']);
            if ($conf) {
                return redirect()->back()->with('error', count($conf) . ' alokasi booking bertabrakan dengan periode ini (mis. ' . implode(', ', array_slice(array_column($conf, 'invoice_no'), 0, 3))
                    . '). Aktifkan ulang lewat tombol konfirmasi bila memang disengaja.');
            }
        }

        $this->conn->table('blackout_periods')->where('id', (int) $bp['id'])->update(['status' => 'ACTIVE']);
        org_log('BLACKOUT_REACTIVATED', 'availability', 'blackout', (int) $bp['id'], 'activate', "Aktifkan kembali blackout #{$bp['id']}");

        return redirect()->back()->with('success', 'Blackout diaktifkan kembali.');
    }

    // ------------------------------------------------------------------

    private function input(): array
    {
        $p = $this->request->getPost();

        $t      = $this->parseTarget((string) ($p['target'] ?? ''));
        $branch = org_branch_id() ?: (int) ($p['branch_id'] ?? 0);
        $start  = cat_parse_dt($p['start_at'] ?? null);
        $end    = cat_parse_dt($p['end_at'] ?? null);
        $type   = (string) ($p['block_type'] ?? 'FULL');
        $red    = ($p['capacity_reduction'] ?? '') !== '' ? cat_num_or_null($p['capacity_reduction']) : null;
        $reason = trim((string) ($p['reason'] ?? ''));

        $errors = [];

        $itemId = $resId = null;
        if (!$t) {
            $errors[] = 'Pilih target blokir (item, resource, atau cabang).';
        } elseif ($t['kind'] === 'item') {
            $itemId = $t['id'];
            if (!$this->conn->table('catalog_items')->where('id', $itemId)->where('deleted_at', null)->countAllResults()) {
                $errors[] = 'Item tidak ditemukan.';
            }
        } elseif ($t['kind'] === 'resource') {
            $res = $this->conn->table('resources')->where('id', $t['id'])->where('deleted_at', null)->get()->getRowArray();
            if (!$res) {
                $errors[] = 'Resource tidak ditemukan.';
            } else {
                $resId = (int) $res['id'];
                if ($res['branch_id']) {
                    $branch = (int) $res['branch_id']; // blackout resource mengikuti cabang resource
                }
            }
        } else {
            $branch = $branch ?: $t['id'];
            if ($t['kind'] === 'branch') {
                $branch = $t['id'];
            }
        }

        if ($branch > 0 && !$this->conn->table('branches')->where('id', $branch)->countAllResults()) {
            $errors[] = 'Cabang tidak ditemukan.';
        }
        if (org_branch_id() && $branch !== (int) org_branch_id()) {
            $errors[] = 'Anda hanya dapat memblokir jadwal cabang Anda sendiri.';
        }
        if (!$start || !$end) {
            $errors[] = 'Waktu mulai dan selesai wajib diisi.';
        } elseif ($end <= $start) {
            $errors[] = 'Waktu selesai harus setelah waktu mulai.';
        } elseif (strtotime($end) <= time()) {
            $errors[] = 'Periode blokir sudah lewat seluruhnya.';
        }
        if (!in_array($type, ['FULL', 'CAPACITY'], true)) {
            $errors[] = 'Jenis blokir tidak valid.';
        } elseif ($type === 'CAPACITY' && ($red === null || $red <= 0 || $red > 100000)) {
            $errors[] = 'Pengurangan kapasitas harus lebih dari 0.';
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 255) {
            $errors[] = 'Alasan wajib diisi (3–255 karakter).';
        }

        return [[
            'catalog_item_id'    => $itemId,
            'resource_id'        => $resId,
            'branch_id'          => $branch > 0 ? $branch : null,
            'start_at'           => $start,
            'end_at'             => $end,
            'block_type'         => $type,
            'capacity_reduction' => $type === 'CAPACITY' ? $red : null,
            'reason'             => $reason,
        ], $errors];
    }

    /** Alokasi aktif yang beririsan dengan target + periode (untuk preview konflik). */
    private function conflicts(?int $itemId, ?int $resId, ?int $branchId, string $start, string $end): array
    {
        $dead = self::DEAD_ALLOC;
        $sql  = "SELECT a.id, b.invoice_no, b.customer_name_snapshot, a.start_at, a.end_at, r.resource_code, r.resource_name
                   FROM booking_resource_allocations a
                   JOIN resources r ON r.id = a.resource_id
                   JOIN booking_items i ON i.id = a.booking_item_id
                   JOIN bookings b ON b.id = i.booking_id
                  WHERE a.allocation_status NOT IN $dead AND b.status NOT IN ('CANCELLED','EXPIRED')
                    AND a.start_at < ? AND a.end_at > ? AND r.deleted_at IS NULL";
        $bind = [$end, $start];

        if ($resId) {
            $sql .= ' AND r.id = ?';
            $bind[] = $resId;
        } elseif ($itemId) {
            $sql .= ' AND r.catalog_item_id = ?';
            $bind[] = $itemId;
            if ($branchId) {
                $sql .= ' AND r.branch_id = ?';
                $bind[] = $branchId;
            }
        } elseif ($branchId) {
            $sql .= ' AND r.branch_id = ?';
            $bind[] = $branchId;
        } else {
            return [];
        }

        $rows = $this->conn->query($sql . ' ORDER BY a.start_at LIMIT 30', $bind)->getResultArray();
        foreach ($rows as &$r) {
            $r = array_intersect_key($r, array_flip(['invoice_no', 'customer_name_snapshot', 'start_at', 'end_at', 'resource_code', 'resource_name']));
        }
        unset($r);

        return $rows;
    }

    private function parseTarget(string $v): ?array
    {
        return preg_match('/^(item|resource|branch):(\d{1,10})$/', $v, $m) && (int) $m[2] > 0 ? ['kind' => $m[1], 'id' => (int) $m[2]] : null;
    }

    private function targetMeta(array $d): array
    {
        return ['item' => $d['catalog_item_id'], 'resource' => $d['resource_id'], 'branch' => $d['branch_id']];
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        if (!$id) {
            return null;
        }
        $row = $this->conn->table('blackout_periods')->where('id', (int) $id)->get()->getRowArray();
        if (!$row) {
            return null;
        }
        if (org_branch_id()) {
            $own = (int) org_branch_id();
            $resBranch = $row['resource_id'] ? (int) ($this->conn->table('resources')->select('branch_id')->where('id', (int) $row['resource_id'])->get()->getRow('branch_id') ?? 0) : 0;
            if ((int) $row['branch_id'] !== $own && $resBranch !== $own) {
                return null;
            }
        }
        return $row;
    }

    private function items(): array
    {
        return $this->conn->table('catalog_items')->select('id, name, sku')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();
    }

    private function resources(): array
    {
        $q = $this->conn->table('resources')->select('id, resource_code, resource_name, branch_id')->where('deleted_at', null);
        if (org_branch_id()) {
            $q->where('branch_id', org_branch_id());
        }
        return $q->orderBy('resource_code')->get()->getResultArray();
    }

    private function branches(): array
    {
        return $this->conn->table('branches')->select('id, branch_name')->where('is_active', 1)->orderBy('branch_name')->get()->getResultArray();
    }

    private function canManage(): bool
    {
        return admin_can('blackout.manage') || admin_can('booking.manage');
    }

    private function guard()
    {
        if (!$this->canManage()) {
            return redirect()->to(site_url('backoffice/blackouts'))->with('error', 'Anda tidak memiliki izin mengelola blackout.');
        }
        return null;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form', 'cat']);
        $this->conn = db_connect();
    }
}
