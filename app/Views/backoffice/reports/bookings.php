<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php helper('report'); ?>

<?= $this->include('backoffice/reports/_top') ?>

<?php $deadPct = $total > 0 ? round($dead / $total * 100, 1) : 0; ?>

<div class="stats-bar">
    <div class="stat">
        <div class="stat-label">Total booking</div>
        <div class="stat-value"><?= rpt_num($total) ?></div>
        <div class="stat-sub">sesuai filter</div>
    </div>
    <div class="stat">
        <div class="stat-label">Berjalan / selesai</div>
        <div class="stat-value">
            <?= rpt_num($byStatus['CONFIRMED']['n'] + $byStatus['ONGOING']['n'] + $byStatus['COMPLETED']['n']) ?></div>
        <div class="stat-sub"><?= (int) $byStatus['CONFIRMED']['n'] ?> confirmed ·
            <?= (int) $byStatus['ONGOING']['n'] ?> berjalan · <?= (int) $byStatus['COMPLETED']['n'] ?> selesai</div>
    </div>
    <div class="stat">
        <div class="stat-label">Batal / expired</div>
        <div class="stat-value"><?= rpt_num($dead) ?><small><?= $deadPct ?>%</small></div>
        <div class="stat-sub"><?= (int) $byStatus['CANCELLED']['n'] ?> batal · <?= (int) $byStatus['EXPIRED']['n'] ?>
            expired</div>
    </div>
    <div class="stat highlight">
        <div class="stat-label">Nilai sewa</div>
        <div class="stat-value" style="font-size:1.6rem"><?= rpt_rp($value) ?></div>
        <div class="stat-sub">di luar deposit</div>
    </div>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <div class="panel">
        <h2 class="panel-title">Per status</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th class="num-r">Booking</th>
                        <th class="num-r">Nilai sewa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byStatus as $st => $r): ?>
                    <tr>
                        <td><?= rpt_badge($st) ?></td>
                        <td class="num-r"><?= (int) $r['n'] ?></td>
                        <td class="num-r"><?= rpt_rp($r['v']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <h2 class="panel-title">Per sumber</h2>
        <?php if (!$bySource): ?>
        <div class="empty-state">
            <p>Tidak ada data.</p>
        </div>
        <?php else:
            $max = max(array_map(static fn ($r) => (int) $r['n'], $bySource)) ?: 1;
            foreach ($bySource as $r): ?>
        <div class="bar-row">
            <div class="bar-name"><?= esc($r['name']) ?></div>
            <div class="bar-track"><span style="width:<?= round($r['n'] / $max * 100) ?>%"></span></div>
            <div class="bar-val"><?= (int) $r['n'] ?> · <?= rpt_rp($r['v']) ?></div>
        </div>
        <?php endforeach; endif; ?>
    </div>
</div>

<div class="grid-2" style="margin-bottom:22px">
    <div class="panel">
        <h2 class="panel-title">Per item</h2>
        <?php if (!$byItem): ?>
        <div class="empty-state">
            <p>Tidak ada data.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th class="num-r">Booking</th>
                        <th class="num-r">Qty</th>
                        <th class="num-r">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byItem as $r): ?>
                    <tr>
                        <td><?= esc($r['name']) ?></td>
                        <td class="num-r"><?= (int) $r['n'] ?></td>
                        <td class="num-r"><?= rpt_num($r['qty'], 0) ?></td>
                        <td class="num-r"><?= rpt_rp($r['v']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">Per kategori</h2>
        <?php if (!$byCategory): ?>
        <div class="empty-state">
            <p>Tidak ada data.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="num-r">Booking</th>
                        <th class="num-r">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($byCategory as $r): ?>
                    <tr>
                        <td><?= esc($r['name']) ?></td>
                        <td class="num-r"><?= (int) $r['n'] ?></td>
                        <td class="num-r"><?= rpt_rp($r['v']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <h2 class="panel-title">Rincian booking (<?= rpt_num($count) ?>)</h2>
    <?php if (!$rows): ?>
    <div class="empty-state">
        <p>Tidak ada booking yang cocok dengan filter.</p>
    </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Customer</th>
                    <th>Sumber</th>
                    <th>Periode sewa</th>
                    <th>Status</th>
                    <th>Bayar</th>
                    <th class="num-r">Nilai sewa</th>
                    <th>Cabang</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td><a class="inv" href="<?= esc($r['url']) ?>"><?= esc($r['invoice_no']) ?></a>
                        <div class="muted"><?= esc(rpt_dt($r['created_at'])) ?></div>
                    </td>
                    <td><?= esc($r['customer_name_snapshot']) ?></td>
                    <td><?= esc($r['booking_source']) ?></td>
                    <td><?= esc(rpt_dt($r['start_at'], false)) ?> – <?= esc(rpt_dt($r['end_at'], false)) ?></td>
                    <td><?= rpt_badge($r['status']) ?></td>
                    <td><?= rpt_badge($r['payment_status']) ?></td>
                    <td class="num-r"><?= rpt_rp($r['rental_total']) ?></td>
                    <td><?= esc($r['branch_name'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="pager">
        <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
        <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page - 1)) ?>">‹
            Sebelumnya</a><?php endif; ?>
        <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= esc($pageUrl($page + 1)) ?>">Berikutnya
            ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<p class="note">Booking dihitung per tanggal dibuat. Pembatalan tetap dihitung di jumlah booking dan tingkat batal,
    tetapi tidak masuk nilai sewa. Zona waktu mengikuti server.</p>

<?= $this->endSection() ?>