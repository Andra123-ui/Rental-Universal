<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php
$itemSchedule = static function (array $item) {
    $start = strtotime((string) $item['start_at']);
    $end = strtotime((string) $item['end_at']);
    if (!$start || !$end) { return '-'; }
    if (in_array(strtoupper((string) ($item['duration_unit'] ?? '')), ['DAY', 'FULL_DAY', 'NIGHT'], true)) {
        if (date('H:i:s', $end) === '00:00:00' && date('Y-m-d', $end) > date('Y-m-d', $start)) { $end--; }
        $startLabel = date('d/m/Y', $start);
        $endLabel = date('d/m/Y', $end);
        return $startLabel . ($endLabel !== $startLabel ? ' - ' . $endLabel : '');
    }
    return date('d/m/Y H:i', $start) . ' - ' . date('d/m/Y H:i', $end);
};
?>

<div class="page-head">
    <div><h1>OPS-02 · Antrean Serah Terima</h1><div class="muted"><?= count($queue) ?> item menunggu pickup / return · <?= number_format((int) $total) ?> riwayat</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/bookings'), 'attr') ?>">Buka booking</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari booking / customer / item</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Invoice, customer, atau item"></div>
    <div><label for="status">Jenis serah terima</label><select id="status" name="status"><option value="">Semua</option><option value="PICKUP" <?= $filters['status'] === 'PICKUP' ? 'selected' : '' ?>>Pickup</option><option value="RETURN" <?= $filters['status'] === 'RETURN' ? 'selected' : '' ?>>Return</option></select></div>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<div class="panel" style="margin-bottom:20px">
    <h2 class="panel-title">Antrean aktif</h2>
    <?php if (!$queue): ?><div class="empty-state"><p>Tidak ada item yang menunggu serah terima.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Jadwal item / alert</th><th>Booking / item / customer</th><th>Cabang</th><th>Tahap</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($queue as $booking): ?>
            <tr>
                <td><?= esc($itemSchedule($booking)) ?><?php if ($booking['overdue']): ?><div><span class="badge badge-danger">Return terlambat</span></div><?php endif; ?></td>
                <td><a class="inv" href="<?= esc($booking['booking_url'], 'attr') ?>"><?= esc($booking['invoice_no']) ?></a><div><strong><?= esc($booking['item_name_snapshot']) ?></strong></div><div class="muted"><?= esc($booking['customer_name_snapshot']) ?></div></td>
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
        <thead><tr><th>Waktu aktual</th><th>Invoice / customer</th><th>Item</th><th>Jadwal booking</th><th>Jenis</th><th>Penerima / pengembali</th><th>Petugas</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?>
            <tr>
                <td><?= esc($row['actual_at'] ?: '—') ?></td>
                <td><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                <td><?= esc(implode(', ', $row['item_names'])) ?></td>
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
