<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * PKG-01 — Package Builder
 *   GET  /backoffice/packages            daftar paket (catalog_items.item_type = PACKAGE)
 *   GET  /backoffice/packages/{id}       builder isi paket
 *
 * Paket dibuat di Produk (CAT-02); halaman ini menyusun isinya tanpa menduplikasi master.
 * Aturan: paket tidak boleh berisi dirinya sendiri, tidak boleh berisi paket lain
 * (tanpa nested sehingga tidak ada circular), komponen tidak boleh duplikat.
 * Perubahan isi paket tidak mengubah booking lama (item booking memakai snapshot).
 * Hanya akun pusat yang boleh mengubah isi paket (katalog bersifat global).
 */
class PackageController extends BaseController
{
    private $conn;

    // GET /backoffice/packages
    public function index()
    {
        $this->boot();

        $q = trim((string) $this->request->getGet('q'));

        $b = $this->conn->table('catalog_items p')
            ->select("p.id, p.sku, p.name, p.base_price, p.pricing_unit, p.status,
                (SELECT COUNT(*) FROM package_components pc WHERE pc.package_item_id = p.id) AS comp_n,
                (SELECT COALESCE(SUM(c.base_price * pc.quantity), 0) FROM package_components pc JOIN catalog_items c ON c.id = pc.component_item_id
                  WHERE pc.package_item_id = p.id AND pc.price_included = 1) AS comp_value,
                (SELECT COUNT(*) FROM booking_items bi JOIN bookings bk ON bk.id = bi.booking_id
                  WHERE bi.catalog_item_id = p.id AND bk.status IN ('PENDING','CONFIRMED','ONGOING')) AS active_bookings", false)
            ->where('p.item_type', 'PACKAGE')->where('p.deleted_at', null);

        if ($q !== '') {
            $b->groupStart()->like('p.name', $q)->orLike('p.sku', $q)->groupEnd();
        }

        $rows = $b->orderBy('p.name')->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['enc'] = id_encode((int) $r['id']);
        }
        unset($r);

        return view('backoffice/packages/index', [
            'title' => 'Paket',
            'nav'   => 'paket',
            'rows'  => $rows,
            'q'     => $q,
        ]);
    }

    // GET /backoffice/packages/{id}
    public function show(string $seg)
    {
        $this->boot();

        $pkg = $this->find($seg);
        if (!$pkg) {
            return redirect()->to(site_url('backoffice/packages'))->with('error', 'Paket tidak ditemukan.');
        }

        $pid = (int) $pkg['id'];

        // Cakupan resource untuk preview kecukupan
        $bw   = org_branch_id() ? ' AND r.branch_id = ' . (int) org_branch_id() : '';

        $comps = $this->conn->query(
            "SELECT pc.*, c.name, c.sku, c.item_type, c.rental_mode, c.base_price, c.pricing_unit, c.status AS item_status, c.deleted_at,
                    (SELECT COALESCE(SUM(COALESCE(r.capacity, 1)), 0) FROM resources r
                      WHERE r.catalog_item_id = c.id AND r.deleted_at IS NULL AND r.status = 'AVAILABLE'$bw) AS stock
               FROM package_components pc
               JOIN catalog_items c ON c.id = pc.component_item_id
              WHERE pc.package_item_id = ?
              ORDER BY pc.sort_order, pc.id", [$pid])->getResultArray();

        $included = 0.0;
        $addon    = 0;
        $short    = 0;
        foreach ($comps as &$c) {
            $c['enc']   = id_encode((int) $c['id']);
            $c['enough'] = (float) $c['stock'] >= (float) $c['quantity'];
            $c['line']  = (float) $c['base_price'] * (float) $c['quantity'];
            if ((int) $c['price_included'] === 1) {
                $included += $c['line'];
            } else {
                $addon++;
            }
            if (!$c['enough'] || $c['item_status'] !== 'ACTIVE' || $c['deleted_at']) {
                $short++;
            }
        }
        unset($c);

        $candidates = $this->conn->query(
            "SELECT c.id, c.name, c.sku, c.item_type FROM catalog_items c
              WHERE c.deleted_at IS NULL AND c.status = 'ACTIVE' AND c.item_type <> 'PACKAGE' AND c.id <> ?
                AND c.id NOT IN (SELECT component_item_id FROM package_components WHERE package_item_id = ?)
              ORDER BY c.name", [$pid, $pid])->getResultArray();

        $activeBookings = (int) ($this->conn->query(
            "SELECT COUNT(*) n FROM booking_items bi JOIN bookings bk ON bk.id = bi.booking_id
              WHERE bi.catalog_item_id = ? AND bk.status IN ('PENDING','CONFIRMED','ONGOING')", [$pid])->getRow('n') ?? 0);

        return view('backoffice/packages/show', [
            'title'      => 'Paket: ' . $pkg['name'],
            'nav'        => 'paket',
            'seg'        => $seg,
            'pkg'        => $pkg,
            'comps'      => $comps,
            'candidates' => $candidates,
            'included'   => $included,
            'addon'      => $addon,
            'short'      => $short,
            'activeBookings' => $activeBookings,
            'canEdit'    => $this->canEdit(),
        ]);
    }

    // POST /backoffice/packages/{id}/komponen
    public function addComponent(string $seg)
    {
        $this->boot();
        if ($r = $this->guard($seg, $pkg)) {
            return $r;
        }

        $p     = $this->request->getPost();
        $cid   = (int) ($p['component_item_id'] ?? 0);
        $qty   = cat_num_or_null($p['quantity'] ?? '');
        $notes = trim((string) ($p['notes'] ?? ''));

        $comp = $cid ? $this->conn->table('catalog_items')->where('id', $cid)->where('deleted_at', null)->get()->getRowArray() : null;

        $errors = [];
        if (!$comp) {
            $errors[] = 'Pilih item komponen.';
        } elseif ((int) $comp['id'] === (int) $pkg['id']) {
            $errors[] = 'Paket tidak boleh berisi dirinya sendiri.';
        } elseif ($comp['item_type'] === 'PACKAGE') {
            $errors[] = 'Paket tidak boleh berisi paket lain (tidak mendukung nested package).';
        } elseif ($this->conn->table('package_components')->where('package_item_id', (int) $pkg['id'])->where('component_item_id', $cid)->countAllResults() > 0) {
            $errors[] = 'Item ini sudah menjadi komponen paket.';
        }
        if ($qty === null || $qty <= 0 || $qty > 10000) {
            $errors[] = 'Jumlah komponen harus lebih dari 0.';
        }
        if (mb_strlen($notes) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $next = (int) ($this->conn->table('package_components')->selectMax('sort_order', 'm')->where('package_item_id', (int) $pkg['id'])->get()->getRow('m') ?? 0) + 1;

        $this->conn->table('package_components')->insert([
            'package_item_id'   => (int) $pkg['id'],
            'component_item_id' => $cid,
            'quantity'          => $qty,
            'is_required'       => !empty($p['is_required']) ? 1 : 0,
            'price_included'    => !empty($p['price_included']) ? 1 : 0,
            'sort_order'        => $next,
            'notes'             => $notes !== '' ? $notes : null,
        ]);

        org_log('PACKAGE_COMPONENT_ADD', 'catalog', 'catalog_item', (int) $pkg['id'], 'add_component', "Tambah komponen {$comp['name']} ×" . cat_num($qty) . " ke paket {$pkg['name']}");

        return redirect()->to(site_url('backoffice/packages/' . $seg))->with('success', "{$comp['name']} ditambahkan ke paket.");
    }

    // POST /backoffice/packages/{id}/simpan
    public function save(string $seg)
    {
        $this->boot();
        if ($r = $this->guard($seg, $pkg)) {
            return $r;
        }

        $rows = (array) $this->request->getPost('c');
        $existing = $this->conn->table('package_components')->where('package_item_id', (int) $pkg['id'])->get()->getResultArray();

        $errors  = [];
        $updates = [];
        foreach ($existing as $e) {
            $in = $rows[$e['id']] ?? null;
            if (!is_array($in)) {
                continue;
            }
            $qty   = cat_num_or_null($in['quantity'] ?? '');
            $sort  = (int) ($in['sort_order'] ?? 0);
            $notes = trim((string) ($in['notes'] ?? ''));
            if ($qty === null || $qty <= 0 || $qty > 10000) {
                $errors[] = 'Jumlah komponen #' . $e['id'] . ' harus lebih dari 0.';
                continue;
            }
            if (mb_strlen($notes) > 255) {
                $errors[] = 'Catatan komponen #' . $e['id'] . ' maksimal 255 karakter.';
                continue;
            }
            $updates[(int) $e['id']] = [
                'quantity'       => $qty,
                'is_required'    => !empty($in['is_required']) ? 1 : 0,
                'price_included' => !empty($in['price_included']) ? 1 : 0,
                'sort_order'     => max(0, min(9999, $sort)),
                'notes'          => $notes !== '' ? $notes : null,
            ];
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->transBegin();
        try {
            foreach ($updates as $id => $u) {
                $this->conn->table('package_components')->where('id', $id)->where('package_item_id', (int) $pkg['id'])->update($u);
            }
            $this->conn->transCommit();
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Simpan paket gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Perubahan paket gagal disimpan.');
        }

        org_log('PACKAGE_UPDATED', 'catalog', 'catalog_item', (int) $pkg['id'], 'update', "Ubah isi paket {$pkg['name']} (" . count($updates) . ' komponen)');

        return redirect()->to(site_url('backoffice/packages/' . $seg))->with('success', 'Isi paket disimpan.');
    }

    // POST /backoffice/packages/{id}/komponen/{cid}/hapus
    public function removeComponent(string $seg, string $cseg)
    {
        $this->boot();
        if ($r = $this->guard($seg, $pkg)) {
            return $r;
        }

        $cid = id_decode($cseg);
        $row = $cid ? $this->conn->table('package_components')->where('id', (int) $cid)->where('package_item_id', (int) $pkg['id'])->get()->getRowArray() : null;
        if (!$row) {
            return redirect()->back()->with('error', 'Komponen tidak ditemukan.');
        }

        $this->conn->table('package_components')->where('id', (int) $row['id'])->delete();
        org_log('PACKAGE_COMPONENT_REMOVE', 'catalog', 'catalog_item', (int) $pkg['id'], 'remove_component', "Hapus komponen #{$row['component_item_id']} dari paket {$pkg['name']}");

        return redirect()->to(site_url('backoffice/packages/' . $seg))->with('success', 'Komponen dihapus dari paket.');
    }

    // ------------------------------------------------------------------

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        return $id ? ($this->conn->table('catalog_items')->where('id', (int) $id)->where('item_type', 'PACKAGE')->where('deleted_at', null)->get()->getRowArray() ?: null) : null;
    }

    /** Validasi akses tulis + muat paket. Mengembalikan redirect bila ditolak. */
    private function guard(string $seg, &$pkg)
    {
        if (!$this->canEdit()) {
            return redirect()->back()->with('error', 'Hanya akun pusat dengan izin kelola produk yang boleh mengubah isi paket.');
        }
        $pkg = $this->find($seg);
        if (!$pkg) {
            return redirect()->to(site_url('backoffice/packages'))->with('error', 'Paket tidak ditemukan.');
        }
        return null;
    }

    private function canEdit(): bool
    {
        return org_is_global() && admin_can('product.manage');
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form', 'cat']);
        $this->conn = db_connect();
    }
}
