<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div>
        <h1>Detail Pembayaran</h1>
        <div class="muted"><?= esc($payment['payment_no']) ?></div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost" href="<?= site_url('backoffice/payments') ?>">‹ Daftar pembayaran</a>
        <?php if ($bookingUrl): ?><a class="btn btn-primary" href="<?= esc($bookingUrl, 'attr') ?>">Buka booking</a><?php endif; ?>
        <button class="btn btn-ghost" type="button" onclick="window.print()">Cetak / unduh tanda terima</button>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <h2 class="panel-title">Transaksi</h2>
        <dl class="dl">
            <dt>Status</dt><dd><?= esc($payment['status']) ?></dd>
            <dt>Jenis</dt><dd><?= esc($payment['payment_type']) ?></dd>
            <dt>Arah</dt><dd><?= esc($payment['direction']) ?></dd>
            <dt>Nominal</dt><dd>Rp <?= esc(number_format((float) $payment['amount'], 0, ',', '.')) ?></dd>
            <?php if (!empty($payment['gateway_amount']) && (float) $payment['gateway_amount'] > (float) $payment['amount']): ?>
            <dt>Total transaksi gateway</dt><dd>Rp <?= esc(number_format((float) $payment['gateway_amount'], 0, ',', '.')) ?></dd>
            <?php endif; ?>
            <dt>Metode</dt><dd><?= esc($payment['method']) ?></dd>
            <dt>Provider</dt><dd><?= esc($payment['provider'] ?: '—') ?></dd>
            <dt>Referensi</dt><dd><?= esc($payment['reference_no'] ?: '—') ?></dd>
            <dt>Bukti</dt>
            <dd>
                <?php if ($proofUrl): ?>
                <a class="inv" href="<?= esc($proofUrl, 'attr') ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a>
                <?php else: ?>—<?php endif; ?>
            </dd>
            <dt>Waktu bayar</dt><dd><?= esc($payment['paid_at'] ?: '—') ?></dd>
            <dt>Diterima oleh</dt><dd><?= esc($payment['received_by'] ?: '—') ?></dd>
            <dt>Catatan</dt><dd><?= esc($payment['notes'] ?: '—') ?></dd>
        </dl>
    </div>

    <div class="panel">
        <h2 class="panel-title">Booking &amp; Customer</h2>
        <dl class="dl">
            <dt>Invoice</dt><dd><?php if ($bookingUrl): ?><a class="inv" href="<?= esc($bookingUrl, 'attr') ?>"><?= esc($payment['invoice_no']) ?></a><?php else: ?><?= esc($payment['invoice_no']) ?><?php endif; ?></dd>
            <dt>Customer</dt><dd><?= esc($payment['customer_name_snapshot']) ?></dd>
            <dt>Telepon</dt><dd><?= esc($payment['customer_phone_snapshot'] ?: '—') ?></dd>
            <dt>Cabang</dt><dd><?= esc($payment['branch_name'] ?: '—') ?></dd>
            <dt>Status booking</dt><dd><?= esc($payment['booking_status']) ?></dd>
            <dt>Total booking</dt><dd>Rp <?= esc(number_format((float) $payment['grand_total'], 0, ',', '.')) ?></dd>
            <dt>Terbayar</dt><dd>Rp <?= esc(number_format((float) $payment['paid_total'], 0, ',', '.')) ?></dd>
            <dt>Sisa tagihan</dt><dd>Rp <?= esc(number_format((float) $payment['balance_due'], 0, ',', '.')) ?></dd>
        </dl>
    </div>
</div>

<?php if ($canVerify && $payment['status'] === 'PENDING'): ?>
<div class="panel" style="margin-top:20px">
    <h2 class="panel-title">Verifikasi pembayaran</h2>
    <?php if ($payment['booking_payment_status'] === 'PAID'): ?>
    <p class="muted">Booking sudah lunas. Pembayaran pending ini tidak perlu dan tidak dapat diverifikasi lagi.</p>
    <?php else: ?>
    <p class="muted">Pastikan bukti/reference pembayaran sesuai sebelum menyetujui transaksi.</p>
    <?php endif; ?>
    <div class="actions">
        <?php if ($payment['booking_payment_status'] !== 'PAID'): ?>
        <form method="post" action="<?= esc($verifyUrl, 'attr') ?>" onsubmit="return confirm('Verifikasi pembayaran ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to_payment_detail" value="1">
            <button type="submit" class="btn btn-primary">Verifikasi</button>
        </form>
        <?php endif; ?>
        <form method="post" action="<?= esc($rejectUrl, 'attr') ?>" onsubmit="return confirm('Tolak pembayaran ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to_payment_detail" value="1">
            <button type="submit" class="btn btn-ghost btn-danger">Tolak</button>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canRefund): ?>
<div class="panel" id="refund" style="margin-top:20px">
    <h2 class="panel-title">Refund / pengembalian dana</h2>
    <p class="muted">Catat transaksi keluar untuk booking ini. Refund deposit dibatasi saldo deposit yang tersedia setelah potongan kerusakan.</p>
    <?php if ($payment['payment_type'] === 'DEPOSIT' && (float) $payment['balance_due'] > 0.009): ?>
    <div class="alert alert-warning">Deposit belum bisa dikembalikan. Lunasi seluruh tagihan, termasuk biaya tambahan, terlebih dahulu. Sisa tagihan saat ini Rp <?= number_format((float) $payment['balance_due'], 0, ',', '.') ?>.</div>
    <?php else: ?>
    <form method="post" action="<?= esc($refundUrl, 'attr') ?>" onsubmit="return confirm('Simpan transaksi refund?')">
        <?= csrf_field() ?>
        <input type="hidden" name="direction" value="OUT">
        <input type="hidden" name="payment_type" value="<?= $payment['payment_type'] === 'DEPOSIT' ? 'DEPOSIT' : 'REFUND' ?>">
        <input type="hidden" name="return_to_payment_detail" value="1">
        <input type="hidden" name="payment_detail_segment" value="<?= esc(id_encode((int) $payment['id']), 'attr') ?>">
        <div class="form-grid">
            <div><label for="refund-amount">Nominal refund</label><input id="refund-amount" type="number" name="amount" min="1" step="1" max="<?= esc((string) (float) $payment['paid_total'], 'attr') ?>" required></div>
            <div><label for="refund-method">Metode</label><select id="refund-method" name="method" required><?php foreach (['CASH', 'TRANSFER', 'QRIS', 'EWALLET', 'CARD', 'OTHER'] as $method): ?><option value="<?= esc($method, 'attr') ?>"><?= esc($method) ?></option><?php endforeach; ?></select></div>
            <div><label for="refund-reference">Referensi</label><input id="refund-reference" type="text" name="reference_no" maxlength="120"></div>
            <div><label for="refund-paid-at">Waktu refund</label><input id="refund-paid-at" type="datetime-local" name="paid_at"></div>
            <div class="full"><label for="refund-notes">Catatan</label><textarea id="refund-notes" name="notes" rows="2" maxlength="255"></textarea></div>
            <div class="full"><button type="submit" class="btn btn-primary">Catat refund</button></div>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="panel" style="margin-top:20px">
    <h2 class="panel-title">Audit pembayaran / deposit</h2>
    <?php if (!$activity): ?><div class="empty-state"><p>Belum ada aktivitas pembayaran atau deposit yang tercatat.</p></div><?php else: ?>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Aktivitas</th><th>Pengguna</th><th>Detail</th></tr></thead><tbody>
        <?php foreach ($activity as $event): ?><tr><td><?= esc($event['created_at']) ?></td><td><?= esc($event['event_type'] . ' / ' . $event['action']) ?></td><td><?= esc($event['actor_name'] ?: 'Sistem') ?></td><td><?= esc($event['description']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>

<style>
@media print {
    .sidebar, .page-head .quick, #refund, .panel:last-child, .alert, form { display: none !important; }
    .main { padding: 0 !important; }
    body { background: #fff !important; }
    .panel { border: 0 !important; box-shadow: none !important; }
}
</style>

<?= $this->endSection() ?>
