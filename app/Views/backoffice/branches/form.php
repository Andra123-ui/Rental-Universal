<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/branches') ?>">‹ Kembali</a>
</div>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="branch_code">Kode cabang</label>
                <input type="text" id="branch_code" name="branch_code" required maxlength="30" style="text-transform:uppercase"
                       value="<?= esc(old('branch_code', $branch['branch_code'])) ?>" placeholder="BR-PST">
                <div class="hint">Unik. Huruf besar, angka, strip.</div>
            </div>
            <div>
                <label for="branch_name">Nama cabang</label>
                <input type="text" id="branch_name" name="branch_name" required maxlength="150" value="<?= esc(old('branch_name', $branch['branch_name'])) ?>">
            </div>
            <div>
                <label for="phone">Telepon</label>
                <input type="text" id="phone" name="phone" maxlength="30" value="<?= esc(old('phone', $branch['phone'])) ?>">
            </div>
            <div>
                <label for="timezone">Zona waktu</label>
                <select id="timezone" name="timezone">
                    <option value="">Ikut profil usaha</option>
                    <?php foreach ($zones as $k => $v): ?>
                    <option value="<?= esc($k) ?>" <?= old('timezone', $branch['timezone']) === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Isi hanya jika berbeda dari zona waktu usaha.</div>
            </div>
            <div class="full">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="3" maxlength="1000"><?= esc(old('address', $branch['address'])) ?></textarea>
            </div>
            <div class="full">
                <label style="display:flex;align-items:center;gap:10px;text-transform:none;letter-spacing:0;font-size:.9rem">
                    <input type="checkbox" name="is_active" value="1" style="width:auto;height:auto"
                           <?= (int) (old('is_active') !== null ? old('is_active') : $branch['is_active']) === 1 ? 'checked' : '' ?>>
                    Cabang aktif (tampil di website dan bisa dipilih di booking)
                </label>
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-ghost" href="<?= site_url('backoffice/branches') ?>">Batal</a>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
