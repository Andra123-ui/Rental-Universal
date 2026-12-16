<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div><h1>FIN-03 · Deposit / Jaminan</h1><div class="muted"><?= number_format((int) $total) ?> booking dengan deposit · sumber transaksi: pembayaran bertipe DEPOSIT</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/charges'), 'attr') ?>">Buka biaya / potongan</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari invoice / customer</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Invoice atau nama customer"></div>
    <div><label for="status">Status deposit</label><select id="status" name="status"><option value="">Semua</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></div>
    <div><label for="from">Dari tanggal booking</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal booking</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<div class="panel">
    <h2 class="panel-title">Saldo deposit per booking</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada booking deposit yang cocok.</p></div><?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Invoice / customer</th><th>Nilai deposit</th><th>Diterima</th><th>Belum diterima</th><th>Potongan / alasan</th><th>Dikembalikan</th><th>Saldo siap dikembalikan</th><th>Transaksi terkait</th><th>Status / aksi</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php if ($row['booking_url']): ?><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><?php else: ?><?= esc($row['invoice_no']) ?><?php endif; ?><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                    <td>Rp <?= number_format((float) $row['deposit_total'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float) $row['held'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float) $row['deposit_due'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format((float) $row['withheld'], 0, ',', '.') ?><div class="muted"><?= esc($row['deduction_reason'] ?: 'Belum ada potongan') ?></div></td>
                    <td>Rp <?= number_format((float) $row['refunded'], 0, ',', '.') ?><div class="muted"><?= esc($row['released_at'] ?: '') ?></div></td>
                    <td><strong>Rp <?= number_format((float) $row['pending'], 0, ',', '.') ?></strong></td>
                    <td><?= esc($row['payment_refs'] ?: 'Belum ada transaksi') ?></td>
                    <td>
                        <span class="badge <?= $row['deposit_status'] === 'REFUNDED' ? 'badge-ok' : ($row['deposit_status'] === 'PENDING' ? 'badge-warn' : 'badge-info') ?>"><?= esc($row['deposit_status']) ?></span>
                        <div class="row-actions" style="margin-top:8px">
                            <?php if ($canManage && (float) $row['held'] < (float) $row['deposit_total']): ?>
                            <details class="form-box"><summary>Catat terima</summary>
                                <form method="post" action="<?= esc($row['payment_url'], 'attr') ?>">
                                    <?= csrf_field() ?><input type="hidden" name="return_to_deposits" value="1"><input type="hidden" name="direction" value="IN"><input type="hidden" name="payment_type" value="DEPOSIT">
                                    <label>Nominal diterima</label><input type="number" name="amount" min="1" step="1" max="<?= esc((string) max(0, (float) $row['deposit_total'] - (float) $row['held']), 'attr') ?>" data-rupiah required>
                                    <label>Metode</label><select name="method"><?php foreach (['CASH', 'TRANSFER', 'QRIS', 'EWALLET', 'CARD', 'OTHER'] as $method): ?><option value="<?= esc($method, 'attr') ?>"><?= esc($method) ?></option><?php endforeach; ?></select>
                                    <label>Referensi</label><input type="text" name="reference_no" maxlength="150">
                                    <button class="btn btn-primary btn-sm" type="submit">Simpan penerimaan</button>
                                </form>
                            </details>
                            <?php endif; ?>
                            <?php if ($canRefund && (float) $row['pending'] > 0 && (float) $row['balance_due'] > 0.009): ?>
                            <div class="hint">Deposit belum bisa dikembalikan. Lunasi sisa tagihan <?= 'Rp ' . number_format((float) $row['balance_due'], 0, ',', '.') ?> terlebih dahulu.</div>
                            <?php elseif ($canRefund && (float) $row['pending'] > 0): ?>
                            <details class="form-box"><summary>Refund / release</summary>
                                <form method="post" action="<?= esc($row['payment_url'], 'attr') ?>" onsubmit="return confirm('Catat pengembalian deposit?')">
                                    <?= csrf_field() ?><input type="hidden" name="return_to_deposits" value="1"><input type="hidden" name="direction" value="OUT"><input type="hidden" name="payment_type" value="DEPOSIT">
                                    <label>Nominal dikembalikan</label><input type="number" name="amount" min="1" step="1" max="<?= esc((string) (float) $row['pending'], 'attr') ?>" data-rupiah required>
                                    <label>Metode</label><select name="method"><?php foreach (['CASH', 'TRANSFER', 'QRIS', 'EWALLET', 'CARD', 'OTHER'] as $method): ?><option value="<?= esc($method, 'attr') ?>"><?= esc($method) ?></option><?php endforeach; ?></select>
                                    <label>Referensi</label><input type="text" name="reference_no" maxlength="150">
                                    <button class="btn btn-primary btn-sm" type="submit">Catat refund</button>
                                </form>
                            </details>
                            <?php endif; ?>
                            <?php if ($canManage && $row['damages']): ?>
                            <details class="form-box"><summary>Potong karena kerusakan</summary>
                                <form method="post" action="<?= esc($row['deduct_url'], 'attr') ?>" onsubmit="return confirm('Terapkan potongan ke deposit?')">
                                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= esc($row['booking_enc'], 'attr') ?>">
                                    <label>Laporan kerusakan</label><select name="damage_id" required><option value="">Pilih laporan</option><?php foreach ($row['damages'] as $damage): ?><option value="<?= esc($damage['enc'], 'attr') ?>">#<?= (int) $damage['id'] ?> · <?= esc($damage['damage_type'] . ' — ' . $damage['description'] . ' (' . $damage['status'] . ')') ?></option><?php endforeach; ?></select>
                                    <label>Nominal potongan</label><input type="number" name="amount" min="1" step="1" data-rupiah required>
                                    <button class="btn btn-primary btn-sm" type="submit">Terapkan potongan</button>
                                </form>
                            </details>
                            <?php endif; ?>
                            <?php if ($canManage && $row['deposit_status'] === 'REFUNDED'): ?>
                            <form method="post" action="<?= esc($row['close_url'], 'attr') ?>" onsubmit="return confirm('Tutup deposit setelah seluruh saldo diselesaikan?')"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Tutup deposit</button></form>
                            <?php endif; ?>
                            <?php if ($row['booking_url']): ?><a class="btn btn-ghost btn-sm" href="<?= esc($row['booking_url'], 'attr') ?>">Booking</a><?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> deposit</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
