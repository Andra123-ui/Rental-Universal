<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper(['org', 'cat']); $o = static fn ($k) => old($k, $rule[$k] ?? ''); ?>

<div class="page-head">
    <h1><?= esc($title) ?></h1>
    <a class="btn btn-ghost" href="<?= site_url('backoffice/pricing-rules') ?>">‹ Kembali</a>
</div>

<form method="post" action="<?= esc($action) ?>">
    <?= csrf_field() ?>
    <div class="panel" style="margin-bottom:22px">
        <h2 class="panel-title">Aturan</h2>
        <div class="form-grid">
            <div>
                <label for="catalog_item_id">Item</label>
                <select id="catalog_item_id" name="catalog_item_id" required>
                    <option value="">Pilih item</option>
                    <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>" <?= (int) $o('catalog_item_id') === (int) $i['id'] ? 'selected' : '' ?>><?= esc($i['name']) ?> — <?= cat_rp($i['base_price']) ?>/<?= esc($i['pricing_unit']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="branch_id">Cabang</label>
                <select id="branch_id" name="branch_id">
                    <option value="0">Semua cabang</option>
                    <?php foreach ($branches as $b): ?><option value="<?= (int) $b['id'] ?>" <?= (int) $o('branch_id') === (int) $b['id'] ? 'selected' : '' ?>><?= esc($b['branch_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="full">
                <label for="name">Nama aturan</label>
                <input type="text" id="name" name="name" required maxlength="120" value="<?= esc($o('name')) ?>" placeholder="Weekend +20%">
            </div>
            <div>
                <label for="rule_type">Tipe</label>
                <select id="rule_type" name="rule_type"><?php foreach ($ruleTypes as $k => $v): ?><option value="<?= $k ?>" <?= $o('rule_type') === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?></select>
            </div>
            <div>
                <label for="value_type">Cara hitung</label>
                <select id="value_type" name="value_type"><?php foreach ($valueTypes as $k => $v): ?><option value="<?= $k ?>" <?= $o('value_type') === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach; ?></select>
                <div class="hint">Override → Harga satuan. Surcharge/Diskon → Persen atau Nominal tetap (per satuan).</div>
            </div>
            <div>
                <label for="price_value">Nilai</label>
                <input type="number" id="price_value" name="price_value" step="0.01" min="0" required value="<?= esc($o('price_value')) ?>">
            </div>
            <div>
                <label for="priority">Prioritas</label>
                <input type="number" id="priority" name="priority" min="-1000" max="1000" value="<?= esc($o('priority') === '' ? 1 : $o('priority')) ?>">
                <div class="hint">Angka lebih besar dievaluasi lebih dulu. Beri nilai berbeda untuk aturan yang beririsan.</div>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:22px">
        <h2 class="panel-title">Kapan berlaku (kosongkan = selalu)</h2>
        <div class="form-grid">
            <div>
                <label for="day_of_week">Hari</label>
                <select id="day_of_week" name="day_of_week">
                    <option value="">Setiap hari</option>
                    <?php foreach (cat_days() as $n => $lbl): ?><option value="<?= $n ?>" <?= (string) $o('day_of_week') === (string) $n ? 'selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?>
                </select>
            </div>
            <div></div>
            <div><label for="start_date">Mulai tanggal</label><input type="date" id="start_date" name="start_date" value="<?= esc($o('start_date')) ?>"></div>
            <div><label for="end_date">Sampai tanggal</label><input type="date" id="end_date" name="end_date" value="<?= esc($o('end_date')) ?>"></div>
            <div><label for="start_time">Jam mulai</label><input type="time" id="start_time" name="start_time" value="<?= esc(substr((string) $o('start_time'), 0, 5)) ?>"></div>
            <div><label for="end_time">Jam selesai</label><input type="time" id="end_time" name="end_time" value="<?= esc(substr((string) $o('end_time'), 0, 5)) ?>"></div>
            <div><label for="min_duration">Durasi minimum</label><input type="number" id="min_duration" name="min_duration" step="0.01" min="0" value="<?= esc($o('min_duration')) ?>"></div>
            <div><label for="max_duration">Durasi maksimum</label><input type="number" id="max_duration" name="max_duration" step="0.01" min="0" value="<?= esc($o('max_duration')) ?>"></div>
            <div><label for="min_qty">Qty minimum</label><input type="number" id="min_qty" name="min_qty" step="0.01" min="0" value="<?= esc($o('min_qty')) ?>"></div>
            <div><label for="max_qty">Qty maksimum</label><input type="number" id="max_qty" name="max_qty" step="0.01" min="0" value="<?= esc($o('max_qty')) ?>"></div>
            <div class="full">
                <label style="display:flex;align-items:center;gap:10px;text-transform:none;letter-spacing:0;font-size:.9rem">
                    <input type="checkbox" name="is_active" value="1" style="width:auto;height:auto" <?= (int) $o('is_active') === 1 ? 'checked' : '' ?>> Aturan aktif
                </label>
            </div>
        </div>
        <div class="actions"><button type="submit" class="btn btn-primary">Simpan</button><a class="btn btn-ghost" href="<?= site_url('backoffice/pricing-rules') ?>">Batal</a></div>
    </div>
</form>

<?= $this->endSection() ?>
