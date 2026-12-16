<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div><h1>OPS-05 · Maintenance Resource</h1><div class="muted"><?= number_format((int) $total) ?> jadwal · maintenance terjadwal memblokir ketersediaan resource pada rentang waktu</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/resources'), 'attr') ?>">Daftar resource</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari resource / pekerjaan / vendor</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Kode resource, nama item, deskripsi"></div>
    <div><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></div>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<?php if ($canManage): ?>
<details class="form-box" style="margin-bottom:18px">
    <summary>+ Jadwalkan maintenance</summary>
    <?php if (!$resourceOptions): ?><p class="muted">Tidak ada resource yang bisa dijadwalkan.</p><?php else: ?>
    <form method="post" id="maintenance-form" action="">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="full"><label for="resource_id">Resource / item</label><select id="resource_id" required><option value="">Pilih resource</option><?php foreach ($resourceOptions as $resource): ?><option value="<?= esc($resource['enc'], 'attr') ?>"><?= esc($resource['resource_name'] . ' · ' . $resource['resource_code'] . ' · ' . $resource['item_name']) ?></option><?php endforeach; ?></select></div>
            <div><label for="maintenance_type">Jenis</label><select id="maintenance_type" name="maintenance_type" required><?php foreach ($maintenanceTypes as $value => $label): ?><option value="<?= esc($value, 'attr') ?>"><?= esc($label) ?></option><?php endforeach; ?></select></div>
            <div><label for="vendor">Vendor / teknisi</label><input id="vendor" type="text" name="vendor" maxlength="150"></div>
            <div><label for="start_at">Mulai</label><input id="start_at" type="datetime-local" name="start_at" required></div>
            <div><label for="end_at">Selesai (opsional)</label><input id="end_at" type="datetime-local" name="end_at"></div>
            <div><label for="cost">Estimasi biaya (Rp)</label><input id="cost" type="number" name="cost" min="0" step="1" value="0"></div>
            <div><label for="meter_value">Meter saat servis</label><input id="meter_value" type="number" name="meter_value" min="0" step="0.01"></div>
            <div class="full"><label for="description">Instruksi / pekerjaan</label><textarea id="description" name="description" maxlength="2000" rows="3" required></textarea></div>
            <div class="full"><button type="submit" class="btn btn-primary">Jadwalkan</button><span class="hint">Sistem menolak jadwal yang bentrok dengan booking resource.</span></div>
        </div>
    </form>
    <?php endif; ?>
</details>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Jadwal dan status pekerjaan</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada maintenance yang cocok dengan filter.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Resource / item</th><th>Jenis / pekerjaan</th><th>Jadwal</th><th>Vendor</th><th>Meter</th><th>Biaya</th><th>Status / dampak</th><th>Aksi</th></tr></thead>
        <tbody><?php foreach ($rows as $row): ?>
            <tr>
                <td><a class="inv" href="<?= esc($row['resource_url'], 'attr') ?>"><?= esc($row['resource_name'] . ' · ' . $row['resource_code']) ?></a><div class="muted"><?= esc($row['item_name']) ?> · <?= esc($row['branch_name'] ?: '—') ?></div></td>
                <td><?= esc($row['maintenance_type']) ?><div class="muted"><?= esc($row['description']) ?></div></td>
                <td><?= esc($row['start_at']) ?><div class="muted">s/d <?= esc($row['end_at'] ?: 'belum ditentukan') ?></div></td>
                <td><?= esc($row['vendor'] ?: '—') ?></td>
                <td><?= esc($row['meter_value'] !== null ? (string) $row['meter_value'] : '—') ?></td>
                <td>Rp <?= number_format((float) $row['cost'], 0, ',', '.') ?></td>
                <td><?= esc($row['status']) ?><div class="muted"><?= in_array($row['status'], ['SCHEDULED', 'IN_PROGRESS'], true) ? 'Availability resource terdampak' : 'Tidak memblokir jadwal aktif' ?></div></td>
                <td><div class="row-actions">
                    <a class="btn btn-ghost btn-sm" href="<?= esc($row['resource_url'], 'attr') ?>">Resource</a>
                    <?php if ($canManage && in_array($row['status'], ['SCHEDULED', 'IN_PROGRESS'], true)): ?>
                        <?php if ($row['status'] === 'SCHEDULED'): ?>
                        <form method="post" action="<?= esc($row['status_url'], 'attr') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="IN_PROGRESS"><button class="btn btn-primary btn-sm" type="submit">Mulai</button></form>
                        <?php else: ?>
                        <details class="form-box"><summary>Selesaikan</summary><form method="post" action="<?= esc($row['status_url'], 'attr') ?>" onsubmit="return confirm('Tandai maintenance selesai?')">
                            <?= csrf_field() ?><input type="hidden" name="status" value="DONE">
                            <label>Biaya akhir</label><input type="number" name="cost" min="0" step="1" value="<?= esc((string) (int) $row['cost'], 'attr') ?>" data-rupiah>
                            <label>Meter akhir</label><input type="number" name="meter_value" min="0" step="0.01" value="<?= esc((string) ($row['meter_value'] ?? ''), 'attr') ?>">
                            <button class="btn btn-primary btn-sm" type="submit">Selesaikan</button>
                        </form></details>
                        <?php endif; ?>
                        <form method="post" action="<?= esc($row['status_url'], 'attr') ?>" onsubmit="return confirm('Batalkan jadwal maintenance?')"><?= csrf_field() ?><input type="hidden" name="status" value="CANCELLED"><button class="btn btn-ghost btn-sm btn-danger" type="submit">Batalkan</button></form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> maintenance</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>
<script>
(() => {
    const form = document.getElementById('maintenance-form');
    if (!form) return;
    const resource = document.getElementById('resource_id');
    const base = <?= json_encode($maintenanceUrlBase, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    form.addEventListener('submit', event => {
        if (!resource.value) {
            event.preventDefault();
            resource.focus();
            return;
        }
        form.action = base.replace('__RESOURCE__', encodeURIComponent(resource.value));
    });
})();
</script>
<?= $this->endSection() ?>
