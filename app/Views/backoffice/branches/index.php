<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<div class="page-head">
    <div>
        <h1>Cabang / Lokasi</h1>
        <div class="muted">Cabang dipakai oleh resource, booking, harga, dan pengaturan. Cabang yang sudah dipakai tidak dihapus, hanya dinonaktifkan.</div>
    </div>
    <?php if ($canManage): ?>
    <a class="btn btn-primary" href="<?= site_url('backoffice/branches/baru') ?>">+ Tambah cabang</a>
    <?php endif; ?>
</div>

<div class="panel">
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Belum ada cabang.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <th>Kode</th><th>Cabang</th><th>Kontak</th><th>Zona waktu</th><th>Pemakaian</th><th>Status</th><?php if ($canManage): ?><th>Aksi</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><strong><?= esc($r['branch_code']) ?></strong></td>
            <td><?= esc($r['branch_name']) ?><div class="muted"><?= esc($r['address'] ?: '—') ?></div></td>
            <td><?= esc($r['phone'] ?: '—') ?></td>
            <td><?= esc($r['timezone'] ?: 'Ikut profil usaha') ?></td>
            <td class="muted"><?= (int) $r['res_n'] ?> resource · <?= (int) $r['book_n'] ?> booking · <?= (int) $r['user_n'] ?> user</td>
            <td><?= (int) $r['is_active'] === 1 ? org_badge('ACTIVE') : org_badge('NONAKTIF') ?></td>
            <?php if ($canManage): ?>
            <td>
                <div class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= site_url('backoffice/branches/ubah/' . $r['enc']) ?>">Ubah</a>
                    <form method="post" action="<?= site_url('backoffice/branches/status/' . $r['enc']) ?>" class="inline"
                          onsubmit="return confirm('<?= (int) $r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?> cabang ini?')">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm <?= (int) $r['is_active'] === 1 ? 'btn-danger' : '' ?>">
                            <?= (int) $r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                        </button>
                    </form>
                </div>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
