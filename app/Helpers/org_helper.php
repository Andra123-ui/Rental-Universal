<?php

/**
 * Helper bersama modul ORG / USR / SEC / SET / AUD / ACC.
 * Dimuat lewat helper('org').
 */

// Permission yang hanya boleh diberikan / diubah oleh Owner (mencegah eskalasi hak akses).
if (!defined('ORG_CRITICAL_PERMISSIONS')) {
    define('ORG_CRITICAL_PERMISSIONS', [
        'role.manage', 'permission.manage', 'user.manage', 'staff.manage',
        'setting.system', 'setting.business', 'audit.export',
    ]);
}

if (!function_exists('org_is_owner')) {
    function org_is_owner(): bool
    {
        return session()->get('admin_role') === 'owner';
    }
}

if (!function_exists('org_branch_id')) {
    /** Cabang akun yang sedang login; null = akun pusat (semua cabang). */
    function org_branch_id(): ?int
    {
        $b = session()->get('admin_branch_id');
        return $b ? (int) $b : null;
    }
}

if (!function_exists('org_is_global')) {
    function org_is_global(): bool
    {
        return org_branch_id() === null;
    }
}

if (!function_exists('org_slug')) {
    function org_slug(string $text): string
    {
        $s = strtolower(trim($text));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s);
        return trim((string) $s, '-');
    }
}

if (!function_exists('org_timezones')) {
    function org_timezones(): array
    {
        return [
            'Asia/Jakarta'   => 'WIB — Asia/Jakarta',
            'Asia/Makassar'  => 'WITA — Asia/Makassar',
            'Asia/Jayapura'  => 'WIT — Asia/Jayapura',
            'Asia/Singapore' => 'Asia/Singapore',
            'UTC'            => 'UTC',
        ];
    }
}

if (!function_exists('org_secret_key')) {
    /** Nama setting yang terlihat seperti kredensial — tidak boleh disimpan di system_settings. */
    function org_secret_key(string $key): bool
    {
        return preg_match('/secret|password|passwd|token|api_?key|credential|private_?key/i', $key) === 1;
    }
}

if (!function_exists('org_log')) {
    function org_log(string $event, string $module, ?string $entityType, ?int $entityId, string $action, string $desc, ?array $meta = null): void
    {
        $req = service('request');
        db_connect()->table('activity_logs')->insert([
            'user_id'       => (int) session()->get('admin_id') ?: null,
            'event_type'    => mb_substr($event, 0, 60),
            'module'        => mb_substr($module, 0, 80),
            'entity_type'   => $entityType,
            'entity_id'     => $entityId,
            'action'        => mb_substr($action, 0, 50),
            'description'   => mb_substr($desc, 0, 1000),
            'ip_address'    => $req->getIPAddress(),
            'user_agent'    => mb_substr((string) $req->getUserAgent(), 0, 500),
            'metadata_json' => $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}

if (!function_exists('org_dt')) {
    function org_dt(?string $v, bool $withTime = true): string
    {
        if (!$v) {
            return '—';
        }
        $t = strtotime($v);
        return $t ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
    }
}

if (!function_exists('org_badge')) {
    function org_badge(?string $status): string
    {
        $s   = strtoupper((string) $status);
        $cls = 'off';
        if (in_array($s, ['ACTIVE', 'AKTIF', 'SYSTEM', 'OWNER'], true)) {
            $cls = 'ok';
        } elseif (in_array($s, ['SUSPENDED', 'DITANGGUHKAN'], true)) {
            $cls = 'warn';
        } elseif (in_array($s, ['INFO', 'CUSTOM'], true)) {
            $cls = 'info';
        }
        return '<span class="badge badge-' . $cls . '">' . esc($s !== '' ? $s : '—') . '</span>';
    }
}

if (!function_exists('org_mask_deep')) {
    /** Samarkan nilai sensitif pada metadata sebelum ditampilkan. */
    function org_mask_deep($data)
    {
        if (is_array($data)) {
            foreach ($data as $k => $v) {
                if (is_string($k) && preg_match('/otp|password|passwd|secret|token|api_?key|code_hash/i', $k)) {
                    $data[$k] = '••••••';
                } else {
                    $data[$k] = org_mask_deep($v);
                }
            }
        }
        return $data;
    }
}
