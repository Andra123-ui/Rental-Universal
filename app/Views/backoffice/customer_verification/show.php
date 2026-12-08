<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php
$status = $customer['id_verification_status'] ?? 'UNVERIFIED';
$statusLabels = [
    'PENDING' => ['Menunggu', 'badge-warn'],
    'VERIFIED' => ['Terverifikasi', 'badge-ok'],
    'REJECTED' => ['Ditolak', 'badge-danger'],
    'UNVERIFIED' => ['Belum lengkap', 'badge-off'],
];
[$statusLabel, $statusClass] = $statusLabels[$status] ?? [$status, 'badge-off'];
$expired = !empty($customer['id_expires_at']) && strtotime($customer['id_expires_at']) < strtotime('today');
$fileUrl = site_url('backoffice/verifikasi-identitas/' . $enc . '/file');
$customerUrl = site_url('backoffice/customers/' . id_encode((int) $customer['customer_id'])) . '#dokumen';
?>
<style>
.identity-viewer {
    min-height: 420px;
    max-height: 680px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: auto;
    border: 1px solid var(--line);
    border-radius: var(--radius-sm);
    background: #F8FAFC;
}

.identity-viewer img {
    display: block;
    max-width: 100%;
    max-height: 660px;
}

.identity-viewer iframe {
    width: 100%;
    height: 660px;
    border: 0;
}

.review-check {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    margin-bottom: 12px;
    color: var(--ink-soft);
    font-size: .88rem;
    font-weight: 400;
    letter-spacing: normal;
    text-transform: none;
}

.review-check input {
    width: auto;
    height: auto;
    margin-top: 4px;
    flex-shrink: 0;
}

.identity-note {
    padding: 11px 13px;
    margin-bottom: 14px;
    border-radius: var(--radius-sm);
    background: var(--warn-bg);
    color: var(--warn-fg);
    font-size: .84rem;
}

@media (max-width: 720px) {
    .identity-viewer {
        min-height: 280px;
    }

    .identity-viewer iframe {
        height: 420px;
    }
}
</style>

<div class="page-head">
    <div>
        <h1>Tinjau identitas</h1>
        <div class="muted">
            <?= esc($customer['name']) ?> · <?= esc($customer['id_type'] ?? '-') ?> ·
            <span class="badge <?= $statusClass ?>"><?= esc($statusLabel) ?></span>
        </div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost btn-sm" href="<?= esc($customerUrl) ?>">Detail customer</a>
        <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/verifikasi-identitas') ?>">Daftar verifikasi</a>
    </div>
</div>

<div class="grid-2">
    <section class="panel">
        <h2 class="panel-title">File identitas</h2>
        <?php if ($fileExists): ?>
        <div class="identity-viewer">
            <?php if ($fileMime === 'application/pdf'): ?>
            <iframe src="<?= esc($fileUrl, 'attr') ?>" title="Dokumen identitas customer"></iframe>
            <?php else: ?>
            <img src="<?= esc($fileUrl, 'attr') ?>" alt="Dokumen identitas <?= esc($customer['name'], 'attr') ?>">
            <?php endif; ?>
        </div>
        <p class="actions">
            <a class="btn btn-ghost btn-sm" href="<?= esc($fileUrl, 'attr') ?>" target="_blank" rel="noopener">
                Buka file di tab baru
            </a>
        </p>
        <?php else: ?>
        <div class="alert alert-error">File identitas tidak ditemukan. Minta customer mengunggah ulang dokumen ini.</div>
        <?php endif; ?>
    </section>

    <div>
        <section class="panel" style="margin-bottom:18px">
            <h2 class="panel-title">Data dokumen dan customer</h2>
            <?php if ($duplicates): ?>
            <div class="identity-note">
                Nomor identitas ini juga dipakai customer lain:
                <?= esc(implode(', ', array_map(static fn ($d) => $d['name'] . ' (' . $d['phone'] . ')', $duplicates))) ?>.
            </div>
            <?php endif; ?>
            <?php if ($expired): ?>
            <div class="identity-note">Dokumen sudah melewati tanggal berlaku.</div>
            <?php endif; ?>
            <dl class="dl">
                <dt>Nama customer</dt>
                <dd><?= esc($customer['name']) ?></dd>
                <dt>Nomor WhatsApp</dt>
                <dd><?= esc($customer['phone']) ?></dd>
                <dt>Jenis identitas</dt>
                <dd><?= esc($customer['id_type'] ?? '-') ?></dd>
                <dt>Nomor identitas</dt>
                <dd><?= esc($customer['id_number'] ?? '-') ?></dd>
                <dt>Berlaku sampai</dt>
                <dd><?= !empty($customer['id_expires_at']) ? esc(date('d/m/Y', strtotime($customer['id_expires_at']))) : '-' ?></dd>
                <dt>Diunggah</dt>
                <dd><?= !empty($customer['doc_created_at']) ? esc(date('d/m/Y H:i', strtotime($customer['doc_created_at']))) : '-' ?></dd>
                <dt>Status</dt>
                <dd><span class="badge <?= $statusClass ?>"><?= esc($statusLabel) ?></span></dd>
                <?php if ($status === 'REJECTED' && !empty($customer['id_reject_reason'])): ?>
                <dt>Alasan ditolak</dt>
                <dd><?= esc($customer['id_reject_reason']) ?></dd>
                <?php endif; ?>
                <?php if (!empty($customer['doc_notes'])): ?>
                <dt>Catatan</dt>
                <dd><?= esc($customer['doc_notes']) ?></dd>
                <?php endif; ?>
            </dl>
        </section>

        <?php if (in_array($status, ['PENDING', 'VERIFIED'], true)): ?>
        <section class="panel">
            <?php if ($status === 'PENDING'): ?>
            <h2 class="panel-title">Pemeriksaan</h2>
            <form action="<?= site_url('backoffice/verifikasi-identitas/' . $enc . '/approve') ?>" method="post"
                id="approve-form">
                <?= csrf_field() ?>
                <?php foreach ([
                    'Dokumen adalah identitas asli (KTP/SIM/Paspor), bukan screenshot, fotokopi buram, atau hasil edit',
                    'Jenis dokumen sesuai dengan yang dipilih customer',
                    'Nomor di dokumen sama dengan nomor yang diisi',
                    'Nama di dokumen cocok dengan nama akun dan belum kedaluwarsa',
                ] as $text): ?>
                <label class="review-check"><input type="checkbox" name="checks[]" value="1" class="chk">
                    <span><?= esc($text) ?></span></label>
                <?php endforeach; ?>
                <div class="actions">
                    <button type="submit" class="btn btn-primary" id="approve-btn" disabled>Setujui &amp; verifikasi</button>
                </div>
            </form>
            <hr style="border:0;border-top:1px solid var(--line);margin:18px 0">
            <?php endif; ?>

            <h2 class="panel-title">Tolak dokumen</h2>
            <form action="<?= site_url('backoffice/verifikasi-identitas/' . $enc . '/reject') ?>" method="post">
                <?= csrf_field() ?>
                <label for="reject-reason">Alasan penolakan</label>
                <textarea id="reject-reason" name="reason" maxlength="255" required
                    placeholder="Contoh: foto buram atau nomor tidak terbaca"></textarea>
                <div class="actions">
                    <button type="submit" class="btn btn-ghost btn-danger">Tolak dokumen</button>
                </div>
            </form>
        </section>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    var checks = document.querySelectorAll('.chk');
    var button = document.getElementById('approve-btn');
    if (!button) return;

    function sync() {
        button.disabled = !Array.prototype.every.call(checks, function(check) {
            return check.checked;
        });
    }
    checks.forEach(function(check) {
        check.addEventListener('change', sync);
    });
})();
</script>
<?= $this->endSection() ?>
