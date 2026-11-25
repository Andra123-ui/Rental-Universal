<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<?= $this->include('backoffice/reports/_top') ?>

<?php
$deadN   = $s['st']['CANCELLED'] + $s['st']['EXPIRED'];
$deadPct = $s['total'] > 0 ? round($deadN / $s['total'] * 100, 1) : 0;
$active  = $s['st']['PENDING'] + $s['st']['CONFIRMED'] + $s['st']['ONGOING'];
?>

<div class="stats-bar">
    <div class="stat">
        <div class="stat-label">Booking dibuat</div>
        <div class="stat-value"><?= rpt_num($s['total']) ?></div>
        <div class="stat-sub">pada periode ini</div>
    </div>
    <div class="stat">
        <div class="stat-label">Aktif</div>
        <div class="stat-value"><?= rpt_num($active) ?></div>
        <div class="stat-sub"><?= (int) $s['st']['PENDING'] ?> pending · <?= (int) $s['st']['CONFIRMED'] ?> confirmed · <?= (int) $s['st']['ONGOING'] ?> berjalan</div>
    </div>
    <div class="stat">
        <div class="stat-label">Selesai</div>
        <div class="stat-value"><?= rpt_num($s['st']['COMPLETED']) ?></div>
        <div class="stat-sub">booking COMPLETED</div>
    </div>
    <div class="stat">
        <div class="stat-label">Batal / expired</div>
        <div class="stat-value"><?= rpt_num($deadN) ?><small><?= $deadPct ?>%</small></div>
        <div class="stat-sub"><?= (int) $s['st']['CANCELLED'] ?> batal · <?= (int) $s['st']['EXPIRED'] ?> expired</div>
    </div>
</div>

<div class="stats-bar">
    <?php if ($finance): ?>
    <div class="stat highlight">
        <div class="stat-label">Nilai sewa</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($s['revenue']) ?></div>
        <div class="stat-sub">di luar deposit, tanpa batal/expired</div>
    </div>
    <div class="stat">
        <div class="stat-label">Kas masuk bersih</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($s['cash_in'] - $s['refund']) ?></div>
        <div class="stat-sub"><?= rpt_rp($s['cash_in']) ?> masuk · <?= rpt_rp($s['refund']) ?> refund</div>
    </div>
    <div class="stat">
        <div class="stat-label">Outstanding</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($s['outstanding']) ?></div>
        <div class="stat-sub">sisa tagihan booking aktif</div>
    </div>
    <?php else: ?>
    <div class="stat">
        <div class="stat-label">Customer aktif</div>
        <div class="stat-value"><?= rpt_num($s['active_customers']) ?></div>
        <div class="stat-sub">punya booking pada periode</div>
    </div>
    <div class="stat">
        <div class="stat-label">Customer repeat</div>
        <div class="stat-value"><?= rpt_num($s['repeat_customers']) ?></div>
        <div class="stat-sub">minimal 2 booking</div>
    </div>
    <div class="stat">
        <div class="stat-label">Resource</div>
        <div class="stat-value"><?= rpt_num($util['resources']) ?></div>
        <div class="stat-sub"><?= (int) $util['idle'] ?> belum terpakai</div>
    </div>
    <?php endif; ?>
    <div class="stat">
        <div class="stat-label">Utilisasi</div>
        <div class="stat-value"><?= $util['pct'] ?><small>%</small></div>
        <div class="util-track"><span style="width:<?= min(100, (float) $util['pct']) ?>%"></span></div>
        <?php if ($utilClamped): ?><div class="stat-sub">92 hari terakhir dalam periode</div><?php endif; ?>
    </div>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <div class="panel">
        <h2 class="panel-title">Booking per <?= $trend['monthly'] ? 'bulan' : 'hari' ?></h2>
        <div class="chart-box"><canvas id="chBookings"></canvas></div>
    </div>
    <?php if ($finance): ?>
    <div class="panel">
        <h2 class="panel-title">Nilai sewa per <?= $trend['monthly'] ? 'bulan' : 'hari' ?></h2>
        <div class="chart-box"><canvas id="chRevenue"></canvas></div>
    </div>
    <?php else: ?>
    <div class="panel">
        <h2 class="panel-title">Perlu perhatian</h2>
        <div class="alert-line"><span>Booking berjalan lewat jatuh tempo</span><strong><?= (int) $s['alerts']['overdue'] ?></strong></div>
        <div class="alert-line"><span>Maintenance 7 hari ke depan</span><strong><?= (int) $s['alerts']['maint'] ?></strong></div>
        <div class="alert-line"><span>Blackout aktif 7 hari ke depan</span><strong><?= (int) $s['alerts']['blackout'] ?></strong></div>
    </div>
    <?php endif; ?>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <div class="panel">
        <h2 class="panel-title">Item terpopuler</h2>
        <?php if (!$s['topItems']): ?>
        <div class="empty-state"><p>Belum ada item yang dipesan pada periode ini.</p></div>
        <?php else:
            $max = max(array_map(static fn ($r) => (int) $r['n'], $s['topItems'])) ?: 1;
            foreach ($s['topItems'] as $r): ?>
        <div class="bar-row">
            <div class="bar-name" title="<?= esc($r['name']) ?>"><?= esc($r['name']) ?></div>
            <div class="bar-track"><span style="width:<?= round($r['n'] / $max * 100) ?>%"></span></div>
            <div class="bar-val"><?= (int) $r['n'] ?> booking</div>
        </div>
        <?php endforeach; endif; ?>
    </div>

    <?php if ($finance): ?>
    <div class="panel">
        <h2 class="panel-title">Metode pembayaran</h2>
        <?php if (!$s['mix']): ?>
        <div class="empty-state"><p>Belum ada pembayaran pada periode ini.</p></div>
        <?php else:
            $max = max(array_map(static fn ($r) => (float) $r['v'], $s['mix'])) ?: 1;
            foreach ($s['mix'] as $r): ?>
        <div class="bar-row">
            <div class="bar-name"><?= esc($r['name']) ?></div>
            <div class="bar-track"><span style="width:<?= round($r['v'] / $max * 100) ?>%"></span></div>
            <div class="bar-val"><?= rpt_rp($r['v']) ?></div>
        </div>
        <?php endforeach; endif; ?>
    </div>
    <?php endif; ?>
</div>

<?php if ($finance): ?>
<div class="panel">
    <h2 class="panel-title">Perlu perhatian</h2>
    <div class="alert-line"><span>Booking berjalan lewat jatuh tempo pengembalian</span><strong><?= (int) $s['alerts']['overdue'] ?></strong></div>
    <div class="alert-line"><span>Booking dengan sisa tagihan (confirmed / berjalan / selesai)</span><strong><?= (int) $s['alerts']['unpaid_n'] ?> · <?= rpt_rp($s['alerts']['unpaid_v']) ?></strong></div>
    <div class="alert-line"><span>Pembayaran menunggu verifikasi</span><strong><?= (int) $s['alerts']['pending_pay'] ?></strong></div>
    <div class="alert-line"><span>Maintenance dalam 7 hari ke depan</span><strong><?= (int) $s['alerts']['maint'] ?></strong></div>
    <div class="alert-line"><span>Blackout aktif dalam 7 hari ke depan</span><strong><?= (int) $s['alerts']['blackout'] ?></strong></div>
</div>
<?php endif; ?>

<p class="note">
    Booking dihitung per tanggal dibuat. Nilai sewa = grand total dikurangi deposit; booking batal/expired tidak dihitung.
    Kas masuk berasal dari pembayaran berstatus PAID (deposit dipisahkan).
</p>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var labels = <?= json_encode($trend['labels'], JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var opt = function (money) {
        return {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: money ? { callback: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } } : { precision: 0 } } }
        };
    };
    new Chart(document.getElementById('chBookings'), {
        type: 'bar',
        data: { labels: labels, datasets: [{ data: <?= json_encode($trend['bookings']) ?>, backgroundColor: '#4F46E5', borderRadius: 4 }] },
        options: opt(false)
    });
    <?php if ($finance): ?>
    new Chart(document.getElementById('chRevenue'), {
        type: 'line',
        data: { labels: labels, datasets: [{ data: <?= json_encode($trend['revenue']) ?>, borderColor: '#06B6D4', backgroundColor: 'rgba(6,182,212,.12)', fill: true, tension: .3, pointRadius: 2 }] },
        options: opt(true)
    });
    <?php endif; ?>
})();
</script>

<?= $this->endSection() ?>
