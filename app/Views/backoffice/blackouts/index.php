<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1>Blackout / Blokir Jadwal</h1>
        <div class="muted">Memblokir item, resource, atau cabang pada periode tertentu. Blackout tidak membatalkan booking yang sudah ada; kolom konflik menunjukkan alokasi yang bertabrakan.</div>
    </div>
    <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url('backoffice/blackouts/baru') ?>">+ Tambah blackout</a><?php endif; ?>
</div>

<form method="get" action="<?= site_url('backoffice/blackouts') ?>" class="filters">
    <div><label for="period">Periode</label>
        <select id="period" name="period">
            <?php foreach (['upcoming' => 'Akan datang / berjalan', 'current' => 'Sedang berlaku', 'past' => 'Sudah lewat', 'all' => 'Semua'] as $k => $v): ?>
            <option value="<?= $k ?>" <?= $f['period'] === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
        </select></div>
    <div><label for="status">Status</label>
        <select id="status" name="status"><option value="">Semua</option><option value="ACTIVE" <?= $f['status'] === 'ACTIVE' ? 'selected' : '' ?>>ACTIVE</option><option value="CANCELLED" <?= $f['status'] === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option></select></div>
    <div><label for="item">Item</label>
        <select id="item" name="item"><option value="">Semua</option>
            <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>" <?= $f['item'] === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?>
        </select></div>
    <div><label for="resource">Resource</label>
        <select id="resource" name="resource"><option value="">Semua</option>
            <?php foreach ($resources as $r): ?><option value="<?= (int) $r['id'] ?>" <?= $f['resource'] === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['resource_code']) ?></option><?php endforeach; ?>
        </select></div>
    <?php if ($branches): ?>
    <div><label for="branch">Cabang</label>
        <select id="branch" name="branch"><option value="">Semua</option>
            <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $f['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?>
        </select></div>
    <?php endif; ?>
    <div class="f-actions"><button type="submit" class="btn btn-primary">Cari</button><a class="btn btn-ghost" href="<?= site_url('backoffice/blackouts') ?>">Reset</a></div>
</form>

<div class="panel">
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada blackout pada filter ini.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Target</th><th>Periode</th><th>Jenis</th><th>Alasan</th><th>Konflik</th><th>Status</th><?php if ($canManage): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td>
                <?php if ($r['resource_id']): ?><strong><?= esc($r['resource_code']) ?></strong><div class="muted"><?= esc($r['resource_name']) ?></div>
                <?php elseif ($r['catalog_item_id']): ?><strong><?= esc($r['item_name']) ?></strong><div class="muted">Semua resource item<?= $r['branch_name'] ? ' · ' . esc($r['branch_name']) : '' ?></div>
                <?php else: ?><strong><?= esc($r['branch_name'] ?: '—') ?></strong><div class="muted">Seluruh resource cabang</div><?php endif; ?>
            </td>
            <td><?= esc(org_dt($r['start_at'])) ?><div class="muted">s/d <?= esc(org_dt($r['end_at'])) ?></div></td>
            <td><?= cat_pill($r['block_type'], $r['block_type'] === 'FULL' ? 'danger' : 'warn') ?><?= $r['block_type'] === 'CAPACITY' ? '<div class="muted">−' . cat_num($r['capacity_reduction']) . '</div>' : '' ?></td>
            <td style="max-width:240px"><?= esc($r['reason'] ?: '—') ?><div class="muted"><?= esc($r['creator'] ?: '—') ?></div></td>
            <td>
                <?php if ($r['status'] === 'ACTIVE' && $r['block_type'] === 'FULL' && (int) $r['conflict_n'] > 0): ?>
                <?= cat_pill((int) $r['conflict_n'] . ' booking', 'warn') ?>
                <?php else: ?><span class="muted">—</span><?php endif; ?>
            </td>
            <td><?= cat_pill($r['status'], $r['status'] === 'ACTIVE' ? 'ok' : 'off') ?></td>
            <?php if ($canManage): ?>
            <td>
                <?php if ($r['status'] === 'ACTIVE'): ?>
                <form method="post" action="<?= site_url('backoffice/blackouts/batal/' . $r['enc']) ?>" class="inline" onsubmit="return confirm('Batalkan blackout ini? Jadwal akan terbuka kembali.')"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm btn-danger">Batalkan</button></form>
                <?php elseif (strtotime($r['end_at']) > time()): ?>
                <form method="post" action="<?= site_url('backoffice/blackouts/aktifkan/' . $r['enc']) ?>" class="inline"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm">Aktifkan lagi</button></form>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> blackout</span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
