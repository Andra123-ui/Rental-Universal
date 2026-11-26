<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * RES-01 — Daftar Resource   GET /backoffice/resources
 * RES-02 — Detail Resource   GET /backoffice/resources/{id}  (+ jadwal maintenance)
 *
 * Aturan:
 *  - Status AVAILABLE bukan bukti tersedia di semua tanggal; ketersediaan sebenarnya dari
 *    alokasi + blackout + maintenance. Kolom "Kondisi sekarang" dihitung dari ketiganya.
 *  - Resource tidak di-hard-delete: nonaktifkan atau soft delete (deleted_at). Keduanya
 *    ditolak selama masih ada alokasi aktif ke depan.
 *  - Resource bertipe PERSON/STAFF tidak otomatis menjadi user login.
 *  - Akun cabang hanya mengelola resource cabangnya sendiri.
 */
class ResourceController extends BaseController
{
    private const PER_PAGE   = 20;
    private const TYPES      = ['PHYSICAL', 'PERSON', 'SPACE', 'VEHICLE', 'EQUIPMENT', 'PROPERTY', 'STAFF', 'OTHER'];
    private const PERSON     = ['PERSON', 'STAFF'];
    private const EDIT_STATUS = ['AVAILABLE', 'MAINTENANCE', 'INACTIVE'];
    private const MAINT_TYPES = ['ROUTINE' => 'Rutin', 'REPAIR' => 'Perbaikan', 'INSPECTION' => 'Inspeksi', 'CLEANING' => 'Pembersihan'];
    private const DEAD_ALLOC = "('CANCELLED','RELEASED','RETURNED')";

    // Blackout yang berlaku untuk resource r (alias r harus tersedia di query)
    private const BLK_MATCH = "(bp.resource_id = r.id
        OR (bp.resource_id IS NULL AND bp.catalog_item_id = r.catalog_item_id AND (bp.branch_id IS NULL OR bp.branch_id = r.branch_id))
        OR (bp.resource_id IS NULL AND bp.catalog_item_id IS NULL AND bp.branch_id = r.branch_id))";

    private $conn;

    // ===================================================================
    // RES-01 — daftar
    // ===================================================================
    public function index()
    {
        $this->boot();

        $g = $this->request->getGet();
        $f = [
            'q'      => mb_substr(is_string($g['q'] ?? null) ? trim($g['q']) : '', 0, 100),
            'item'   => ctype_digit((string) ($g['item'] ?? '')) ? (int) $g['item'] : 0,
            'branch' => ctype_digit((string) ($g['branch'] ?? '')) ? (int) $g['branch'] : 0,
            'type'   => in_array($g['type'] ?? '', self::TYPES, true) ? $g['type'] : '',
            'status' => in_array($g['status'] ?? '', ['AVAILABLE', 'MAINTENANCE', 'INACTIVE', 'RESERVED', 'IN_USE'], true) ? $g['status'] : '',
        ];

        $b = $this->conn->table('resources r')
            ->join('catalog_items ci', 'ci.id = r.catalog_item_id')
            ->join('branches br', 'br.id = r.branch_id', 'left')
            ->where('r.deleted_at', null);

        if (org_branch_id()) {
            $b->where('r.branch_id', org_branch_id());
        } elseif ($f['branch'] > 0) {
            $b->where('r.branch_id', $f['branch']);
        }
        if ($f['item'] > 0) {
            $b->where('r.catalog_item_id', $f['item']);
        }
        if ($f['type'] !== '') {
            $b->where('r.resource_type', $f['type']);
        }
        if ($f['status'] !== '') {
            $b->where('r.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $b->groupStart()->like('r.resource_code', $f['q'])->orLike('r.resource_name', $f['q'])
                ->orLike('r.primary_identifier', $f['q'])->orLike('ci.name', $f['q'])->groupEnd();
        }

        $total = (clone $b)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $dead = self::DEAD_ALLOC;
        $rows = $b->select("r.*, ci.name AS item_name, ci.sku, br.branch_name,
            (SELECT COUNT(*) FROM booking_resource_allocations a WHERE a.resource_id = r.id AND a.allocation_status NOT IN $dead
                AND a.start_at <= NOW() AND a.end_at > NOW()) AS in_use_now,
            (SELECT COUNT(*) FROM booking_resource_allocations a WHERE a.resource_id = r.id AND a.allocation_status NOT IN $dead
                AND a.end_at > NOW()) AS upcoming_n,
            (SELECT COUNT(*) FROM maintenance_records m WHERE m.resource_id = r.id AND m.status IN ('SCHEDULED','IN_PROGRESS')
                AND m.start_at <= NOW() AND (m.end_at IS NULL OR m.end_at > NOW())) AS maint_now,
            (SELECT COUNT(*) FROM blackout_periods bp WHERE bp.status = 'ACTIVE' AND bp.block_type = 'FULL'
                AND bp.start_at <= NOW() AND bp.end_at > NOW() AND " . self::BLK_MATCH . ") AS blk_now", false)
            ->orderBy('r.resource_code')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['enc']   = id_encode((int) $r['id']);
            $r['state'] = $this->state($r);
        }
        unset($r);

        $get = $this->request->getGet();
        unset($get['page']);

        return view('backoffice/resources/index', [
            'title'    => 'Resource',
            'nav'      => 'resource',
            'rows'     => $rows,
            'f'        => $f,
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'items'    => $this->itemOptions(),
            'branches' => org_branch_id() ? [] : $this->branchOptions(),
            'types'    => self::TYPES,
            'canManage' => $this->canManage(),
            'pageUrl'  => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // ===================================================================
    // Create / Edit
    // ===================================================================
    public function create()
    {
        $this->boot();

        return $this->form('create', [
            'catalog_item_id' => (int) ($this->request->getGet('item') ?? 0), 'branch_id' => org_branch_id() ?: 0,
            'resource_code' => '', 'resource_name' => '', 'resource_type' => 'EQUIPMENT',
            'primary_identifier' => '', 'secondary_identifier' => '', 'phone' => '', 'email' => '',
            'capacity' => '1', 'status' => 'AVAILABLE', 'purchase_date' => '', 'notes' => '',
        ], site_url('backoffice/resources/simpan'), 'Tambah Resource');
    }

    public function store()
    {
        $this->boot();

        [$d, $errors] = $this->input(null, null);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('resources')->insert($d);
        $id = (int) $this->conn->insertID();

        org_log('RESOURCE_CREATED', 'resource', 'resource', $id, 'create', "Tambah resource {$d['resource_code']} — {$d['resource_name']}");

        return redirect()->to(site_url('backoffice/resources/' . id_encode($id)))->with('success', "Resource {$d['resource_code']} ditambahkan.");
    }

    public function edit(string $seg)
    {
        $this->boot();

        $r = $this->find($seg);
        if (!$r) {
            return $this->gone();
        }

        $r['locked_item'] = $this->conn->table('booking_resource_allocations')->where('resource_id', (int) $r['id'])->countAllResults() > 0;

        return $this->form('edit', $r, site_url('backoffice/resources/ubah/' . $seg), 'Ubah Resource');
    }

    public function update(string $seg)
    {
        $this->boot();

        $r = $this->find($seg);
        if (!$r) {
            return $this->gone();
        }

        [$d, $errors] = $this->input((int) $r['id'], $r);

        // Item katalog tidak boleh berubah bila resource sudah punya histori alokasi
        $hasHistory = $this->conn->table('booking_resource_allocations')->where('resource_id', (int) $r['id'])->countAllResults() > 0;
        if ($hasHistory) {
            $d['catalog_item_id'] = (int) $r['catalog_item_id'];
        }

        // Menonaktifkan / memaintenance-kan resource ditolak bila masih ada alokasi ke depan
        if (!$errors && in_array($d['status'], ['MAINTENANCE', 'INACTIVE'], true) && $d['status'] !== $r['status']) {
            if ($msg = $this->upcomingBlock((int) $r['id'], 'mengubah status')) {
                $errors[] = $msg;
            }
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('resources')->where('id', (int) $r['id'])->update($d);

        org_log('RESOURCE_UPDATED', 'resource', 'resource', (int) $r['id'], 'update', "Ubah resource {$d['resource_code']}", [
            'before' => array_intersect_key($r, $d),
            'after'  => $d,
        ]);

        return redirect()->to(site_url('backoffice/resources/' . $seg))->with('success', 'Resource diperbarui.');
    }

    // POST /backoffice/resources/status/{id} — nonaktifkan / aktifkan
    public function status(string $seg)
    {
        $this->boot();

        $r = $this->find($seg);
        if (!$r) {
            return $this->gone();
        }

        $new = $r['status'] === 'INACTIVE' ? 'AVAILABLE' : 'INACTIVE';

        if ($new === 'INACTIVE' && ($msg = $this->upcomingBlock((int) $r['id'], 'menonaktifkan'))) {
            return redirect()->back()->with('error', $msg);
        }

        $this->conn->table('resources')->where('id', (int) $r['id'])->update(['status' => $new]);
        org_log('RESOURCE_STATUS', 'resource', 'resource', (int) $r['id'], $new === 'INACTIVE' ? 'deactivate' : 'activate',
            ($new === 'INACTIVE' ? 'Nonaktifkan' : 'Aktifkan') . " resource {$r['resource_code']}");

        return redirect()->back()->with('success', "Resource {$r['resource_code']} " . ($new === 'INACTIVE' ? 'dinonaktifkan.' : 'diaktifkan.'));
    }

    // POST /backoffice/resources/hapus/{id} — soft delete
    public function delete(string $seg)
    {
        $this->boot();

        $r = $this->find($seg);
        if (!$r) {
            return $this->gone();
        }
        if ($msg = $this->upcomingBlock((int) $r['id'], 'menghapus')) {
            return redirect()->back()->with('error', $msg);
        }

        $this->conn->table('resources')->where('id', (int) $r['id'])->update(['deleted_at' => date('Y-m-d H:i:s'), 'status' => 'INACTIVE']);
        org_log('RESOURCE_DELETED', 'resource', 'resource', (int) $r['id'], 'delete', "Hapus (soft delete) resource {$r['resource_code']}");

        return redirect()->to(site_url('backoffice/resources'))->with('success', "Resource {$r['resource_code']} dihapus. Riwayat booking tetap tersimpan.");
    }

    // ===================================================================
    // RES-02 — detail
    // ===================================================================
    public function show(string $seg)
    {
        $this->boot();

        $r = $this->find($seg);
        if (!$r) {
            return $this->gone();
        }

        $rid  = (int) $r['id'];
        $dead = self::DEAD_ALLOC;

        $item   = $this->conn->table('catalog_items')->where('id', (int) $r['catalog_item_id'])->get()->getRowArray();
        $branch = $r['branch_id'] ? $this->conn->table('branches')->where('id', (int) $r['branch_id'])->get()->getRowArray() : null;

        $allocSql = "SELECT a.*, b.id AS booking_id, b.invoice_no, b.status AS booking_status, b.customer_name_snapshot, i.item_name_snapshot
                       FROM booking_resource_allocations a
                       JOIN booking_items i ON i.id = a.booking_item_id
                       JOIN bookings b ON b.id = i.booking_id
                      WHERE a.resource_id = ?";

        $upcoming = $this->conn->query($allocSql . " AND a.allocation_status NOT IN $dead AND a.end_at > NOW() ORDER BY a.start_at ASC LIMIT 30", [$rid])->getResultArray();
        $history  = $this->conn->query($allocSql . " AND (a.end_at <= NOW() OR a.allocation_status IN $dead) ORDER BY a.start_at DESC LIMIT 20", [$rid])->getResultArray();
        foreach ($upcoming as &$a) {
            $a['url'] = site_url('backoffice/bookings/' . id_encode((int) $a['booking_id']));
        }
        unset($a);
        foreach ($history as &$a) {
            $a['url'] = site_url('backoffice/bookings/' . id_encode((int) $a['booking_id']));
        }
        unset($a);

        $blackouts = $this->conn->query(
            "SELECT bp.* FROM blackout_periods bp JOIN resources r ON r.id = ?
              WHERE bp.status = 'ACTIVE' AND bp.end_at > NOW() AND " . self::BLK_MATCH . " ORDER BY bp.start_at ASC LIMIT 20", [$rid])->getResultArray();

        $maint = $this->conn->table('maintenance_records')->where('resource_id', $rid)->orderBy('start_at', 'DESC')->limit(20)->get()->getResultArray();
        foreach ($maint as &$m) {
            $m['enc'] = id_encode((int) $m['id']);
        }
        unset($m);

        $stat = $this->conn->query(
            "SELECT COUNT(*) total, COALESCE(SUM(a.allocation_status NOT IN $dead),0) live FROM booking_resource_allocations a WHERE a.resource_id = ?", [$rid])->getRowArray();

        return view('backoffice/resources/show', [
            'title'     => $r['resource_code'],
            'nav'       => 'resource',
            'seg'       => $seg,
            'r'         => $r,
            'item'      => $item,
            'branch'    => $branch,
            'state'     => $this->state($this->stateInputs($rid, $r)),
            'upcoming'  => $upcoming,
            'history'   => $history,
            'blackouts' => $blackouts,
            'maint'     => $maint,
            'stat'      => $stat,
            'maintTypes' => self::MAINT_TYPES,
            'isPerson'  => in_array($r['resource_type'], self::PERSON, true),
            'canManage' => $this->canManage(),
            'canBlackout' => admin_can('blackout.manage') || admin_can('booking.manage'),
        ]);
    }

    // POST /backoffice/resources/{id}/maintenance
    public function addMaintenance(string $seg)
    {
        $this->boot();

        $r = $this->find($seg);
        if (!$r || !$this->canManage()) {
            return $this->gone();
        }

        $p     = $this->request->getPost();
        $type  = (string) ($p['maintenance_type'] ?? '');
        $start = cat_parse_dt($p['start_at'] ?? null);
        $end   = ($p['end_at'] ?? '') !== '' ? cat_parse_dt($p['end_at']) : null;
        $desc  = trim((string) ($p['description'] ?? ''));
        $vendor = trim((string) ($p['vendor'] ?? ''));
        $cost  = cat_num_or_null($p['cost'] ?? '0') ?? 0.0;
        $meter = ($p['meter_value'] ?? '') !== '' ? cat_num_or_null($p['meter_value']) : null;

        $errors = [];
        if (!isset(self::MAINT_TYPES[$type])) {
            $errors[] = 'Pilih jenis maintenance.';
        }
        if (!$start) {
            $errors[] = 'Waktu mulai wajib diisi.';
        }
        if (($p['end_at'] ?? '') !== '' && !$end) {
            $errors[] = 'Waktu selesai tidak valid.';
        }
        if ($start && $end && $end <= $start) {
            $errors[] = 'Waktu selesai harus setelah waktu mulai.';
        }
        if (mb_strlen($desc) < 3) {
            $errors[] = 'Deskripsi pekerjaan wajib diisi (minimal 3 karakter).';
        }
        if ($cost < 0 || $cost > 999999999999) {
            $errors[] = 'Biaya tidak valid.';
        }
        if (!$errors && ($conf = $this->conflicts((int) $r['id'], $start, $end))) {
            $errors[] = 'Jadwal bentrok dengan booking: ' . implode(', ', array_slice($conf, 0, 5)) . (count($conf) > 5 ? ' dan lainnya' : '')
                . '. Reschedule booking tersebut dulu sebelum menjadwalkan maintenance.';
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('maintenance_records')->insert([
            'resource_id'        => (int) $r['id'],
            'maintenance_type'   => $type,
            'start_at'           => $start,
            'end_at'             => $end,
            'status'             => 'SCHEDULED',
            'description'        => mb_substr($desc, 0, 2000),
            'cost'               => $cost,
            'vendor'             => $vendor !== '' ? mb_substr($vendor, 0, 150) : null,
            'meter_value'        => $meter,
            'created_by_user_id' => (int) session()->get('admin_id'),
        ]);

        org_log('MAINTENANCE_CREATED', 'resource', 'resource', (int) $r['id'], 'maintenance', "Jadwalkan {$type} untuk {$r['resource_code']} ({$start})");

        return redirect()->to(site_url('backoffice/resources/' . $seg))->with('success', 'Maintenance dijadwalkan. Selama periode ini resource tidak dapat dibooking.');
    }

    // POST /backoffice/resources/{id}/maintenance/{mid}/status
    public function maintenanceStatus(string $seg, string $mseg)
    {
        $this->boot();

        $r   = $this->find($seg);
        $mid = id_decode($mseg);
        $m   = ($r && $mid) ? $this->conn->table('maintenance_records')->where('id', (int) $mid)->where('resource_id', (int) $r['id'])->get()->getRowArray() : null;
        if (!$r || !$m || !$this->canManage()) {
            return $this->gone();
        }

        $new = (string) $this->request->getPost('status');
        $allowed = [
            'SCHEDULED'   => ['IN_PROGRESS', 'CANCELLED'],
            'IN_PROGRESS' => ['DONE', 'CANCELLED'],
        ];
        if (!isset($allowed[$m['status']]) || !in_array($new, $allowed[$m['status']], true)) {
            return redirect()->back()->with('error', 'Perubahan status tidak diizinkan dari ' . $m['status'] . '.');
        }

        $upd = ['status' => $new];
        if ($new === 'DONE') {
            $cost = cat_num_or_null($this->request->getPost('cost'));
            if ($cost !== null && $cost >= 0 && $cost <= 999999999999) {
                $upd['cost'] = $cost;
            }
            $meter = cat_num_or_null($this->request->getPost('meter_value'));
            if ($meter !== null) {
                $upd['meter_value'] = $meter;
            }
            if (!$m['end_at'] || strtotime($m['end_at']) > time()) {
                $upd['end_at'] = date('Y-m-d H:i:00');
            }
        }

        $this->conn->table('maintenance_records')->where('id', (int) $m['id'])->update($upd);
        org_log('MAINTENANCE_STATUS', 'resource', 'resource', (int) $r['id'], 'maintenance', "Maintenance #{$m['id']} {$r['resource_code']}: {$m['status']} → {$new}");

        return redirect()->back()->with('success', 'Status maintenance menjadi ' . $new . '.');
    }

    // ===================================================================
    // Helper
    // ===================================================================

    private function form(string $mode, array $r, string $action, string $title)
    {
        return view('backoffice/resources/form', [
            'title'    => $title,
            'nav'      => 'resource',
            'mode'     => $mode,
            'r'        => $r,
            'action'   => $action,
            'items'    => $this->itemOptions(),
            'branches' => $this->branchOptions(),
            'lockBranch' => (bool) org_branch_id(),
            'types'    => self::TYPES,
            'statuses' => self::EDIT_STATUS,
        ]);
    }

    private function input(?int $ignoreId, ?array $current): array
    {
        $p = $this->request->getPost();

        $itemId = (int) ($p['catalog_item_id'] ?? 0);
        $branch = org_branch_id() ?: (int) ($p['branch_id'] ?? 0);
        $code   = strtoupper(trim((string) ($p['resource_code'] ?? '')));
        $name   = trim((string) ($p['resource_name'] ?? ''));
        $type   = (string) ($p['resource_type'] ?? '');
        $pid    = trim((string) ($p['primary_identifier'] ?? ''));
        $sid    = trim((string) ($p['secondary_identifier'] ?? ''));
        $phone  = trim((string) ($p['phone'] ?? ''));
        $email  = strtolower(trim((string) ($p['email'] ?? '')));
        $cap    = cat_num_or_null($p['capacity'] ?? '');
        $status = (string) ($p['status'] ?? 'AVAILABLE');
        $pdate  = ($p['purchase_date'] ?? '') !== '' ? cat_parse_date($p['purchase_date']) : null;
        $notes  = trim((string) ($p['notes'] ?? ''));

        $errors = [];

        $item = $itemId ? $this->conn->table('catalog_items')->where('id', $itemId)->where('deleted_at', null)->get()->getRowArray() : null;
        if (!$item) {
            $errors[] = 'Pilih item katalog.';
        }
        if ($branch > 0) {
            $okBranch = $this->conn->table('branches')->where('id', $branch)->countAllResults() > 0;
            if (!$okBranch) {
                $errors[] = 'Cabang tidak ditemukan.';
            }
        }
        if (org_branch_id() && $branch !== (int) org_branch_id()) {
            $errors[] = 'Anda hanya dapat mengelola resource cabang Anda sendiri.';
        }

        if ($code === '' && $item) {
            $code = $this->autoCode($item);
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9._\/-]{1,59}$/', $code)) {
            $errors[] = 'Kode resource 2–60 karakter: huruf besar, angka, titik, strip, garis miring.';
        } else {
            $dup = $this->conn->table('resources')->where('resource_code', $code)->where('deleted_at', null);
            if ($ignoreId) {
                $dup->where('id !=', $ignoreId);
            }
            if ($dup->countAllResults() > 0) {
                $errors[] = 'Kode resource sudah dipakai.';
            }
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Nama resource 2–150 karakter.';
        }
        if (!in_array($type, self::TYPES, true)) {
            $errors[] = 'Tipe resource tidak valid.';
        }
        if (mb_strlen($pid) > 120 || mb_strlen($sid) > 120) {
            $errors[] = 'Identifier maksimal 120 karakter.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $phone)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($cap === null || $cap <= 0 || $cap > 100000) {
            $errors[] = 'Kapasitas harus lebih dari 0.';
        }
        if (!in_array($status, self::EDIT_STATUS, true)) {
            // status sistem (RESERVED / IN_USE) dipertahankan saat edit
            if ($current && in_array($current['status'], ['RESERVED', 'IN_USE'], true) && $status === $current['status']) {
                // dipertahankan
            } else {
                $status = 'AVAILABLE';
            }
        }
        if (($p['purchase_date'] ?? '') !== '' && !$pdate) {
            $errors[] = 'Tanggal pembelian tidak valid.';
        }

        return [[
            'catalog_item_id'      => $itemId,
            'branch_id'            => $branch > 0 ? $branch : null,
            'resource_code'        => $code,
            'resource_name'        => $name,
            'resource_type'        => $type,
            'primary_identifier'   => $pid !== '' ? $pid : null,
            'secondary_identifier' => $sid !== '' ? $sid : null,
            'phone'                => $phone !== '' ? $phone : null,
            'email'                => $email !== '' ? $email : null,
            'capacity'             => $cap,
            'status'               => $status,
            'purchase_date'        => $pdate,
            'notes'                => $notes !== '' ? mb_substr($notes, 0, 4000) : null,
        ], $errors];
    }

    private function autoCode(array $item): string
    {
        $base = strtoupper(preg_replace('/[^A-Za-z0-9-]+/', '', (string) $item['sku'])) ?: 'RES';
        for ($n = 1; $n < 500; $n++) {
            $code = sprintf('%s-%03d', $base, $n);
            if ($this->conn->table('resources')->where('resource_code', $code)->where('deleted_at', null)->countAllResults() === 0) {
                return $code;
            }
        }
        return $base . '-' . strtoupper(bin2hex(random_bytes(2)));
    }

    /** Alokasi aktif ke depan menghalangi nonaktif / hapus. */
    private function upcomingBlock(int $rid, string $verb): ?string
    {
        $dead = self::DEAD_ALLOC;
        $rows = $this->conn->query(
            "SELECT DISTINCT b.invoice_no FROM booking_resource_allocations a
               JOIN booking_items i ON i.id = a.booking_item_id JOIN bookings b ON b.id = i.booking_id
              WHERE a.resource_id = ? AND a.allocation_status NOT IN $dead AND a.end_at > NOW()
                AND b.status NOT IN ('CANCELLED','EXPIRED') LIMIT 6", [$rid])->getResultArray();

        if (!$rows) {
            return null;
        }
        return 'Tidak bisa ' . $verb . ' resource: masih dialokasikan ke booking ' . implode(', ', array_column(array_slice($rows, 0, 5), 'invoice_no'))
            . (count($rows) > 5 ? ' dan lainnya' : '') . '. Reschedule atau selesaikan booking itu dulu.';
    }

    /** Invoice booking yang bentrok dengan rentang [start, end). end null = tanpa batas akhir. */
    private function conflicts(int $rid, string $start, ?string $end): array
    {
        $dead = self::DEAD_ALLOC;
        $sql  = "SELECT DISTINCT b.invoice_no FROM booking_resource_allocations a
                   JOIN booking_items i ON i.id = a.booking_item_id JOIN bookings b ON b.id = i.booking_id
                  WHERE a.resource_id = ? AND a.allocation_status NOT IN $dead AND b.status NOT IN ('CANCELLED','EXPIRED')
                    AND a.end_at > ?" . ($end ? ' AND a.start_at < ?' : '') . ' LIMIT 20';
        $bind = $end ? [$rid, $start, $end] : [$rid, $start];

        return array_column($this->conn->query($sql, $bind)->getResultArray(), 'invoice_no');
    }

    /** Hitung ulang indikator kondisi untuk satu resource (dipakai halaman detail). */
    private function stateInputs(int $rid, array $r): array
    {
        $dead = self::DEAD_ALLOC;
        $row = $this->conn->query(
            "SELECT r.*,
               (SELECT COUNT(*) FROM booking_resource_allocations a WHERE a.resource_id = r.id AND a.allocation_status NOT IN $dead AND a.start_at <= NOW() AND a.end_at > NOW()) AS in_use_now,
               (SELECT COUNT(*) FROM maintenance_records m WHERE m.resource_id = r.id AND m.status IN ('SCHEDULED','IN_PROGRESS') AND m.start_at <= NOW() AND (m.end_at IS NULL OR m.end_at > NOW())) AS maint_now,
               (SELECT COUNT(*) FROM blackout_periods bp WHERE bp.status = 'ACTIVE' AND bp.block_type = 'FULL' AND bp.start_at <= NOW() AND bp.end_at > NOW() AND " . self::BLK_MATCH . ") AS blk_now
             FROM resources r WHERE r.id = ?", [$rid])->getRowArray();

        return $row ?: $r + ['in_use_now' => 0, 'maint_now' => 0, 'blk_now' => 0];
    }

    /** Kondisi nyata saat ini (bukan sekadar kolom status). */
    private function state(array $r): array
    {
        if ($r['status'] === 'INACTIVE') {
            return ['Nonaktif', 'off'];
        }
        if ($r['status'] === 'MAINTENANCE' || (int) $r['maint_now'] > 0) {
            return ['Maintenance', 'warn'];
        }
        if ((int) $r['blk_now'] > 0) {
            return ['Diblokir', 'danger'];
        }
        if ((int) $r['in_use_now'] > 0) {
            return ['Terpakai', 'info'];
        }
        return ['Tersedia', 'ok'];
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        if (!$id) {
            return null;
        }
        $q = $this->conn->table('resources')->where('id', (int) $id)->where('deleted_at', null);
        if (org_branch_id()) {
            $q->where('branch_id', org_branch_id());
        }
        return $q->get()->getRowArray() ?: null;
    }

    private function itemOptions(): array
    {
        return $this->conn->table('catalog_items')->select('id, name, sku, item_type')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();
    }

    private function branchOptions(): array
    {
        return $this->conn->table('branches')->select('id, branch_name')->where('is_active', 1)->orderBy('branch_name')->get()->getResultArray();
    }

    private function canManage(): bool
    {
        return admin_can('resource.manage') || admin_can('product.manage');
    }

    private function gone()
    {
        return redirect()->to(site_url('backoffice/resources'))->with('error', 'Resource tidak ditemukan atau tidak boleh Anda akses.');
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form', 'cat']);
        $this->conn = db_connect();
    }
}
