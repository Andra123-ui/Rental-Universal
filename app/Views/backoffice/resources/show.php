<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); ?>

<div class="page-head">
    <div>
        <h1><?= esc($r['resource_name']) ?></h1>
        <div class="muted"><code><?= esc($r['resource_code']) ?></code> · <?= esc($item['name'] ?? '—') ?> · <?= esc($branch['branch_name'] ?? 'Tanpa cabang') ?></div>
    </div>
    <div class="quick">
        <a class="btn btn-ghost" href="<?= site_url('backoffice/resources') ?>">‹ Daftar</a>
        <?php if ($canManage): ?><a class="btn btn-ghost" href="<?= site_url('backoffice/resources/ubah/' . $seg) ?>">Ubah</a><?php endif; ?>
        <?php if ($canBlackout): ?><a class="btn btn-primary" href="<?= site_url('backoffice/blackouts/baru?resource=' . (int) $r['id']) ?>">Blokir jadwal</a><?php endif; ?>
    </div>
</div>

<div class="stats-bar" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <div class="stat"><div class="stat-label">Kondisi sekarang</div><div class="stat-value" style="font-size:1.4rem"><?= cat_pill($state[0], $state[1]) ?></div><div class="stat-sub">status kolom: <?= esc($r['status']) ?></div></div>
    <div class="stat"><div class="stat-label">Alokasi mendatang</div><div class="stat-value"><?= count($upcoming) ?></div></div>
    <div class="stat"><div class="stat-label">Total alokasi</div><div class="stat-value"><?= (int) ($stat['total'] ?? 0) ?></div><div class="stat-sub"><?= (int) ($stat['live'] ?? 0) ?> belum dibatalkan</div></div>
    <div class="stat"><div class="stat-label">Kapasitas</div><div class="stat-value"><?= cat_num($r['capacity'] ?? 1) ?></div></div>
</div>

<div class="grid-2" style="margin-bottom:22px;align-items:start">
    <div class="panel">
        <h2 class="panel-title">Identitas</h2>
        <dl class="dl">
            <dt>Tipe</dt><dd><?= esc($r['resource_type']) ?></dd>
            <dt>Identifier</dt><dd><?= esc($r['primary_identifier'] ?: '—') ?><?= $r['secondary_identifier'] ? ' · ' . esc($r['secondary_identifier']) : '' ?></dd>
            <?php if ($isPerson): ?>
            <dt>Kontak</dt><dd><?= esc($r['phone'] ?: '—') ?><?= $r['email'] ? ' · ' . esc($r['email']) : '' ?></dd>
            <?php endif; ?>
            <dt>Dibeli</dt><dd><?= esc(org_dt($r['purchase_date'], false)) ?></dd>
            <dt>Dibuat</dt><dd><?= esc(org_dt($r['created_at'])) ?></dd>
            <dt>Catatan</dt><dd><?= $r['notes'] ? nl2br(esc($r['notes'])) : '—' ?></dd>
        </dl>
        <?php if ($isPerson): ?><p class="note">Personel ini tidak otomatis menjadi user login.</p><?php endif; ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">Blokir aktif ke depan</h2>
        <?php if (!$blackouts): ?><div class="empty-state"><p>Tidak ada blackout aktif.</p></div>
        <?php else: foreach ($blackouts as $b): ?>
        <div class="alert-line" style="display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid var(--line-soft)">
            <span><?= esc(org_dt($b['start_at'])) ?> – <?= esc(org_dt($b['end_at'])) ?><div class="muted"><?= esc($b['reason'] ?: '—') ?></div></span>
            <?= cat_pill($b['block_type'], $b['block_type'] === 'FULL' ? 'danger' : 'warn') ?>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title">Jadwal alokasi mendatang</h2>
    <?php if (!$upcoming): ?><div class="empty-state"><p>Belum ada alokasi mendatang.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Booking</th><th>Customer</th><th>Item</th><th>Periode</th><th>Qty</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($upcoming as $a): ?>
        <tr>
            <td><a class="inv" href="<?= esc($a['url']) ?>"><?= esc($a['invoice_no']) ?></a></td>
            <td><?= esc($a['customer_name_snapshot']) ?></td>
            <td><?= esc($a['item_name_snapshot']) ?></td>
            <td><?= esc(org_dt($a['start_at'])) ?> – <?= esc(org_dt($a['end_at'])) ?></td>
            <td><?= cat_num($a['allocated_qty']) ?></td>
            <td><?= org_badge($a['allocation_status']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title">Maintenance</h2>

    <?php if ($canManage): ?>
    <details class="form-box" style="margin-bottom:16px">
        <summary>+ Jadwalkan maintenance</summary>
        <form method="post" action="<?= site_url('backoffice/resources/' . $seg . '/maintenance') ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div>
                    <label for="mt">Jenis</label>
                    <select id="mt" name="maintenance_type"><?php foreach ($maintTypes as $k => $v): ?><option value="<?= $k ?>" <?= old('maintenance_type') === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?></select>
                </div>
                <div>
                    <label for="mv">Vendor / bengkel</label>
                    <input type="text" id="mv" name="vendor" maxlength="150" value="<?= esc(old('vendor')) ?>">
                </div>
                <div>
                    <label for="ms">Mulai</label>
                    <input type="datetime-local" id="ms" name="start_at" required value="<?= esc(old('start_at')) ?>">
                </div>
                <div>
                    <label for="me">Selesai (opsional)</label>
                    <input type="datetime-local" id="me" name="end_at" value="<?= esc(old('end_at')) ?>">
                    <div class="hint">Kosong = belum ditentukan; resource tertutup sampai maintenance selesai.</div>
                </div>
                <div>
                    <label for="mc">Biaya (Rp)</label>
                    <input type="number" id="mc" name="cost" min="0" step="1" value="<?= esc(old('cost', '0')) ?>" data-rupiah>
                </div>
                <div>
                    <label for="mm">Meter (odometer / jam)</label>
                    <input type="number" id="mm" name="meter_value" step="0.01" value="<?= esc(old('meter_value')) ?>">
                </div>
                <div class="full">
                    <label for="md">Pekerjaan</label>
                    <textarea id="md" name="description" rows="2" required><?= esc(old('description')) ?></textarea>
                </div>
            </div>
            <div class="hint">Ditolak bila bentrok dengan booking aktif; reschedule booking tersebut dulu.</div>
            <div class="actions"><button type="submit" class="btn btn-primary">Jadwalkan</button></div>
        </form>
    </details>
    <?php endif; ?>

    <?php if (!$maint): ?><div class="empty-state"><p>Belum ada riwayat maintenance.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Jenis</th><th>Periode</th><th>Pekerjaan</th><th>Biaya</th><th>Status</th><?php if ($canManage): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($maint as $m): ?>
        <tr>
            <td><?= esc($maintTypes[$m['maintenance_type']] ?? $m['maintenance_type']) ?><div class="muted"><?= esc($m['vendor'] ?: '—') ?></div></td>
            <td><?= esc(org_dt($m['start_at'])) ?> – <?= esc($m['end_at'] ? org_dt($m['end_at']) : 'belum ditentukan') ?></td>
            <td style="max-width:260px"><?= esc($m['description']) ?></td>
            <td><?= cat_rp($m['cost']) ?></td>
            <td><?= cat_pill($m['status'], ['DONE' => 'ok', 'IN_PROGRESS' => 'info', 'SCHEDULED' => 'warn'][$m['status']] ?? 'off') ?></td>
            <?php if ($canManage): ?>
            <td>
                <?php $next = ['SCHEDULED' => ['IN_PROGRESS' => 'Mulai', 'CANCELLED' => 'Batalkan'], 'IN_PROGRESS' => ['DONE' => 'Selesai', 'CANCELLED' => 'Batalkan']][$m['status']] ?? []; ?>
                <div class="row-actions">
                <?php foreach ($next as $st => $label): ?>
                    <form method="post" action="<?= site_url('backoffice/resources/' . $seg . '/maintenance/' . $m['enc'] . '/status') ?>" class="inline">
                        <?= csrf_field() ?><input type="hidden" name="status" value="<?= $st ?>">
                        <button type="submit" class="btn btn-ghost btn-sm <?= $st === 'CANCELLED' ? 'btn-danger' : '' ?>"><?= $label ?></button>
                    </form>
                <?php endforeach; ?>
                </div>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<div class="panel">
    <h2 class="panel-title">Riwayat booking</h2>
    <?php if (!$history): ?><div class="empty-state"><p>Belum ada riwayat.</p></div><?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Booking</th><th>Customer</th><th>Periode</th><th>Status alokasi</th></tr></thead>
        <tbody>
        <?php foreach ($history as $a): ?>
        <tr>
            <td><a class="inv" href="<?= esc($a['url']) ?>"><?= esc($a['invoice_no']) ?></a></td>
            <td><?= esc($a['customer_name_snapshot']) ?></td>
            <td><?= esc(org_dt($a['start_at'])) ?> – <?= esc(org_dt($a['end_at'])) ?></td>
            <td><?= org_badge($a['allocation_status']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
