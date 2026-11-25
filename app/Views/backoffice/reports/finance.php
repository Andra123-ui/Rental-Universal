<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<?= $this->include('backoffice/reports/_top') ?>

<div class="stats-bar">
    <div class="stat highlight">
        <div class="stat-label">Nilai sewa (ditagih)</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($billed) ?></div>
        <div class="stat-sub">booking dibuat pada periode</div>
    </div>
    <div class="stat">
        <div class="stat-label">Kas masuk sewa</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($sum['rental_in']) ?></div>
        <div class="stat-sub">pembayaran PAID, tanpa deposit</div>
    </div>
    <div class="stat">
        <div class="stat-label">Refund</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($sum['refund_out']) ?></div>
        <div class="stat-sub">kas keluar non-deposit</div>
    </div>
    <div class="stat">
        <div class="stat-label">Kas bersih</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($sum['rental_in'] - $sum['refund_out']) ?></div>
        <div class="stat-sub">masuk dikurangi refund</div>
    </div>
</div>

<div class="stats-bar">
    <div class="stat">
        <div class="stat-label">Outstanding</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($outstanding) ?></div>
        <div class="stat-sub">sisa tagihan booking aktif</div>
    </div>
    <div class="stat">
        <div class="stat-label">Deposit masuk / kembali</div>
        <div class="stat-value" style="font-size:1.35rem"><?= rpt_rp($sum['dep_in']) ?></div>
        <div class="stat-sub">dikembalikan <?= rpt_rp($sum['dep_out']) ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Saldo deposit ditahan</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($depHeld) ?></div>
        <div class="stat-sub">seluruh waktu · potongan periode <?= rpt_rp($withheld) ?></div>
    </div>
    <div class="stat">
        <div class="stat-label">Menunggu verifikasi</div>
        <div class="stat-value"><?= (int) $pendingN ?></div>
        <div class="stat-sub"><?= rpt_rp($pendingV) ?> pembayaran masuk</div>
    </div>
</div>

<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title">Arus kas sewa (tanpa deposit)</h2>
    <div class="chart-box"><canvas id="chCash"></canvas></div>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <div class="panel">
        <h2 class="panel-title">Per metode pembayaran</h2>
        <?php if (!$methods): ?>
        <div class="empty-state"><p>Belum ada pembayaran pada periode ini.</p></div>
        <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Metode</th><th class="num-r">Transaksi</th><th class="num-r">Masuk</th><th class="num-r">Keluar</th></tr></thead>
            <tbody>
            <?php foreach ($methods as $r): ?>
            <tr><td><?= esc($r['name']) ?></td><td class="num-r"><?= (int) $r['n'] ?></td><td class="num-r"><?= rpt_rp($r['v_in']) ?></td><td class="num-r"><?= rpt_rp($r['v_out']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">Biaya tambahan</h2>
        <?php if (!$charges): ?>
        <div class="empty-state"><p>Tidak ada biaya tambahan pada periode ini.</p></div>
        <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Jenis</th><th class="num-r">Jumlah</th><th class="num-r">Total</th></tr></thead>
            <tbody>
            <?php foreach ($charges as $r): ?>
            <tr><td><?= esc($r['name']) ?></td><td class="num-r"><?= (int) $r['n'] ?></td><td class="num-r"><?= rpt_rp($r['v']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <h2 class="panel-title">Rincian pembayaran (<?= rpt_num($count) ?>)</h2>
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Tidak ada pembayaran yang cocok dengan filter.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <th>No pembayaran</th><th>Dibayar</th><th>Invoice</th><th>Customer</th><th>Tipe</th><th>Metode</th><th class="num-r">Nominal</th><th>Cabang</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= esc($r['payment_no']) ?></td>
            <td><?= esc(rpt_dt($r['paid_at'])) ?></td>
            <td><a class="inv" href="<?= esc($r['url']) ?>"><?= esc($r['invoice_no']) ?></a></td>
            <td><?= esc($r['customer_name_snapshot']) ?></td>
            <td><?= esc($r['payment_type']) ?> <span class="badge <?= $r['direction'] === 'OUT' ? 'badge-danger' : 'badge-ok' ?>"><?= esc($r['direction']) ?></span></td>
            <td><?= esc($r['method']) ?></td>
            <td class="num-r <?= $r['direction'] === 'OUT' ? 'text-danger' : '' ?>"><?= $r['direction'] === 'OUT' ? '-' : '' ?><?= rpt_rp($r['amount']) ?></td>
            <td><?= esc($r['branch_name'] ?? '—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<p class="note">
    Kas dihitung dari pembayaran berstatus PAID per tanggal bayar. Deposit refundable dipisahkan dari pendapatan; refund dihitung sebagai pembayaran arah OUT.
    Pembayaran lama bertipe RENTAL_PAYMENT dari simulasi gateway dapat sudah memuat nominal deposit di dalamnya.
</p>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chCash'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($cash['labels'], JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        datasets: [
            { label: 'Masuk', data: <?= json_encode($cash['in']) ?>, backgroundColor: '#4F46E5', borderRadius: 4 },
            { label: 'Keluar (refund)', data: <?= json_encode($cash['out']) ?>, backgroundColor: '#F87171', borderRadius: 4 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return 'Rp ' + Number(v).toLocaleString('id-ID'); } } } }
    }
});
</script>

<?= $this->endSection() ?>
