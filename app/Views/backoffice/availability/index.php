<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1>Aturan Ketersediaan</h1>
        <div class="muted">Pola hari/jam tersedia, notice minimum, dan batas pemesanan di muka. Presedensi: <strong>resource</strong> &gt; <strong>item</strong> &gt; default. Pengecualian periode tertentu diatur di <a href="<?= site_url('backoffice/blackouts') ?>">Blackout</a>.</div>
    </div>
    <?php if ($canManage): ?><a class="btn btn-primary" href="<?= site_url('backoffice/availability-rules/baru') ?>">+ Tambah aturan</a><?php endif; ?>
</div>

<form method="get" action="<?= site_url('backoffice/availability-rules') ?>" class="filters">
    <div><label for="item">Item</label>
        <select id="item" name="item"><option value="">Semua</option>
            <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>" <?= $f['item'] === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?>
        </select></div>
    <div><label for="resource">Resource</label>
        <select id="resource" name="resource"><option value="">Semua</option>
            <?php foreach ($resources as $r): ?><option value="<?= (int) $r['id'] ?>" <?= $f['resource'] === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['resource_code']) ?> — <?= esc($r['resource_name']) ?></option><?php endforeach; ?>
        </select></div>
    <?php if (!$lockBranch): ?>
    <div><label for="branch">Cabang</label>
        <select id="branch" name="branch"><option value="">Semua</option>
            <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= $f['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?>
        </select></div>
    <?php endif; ?>
    <div class="f-actions"><button type="submit" class="btn btn-primary">Cari</button><a class="btn btn-ghost" href="<?= site_url('backoffice/availability-rules') ?>">Reset</a></div>
</form>

<?php if ($canManage): ?>
<details class="form-box" style="margin-bottom:18px">
    <summary>Salin jadwal dari target lain</summary>
    <form method="post" action="<?= site_url('backoffice/availability-rules/salin') ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <?php foreach (['from' => 'Salin dari', 'to' => 'Salin ke'] as $name => $label): ?>
            <div>
                <label for="cp-<?= $name ?>"><?= $label ?></label>
                <select id="cp-<?= $name ?>" name="<?= $name ?>" required>
                    <option value="">Pilih target</option>
                    <optgroup label="Item"><?php foreach ($targets['item'] as $i): ?><option value="item:<?= (int) $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Resource"><?php foreach ($targets['resource'] as $r): ?><option value="resource:<?= (int) $r['id'] ?>"><?= esc($r['resource_code']) ?> — <?= esc($r['resource_name']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Cabang"><?php foreach ($targets['branch'] as $b): ?><option value="branch:<?= (int) $b['id'] ?>"><?= esc($b['branch_name']) ?></option><?php endforeach; ?></optgroup>
                </select>
            </div>
            <?php endforeach; ?>
            <div class="full">
                <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.88rem">
                    <input type="checkbox" name="replace" value="1" style="width:auto;height:auto"> Ganti aturan yang sudah ada di tujuan (jika tidak dicentang, aturan bertabrakan dilewati)
                </label>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary" onclick="return confirm('Salin jadwal?')">Salin</button></div>
    </form>
</details>
<?php endif; ?>

<?php if (!$groups): ?>
<div class="panel"><div class="empty-state"><p>Belum ada aturan ketersediaan. Tanpa aturan, item dianggap tersedia sesuai default sistem.</p></div></div>
<?php endif; ?>

<?php foreach ($groups as $g): ?>
<div class="panel" style="margin-bottom:18px">
    <h2 class="panel-title"><?= esc($g['label']) ?> <?= cat_pill(ucfirst($g['kind']), $g['kind'] === 'resource' ? 'info' : 'off') ?></h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Hari</th><th>Jam</th><th>Kapasitas</th><th>Min. notice</th><th>Maks. di muka</th><th>Status</th><?php if ($canManage): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($g['rows'] as $r): ?>
        <tr>
            <td><?= esc(cat_day($r['day_of_week'])) ?></td>
            <td><?= esc(cat_time($r['start_time'])) ?> – <?= esc(cat_time($r['end_time'])) ?></td>
            <td><?= $r['capacity_override'] !== null ? cat_num($r['capacity_override']) : '—' ?></td>
            <td><?= $r['min_notice_minutes'] !== null ? (int) $r['min_notice_minutes'] . ' menit' : '—' ?></td>
            <td><?= $r['max_advance_days'] !== null ? (int) $r['max_advance_days'] . ' hari' : '—' ?></td>
            <td><?= (int) $r['is_available'] === 1 ? cat_pill('Buka', 'ok') : cat_pill('Tutup', 'danger') ?></td>
            <?php if ($canManage): ?>
            <td><div class="row-actions">
                <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/availability-rules/ubah/' . $r['enc']) ?>">Ubah</a>
                <form method="post" action="<?= site_url('backoffice/availability-rules/hapus/' . $r['enc']) ?>" class="inline" onsubmit="return confirm('Hapus aturan ini?')"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm btn-danger">Hapus</button></form>
            </div></td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
<?php endforeach; ?>

<?php if ($truncated): ?><p class="note">Menampilkan 1000 aturan pertama; persempit dengan filter.</p><?php endif; ?>

<?= $this->endSection() ?>
