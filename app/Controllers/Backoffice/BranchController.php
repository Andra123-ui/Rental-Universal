<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * ORG-01 — Cabang / Lokasi
 * Hanya akun pusat (tanpa branch_id) yang boleh mengubah cabang.
 * Cabang yang pernah dipakai tidak di-hard-delete; hanya diaktif/nonaktifkan.
 */
class BranchController extends BaseController
{
    private $conn;

    // GET /backoffice/branches
    public function index()
    {
        $this->boot();

        $q = $this->conn->table('branches br')
            ->select('br.*,
                (SELECT COUNT(*) FROM resources r WHERE r.branch_id = br.id AND r.deleted_at IS NULL) AS res_n,
                (SELECT COUNT(*) FROM bookings b WHERE b.branch_id = br.id) AS book_n,
                (SELECT COUNT(*) FROM users u WHERE u.branch_id = br.id AND u.deleted_at IS NULL) AS user_n', false);

        if (!org_is_global()) {
            $q->where('br.id', org_branch_id());
        }

        $rows = $q->orderBy('br.is_active', 'DESC')->orderBy('br.branch_name')->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['enc'] = id_encode((int) $r['id']);
        }
        unset($r);

        return view('backoffice/branches/index', [
            'title'     => 'Cabang / Lokasi',
            'nav'       => 'cabang',
            'rows'      => $rows,
            'canManage' => org_is_global(),
            'zones'     => org_timezones(),
        ]);
    }

    // GET /backoffice/branches/baru
    public function create()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        return view('backoffice/branches/form', [
            'title'  => 'Tambah Cabang',
            'nav'    => 'cabang',
            'mode'   => 'create',
            'branch' => ['branch_code' => '', 'branch_name' => '', 'phone' => '', 'address' => '', 'timezone' => '', 'is_active' => 1],
            'action' => site_url('backoffice/branches/simpan'),
            'zones'  => org_timezones(),
        ]);
    }

    // POST /backoffice/branches/simpan
    public function store()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        [$d, $errors] = $this->input(null);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $biz = $this->conn->table('business_profiles')->select('id')->orderBy('id')->get(1)->getRowArray();
        if (!$biz) {
            return redirect()->back()->withInput()->with('error', 'Profil usaha belum ada. Isi dulu di Pengaturan > Profil Usaha.');
        }

        $this->conn->table('branches')->insert($d + ['business_id' => (int) $biz['id']]);
        $id = (int) $this->conn->insertID();

        org_log('BRANCH_CREATED', 'organization', 'branch', $id, 'create', "Tambah cabang {$d['branch_code']} — {$d['branch_name']}");

        return redirect()->to(site_url('backoffice/branches'))->with('success', 'Cabang ' . $d['branch_name'] . ' ditambahkan.');
    }

    // GET /backoffice/branches/ubah/{id}
    public function edit(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $branch = $this->find($seg);
        if (!$branch) {
            return redirect()->to(site_url('backoffice/branches'))->with('error', 'Cabang tidak ditemukan.');
        }

        return view('backoffice/branches/form', [
            'title'  => 'Ubah Cabang',
            'nav'    => 'cabang',
            'mode'   => 'edit',
            'branch' => $branch,
            'action' => site_url('backoffice/branches/ubah/' . $seg),
            'zones'  => org_timezones(),
        ]);
    }

    // POST /backoffice/branches/ubah/{id}
    public function update(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $branch = $this->find($seg);
        if (!$branch) {
            return redirect()->to(site_url('backoffice/branches'))->with('error', 'Cabang tidak ditemukan.');
        }

        [$d, $errors] = $this->input((int) $branch['id']);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        if ((int) $d['is_active'] === 0 && (int) $branch['is_active'] === 1 && ($n = $this->activeBookings((int) $branch['id'])) > 0) {
            return redirect()->back()->withInput()->with('error', "Cabang masih punya {$n} booking aktif (pending/confirmed/ongoing); selesaikan dulu sebelum menonaktifkan.");
        }

        $this->conn->table('branches')->where('id', (int) $branch['id'])->update($d);

        org_log('BRANCH_UPDATED', 'organization', 'branch', (int) $branch['id'], 'update', "Ubah cabang {$d['branch_code']}", [
            'before' => array_intersect_key($branch, $d),
            'after'  => $d,
        ]);

        return redirect()->to(site_url('backoffice/branches'))->with('success', 'Cabang ' . $d['branch_name'] . ' diperbarui.');
    }

    // POST /backoffice/branches/status/{id}
    public function status(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $branch = $this->find($seg);
        if (!$branch) {
            return redirect()->to(site_url('backoffice/branches'))->with('error', 'Cabang tidak ditemukan.');
        }

        $new = (int) $branch['is_active'] === 1 ? 0 : 1;

        if ($new === 0 && ($n = $this->activeBookings((int) $branch['id'])) > 0) {
            return redirect()->back()->with('error', "Cabang masih punya {$n} booking aktif (pending/confirmed/ongoing); selesaikan dulu sebelum menonaktifkan.");
        }

        $this->conn->table('branches')->where('id', (int) $branch['id'])->update(['is_active' => $new]);

        org_log('BRANCH_STATUS', 'organization', 'branch', (int) $branch['id'], $new ? 'activate' : 'deactivate',
            ($new ? 'Aktifkan' : 'Nonaktifkan') . " cabang {$branch['branch_code']}");

        return redirect()->back()->with('success', 'Cabang ' . $branch['branch_name'] . ($new ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    // ------------------------------------------------------------------

    private function input(?int $ignoreId): array
    {
        $p = $this->request->getPost();

        $code = strtoupper(trim((string) ($p['branch_code'] ?? '')));
        $name = trim((string) ($p['branch_name'] ?? ''));
        $phone = trim((string) ($p['phone'] ?? ''));
        $addr = trim((string) ($p['address'] ?? ''));
        $tz   = trim((string) ($p['timezone'] ?? ''));

        $errors = [];

        if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $code)) {
            $errors[] = 'Kode cabang 2–30 karakter: huruf besar, angka, strip, atau garis bawah.';
        } else {
            $dup = $this->conn->table('branches')->where('branch_code', $code);
            if ($ignoreId) {
                $dup->where('id !=', $ignoreId);
            }
            if ($dup->countAllResults() > 0) {
                $errors[] = 'Kode cabang sudah dipakai.';
            }
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Nama cabang 2–150 karakter.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $phone)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }
        if (mb_strlen($addr) > 1000) {
            $errors[] = 'Alamat maksimal 1000 karakter.';
        }
        if ($tz !== '' && !isset(org_timezones()[$tz])) {
            $errors[] = 'Zona waktu tidak valid.';
        }

        return [[
            'branch_code' => $code,
            'branch_name' => $name,
            'phone'       => $phone !== '' ? $phone : null,
            'address'     => $addr !== '' ? $addr : null,
            'timezone'    => $tz !== '' ? $tz : null,
            'is_active'   => !empty($p['is_active']) ? 1 : 0,
        ], $errors];
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        return $id ? ($this->conn->table('branches')->where('id', (int) $id)->get()->getRowArray() ?: null) : null;
    }

    private function activeBookings(int $branchId): int
    {
        return $this->conn->table('bookings')->where('branch_id', $branchId)
            ->whereIn('status', ['PENDING', 'CONFIRMED', 'ONGOING'])->countAllResults();
    }

    private function guard()
    {
        if (!org_is_global()) {
            return redirect()->to(site_url('backoffice/branches'))
                ->with('error', 'Akun cabang hanya dapat melihat data cabang. Pengelolaan dilakukan oleh akun pusat.');
        }
        return null;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form']);
        $this->conn = db_connect();
    }
}
