<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/users') ?>">‹ Kembali</a>
</div>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div>
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" required maxlength="150" value="<?= esc(old('name', $user['name'])) ?>">
            </div>
            <div>
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required maxlength="80" value="<?= esc(old('username', $user['username'])) ?>">
                <div class="hint">Huruf kecil, angka, titik, strip, garis bawah. Unik.</div>
            </div>
            <div>
                <label for="email">Email (opsional)</label>
                <input type="email" id="email" name="email" maxlength="150" value="<?= esc(old('email', $user['email'])) ?>">
            </div>
            <div>
                <label for="phone">Telepon (opsional)</label>
                <input type="text" id="phone" name="phone" maxlength="30" value="<?= esc(old('phone', $user['phone'])) ?>">
            </div>
            <div>
                <label for="role_id">Role</label>
                <select id="role_id" name="role_id" required <?= $isMe ? 'disabled' : '' ?>>
                    <option value="">Pilih role</option>
                    <?php foreach ($roles as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) old('role_id', $user['role_id']) === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isMe): ?><div class="hint">Role diri sendiri tidak bisa diubah.</div>
                <?php else: ?><div class="hint">Hanya role dengan hak akses yang tidak melebihi hak Anda yang tampil.</div><?php endif; ?>
            </div>
            <div>
                <label for="branch_id">Cabang</label>
                <?php if ($lockBranch): ?>
                <input type="text" value="Cabang Anda" disabled>
                <?php else: ?>
                <select id="branch_id" name="branch_id">
                    <option value="0">Semua cabang</option>
                    <?php foreach ($branches as $b): ?>
                    <option value="<?= (int) $b['id'] ?>" <?= (int) old('branch_id', $user['branch_id']) === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Akun yang terikat cabang hanya melihat data cabang tersebut.</div>
                <?php endif; ?>
            </div>

            <?php if ($mode === 'edit'): ?>
            <div>
                <label for="status">Status</label>
                <select id="status" name="status" <?= $isMe ? 'disabled' : '' ?>>
                    <?php foreach ($statuses as $s): ?>
                    <option value="<?= esc($s) ?>" <?= old('status', $user['status']) === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
            <div></div>
            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                <div class="hint">Minimal 8 karakter, mengandung huruf dan angka.</div>
            </div>
            <div>
                <label for="password_confirm">Ulangi password</label>
                <input type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
            </div>
            <?php endif; ?>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-ghost" href="<?= site_url('backoffice/users') ?>">Batal</a>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
