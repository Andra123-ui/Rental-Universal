<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;
use App\Libraries\BackofficeRememberMe;

class AuthController extends BaseController
{
    // Batas percobaan login per 5 menit
    private const MAX_ATTEMPTS   = 5;
    private const WINDOW_SECONDS = 300;

    /**
     * GET /backoffice
     * Menampilkan halaman login internal.
     */
    public function login()
    {
        // Jika sudah login, langsung ke dashboard
        if (session()->get('admin_logged_in')) {
            return redirect()->to(site_url('backoffice/dashboard'));
        }

        $rememberMe = new BackofficeRememberMe();
        if ($rememberMe->restore($this->request)) {
            return redirect()->to(site_url('backoffice/dashboard'));
        }

        return view('backoffice/login', [
            'rememberedUsername' => $rememberMe->getRememberedUsername($this->request),
        ]);
    }

    /**
     * POST /backoffice/login
     * Memproses autentikasi.
     */
    public function attempt()
    {
        // 1. Validasi Input
        if (!$this->validate([
            'username' => 'required|max_length[80]',
            'password' => 'required|max_length[255]',
        ])) {
            return redirect()->to(site_url('backoffice'))->withInput()
                ->with('error', 'Username dan password wajib diisi.');
        }

        $username  = trim((string) $this->request->getPost('username'));
        $password  = (string) $this->request->getPost('password');
        $remember  = $this->request->getPost('remember') ? true : false;
        $ip        = $this->request->getIPAddress();
        $userAgent = (string) $this->request->getUserAgent();
        $rememberMe = new BackofficeRememberMe();
        if ($remember) {
            $rememberMe->rememberUsername($username, $this->request);
        } else {
            $rememberMe->forgetUsername($this->request);
        }

        // 2. Rate Limiting (Anti Brute Force)
        $throttler = service('throttler');
        $key = 'bo-login-' . md5($ip . '|' . strtolower($username));

        if ($throttler->check($key, self::MAX_ATTEMPTS, self::WINDOW_SECONDS) === false) {
            $wait = max(1, (int) $throttler->getTokenTime());
            $this->log(null, 'ADMIN_LOGIN_THROTTLED', "Percobaan login melebihi batas untuk username '{$username}'", $ip, $userAgent);
            return redirect()->to(site_url('backoffice'))->withInput()
                ->with('error', "Terlalu banyak percobaan. Coba lagi dalam {$wait} detik.");
        }

        // 3. Cek User ke Database (+ status cabang) — mendukung username ATAU email
        $db   = db_connect();
        $user = $db->table('users u')
            ->select('u.id, u.name, u.branch_id, u.password_hash, u.status, r.slug AS role_slug, br.is_active AS branch_active')
            ->join('roles r', 'r.id = u.role_id')
            ->join('branches br', 'br.id = u.branch_id', 'left')
            ->groupStart()
                ->where('u.username', $username)
                ->orWhere('u.email', $username)
            ->groupEnd()
            ->where('u.deleted_at', null)
            ->get()->getRowArray();

        // 4. Verifikasi Password (Timing Attack Safe)
        $hash  = $user['password_hash'] ?? password_hash('dummy', PASSWORD_DEFAULT);
        $valid = password_verify($password, $hash) && $user && $user['status'] === 'ACTIVE';

        if (!$valid) {
            $this->log($user['id'] ?? null, 'ADMIN_LOGIN_FAILED', "Login gagal untuk username '{$username}'", $ip, $userAgent);

            return redirect()->to(site_url('backoffice'))->withInput()
                ->with('error', 'Username atau password salah.');
        }

        // 4b. Admin cabang tidak boleh masuk jika cabangnya nonaktif
        if ($user['branch_id'] !== null && (int) $user['branch_active'] !== 1) {
            $this->log((int) $user['id'], 'ADMIN_LOGIN_BRANCH_INACTIVE', "Login ditolak: cabang user '{$username}' nonaktif", $ip, $userAgent);

            return redirect()->to(site_url('backoffice'))->withInput()
                ->with('error', 'Cabang Anda sedang nonaktif. Hubungi Owner.');
        }

        // 5. Upgrade Hash jika diperlukan
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $db->table('users')->where('id', $user['id'])
                ->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }

        // 6. Update Last Login
        $db->table('users')->where('id', $user['id'])
            ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        // 7. Set Session (Regenerate ID untuk keamanan)
        session()->regenerate(true);

        session()->set([
            'admin_logged_in' => true,
            'admin_id'        => (int) $user['id'],
            'admin_name'      => $user['name'],
            'admin_role'      => $user['role_slug'],
            'admin_branch_id' => $user['branch_id'] ? (int) $user['branch_id'] : null,
        ]);

        if ($remember) {
            $rememberMe->remember((int) $user['id'], $this->request);
        } else {
            $rememberMe->forget($this->request);
        }

        // 8. Log Sukses
        $this->log((int) $user['id'], 'ADMIN_LOGIN_SUCCESS', 'Login backoffice berhasil', $ip, $userAgent);

        // 9. Redirect
        return redirect()->to(site_url('backoffice/dashboard'));
    }

    /**
     * POST /backoffice/logout
     */
    public function logout()
    {
        $userId = session()->get('admin_id');
        (new BackofficeRememberMe())->forget($this->request);

        if ($userId) {
            $this->log((int) $userId, 'ADMIN_LOGOUT', 'Logout backoffice',
                $this->request->getIPAddress(), (string) $this->request->getUserAgent());
        }

        session()->remove(['admin_logged_in', 'admin_id', 'admin_name', 'admin_role', 'admin_branch_id', 'admin_permissions']);
        session()->regenerate(true);

        return redirect()->to(site_url('backoffice'))->with('success', 'Anda sudah keluar.');
    }

    /**
     * GET /backoffice/forgot-password
     * Menampilkan form forgot password
     */
    public function forgotPassword()
    {
        if (session()->get('admin_logged_in')) {
            return redirect()->to(site_url('backoffice/dashboard'));
        }

        return view('backoffice/forgot_password');
    }

    /**
     * POST /backoffice/forgot-password
     * Proses reset: generate token & kirim email
     */
    public function forgotPasswordProcess()
    {
        if (!$this->validate([
            'email' => 'required|valid_email|max_length[150]',
        ])) {
            return redirect()->to(site_url('backoffice/forgot-password'))->withInput()
                ->with('error', 'Masukkan alamat email yang valid.');
        }

        $email = trim((string) $this->request->getPost('email'));
        $ip    = $this->request->getIPAddress();
        $ua    = (string) $this->request->getUserAgent();

        // Rate limit forgot password
        $throttler = service('throttler');
        $key = 'bo-forgot-' . md5($ip);
        if ($throttler->check($key, 3, 300) === false) {
            return redirect()->to(site_url('backoffice/forgot-password'))
                ->with('error', 'Terlalu banyak permintaan. Silakan coba lagi nanti.');
        }

        // Selalu tampilkan pesan sukses (mencegah email enumeration)
        $successMsg = 'Jika email terdaftar dan akun aktif, kami telah mengirimkan instruksi reset password.';

        $db   = db_connect();
        $user = $db->table('users')
            ->select('id, name, email, status')
            ->where('email', $email)
            ->where('status', 'ACTIVE')
            ->where('deleted_at', null)
            ->get()->getRowArray();

        if (!$user || empty($user['email'])) {
            // Tetap tampilkan pesan sukses (anti-enumeration)
            $this->log(null, 'ADMIN_FORGOT_NOT_FOUND', "Forgot password untuk email tidak terdaftar: {$email}", $ip, $ua);
            return redirect()->to(site_url('backoffice'))
                ->with('success', $successMsg);
        }

        // Generate reset token
        $token     = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + 3600); // 1 jam

        // Hapus token lama untuk user ini
        $db->table('password_resets')
            ->where('user_id', $user['id'])
            ->delete();

        // Simpan token baru
        $db->table('password_resets')->insert([
            'user_id'    => (int) $user['id'],
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Kirim email reset
        $resetLink    = site_url("backoffice/reset-password?token={$token}");
        $biz          = site_business();
        $emailCfg     = config('Email');
        $fromName     = trim((string) ($emailCfg->fromName ?: ($biz['business_name'] ?? 'Rental Universal')));
        $fromEmail    = trim((string) $emailCfg->fromEmail);
        if ($fromEmail === '' && filter_var($emailCfg->SMTPUser, FILTER_VALIDATE_EMAIL)) {
            $fromEmail = $emailCfg->SMTPUser;
        }
        if ($fromEmail === '' && !empty($biz['email']) && filter_var($biz['email'], FILTER_VALIDATE_EMAIL)) {
            $fromEmail = $biz['email'];
        }
        if ($fromEmail === '') {
            $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $fromEmail = 'no-reply@' . ($host === 'localhost' || $host === '127.0.0.1' ? 'rentaluniversal.local' : $host);
        }

        $emailService = service('email');
        $emailService->setFrom($fromEmail, $fromName);
        $emailService->setMailType('html');
        $emailService->setTo($user['email']);
        $emailService->setSubject('Reset Password — ' . ($biz['business_name'] ?? 'Rental Universal'));
        $emailService->setMessage(view('backoffice/email_reset_password', [
            'name'      => $user['name'],
            'resetLink' => $resetLink,
            'expiresIn' => '1 jam',
        ]));

        if ($emailService->send(false)) {
            $this->log((int) $user['id'], 'ADMIN_FORGOT_SENT', "Email reset password dikirim ke {$email}", $ip, $ua);
        } else {
            log_message('error', 'Gagal kirim email reset password: ' . $emailService->printDebugger(['headers']));
            $this->log((int) $user['id'], 'ADMIN_FORGOT_EMAIL_FAIL', "Gagal kirim email reset password ke {$email}", $ip, $ua);

            if (ENVIRONMENT !== 'production') {
                return redirect()->to(site_url('backoffice/forgot-password'))
                    ->with('success', 'Token reset password berhasil dibuat. Karena SMTP email lokal belum aktif, gunakan link di bawah ini:')
                    ->with('dev_reset_link', $resetLink);
            }
        }

        return redirect()->to(site_url('backoffice'))
            ->with('success', $successMsg);
    }

    /**
     * GET /backoffice/reset-password?token=xxx
     * Form input password baru
     */
    public function resetPassword()
    {
        $token = $this->request->getGet('token');
        if (!$token || !preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            return redirect()->to(site_url('backoffice'))
                ->with('error', 'Link reset tidak valid.');
        }

        $tokenHash = hash('sha256', $token);
        $db = db_connect();
        $reset = $db->table('password_resets')
            ->where('token_hash', $tokenHash)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();

        if (!$reset) {
            return redirect()->to(site_url('backoffice'))
                ->with('error', 'Link reset sudah kedaluwarsa atau tidak valid.');
        }

        return view('backoffice/reset_password', ['token' => $token]);
    }

    /**
     * POST /backoffice/reset-password
     * Proses simpan password baru
     */
    public function resetPasswordProcess()
    {
        if (!$this->validate([
            'token'            => 'required|regex_match[/\A[a-f0-9]{64}\z/D]',
            'password'         => 'required|min_length[8]|max_length[255]',
            'password_confirm' => 'required|matches[password]',
        ])) {
            $token = $this->request->getPost('token');
            return redirect()->to(site_url("backoffice/reset-password?token={$token}"))
                ->with('error', 'Password minimal 8 karakter dan harus sama dengan konfirmasi.');
        }

        $token     = $this->request->getPost('token');
        $password  = $this->request->getPost('password');
        $ip        = $this->request->getIPAddress();
        $ua        = (string) $this->request->getUserAgent();

        $tokenHash = hash('sha256', $token);
        $db = db_connect();
        $reset = $db->table('password_resets')
            ->where('token_hash', $tokenHash)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()->getRowArray();

        if (!$reset) {
            return redirect()->to(site_url('backoffice'))
                ->with('error', 'Link reset sudah kedaluwarsa atau tidak valid.');
        }

        // Update password
        $db->table('users')
            ->where('id', $reset['user_id'])
            ->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);

        // Hapus token yang sudah dipakai
        $db->table('password_resets')
            ->where('user_id', $reset['user_id'])
            ->delete();

        // Hapus semua remember tokens (force re-login)
        $db->table('user_remember_tokens')
            ->where('user_id', $reset['user_id'])
            ->delete();

        $this->log((int) $reset['user_id'], 'ADMIN_PASSWORD_RESET', 'Password direset via email', $ip, $ua);

        return redirect()->to(site_url('backoffice'))
            ->with('success', 'Password berhasil diubah. Silakan login dengan password baru.');
    }

    private function log(?int $userId, string $event, string $desc, string $ip, string $ua): void
    {
        db_connect()->table('activity_logs')->insert([
            'user_id'     => $userId,
            'event_type'  => $event,
            'module'      => 'backoffice',
            'action'      => 'auth',
            'description' => $desc,
            'ip_address'  => $ip,
            'user_agent'  => mb_substr($ua, 0, 500),
        ]);
    }
}