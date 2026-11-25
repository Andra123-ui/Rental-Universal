<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * USR-01 — User Internal (Owner / Admin / Staff)
 *
 * Aturan keamanan:
 *  - Hanya Owner yang boleh membuat / mengubah / menonaktifkan user ber-role Owner.
 *  - Non-owner hanya boleh memberi role yang seluruh permission-nya juga dimiliki dirinya
 *    (tidak bisa menaikkan hak akses lewat pemberian role).
 *  - Akun cabang hanya mengelola user di cabangnya sendiri.
 *  - User tidak bisa mengubah role / status dirinya sendiri; Owner aktif terakhir tidak bisa dinonaktifkan.
 *  - User tidak pernah di-hard-delete (histori tetap utuh); gunakan status.
 */
class UserController extends BaseController
{
    private const PER_PAGE = 20;
    private const STATUSES = ['ACTIVE', 'SUSPENDED', 'INACTIVE'];

    private $conn;

    // GET /backoffice/users
    public function index()
    {
        $this->boot();

        $g = $this->request->getGet();
        $f = [
            'q'      => mb_substr(is_string($g['q'] ?? null) ? trim($g['q']) : '', 0, 100),
            'role'   => ctype_digit((string) ($g['role'] ?? '')) ? (int) $g['role'] : 0,
            'branch' => ctype_digit((string) ($g['branch'] ?? '')) ? (int) $g['branch'] : 0,
            'status' => in_array($g['status'] ?? '', self::STATUSES, true) ? $g['status'] : '',
        ];

        $b = $this->conn->table('users u')
            ->join('roles r', 'r.id = u.role_id')
            ->join('branches br', 'br.id = u.branch_id', 'left')
            ->where('u.deleted_at', null);

        if (!org_is_global()) {
            $b->where('u.branch_id', org_branch_id());
        } elseif ($f['branch'] > 0) {
            $b->where('u.branch_id', $f['branch']);
        }
        if ($f['role'] > 0) {
            $b->where('u.role_id', $f['role']);
        }
        if ($f['status'] !== '') {
            $b->where('u.status', $f['status']);
        }
        if ($f['q'] !== '') {
            $b->groupStart()->like('u.name', $f['q'])->orLike('u.username', $f['q'])->orLike('u.email', $f['q'])->groupEnd();
        }

        $total = (clone $b)->countAllResults();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) ($this->request->getGet('page') ?? 1)), $pages);

        $rows = $b->select('u.id, u.name, u.username, u.email, u.phone, u.status, u.last_login_at, u.role_id, u.branch_id,
                            r.name AS role_name, r.slug AS role_slug, br.branch_name')
            ->orderBy('u.status', 'ASC')->orderBy('u.name')
            ->limit(self::PER_PAGE, ($page - 1) * self::PER_PAGE)->get()->getResultArray();

        $me = (int) session()->get('admin_id');
        foreach ($rows as &$r) {
            $r['enc']      = id_encode((int) $r['id']);
            $r['is_me']    = (int) $r['id'] === $me;
            $r['can_edit'] = $this->canTouch($r);
        }
        unset($r);

        $get = $this->request->getGet();
        unset($get['page']);

        return view('backoffice/users/index', [
            'title'   => 'User Internal',
            'nav'     => 'user',
            'rows'    => $rows,
            'f'       => $f,
            'total'   => $total,
            'page'    => $page,
            'pages'   => $pages,
            'roles'   => $this->conn->table('roles')->select('id, name')->orderBy('name')->get()->getResultArray(),
            'branches' => org_is_global() ? $this->conn->table('branches')->select('id, branch_name')->orderBy('branch_name')->get()->getResultArray() : [],
            'statuses' => self::STATUSES,
            'newPass'  => session()->getFlashdata('new_password'),
            'newPassUser' => session()->getFlashdata('new_password_user'),
            'pageUrl'  => static fn (int $p): string => current_url() . '?' . http_build_query(array_merge($get, ['page' => $p])),
        ]);
    }

    // GET /backoffice/users/baru
    public function create()
    {
        $this->boot();

        return $this->form('create', [
            'name' => '', 'username' => '', 'email' => '', 'phone' => '',
            'role_id' => 0, 'branch_id' => org_branch_id() ?: 0, 'status' => 'ACTIVE',
        ], site_url('backoffice/users/simpan'), 'Tambah User');
    }

    // POST /backoffice/users/simpan
    public function store()
    {
        $this->boot();

        [$d, $errors] = $this->input(null, 'create');

        $pass  = (string) $this->request->getPost('password');
        $pass2 = (string) $this->request->getPost('password_confirm');
        if ($msg = $this->passwordError($pass, $pass2)) {
            $errors[] = $msg;
        }

        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('users')->insert($d + ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
        $id = (int) $this->conn->insertID();

        org_log('USER_CREATED', 'user', 'user', $id, 'create', "Buat user {$d['username']} (role #{$d['role_id']})");

        return redirect()->to(site_url('backoffice/users'))->with('success', "User {$d['username']} dibuat.");
    }

    // GET /backoffice/users/ubah/{id}
    public function edit(string $seg)
    {
        $this->boot();

        $u = $this->find($seg);
        if (!$u || !$this->canTouch($u)) {
            return redirect()->to(site_url('backoffice/users'))->with('error', 'User tidak ditemukan atau tidak boleh Anda ubah.');
        }

        return $this->form('edit', $u, site_url('backoffice/users/ubah/' . $seg), 'Ubah User');
    }

    // POST /backoffice/users/ubah/{id}
    public function update(string $seg)
    {
        $this->boot();

        $u = $this->find($seg);
        if (!$u || !$this->canTouch($u)) {
            return redirect()->to(site_url('backoffice/users'))->with('error', 'User tidak ditemukan atau tidak boleh Anda ubah.');
        }

        $isMe = (int) $u['id'] === (int) session()->get('admin_id');

        // Role / status diri sendiri tidak boleh diubah (field disabled tidak ikut terkirim)
        $force = $isMe ? ['role_id' => (int) $u['role_id'], 'status' => $u['status']] : [];
        [$d, $errors] = $this->input((int) $u['id'], 'edit', $force);

        if (!$errors && ($msg = $this->lastOwnerError($u, (int) $d['role_id'], $d['status']))) {
            $errors[] = $msg;
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('users')->where('id', (int) $u['id'])->update($d);

        if ($d['status'] !== 'ACTIVE' && $u['status'] === 'ACTIVE') {
            $this->revokeTokens((int) $u['id']);
        }
        if ((int) $d['role_id'] !== (int) $u['role_id']) {
            $this->revokeTokens((int) $u['id']);
        }

        if ($isMe) {
            session()->set('admin_name', $d['name']);
        }

        org_log('USER_UPDATED', 'user', 'user', (int) $u['id'], 'update', "Ubah user {$u['username']}", [
            'before' => ['role_id' => (int) $u['role_id'], 'branch_id' => $u['branch_id'], 'status' => $u['status']],
            'after'  => ['role_id' => (int) $d['role_id'], 'branch_id' => $d['branch_id'], 'status' => $d['status']],
        ]);

        return redirect()->to(site_url('backoffice/users'))->with('success', "User {$u['username']} diperbarui.");
    }

    // POST /backoffice/users/status/{id}
    public function status(string $seg)
    {
        $this->boot();

        $u = $this->find($seg);
        if (!$u || !$this->canTouch($u)) {
            return redirect()->back()->with('error', 'User tidak ditemukan atau tidak boleh Anda ubah.');
        }
        if ((int) $u['id'] === (int) session()->get('admin_id')) {
            return redirect()->back()->with('error', 'Anda tidak bisa mengubah status akun sendiri.');
        }

        $new = (string) $this->request->getPost('status');
        if (!in_array($new, self::STATUSES, true)) {
            return redirect()->back()->with('error', 'Status tidak valid.');
        }
        if ($msg = $this->lastOwnerError($u, (int) $u['role_id'], $new)) {
            return redirect()->back()->with('error', $msg);
        }

        $this->conn->table('users')->where('id', (int) $u['id'])->update(['status' => $new]);
        if ($new !== 'ACTIVE') {
            $this->revokeTokens((int) $u['id']);
        }

        org_log('USER_STATUS', 'user', 'user', (int) $u['id'], 'status', "Status user {$u['username']}: {$u['status']} → {$new}");

        return redirect()->back()->with('success', "Status {$u['username']} menjadi {$new}.");
    }

    // POST /backoffice/users/reset-password/{id}
    public function resetPassword(string $seg)
    {
        $this->boot();

        $u = $this->find($seg);
        if (!$u || !$this->canTouch($u)) {
            return redirect()->back()->with('error', 'User tidak ditemukan atau tidak boleh Anda ubah.');
        }
        if ((int) $u['id'] === (int) session()->get('admin_id')) {
            return redirect()->back()->with('error', 'Ubah password sendiri lewat halaman Profil Saya.');
        }

        // Password sementara hanya ditampilkan satu kali dan tidak dicatat di log
        $temp = substr(bin2hex(random_bytes(8)), 0, 12);
        $this->conn->table('users')->where('id', (int) $u['id'])->update(['password_hash' => password_hash($temp, PASSWORD_DEFAULT)]);
        $this->revokeTokens((int) $u['id']);

        org_log('USER_PASSWORD_RESET', 'user', 'user', (int) $u['id'], 'reset_password', "Reset password user {$u['username']}");

        return redirect()->to(site_url('backoffice/users'))
            ->with('success', "Password {$u['username']} direset. Segera berikan password sementara di bawah ke yang bersangkutan.")
            ->with('new_password', $temp)
            ->with('new_password_user', $u['username']);
    }

    // ------------------------------------------------------------------

    private function form(string $mode, array $user, string $action, string $title)
    {
        $assignable = $this->assignableRoles();

        return view('backoffice/users/form', [
            'title'     => $title,
            'nav'       => 'user',
            'mode'      => $mode,
            'user'      => $user,
            'action'    => $action,
            'roles'     => $assignable,
            'branches'  => org_is_global() ? $this->conn->table('branches')->select('id, branch_name')->where('is_active', 1)->orderBy('branch_name')->get()->getResultArray() : [],
            'lockBranch' => !org_is_global(),
            'statuses'  => self::STATUSES,
            'isMe'      => $mode === 'edit' && (int) ($user['id'] ?? 0) === (int) session()->get('admin_id'),
        ]);
    }

    private function input(?int $ignoreId, string $mode, array $force = []): array
    {
        $p = array_merge($this->request->getPost(), $force);

        $name     = trim((string) ($p['name'] ?? ''));
        $username = strtolower(trim((string) ($p['username'] ?? '')));
        $email    = strtolower(trim((string) ($p['email'] ?? '')));
        $phone    = trim((string) ($p['phone'] ?? ''));
        $roleId   = (int) ($p['role_id'] ?? 0);
        $branchId = (int) ($p['branch_id'] ?? 0);
        $status   = (string) ($p['status'] ?? 'ACTIVE');

        $errors = [];

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Nama 2–150 karakter.';
        }
        if (!preg_match('/^[a-z0-9._-]{3,80}$/', $username)) {
            $errors[] = 'Username 3–80 karakter: huruf kecil, angka, titik, strip, atau garis bawah.';
        } elseif ($this->exists('username', $username, $ignoreId)) {
            $errors[] = 'Username sudah dipakai.';
        }
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                $errors[] = 'Format email tidak valid.';
            } elseif ($this->exists('email', $email, $ignoreId)) {
                $errors[] = 'Email sudah dipakai user lain.';
            }
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $phone)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }

        $okRoles = array_column($this->assignableRoles(), 'id');
        if (!in_array($roleId, array_map('intval', $okRoles), true)) {
            // Saat edit, role lama tetap diizinkan walau tidak ada di daftar assignable (mis. diri sendiri)
            $old = $ignoreId ? (int) ($this->conn->table('users')->select('role_id')->where('id', $ignoreId)->get()->getRow('role_id') ?? 0) : 0;
            if (!($ignoreId && $roleId === $old)) {
                $errors[] = 'Role tidak valid atau melebihi hak akses Anda.';
            }
        }

        if (!org_is_global()) {
            $branchId = (int) org_branch_id();
        } elseif ($branchId > 0 && !$this->conn->table('branches')->where('id', $branchId)->countAllResults()) {
            $errors[] = 'Cabang tidak ditemukan.';
        }

        if (!in_array($status, self::STATUSES, true)) {
            $status = 'ACTIVE';
        }
        if ($mode === 'create') {
            $status = 'ACTIVE';
        }

        return [[
            'name'      => $name,
            'username'  => $username,
            'email'     => $email !== '' ? $email : null,
            'phone'     => $phone !== '' ? $phone : null,
            'role_id'   => $roleId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'status'    => $status,
        ], $errors];
    }

    private function passwordError(string $pass, string $confirm): ?string
    {
        if (strlen($pass) < 8) {
            return 'Password minimal 8 karakter.';
        }
        if (!preg_match('/[A-Za-z]/', $pass) || !preg_match('/\d/', $pass)) {
            return 'Password harus mengandung huruf dan angka.';
        }
        if ($pass !== $confirm) {
            return 'Konfirmasi password tidak sama.';
        }
        return null;
    }

    private function exists(string $col, string $val, ?int $ignoreId): bool
    {
        $q = $this->conn->table('users')->where($col, $val);
        if ($ignoreId) {
            $q->where('id !=', $ignoreId);
        }
        return $q->countAllResults() > 0;
    }

    private function find(string $seg): ?array
    {
        $id = id_decode($seg);
        if (!$id) {
            return null;
        }
        return $this->conn->table('users u')->select('u.*, r.slug AS role_slug')
            ->join('roles r', 'r.id = u.role_id')
            ->where('u.id', (int) $id)->where('u.deleted_at', null)->get()->getRowArray() ?: null;
    }

    /** Boleh dikelola oleh user yang sedang login? */
    private function canTouch(array $target): bool
    {
        if (($target['role_slug'] ?? '') === 'owner' && !org_is_owner()) {
            return false;
        }
        if (!org_is_global() && (int) ($target['branch_id'] ?? 0) !== (int) org_branch_id()) {
            return false;
        }
        return true;
    }

    /** Role yang boleh diberikan oleh user yang sedang login. */
    private function assignableRoles(): array
    {
        $roles = $this->conn->table('roles')->select('id, name, slug')->orderBy('name')->get()->getResultArray();
        if (org_is_owner()) {
            return $roles;
        }

        $codes = [];
        $q = $this->conn->table('role_permissions rp')->select('rp.role_id, p.code')
            ->join('permissions p', 'p.id = rp.permission_id')->where('rp.allowed', 1)->get()->getResultArray();
        foreach ($q as $r) {
            $codes[(int) $r['role_id']][] = $r['code'];
        }

        $out = [];
        foreach ($roles as $r) {
            if ($r['slug'] === 'owner') {
                continue;
            }
            $ok = true;
            foreach ($codes[(int) $r['id']] ?? [] as $c) {
                if (!admin_can($c)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /** Jangan sampai tidak ada Owner aktif yang tersisa. */
    private function lastOwnerError(array $u, int $newRoleId, string $newStatus): ?string
    {
        if (($u['role_slug'] ?? '') !== 'owner') {
            return null;
        }
        $ownerId = (int) $u['role_id'];
        $stillOwner = $newRoleId === $ownerId && $newStatus === 'ACTIVE';
        if ($stillOwner) {
            return null;
        }
        $others = $this->conn->table('users')->where('role_id', $ownerId)->where('status', 'ACTIVE')
            ->where('deleted_at', null)->where('id !=', (int) $u['id'])->countAllResults();

        return $others === 0 ? 'Ini Owner aktif terakhir; sistem harus punya minimal satu Owner aktif.' : null;
    }

    private function revokeTokens(int $userId): void
    {
        $this->conn->table('user_remember_tokens')->where('user_id', $userId)->delete();
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form']);
        $this->conn = db_connect();
    }
}
