<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('org'); ?>

<div class="page-head">
    <div>
        <h1>Activity Log</h1>
        <div class="muted">Jejak siapa melakukan apa dan kapan. Hanya-baca; OTP, password, dan rahasia tidak pernah dicatat.</div>
    </div>
    <?php if ($canExport): ?><a class="btn btn-ghost" href="<?= esc($exportUrl) ?>">Export CSV (maks 5.000 baris)</a><?php endif; ?>
</div>

<form method="get" action="<?= site_url('backoffice/activity-logs') ?>" class="filters">
    <div class="f-wide">
        <label for="q">Cari</label>
        <input type="text" id="q" name="q" value="<?= esc($f['q']) ?>" placeholder="Deskripsi, event, IP">
    </div>
    <div>
        <label for="user">Pelaku</label>
        <select id="user" name="user">
            <option value="">Semua</option>
            <?php foreach ($users as $u): ?>
            <option value="<?= (int) $u['id'] ?>" <?= $f['user'] === (int) $u['id'] ? 'selected' : '' ?>><?= esc($u['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="module">Modul</label>
        <select id="module" name="module">
            <option value="">Semua</option>
            <?php foreach ($modules as $m): ?>
            <option value="<?= esc($m) ?>" <?= $f['module'] === $m ? 'selected' : '' ?>><?= esc($m) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="event">Event</label>
        <select id="event" name="event">
            <option value="">Semua</option>
            <?php foreach ($events as $e): ?>
            <option value="<?= esc($e) ?>" <?= $f['event'] === $e ? 'selected' : '' ?>><?= esc($e) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="entity">Entitas</label>
        <input type="text" id="entity" name="entity" value="<?= esc($f['entity']) ?>" placeholder="booking">
    </div>
    <div>
        <label for="entity_id">ID entitas</label>
        <input type="number" id="entity_id" name="entity_id" value="<?= $f['entity_id'] ?: '' ?>">
    </div>
    <div>
        <label for="from">Dari</label>
        <input type="date" id="from" name="from" value="<?= esc($f['from']) ?>">
    </div>
    <div>
        <label for="to">Sampai</label>
        <input type="date" id="to" name="to" value="<?= esc($f['to']) ?>">
    </div>
    <div class="f-actions">
        <button type="submit" class="btn btn-primary">Cari</button>
        <a class="btn btn-ghost" href="<?= site_url('backoffice/activity-logs') ?>">Reset</a>
    </div>
</form>

<div class="panel">
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Tidak ada aktivitas yang cocok.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Waktu</th><th>Pelaku</th><th>Aktivitas</th><th>Entitas</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td style="white-space:nowrap"><?= esc(org_dt($r['created_at'])) ?></td>
            <td>
                <?php if ($r['actor_name']): ?><?= esc($r['actor_name']) ?><div class="muted"><?= esc($r['actor_username']) ?></div>
                <?php else: ?><span class="muted"><?= $r['customer_event'] ? 'Customer' : 'Sistem' ?></span><?php endif; ?>
            </td>
            <td style="max-width:420px">
                <span class="badge <?= $r['customer_event'] ? 'badge-info' : 'badge-off' ?>"><?= esc($r['event_type']) ?></span>
                <span class="muted"><?= esc($r['module']) ?> · <?= esc($r['action']) ?></span>
                <div><?= esc($r['description']) ?></div>
                <?php if ($r['meta']): ?>
                <details style="margin-top:4px"><summary class="muted" style="cursor:pointer">Detail</summary>
                    <pre class="notes-box" style="white-space:pre-wrap;font-size:.76rem;margin:6px 0 0"><?= esc($r['meta']) ?></pre>
                </details>
                <?php endif; ?>
            </td>
            <td>
                <?php if ($r['entity_type']): ?>
                    <?php if ($r['link']): ?><a class="inv" href="<?= esc($r['link']) ?>"><?= esc($r['entity_type']) ?> #<?= (int) $r['entity_id'] ?></a>
                    <?php else: ?><?= esc($r['entity_type']) ?><?= $r['entity_id'] ? ' #' . (int) $r['entity_id'] : '' ?><?php endif; ?>
                <?php else: ?>—<?php endif; ?>
            </td>
            <td class="muted"><?= esc($r['ip_address'] ?: '—') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> aktivitas</span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
