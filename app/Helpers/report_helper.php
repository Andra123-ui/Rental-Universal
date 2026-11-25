<?php

/**
 * Helper tampilan untuk modul Dokumen, Notifikasi, dan Laporan backoffice.
 * Dimuat lewat helper('report').
 */

if (!function_exists('rpt_rp')) {
    function rpt_rp($n): string
    {
        $n = (float) $n;
        return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    }
}

if (!function_exists('rpt_num')) {
    function rpt_num($n, int $decimals = 0): string
    {
        return number_format((float) $n, $decimals, ',', '.');
    }
}

if (!function_exists('rpt_dt')) {
    function rpt_dt(?string $v, bool $withTime = true): string
    {
        if (!$v) {
            return '—';
        }
        $t = strtotime($v);
        return $t ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
    }
}

if (!function_exists('rpt_mask_phone')) {
    /** +6289523586766 -> +62895•••766 */
    function rpt_mask_phone(?string $p, string $dot = '•••'): string
    {
        $p = (string) $p;
        if (strlen($p) <= 8) {
            return $p;
        }
        return substr($p, 0, 5) . $dot . substr($p, -3);
    }
}

if (!function_exists('rpt_mask_number')) {
    /** Nomor identitas: tampilkan 4 digit terakhir saja. */
    function rpt_mask_number(?string $n, string $dot = '•'): string
    {
        $n = (string) $n;
        if ($n === '') {
            return '—';
        }
        if (strlen($n) <= 4) {
            return $n;
        }
        return str_repeat($dot, strlen($n) - 4) . substr($n, -4);
    }
}

if (!function_exists('rpt_badge')) {
    function rpt_badge(?string $status): string
    {
        $s = strtoupper((string) $status);

        $map = [
            'ok'     => ['COMPLETED', 'PAID', 'VERIFIED', 'SENT', 'ACTIVE', 'CUSTOMER'],
            'warn'   => ['PENDING', 'PARTIAL', 'QUEUED', 'SCHEDULED'],
            'info'   => ['CONFIRMED', 'ONGOING', 'IN_PROGRESS'],
            'danger' => ['FAILED', 'REJECTED', 'UNPAID', 'SUSPENDED', 'BLOCKED'],
            'off'    => ['CANCELLED', 'EXPIRED', 'REFUNDED', 'CLOSED', 'UNVERIFIED', 'INTERNAL'],
        ];

        $cls = 'off';
        foreach ($map as $k => $list) {
            if (in_array($s, $list, true)) {
                $cls = $k;
                break;
            }
        }

        return '<span class="badge badge-' . $cls . '">' . esc($s !== '' ? $s : '—') . '</span>';
    }
}

if (!function_exists('rpt_bytes')) {
    function rpt_bytes(?int $b): string
    {
        if ($b === null) {
            return '—';
        }
        if ($b < 1024) {
            return $b . ' B';
        }
        if ($b < 1048576) {
            return round($b / 1024, 1) . ' KB';
        }
        return round($b / 1048576, 1) . ' MB';
    }
}
