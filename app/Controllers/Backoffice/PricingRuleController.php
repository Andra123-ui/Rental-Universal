<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * PRICE-01 — Aturan Harga   /backoffice/pricing-rules
 *
 * Aturan harga dinamis (weekend, musim, diskon durasi/kuantitas, override) tanpa ubah kode.
 * Harga final dibekukan ke booking_items saat booking dibuat, jadi mengubah / menghapus aturan
 * tidak mengubah booking lama. Hanya akun pusat yang boleh mengubah aturan harga.
 *
 * Arti nilai:
 *   OVERRIDE  + UNIT_PRICE : harga satuan diganti nilai ini
 *   SURCHARGE + PERCENT    : harga naik sekian persen      | + FIXED : naik nominal per satuan
 *   DISCOUNT  + PERCENT    : harga turun sekian persen     | + FIXED : turun nominal per satuan
 */
class PricingRuleController extends BaseController
{
    private const PER_PAGE   = 25;
    private const RULE_TYPES = ['OVERRIDE' => 'Override harga', 'SURCHARGE' => 'Surcharge', 'DISCOUNT' => 'Diskon'];
    private const VALUE_TYPES = ['UNIT_PRICE' => 'Harga satuan', 'PERCENT' => 'Persen (%)', 'FIXED' => 'Nominal tetap'];

    private $conn;

    // GET /backoffice/pricing-rules
    public function index()
    {
        $this->boot();

        $g = $this->request->getGet();
        $f = [
            'q'      => mb_substr(is_string($g['q'] ?? null) ? trim($g['q']) : '', 0, 100),
            'item'   => ctype_digit((string) ($g['item'] ?? '')) ? (int) $g['item'] : 0,
            'branch' => ctype_digit((string) ($g['branch'] ?? '')) ? (int) $g['branch'] : 0,
            'type'   => isset(self::RULE_TYPES[$g['type'] ?? '']) ? $g['type'] : '',
            'active' => in_array($g['active'] ?? '', ['1', '0'], true) ? $g['active'] : '',
        ];

        $b = $this->conn->table('pricing_rules pr')
            ->select('pr.*, ci.name AS item_name, ci.base_price, ci.pricing_unit, br.branch_name')
            ->join('catalog_items ci', 'ci.id = pr.catalog_item_id')
            ->join('branches br', 'br.id = pr.branch_id', 'left');

        if (org_branch_id()) {
            $b->groupStart()->where('pr.branch_id', org_branch_id())->orWhere('pr.branch_id', null)->groupEnd();
        } elseif ($f['branch'] > 0) {
            $b->where('pr.branch_id', $f['branch']);
        }
        if ($f['item'] > 0) {
            $b->where('pr.catalog_item_id', $f['item']);
        }
        if ($f['type'] !== '') {
            $b->where('pr.rule_type', $f['type']);
        }
        if ($f['active'] !== '') {
            $b->where('pr.is_active', (int) $f['active']);
        }
        if ($f['q'] !== '') {
            $b->groupStart()->like('pr.name', $f['q'])->orLike('ci.name', $f['q'])->groupEnd();
        }

        $total = (clone $b)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $b->orderBy('ci.name')->orderBy('pr.priority', 'DESC')->orderBy('pr.id')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['enc']     = id_encode((int) $r['id']);
            $r['summary'] = $this->conditions($r);
            $r['value']   = $this->valueLabel($r);
        }
        unset($r);

        $sim = null;
        if (!empty($g['sim_item'])) {
            $sim = $this->simulate($g);
        }

        $get = $this->request->getGet();
        unset($get['page']);

        return view('backoffice/pricing/index', [
            'title'     => 'Aturan Harga',
            'nav'       => 'harga',
            'rows'      => $rows,
            'f'         => $f,
            'total'     => $total,
            'page'      => $page,
            'pages'     => $pages,
            'items'     => $this->items(),
            'branches'  => org_branch_id() ? [] : $this->branches(),
            'ruleTypes' => self::RULE_TYPES,
            'sim'       => $sim,
            'simIn'     => [
                'item'   => (int) ($g['sim_item'] ?? 0),
                'start'  => (string) ($g['sim_start'] ?? date('Y-m-d')),
                'end'    => (string) ($g['sim_end'] ?? date('Y-m-d', strtotime('+2 days'))),
                'qty'    => (string) ($g['sim_qty'] ?? '1'),
                'branch' => (int) ($g['sim_branch'] ?? 0),
            ],
            'canManage' => $this->canManage(),
            'pageUrl'   => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // GET /backoffice/pricing-rules/baru
    public function create()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        return $this->form('create', [
            'catalog_item_id' => (int) ($this->request->getGet('item') ?? 0), 'branch_id' => 0, 'name' => '',
            'rule_type' => 'SURCHARGE', 'day_of_week' => '', 'start_date' => '', 'end_date' => '', 'start_time' => '', 'end_time' => '',
            'min_duration' => '', 'max_duration' => '', 'min_qty' => '', 'max_qty' => '',
            'value_type' => 'PERCENT', 'price_value' => '', 'priority' => 1, 'is_active' => 1,
        ], site_url('backoffice/pricing-rules/simpan'), 'Tambah Aturan Harga');
    }

    // POST /backoffice/pricing-rules/simpan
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

        $this->conn->table('pricing_rules')->insert($d);
        $id = (int) $this->conn->insertID();

        org_log('PRICING_CREATED', 'pricing', 'pricing_rule', $id, 'create', "Tambah aturan harga {$d['name']} (item #{$d['catalog_item_id']})");

        return redirect()->to(site_url('backoffice/pricing-rules'))->with('success', 'Aturan "' . $d['name'] . '" disimpan.' . $this->clashNote($d, $id));
    }

    // GET /backoffice/pricing-rules/ubah/{id}
    public function edit(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $rule = $this->find($seg);
        if (!$rule) {
            return redirect()->to(site_url('backoffice/pricing-rules'))->with('error', 'Aturan tidak ditemukan.');
        }

        return $this->form('edit', $rule, site_url('backoffice/pricing-rules/ubah/' . $seg), 'Ubah Aturan Harga');
    }

    // POST /backoffice/pricing-rules/ubah/{id}
    public function update(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $rule = $this->find($seg);
        if (!$rule) {
            return redirect()->to(site_url('backoffice/pricing-rules'))->with('error', 'Aturan tidak ditemukan.');
        }

        [$d, $errors] = $this->input();
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('pricing_rules')->where('id', (int) $rule['id'])->update($d);

        org_log('PRICING_UPDATED', 'pricing', 'pricing_rule', (int) $rule['id'], 'update', "Ubah aturan harga {$d['name']}", [
            'before' => array_intersect_key($rule, $d),
            'after'  => $d,
        ]);

        return redirect()->to(site_url('backoffice/pricing-rules'))->with('success', 'Aturan "' . $d['name'] . '" diperbarui. Booking lama tidak berubah.' . $this->clashNote($d, (int) $rule['id']));
    }

    // POST /backoffice/pricing-rules/toggle/{id}
    public function toggle(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $rule = $this->find($seg);
        if (!$rule) {
            return redirect()->back()->with('error', 'Aturan tidak ditemukan.');
        }

        $new = (int) $rule['is_active'] === 1 ? 0 : 1;
        $this->conn->table('pricing_rules')->where('id', (int) $rule['id'])->update(['is_active' => $new]);
        org_log('PRICING_TOGGLE', 'pricing', 'pricing_rule', (int) $rule['id'], $new ? 'enable' : 'disable', ($new ? 'Aktifkan' : 'Nonaktifkan') . " aturan harga {$rule['name']}");

        return redirect()->back()->with('success', 'Aturan "' . $rule['name'] . '" ' . ($new ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    // POST /backoffice/pricing-rules/hapus/{id}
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

        $this->conn->table('pricing_rules')->where('id', (int) $rule['id'])->delete();
        org_log('PRICING_DELETED', 'pricing', 'pricing_rule', (int) $rule['id'], 'delete', "Hapus aturan harga {$rule['name']}", ['rule' => $rule]);

        return redirect()->to(site_url('backoffice/pricing-rules'))->with('success', 'Aturan "' . $rule['name'] . '" dihapus.');
    }

    // ------------------------------------------------------------------

    private function form(string $mode, array $rule, string $action, string $title)
    {
        return view('backoffice/pricing/form', [
            'title'      => $title,
            'nav'        => 'harga',
            'mode'       => $mode,
            'rule'       => $rule,
            'action'     => $action,
            'items'      => $this->items(),
            'branches'   => $this->branches(),
            'ruleTypes'  => self::RULE_TYPES,
            'valueTypes' => self::VALUE_TYPES,
        ]);
    }

    private function input(): array
    {
        $p = $this->request->getPost();

        $itemId = (int) ($p['catalog_item_id'] ?? 0);
        $branch = (int) ($p['branch_id'] ?? 0);
        $name   = trim((string) ($p['name'] ?? ''));
        $rtype  = (string) ($p['rule_type'] ?? '');
        $vtype  = (string) ($p['value_type'] ?? '');
        $val    = cat_num_or_null($p['price_value'] ?? '');
        $dow    = ($p['day_of_week'] ?? '') !== '' ? (int) $p['day_of_week'] : null;
        $sd     = ($p['start_date'] ?? '') !== '' ? cat_parse_date($p['start_date']) : null;
        $ed     = ($p['end_date'] ?? '') !== '' ? cat_parse_date($p['end_date']) : null;
        $st     = ($p['start_time'] ?? '') !== '' ? cat_parse_time($p['start_time']) : null;
        $et     = ($p['end_time'] ?? '') !== '' ? cat_parse_time($p['end_time']) : null;
        $minD   = ($p['min_duration'] ?? '') !== '' ? cat_num_or_null($p['min_duration']) : null;
        $maxD   = ($p['max_duration'] ?? '') !== '' ? cat_num_or_null($p['max_duration']) : null;
        $minQ   = ($p['min_qty'] ?? '') !== '' ? cat_num_or_null($p['min_qty']) : null;
        $maxQ   = ($p['max_qty'] ?? '') !== '' ? cat_num_or_null($p['max_qty']) : null;
        $prio   = (int) ($p['priority'] ?? 0);

        $errors = [];

        if (!$itemId || !$this->conn->table('catalog_items')->where('id', $itemId)->where('deleted_at', null)->countAllResults()) {
            $errors[] = 'Pilih item katalog.';
        }
        if ($branch > 0 && !$this->conn->table('branches')->where('id', $branch)->countAllResults()) {
            $errors[] = 'Cabang tidak ditemukan.';
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $errors[] = 'Nama aturan 2–120 karakter.';
        }
        if (!isset(self::RULE_TYPES[$rtype])) {
            $errors[] = 'Tipe aturan tidak valid.';
        }
        if (!isset(self::VALUE_TYPES[$vtype])) {
            $errors[] = 'Cara hitung tidak valid.';
        } elseif ($rtype === 'OVERRIDE' && $vtype !== 'UNIT_PRICE') {
            $errors[] = 'Override harga memakai cara hitung "Harga satuan".';
        } elseif ($rtype !== 'OVERRIDE' && $vtype === 'UNIT_PRICE') {
            $errors[] = 'Surcharge/diskon memakai Persen atau Nominal tetap.';
        }
        if ($val === null || $val < 0 || $val > 999999999999) {
            $errors[] = 'Nilai harus angka nol atau lebih.';
        } else {
            if ($vtype === 'UNIT_PRICE' && $val <= 0) {
                $errors[] = 'Harga satuan harus lebih dari 0.';
            }
            if ($vtype === 'PERCENT') {
                if ($val <= 0) {
                    $errors[] = 'Persentase harus lebih dari 0.';
                }
                if ($rtype === 'DISCOUNT' && $val > 100) {
                    $errors[] = 'Diskon persen tidak boleh lebih dari 100.';
                }
                if ($rtype === 'SURCHARGE' && $val > 1000) {
                    $errors[] = 'Surcharge persen terlalu besar (maks 1000).';
                }
            }
        }
        if ($dow !== null && ($dow < 1 || $dow > 7)) {
            $errors[] = 'Hari harus 1–7 (Senin–Minggu).';
        }
        if (($p['start_date'] ?? '') !== '' && !$sd) {
            $errors[] = 'Tanggal mulai tidak valid.';
        }
        if (($p['end_date'] ?? '') !== '' && !$ed) {
            $errors[] = 'Tanggal akhir tidak valid.';
        }
        if ($sd && $ed && $ed < $sd) {
            $errors[] = 'Tanggal akhir tidak boleh sebelum tanggal mulai.';
        }
        if (($st === null) !== ($et === null)) {
            $errors[] = 'Jam mulai dan jam selesai harus diisi bersamaan.';
        } elseif ($st && $et && $et <= $st) {
            $errors[] = 'Jam selesai harus setelah jam mulai.';
        }
        foreach ([['Durasi minimum', $minD], ['Durasi maksimum', $maxD], ['Qty minimum', $minQ], ['Qty maksimum', $maxQ]] as [$lbl, $v]) {
            if ($v !== null && ($v < 0 || $v > 1000000)) {
                $errors[] = $lbl . ' tidak valid.';
            }
        }
        if ($minD !== null && $maxD !== null && $minD > $maxD) {
            $errors[] = 'Durasi minimum tidak boleh melebihi maksimum.';
        }
        if ($minQ !== null && $maxQ !== null && $minQ > $maxQ) {
            $errors[] = 'Qty minimum tidak boleh melebihi maksimum.';
        }
        if ($prio < -1000 || $prio > 1000) {
            $errors[] = 'Prioritas harus antara -1000 dan 1000.';
        }

        return [[
            'catalog_item_id' => $itemId,
            'branch_id'       => $branch > 0 ? $branch : null,
            'name'            => $name,
            'rule_type'       => $rtype,
            'day_of_week'     => $dow,
            'start_date'      => $sd,
            'end_date'        => $ed,
            'start_time'      => $st,
            'end_time'        => $et,
            'min_duration'    => $minD,
            'max_duration'    => $maxD,
            'min_qty'         => $minQ,
            'max_qty'         => $maxQ,
            'value_type'      => $vtype,
            'price_value'     => $val ?? 0,
            'priority'        => $prio,
            'is_active'       => !empty($p['is_active']) ? 1 : 0,
        ], $errors];
    }

    /** Peringatan bila ada aturan aktif lain (item, tipe, prioritas sama) yang jendelanya beririsan. */
    private function clashNote(array $d, int $selfId): string
    {
        if (!$d['is_active']) {
            return '';
        }
        $others = $this->conn->table('pricing_rules')->where('catalog_item_id', $d['catalog_item_id'])
            ->where('rule_type', $d['rule_type'])->where('priority', $d['priority'])->where('is_active', 1)->where('id !=', $selfId)
            ->get()->getResultArray();

        $n = 0;
        foreach ($others as $o) {
            $dayOk  = $o['day_of_week'] === null || $d['day_of_week'] === null || (int) $o['day_of_week'] === (int) $d['day_of_week'];
            $dateOk = ($o['end_date'] === null || $d['start_date'] === null || $o['end_date'] >= $d['start_date'])
                   && ($d['end_date'] === null || $o['start_date'] === null || $d['end_date'] >= $o['start_date']);
            if ($dayOk && $dateOk) {
                $n++;
            }
        }
        return $n > 0 ? " Perhatian: ada {$n} aturan aktif lain dengan item, tipe, dan prioritas sama yang jendelanya beririsan. Beri prioritas berbeda agar urutannya jelas." : '';
    }

    // ------------------------------------------------------------------
    // Simulator (estimasi)
    // ------------------------------------------------------------------

    /**
     * Estimasi harga berdasarkan aturan aktif. Asumsi: prioritas lebih besar dievaluasi lebih dulu;
     * OVERRIDE terkuat menggantikan harga satuan, lalu SURCHARGE/DISCOUNT diterapkan berurutan;
     * kondisi jam diabaikan untuk satuan hari/malam. Engine checkout tetap acuan harga final.
     */
    private function simulate(array $g): array
    {
        $out = ['error' => null, 'rows' => [], 'total' => 0.0, 'item' => null, 'units' => 0];

        $item = $this->conn->table('catalog_items')->where('id', (int) $g['sim_item'])->where('deleted_at', null)->get()->getRowArray();
        $start = cat_parse_date($g['sim_start'] ?? null);
        $end   = cat_parse_date($g['sim_end'] ?? null);
        $qty   = cat_num_or_null($g['sim_qty'] ?? '1');
        $branch = (int) ($g['sim_branch'] ?? 0);

        if (!$item || !$start || !$end || $qty === null || $qty <= 0 || $qty > 100000) {
            $out['error'] = 'Lengkapi item, tanggal, dan qty dengan benar.';
            return $out;
        }
        if ($end < $start) {
            $out['error'] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
            return $out;
        }

        $perDay = in_array($item['pricing_unit'], ['DAY', 'NIGHT'], true);
        $units  = $perDay ? max(1, (int) round((strtotime($end) - strtotime($start)) / 86400)) : 1;
        $out['item']  = $item;
        $out['units'] = $units;
        $out['perDay'] = $perDay;

        $q = $this->conn->table('pricing_rules')->where('catalog_item_id', (int) $item['id'])->where('is_active', 1);
        $q->groupStart()->where('branch_id', null);
        if ($branch > 0) {
            $q->orWhere('branch_id', $branch);
        }
        $q->groupEnd();
        $rules = $q->orderBy('priority', 'DESC')->orderBy('id')->get()->getResultArray();

        $base = (float) $item['base_price'];

        for ($i = 0; $i < $units; $i++) {
            $date = date('Y-m-d', strtotime($start . " +{$i} days"));
            $dow  = (int) date('N', strtotime($date));
            $unit = $base;
            $applied = [];

            $matched = [];
            foreach ($rules as $r) {
                if ($r['day_of_week'] !== null && (int) $r['day_of_week'] !== $dow) {
                    continue;
                }
                if ($r['start_date'] !== null && $date < $r['start_date']) {
                    continue;
                }
                if ($r['end_date'] !== null && $date > $r['end_date']) {
                    continue;
                }
                if ($r['min_duration'] !== null && $units < (float) $r['min_duration']) {
                    continue;
                }
                if ($r['max_duration'] !== null && $units > (float) $r['max_duration']) {
                    continue;
                }
                if ($r['min_qty'] !== null && $qty < (float) $r['min_qty']) {
                    continue;
                }
                if ($r['max_qty'] !== null && $qty > (float) $r['max_qty']) {
                    continue;
                }
                $matched[] = $r;
            }

            foreach ($matched as $r) {
                if ($r['rule_type'] === 'OVERRIDE') {
                    $unit = (float) $r['price_value'];
                    $applied[] = $r['name'] . ' (override ' . cat_rp($r['price_value']) . ')';
                    break; // override terkuat saja
                }
            }
            foreach ($matched as $r) {
                if ($r['rule_type'] === 'OVERRIDE') {
                    continue;
                }
                $sign = $r['rule_type'] === 'DISCOUNT' ? -1 : 1;
                if ($r['value_type'] === 'PERCENT') {
                    $unit += $sign * $unit * ((float) $r['price_value'] / 100);
                    $applied[] = $r['name'] . ' (' . ($sign > 0 ? '+' : '-') . cat_num($r['price_value']) . '%)';
                } else {
                    $unit += $sign * (float) $r['price_value'];
                    $applied[] = $r['name'] . ' (' . ($sign > 0 ? '+' : '-') . cat_rp($r['price_value']) . ')';
                }
            }

            $unit = max(0.0, round($unit, 2));
            $line = round($unit * $qty, 2);
            $out['rows'][] = ['date' => $date, 'dow' => $dow, 'unit' => $unit, 'applied' => $applied, 'line' => $line];
            $out['total'] += $line;
        }

        return $out;
    }

    private function conditions(array $r): string
    {
        $parts = [];
        if ($r['day_of_week'] !== null) {
            $parts[] = cat_day($r['day_of_week']);
        }
        if ($r['start_date'] || $r['end_date']) {
            $parts[] = ($r['start_date'] ?: '…') . ' s/d ' . ($r['end_date'] ?: '…');
        }
        if ($r['start_time']) {
            $parts[] = cat_time($r['start_time']) . '–' . cat_time($r['end_time']);
        }
        if ($r['min_duration'] !== null || $r['max_duration'] !== null) {
            $parts[] = 'durasi ' . ($r['min_duration'] !== null ? '≥' . cat_num($r['min_duration']) : '') . ($r['max_duration'] !== null ? ' ≤' . cat_num($r['max_duration']) : '');
        }
        if ($r['min_qty'] !== null || $r['max_qty'] !== null) {
            $parts[] = 'qty ' . ($r['min_qty'] !== null ? '≥' . cat_num($r['min_qty']) : '') . ($r['max_qty'] !== null ? ' ≤' . cat_num($r['max_qty']) : '');
        }
        return $parts ? implode(' · ', $parts) : 'Selalu berlaku';
    }

    private function valueLabel(array $r): string
    {
        $sign = $r['rule_type'] === 'DISCOUNT' ? '−' : ($r['rule_type'] === 'SURCHARGE' ? '+' : '');
        return $r['value_type'] === 'PERCENT' ? $sign . cat_num($r['price_value']) . '%' : $sign . cat_rp($r['price_value']);
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        return $id ? ($this->conn->table('pricing_rules')->where('id', (int) $id)->get()->getRowArray() ?: null) : null;
    }

    private function items(): array
    {
        return $this->conn->table('catalog_items')->select('id, name, sku, base_price, pricing_unit')->where('deleted_at', null)->orderBy('name')->get()->getResultArray();
    }

    private function branches(): array
    {
        return $this->conn->table('branches')->select('id, branch_name')->where('is_active', 1)->orderBy('branch_name')->get()->getResultArray();
    }

    private function canManage(): bool
    {
        return org_is_global() && (admin_can('pricing.manage') || admin_can('product.manage'));
    }

    private function guard()
    {
        if (!$this->canManage()) {
            return redirect()->to(site_url('backoffice/pricing-rules'))->with('error', 'Hanya akun pusat dengan izin kelola harga yang boleh mengubah aturan harga.');
        }
        return null;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form', 'cat']);
        $this->conn = db_connect();
    }
}
