<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * ACC-01 — Profil Saya & Password (user internal yang sedang login).
 * Role, cabang, dan status tidak bisa diubah dari sini.
 */
class AccountController extends BaseController
{
    private $conn;

    // GET /backoffice/account
    public function index()
    {
        $this->boot();

        $u = $this->me();
        if (!$u) {
            return redirect()->to(site_url('backoffice'));
        }

        return view('backoffice/account/index', [
            'title'  => 'Profil Saya',
            'nav'    => 'akun',
            'user'   => $u,
            'tokens' => $this->conn->table('user_remember_tokens')->where('user_id', (int) $u['id'])->countAllResults(),
        ]);
    }

    // POST /backoffice/account/profil
    public function updateProfile()
    {
        $this->boot();

        $u = $this->me();
        if (!$u) {
            return redirect()->to(site_url('backoffice'));
        }

        $name  = trim((string) $this->request->getPost('name'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $phone = trim((string) $this->request->getPost('phone'));

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Nama 2–150 karakter.';
        }
        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
                $errors[] = 'Format email tidak valid.';
            } elseif ($this->conn->table('users')->where('email', $email)->where('id !=', (int) $u['id'])->countAllResults() > 0) {
                $errors[] = 'Email sudah dipakai user lain.';
            }
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $phone)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }
        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('users')->where('id', (int) $u['id'])->update([
            'name'  => $name,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
        ]);
        session()->set('admin_name', $name);

        org_log('ACCOUNT_PROFILE', 'account', 'user', (int) $u['id'], 'update', 'Ubah profil sendiri');

        return redirect()->to(site_url('backoffice/account'))->with('success', 'Profil diperbarui.');
    }

    // POST /backoffice/account/password
    public function changePassword()
    {
        $this->boot();

        $u = $this->me();
        if (!$u) {
            return redirect()->to(site_url('backoffice'));
        }

        $cur  = (string) $this->request->getPost('current_password');
        $new  = (string) $this->request->getPost('new_password');
        $conf = (string) $this->request->getPost('confirm_password');

        if (!$this->verify($cur, (string) $u['password_hash'])) {
            org_log('ACCOUNT_PASSWORD_FAIL', 'account', 'user', (int) $u['id'], 'password_fail', 'Gagal ganti password: password saat ini salah');
            return redirect()->back()->with('error', 'Password saat ini salah.');
        }

        $errors = [];
        if (strlen($new) < 8) {
            $errors[] = 'Password baru minimal 8 karakter.';
        }
        if (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $errors[] = 'Password baru harus mengandung huruf dan angka.';
        }
        if ($new !== $conf) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }
        if ($new === $cur) {
            $errors[] = 'Password baru harus berbeda dari password saat ini.';
        }
        if ($errors) {
            return redirect()->back()->with('errors', $errors);
        }

        $this->conn->table('users')->where('id', (int) $u['id'])->update(['password_hash' => password_hash($new, PASSWORD_DEFAULT)]);

        // Cabut semua sesi "ingat saya" lama, lalu putar ID sesi saat ini
        $this->conn->table('user_remember_tokens')->where('user_id', (int) $u['id'])->delete();
        session()->regenerate();

        org_log('ACCOUNT_PASSWORD', 'account', 'user', (int) $u['id'], 'change_password', 'Ganti password sendiri');

        return redirect()->to(site_url('backoffice/account'))->with('success', 'Password diganti. Sesi "ingat saya" di perangkat lain dicabut.');
    }

    // POST /backoffice/account/sesi/cabut
    public function revokeSessions()
    {
        $this->boot();

        $uid = (int) session()->get('admin_id');
        $this->conn->table('user_remember_tokens')->where('user_id', $uid)->delete();

        org_log('ACCOUNT_SESSIONS_REVOKED', 'account', 'user', $uid, 'revoke', 'Cabut semua sesi "ingat saya"');

        return redirect()->back()->with('success', 'Semua sesi "ingat saya" dicabut. Sesi saat ini tetap aktif.');
    }

    // ------------------------------------------------------------------

    private function me(): ?array
    {
        return $this->conn->table('users u')
            ->select('u.*, r.name AS role_name, br.branch_name')
            ->join('roles r', 'r.id = u.role_id')
            ->join('branches br', 'br.id = u.branch_id', 'left')
            ->where('u.id', (int) session()->get('admin_id'))->where('u.deleted_at', null)
            ->get()->getRowArray() ?: null;
    }

    /** Hash modern; password lama yang masih plaintext tetap bisa diverifikasi lalu diganti. */
    private function verify(string $plain, string $stored): bool
    {
        if ($plain === '' || $stored === '') {
            return false;
        }
        if (password_get_info($stored)['algo']) {
            return password_verify($plain, $stored);
        }
        return hash_equals($stored, $plain);
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form']);
        $this->conn = db_connect();
    }
}
