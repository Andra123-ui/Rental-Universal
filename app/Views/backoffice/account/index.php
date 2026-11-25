<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<div class="page-head">
    <div>
        <h1>Profil Saya</h1>
        <div class="muted">Data pribadi dan keamanan akun Anda.</div>
    </div>
    <form method="post" action="<?= site_url('backoffice/logout') ?>" class="inline">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-ghost btn-danger">Keluar</button>
    </form>
</div>

<div class="grid-2" style="align-items:start">
    <div class="panel">
        <h2 class="panel-title">Data pribadi</h2>
        <form method="post" action="<?= site_url('backoffice/account/profil') ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="full">
                    <label for="name">Nama</label>
                    <input type="text" id="name" name="name" required maxlength="150" value="<?= esc(old('name', $user['name'])) ?>">
                </div>
                <div>
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" maxlength="150" value="<?= esc(old('email', $user['email'])) ?>">
                </div>
                <div>
                    <label for="phone">Telepon</label>
                    <input type="text" id="phone" name="phone" maxlength="30" value="<?= esc(old('phone', $user['phone'])) ?>">
                </div>
                <div>
                    <label>Username</label>
                    <input type="text" value="<?= esc($user['username']) ?>" disabled>
                </div>
                <div>
                    <label>Role</label>
                    <input type="text" value="<?= esc($user['role_name']) ?>" disabled>
                </div>
                <div>
                    <label>Cabang</label>
                    <input type="text" value="<?= esc($user['branch_name'] ?: 'Semua cabang') ?>" disabled>
                </div>
                <div>
                    <label>Login terakhir</label>
                    <input type="text" value="<?= esc(org_dt($user['last_login_at'])) ?>" disabled>
                </div>
            </div>
            <div class="hint" style="margin-top:10px">Role dan cabang hanya bisa diubah oleh administrator.</div>
            <div class="actions"><button type="submit" class="btn btn-primary">Simpan profil</button></div>
        </form>
    </div>

    <div class="stack" style="display:flex;flex-direction:column;gap:22px">
        <div class="panel">
            <h2 class="panel-title">Ganti password</h2>
            <form method="post" action="<?= site_url('backoffice/account/password') ?>" autocomplete="off">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="full">
                        <label for="current_password">Password saat ini</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="full">
                        <label for="new_password">Password baru</label>
                        <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
                        <div class="hint">Minimal 8 karakter, mengandung huruf dan angka.</div>
                    </div>
                    <div class="full">
                        <label for="confirm_password">Ulangi password baru</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                    </div>
                </div>
                <div class="actions"><button type="submit" class="btn btn-primary">Ganti password</button></div>
            </form>
        </div>

        <div class="panel">
            <h2 class="panel-title">Sesi</h2>
            <p class="muted" style="margin-top:0"><?= (int) $tokens ?> perangkat tersimpan lewat "ingat saya". Mencabutnya memaksa perangkat itu login ulang; sesi ini tetap aktif.</p>
            <form method="post" action="<?= site_url('backoffice/account/sesi/cabut') ?>" onsubmit="return confirm('Cabut semua sesi ingat saya?')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost btn-danger" <?= (int) $tokens === 0 ? 'disabled' : '' ?>>Cabut semua sesi</button>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
