<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/roles') ?>">‹ Kembali</a>
</div>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="name">Nama role</label>
                <input type="text" id="name" name="name" required maxlength="80" value="<?= esc(old('name', $role['name'])) ?>">
            </div>
            <div>
                <label for="slug">Slug</label>
                <input type="text" id="slug" name="slug" maxlength="80" value="<?= esc(old('slug', $role['slug'])) ?>"
                       <?= (int) $role['is_system'] === 1 ? 'disabled' : '' ?> placeholder="otomatis dari nama">
                <div class="hint"><?= (int) $role['is_system'] === 1 ? 'Slug role sistem tidak bisa diubah.' : 'Unik. Huruf kecil, angka, strip.' ?></div>
            </div>
            <div class="full">
                <label for="description">Deskripsi</label>
                <input type="text" id="description" name="description" maxlength="255" value="<?= esc(old('description', $role['description'])) ?>">
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-ghost" href="<?= site_url('backoffice/roles') ?>">Batal</a>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
