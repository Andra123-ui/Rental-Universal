<?php
/**
 * Partial bersama RPT-01..05: judul, tab laporan, preset periode, dan form filter.
 * Variabel dari ReportController::common(): $title, $rpt, $f, $extra, $presets,
 * $branches, $lockBranch, $canFinance, $canExport, $exportUrl
 */
$tabs = [
    'dashboard'   => ['Ringkasan', 'backoffice/reports', 'RPT-01'],
    'bookings'    => ['Booking', 'backoffice/reports/bookings', 'RPT-02'],
    'finance'     => ['Keuangan', 'backoffice/reports/finance', 'RPT-03'],
    'utilization' => ['Utilisasi', 'backoffice/reports/utilization', 'RPT-04'],
    'customers'   => ['Customer', 'backoffice/reports/customers', 'RPT-05'],
];
$base = site_url($tabs[$rpt][1]);
?>
<style>
    .tab-link { text-decoration: none; display: inline-block; }
    .chart-box { position: relative; height: 270px; }
    .presets { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 12px; }
    .bar-row { display: flex; align-items: center; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--line-soft); font-size: .88rem; }
    .bar-row:last-child { border-bottom: 0; }
    .bar-name { flex: 0 0 38%; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; }
    .bar-track { flex: 1; height: 8px; border-radius: 999px; background: var(--line-soft); overflow: hidden; }
    .bar-track span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--accent), var(--accent-2)); }
    .bar-val { flex: 0 0 auto; min-width: 70px; text-align: right; font-variant-numeric: tabular-nums; color: var(--ink-soft); }
    .num-r { text-align: right; font-variant-numeric: tabular-nums; }
    .stack { display: flex; flex-direction: column; gap: 22px; }
    .note { font-size: .78rem; color: var(--muted); margin-top: 10px; }
    .alert-line { display: flex; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--line-soft); font-size: .9rem; }
    .alert-line:last-child { border-bottom: 0; }
</style>

<div class="page-head">
    <div>
        <h1><?= esc($title) ?></h1>
        <div class="muted">
            Periode <?= esc(rpt_dt($f['from'], false)) ?> – <?= esc(rpt_dt($f['to'], false)) ?> · <?= (int) $f['days'] ?> hari
            <?php if (!$lockBranch && $f['branch']): ?> · filter cabang aktif<?php endif; ?>
            <?php if ($lockBranch): ?> · khusus cabang Anda<?php endif; ?>
        </div>
    </div>
    <?php if ($canExport && ($rpt !== 'finance' || $canFinance)): ?>
    <a class="btn btn-ghost" href="<?= esc($exportUrl) ?>">Export CSV</a>
    <?php endif; ?>
</div>

<div class="tabs">
    <?php foreach ($tabs as $key => [$label, $uri, $code]):
        if ($key === 'finance' && !$canFinance) {
            continue;
        }
        if (in_array($key, ['bookings', 'utilization', 'customers'], true) && !admin_can('report.view')) {
            continue;
        }
        $qs = http_build_query(array_filter(['from' => $f['from'], 'to' => $f['to'], 'branch' => $lockBranch ? null : $f['branch']]));
    ?>
    <a class="tab tab-link <?= $rpt === $key ? 'active' : '' ?>" href="<?= site_url($uri) . ($qs ? '?' . esc($qs) : '') ?>"><?= esc($label) ?></a>
    <?php endforeach; ?>
</div>

<div class="presets">
    <?php foreach ($presets as $label => [$pf, $pt]):
        $qs = http_build_query(array_filter(['from' => $pf, 'to' => $pt, 'branch' => $lockBranch ? null : $f['branch']]));
    ?>
    <a class="btn btn-ghost btn-sm" href="<?= $base . '?' . esc($qs) ?>"><?= esc($label) ?></a>
    <?php endforeach; ?>
</div>

<form method="get" action="<?= $base ?>" class="filters">
    <div>
        <label for="f-from">Dari</label>
        <input type="date" id="f-from" name="from" value="<?= esc($f['from']) ?>">
    </div>
    <div>
        <label for="f-to">Sampai</label>
        <input type="date" id="f-to" name="to" value="<?= esc($f['to']) ?>">
    </div>
    <?php if (!$lockBranch): ?>
    <div>
        <label for="f-branch">Cabang</label>
        <select id="f-branch" name="branch">
            <option value="">Semua cabang</option>
            <?php foreach ($branches as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= (int) $f['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>

    <?php foreach ($extra as $e): ?>
    <div>
        <label for="f-<?= esc($e['name']) ?>"><?= esc($e['label']) ?></label>
        <select id="f-<?= esc($e['name']) ?>" name="<?= esc($e['name']) ?>">
            <option value="">Semua</option>
            <?php foreach ($e['options'] as $val => $text): ?>
            <option value="<?= esc((string) $val) ?>" <?= (string) $e['value'] === (string) $val ? 'selected' : '' ?>><?= esc((string) $text) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endforeach; ?>

    <div class="f-actions">
        <button type="submit" class="btn btn-primary">Terapkan</button>
        <a class="btn btn-ghost" href="<?= $base ?>">Reset</a>
    </div>
</form>
