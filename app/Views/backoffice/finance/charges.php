<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div><h1>FIN-04 · Biaya Tambahan</h1><div class="muted"><?= number_format((int) $total) ?> biaya · total biaya ikut menambah tagihan booking</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/bookings'), 'attr') ?>">Buka daftar booking</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari biaya</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Invoice, customer, keterangan"></div>
    <div><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></div>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<?php if ($canManage): ?>
<details class="form-box" style="margin-bottom:18px">
    <summary>+ Tambah biaya ke booking</summary>
    <?php if (!$bookingOptions): ?><p class="muted">Tidak ada booking aktif yang dapat dikenakan biaya.</p><?php else: ?>
    <form method="post" id="charge-form" action="">
        <?= csrf_field() ?><input type="hidden" name="return_to_charges" value="1">
        <div class="form-grid">
            <div class="full"><label for="charge_booking">Booking</label><select id="charge_booking" required><option value="">Pilih booking</option><?php foreach ($bookingOptions as $booking): ?><option value="<?= esc($booking['enc'], 'attr') ?>"><?= esc($booking['invoice_no'] . ' · ' . $booking['customer_name_snapshot'] . ' · status ' . $booking['status'] . ' · tagihan Rp ' . number_format((float) $booking['balance_due'], 0, ',', '.')) ?></option><?php endforeach; ?></select></div>
            <div class="full"><label for="charge_item">Item terkait (opsional)</label><select id="charge_item" name="booking_item_id" disabled><option value="">Pilih booking terlebih dahulu</option></select></div>
            <div><label for="charge_type">Jenis</label><select id="charge_type" name="charge_type" required><?php foreach (['EXTRA' => 'Tambahan', 'LATE_FEE' => 'Denda keterlambatan', 'DELIVERY' => 'Antar / jemput', 'DAMAGE' => 'Kerusakan', 'OTHER' => 'Lainnya'] as $value => $label): ?><option value="<?= esc($value, 'attr') ?>"><?= esc($label) ?></option><?php endforeach; ?></select></div>
            <div><label for="quantity">Jumlah</label><input id="quantity" type="number" name="quantity" min="0.01" step="0.01" value="1" required></div>
            <div><label for="unit_price">Harga satuan</label><input id="unit_price" type="number" name="unit_price" min="1" step="1" required></div>
            <div><label for="description">Keterangan</label><input id="description" type="text" name="description" maxlength="255" required></div>
            <div class="full"><button type="submit" class="btn btn-primary">Tambahkan biaya</button></div>
        </div>
    </form>
    <?php endif; ?>
</details>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Daftar biaya dan dampak tagihan</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada biaya yang cocok dengan filter.</p></div><?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Booking / customer</th><th>Jenis / keterangan</th><th>Jumlah × harga</th><th>Nominal biaya</th><th>Total booking</th><th>Sisa tagihan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['booking_url']): ?><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><?php else: ?><?= esc($row['invoice_no']) ?><?php endif; ?><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                    <td><?= esc($row['charge_type']) ?><?php if ($row['item_name_snapshot']): ?><div class="muted">Item: <?= esc($row['item_name_snapshot']) ?></div><?php endif; ?><div class="muted"><?= esc($row['description']) ?></div></td>
                    <td><?= esc(rtrim(rtrim((string) $row['quantity'], '0'), '.')) ?> × Rp <?= number_format((float) $row['unit_price'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float) $row['amount'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float) $row['grand_total'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float) $row['balance_due'], 0, ',', '.') ?></td>
                    <td><?= esc($row['status']) ?></td>
                    <td><div class="row-actions">
                        <?php if ($row['booking_url']): ?><a class="btn btn-ghost btn-sm" href="<?= esc($row['booking_url'], 'attr') ?>">Booking</a><?php endif; ?>
                        <?php if ($canManage && $row['status'] === 'PENDING'): ?>
                        <form method="post" action="<?= esc($row['invoice_action'], 'attr') ?>" onsubmit="return confirm('Tandai biaya sebagai sudah ditagihkan?')"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit">Mark invoiced</button></form>
                        <?php endif; ?>
                        <?php if ($canManage && in_array($row['status'], ['PENDING', 'INVOICED'], true)): ?>
                        <form method="post" action="<?= esc($row['void_action'], 'attr') ?>" onsubmit="return confirm('Waive / batalkan biaya ini?')"><?= csrf_field() ?><input type="hidden" name="return_to_charges" value="1"><button class="btn btn-ghost btn-sm btn-danger" type="submit">Waive</button></form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> biaya</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>
<script>
(() => {
    const form = document.getElementById('charge-form');
    if (!form) return;
    const booking = document.getElementById('charge_booking');
    const item = document.getElementById('charge_item');
    const base = <?= json_encode($bookingChargeUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const itemsByBooking = {};
    <?php foreach ($bookingOptions as $booking): ?>
    itemsByBooking[<?= json_encode($booking['enc'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>] = <?= json_encode(array_map(static fn ($entry) => ['enc' => $entry['enc'], 'name' => $entry['item_name_snapshot'], 'quantity' => $entry['quantity']], $booking['items']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    <?php endforeach; ?>
    booking.addEventListener('change', () => {
        item.innerHTML = '';
        const wholeBooking = document.createElement('option');
        wholeBooking.value = '';
        wholeBooking.textContent = 'Seluruh booking';
        item.appendChild(wholeBooking);
        (itemsByBooking[booking.value] || []).forEach(entry => {
            const option = document.createElement('option');
            option.value = entry.enc;
            option.textContent = `${entry.name} · jumlah ${entry.quantity}`;
            item.appendChild(option);
        });
        item.disabled = !booking.value;
    });
    form.addEventListener('submit', event => {
        if (!booking.value) {
            event.preventDefault();
            booking.focus();
            return;
        }
        form.action = base.replace('__BOOKING__', encodeURIComponent(booking.value));
    });
})();
</script>
<?= $this->endSection() ?>
