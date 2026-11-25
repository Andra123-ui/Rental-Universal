<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<?= $this->include('backoffice/reports/_top') ?>

<?php $sm = $u['summary']; ?>

<?php if ($clamped): ?>
<div class="alert alert-error" style="background:var(--warn-bg);color:var(--warn-fg);border-color:#FDE68A">
    Periode dibatasi maksimal 92 hari. Laporan ini memakai <?= esc(rpt_dt($uFrom, false)) ?> – <?= esc(rpt_dt($uTo, false)) ?>.
</div>
<?php endif; ?>

<div class="stats-bar">
    <div class="stat highlight">
        <div class="stat-label">Utilisasi total</div>
        <div class="stat-value"><?= $sm['pct'] ?><small>%</small></div>
        <div class="util-track"><span style="width:<?= min(100, (float) $sm['pct']) ?>%"></span></div>
    </div>
    <div class="stat">
        <div class="stat-label">Resource</div>
        <div class="stat-value"><?= rpt_num($sm['resources']) ?></div>
        <div class="stat-sub"><?= (int) $sm['idle'] ?> belum terpakai</div>
    </div>
    <div class="stat">
        <div class="stat-label">Jam terpakai</div>
        <div class="stat-value"><?= rpt_num($sm['booked_h'], 1) ?></div>
        <div class="stat-sub">terbobot qty alokasi</div>
    </div>
    <div class="stat">
        <div class="stat-label">Jam downtime</div>
        <div class="stat-value"><?= rpt_num($sm['down_h'], 1) ?></div>
        <div class="stat-sub">maintenance + blackout</div>
    </div>
</div>

<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title">Tren utilisasi harian (seluruh resource terfilter)</h2>
    <?php if (!$u['timeline']['labels']): ?>
    <div class="empty-state"><p>Tidak ada resource pada filter ini.</p></div>
    <?php else: ?>
    <div class="chart-box"><canvas id="chUtil"></canvas></div>
    <?php endif; ?>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <div class="panel">
        <h2 class="panel-title">Paling sering dipakai</h2>
        <?php foreach ($top as $r): ?>
        <div class="bar-row">
            <div class="bar-name" title="<?= esc($r['resource_name']) ?>"><?= esc($r['resource_name']) ?></div>
            <div class="bar-track"><span style="width:<?= (float) $r['pct'] ?>%"></span></div>
            <div class="bar-val"><?= $r['pct'] ?>%</div>
        </div>
        <?php endforeach; ?>
        <?php if (!$top): ?><div class="empty-state"><p>Tidak ada data.</p></div><?php endif; ?>
    </div>
    <div class="panel">
        <h2 class="panel-title">Paling jarang dipakai</h2>
        <?php foreach ($low as $r): ?>
        <div class="bar-row">
            <div class="bar-name" title="<?= esc($r['resource_name']) ?>"><?= esc($r['resource_name']) ?></div>
            <div class="bar-track"><span style="width:<?= (float) $r['pct'] ?>%"></span></div>
            <div class="bar-val"><?= $r['pct'] ?>%</div>
        </div>
        <?php endforeach; ?>
        <?php if (!$low): ?><div class="empty-state"><p>Tidak ada data.</p></div><?php endif; ?>
    </div>
</div>

<div class="panel">
    <h2 class="panel-title">Semua resource</h2>
    <?php if (!$u['rows']): ?>
    <div class="empty-state"><p>Tidak ada resource yang cocok dengan filter.</p></div>
    <?php else:
        $rows = $u['rows'];
        usort($rows, static fn ($a, $b) => $b['pct'] <=> $a['pct']); ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <th>Kode</th><th>Resource</th><th>Item</th><th>Cabang</th><th class="num-r">Kap.</th>
            <th class="num-r">Jam terpakai</th><th class="num-r">Jam downtime</th><th style="width:22%">Utilisasi</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= esc($r['resource_code']) ?></td>
            <td><?= esc($r['resource_name']) ?><div class="muted"><?= esc($r['resource_type']) ?></div></td>
            <td><?= esc($r['item_name']) ?></td>
            <td><?= esc($r['branch_name'] ?? '—') ?></td>
            <td class="num-r"><?= rpt_num($r['cap'], 0) ?></td>
            <td class="num-r"><?= rpt_num($r['booked_min'] / 60, 1) ?></td>
            <td class="num-r"><?= rpt_num($r['down_min'] / 60, 1) ?></td>
            <td>
                <div style="display:flex;align-items:center;gap:10px">
                    <div class="bar-track"><span style="width:<?= (float) $r['pct'] ?>%"></span></div>
                    <strong class="num-r" style="min-width:48px"><?= $r['pct'] ?>%</strong>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<p class="note">
    Utilisasi = jam terpakai (alokasi aktif × qty) ÷ (jam periode − downtime) × kapasitas. Maintenance dan blackout dipisahkan dari jam terpakai.
    Alokasi CANCELLED/RELEASED tidak dihitung. Downtime yang saling tumpang tindih dihitung ganda.
</p>

<?php if ($u['timeline']['labels']): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chUtil'), {
    type: 'line',
    data: {
        labels: <?= json_encode($u['timeline']['labels'], JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        datasets: [{ data: <?= json_encode($u['timeline']['pct']) ?>, borderColor: '#4F46E5', backgroundColor: 'rgba(79,70,229,.12)', fill: true, tension: .3, pointRadius: 2 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { min: 0, max: 100, ticks: { callback: function (v) { return v + '%'; } } } }
    }
});
</script>
<?php endif; ?>

<?= $this->endSection() ?>
