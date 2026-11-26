<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); $o = static fn ($k, $d = '') => old($k, $rule[$k] ?? $d); $sel = (string) $o('target'); ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/availability-rules') ?>">‹ Kembali</a>
</div>

<div class="panel">
    <form method="post" action="<?= esc($action) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="full">
                <label for="target">Target aturan</label>
                <select id="target" name="target" required>
                    <option value="">Pilih target</option>
                    <optgroup label="Item (berlaku untuk semua resource item)"><?php foreach ($targets['item'] as $i): ?><option value="item:<?= (int) $i['id'] ?>" <?= $sel === 'item:' . $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Resource (menimpa aturan item)"><?php foreach ($targets['resource'] as $r): ?><option value="resource:<?= (int) $r['id'] ?>" <?= $sel === 'resource:' . $r['id'] ? 'selected' : '' ?>><?= esc($r['resource_code']) ?> — <?= esc($r['resource_name']) ?></option><?php endforeach; ?></optgroup>
                    <optgroup label="Cabang saja"><?php foreach ($targets['branch'] as $b): ?><option value="branch:<?= (int) $b['id'] ?>" <?= $sel === 'branch:' . $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?></optgroup>
                </select>
            </div>
            <div>
                <label for="branch_id">Batasi ke cabang (opsional)</label>
                <select id="branch_id" name="branch_id">
                    <option value="0">Semua cabang</option>
                    <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (int) $o('branch_id') === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <?php if ($mode === 'edit'): ?>
                <label for="day_of_week">Hari</label>
                <select id="day_of_week" name="day_of_week">
                    <?php foreach (cat_days() as $n => $lbl): ?><option value="<?= $n ?>" <?= (int) $o('day_of_week') === $n || ((int) $o('day_of_week') === 0 && $n === 7) ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?>
                </select>
                <?php if ((int) ($rule['day_of_week'] ?? 1) === 0): ?><div class="hint">Data lama memakai 0 untuk Minggu; menyimpan akan menjadikannya 7.</div><?php endif; ?>
                <?php else: ?>
                <label>Hari</label>
                <div style="display:flex;gap:12px;flex-wrap:wrap;padding-top:6px">
                    <?php $picked = (array) old('days', $rule['days'] ?? []); foreach (cat_days() as $n => $lbl): ?>
                    <label style="display:flex;align-items:center;gap:6px;text-transform:none;letter-spacing:0;font-size:.88rem;margin:0">
                        <input type="checkbox" name="days[]" value="<?= $n ?>" style="width:auto;height:auto" <?= in_array((string) $n, array_map('strval', $picked), true) ? 'checked' : '' ?>> <?= $lbl ?>
                    </label>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <div><label for="start_time">Jam mulai</label><input type="time" id="start_time" name="start_time" required value="<?= esc($o('start_time', '08:00')) ?>"></div>
            <div><label for="end_time">Jam selesai</label><input type="time" id="end_time" name="end_time" required value="<?= esc($o('end_time', '17:00')) ?>"></div>
            <div><label for="capacity_override">Override kapasitas (opsional)</label><input type="number" id="capacity_override" name="capacity_override" step="0.01" min="0" value="<?= esc($o('capacity_override')) ?>"></div>
            <div><label for="min_notice_minutes">Minimal notice (menit)</label><input type="number" id="min_notice_minutes" name="min_notice_minutes" min="0" value="<?= esc($o('min_notice_minutes')) ?>"><div class="hint">Berapa menit sebelum mulai booking masih diterima.</div></div>
            <div><label for="max_advance_days">Maksimal dipesan di muka (hari)</label><input type="number" id="max_advance_days" name="max_advance_days" min="0" value="<?= esc($o('max_advance_days')) ?>"></div>
            <div>
                <label style="display:flex;align-items:center;gap:10px;text-transform:none;letter-spacing:0;font-size:.9rem;margin-top:26px">
                    <input type="checkbox" name="is_available" value="1" style="width:auto;height:auto" <?= (int) $o('is_available', 1) === 1 ? 'checked' : '' ?>> Tersedia (hilangkan centang untuk menandai tutup)
                </label>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Simpan</button><a class="btn btn-ghost" href="<?= site_url('backoffice/availability-rules') ?>">Batal</a></div>
    </form>
</div>

<?= $this->endSection() ?>
