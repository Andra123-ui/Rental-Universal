<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php
$tabs = [
    'PENDING' => ['Menunggu', 'badge-warn'],
    'REJECTED' => ['Ditolak', 'badge-danger'],
    'VERIFIED' => ['Terverifikasi', 'badge-ok'],
    'UNVERIFIED' => ['Belum lengkap', 'badge-off'],
];
$statusLabels = array_map(static fn (array $tab): string => $tab[0], $tabs);
?>

<div class="page-head">
    <div>
        <h1>Verifikasi identitas</h1>
        <div class="muted">Tinjau setiap dokumen identitas customer sebelum memberikan keputusan.</div>
    </div>
</div>

<div class="filters" aria-label="Filter status dokumen">
    <?php foreach ($tabs as $key => [$label, $badgeClass]): ?>
    <a class="btn btn-sm <?= $status === $key ? 'btn-primary' : 'btn-ghost' ?>"
        href="<?= site_url('backoffice/verifikasi-identitas?status=' . $key) ?>">
        <?= esc($label) ?>
        <span class="badge <?= $badgeClass ?>"><?= (int) ($counts[$key] ?? 0) ?></span>
    </a>
    <?php endforeach; ?>
</div>

<div class="panel">
    <h2 class="panel-title">Dokumen <?= esc($statusLabels[$status] ?? 'identitas') ?></h2>
    <?php if (!$rows): ?>
    <p class="muted">Tidak ada dokumen dengan status "<?= esc($statusLabels[$status] ?? $status) ?>".</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Identitas</th>
                    <th>Berlaku sampai</th>
                    <th>Diperbarui</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td>
                        <a href="<?= site_url('backoffice/customers/' . id_encode((int) $r['customer_id'])) ?>">
                            <?= esc($r['name']) ?>
                        </a>
                        <div class="muted"><?= esc($r['phone']) ?></div>
                    </td>
                    <td>
                        <strong><?= esc($r['id_type'] ?? '-') ?></strong>
                        <div class="muted"><?= esc($r['id_number'] ?? '-') ?></div>
                    </td>
                    <td><?= $r['id_expires_at'] ? esc(date('d/m/Y', strtotime($r['id_expires_at']))) : '-' ?></td>
                    <td><?= $r['updated_at'] ? esc(date('d/m/Y H:i', strtotime($r['updated_at']))) : '-' ?></td>
                    <td>
                        <a class="btn btn-primary btn-sm"
                            href="<?= site_url('backoffice/verifikasi-identitas/' . id_encode((int) $r['doc_id'])) ?>">
                            Tinjau dokumen
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
