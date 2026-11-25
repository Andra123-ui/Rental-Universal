<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<div class="page-head">
    <div>
        <h1>User Internal</h1>
        <div class="muted">Akun Owner, Admin, dan staff yang login ke backoffice. Akun customer dikelola terpisah.</div>
    </div>
    <a class="btn btn-primary" href="<?= site_url('backoffice/users/baru') ?>">+ Tambah user</a>
</div>

<?php if ($newPass): ?>
<div class="alert alert-success" style="border-style:dashed">
    <strong>Password sementara untuk <?= esc($newPassUser) ?>:</strong>
    <code style="font-size:1.05rem;margin-left:8px;user-select:all"><?= esc($newPass) ?></code>
    <div class="muted" style="margin-top:6px">Ditampilkan sekali ini saja dan tidak disimpan di log. Minta yang bersangkutan menggantinya setelah login.</div>
</div>
<?php endif; ?>

<form method="get" action="<?= site_url('backoffice/users') ?>" class="filters">
    <div class="f-wide">
        <label for="q">Cari</label>
        <input type="text" id="q" name="q" value="<?= esc($f['q']) ?>" placeholder="Nama, username, email">
    </div>
    <div>
        <label for="role">Role</label>
        <select id="role" name="role">
            <option value="">Semua</option>
            <?php foreach ($roles as $r): ?>
            <option value="<?= (int) $r['id'] ?>" <?= $f['role'] === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($branches): ?>
    <div>
        <label for="branch">Cabang</label>
        <select id="branch" name="branch">
            <option value="">Semua</option>
            <?php foreach ($branches as $b): ?>
            <option value="<?= (int) $b['id'] ?>" <?= $f['branch'] === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php endif; ?>
    <div>
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Semua</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?= esc($s) ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= esc($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="f-actions">
        <button type="submit" class="btn btn-primary">Cari</button>
        <a class="btn btn-ghost" href="<?= site_url('backoffice/users') ?>">Reset</a>
    </div>
</form>

<div class="panel">
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Tidak ada user yang cocok.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>User</th><th>Role</th><th>Cabang</th><th>Status</th><th>Login terakhir</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td>
                <strong><?= esc($r['name']) ?></strong> <?= $r['is_me'] ? '<span class="badge badge-info">Anda</span>' : '' ?>
                <div class="muted"><?= esc($r['username']) ?><?= $r['email'] ? ' · ' . esc($r['email']) : '' ?></div>
            </td>
            <td><?= esc($r['role_name']) ?></td>
            <td><?= esc($r['branch_name'] ?: 'Semua cabang') ?></td>
            <td><?= org_badge($r['status']) ?></td>
            <td><?= esc(org_dt($r['last_login_at'])) ?></td>
            <td>
                <div class="row-actions">
                    <?php if ($r['can_edit']): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/users/ubah/' . $r['enc']) ?>">Ubah</a>
                    <?php if (!$r['is_me']): ?>
                    <form method="post" action="<?= site_url('backoffice/users/status/' . $r['enc']) ?>" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= $r['status'] === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE' ?>">
                        <button type="submit" class="btn btn-ghost btn-sm <?= $r['status'] === 'ACTIVE' ? 'btn-danger' : '' ?>"
                                onclick="return confirm('Ubah status user ini?')"><?= $r['status'] === 'ACTIVE' ? 'Tangguhkan' : 'Aktifkan' ?></button>
                    </form>
                    <form method="post" action="<?= site_url('backoffice/users/reset-password/' . $r['enc']) ?>" class="inline"
                          onsubmit="return confirm('Reset password user ini? Password lama langsung tidak berlaku.')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm">Reset password</button>
                    </form>
                    <?php endif; ?>
                    <?php if (admin_can('audit.view')): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/activity-logs?user=' . (int) $r['id']) ?>">Aktivitas</a>
                    <?php endif; ?>
                    <?php else: ?>
                    <span class="muted">Hanya Owner</span>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> user</span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
