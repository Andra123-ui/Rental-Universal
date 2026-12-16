<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div><h1>OPS-04 · Kerusakan / Kehilangan</h1><div class="muted"><?= number_format((int) $total) ?> laporan · cek sumber handover, review estimasi, dan tindak lanjut biaya</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/maintenance'), 'attr') ?>">Buka maintenance</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari laporan</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Invoice, customer, deskripsi"></div>
    <div><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></div>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<?php if ($canManage): ?>
<details class="form-box" style="margin-bottom:18px" open>
    <summary>+ Laporkan kerusakan / kehilangan</summary>
    <?php if (!$bookingOptions): ?><p class="muted">Tidak ada booking untuk dilaporkan.</p><?php else: ?>
    <form method="post" enctype="multipart/form-data" action="<?= esc($reportUrl, 'attr') ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="full"><label for="booking_id">Booking</label><select id="booking_id" name="booking_id" required><option value="">Pilih booking</option><?php foreach ($bookingOptions as $booking): ?><option value="<?= esc($booking['enc'], 'attr') ?>" <?= isset($prefillBooking) && $prefillBooking === $booking['enc'] ? 'selected' : '' ?>><?= esc($booking['invoice_no'] . ' · ' . $booking['customer_name_snapshot'] . ' · ' . $booking['status']) ?></option><?php endforeach; ?></select></div>
            <div><label for="resource_id">Resource / item</label><select id="resource_id" name="resource_id"><option value="">Tidak diketahui / tidak terkait</option><?php foreach ($resourceOptions as $resource): ?><option value="<?= (int) $resource['id'] ?>"><?= esc($resource['resource_name'] . ' · ' . $resource['resource_code']) ?></option><?php endforeach; ?></select></div>
            <div><label for="damage_type">Jenis</label><select id="damage_type" name="damage_type" required><?php foreach (['DAMAGE' => 'Rusak', 'MISSING' => 'Hilang', 'MINOR_DAMAGE' => 'Kerusakan ringan', 'OTHER' => 'Lainnya'] as $value => $label): ?><option value="<?= esc($value, 'attr') ?>"><?= esc($label) ?></option><?php endforeach; ?></select></div>
            <div class="full"><label for="description">Deskripsi / bukti kejadian</label><textarea id="description" name="description" rows="3" maxlength="2000" required></textarea></div>
            <div><label for="estimated_cost">Estimasi biaya (Rp)</label><input id="estimated_cost" type="number" name="estimated_cost" min="0" step="1" value="0" required></div>
            <div><label for="photo">Foto bukti</label><input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"><div class="hint">JPG, PNG, WebP · maksimal 4 MB</div></div>
            <div class="full"><button class="btn btn-primary" type="submit">Simpan laporan</button></div>
        </div>
    </form>
    <?php endif; ?>
</details>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Laporan dan tindak lanjut</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada laporan yang cocok dengan filter.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Sumber / waktu</th><th>Booking / customer</th><th>Resource / jenis</th><th>Deskripsi / bukti</th><th>Estimasi</th><th>Dibebankan</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?>
            <tr>
                <td><?= $row['handover_type'] ? esc($row['handover_type'] . ' · ' . ($row['actual_at'] ?: '')) : 'Laporan manual' ?><div class="muted">Dilaporkan <?= esc($row['created_at']) ?> oleh <?= esc($row['reported_by'] ?: '—') ?></div></td>
                <td><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                <td><?= esc($row['resource_name'] ?: '—') ?><?= $row['resource_code'] ? '<div class="muted">' . esc($row['resource_code']) . '</div>' : '' ?><div class="muted"><?= esc($row['damage_type']) ?><?= $row['condition_status'] ? ' · ' . esc($row['condition_status']) : '' ?></div></td>
                <td><?= esc($row['description']) ?><?php if ($row['evidence_url']): ?><div><a href="<?= esc($row['evidence_url'], 'attr') ?>" target="_blank" rel="noopener">Lihat foto bukti</a></div><?php endif; ?></td>
                <td>Rp <?= number_format((float) $row['estimated_cost'], 0, ',', '.') ?></td>
                <td>Rp <?= number_format((float) $row['charged_amount'], 0, ',', '.') ?></td>
                <td><?= esc($row['status']) ?></td>
                <td><div class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= esc($row['booking_url'], 'attr') ?>">Booking</a>
                    <?php if ($row['repair_url']): ?><a class="btn btn-ghost btn-sm" href="<?= esc($row['repair_url'], 'attr') ?>">Jadwalkan repair</a><?php endif; ?>
                    <?php if ($canManage && $row['status'] === 'REPORTED'): ?>
                    <details class="form-box"><summary>Review</summary><form method="post" action="<?= esc($row['review_url'], 'attr') ?>">
                        <?= csrf_field() ?><label>Estimasi biaya</label><input type="number" name="estimated_cost" min="0" step="1" value="<?= esc((string) (int) $row['estimated_cost'], 'attr') ?>" data-rupiah required>
                        <label>Catatan review</label><textarea name="description" rows="3" maxlength="2000" required><?= esc($row['description']) ?></textarea>
                        <button class="btn btn-primary btn-sm" type="submit">Simpan review</button>
                    </form></details>
                    <?php endif; ?>
                    <?php if ($canManage && $row['status'] === 'REVIEWED'): ?>
                    <details class="form-box"><summary>Buat biaya</summary><form method="post" action="<?= esc($row['charge_url'], 'attr') ?>" onsubmit="return confirm('Tambahkan biaya ini ke tagihan booking?')">
                        <?= csrf_field() ?><label>Nominal biaya</label><input type="number" name="amount" min="1" step="1" value="<?= esc((string) (int) $row['estimated_cost'], 'attr') ?>" data-rupiah required>
                        <button class="btn btn-primary btn-sm" type="submit">Buat charge</button>
                    </form></details>
                    <?php endif; ?>
                    <?php if ($canManage && in_array($row['status'], ['REPORTED', 'REVIEWED'], true)): ?>
                    <form method="post" action="<?= esc($row['close_url'], 'attr') ?>" onsubmit="return confirm('Tutup laporan tanpa menagihkan biaya?')"><?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-danger" type="submit">Tutup</button></form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> laporan</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
