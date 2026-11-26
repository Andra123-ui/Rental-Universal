<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1>Resource</h1>
        <div class="muted">Unit nyata yang dialokasikan ke booking: kendaraan, alat, ruang, atau personel tanpa akun. Kolom "Kondisi sekarang" dihitung dari alokasi, blackout, dan maintenance — bukan hanya kolom status.</div>
    </div>
    <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url('backoffice/resources/baru') ?>">+ Tambah resource</a><?php endif; ?>
</div>

<form method="get" action="<?= site_url('backoffice/resources') ?>" class="filters">
    <div class="f-wide">
        <label for="q">Cari</label>
        <input type="text" id="q" name="q" value="<?= esc($f['q']) ?>" placeholder="Kode, nama, identifier, item">
    </div>
    <div>
        <label for="item">Item</label>
        <select id="item" name="item">
            <option value="">Semua</option>
            <?php foreach ($items as $i): ?>
            <option value="<?= (int) $i['id'] ?>" <?= $f['item'] === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($branches): ?>
    <div>
        <label for="branch">Cabang</label>
        <select id="branch" name="branch">
            <option value="">Semua</option>
            <?php foreach ($branches as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= $f['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <div>
        <label for="type">Tipe</label>
        <select id="type" name="type">
            <option value="">Semua</option>
            <?php foreach ($types as $t): ?><option value="<?= esc($t) ?>" <?= $f['type'] === $t ? 'selected' : '' ?>><?= esc($t) ?></option><?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <?php foreach (['AVAILABLE', 'MAINTENANCE', 'INACTIVE', 'RESERVED', 'IN_USE'] as $s): ?>
            <option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f-actions">
        <button type="submit" class="btn btn-primary">Cari</button>
        <a class="btn btn-ghost" href="<?= site_url('backoffice/resources') ?>">Reset</a>
    </div>
</form>

<div class="panel">
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Tidak ada resource yang cocok.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Kode</th><th>Resource</th><th>Item</th><th>Cabang</th><th>Tipe</th><th>Kap.</th><th>Status</th><th>Kondisi sekarang</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><a class="inv" href="<?= site_url('backoffice/resources/' . $r['enc']) ?>"><?= esc($r['resource_code']) ?></a></td>
            <td><?= esc($r['resource_name']) ?>
                <?php if ($r['primary_identifier']): ?><div class="muted"><?= esc($r['primary_identifier']) ?></div><?php endif; ?></td>
            <td><?= esc($r['item_name']) ?></td>
            <td><?= esc($r['branch_name'] ?: '—') ?></td>
            <td><?= esc($r['resource_type']) ?></td>
            <td><?= cat_num($r['capacity'] ?? 1) ?></td>
            <td><?= org_badge($r['status']) ?></td>
            <td><?= cat_pill($r['state'][0], $r['state'][1]) ?>
                <?php if ((int) $r['upcoming_n'] > 0): ?><div class="muted"><?= (int) $r['upcoming_n'] ?> alokasi mendatang</div><?php endif; ?></td>
            <td>
                <div class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/resources/' . $r['enc']) ?>">Detail</a>
                    <?php if ($canManage): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/resources/ubah/' . $r['enc']) ?>">Ubah</a>
                    <form method="post" action="<?= site_url('backoffice/resources/status/' . $r['enc']) ?>" class="inline"
                          onsubmit="return confirm('<?= $r['status'] === 'INACTIVE' ? 'Aktifkan' : 'Nonaktifkan' ?> resource ini?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm <?= $r['status'] === 'INACTIVE' ? '' : 'btn-danger' ?>"><?= $r['status'] === 'INACTIVE' ? 'Aktifkan' : 'Nonaktifkan' ?></button>
                    </form>
                    <?php endif; ?>
                    <?php if (admin_can('blackout.manage') || admin_can('booking.manage')): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/blackouts/baru?resource=' . (int) $r['id']) ?>">Blokir</a>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> resource</span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
