<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * SEC-02 — Permission Matrix (role x permission)
 *
 * Proteksi eskalasi hak akses (ditegakkan di server, bukan hanya UI):
 *  - Role Owner selalu penuh dan tidak bisa diubah di sini.
 *  - Non-owner tidak bisa mengubah role miliknya sendiri.
 *  - Non-owner hanya bisa memberi / mencabut permission yang ia miliki sendiri,
 *    dan tidak bisa menyentuh permission kritis (ORG_CRITICAL_PERMISSIONS).
 */
class PermissionController extends BaseController
{
    private $conn;

    // GET /backoffice/permissions
    public function index()
    {
        $this->boot();

        $roles = $this->conn->table('roles r')
            ->select('r.id, r.name, r.slug, r.is_system,
                      (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id AND u.deleted_at IS NULL) AS user_n', false)
            ->orderBy('r.is_system', 'DESC')->orderBy('r.name')->get()->getResultArray();

        $perms = $this->conn->table('permissions')->orderBy('module')->orderBy('action')->orderBy('code')->get()->getResultArray();

        $granted = [];
        foreach ($this->conn->table('role_permissions')->where('allowed', 1)->get()->getResultArray() as $rp) {
            $granted[(int) $rp['role_id']][(int) $rp['permission_id']] = true;
        }

        $myRole = $this->myRoleId();
        foreach ($roles as &$r) {
            $r['editable'] = $this->roleEditable($r, $myRole);
        }
        unset($r);

        $groups = [];
        foreach ($perms as $p) {
            $p['critical'] = in_array($p['code'], ORG_CRITICAL_PERMISSIONS, true);
            $groups[$p['module']][] = $p;
        }

        // Peta sel yang boleh diubah: [roleId][permId] => bool
        $cell = [];
        foreach ($roles as $r) {
            foreach ($perms as $p) {
                $cell[(int) $r['id']][(int) $p['id']] = $r['editable'] && $this->grantable($p['code']);
            }
        }

        return view('backoffice/permissions/index', [
            'title'   => 'Permission Matrix',
            'nav'     => 'permission',
            'roles'   => $roles,
            'groups'  => $groups,
            'granted' => $granted,
            'cell'    => $cell,
            'isOwner' => org_is_owner(),
        ]);
    }

    // POST /backoffice/permissions/simpan
    public function save()
    {
        $this->boot();

        if (!org_is_global()) {
            return redirect()->to(site_url('backoffice/permissions'))->with('error', 'Pengelolaan permission hanya untuk akun pusat.');
        }

        $roles = $this->conn->table('roles')->select('id, name, slug')->get()->getResultArray();
        $perms = $this->conn->table('permissions')->select('id, code')->get()->getResultArray();
        $codeById = array_column($perms, 'code', 'id');

        $current = [];
        foreach ($this->conn->table('role_permissions')->where('allowed', 1)->get()->getResultArray() as $rp) {
            $current[(int) $rp['role_id']][(int) $rp['permission_id']] = true;
        }

        $posted = (array) $this->request->getPost('perm');
        $myRole = $this->myRoleId();

        $changes = [];
        $this->conn->transBegin();
        try {
            foreach ($roles as $role) {
                $rid = (int) $role['id'];
                if (!$this->roleEditable($role, $myRole)) {
                    continue;
                }

                $want = [];
                foreach ((array) ($posted[$rid] ?? []) as $pid) {
                    if (ctype_digit((string) $pid) && isset($codeById[(int) $pid])) {
                        $want[(int) $pid] = true;
                    }
                }

                $have = $current[$rid] ?? [];

                foreach ($codeById as $pid => $code) {
                    if (!$this->grantable($code)) {
                        continue; // sel terkunci: abaikan kiriman klien
                    }
                    $has = isset($have[$pid]);
                    $now = isset($want[$pid]);

                    if ($now && !$has) {
                        $this->conn->query(
                            'INSERT INTO role_permissions (role_id, permission_id, allowed) VALUES (?, ?, 1)
                             ON DUPLICATE KEY UPDATE allowed = 1', [$rid, $pid]);
                        $changes[] = ['role' => $role['slug'], 'perm' => $code, 'op' => '+'];
                    } elseif (!$now && $has) {
                        $this->conn->table('role_permissions')->where('role_id', $rid)->where('permission_id', $pid)->delete();
                        $changes[] = ['role' => $role['slug'], 'perm' => $code, 'op' => '-'];
                    }
                }
            }
            $this->conn->transCommit();
        } catch (\Throwable $e) {
            $this->conn->transRollback();
            log_message('error', 'Simpan permission gagal: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Perubahan permission gagal disimpan.');
        }

        if (!$changes) {
            return redirect()->back()->with('success', 'Tidak ada perubahan.');
        }

        org_log('PERMISSION_CHANGED', 'security', 'role', null, 'update',
            'Ubah matriks permission (' . count($changes) . ' perubahan)', ['changes' => array_slice($changes, 0, 200)]);

        return redirect()->back()->with('success', count($changes) . ' perubahan permission disimpan. Berlaku di request berikutnya user terkait.');
    }

    // ------------------------------------------------------------------

    private function roleEditable(array $role, int $myRoleId): bool
    {
        if (!org_is_global() || $role['slug'] === 'owner') {
            return false;
        }
        return org_is_owner() || (int) $role['id'] !== $myRoleId;
    }

    /** Boleh memberi / mencabut permission ini? */
    private function grantable(string $code): bool
    {
        if (org_is_owner()) {
            return true;
        }
        return !in_array($code, ORG_CRITICAL_PERMISSIONS, true) && admin_can($code);
    }

    private function myRoleId(): int
    {
        return (int) ($this->conn->table('users')->select('role_id')->where('id', (int) session()->get('admin_id'))->get()->getRow('role_id') ?? 0);
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form']);
        $this->conn = db_connect();
    }
}
