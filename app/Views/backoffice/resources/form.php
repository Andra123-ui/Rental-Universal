<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); $locked = !empty($r['locked_item']); ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/resources') ?>">‹ Kembali</a>
</div>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="catalog_item_id">Item katalog</label>
                <?php if ($locked): ?>
                <select id="catalog_item_id" disabled>
                    <?php foreach ($items as $i): if ((int) $i['id'] === (int) $r['catalog_item_id']): ?><option><?= esc($i['name']) ?></option><?php endif; endforeach; ?>
                </select>
                <div class="hint">Tidak bisa diganti karena resource sudah punya riwayat alokasi.</div>
                <?php else: ?>
                <select id="catalog_item_id" name="catalog_item_id" required>
                    <option value="">Pilih item</option>
                    <?php foreach ($items as $i): ?>
                    <option value="<?= (int) $i['id'] ?>" <?= (int) old('catalog_item_id', $r['catalog_item_id']) === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?> (<?= esc($i['sku'] ?: $i['item_type']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
            <div>
                <label for="branch_id">Cabang / lokasi</label>
                <?php if ($lockBranch): ?>
                <input type="text" value="Cabang Anda" disabled>
                <?php else: ?>
                <select id="branch_id" name="branch_id">
                    <option value="0">Tanpa cabang</option>
                    <?php foreach ($branches as $b): ?>
                    <option value="<?= (int) $b['id'] ?>" <?= (int) old('branch_id', $r['branch_id']) === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
            <div>
                <label for="resource_code">Kode resource</label>
                <input type="text" id="resource_code" name="resource_code" maxlength="60" style="text-transform:uppercase"
                       value="<?= esc(old('resource_code', $r['resource_code'])) ?>" placeholder="Kosongkan untuk dibuat otomatis">
                <div class="hint">Unik. Contoh VHC-001-A.</div>
            </div>
            <div>
                <label for="resource_name">Nama resource</label>
                <input type="text" id="resource_name" name="resource_name" required maxlength="150" value="<?= esc(old('resource_name', $r['resource_name'])) ?>">
            </div>
            <div>
                <label for="resource_type">Tipe</label>
                <select id="resource_type" name="resource_type">
                    <?php foreach ($types as $t): ?><option value="<?= esc($t) ?>" <?= old('resource_type', $r['resource_type']) === $t ? 'selected' : '' ?>><?= esc($t) ?></option><?php endforeach; ?>
                </select>
                <div class="hint">PERSON / STAFF = personel tanpa akun login.</div>
            </div>
            <div>
                <label for="capacity">Kapasitas / stok</label>
                <input type="number" id="capacity" name="capacity" step="0.01" min="0.01" required value="<?= esc(old('capacity', $r['capacity'])) ?>">
                <div class="hint">Serial = 1. Unit dengan stok/kapasitas lebih dari 1 isi sesuai jumlah.</div>
            </div>
            <div>
                <label for="primary_identifier">Identifier utama</label>
                <input type="text" id="primary_identifier" name="primary_identifier" maxlength="120" value="<?= esc(old('primary_identifier', $r['primary_identifier'])) ?>" placeholder="Nomor polisi / serial / nomor kamar">
            </div>
            <div>
                <label for="secondary_identifier">Identifier tambahan</label>
                <input type="text" id="secondary_identifier" name="secondary_identifier" maxlength="120" value="<?= esc(old('secondary_identifier', $r['secondary_identifier'])) ?>" placeholder="Barcode / nomor rangka">
            </div>
            <div>
                <label for="phone">Telepon (untuk personel)</label>
                <input type="text" id="phone" name="phone" maxlength="30" value="<?= esc(old('phone', $r['phone'])) ?>">
            </div>
            <div>
                <label for="email">Email (untuk personel)</label>
                <input type="email" id="email" name="email" maxlength="150" value="<?= esc(old('email', $r['email'])) ?>">
            </div>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= old('status', $r['status']) === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                    <?php if (in_array($r['status'], ['RESERVED', 'IN_USE'], true)): ?><option value="<?= esc($r['status']) ?>" selected><?= esc($r['status']) ?> (sistem)</option><?php endif; ?>
                </select>
                <div class="hint">Menonaktifkan ditolak bila masih ada alokasi booking ke depan.</div>
            </div>
            <div>
                <label for="purchase_date">Tanggal pembelian</label>
                <input type="date" id="purchase_date" name="purchase_date" value="<?= esc(old('purchase_date', $r['purchase_date'])) ?>">
            </div>
            <div class="full">
                <label for="notes">Catatan internal</label>
                <textarea id="notes" name="notes" rows="3"><?= esc(old('notes', $r['notes'])) ?></textarea>
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-ghost" href="<?= site_url('backoffice/resources') ?>">Batal</a>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
