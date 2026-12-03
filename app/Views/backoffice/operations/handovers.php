<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div><h1>OPS-02 · Antrean Serah Terima</h1><div class="muted"><?= count($queue) ?> booking menunggu pickup / return · <?= number_format((int) $total) ?> riwayat</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/bookings'), 'attr') ?>">Buka booking</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari booking / customer</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Invoice atau nama customer"></div>
    <div><label for="status">Jenis serah terima</label><select id="status" name="status"><option value="">Semua</option><option value="PICKUP" <?= $filters['status'] === 'PICKUP' ? 'selected' : '' ?>>Pickup</option><option value="RETURN" <?= $filters['status'] === 'RETURN' ? 'selected' : '' ?>>Return</option></select></div>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<div class="panel" style="margin-bottom:20px">
    <h2 class="panel-title">Antrean aktif</h2>
    <?php if (!$queue): ?><div class="empty-state"><p>Tidak ada booking yang menunggu serah terima.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Jadwal / alert</th><th>Booking / customer</th><th>Cabang</th><th>Tahap</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($queue as $booking): ?>
            <tr>
                <td><?= esc($booking['start_at'] ?: '—') ?><div class="muted">s/d <?= esc($booking['end_at'] ?: '—') ?></div><?php if ($booking['overdue']): ?><span class="badge badge-danger">Return terlambat</span><?php endif; ?></td>
                <td><a class="inv" href="<?= esc($booking['booking_url'], 'attr') ?>"><?= esc($booking['invoice_no']) ?></a><div class="muted"><?= esc($booking['customer_name_snapshot']) ?></div></td>
                <td><?= esc($booking['branch_name'] ?: '—') ?></td>
                <td><?= $booking['handover_type'] === 'PICKUP' ? 'Pickup · siap diserahkan' : 'Return · menunggu pengembalian' ?></td>
                <td><div class="row-actions">
                    <a class="btn btn-primary btn-sm" href="<?= esc($booking['form_url'], 'attr') ?>"><?= $booking['handover_type'] === 'PICKUP' ? 'Mulai / catat pickup' : 'Selesaikan / catat return' ?></a>
                    <a class="btn btn-ghost btn-sm" href="<?= esc($booking['booking_url'], 'attr') ?>">Buka booking</a>
                </div></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="panel">
    <h2 class="panel-title">Riwayat serah terima</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Belum ada riwayat yang cocok dengan filter.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Waktu aktual</th><th>Invoice / customer</th><th>Jadwal booking</th><th>Jenis</th><th>Penerima / pengembali</th><th>Petugas</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?>
            <tr>
                <td><?= esc($row['actual_at'] ?: '—') ?></td>
                <td><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                <td><?= esc($row['start_at'] ?: '—') ?><div class="muted">s/d <?= esc($row['end_at'] ?: '—') ?></div></td>
                <td><?= esc($row['handover_type']) ?></td>
                <td><?= esc($row['customer_receiver_name'] ?: '—') ?></td>
                <td><?= esc($row['handled_by'] ?: '—') ?></td>
                <td><div class="row-actions"><a class="btn btn-ghost btn-sm" href="<?= esc($row['detail_url'], 'attr') ?>">Detail / cetak</a><a class="btn btn-ghost btn-sm" href="<?= esc($row['booking_url'], 'attr') ?>">Booking</a></div></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> serah terima</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
