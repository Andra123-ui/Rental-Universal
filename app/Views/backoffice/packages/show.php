<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1><?= esc($pkg['name']) ?></h1>
        <div class="muted">Package builder · <?= esc($pkg['sku'] ?: '—') ?> · harga paket <?= cat_rp($pkg['base_price']) ?> / <?= esc($pkg['pricing_unit']) ?></div>
    </div>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/packages') ?>">‹ Daftar paket</a>
</div>

<?php if ($activeBookings > 0): ?>
<div class="alert" style="background:var(--info-bg);color:var(--info-fg);border-color:#BFDBFE"><?= (int) $activeBookings ?> booking aktif memakai paket ini. Booking lama memakai snapshot, jadi perubahan isi hanya berlaku untuk booking baru.</div>
<?php endif; ?>

<div class="stats-bar" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <div class="stat"><div class="stat-label">Komponen</div><div class="stat-value"><?= count($comps) ?></div></div>
    <div class="stat"><div class="stat-label">Nilai komponen (termasuk harga)</div><div class="stat-value" style="font-size:1.4rem"><?= cat_rp($included) ?></div>
        <div class="stat-sub"><?= (float) $pkg['base_price'] > $included ? 'harga paket di atas nilai komponen' : 'selisih ' . cat_rp($included - (float) $pkg['base_price']) . ' vs harga paket' ?></div></div>
    <div class="stat"><div class="stat-label">Di luar harga paket</div><div class="stat-value"><?= (int) $addon ?></div><div class="stat-sub">komponen tidak termasuk harga</div></div>
    <div class="stat"><div class="stat-label">Perlu perhatian</div><div class="stat-value" style="<?= $short ? 'color:var(--danger-fg)' : '' ?>"><?= (int) $short ?></div><div class="stat-sub">stok kurang / item nonaktif</div></div>
</div>

<form method="post" action="<?= site_url('backoffice/packages/' . $seg . '/simpan') ?>">
    <?= csrf_field() ?>
    <div class="panel" style="margin-bottom:22px">
        <h2 class="panel-title">Isi paket</h2>
        <?php if (!$comps): ?><div class="empty-state"><p>Paket belum punya komponen. Tambahkan di bawah.</p></div><?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th style="width:70px">Urut</th><th>Komponen</th><th style="width:110px">Jumlah</th><th>Wajib</th><th>Termasuk harga</th><th>Ketersediaan</th><th>Catatan</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($comps as $c): ?>
            <tr>
                <td><input type="number" name="c[<?= (int) $c['id'] ?>][sort_order]" value="<?= (int) $c['sort_order'] ?>" min="0" max="9999" <?= $canEdit ? '' : 'disabled' ?>></td>
                <td><strong><?= esc($c['name']) ?></strong><div class="muted"><?= esc($c['sku'] ?: $c['item_type']) ?> · <?= cat_rp($c['base_price']) ?>/<?= esc($c['pricing_unit']) ?> × <?= cat_num($c['quantity']) ?> = <?= cat_rp($c['line']) ?></div></td>
                <td><input type="number" step="0.01" min="0.01" name="c[<?= (int) $c['id'] ?>][quantity]" value="<?= esc(cat_num($c['quantity'])) ?>" <?= $canEdit ? '' : 'disabled' ?>></td>
                <td><input type="checkbox" style="width:auto;height:auto" name="c[<?= (int) $c['id'] ?>][is_required]" value="1" <?= (int) $c['is_required'] === 1 ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>></td>
                <td><input type="checkbox" style="width:auto;height:auto" name="c[<?= (int) $c['id'] ?>][price_included]" value="1" <?= (int) $c['price_included'] === 1 ? 'checked' : '' ?> <?= $canEdit ? '' : 'disabled' ?>></td>
                <td>
                    <?php if ($c['deleted_at'] || $c['item_status'] !== 'ACTIVE'): ?><?= cat_pill('Item nonaktif', 'danger') ?>
                    <?php elseif ($c['enough']): ?><?= cat_pill('Cukup', 'ok') ?>
                    <?php else: ?><?= cat_pill('Kurang', 'danger') ?><?php endif; ?>
                    <div class="muted">stok <?= cat_num($c['stock']) ?> / butuh <?= cat_num($c['quantity']) ?></div>
                </td>
                <td><input type="text" name="c[<?= (int) $c['id'] ?>][notes]" maxlength="255" value="<?= esc($c['notes']) ?>" <?= $canEdit ? '' : 'disabled' ?>></td>
                <td>
                    <?php if ($canEdit): ?>
                    <button type="submit" form="rm-<?= (int) $c['id'] ?>" class="btn btn-ghost btn-sm btn-danger" onclick="return confirm('Hapus komponen ini dari paket?')">Hapus</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php if ($canEdit): ?><div class="actions"><button type="submit" class="btn btn-primary">Simpan isi paket</button></div><?php endif; ?>
        <?php endif; ?>
        <p class="note">Stok = jumlah kapasitas resource berstatus AVAILABLE. Preview ini bukan jaminan; ketersediaan final dicek ulang saat booking dibuat. Komponen yang tidak termasuk harga ditagih terpisah, jadi hindari menghitung dua kali.</p>
    </div>
</form>

<?php if ($canEdit): ?>
<?php foreach ($comps as $c): ?>
<form id="rm-<?= (int) $c['id'] ?>" method="post" action="<?= site_url('backoffice/packages/' . $seg . '/komponen/' . $c['enc'] . '/hapus') ?>"><?= csrf_field() ?></form>
<?php endforeach; ?>

<details class="form-box">
    <summary>+ Tambah komponen</summary>
    <form method="post" action="<?= site_url('backoffice/packages/' . $seg . '/komponen') ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="component_item_id">Item</label>
                <select id="component_item_id" name="component_item_id" required>
                    <option value="">Pilih item</option>
                    <?php foreach ($candidates as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['sku'] ?: $c['item_type']) ?>)</option><?php endforeach; ?>
                </select>
                <div class="hint">Paket lain tidak bisa dijadikan komponen.</div>
            </div>
            <div>
                <label for="quantity">Jumlah</label>
                <input type="number" id="quantity" name="quantity" step="0.01" min="0.01" value="1" required>
            </div>
            <div>
                <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.88rem"><input type="checkbox" name="is_required" value="1" checked style="width:auto;height:auto"> Wajib ikut paket</label>
                <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.88rem;margin-top:8px"><input type="checkbox" name="price_included" value="1" checked style="width:auto;height:auto"> Termasuk harga paket</label>
            </div>
            <div><label for="notes">Catatan</label><input type="text" id="notes" name="notes" maxlength="255"></div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Tambah</button></div>
    </form>
</details>
<?php else: ?>
<p class="note">Hanya akun pusat dengan izin kelola produk yang dapat mengubah isi paket.</p>
<?php endif; ?>

<?= $this->endSection() ?>
