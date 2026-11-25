<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<div class="page-head">
    <div>
        <h1>Role</h1>
        <div class="muted">Kelompok hak akses untuk akun internal. Role sistem dilindungi dari penghapusan. Customer tidak memakai role.</div>
    </div>
    <div class="quick">
        <?php if ($canPermissions): ?><a class="btn btn-ghost" href="<?= site_url('backoffice/permissions') ?>">Matriks permission</a><?php endif; ?>
        <?php if (org_is_global()): ?><a class="btn btn-primary" href="<?= site_url('backoffice/roles/baru') ?>">+ Tambah role</a><?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="table-wrap"><table>
        <thead><tr><th>Role</th><th>Slug</th><th>Deskripsi</th><th>Tipe</th><th>User</th><th>Permission</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= esc($r['name']) ?></strong></td>
            <td><code><?= esc($r['slug']) ?></code></td>
            <td><?= esc($r['description'] ?: '—') ?></td>
            <td><?= (int) $r['is_system'] === 1 ? org_badge('SYSTEM') : org_badge('CUSTOM') ?></td>
            <td><?= (int) $r['user_n'] ?></td>
            <td><?= $r['is_owner'] ? 'Penuh' : (int) $r['perm_n'] ?></td>
            <td>
                <div class="row-actions">
                    <?php if ($r['can_edit']): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/roles/ubah/' . $r['enc']) ?>">Ubah</a>
                    <?php endif; ?>
                    <?php if ($r['can_delete']): ?>
                    <form method="post" action="<?= site_url('backoffice/roles/hapus/' . $r['enc']) ?>" class="inline"
                          onsubmit="return confirm('Hapus role ini beserta pemetaan permission-nya?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm btn-danger">Hapus</button>
                    </form>
                    <?php elseif ((int) $r['is_system'] === 0 && $r['can_edit'] && (int) $r['user_n'] > 0): ?>
                    <span class="muted">Dipakai user</span>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<?= $this->endSection() ?>
