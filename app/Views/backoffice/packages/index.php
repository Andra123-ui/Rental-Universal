<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1>Paket</h1>
        <div class="muted">Paket campuran dari beberapa item katalog. Paket dibuat di Produk (tipe PACKAGE); isinya disusun di sini.</div>
    </div>
    <?php if (admin_can('product.manage')): ?><a class="btn btn-ghost" href="<?= site_url('backoffice/produk/baru') ?>">+ Paket baru di Produk</a><?php endif; ?>
</div>

<form method="get" action="<?= site_url('backoffice/packages') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari</label><input type="text" id="q" name="q" value="<?= esc($q) ?>" placeholder="Nama atau SKU paket"></div>
    <div class="f-actions"><button type="submit" class="btn btn-primary">Cari</button><a class="btn btn-ghost" href="<?= site_url('backoffice/packages') ?>">Reset</a></div>
</form>

<div class="panel">
    <?php if (!$rows): ?><div class="empty-state"><p>Belum ada paket.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Paket</th><th>Harga paket</th><th>Komponen</th><th>Nilai komponen (termasuk harga)</th><th>Booking aktif</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= esc($r['name']) ?></strong><div class="muted"><?= esc($r['sku'] ?: '—') ?></div></td>
            <td><?= cat_rp($r['base_price']) ?> <span class="muted">/ <?= esc($r['pricing_unit']) ?></span></td>
            <td><?= (int) $r['comp_n'] ?><?= (int) $r['comp_n'] === 0 ? ' <span class="badge badge-warn">kosong</span>' : '' ?></td>
            <td><?= cat_rp($r['comp_value']) ?></td>
            <td><?= (int) $r['active_bookings'] ?></td>
            <td><?= org_badge($r['status']) ?></td>
            <td><a class="btn btn-primary btn-sm" href="<?= site_url('backoffice/packages/' . $r['enc']) ?>">Susun isi</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
