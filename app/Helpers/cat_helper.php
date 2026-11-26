<?php

/**
 * Helper modul Resource / Paket / Harga / Ketersediaan / Blackout.
 * Dimuat lewat helper('cat'). Memakai fungsi dari helper('org') (org_log, org_badge, org_dt, ...).
 */

if (!function_exists('cat_rp')) {
    function cat_rp($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }
}

if (!function_exists('cat_num')) {
    /** 3.00 -> 3 ; 2.50 -> 2,5 */
    function cat_num($n): string
    {
        $s = rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
        return $s === '' ? '0' : $s;
    }
}

if (!function_exists('cat_days')) {
    /** Hari 1-7 (ISO, 7 = Minggu). Nilai 0 dari data lama dianggap Minggu. */
    function cat_days(): array
    {
        return [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    }
}

if (!function_exists('cat_day')) {
    function cat_day($n): string
    {
        if ($n === null || $n === '') {
            return 'Setiap hari';
        }
        $n = (int) $n;
        if ($n === 0) {
            return 'Minggu (0)';
        }
        return cat_days()[$n] ?? '—';
    }
}

if (!function_exists('cat_time')) {
    function cat_time(?string $t): string
    {
        return $t ? substr($t, 0, 5) : '—';
    }
}

if (!function_exists('cat_pill')) {
    /** Badge kecil dengan kelas warna manual: ok | warn | danger | info | off */
    function cat_pill(string $label, string $cls = 'off'): string
    {
        return '<span class="badge badge-' . esc($cls) . '">' . esc($label) . '</span>';
    }
}

if (!function_exists('cat_dt_input')) {
    /** 'Y-m-d H:i:s' -> 'Y-m-d\TH:i' untuk <input type="datetime-local"> */
    function cat_dt_input(?string $v): string
    {
        $t = $v ? strtotime($v) : false;
        return $t ? date('Y-m-d\TH:i', $t) : '';
    }
}

if (!function_exists('cat_parse_dt')) {
    /** Hasil input datetime-local -> 'Y-m-d H:i:00' atau null bila tidak valid. */
    function cat_parse_dt($v): ?string
    {
        if (!is_string($v) || $v === '') {
            return null;
        }
        $d = \DateTime::createFromFormat('Y-m-d\TH:i', $v);
        return ($d && $d->format('Y-m-d\TH:i') === $v) ? $d->format('Y-m-d H:i:00') : null;
    }
}

if (!function_exists('cat_parse_date')) {
    function cat_parse_date($v): ?string
    {
        if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || !strtotime($v)) {
            return null;
        }
        return $v;
    }
}

if (!function_exists('cat_parse_time')) {
    /** 'HH:MM' atau 'HH:MM:SS' -> 'HH:MM:SS' atau null. */
    function cat_parse_time($v): ?string
    {
        if (!is_string($v) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $v)) {
            return null;
        }
        return strlen($v) === 5 ? $v . ':00' : $v;
    }
}

if (!function_exists('cat_num_or_null')) {
    function cat_num_or_null($v): ?float
    {
        if (!is_string($v) && !is_int($v) && !is_float($v)) {
            return null;
        }
        $v = trim((string) $v);
        return ($v !== '' && is_numeric($v)) ? (float) $v : null;
    }
}
