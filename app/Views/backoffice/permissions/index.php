<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<style>
    .matrix th, .matrix td { text-align: center; white-space: nowrap; }
    .matrix th:first-child, .matrix td:first-child { text-align: left; white-space: normal; min-width: 230px; }
    .matrix .mod td { background: #F8FAFC; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 700; color: var(--muted); text-align: left; }
    .matrix input[type=checkbox] { width: 18px; height: 18px; accent-color: var(--accent); cursor: pointer; }
    .matrix input[disabled] { cursor: not-allowed; opacity: .55; }
    .matrix .crit { color: var(--warn-fg); font-size: .7rem; font-weight: 600; margin-left: 6px; }
    .matrix-wrap { max-height: 70vh; overflow: auto; }
</style>

<div class="page-head">
    <div>
        <h1>Permission Matrix</h1>
        <div class="muted">Centang untuk mengizinkan. Perubahan berlaku pada request berikutnya user yang memakai role tersebut.</div>
    </div>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/roles') ?>">Kelola role</a>
</div>

<div class="alert" style="background:var(--info-bg);color:var(--info-fg);border-color:#BFDBFE">
    Role <strong>Owner</strong> selalu memiliki akses penuh. Permission bertanda <span class="crit" style="margin:0">kritis</span> hanya dapat diubah oleh Owner.
    <?php if (!$isOwner): ?>Anda juga tidak dapat mengubah role Anda sendiri atau memberi permission yang tidak Anda miliki.<?php endif; ?>
</div>

<form method="post" action="<?= site_url('backoffice/permissions/simpan') ?>" id="matrixForm">
    <?= csrf_field() ?>
    <div class="panel">
        <div class="table-wrap matrix-wrap">
        <table class="matrix">
            <thead>
                <tr>
                    <th>Permission</th>
                    <?php foreach ($roles as $r): ?>
                    <th>
                        <?= esc($r['name']) ?>
                        <div class="muted" style="font-weight:400;text-transform:none;letter-spacing:0"><?= (int) $r['user_n'] ?> user</div>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($groups as $module => $items): ?>
                <tr class="mod"><td colspan="<?= count($roles) + 1 ?>"><?= esc($module) ?></td></tr>
                <?php foreach ($items as $p): ?>
                <tr>
                    <td>
                        <code><?= esc($p['code']) ?></code><?php if ($p['critical']): ?><span class="crit">kritis</span><?php endif; ?>
                        <div class="muted"><?= esc($p['description'] ?: '') ?></div>
                    </td>
                    <?php foreach ($roles as $r):
                        $rid = (int) $r['id']; $pid = (int) $p['id'];
                        $isOwnerRole = $r['slug'] === 'owner';
                        $on  = $isOwnerRole || !empty($granted[$rid][$pid]);
                        $can = !empty($cell[$rid][$pid]);
                    ?>
                    <td>
                        <input type="checkbox" name="perm[<?= $rid ?>][]" value="<?= $pid ?>"
                               <?= $on ? 'checked' : '' ?> <?= $can ? '' : 'disabled' ?>
                               title="<?= $isOwnerRole ? 'Owner selalu penuh' : ($can ? '' : 'Tidak dapat Anda ubah') ?>">
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-primary" onclick="return confirm('Simpan perubahan permission? Pengguna terdampak langsung terpengaruh.')">Simpan perubahan</button>
            <a class="btn btn-ghost" href="<?= site_url('backoffice/permissions') ?>">Batalkan</a>
        </div>
    </div>
</form>

<?= $this->endSection() ?>
