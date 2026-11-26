<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); $o = static fn ($k, $d = '') => old($k, $b[$k] ?? $d); $sel = (string) $o('target'); ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/blackouts') ?>">‹ Kembali</a>
</div>

<?php if ($conflicts): ?>
<div class="panel" style="margin-bottom:22px;border-color:#FDE68A;background:#FFFBEB">
    <h2 class="panel-title">Booking yang bertabrakan (<?= count($conflicts) ?>)</h2>
    <div class="table-wrap"><table>
        <thead><tr><th>Invoice</th><th>Customer</th><th>Resource</th><th>Periode</th></tr></thead>
        <tbody>
        <?php foreach ($conflicts as $c): ?>
        <tr><td><?= esc($c['invoice_no']) ?></td><td><?= esc($c['customer_name_snapshot']) ?></td><td><?= esc($c['resource_code']) ?></td><td><?= esc(org_dt($c['start_at'])) ?> – <?= esc(org_dt($c['end_at'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="note">Blackout tidak membatalkan atau memindahkan booking di atas. Hubungi customer / reschedule secara manual.</p>
</div>
<?php endif; ?>

<div class="panel">
    <form method="post" action="<?= site_url('backoffice/blackouts/simpan') ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="full">
                <label for="target">Target blokir</label>
                <select id="target" name="target" required>
                    <option value="">Pilih target</option>
                    <optgroup label="Resource"><?php foreach ($resources as $r): ?><option value="resource:<?= (int) $r['id'] ?>" <?= $sel === 'resource:' . $r['id'] ? 'selected' : '' ?>><?= esc($r['resource_code']) ?> — <?= esc($r['resource_name']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Item (semua resource item)"><?php foreach ($items as $i): ?><option value="item:<?= (int) $i['id'] ?>" <?= $sel === 'item:' . $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Cabang (semua resource cabang)"><?php foreach ($branches as $br): if ($lockBranch && (int) $br['id'] !== (int) org_branch_id()) continue; ?><option value="branch:<?= (int) $br['id'] ?>" <?= $sel === 'branch:' . $br['id'] ? 'selected' : '' ?>><?= esc($br['branch_name']) ?></option><?php endforeach; ?></optgroup>
                </select>
            </div>
            <div>
                <label for="branch_id">Batasi ke cabang (untuk target item)</label>
                <?php if ($lockBranch): ?><input type="text" value="Cabang Anda" disabled>
                <?php else: ?>
                <select id="branch_id" name="branch_id">
                    <option value="0">Semua cabang</option>
                    <?php foreach ($branches as $br): ?><option value="<?= (int) $br['id'] ?>" <?= (int) $o('branch_id') === (int) $br['id'] ? 'selected' : '' ?>><?= esc($br['branch_name']) ?></option><?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>
            <div>
                <label for="block_type">Jenis blokir</label>
                <select id="block_type" name="block_type">
                    <option value="FULL" <?= $o('block_type', 'FULL') === 'FULL' ? 'selected' : '' ?>>FULL — tidak bisa dibooking sama sekali</option>
                    <option value="CAPACITY" <?= $o('block_type') === 'CAPACITY' ? 'selected' : '' ?>>CAPACITY — kurangi kapasitas</option>
                </select>
            </div>
            <div><label for="start_at">Mulai</label><input type="datetime-local" id="start_at" name="start_at" required value="<?= esc(cat_dt_input(str_replace('T', ' ', (string) $o('start_at')) ?: null) ?: $o('start_at')) ?>"></div>
            <div><label for="end_at">Selesai</label><input type="datetime-local" id="end_at" name="end_at" required value="<?= esc(cat_dt_input(str_replace('T', ' ', (string) $o('end_at')) ?: null) ?: $o('end_at')) ?>"></div>
            <div><label for="capacity_reduction">Pengurangan kapasitas</label><input type="number" id="capacity_reduction" name="capacity_reduction" step="0.01" min="0" value="<?= esc($o('capacity_reduction')) ?>"><div class="hint">Hanya untuk jenis CAPACITY.</div></div>
            <div class="full"><label for="reason">Alasan</label><input type="text" id="reason" name="reason" required maxlength="255" value="<?= esc($o('reason')) ?>" placeholder="Libur nasional / perawatan / acara internal"></div>
            <?php if ($conflicts): ?>
            <div class="full">
                <label style="display:flex;align-items:center;gap:10px;text-transform:none;letter-spacing:0;font-size:.9rem;color:var(--warn-fg)">
                    <input type="checkbox" name="confirm_conflicts" value="1" style="width:auto;height:auto">
                    Saya mengerti ada booking yang bertabrakan dan tetap ingin memblokir periode ini.
                </label>
            </div>
            <?php endif; ?>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Simpan blackout</button><a class="btn btn-ghost" href="<?= site_url('backoffice/blackouts') ?>">Batal</a></div>
    </form>
</div>

<?= $this->endSection() ?>
