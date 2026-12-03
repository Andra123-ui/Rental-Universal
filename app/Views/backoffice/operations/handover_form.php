<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div>
        <h1>Form Serah Terima &amp; Kondisi</h1>
        <div class="muted"><?= esc($booking['invoice_no']) ?> · <?= esc($booking['customer_name_snapshot']) ?> · <?= esc($booking['status']) ?></div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost" href="<?= site_url('backoffice/handovers') ?>">‹ Daftar serah terima</a>
        <a class="btn btn-ghost" href="<?= esc($bookingUrl, 'attr') ?>">Buka booking</a>
    </div>
</div>

<?php if ($handoverType && $canManage && $items): ?>
<div class="panel">
    <h2 class="panel-title"><?= $handoverType === 'PICKUP' ? 'Serah terima ke customer (Pickup)' : 'Pengembalian dari customer (Return)' ?></h2>
    <?php if ($handoverType === 'PICKUP' && (float) $booking['balance_due'] > 0): ?>
    <div class="alert alert-error">Masih ada sisa tagihan Rp <?= esc(number_format((float) $booking['balance_due'], 0, ',', '.')) ?>. Pastikan sudah disepakati sebelum serah terima.</div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" action="<?= esc($postUrl, 'attr') ?>" onsubmit="return confirm('Simpan dan selesaikan handover? Status booking akan berubah menjadi <?= $handoverType === 'PICKUP' ? 'ONGOING' : 'COMPLETED' ?>.')">
        <?= csrf_field() ?>
        <input type="hidden" name="handover_type" value="<?= esc($handoverType, 'attr') ?>">
        <input type="hidden" name="return_to_handover_form" value="1">
        <div class="form-grid">
            <div>
                <label for="actual_at">Waktu aktual</label>
                <input id="actual_at" type="datetime-local" name="actual_at" value="<?= esc($nowLocal, 'attr') ?>">
            </div>
            <div>
                <label for="receiver_name">Nama penerima / pengembali</label>
                <input id="receiver_name" type="text" name="receiver_name" maxlength="150" value="<?= esc($booking['customer_name_snapshot'], 'attr') ?>">
            </div>
            <div class="full">
                <label for="location">Lokasi</label>
                <input id="location" type="text" name="location" maxlength="255">
            </div>
        </div>

        <h3 class="sub-title">Kondisi per item</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item / unit</th><th>Jumlah</th><th>Kondisi</th><th>Catatan kondisi</th><th>Meter</th><th>Aksesori</th><th>Foto</th></tr></thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= esc($item['item_name_snapshot']) ?><div class="muted"><?= esc($item['resource_label']) ?></div></td>
                        <td><?= esc(rtrim(rtrim((string) $item['quantity'], '0'), '.')) ?></td>
                        <td>
                            <select name="items[<?= (int) $item['id'] ?>][condition]">
                                <?php foreach (['GOOD' => 'Baik', 'MINOR_DAMAGE' => 'Lecet ringan', 'DAMAGED' => 'Rusak', 'MISSING' => 'Hilang / tidak lengkap'] as $value => $label): ?>
                                <option value="<?= esc($value, 'attr') ?>"><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="items[<?= (int) $item['id'] ?>][notes]" maxlength="1000"></td>
                        <td><input type="number" step="0.01" name="items[<?= (int) $item['id'] ?>][meter]"></td>
                        <td><input type="text" name="items[<?= (int) $item['id'] ?>][accessory]" maxlength="1000"></td>
                        <td><input type="file" name="handover_photos[<?= (int) $item['id'] ?>]" accept="image/jpeg,image/png,image/webp"><div class="hint">JPG, PNG, WebP · maks. 4 MB</div></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="form-grid" style="margin-top:16px">
            <div class="full">
                <label for="notes">Catatan serah terima</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000"></textarea>
            </div>
            <div>
                <label for="signature">Tanda tangan penerima (opsional)</label>
                <input id="signature" type="file" name="signature" accept="image/jpeg,image/png,image/webp">
                <div class="hint">Foto tanda tangan JPG, PNG, WebP · maks. 4 MB</div>
            </div>
            <div class="full">
                <button type="submit" class="btn btn-primary">Simpan &amp; selesaikan serah terima</button>
                <?php if ($handoverType === 'RETURN'): ?><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/damages?booking=' . rawurlencode($bookingSeg)), 'attr') ?>">Laporkan kerusakan</a><?php endif; ?>
            </div>
        </div>
    </form>
</div>
<?php elseif (!$handoverType): ?>
<div class="panel">
    <div class="empty-state"><p>Tidak ada serah terima yang dapat dicatat untuk status booking saat ini.</p></div>
</div>
<?php elseif (!$items): ?>
<div class="panel">
    <div class="empty-state"><p>Booking ini tidak memiliki item aktif untuk diserahterimakan.</p></div>
</div>
<?php else: ?>
<div class="panel">
    <div class="alert alert-error">Anda tidak memiliki izin untuk mencatat serah terima.</div>
</div>
<?php endif; ?>

<?php if ($existing): ?>
<div class="panel" style="margin-top:20px">
    <h2 class="panel-title">Riwayat serah terima booking</h2>
    <ul class="list">
        <?php foreach ($existing as $record): ?>
        <li>
            <div class="list-main">
                <strong><?= $record['handover_type'] === 'PICKUP' ? 'Pickup' : 'Return' ?> · <?= esc($record['actual_at'] ?: 'Waktu tidak tercatat') ?></strong>
                <a href="<?= site_url('backoffice/handovers/detail/' . $record['enc']) ?>">Lihat detail kondisi</a>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
