<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<?php
$tabUrl = static fn (string $t): string => site_url('backoffice/documents') . '?tab=' . $t;
?>

<div class="page-head">
    <div>
        <h1>Dokumen</h1>
        <div class="muted">Dokumen transaksi dan dokumen identitas customer. File disimpan privat dan hanya dibuka lewat halaman ini.</div>
    </div>
</div>

<div class="tabs">
    <?php if ($canBooking): ?>
    <a class="tab <?= $tab === 'booking' ? 'active' : '' ?>" style="text-decoration:none" href="<?= $tabUrl('booking') ?>">
        Dokumen transaksi <span class="tab-n"><?= (int) $countBooking ?></span>
    </a>
    <?php endif; ?>
    <?php if ($canIdentity): ?>
    <a class="tab <?= $tab === 'customer' ? 'active' : '' ?>" style="text-decoration:none" href="<?= $tabUrl('customer') ?>">
        Identitas customer <span class="tab-n"><?= (int) $countCustomer ?></span>
    </a>
    <?php endif; ?>
</div>

<?php if ($tab === 'customer' && $pendingVerif > 0): ?>
<div class="stat-strip"><span class="stat-pill"><span class="num"><?= (int) $pendingVerif ?></span> dokumen identitas menunggu verifikasi</span></div>
<?php endif; ?>

<form method="get" action="<?= site_url('backoffice/documents') ?>" class="filters">
    <input type="hidden" name="tab" value="<?= esc($tab) ?>">
    <div class="f-wide">
        <label for="q">Cari</label>
        <input type="text" id="q" name="q" value="<?= esc($f['q']) ?>"
               placeholder="<?= $tab === 'booking' ? 'Invoice, no. dokumen, nama customer' : 'Nama, telepon, no. dokumen' ?>">
    </div>
    <div>
        <label for="type">Jenis</label>
        <select id="type" name="type">
            <option value="">Semua</option>
            <?php if ($tab === 'booking'): foreach ($bookingTypes as $k => $v): ?>
            <option value="<?= esc($k) ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
            <?php endforeach; else: foreach ($customerTypes as $v): ?>
            <option value="<?= esc($v) ?>" <?= $f['type'] === $v ? 'selected' : '' ?>><?= esc($v) ?></option>
            <?php endforeach; endif; ?>
        </select>
    </div>
    <?php if ($tab === 'booking' && $hasVis): ?>
    <div>
        <label for="visibility">Visibilitas</label>
        <select id="visibility" name="visibility">
            <option value="">Semua</option>
            <?php foreach ($visibilities as $k => $v): ?>
            <option value="<?= esc($k) ?>" <?= $f['visibility'] === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <?php if ($tab === 'customer'): ?>
    <div>
        <label for="status">Verifikasi</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <?php foreach ($verifStatuses as $v): ?>
            <option value="<?= esc($v) ?>" <?= $f['status'] === $v ? 'selected' : '' ?>><?= esc($v) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <div>
        <label for="from">Dari</label>
        <input type="date" id="from" name="from" value="<?= esc($f['from']) ?>">
    </div>
    <div>
        <label for="to">Sampai</label>
        <input type="date" id="to" name="to" value="<?= esc($f['to']) ?>">
    </div>
    <div class="f-actions">
        <button type="submit" class="btn btn-primary">Cari</button>
        <a class="btn btn-ghost" href="<?= $tabUrl($tab) ?>">Reset</a>
    </div>
</form>

<?php if ($tab === 'booking'): ?>

    <?php if ($canManage): ?>
    <details class="form-box" style="margin-bottom:18px">
        <summary>+ Upload dokumen transaksi</summary>
        <?php if (!$hasVis): ?>
        <div class="alert alert-error" style="margin-top:12px">Kolom <code>visibility</code> belum ada di tabel booking_documents. Jalankan file SQL pemasangan dulu.</div>
        <?php endif; ?>
        <form method="post" action="<?= site_url('backoffice/documents/upload') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div>
                    <label for="u-inv">Nomor invoice</label>
                    <input type="text" id="u-inv" name="invoice_no" required placeholder="INV-20261118-XXXXXXXX">
                </div>
                <div>
                    <label for="u-type">Jenis dokumen</label>
                    <select id="u-type" name="document_type" required>
                        <?php foreach ($bookingTypes as $k => $v): ?>
                        <option value="<?= esc($k) ?>"><?= esc($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="u-no">Nomor dokumen (opsional)</label>
                    <input type="text" id="u-no" name="document_no" maxlength="100">
                </div>
                <div>
                    <label for="u-vis">Visibilitas</label>
                    <select id="u-vis" name="visibility">
                        <?php foreach ($visibilities as $k => $v): ?>
                        <option value="<?= esc($k) ?>" <?= $k === 'INTERNAL' ? 'selected' : '' ?>><?= esc($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="hint">Customer-facing akan tampil di Akun Saya customer.</div>
                </div>
                <div>
                    <label for="u-file">File (PDF / JPG / PNG, maks 5 MB)</label>
                    <input type="file" id="u-file" name="file" accept=".pdf,.jpg,.jpeg,.png" required style="height:auto;padding:8px">
                </div>
                <div>
                    <label for="u-notes">Catatan (opsional)</label>
                    <input type="text" id="u-notes" name="notes" maxlength="255">
                </div>
            </div>
            <div class="actions"><button type="submit" class="btn btn-primary" <?= $hasVis ? '' : 'disabled' ?>>Unggah</button></div>
        </form>
    </details>
    <?php endif; ?>

    <div class="panel">
        <?php if (!$rows): ?>
        <div class="empty-state"><p>Belum ada dokumen transaksi yang cocok.</p></div>
        <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr>
                <th>Dokumen</th><th>Invoice</th><th>Visibilitas</th><th>File</th><th>Diunggah</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td>
                    <strong><?= esc($bookingTypes[$r['document_type']] ?? $r['document_type']) ?></strong>
                    <div class="muted"><?= esc($r['document_no'] ?: '—') ?></div>
                    <?php if ($r['notes']): ?><div class="muted"><?= esc($r['notes']) ?></div><?php endif; ?>
                </td>
                <td>
                    <a class="inv" href="<?= esc($r['booking_url']) ?>"><?= esc($r['invoice_no']) ?></a>
                    <div class="muted"><?= esc($r['customer_name_snapshot']) ?></div>
                </td>
                <td>
                    <?php if ($r['visibility'] === null): ?>—<?php else: ?>
                    <?= rpt_badge($r['visibility']) ?>
                    <?php endif; ?>
                </td>
                <td>
                    <?= esc(strtoupper($r['ext'] ?: '—')) ?> · <?= rpt_bytes($r['size']) ?>
                    <?php if ($r['missing']): ?><div class="text-danger muted">File tidak ditemukan di server</div><?php endif; ?>
                </td>
                <td>
                    <?= esc(rpt_dt($r['created_at'])) ?>
                    <div class="muted"><?= esc($r['uploader'] ?: $r['uploaded_by_type']) ?></div>
                </td>
                <td>
                    <div class="row-actions">
                        <?php if (!$r['missing']): ?>
                        <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="<?= esc($r['file_url']) ?>">Buka</a>
                        <a class="btn btn-ghost btn-sm" href="<?= esc($r['file_url']) ?>?download=1">Unduh</a>
                        <?php endif; ?>
                        <?php if ($canManage && $hasVis): $to = $r['visibility'] === 'CUSTOMER' ? 'INTERNAL' : 'CUSTOMER'; ?>
                        <form method="post" action="<?= site_url('backoffice/documents/booking/' . $r['enc'] . '/visibility') ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="visibility" value="<?= $to ?>">
                            <button type="submit" class="btn btn-ghost btn-sm"><?= $to === 'CUSTOMER' ? 'Tampilkan ke customer' : 'Jadikan internal' ?></button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="panel">
        <?php if (!$rows): ?>
        <div class="empty-state"><p>Belum ada dokumen identitas yang cocok.</p></div>
        <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr>
                <th>Customer</th><th>Dokumen</th><th>Verifikasi</th><th>Kedaluwarsa</th><th>Diunggah</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td>
                    <?php if ($r['customer_url']): ?><a class="inv" href="<?= esc($r['customer_url']) ?>"><?= esc($r['customer_name']) ?></a>
                    <?php else: ?><strong><?= esc($r['customer_name']) ?></strong><?php endif; ?>
                    <div class="muted"><?= esc(rpt_mask_phone($r['customer_phone'])) ?></div>
                </td>
                <td>
                    <strong><?= esc($r['document_type']) ?></strong>
                    <div class="muted"><?= esc(rpt_mask_number($r['document_number'])) ?> · <?= esc(strtoupper($r['ext'] ?: '—')) ?></div>
                    <?php if ($r['missing']): ?><div class="text-danger muted">File tidak ditemukan di server</div><?php endif; ?>
                </td>
                <td>
                    <?= rpt_badge($r['verification_status']) ?>
                    <?php if ($r['verified_at']): ?>
                    <div class="muted"><?= esc(rpt_dt($r['verified_at'])) ?><?= $r['verified_by_name'] ? ' · ' . esc($r['verified_by_name']) : '' ?></div>
                    <?php endif; ?>
                    <?php if ($r['reject_reason']): ?><div class="muted text-danger"><?= esc($r['reject_reason']) ?></div><?php endif; ?>
                </td>
                <td><?= esc(rpt_dt($r['expires_at'], false)) ?></td>
                <td><?= esc(rpt_dt($r['created_at'])) ?></td>
                <td>
                    <div class="row-actions">
                        <?php if (!$r['missing']): ?>
                        <a class="btn btn-ghost btn-sm" target="_blank" rel="noopener" href="<?= esc($r['file_url']) ?>">Buka</a>
                        <?php endif; ?>
                        <?php if ($canVerify && $r['verification_status'] !== 'VERIFIED'): ?>
                        <form method="post" action="<?= site_url('backoffice/documents/customer/' . $r['enc'] . '/verify') ?>" class="inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary btn-sm">Verifikasi</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($canVerify && $r['verification_status'] !== 'REJECTED'): ?>
                        <details class="form-box" style="padding:6px 10px">
                            <summary>Tolak</summary>
                            <form method="post" action="<?= site_url('backoffice/documents/customer/' . $r['enc'] . '/reject') ?>">
                                <?= csrf_field() ?>
                                <input type="text" name="reason" required minlength="3" maxlength="255" placeholder="Alasan penolakan" style="margin-bottom:8px">
                                <button type="submit" class="btn btn-ghost btn-sm btn-danger">Tolak dokumen</button>
                            </form>
                        </details>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
    </div>

<?php endif; ?>

<?php if ($rows): ?>
<div class="pager">
    <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= rpt_num($total) ?> dokumen</span>
    <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
    <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
