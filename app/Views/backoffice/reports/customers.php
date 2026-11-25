<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<?= $this->include('backoffice/reports/_top') ?>

<div class="stats-bar">
    <div class="stat highlight">
        <div class="stat-label">Customer baru</div>
        <div class="stat-value"><?= rpt_num($k['new']) ?></div>
        <div class="stat-sub">terdaftar pada periode</div>
    </div>
    <div class="stat">
        <div class="stat-label">Customer aktif</div>
        <div class="stat-value"><?= rpt_num($k['active']) ?></div>
        <div class="stat-sub">punya booking pada periode</div>
    </div>
    <div class="stat">
        <div class="stat-label">Repeat</div>
        <div class="stat-value"><?= rpt_num($k['repeat']) ?></div>
        <div class="stat-sub">minimal 2 booking pada periode</div>
    </div>
    <div class="stat">
        <div class="stat-label">Belum punya akun</div>
        <div class="stat-value"><?= rpt_num($k['unclaimed']) ?></div>
        <div class="stat-sub">customer tanpa login OTP</div>
    </div>
</div>

<div class="stats-bar">
    <div class="stat">
        <div class="stat-label">Akun customer</div>
        <div class="stat-value"><?= rpt_num($k['acc_total']) ?></div>
        <div class="stat-sub"><?= (int) $k['acc_active'] ?> aktif</div>
    </div>
    <div class="stat">
        <div class="stat-label">Nomor terverifikasi</div>
        <div class="stat-value"><?= rpt_num($k['verified']) ?></div>
        <div class="stat-sub">phone_verified_at terisi</div>
    </div>
    <div class="stat">
        <div class="stat-label">Login 30 hari</div>
        <div class="stat-value"><?= rpt_num($k['login30']) ?></div>
        <div class="stat-sub">akun login baru-baru ini</div>
    </div>
    <div class="stat">
        <div class="stat-label">Suspended</div>
        <div class="stat-value"><?= rpt_num($k['suspended']) ?></div>
        <div class="stat-sub">akun dibekukan</div>
    </div>
</div>

<div class="panel" style="margin-bottom:22px">
    <h2 class="panel-title">Customer teratas (nilai sewa)</h2>
    <?php if (!$top): ?>
    <div class="empty-state"><p>Belum ada transaksi pada periode ini.</p></div>
    <?php else:
        $max = max(array_map(static fn ($r) => (float) $r['value'], $top)) ?: 1;
        foreach ($top as $r): ?>
    <div class="bar-row">
        <div class="bar-name">
            <?php if ($r['url']): ?><a class="inv" href="<?= esc($r['url']) ?>"><?= esc($r['name']) ?></a><?php else: ?><?= esc($r['name']) ?><?php endif; ?>
        </div>
        <div class="bar-track"><span style="width:<?= round($r['value'] / $max * 100) ?>%"></span></div>
        <div class="bar-val" style="min-width:150px"><?= (int) $r['bookings'] ?> booking · <?= rpt_rp($r['value']) ?></div>
    </div>
    <?php endforeach; endif; ?>
</div>

<div class="panel">
    <h2 class="panel-title">Rincian customer (<?= rpt_num($count) ?>)</h2>
    <?php if (!$rows): ?>
    <div class="empty-state"><p>Tidak ada customer yang cocok dengan filter.</p></div>
    <?php else: ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <th>Customer</th><th>Telepon</th><th>Akun</th><th class="num-r">Booking</th><th class="num-r">Nilai sewa</th><th>Booking terakhir</th><th>Login terakhir</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td>
                <?php if ($r['url']): ?><a class="inv" href="<?= esc($r['url']) ?>"><?= esc($r['name']) ?></a><?php else: ?><?= esc($r['name']) ?><?php endif; ?>
            </td>
            <td><?= esc(rpt_mask_phone($r['phone'])) ?></td>
            <td>
                <?php if ($r['acc_status']): ?>
                    <?= rpt_badge($r['acc_status']) ?>
                    <?php if ($r['phone_verified_at']): ?><span class="muted">terverifikasi</span><?php endif; ?>
                <?php else: ?>
                    <span class="badge badge-off">TANPA AKUN</span>
                <?php endif; ?>
            </td>
            <td class="num-r"><?= (int) $r['bookings'] ?></td>
            <td class="num-r"><?= rpt_rp($r['value']) ?></td>
            <td><?= esc(rpt_dt($r['last_booking'], false)) ?></td>
            <td><?= esc(rpt_dt($r['last_login_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹ Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<p class="note">
    Nomor telepon disamarkan dan export tidak memuat data identitas. Aktivitas login bukan satu-satunya ukuran nilai customer;
    nilai dihitung dari booking yang tidak batal/expired pada periode.
</p>

<?= $this->endSection() ?>
