<?php

namespace App\Controllers\Backoffice;

use App\Controllers\BaseController;

/**
 * SET-01 — Profil Usaha        GET/POST /backoffice/settings/business
 * SET-02 — Pengaturan Sistem   GET      /backoffice/settings/system[?branch=ID]
 *
 * Aturan:
 *  - Kredensial/secret TIDAK boleh disimpan di system_settings (taruh di .env).
 *  - Setting public (is_public=1) tidak boleh berisi kunci bernuansa secret.
 *  - Value divalidasi sesuai value_type; setting kritis punya batas nilai.
 *  - Setiap perubahan dicatat ke activity_logs (nilai lama/baru).
 *  - Akun cabang hanya dapat mengatur override cabangnya sendiri.
 */
class SettingController extends BaseController
{
    private const TYPES = ['STRING', 'INT', 'BOOL', 'JSON', 'DECIMAL'];

    // Batas nilai untuk setting yang berdampak pada keamanan / alur transaksi
    private const RULES = [
        'booking.expiry_minutes' => [5, 10080],
        'otp.max_attempts'       => [1, 10],
    ];

    private $conn;

    // ===================================================================
    // SET-01
    // ===================================================================

    public function business()
    {
        $this->boot();
        if ($r = $this->needGlobal('backoffice/dashboard')) {
            return $r;
        }

        return view('backoffice/settings/business', [
            'title'    => 'Profil Usaha',
            'nav'      => 'profil-usaha',
            'biz'      => $this->biz(),
            'zones'    => org_timezones(),
            'currencies' => ['IDR' => 'IDR — Rupiah', 'USD' => 'USD — US Dollar', 'SGD' => 'SGD — Singapore Dollar', 'MYR' => 'MYR — Ringgit'],
        ]);
    }

    public function saveBusiness()
    {
        $this->boot();
        if ($r = $this->needGlobal('backoffice/dashboard')) {
            return $r;
        }

        $biz = $this->biz();
        if (!$biz) {
            return redirect()->back()->with('error', 'Data profil usaha tidak ditemukan.');
        }

        $p = $this->request->getPost();

        $code   = strtoupper(trim((string) ($p['business_code'] ?? '')));
        $name   = trim((string) ($p['business_name'] ?? ''));
        $legal  = trim((string) ($p['legal_name'] ?? ''));
        $phone  = trim((string) ($p['phone'] ?? ''));
        $email  = strtolower(trim((string) ($p['email'] ?? '')));
        $addr   = trim((string) ($p['address'] ?? ''));
        $tz     = trim((string) ($p['timezone'] ?? ''));
        $cur    = strtoupper(trim((string) ($p['currency_code'] ?? '')));
        $prefix = strtoupper(trim((string) ($p['invoice_prefix'] ?? '')));

        $errors = [];
        if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $code)) {
            $errors[] = 'Kode bisnis 2–30 karakter: huruf besar, angka, strip, garis bawah.';
        } elseif ($this->conn->table('business_profiles')->where('business_code', $code)->where('id !=', (int) $biz['id'])->countAllResults() > 0) {
            $errors[] = 'Kode bisnis sudah dipakai.';
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors[] = 'Nama usaha 2–150 karakter.';
        }
        if (mb_strlen($legal) > 200) {
            $errors[] = 'Nama badan usaha maksimal 200 karakter.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{5,30}$/', $phone)) {
            $errors[] = 'Nomor telepon tidak valid.';
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
            $errors[] = 'Format email tidak valid.';
        }
        if (!isset(org_timezones()[$tz])) {
            $errors[] = 'Zona waktu tidak valid.';
        }
        if (!preg_match('/^[A-Z]{3}$/', $cur)) {
            $errors[] = 'Kode mata uang harus 3 huruf (mis. IDR).';
        }
        if (!preg_match('/^[A-Z0-9]{1,15}$/', $prefix)) {
            $errors[] = 'Awalan invoice 1–15 karakter huruf besar/angka.';
        }

        // Logo
        $logoPath = $biz['logo_path'];
        $newLogo  = null;
        $file     = $this->request->getFile('logo');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $mimes = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
            $mime  = (string) $file->getMimeType();
            if ($file->getSize() > 2097152) {
                $errors[] = 'Ukuran logo maksimal 2 MB.';
            } elseif (!isset($mimes[$mime])) {
                $errors[] = 'Logo harus berformat PNG, JPG, atau WEBP.';
            } else {
                $newLogo = [$mimes[$mime], $file];
            }
        } elseif ($file && $file->getError() !== UPLOAD_ERR_NO_FILE && !$file->isValid()) {
            $errors[] = 'Logo gagal diunggah.';
        }

        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        if ($newLogo) {
            $dir = FCPATH . 'uploads/branding';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
                return redirect()->back()->withInput()->with('error', 'Folder logo tidak dapat dibuat.');
            }
            $fname = 'logo-' . bin2hex(random_bytes(8)) . '.' . $newLogo[0];
            $newLogo[1]->move($dir, $fname);
            $this->removeLogo($biz['logo_path']);
            $logoPath = 'uploads/branding/' . $fname;
        } elseif (!empty($p['remove_logo'])) {
            $this->removeLogo($biz['logo_path']);
            $logoPath = null;
        }

        $data = [
            'business_code'  => $code,
            'business_name'  => $name,
            'legal_name'     => $legal !== '' ? $legal : null,
            'phone'          => $phone !== '' ? $phone : null,
            'email'          => $email !== '' ? $email : null,
            'address'        => $addr !== '' ? $addr : null,
            'timezone'       => $tz,
            'currency_code'  => $cur,
            'invoice_prefix' => $prefix,
            'logo_path'      => $logoPath,
        ];

        $this->conn->table('business_profiles')->where('id', (int) $biz['id'])->update($data);

        $diff = [];
        foreach ($data as $k => $v) {
            if ((string) $biz[$k] !== (string) $v) {
                $diff[$k] = ['dari' => $biz[$k], 'ke' => $v];
            }
        }
        org_log('BUSINESS_UPDATED', 'settings', 'business', (int) $biz['id'], 'update', 'Ubah profil usaha', ['changes' => $diff]);

        return redirect()->to(site_url('backoffice/settings/business'))->with('success', 'Profil usaha disimpan. Invoice lama tetap memakai nomor dan snapshot-nya.');
    }

    // ===================================================================
    // SET-02
    // ===================================================================

    public function system()
    {
        $this->boot();

        $branchId = $this->scopeBranch();
        $biz      = $this->biz();

        $globals = $this->conn->table('system_settings')->where('branch_id', null)->orderBy('setting_key')->get()->getResultArray();

        $over = [];
        if ($branchId) {
            foreach ($this->conn->table('system_settings')->where('branch_id', $branchId)->get()->getResultArray() as $o) {
                $over[$o['setting_key']] = $o;
            }
        }

        $groups = [];
        foreach ($globals as $g) {
            $g['enc']      = id_encode((int) $g['id']);
            $g['override'] = $over[$g['setting_key']] ?? null;
            if ($g['override']) {
                $g['override']['enc'] = id_encode((int) $g['override']['id']);
            }
            $g['rule'] = self::RULES[$g['setting_key']] ?? null;
            $prefix = explode('.', $g['setting_key'])[0];
            $groups[$prefix][] = $g;
        }
        ksort($groups);

        return view('backoffice/settings/system', [
            'title'    => 'Pengaturan Sistem',
            'nav'      => 'pengaturan',
            'groups'   => $groups,
            'branchId' => $branchId,
            'branches' => org_is_global() ? $this->conn->table('branches')->select('id, branch_name')->orderBy('branch_name')->get()->getResultArray() : [],
            'lockBranch' => !org_is_global(),
            'branchName' => $branchId ? ($this->conn->table('branches')->select('branch_name')->where('id', $branchId)->get()->getRow('branch_name') ?? '') : '',
            'types'    => self::TYPES,
            'hasBiz'   => (bool) $biz,
        ]);
    }

    // POST /backoffice/settings/system/simpan/{globalId}
    public function saveSystem(string $seg)
    {
        $this->boot();

        $gid = id_decode($seg);
        $g   = $gid ? $this->conn->table('system_settings')->where('id', (int) $gid)->where('branch_id', null)->get()->getRowArray() : null;
        if (!$g) {
            return redirect()->back()->with('error', 'Setting tidak ditemukan.');
        }

        $branchId = $this->scopeBranch();

        [$value, $err] = $this->normalize((string) $g['value_type'], (string) $this->request->getPost('setting_value'), $g['setting_key']);
        if ($err) {
            return $this->backTo($branchId)->with('error', $g['setting_key'] . ': ' . $err);
        }

        // --- override per cabang ---
        if ($branchId) {
            $existing = $this->conn->table('system_settings')->where('branch_id', $branchId)->where('setting_key', $g['setting_key'])->get()->getRowArray();
            if ($existing) {
                $this->conn->table('system_settings')->where('id', (int) $existing['id'])->update(['setting_value' => $value]);
            } else {
                $this->conn->table('system_settings')->insert([
                    'business_id'   => (int) $g['business_id'],
                    'branch_id'     => $branchId,
                    'setting_key'   => $g['setting_key'],
                    'setting_value' => $value,
                    'value_type'    => $g['value_type'],
                    'is_public'     => (int) $g['is_public'],
                    'description'   => $g['description'],
                ]);
            }
            org_log('SETTING_OVERRIDE', 'settings', 'setting', (int) $g['id'], 'override',
                "Override {$g['setting_key']} untuk cabang #{$branchId}", ['dari' => $existing['setting_value'] ?? $g['setting_value'], 'ke' => $value]);

            return $this->backTo($branchId)->with('success', "Override {$g['setting_key']} disimpan.");
        }

        // --- global (hanya akun pusat) ---
        if (!org_is_global()) {
            return redirect()->back()->with('error', 'Akun cabang hanya dapat mengatur override cabangnya.');
        }

        $public = !empty($this->request->getPost('is_public')) ? 1 : 0;
        if ($public && org_secret_key($g['setting_key'])) {
            return $this->backTo(0)->with('error', 'Setting bernuansa kredensial tidak boleh dijadikan public.');
        }
        $desc = trim((string) $this->request->getPost('description'));
        if (mb_strlen($desc) > 255) {
            return $this->backTo(0)->with('error', 'Deskripsi maksimal 255 karakter.');
        }

        $this->conn->table('system_settings')->where('id', (int) $g['id'])->update([
            'setting_value' => $value,
            'is_public'     => $public,
            'description'   => $desc !== '' ? $desc : null,
        ]);

        org_log('SETTING_UPDATED', 'settings', 'setting', (int) $g['id'], 'update', "Ubah setting {$g['setting_key']}", [
            'dari' => mb_substr((string) $g['setting_value'], 0, 300),
            'ke'   => mb_substr((string) $value, 0, 300),
            'public' => [(int) $g['is_public'], $public],
        ]);

        return $this->backTo(0)->with('success', "Setting {$g['setting_key']} disimpan.");
    }

    // POST /backoffice/settings/system/tambah
    public function addSystem()
    {
        $this->boot();
        if ($r = $this->needGlobal('backoffice/settings/system')) {
            return $r;
        }

        $p    = $this->request->getPost();
        $key  = strtolower(trim((string) ($p['setting_key'] ?? '')));
        $type = (string) ($p['value_type'] ?? 'STRING');
        $desc = trim((string) ($p['description'] ?? ''));
        $pub  = !empty($p['is_public']) ? 1 : 0;

        $errors = [];
        if (!preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $key) || strlen($key) > 120) {
            $errors[] = 'Kunci setting berformat modul.nama (huruf kecil, angka, garis bawah), mis. booking.max_items.';
        } elseif (org_secret_key($key)) {
            $errors[] = 'Kredensial/secret tidak boleh disimpan di sini. Simpan di file .env.';
        } elseif ($this->conn->table('system_settings')->where('setting_key', $key)->where('branch_id', null)->countAllResults() > 0) {
            $errors[] = 'Kunci setting sudah ada.';
        }
        if (!in_array($type, self::TYPES, true)) {
            $errors[] = 'Tipe nilai tidak valid.';
        }
        if (mb_strlen($desc) > 255) {
            $errors[] = 'Deskripsi maksimal 255 karakter.';
        }

        $value = null;
        if (!$errors) {
            [$value, $err] = $this->normalize($type, (string) ($p['setting_value'] ?? ''), $key);
            if ($err) {
                $errors[] = $err;
            }
        }

        $biz = $this->biz();
        if (!$biz) {
            $errors[] = 'Profil usaha belum ada.';
        }

        if ($errors) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $this->conn->table('system_settings')->insert([
            'business_id'   => (int) $biz['id'],
            'branch_id'     => null,
            'setting_key'   => $key,
            'setting_value' => $value,
            'value_type'    => $type,
            'is_public'     => $pub,
            'description'   => $desc !== '' ? $desc : null,
        ]);

        org_log('SETTING_CREATED', 'settings', 'setting', (int) $this->conn->insertID(), 'create', "Tambah setting {$key} ({$type})");

        return redirect()->to(site_url('backoffice/settings/system'))->with('success', "Setting {$key} ditambahkan. Pastikan kode aplikasi membaca kunci ini.");
    }

    // POST /backoffice/settings/system/override/hapus/{overrideId}
    public function deleteOverride(string $seg)
    {
        $this->boot();

        $id = id_decode($seg);
        $o  = $id ? $this->conn->table('system_settings')->where('id', (int) $id)->where('branch_id IS NOT NULL', null, false)->get()->getRowArray() : null;
        if (!$o) {
            return redirect()->back()->with('error', 'Override tidak ditemukan.');
        }
        if (!org_is_global() && (int) $o['branch_id'] !== (int) org_branch_id()) {
            return redirect()->back()->with('error', 'Override ini bukan milik cabang Anda.');
        }

        $this->conn->table('system_settings')->where('id', (int) $o['id'])->delete();

        org_log('SETTING_OVERRIDE_RESET', 'settings', 'setting', (int) $o['id'], 'reset',
            "Hapus override {$o['setting_key']} cabang #{$o['branch_id']}", ['nilai_lama' => mb_substr((string) $o['setting_value'], 0, 300)]);

        return $this->backTo((int) $o['branch_id'])->with('success', "Override {$o['setting_key']} dihapus; kembali ke nilai global.");
    }

    // ------------------------------------------------------------------

    /** Validasi + normalisasi nilai sesuai tipe. */
    private function normalize(string $type, string $raw, string $key): array
    {
        $raw = trim($raw);

        switch ($type) {
            case 'INT':
                if (!preg_match('/^-?\d{1,10}$/', $raw)) {
                    return [null, 'Nilai harus bilangan bulat.'];
                }
                $n = (int) $raw;
                if ($n < -2147483647 || $n > 2147483647) {
                    return [null, 'Nilai di luar jangkauan.'];
                }
                if (isset(self::RULES[$key]) && ($n < self::RULES[$key][0] || $n > self::RULES[$key][1])) {
                    return [null, 'Nilai harus antara ' . self::RULES[$key][0] . ' dan ' . self::RULES[$key][1] . '.'];
                }
                return [(string) $n, null];

            case 'DECIMAL':
                if (!is_numeric($raw)) {
                    return [null, 'Nilai harus angka.'];
                }
                return [(string) (float) $raw, null];

            case 'BOOL':
                if (!in_array($raw, ['0', '1'], true)) {
                    return [null, 'Nilai harus 0 atau 1.'];
                }
                return [$raw, null];

            case 'JSON':
                if ($raw === '') {
                    return ['{}', null];
                }
                json_decode($raw);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return [null, 'JSON tidak valid: ' . json_last_error_msg() . '.'];
                }
                if (strlen($raw) > 10000) {
                    return [null, 'JSON terlalu panjang (maks 10.000 karakter).'];
                }
                return [$raw, null];

            default: // STRING
                if (mb_strlen($raw) > 2000) {
                    return [null, 'Teks maksimal 2000 karakter.'];
                }
                return [$raw, null];
        }
    }

    /** Cabang yang sedang diatur: akun cabang terkunci ke cabangnya. 0 = global. */
    private function scopeBranch(): int
    {
        if (!org_is_global()) {
            return (int) org_branch_id();
        }
        $b = (int) ($this->request->getGet('branch') ?? $this->request->getPost('branch') ?? 0);
        if ($b > 0 && $this->conn->table('branches')->where('id', $b)->countAllResults() === 0) {
            return 0;
        }
        return max(0, $b);
    }

    private function backTo(int $branchId)
    {
        return redirect()->to(site_url('backoffice/settings/system') . ($branchId && org_is_global() ? '?branch=' . $branchId : ''));
    }

    private function biz(): ?array
    {
        return $this->conn->table('business_profiles')->orderBy('id')->get(1)->getRowArray() ?: null;
    }

    private function removeLogo(?string $rel): void
    {
        if ($rel && strpos($rel, 'uploads/branding/') === 0 && strpos($rel, '..') === false && is_file(FCPATH . $rel)) {
            @unlink(FCPATH . $rel);
        }
    }

    private function needGlobal(string $backTo)
    {
        if (!org_is_global()) {
            return redirect()->to(site_url($backTo))->with('error', 'Halaman ini hanya untuk akun pusat.');
        }
        return null;
    }

    private function boot(): void
    {
        helper(['backoffice', 'org', 'form']);
        $this->conn = db_connect();
    }
}
