<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<div class="page-head">
    <div>
        <h1>Notifikasi</h1>
        <div class="muted">Log pesan transaksi (WhatsApp, email, SMS, sistem). Kode OTP tidak pernah ditampilkan atau disimpan di sini.</div>
    </div>
</div>

<div class="stats-bar" style="grid-template-columns:repeat(3,minmax(0,1fr))">
    <div class="stat"><div class="stat-label">Antre</div><div class="stat-value"><?= (int) $counts['QUEUED'] ?></div></div>
    <div class="stat"><div class="stat-label">Terkirim</div><div class="stat-value"><?= (int) $counts['SENT'] ?></div></div>
    <div class="stat"><div class="stat-label">Gagal</div><div class="stat-value" style="color:var(--danger-fg)"><?= (int) $counts['FAILED'] ?></div></div>
</div>

<?php if ($canRetry): ?>
<details class="form-box" style="margin-bottom:18px;">
    <summary>+ Kirim Notifikasi WhatsApp</summary>
    <form method="post" action="<?= site_url('backoffice/notifications/send') ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="n-recipient">Nomor WhatsApp Tujuan</label>
                <input type="text" id="n-recipient" name="recipient" required placeholder="Contoh: 081234567890">
            </div>
            <div>
                <label for="n-template">Kode Template</label>
                <input type="text" id="n-template" name="template_code" value="MANUAL_INFO" maxlength="40" placeholder="MANUAL_INFO">
            </div>
            <div class="full">
                <label for="n-message">Pesan WhatsApp</label>
                <textarea id="n-message" name="message" rows="3" required placeholder="Tulis pesan notifikasi untuk pelanggan..."></textarea>
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Kirim Sekarang</button>
        </div>
    </form>
</details>
<?php endif; ?>

<form method="get" action="<?= site_url('backoffice/notifications') ?>" class="filters">
    <div class="f-wide">
        <label for="q">Cari</label>
        <input type="text" id="q" name="q" value="<?= esc($f['q']) ?>" placeholder="Penerima, template, invoice, nama customer">
    </div>
    <div>
        <label for="channel">Channel</label>
        <select id="channel" name="channel">
            <option value="">Semua</option>
            <?php foreach ($channels as $c): ?>
            <option value="<?= esc($c) ?>" <?= $f['channel'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?= esc($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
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
        <a class="btn btn-ghost" href="<?= site_url('backoffice/notifications') ?>">Reset</a>
    </div>
</form>

<div class="panel">
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Belum ada notifikasi yang cocok dengan filter.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <th>Waktu</th><th>Penerima</th><th>Channel / template</th><th>Terkait</th><th>Status</th><th>Pesan</th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td>
                <?= esc(rpt_dt($r['created_at'])) ?>
                <?php if ($r['sent_at']): ?><div class="muted">terkirim <?= esc(rpt_dt($r['sent_at'])) ?></div><?php endif; ?>
            </td>
            <td><?= esc($r['recipient']) ?></td>
            <td><?= esc($r['channel']) ?><div class="muted"><?= esc($r['template_code'] ?: '—') ?></div></td>
            <td>
                <?php if ($r['booking_url']): ?><a class="inv" href="<?= esc($r['booking_url']) ?>"><?= esc($r['invoice_no']) ?></a><?php endif; ?>
                <?php if ($r['customer_name']): ?>
                <div class="muted"><?php if ($r['customer_url']): ?><a href="<?= esc($r['customer_url']) ?>"><?= esc($r['customer_name']) ?></a><?php else: ?><?= esc($r['customer_name']) ?><?php endif; ?></div>
                <?php endif; ?>
                <?php if (!$r['booking_url'] && !$r['customer_name']): ?>—<?php endif; ?>
            </td>
            <td>
                <?= rpt_badge($r['status']) ?>
                <?php if ($r['error_message']): ?><div class="muted text-danger" style="max-width:240px"><?= esc(mb_substr($r['error_message'], 0, 160)) ?></div><?php endif; ?>
            </td>
            <td style="max-width:260px">
                <?php if ($r['sensitive']): ?>
                <span class="muted">Disembunyikan (pesan verifikasi)</span>
                <?php else: ?>
                <details>
                    <summary class="muted" style="cursor:pointer"><?= esc(mb_substr(preg_replace('/\s+/', ' ', (string) $r['message']), 0, 60)) ?>…</summary>
                    <div class="notes-box" style="margin-top:8px;white-space:pre-wrap"><?= esc($r['preview']) ?></div>
                </details>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($r['can_retry']): ?>
                <form method="post" action="<?= site_url('backoffice/notifications/retry/' . $r['enc']) ?>" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Kirim ulang</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= rpt_num($total) ?> notifikasi</span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
