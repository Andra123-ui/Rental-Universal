<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div>
        <h1>FIN-01 · Pembayaran</h1>
        <div class="muted"><?= number_format((int) $total) ?> transaksi · antrean pending dipisahkan dari riwayat transaksi</div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost" href="<?= esc(site_url('backoffice/payments?status=PENDING'), 'attr') ?>">Antrean pending (<?= (int) $stats['pending_count'] ?>)</a>
        <a class="btn btn-ghost" href="<?= esc($exportUrl, 'attr') ?>">Export CSV</a>
    </div>
</div>

<div class="stats-bar">
    <div class="stat"><span class="stat-label">Transaksi sesuai filter</span><span class="stat-value"><?= number_format((int) $stats['total_rows']) ?></span><span class="stat-sub">Pembayaran, deposit, dan refund</span></div>
    <div class="stat"><span class="stat-label">Nominal transaksi</span><span class="stat-value">Rp <?= number_format((float) $stats['total_amount'], 0, ',', '.') ?></span><span class="stat-sub">Termasuk semua status terfilter</span></div>
    <div class="stat"><span class="stat-label">Berhasil dibayar</span><span class="stat-value">Rp <?= number_format((float) $stats['paid_amount'], 0, ',', '.') ?></span><span class="stat-sub">Transaksi berstatus PAID</span></div>
    <div class="stat highlight"><span class="stat-label">Menunggu verifikasi</span><span class="stat-value"><?= number_format((int) $stats['pending_count']) ?></span><span class="stat-sub">Rp <?= number_format((float) $stats['pending_amount'], 0, ',', '.') ?></span></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari transaksi</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="No. pembayaran, referensi, invoice, customer"></div>
    <div><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></div>
    <div><label for="method">Metode</label><select id="method" name="method"><option value="">Semua</option><?php foreach ($paymentMethods as $method): ?><option value="<?= esc($method, 'attr') ?>" <?= $filters['method'] === $method ? 'selected' : '' ?>><?= esc($method) ?></option><?php endforeach; ?></select></div>
    <div><label for="type">Jenis transaksi</label><select id="type" name="type"><option value="">Semua</option><?php foreach ($paymentTypes as $type): ?><option value="<?= esc($type, 'attr') ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= esc($type) ?></option><?php endforeach; ?></select></div>
    <?php if ($branchId === null): ?><div><label for="branch">Cabang</label><select id="branch" name="branch"><option value="">Semua</option><?php foreach ($branchOptions as $branch): ?><option value="<?= (int) $branch['id'] ?>" <?= $filters['branch'] === (string) $branch['id'] ? 'selected' : '' ?>><?= esc($branch['branch_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<?php if ($canCreatePayment || $canRefund): ?>
<details class="form-box" style="margin-bottom:18px">
    <summary>+ Catat pembayaran / refund manual</summary>
    <?php if (!$bookingOptions): ?>
    <p class="muted">Tidak ada booking yang bisa dipilih.</p>
    <?php else: ?>
    <form method="post" id="manual-payment-form" action="">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to_payments" value="1">
        <div class="form-grid">
            <div class="full"><label for="booking_id">Booking</label><select id="booking_id" required><option value="">Pilih booking</option><?php foreach ($bookingOptions as $booking): ?><option value="<?= esc($booking['enc'], 'attr') ?>" data-balance-due="<?= esc((string) (float) $booking['balance_due'], 'attr') ?>"><?= esc($booking['invoice_no'] . ' · ' . $booking['customer_name_snapshot'] . ' · Sisa Rp ' . number_format((float) $booking['balance_due'], 0, ',', '.') . ' · Deposit Rp ' . number_format((float) $booking['deposit_total'], 0, ',', '.')) ?></option><?php endforeach; ?></select></div>
            <div><label for="direction">Arah transaksi</label><select id="direction" name="direction" required><?php if ($canCreatePayment): ?><option value="IN">Masuk</option><?php endif; ?><?php if ($canRefund): ?><option value="OUT">Keluar / refund</option><?php endif; ?></select></div>
            <div><label for="payment_type">Jenis</label><select id="payment_type" name="payment_type" required><option value="RENTAL">Sewa</option><option value="DEPOSIT">Deposit</option><option value="CHARGE">Biaya tambahan</option><option value="REFUND">Refund</option></select></div>
            <div class="full"><span class="hint" id="manual-deposit-warning" hidden></span></div>
            <div><label for="amount">Nominal</label><input id="amount" type="number" name="amount" min="1" step="1" required></div>
            <div><label for="manual_method">Metode</label><select id="manual_method" name="method" required><?php foreach ($manualPaymentMethods as $method): ?><option value="<?= esc($method, 'attr') ?>"><?= esc($method) ?></option><?php endforeach; ?></select></div>
            <div><label for="reference_no">No. referensi</label><input id="reference_no" type="text" name="reference_no" maxlength="150"></div>
            <div><label for="paid_at">Waktu transaksi</label><input id="paid_at" type="datetime-local" name="paid_at"></div>
            <div class="full"><label for="notes">Catatan</label><textarea id="notes" name="notes" rows="2" maxlength="1000"></textarea></div>
            <div class="full"><button type="submit" class="btn btn-primary">Simpan transaksi</button><span class="hint">Akses penerimaan dan refund akan divalidasi kembali oleh server.</span></div>
        </div>
    </form>
    <?php endif; ?>
</details>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Daftar transaksi</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada transaksi yang cocok dengan filter.</p></div><?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pembayaran / referensi</th><th>Invoice / customer</th><th>Jenis / arah</th><th>Cabang</th><th>Metode</th><th>Nominal</th><th>Status</th><th>Dibayar</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?>
                <?php $paymentSeg = id_encode((int) $row['id']); ?>
                <tr>
                    <td><a class="inv" href="<?= esc($row['detail_url'], 'attr') ?>"><?= esc($row['payment_no']) ?></a><div class="muted"><?= esc($row['reference_no'] ?: 'Tanpa referensi') ?></div></td>
                    <td><?php if ($row['booking_url']): ?><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><?php else: ?><?= esc($row['invoice_no']) ?><?php endif; ?><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                    <td><?= esc($row['payment_type']) ?><div class="muted"><?= esc($row['direction']) ?></div></td>
                    <td><?= esc($row['branch_name'] ?: '—') ?></td>
                    <td><?= esc($row['method']) ?></td>
                    <td>Rp <?= number_format((float) $row['amount'], 0, ',', '.') ?></td>
                    <td><?= esc($row['status']) ?></td>
                    <td><?= esc($row['paid_at'] ?: '—') ?></td>
                    <td><div class="row-actions">
                        <a class="btn btn-ghost btn-sm" href="<?= esc($row['detail_url'], 'attr') ?>">Detail</a>
                        <?php if ($canVerify && $row['status'] === 'PENDING' && $row['booking_payment_status'] !== 'PAID'): ?>
                        <form method="post" action="<?= esc(site_url('backoffice/bookings/' . id_encode((int) $row['booking_id']) . '/payment/' . $paymentSeg . '/verify'), 'attr') ?>" onsubmit="return confirm('Verifikasi pembayaran ini?')"><?= csrf_field() ?><input type="hidden" name="return_to_payments" value="1"><button class="btn btn-primary btn-sm" type="submit">Verifikasi</button></form>
                        <?php elseif ($row['status'] === 'PENDING' && $row['booking_payment_status'] === 'PAID'): ?>
                        <span class="muted">Booking sudah lunas</span>
                        <?php endif; ?>
                        <?php if ($canRefund && $row['status'] === 'PAID' && $row['direction'] === 'IN'): ?><a class="btn btn-ghost btn-sm" href="<?= esc($row['detail_url'] . '#refund', 'attr') ?>">Refund</a><?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> transaksi</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>

<script>
(() => {
    const form = document.getElementById('manual-payment-form');
    if (!form) return;
    const booking = document.getElementById('booking_id');
    const direction = document.getElementById('direction');
    const type = document.getElementById('payment_type');
    const depositWarning = document.getElementById('manual-deposit-warning');
    const options = <?= json_encode($paymentTypes, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const base = <?= json_encode($bookingPaymentUrl, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const resetTypes = () => {
        const allowed = direction.value === 'OUT' ? ['REFUND', 'DEPOSIT'] : ['RENTAL', 'DEPOSIT', 'CHARGE'];
        const selectedBooking = booking.options[booking.selectedIndex];
        const balanceDue = parseFloat(selectedBooking ? selectedBooking.dataset.balanceDue || '0' : '0');
        const depositRefundBlocked = direction.value === 'OUT' && balanceDue > 0.009;
        type.innerHTML = '';
        allowed.filter(value => options.includes(value)).forEach(value => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = value === 'DEPOSIT' && depositRefundBlocked
                ? 'DEPOSIT (lunasi sisa tagihan dahulu)'
                : value;
            option.disabled = value === 'DEPOSIT' && depositRefundBlocked;
            type.appendChild(option);
        });
        depositWarning.hidden = !depositRefundBlocked;
        if (depositRefundBlocked) {
            depositWarning.textContent = 'Deposit tidak bisa dikembalikan sebelum seluruh tagihan, termasuk biaya tambahan, lunas.';
        }
    };
    direction.addEventListener('change', resetTypes);
    booking.addEventListener('change', resetTypes);
    resetTypes();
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
