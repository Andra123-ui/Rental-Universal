<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1>Aturan Harga</h1>
        <div class="muted">Weekend, musim ramai, diskon durasi/kuantitas, dan override harga tanpa ubah kode. Harga final dibekukan ke booking saat dibuat.</div>
    </div>
    <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url('backoffice/pricing-rules/baru') ?>">+ Tambah aturan</a><?php endif; ?>
</div>

<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title">Simulator harga</h2>
    <form method="get" action="<?= site_url('backoffice/pricing-rules') ?>" class="filters" style="margin:0;border:0;padding:0;background:transparent">
        <div class="f-wide">
            <label for="sim_item">Item</label>
            <select id="sim_item" name="sim_item" required>
                <option value="">Pilih item</option>
                <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>" <?= $simIn['item'] === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?> — <?= cat_rp($i['base_price']) ?>/<?= esc($i['pricing_unit']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div><label for="sim_start">Mulai</label><input type="date" id="sim_start" name="sim_start" value="<?= esc($simIn['start']) ?>"></div>
        <div><label for="sim_end">Selesai</label><input type="date" id="sim_end" name="sim_end" value="<?= esc($simIn['end']) ?>"></div>
        <div><label for="sim_qty">Qty</label><input type="number" id="sim_qty" name="sim_qty" step="0.01" min="0.01" value="<?= esc($simIn['qty']) ?>"></div>
        <?php if ($branches): ?>
        <div><label for="sim_branch">Cabang</label>
            <select id="sim_branch" name="sim_branch"><option value="">Global</option>
                <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $simIn['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="f-actions"><button type="submit" class="btn btn-primary">Hitung</button></div>
    </form>

    <?php if ($sim): ?>
        <?php if ($sim['error']): ?>
        <div class="alert alert-error" style="margin-top:14px"><?= esc($sim['error']) ?></div>
        <?php else: ?>
        <div class="table-wrap" style="margin-top:14px"><table>
            <thead><tr><th>Tanggal</th><th class="num-r">Harga satuan</th><th>Aturan yang berlaku</th><th class="num-r">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($sim['rows'] as $r): ?>
            <tr>
                <td><?= esc(org_dt($r['date'], false)) ?> <span class="muted"><?= esc(cat_day($r['dow'])) ?></span></td>
                <td class="num-r"><?= cat_rp($r['unit']) ?></td>
                <td><?= $r['applied'] ? esc(implode('; ', $r['applied'])) : '<span class="muted">Harga dasar</span>' ?></td>
                <td class="num-r"><?= cat_rp($r['line']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr><td colspan="3"><strong>Total estimasi</strong> <span class="muted">(<?= (int) $sim['units'] ?> <?= $sim['perDay'] ? esc(strtolower($sim['item']['pricing_unit'])) : 'satuan' ?>)</span></td><td class="num-r"><strong><?= cat_rp($sim['total']) ?></strong></td></tr>
            </tbody>
        </table></div>
        <p class="note">Estimasi dengan asumsi: prioritas besar dievaluasi lebih dulu, satu override terkuat, lalu surcharge/diskon berurutan; kondisi jam diabaikan untuk satuan hari/malam. Harga final tetap dihitung engine checkout.</p>
        <?php endif; ?>
    <?php endif; ?>
</div>

<form method="get" action="<?= site_url('backoffice/pricing-rules') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari</label><input type="text" id="q" name="q" value="<?= esc($f['q']) ?>" placeholder="Nama aturan atau item"></div>
    <div><label for="item">Item</label>
        <select id="item" name="item"><option value="">Semua</option>
            <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>" <?= $f['item'] === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?>
        </select></div>
    <?php if ($branches): ?>
    <div><label for="branch">Cabang</label>
        <select id="branch" name="branch"><option value="">Semua</option>
            <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $f['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?>
        </select></div>
    <?php endif; ?>
    <div><label for="type">Tipe</label>
        <select id="type" name="type"><option value="">Semua</option>
            <?php foreach ($ruleTypes as $k => $v): ?><option value="<?= $k ?>" <?= $f['type'] === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?>
        </select></div>
    <div><label for="active">Status</label>
        <select id="active" name="active"><option value="">Semua</option><option value="1" <?= $f['active'] === '1' ? 'selected' : '' ?>>Aktif</option><option value="0" <?= $f['active'] === '0' ? 'selected' : '' ?>>Nonaktif</option></select></div>
    <div class="f-actions"><button type="submit" class="btn btn-primary">Cari</button><a class="btn btn-ghost" href="<?= site_url('backoffice/pricing-rules') ?>">Reset</a></div>
</form>

<div class="panel">
    <?php if (!$rows): ?><div class="empty-state"><p>Belum ada aturan harga yang cocok.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Aturan</th><th>Item</th><th>Berlaku</th><th>Nilai</th><th>Prioritas</th><th>Status</th><?php if ($canManage): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= esc($r['name']) ?></strong><div class="muted"><?= esc($ruleTypes[$r['rule_type']] ?? $r['rule_type']) ?><?= $r['branch_name'] ? ' · ' . esc($r['branch_name']) : '' ?></div></td>
            <td><?= esc($r['item_name']) ?><div class="muted"><?= cat_rp($r['base_price']) ?>/<?= esc($r['pricing_unit']) ?></div></td>
            <td><?= esc($r['summary']) ?></td>
            <td><strong><?= esc($r['value']) ?></strong></td>
            <td><?= (int) $r['priority'] ?></td>
            <td><?= (int) $r['is_active'] === 1 ? org_badge('ACTIVE') : org_badge('NONAKTIF') ?></td>
            <?php if ($canManage): ?>
            <td><div class="row-actions">
                <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/pricing-rules/ubah/' . $r['enc']) ?>">Ubah</a>
                <form method="post" action="<?= site_url('backoffice/pricing-rules/toggle/' . $r['enc']) ?>" class="inline"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm"><?= (int) $r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                <form method="post" action="<?= site_url('backoffice/pricing-rules/hapus/' . $r['enc']) ?>" class="inline" onsubmit="return confirm('Hapus aturan ini?')"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm btn-danger">Hapus</button></form>
            </div></td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> aturan</span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
