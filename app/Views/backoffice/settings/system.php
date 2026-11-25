<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<?php
$modeBranch = $branchId > 0;
$labels = [
    'booking' => 'Booking', 'otp' => 'Login customer (OTP)', 'delivery' => 'Pengantaran', 'payment' => 'Pembayaran',
    'feature' => 'Fitur', 'site' => 'Website', 'notification' => 'Notifikasi',
];
?>

<div class="page-head">
    <div>
        <h1>Pengaturan Sistem</h1>
        <div class="muted">
            Parameter fitur tanpa ubah kode.
            <?= $modeBranch ? 'Mode <strong>override cabang ' . esc($branchName) . '</strong>: kosongkan override untuk memakai nilai global.' : 'Mode <strong>global</strong>.' ?>
        </div>
    </div>
</div>

<?php if (!$lockBranch): ?>
<form method="get" action="<?= site_url('backoffice/settings/system') ?>" class="filters">
    <div>
        <label for="branch">Cakupan</label>
        <select id="branch" name="branch" onchange="this.form.submit()">
            <option value="">Global (semua cabang)</option>
            <?php foreach ($branches as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= $branchId === (int) $b['id'] ? 'selected' : '' ?>>Override: <?= esc($b['branch_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</form>
<?php endif; ?>

<div class="alert" style="background:var(--warn-bg);color:var(--warn-fg);border-color:#FDE68A">
    Jangan simpan kredensial (API key, password, token) di sini; simpan di file <code>.env</code>. Setiap perubahan dicatat di Activity Log.
</div>

<?php if (!$groups): ?>
<div class="panel"><div class="empty-state"><p>Belum ada setting global.</p></div></div>
<?php endif; ?>

<?php foreach ($groups as $prefix => $items): ?>
<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title"><?= esc($labels[$prefix] ?? ucfirst($prefix)) ?></h2>
    <?php foreach ($items as $s):
        $cur  = $modeBranch ? ($s['override']['setting_value'] ?? '') : $s['setting_value'];
        $has  = $modeBranch && $s['override'];
        $type = $s['value_type'];
    ?>
    <form method="post" action="<?= site_url('backoffice/settings/system/simpan/' . $s['enc']) ?>"
          style="display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1.4fr) auto;gap:14px;align-items:start;padding:14px 0;border-bottom:1px solid var(--line-soft)">
        <?= csrf_field() ?>
        <?php if ($modeBranch): ?><input type="hidden" name="branch" value="<?= (int) $branchId ?>"><?php endif; ?>

        <div>
            <code style="font-weight:600"><?= esc($s['setting_key']) ?></code>
            <span class="badge badge-off" style="margin-left:6px"><?= esc($type) ?></span>
            <?php if ((int) $s['is_public'] === 1 && !$modeBranch): ?><span class="badge badge-info">PUBLIC</span><?php endif; ?>
            <?php if ($has): ?><span class="badge badge-warn">OVERRIDE</span><?php endif; ?>
            <div class="muted" style="margin-top:4px"><?= esc($s['description'] ?: '—') ?></div>
            <?php if ($s['rule']): ?><div class="muted">Batas: <?= (int) $s['rule'][0] ?> – <?= (int) $s['rule'][1] ?></div><?php endif; ?>
            <?php if ($modeBranch): ?><div class="muted">Global: <code><?= esc(mb_substr((string) $s['setting_value'], 0, 80)) ?></code></div><?php endif; ?>
        </div>

        <div>
            <?php if ($type === 'BOOL'): ?>
            <select name="setting_value">
                <?php if ($modeBranch && !$has): ?><option value="<?= esc($s['setting_value']) ?>" selected>(ikut global: <?= $s['setting_value'] === '1' ? 'Aktif' : 'Nonaktif' ?>)</option><?php endif; ?>
                <option value="1" <?= $cur === '1' && ($has || !$modeBranch) ? 'selected' : '' ?>>Aktif (1)</option>
                <option value="0" <?= $cur === '0' && ($has || !$modeBranch) ? 'selected' : '' ?>>Nonaktif (0)</option>
            </select>
            <?php elseif ($type === 'JSON'): ?>
            <textarea name="setting_value" rows="3" style="font-family:monospace;font-size:.82rem"><?= esc($modeBranch && !$has ? $s['setting_value'] : $cur) ?></textarea>
            <?php elseif ($type === 'INT' || $type === 'DECIMAL'): ?>
            <input type="number" name="setting_value" step="<?= $type === 'INT' ? '1' : 'any' ?>" value="<?= esc($modeBranch && !$has ? $s['setting_value'] : $cur) ?>"
                   <?= $s['rule'] ? 'min="' . (int) $s['rule'][0] . '" max="' . (int) $s['rule'][1] . '"' : '' ?>>
            <?php else: ?>
            <input type="text" name="setting_value" maxlength="2000" value="<?= esc($modeBranch && !$has ? $s['setting_value'] : $cur) ?>">
            <?php endif; ?>

            <?php if (!$modeBranch): ?>
            <input type="text" name="description" maxlength="255" value="<?= esc($s['description']) ?>" placeholder="Deskripsi" style="margin-top:8px">
            <label style="display:flex;align-items:center;gap:8px;margin:8px 0 0;text-transform:none;letter-spacing:0;font-size:.82rem">
                <input type="checkbox" name="is_public" value="1" style="width:auto;height:auto" <?= (int) $s['is_public'] === 1 ? 'checked' : '' ?>>
                Aman dibaca frontend publik
            </label>
            <?php endif; ?>
        </div>

        <div class="row-actions">
            <button type="submit" class="btn btn-primary btn-sm"><?= $modeBranch ? 'Simpan override' : 'Simpan' ?></button>
            <?php if ($has): ?>
            <button type="submit" form="reset-<?= (int) $s['override']['id'] ?>" class="btn btn-ghost btn-sm btn-danger"
                    onclick="return confirm('Hapus override dan kembali ke nilai global?')">Hapus override</button>
            <?php endif; ?>
        </div>
    </form>
    <?php if ($has): ?>
    <form id="reset-<?= (int) $s['override']['id'] ?>" method="post" action="<?= site_url('backoffice/settings/system/override/hapus/' . $s['override']['enc']) ?>">
        <?= csrf_field() ?>
    </form>
    <?php endif; ?>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<?php if (!$modeBranch && !$lockBranch): ?>
<details class="form-box">
    <summary>+ Tambah setting global</summary>
    <form method="post" action="<?= site_url('backoffice/settings/system/tambah') ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="setting_key">Kunci</label>
                <input type="text" id="setting_key" name="setting_key" required maxlength="120" placeholder="booking.max_items" value="<?= esc(old('setting_key')) ?>">
                <div class="hint">Format modul.nama, huruf kecil. Kode aplikasi harus membaca kunci ini.</div>
            </div>
            <div>
                <label for="value_type">Tipe</label>
                <select id="value_type" name="value_type">
                    <?php foreach ($types as $t): ?><option value="<?= esc($t) ?>" <?= old('value_type') === $t ? 'selected' : '' ?>><?= esc($t) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="full">
                <label for="setting_value">Nilai awal</label>
                <input type="text" id="setting_value" name="setting_value" value="<?= esc(old('setting_value')) ?>">
                <div class="hint">BOOL: 0 atau 1. JSON: objek/array valid.</div>
            </div>
            <div class="full">
                <label for="description">Deskripsi</label>
                <input type="text" id="description" name="description" maxlength="255" value="<?= esc(old('description')) ?>">
            </div>
            <div class="full">
                <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.88rem">
                    <input type="checkbox" name="is_public" value="1" style="width:auto;height:auto"> Aman dibaca frontend publik
                </label>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Tambah setting</button></div>
    </form>
</details>
<?php endif; ?>

<?= $this->endSection() ?>
