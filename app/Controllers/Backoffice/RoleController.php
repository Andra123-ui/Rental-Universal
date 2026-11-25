<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * SEC-01 — Role
 * Role sistem (is_system=1) dilindungi dari hapus dan slug-nya tidak bisa diganti.
 * Role Owner hanya boleh diubah oleh Owner. Hanya akun pusat yang boleh mengelola role.
 * Customer tidak memakai role internal.
 */
class RoleController extends BaseController
{
    private $conn;

    // GET /backoffice/roles
    public function index()
    {
        $this->boot();

        $rows = $this->conn->table('roles r')
            ->select('r.*,
                (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.deleted_at IS NULL) AS user_n,
                (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id AND rp.allowed = 1) AS perm_n', false)
            ->orderBy('r.is_system', 'DESC')->orderBy('r.name')->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['enc']      = id_encode((int) $r['id']);
            $r['is_owner'] = $r['slug'] === 'owner';
            $r['can_edit'] = $this->canEdit($r);
            $r['can_delete'] = $r['can_edit'] && (int) $r['is_system'] === 0 && (int) $r['user_n'] === 0;
        }
        unset($r);

        return view('backoffice/roles/index', [
            'title' => 'Role',
            'nav'   => 'role',
            'rows'  => $rows,
            'canPermissions' => admin_can('permission.manage'),
        ]);
    }

    // GET /backoffice/roles/baru
    public function create()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        return view('backoffice/roles/form', [
            'title'  => 'Tambah Role',
            'nav'    => 'role',
            'mode'   => 'create',
            'role'   => ['name' => '', 'slug' => '', 'description' => '', 'is_system' => 0],
            'action' => site_url('backoffice/roles/simpan'),
        ]);
    }

    // POST /backoffice/roles/simpan
    public function store()
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        [$d, $errors] = $this->input(null, false);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('roles')->insert($d + ['is_system' => 0]);
        $id = (int) $this->conn->insertID();

        org_log('ROLE_CREATED', 'security', 'role', $id, 'create', "Buat role {$d['slug']}");

        return redirect()->to(site_url('backoffice/permissions'))->with('success', "Role {$d['name']} dibuat. Atur hak aksesnya di matriks di bawah.");
    }

    // GET /backoffice/roles/ubah/{id}
    public function edit(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $role = $this->find($seg);
        if (!$role || !$this->canEdit($role)) {
            return redirect()->to(site_url('backoffice/roles'))->with('error', 'Role tidak ditemukan atau tidak boleh Anda ubah.');
        }

        return view('backoffice/roles/form', [
            'title'  => 'Ubah Role',
            'nav'    => 'role',
            'mode'   => 'edit',
            'role'   => $role,
            'action' => site_url('backoffice/roles/ubah/' . $seg),
        ]);
    }

    // POST /backoffice/roles/ubah/{id}
    public function update(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $role = $this->find($seg);
        if (!$role || !$this->canEdit($role)) {
            return redirect()->to(site_url('backoffice/roles'))->with('error', 'Role tidak ditemukan atau tidak boleh Anda ubah.');
        }

        [$d, $errors] = $this->input((int) $role['id'], (int) $role['is_system'] === 1, $role['slug']);
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('roles')->where('id', (int) $role['id'])->update($d);

        org_log('ROLE_UPDATED', 'security', 'role', (int) $role['id'], 'update', "Ubah role {$role['slug']}", [
            'before' => ['name' => $role['name'], 'slug' => $role['slug'], 'description' => $role['description']],
            'after'  => $d,
        ]);

        return redirect()->to(site_url('backoffice/roles'))->with('success', 'Role ' . $d['name'] . ' diperbarui.');
    }

    // POST /backoffice/roles/hapus/{id}
    public function delete(string $seg)
    {
        $this->boot();
        if ($r = $this->guard()) {
            return $r;
        }

        $role = $this->find($seg);
        if (!$role || !$this->canEdit($role)) {
            return redirect()->back()->with('error', 'Role tidak ditemukan atau tidak boleh Anda ubah.');
        }
        if ((int) $role['is_system'] === 1) {
            return redirect()->back()->with('error', 'Role sistem tidak bisa dihapus.');
        }

        $users = $this->conn->table('users')->where('role_id', (int) $role['id'])->where('deleted_at', null)->countAllResults();
        if ($users > 0) {
            return redirect()->back()->with('error', "Role masih dipakai {$users} user. Pindahkan user ke role lain dulu.");
        }

        $this->conn->transBegin();
        try {
            $this->conn->table('role_permissions')->where('role_id', (int) $role['id'])->delete();
            $this->conn->table('roles')->where('id', (int) $role['id'])->delete();
            $this->conn->transCommit();
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Hapus role gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Role tidak bisa dihapus (masih dirujuk data lain, mis. user yang diarsipkan).');
        }

        org_log('ROLE_DELETED', 'security', 'role', (int) $role['id'], 'delete', "Hapus role {$role['slug']}");

        return redirect()->to(site_url('backoffice/roles'))->with('success', 'Role ' . $role['name'] . ' dihapus.');
    }

    // ------------------------------------------------------------------

    private function input(?int $ignoreId, bool $lockSlug, ?string $currentSlug = null): array
    {
        $p = $this->request->getPost();

        $name = trim((string) ($p['name'] ?? ''));
        $desc = trim((string) ($p['description'] ?? ''));
        $slug = $lockSlug ? (string) $currentSlug : org_slug((string) ($p['slug'] ?? '') ?: $name);

        $errors = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors[] = 'Nama role 2–80 karakter.';
        }
        if (!preg_match('/^[a-z0-9-]{2,80}$/', $slug)) {
            $errors[] = 'Slug 2–80 karakter: huruf kecil, angka, strip.';
        } elseif (!$lockSlug) {
            if ($slug === 'owner') {
                $errors[] = 'Slug "owner" dicadangkan untuk role Owner.';
            }
            $dup = $this->conn->table('roles')->where('slug', $slug);
            if ($ignoreId) {
                $dup->where('id !=', $ignoreId);
            }
            if ($dup->countAllResults() > 0) {
                $errors[] = 'Slug sudah dipakai role lain.';
            }
        }
        if (mb_strlen($desc) > 255) {
            $errors[] = 'Deskripsi maksimal 255 karakter.';
        }

        return [['name' => $name, 'slug' => $slug, 'description' => $desc !== '' ? $desc : null], $errors];
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        return $id ? ($this->conn->table('roles')->where('id', (int) $id)->get()->getRowArray() ?: null) : null;
    }

    private function canEdit(array $role): bool
    {
        return org_is_global() && ($role['slug'] !== 'owner' || org_is_owner());
    }

    private function guard()
    {
        if (!org_is_global()) {
            return redirect()->to(site_url('backoffice/roles'))->with('error', 'Pengelolaan role hanya untuk akun pusat.');
        }
        return null;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form']);
        $this->conn = db_connect();
    }
}
