<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<div class="page-head">
    <div>
        <h1>Profil Usaha</h1>
        <div class="muted">Identitas usaha yang tampil di website, invoice, dan dokumen.</div>
    </div>
</div>

<?php if (!$biz): ?>
<div class="alert alert-error">Data profil usaha belum ada di tabel business_profiles.</div>
<?php else: ?>
<form method="post" action="<?= site_url('backoffice/settings/business') ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="panel" style="margin-bottom:22px">
        <h2 class="panel-title">Identitas</h2>
        <div class="form-grid">
            <div>
                <label for="business_code">Kode bisnis</label>
                <input type="text" id="business_code" name="business_code" required maxlength="30" style="text-transform:uppercase"
                       value="<?= esc(old('business_code', $biz['business_code'])) ?>">
            </div>
            <div>
                <label for="business_name">Nama usaha (tampil ke pelanggan)</label>
                <input type="text" id="business_name" name="business_name" required maxlength="150" value="<?= esc(old('business_name', $biz['business_name'])) ?>">
            </div>
            <div class="full">
                <label for="legal_name">Nama badan usaha resmi (opsional)</label>
                <input type="text" id="legal_name" name="legal_name" maxlength="200" value="<?= esc(old('legal_name', $biz['legal_name'])) ?>">
            </div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:22px">
        <h2 class="panel-title">Kontak publik</h2>
        <div class="form-grid">
            <div>
                <label for="phone">Telepon</label>
                <input type="text" id="phone" name="phone" maxlength="30" value="<?= esc(old('phone', $biz['phone'])) ?>">
            </div>
            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="150" value="<?= esc(old('email', $biz['email'])) ?>">
            </div>
            <div class="full">
                <label for="address">Alamat</label>
                <textarea id="address" name="address" rows="3"><?= esc(old('address', $biz['address'])) ?></textarea>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:22px">
        <h2 class="panel-title">Format transaksi</h2>
        <div class="form-grid">
            <div>
                <label for="timezone">Zona waktu</label>
                <select id="timezone" name="timezone">
                    <?php foreach ($zones as $k => $v): ?>
                    <option value="<?= esc($k) ?>" <?= old('timezone', $biz['timezone']) === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Dipakai konsisten untuk seluruh proses dan laporan.</div>
            </div>
            <div>
                <label for="currency_code">Mata uang</label>
                <select id="currency_code" name="currency_code">
                    <?php $cur = old('currency_code', $biz['currency_code']); ?>
                    <?php if (!isset($currencies[$cur])): ?><option value="<?= esc($cur) ?>" selected><?= esc($cur) ?></option><?php endif; ?>
                    <?php foreach ($currencies as $k => $v): ?>
                    <option value="<?= esc($k) ?>" <?= $cur === $k ? 'selected' : '' ?>><?= esc($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="invoice_prefix">Awalan nomor invoice</label>
                <input type="text" id="invoice_prefix" name="invoice_prefix" required maxlength="15" style="text-transform:uppercase"
                       value="<?= esc(old('invoice_prefix', $biz['invoice_prefix'])) ?>">
                <div class="hint">Hanya berlaku untuk invoice baru; invoice lama tidak berubah.</div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Logo</h2>
        <div style="display:flex;gap:24px;align-items:flex-start;flex-wrap:wrap">
            <div style="width:140px;height:140px;border:1px dashed var(--line);border-radius:var(--radius-sm);display:flex;align-items:center;justify-content:center;background:#F8FAFC;overflow:hidden">
                <?php if ($biz['logo_path']): ?>
                <img src="<?= base_url(esc($biz['logo_path'])) ?>" alt="Logo" style="max-width:100%;max-height:100%">
                <?php else: ?><span class="muted">Belum ada logo</span><?php endif; ?>
            </div>
            <div style="flex:1;min-width:260px">
                <label for="logo">Unggah logo baru (PNG / JPG / WEBP, maks 2 MB)</label>
                <input type="file" id="logo" name="logo" accept=".png,.jpg,.jpeg,.webp" style="height:auto;padding:8px">
                <?php if ($biz['logo_path']): ?>
                <label style="display:flex;align-items:center;gap:10px;margin-top:14px;text-transform:none;letter-spacing:0;font-size:.88rem">
                    <input type="checkbox" name="remove_logo" value="1" style="width:auto;height:auto"> Hapus logo saat ini
                </label>
                <?php endif; ?>
            </div>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan profil usaha</button>
        </div>
    </div>
</form>
<?php endif; ?>

<?= $this->endSection() ?>
