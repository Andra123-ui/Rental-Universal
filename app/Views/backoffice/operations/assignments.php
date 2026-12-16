<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>

<div class="page-head">
    <div><h1>OPS-01 · Penugasan &amp; Jadwal</h1><div class="muted"><?= number_format((int) $total) ?> penugasan · bentrok jadwal dicek saat penugasan disimpan</div></div>
    <div class="quick"><a class="btn btn-ghost" href="<?= esc(site_url('backoffice/calendar'), 'attr') ?>">Lihat kalender</a></div>
</div>

<form method="get" action="<?= esc($filterUrl, 'attr') ?>" class="filters">
    <div class="f-wide"><label for="q">Cari booking / petugas</label><input id="q" name="q" type="search" value="<?= esc($filters['q']) ?>" placeholder="Invoice, customer, assignee"></div>
    <div><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option><?php foreach ($statuses as $status): ?><option value="<?= esc($status, 'attr') ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option><?php endforeach; ?></select></div>
    <div><label for="from">Dari tanggal</label><input id="from" name="from" type="date" value="<?= esc($filters['from'], 'attr') ?>"></div>
    <div><label for="to">Sampai tanggal</label><input id="to" name="to" type="date" value="<?= esc($filters['to'], 'attr') ?>"></div>
    <div class="f-actions"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= esc($filterUrl, 'attr') ?>">Reset</a></div>
</form>

<?php if ($canManage): ?>
<details class="form-box" style="margin-bottom:18px">
    <summary>+ Buat penugasan baru</summary>
    <?php if (!$bookingOptions): ?><p class="muted">Tidak ada booking aktif untuk ditugaskan.</p><?php else: ?>
    <form method="post" id="assignment-form" action="">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="full"><label for="booking_id">Booking</label><select id="booking_id" required><option value="">Pilih booking</option><?php foreach ($bookingOptions as $booking): ?><option value="<?= esc($booking['enc'], 'attr') ?>" data-start="<?= esc(str_replace(' ', 'T', substr((string) $booking['start_at'], 0, 16)), 'attr') ?>" data-end="<?= esc(str_replace(' ', 'T', substr((string) $booking['end_at'], 0, 16)), 'attr') ?>"><?= esc($booking['invoice_no'] . ' · ' . $booking['customer_name_snapshot'] . ' · ' . $booking['status']) ?></option><?php endforeach; ?></select></div>
            <div><label for="assignment_type">Jenis tugas</label><select id="assignment_type" name="assignment_type" required><?php foreach ($assignmentTypes as $value => $label): ?><option value="<?= esc($value, 'attr') ?>"><?= esc($label) ?></option><?php endforeach; ?></select></div>
            <div class="full"><label for="assignment_item">Item booking</label><select id="assignment_item" name="booking_item_id" required disabled><option value="">Pilih booking terlebih dahulu</option></select></div>
            <div><label for="user_id">Petugas pengguna</label><select id="user_id" name="user_id"><option value="">— pilih pengguna —</option><?php foreach ($userOptions as $user): ?><option value="<?= (int) $user['id'] ?>"><?= esc($user['name']) ?></option><?php endforeach; ?></select></div>
            <div><label for="resource_id">Petugas resource</label><select id="resource_id" name="resource_id"><option value="">— pilih PERSON / STAFF —</option><?php foreach ($resourceOptions as $resource): ?><option value="<?= (int) $resource['id'] ?>"><?= esc($resource['resource_name'] . ' · ' . $resource['resource_code']) ?></option><?php endforeach; ?></select></div>
            <div><label for="start_at">Mulai</label><input id="start_at" type="datetime-local" name="start_at" required></div>
            <div><label for="end_at">Selesai</label><input id="end_at" type="datetime-local" name="end_at" required></div>
            <div class="full"><label for="notes">Instruksi / catatan tugas</label><textarea id="notes" name="notes" maxlength="1000" rows="2"></textarea></div>
            <div class="full"><button type="submit" class="btn btn-primary">Tetapkan petugas</button><span class="hint">Pilih salah satu sumber assignee. Sistem menolak jadwal yang tumpang tindih untuk orang/resource yang sama.</span></div>
        </div>
    </form>
    <?php endif; ?>
</details>
<?php endif; ?>

<div class="panel">
    <h2 class="panel-title">Daftar penugasan</h2>
    <?php if (!$rows): ?><div class="empty-state"><p>Tidak ada penugasan yang cocok dengan filter.</p></div><?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Booking / customer</th><th>Item</th><th>Assignee</th><th>Jenis tugas</th><th>Jadwal</th><th>Instruksi</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($rows as $row): ?>
                <tr>
                    <td><a class="inv" href="<?= esc($row['booking_url'], 'attr') ?>"><?= esc($row['invoice_no']) ?></a><div class="muted"><?= esc($row['customer_name_snapshot']) ?></div></td>
                    <td><?= esc($row['booking_item_name'] ?: 'Item tidak tercatat') ?></td>
                    <td><?= esc($row['assignee_name_snapshot'] ?: 'Belum ditugaskan') ?><div class="muted"><?= $row['user_id'] ? 'Pengguna' : ($row['resource_id'] ? 'Resource person' : 'Menunggu penugasan admin') ?></div></td>
                    <td><?= esc($row['assignment_type']) ?></td>
                    <td><?= esc($row['start_at'] ?: '—') ?><div class="muted">s/d <?= esc($row['end_at'] ?: '—') ?></div></td>
                    <td><?= esc($row['notes'] ?: '—') ?></td>
                    <td><?= esc($row['status']) ?></td>
                    <td><div class="row-actions">
                        <a class="btn btn-ghost btn-sm" href="<?= esc($row['booking_url'], 'attr') ?>">Booking</a>
                        <?php if ($canManage && in_array($row['status'], ['PLANNED', 'IN_PROGRESS'], true)): ?>
                        <details class="form-box"><summary>Reassign</summary>
                            <form method="post" class="reassign-form" action="<?= esc($row['reassign_url'], 'attr') ?>">
                                <?= csrf_field() ?>
                                <label>Pengguna</label><select name="user_id"><option value="">— pilih pengguna —</option><?php foreach ($userOptions as $user): ?><option value="<?= (int) $user['id'] ?>" <?= (int) $row['user_id'] === (int) $user['id'] ? 'selected' : '' ?>><?= esc($user['name']) ?></option><?php endforeach; ?></select>
                                <label>Resource person</label><select name="resource_id"><option value="">— pilih resource —</option><?php foreach ($resourceOptions as $resource): ?><option value="<?= (int) $resource['id'] ?>" <?= (int) $row['resource_id'] === (int) $resource['id'] ? 'selected' : '' ?>><?= esc($resource['resource_name'] . ' · ' . $resource['resource_code']) ?></option><?php endforeach; ?></select>
                                <button class="btn btn-primary btn-sm" type="submit">Simpan assignee</button>
                            </form>
                        </details>
                        <?php if ($row['status'] === 'PLANNED' && (!empty($row['user_id']) || !empty($row['resource_id']))): ?>
                        <form method="post" action="<?= esc($row['status_url'], 'attr') ?>"><?= csrf_field() ?><input type="hidden" name="status" value="IN_PROGRESS"><button class="btn btn-primary btn-sm" type="submit">Mulai</button></form>
                        <?php elseif ($row['status'] === 'PLANNED'): ?>
                        <span class="muted">Tugaskan petugas sebelum mulai</span>
                        <?php else: ?>
                        <form method="post" action="<?= esc($row['status_url'], 'attr') ?>" onsubmit="return confirm('Tandai penugasan selesai?')"><?= csrf_field() ?><input type="hidden" name="status" value="COMPLETED"><button class="btn btn-primary btn-sm" type="submit">Selesai</button></form>
                        <?php endif; ?>
                        <form method="post" action="<?= esc($row['status_url'], 'attr') ?>" onsubmit="return confirm('Batalkan penugasan ini?')"><?= csrf_field() ?><input type="hidden" name="status" value="CANCELLED"><button class="btn btn-ghost btn-sm btn-danger" type="submit">Batalkan</button></form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
    <div class="pager"><span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?> · <?= (int) $total ?> penugasan</span><?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1), 'attr') ?>">‹ Sebelumnya</a><?php endif; ?><?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1), 'attr') ?>">Berikutnya ›</a><?php endif; ?></div>
    <?php endif; ?>
</div>
<script>
(() => {
    const form = document.getElementById('assignment-form');
    const base = <?= json_encode($assignUrlBase, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    if (form) {
        const booking = document.getElementById('booking_id');
        const user = document.getElementById('user_id');
        const resource = document.getElementById('resource_id');
        const item = document.getElementById('assignment_item');
        const start = document.getElementById('start_at');
        const end = document.getElementById('end_at');
        const itemsByBooking = {};
        <?php foreach ($bookingOptions as $booking): ?>
        itemsByBooking[<?= json_encode($booking['enc'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>] = <?= json_encode(array_map(static fn ($entry) => ['enc' => $entry['enc'], 'name' => $entry['item_name_snapshot'], 'start' => str_replace(' ', 'T', substr((string) $entry['start_at'], 0, 16)), 'end' => str_replace(' ', 'T', substr((string) $entry['end_at'], 0, 16))], $booking['items']), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        <?php endforeach; ?>
        booking.addEventListener('change', () => {
            item.innerHTML = '';
            (itemsByBooking[booking.value] || []).forEach(entry => {
                const option = document.createElement('option');
                option.value = entry.enc;
                option.textContent = entry.name;
                option.dataset.start = entry.start;
                option.dataset.end = entry.end;
                item.appendChild(option);
            });
            item.disabled = !booking.value || item.options.length === 0;
            if (item.options.length > 0) {
                item.selectedIndex = 0;
                start.value = item.options[0].dataset.start;
                end.value = item.options[0].dataset.end;
            } else {
                start.value = '';
                end.value = '';
            }
        });
        item.addEventListener('change', () => {
            const option = item.options[item.selectedIndex];
            if (option) {
                start.value = option.dataset.start;
                end.value = option.dataset.end;
            }
        });
        user.addEventListener('change', () => { if (user.value) resource.value = ''; });
        resource.addEventListener('change', () => { if (resource.value) user.value = ''; });
        form.addEventListener('submit', event => {
            if (!booking.value || !item.value || (!user.value && !resource.value) || (user.value && resource.value)) {
                event.preventDefault();
                return;
            }
            form.action = base.replace('__BOOKING__', encodeURIComponent(booking.value));
        });
    }
    document.querySelectorAll('.reassign-form').forEach(reassignForm => {
        const assignedUser = reassignForm.querySelector('[name="user_id"]');
        const assignedResource = reassignForm.querySelector('[name="resource_id"]');
        assignedUser.addEventListener('change', () => { if (assignedUser.value) assignedResource.value = ''; });
        assignedResource.addEventListener('change', () => { if (assignedResource.value) assignedUser.value = ''; });
        reassignForm.addEventListener('submit', event => {
            if ((!assignedUser.value && !assignedResource.value) || (assignedUser.value && assignedResource.value)) {
                event.preventDefault();
            }
        });
    });
})();
</script>
<?= $this->endSection() ?>
