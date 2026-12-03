<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div>
        <h1><?= $handover['handover_type'] === 'PICKUP' ? 'Serah Terima (Pickup)' : 'Pengembalian (Return)' ?></h1>
        <div class="muted"><?= esc($handover['invoice_no']) ?> · <?= esc($handover['actual_at'] ?: 'Waktu belum tercatat') ?></div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost" href="<?= site_url('backoffice/handovers') ?>">‹ Daftar serah terima</a>
        <a class="btn btn-primary" href="<?= esc($bookingUrl, 'attr') ?>">Buka booking</a>
        <button class="btn btn-ghost" type="button" onclick="window.print()">Cetak / unduh laporan</button>
    </div>
</div>

<div class="panel" style="margin-bottom:20px">
    <h2 class="panel-title">Informasi serah terima</h2>
    <dl class="dl">
        <dt>Invoice</dt><dd><?= esc($handover['invoice_no']) ?></dd>
        <dt>Customer</dt><dd><?= esc($handover['customer_name_snapshot']) ?></dd>
        <dt>Jenis</dt><dd><?= esc($handover['handover_type']) ?></dd>
        <dt>Penerima</dt><dd><?= esc($handover['customer_receiver_name'] ?: '—') ?></dd>
        <dt>Lokasi</dt><dd><?= esc($handover['location'] ?: '—') ?></dd>
        <dt>Petugas</dt><dd><?= esc($handover['handled_by'] ?: '—') ?></dd>
        <dt>Catatan</dt><dd><?= $handover['notes'] ? nl2br(esc($handover['notes'])) : '—' ?></dd>
        <dt>Tanda tangan</dt><dd><?php if ($handover['signature_url']): ?><a href="<?= esc($handover['signature_url'], 'attr') ?>" target="_blank" rel="noopener">Lihat tanda tangan</a><?php else: ?>Belum ada<?php endif; ?></dd>
    </dl>
</div>

<div class="panel">
    <h2 class="panel-title">Kondisi item</h2>
    <?php if (!$details): ?>
    <div class="empty-state"><p>Belum ada detail kondisi item untuk serah terima ini.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Item</th><th>Unit</th><th>Jumlah</th><th>Kondisi</th><th>Catatan</th><th>Meter</th><th>Aksesori</th><th>Foto</th></tr></thead>
            <tbody>
                <?php foreach ($details as $detail): ?>
                <tr>
                    <td><?= esc($detail['item_name_snapshot']) ?></td>
                    <td><?= esc($detail['resource_name'] ?: '—') ?><?= $detail['resource_code'] ? ' · ' . esc($detail['resource_code']) : '' ?></td>
                    <td><?= esc(rtrim(rtrim((string) $detail['quantity'], '0'), '.')) ?></td>
                    <td><?= esc(str_replace('_', ' ', $detail['condition_status'])) ?></td>
                    <td><?= esc($detail['condition_notes'] ?: '—') ?></td>
                    <td><?= esc($detail['meter_value'] !== null ? (string) $detail['meter_value'] : '—') ?></td>
                    <td><?= esc($detail['accessory_notes'] ?: '—') ?></td>
                    <td><?php if ($detail['photo_url']): ?><a href="<?= esc($detail['photo_url'], 'attr') ?>" target="_blank" rel="noopener">Lihat foto</a><?php else: ?>—<?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
@media print {
    .sidebar, .page-head .quick { display: none !important; }
    .main { padding: 0 !important; }
    body { background: #fff !important; }
    .panel { border: 0 !important; box-shadow: none !important; }
}
</style>

<?= $this->endSection() ?>
