<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * AVL-01 — Aturan Ketersediaan   /backoffice/availability-rules
 *
 * Pola hari/jam tersedia, notice minimum, batas pemesanan di muka, dan override kapasitas.
 * Presedensi: aturan resource > aturan item > default. Aturan ini berbeda dari blackout
 * (blackout = pengecualian periode tertentu). Hanya akun pusat yang boleh mengubah aturan.
 *
 * Hari memakai 1–7 (ISO: 1 Senin … 7 Minggu). Data lama yang memakai 0 untuk Minggu tetap
 * ditampilkan sebagai "Minggu (0)".
 */
class AvailabilityRuleController extends BaseController
{
    private $conn;

    // GET /backoffice/availability-rules
    public function index()
    {
        $this->boot();

        $g = $this->request->getGet();
        $f = [
            'item'     => ctype_digit((string) ($g['item'] ?? '')) ? (int) $g['item'] : 0,
            'resource' => ctype_digit((string) ($g['resource'] ?? '')) ? (int) $g['resource'] : 0,
            'branch'   => ctype_digit((string) ($g['branch'] ?? '')) ? (int) $g['branch'] : 0,
        ];

        $b = $this->conn->table('availability_rules ar')
            ->select('ar.*, ci.name AS item_name, r.resource_name, r.resource_code, br.branch_name')
            ->join('catalog_items ci', 'ci.id = ar.catalog_item_id', 'left')
            ->join('resources r', 'r.id = ar.resource_id', 'left')
            ->join('branches br', 'br.id = ar.branch_id', 'left');

        if (org_branch_id()) {
            $b->groupStart()->where('ar.branch_id', org_branch_id())->orWhere('ar.branch_id', null)->groupEnd();
        } elseif ($f['branch'] > 0) {
            $b->where('ar.branch_id', $f['branch']);
        }
        if ($f['item'] > 0) {
            $b->where('ar.catalog_item_id', $f['item']);
        }
        if ($f['resource'] > 0) {
            $b->where('ar.resource_id', $f['resource']);
        }

        $rows = $b->orderBy('ar.resource_id', 'DESC')->orderBy('ar.catalog_item_id')->orderBy('ar.day_of_week')->orderBy('ar.start_time')
            ->limit(1000)->get()->getResultArray();

        // Kelompokkan per target
        $groups = [];
        foreach ($rows as $r) {
            if ($r['resource_id']) {
                $key = 'r' . $r['resource_id'];
                $label = 'Resource: ' . $r['resource_code'] . ' — ' . $r['resource_name'];
                $kind = 'resource';
            } elseif ($r['catalog_item_id']) {
                $key = 'i' . $r['catalog_item_id'];
                $label = 'Item: ' . $r['item_name'];
                $kind = 'item';
            } else {
                $key = 'b' . (int) $r['branch_id'];
                $label = 'Cabang: ' . ($r['branch_name'] ?: '—');
                $kind = 'branch';
            }
            $r['enc'] = id_encode((int) $r['id']);
            $groups[$key]['label'] = $label;
            $groups[$key]['kind']  = $kind;
            $groups[$key]['rows'][] = $r;
        }

        return view('backoffice/availability/index', [
            'title'     => 'Aturan Ketersediaan',
            'nav'       => 'ketersediaan',
            'groups'    => $groups,
            'f'         => $f,
            'items'     => $this->items(),
            'resources' => $this->resources(),
            'branches'  => $this->branches(),
            'lockBranch' => (bool) org_branch_id(),
            'targets'   => $this->targetOptions(),
            'canManage' => $this->canManage(),
            'truncated' => count($rows) >= 1000,
        ]);
    }

    // GET /backoffice/availability-rules/baru
    public function create()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $item = (int) ($this->request->getGet('item') ?? 0);
        $res  = (int) ($this->request->getGet('resource') ?? 0);

        return $this->form('create', [
            'target' => $res ? 'resource:' . $res : ($item ? 'item:' . $item : ''),
            'branch_id' => 0, 'day_of_week' => 1, 'days' => [1, 2, 3, 4, 5],
            'start_time' => '08:00', 'end_time' => '17:00', 'capacity_override' => '', 'min_notice_minutes' => '', 'max_advance_days' => '', 'is_available' => 1,
        ], site_url('backoffice/availability-rules/simpan'), 'Tambah Aturan Ketersediaan');
    }

    // POST /backoffice/availability-rules/simpan
    public function store()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $days = [];
        foreach ((array) $this->request->getPost('days') as $d) {
            if (ctype_digit((string) $d) && (int) $d >= 1 && (int) $d <= 7) {
                $days[(int) $d] = true;
            }
        }
        $days = array_keys($days);

        [$d, $errors] = $this->input();
        if (!$days) {
            $errors[] = 'Pilih minimal satu hari.';
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $added = 0;
        $skipped = [];
        foreach ($days as $day) {
            if ($this->overlaps($d, $day, null)) {
                $skipped[] = cat_day($day);
                continue;
            }
            $this->conn->table('availability_rules')->insert($d + ['day_of_week' => $day]);
            $added++;
        }

        if ($added > 0) {
            org_log('AVAILABILITY_CREATED', 'availability', 'availability_rule', null, 'create', "Tambah {$added} aturan ketersediaan (" . $this->targetLabel($d) . ')');
        }

        $msg = "{$added} aturan ditambahkan.";
        if ($skipped) {
            $msg .= ' Dilewati karena jamnya bertabrakan dengan aturan yang sudah ada: ' . implode(', ', $skipped) . '.';
        }

        return redirect()->to(site_url('backoffice/availability-rules'))->with($added > 0 ? 'success' : 'error', $msg);
    }

    // GET /backoffice/availability-rules/ubah/{id}
    public function edit(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $rule = $this->find($seg);
        if (!$rule) {
            return redirect()->to(site_url('backoffice/availability-rules'))->with('error', 'Aturan tidak ditemukan.');
        }

        $rule['target']     = $rule['resource_id'] ? 'resource:' . $rule['resource_id'] : ($rule['catalog_item_id'] ? 'item:' . $rule['catalog_item_id'] : 'branch:' . (int) $rule['branch_id']);
        $rule['start_time'] = substr($rule['start_time'], 0, 5);
        $rule['end_time']   = substr($rule['end_time'], 0, 5);

        return $this->form('edit', $rule, site_url('backoffice/availability-rules/ubah/' . $seg), 'Ubah Aturan Ketersediaan');
    }

    // POST /backoffice/availability-rules/ubah/{id}
    public function update(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $rule = $this->find($seg);
        if (!$rule) {
            return redirect()->to(site_url('backoffice/availability-rules'))->with('error', 'Aturan tidak ditemukan.');
        }

        $day = (int) $this->request->getPost('day_of_week');
        [$d, $errors] = $this->input();
        if ($day < 1 || $day > 7) {
            $errors[] = 'Hari harus 1–7.';
        }
        if (!$errors && $this->overlaps($d, $day, (int) $rule['id'])) {
            $errors[] = 'Jam bertabrakan dengan aturan lain pada target dan hari yang sama.';
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('availability_rules')->where('id', (int) $rule['id'])->update($d + ['day_of_week' => $day]);
        org_log('AVAILABILITY_UPDATED', 'availability', 'availability_rule', (int) $rule['id'], 'update', 'Ubah aturan ketersediaan #' . (int) $rule['id'] . ' (' . $this->targetLabel($d) . ')', [
            'before' => array_intersect_key($rule, $d + ['day_of_week' => 1]),
            'after'  => $d + ['day_of_week' => $day],
        ]);

        return redirect()->to(site_url('backoffice/availability-rules'))->with('success', 'Aturan diperbarui.');
    }

    // POST /backoffice/availability-rules/hapus/{id}
    public function delete(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $rule = $this->find($seg);
        if (!$rule) {
            return redirect()->back()->with('error', 'Aturan tidak ditemukan.');
        }

        $this->conn->table('availability_rules')->where('id', (int) $rule['id'])->delete();
        org_log('AVAILABILITY_DELETED', 'availability', 'availability_rule', (int) $rule['id'], 'delete', 'Hapus aturan ketersediaan #' . (int) $rule['id'], ['rule' => $rule]);

        return redirect()->back()->with('success', 'Aturan dihapus.');
    }

    // POST /backoffice/availability-rules/salin
    public function copy()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $from = $this->parseTarget((string) $this->request->getPost('from'));
        $to   = $this->parseTarget((string) $this->request->getPost('to'));
        if (!$from || !$to || $from === $to) {
            return redirect()->back()->with('error', 'Pilih target sumber dan tujuan yang berbeda.');
        }

        $src = $this->conn->table('availability_rules');
        $src->where($from['col'], $from['id']);
        if ($from['col'] !== 'resource_id') {
            $src->where('resource_id', null);
        }
        if ($from['col'] === 'branch_id') {
            $src->where('catalog_item_id', null);
        }
        $rules = $src->get()->getResultArray();
        if (!$rules) {
            return redirect()->back()->with('error', 'Target sumber belum punya aturan.');
        }

        $replace = !empty($this->request->getPost('replace'));

        $this->conn->transBegin();
        try {
            if ($replace) {
                $del = $this->conn->table('availability_rules')->where($to['col'], $to['id']);
                if ($to['col'] !== 'resource_id') {
                    $del->where('resource_id', null);
                }
                $del->delete();
            }

            $n = 0;
            foreach ($rules as $r) {
                $row = [
                    'catalog_item_id' => $to['col'] === 'catalog_item_id' ? $to['id'] : null,
                    'resource_id'     => $to['col'] === 'resource_id' ? $to['id'] : null,
                    'branch_id'       => $to['col'] === 'branch_id' ? $to['id'] : $r['branch_id'],
                    'day_of_week'     => $r['day_of_week'],
                    'start_time'      => $r['start_time'],
                    'end_time'        => $r['end_time'],
                    'capacity_override' => $r['capacity_override'],
                    'min_notice_minutes' => $r['min_notice_minutes'],
                    'max_advance_days'   => $r['max_advance_days'],
                    'is_available'    => $r['is_available'],
                ];
                if ($this->overlaps($row, (int) $r['day_of_week'], null)) {
                    continue;
                }
                $this->conn->table('availability_rules')->insert($row);
                $n++;
            }
            $this->conn->transCommit();
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Salin jadwal gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Salin jadwal gagal.');
        }

        org_log('AVAILABILITY_COPIED', 'availability', 'availability_rule', null, 'copy', "Salin jadwal {$from['col']}#{$from['id']} → {$to['col']}#{$to['id']} ({$n} aturan" . ($replace ? ', mengganti' : '') . ')');

        return redirect()->to(site_url('backoffice/availability-rules'))->with('success', "{$n} aturan disalin" . ($replace ? ' (aturan lama tujuan diganti).' : '.'));
    }

    // ------------------------------------------------------------------

    private function form(string $mode, array $rule, string $action, string $title)
    {
        return view('backoffice/availability/form', [
            'title'   => $title,
            'nav'     => 'ketersediaan',
            'mode'    => $mode,
            'rule'    => $rule,
            'action'  => $action,
            'targets' => $this->targetOptions(),
            'branches' => $this->branches(),
        ]);
    }

    /** Validasi + susun data umum (tanpa day_of_week). */
    private function input(): array
    {
        $p = $this->request->getPost();

        $t      = $this->parseTarget((string) ($p['target'] ?? ''));
        $branch = (int) ($p['branch_id'] ?? 0);
        $st     = cat_parse_time($p['start_time'] ?? null);
        $et     = cat_parse_time($p['end_time'] ?? null);
        $cap    = ($p['capacity_override'] ?? '') !== '' ? cat_num_or_null($p['capacity_override']) : null;
        $notice = ($p['min_notice_minutes'] ?? '') !== '' ? (ctype_digit((string) $p['min_notice_minutes']) ? (int) $p['min_notice_minutes'] : -1) : null;
        $adv    = ($p['max_advance_days'] ?? '') !== '' ? (ctype_digit((string) $p['max_advance_days']) ? (int) $p['max_advance_days'] : -1) : null;

        $errors = [];

        if (!$t) {
            $errors[] = 'Pilih target aturan (item, resource, atau cabang).';
        } else {
            $table = ['catalog_item_id' => 'catalog_items', 'resource_id' => 'resources', 'branch_id' => 'branches'][$t['col']];
            if (!$this->conn->table($table)->where('id', $t['id'])->countAllResults()) {
                $errors[] = 'Target tidak ditemukan.';
            }
        }
        if ($branch > 0 && !$this->conn->table('branches')->where('id', $branch)->countAllResults()) {
            $errors[] = 'Cabang tidak ditemukan.';
        }
        if (!$st || !$et) {
            $errors[] = 'Jam mulai dan selesai wajib diisi (format HH:MM).';
        } elseif ($et <= $st) {
            $errors[] = 'Jam selesai harus setelah jam mulai.';
        }
        if ($cap !== null && ($cap < 0 || $cap > 100000)) {
            $errors[] = 'Override kapasitas tidak valid.';
        }
        if ($notice !== null && ($notice < 0 || $notice > 525600)) {
            $errors[] = 'Minimal notice tidak valid (menit).';
        }
        if ($adv !== null && ($adv < 0 || $adv > 3650)) {
            $errors[] = 'Maksimal pemesanan di muka tidak valid (hari).';
        }

        $data = [
            'catalog_item_id'    => $t && $t['col'] === 'catalog_item_id' ? $t['id'] : null,
            'resource_id'        => $t && $t['col'] === 'resource_id' ? $t['id'] : null,
            'branch_id'          => ($t && $t['col'] === 'branch_id') ? $t['id'] : ($branch > 0 ? $branch : null),
            'start_time'         => $st,
            'end_time'           => $et,
            'capacity_override'  => $cap,
            'min_notice_minutes' => $notice,
            'max_advance_days'   => $adv,
            'is_available'       => !empty($p['is_available']) ? 1 : 0,
        ];

        // Target tidak boleh semuanya NULL
        if (!$data['catalog_item_id'] && !$data['resource_id'] && !$data['branch_id']) {
            $errors[] = 'Aturan harus punya minimal satu target.';
        }

        return [$data, $errors];
    }

    /** Apakah jam bertabrakan dengan aturan lain pada target + hari yang sama? */
    private function overlaps(array $d, int $day, ?int $ignoreId): bool
    {
        $q = $this->conn->table('availability_rules')->where('day_of_week', $day)
            ->where('start_time <', $d['end_time'])->where('end_time >', $d['start_time']);

        foreach (['catalog_item_id', 'resource_id', 'branch_id'] as $col) {
            $d[$col] === null ? $q->where($col, null) : $q->where($col, (int) $d[$col]);
        }
        if ($ignoreId) {
            $q->where('id !=', $ignoreId);
        }
        return $q->countAllResults() > 0;
    }

    /** "item:5" | "resource:3" | "branch:2" → ['col' => ..., 'id' => int] */
    private function parseTarget(string $v): ?array
    {
        if (!preg_match('/^(item|resource|branch):(\d{1,10})$/', $v, $m) || (int) $m[2] < 1) {
            return null;
        }
        $col = ['item' => 'catalog_item_id', 'resource' => 'resource_id', 'branch' => 'branch_id'][$m[1]];
        return ['col' => $col, 'id' => (int) $m[2]];
    }

    private function targetLabel(array $d): string
    {
        return $d['resource_id'] ? 'resource #' . $d['resource_id'] : ($d['catalog_item_id'] ? 'item #' . $d['catalog_item_id'] : 'cabang #' . (int) $d['branch_id']);
    }

    private function targetOptions(): array
    {
        return [
            'item'     => $this->items(),
            'resource' => $this->resources(),
            'branch'   => $this->branches(),
        ];
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        return $id ? ($this->conn->table('availability_rules')->where('id', (int) $id)->get()->getRowArray() ?: null) : null;
    }

    private function items(): array
    {
        return $this->conn->table('catalog_items')->select('id, name, sku')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();
    }

    private function resources(): array
    {
        return $this->conn->table('resources')->select('id, resource_code, resource_name')->where('deleted_at', null)->orderBy('resource_code')->get()->getResultArray();
    }

    private function branches(): array
    {
        return $this->conn->table('branches')->select('id, branch_name')->where('is_active', 1)->orderBy('branch_name')->get()->getResultArray();
    }

    private function canManage(): bool
    {
        return org_is_global() && (admin_can('availability.manage') || admin_can('product.manage'));
    }

    private function guard()
    {
        if (!$this->canManage()) {
            return redirect()->to(site_url('backoffice/availability-rules'))->with('error', 'Hanya akun pusat dengan izin kelola ketersediaan yang boleh mengubah aturan.');
        }
        return null;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form', 'cat']);
        $this->conn = db_connect();
    }
}
