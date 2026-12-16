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
    <div>
        <h1>Form Serah Terima &amp; Kondisi</h1>
        <div class="muted"><?= esc($booking['invoice_no']) ?> · <?= esc($booking['customer_name_snapshot']) ?> · <?= esc($booking['status']) ?></div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost" href="<?= site_url('backoffice/handovers') ?>">‹ Daftar serah terima</a>
        <a class="btn btn-ghost" href="<?= esc($bookingUrl, 'attr') ?>">Buka booking</a>
    </div>
</div>

<?php if ($handoverType && $canManage && $selectedItem): ?>
<div class="panel">
    <h2 class="panel-title"><?= $handoverType === 'PICKUP' ? 'Pickup item' : 'Return item' ?></h2>
    <div class="alert alert-info">
        <strong><?= esc($selectedItem['item_name_snapshot']) ?></strong> · <?= esc($itemSchedule($selectedItem)) ?>
        · <?= esc($selectedItem['quantity']) ?> unit
    </div>
    <?php $eligibleItems = array_filter($items, static fn ($item) => !empty($item['handover_type'])); ?>
    <?php if (count($eligibleItems) > 1): ?>
    <div class="row-actions" style="margin-bottom:14px">
        <?php foreach ($eligibleItems as $eligibleItem): ?>
        <a class="btn <?= (int) $eligibleItem['id'] === (int) $selectedItem['id'] ? 'btn-primary' : 'btn-ghost' ?> btn-sm"
            href="<?= esc(site_url('backoffice/handovers/' . $bookingSeg . '?item=' . rawurlencode($eligibleItem['enc'])), 'attr') ?>">
            <?= esc($eligibleItem['item_name_snapshot']) ?> · <?= $eligibleItem['handover_type'] === 'PICKUP' ? 'Pickup' : 'Return' ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php if ($handoverType === 'PICKUP' && (float) $booking['balance_due'] > 0): ?>
    <div class="alert alert-error">Masih ada sisa tagihan booking Rp <?= esc(number_format((float) $booking['balance_due'], 0, ',', '.')) ?>. Pastikan sudah disepakati sebelum serah terima.</div>
    <?php endif; ?>
    <form method="post" action="<?= esc($postUrl, 'attr') ?>" onsubmit="return confirm('Catat <?= strtolower($handoverType) ?> untuk item ini?')">
        <?= csrf_field() ?>
        <input type="hidden" name="handover_type" value="<?= esc($handoverType, 'attr') ?>">
        <input type="hidden" name="booking_item_id" value="<?= esc($selectedItem['enc'], 'attr') ?>">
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

        <h3 class="sub-title">Kondisi item ini</h3>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item / unit</th><th>Jumlah</th><th>Kondisi</th><th>Catatan kondisi</th><th>Meter</th><th>Aksesori</th></tr></thead>
                <tbody>
                    <tr>
                        <td><?= esc($selectedItem['item_name_snapshot']) ?><div class="muted"><?= esc($selectedItem['resource_label']) ?></div></td>
                        <td><?= esc(rtrim(rtrim((string) $selectedItem['quantity'], '0'), '.')) ?></td>
                        <td>
                            <select name="items[<?= (int) $selectedItem['id'] ?>][condition]">
                                <?php foreach (['GOOD' => 'Baik', 'MINOR_DAMAGE' => 'Lecet ringan', 'DAMAGED' => 'Rusak', 'MISSING' => 'Hilang / tidak lengkap'] as $value => $label): ?>
                                <option value="<?= esc($value, 'attr') ?>"><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input type="text" name="items[<?= (int) $selectedItem['id'] ?>][notes]" maxlength="1000"></td>
                        <td><input type="number" step="0.01" name="items[<?= (int) $selectedItem['id'] ?>][meter]"></td>
                        <td><input type="text" name="items[<?= (int) $selectedItem['id'] ?>][accessory]" maxlength="1000"></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="form-grid" style="margin-top:16px">
            <div class="full">
                <label for="notes">Catatan serah terima</label>
                <textarea id="notes" name="notes" rows="3" maxlength="2000"></textarea>
            </div>
            <div class="full">
                <button type="submit" class="btn btn-primary">Simpan <?= $handoverType === 'PICKUP' ? 'pickup' : 'return' ?> item</button>
                <?php if ($handoverType === 'RETURN'): ?><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/damages?booking=' . rawurlencode($bookingSeg)), 'attr') ?>">Laporkan kerusakan</a><?php endif; ?>
            </div>
        </div>
    </form>
</div>
<?php elseif (!$handoverType): ?>
<div class="panel">
    <div class="empty-state"><p>Semua item aktif sudah selesai diserahterimakan atau status booking belum mengizinkan tindakan.</p></div>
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
                <?php if (!empty($record['item_names'])): ?><div class="muted"><?= esc(implode(', ', $record['item_names'])) ?></div><?php endif; ?>
                <a href="<?= site_url('backoffice/handovers/detail/' . $record['enc']) ?>">Lihat detail kondisi</a>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
