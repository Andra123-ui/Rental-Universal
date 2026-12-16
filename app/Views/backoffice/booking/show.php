<?= $this->extend('backoffice/layout') ?>
<?= $this->section('content') ?>
<?php
$rp  = static fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
$dt  = static function ($v) {
    if (!$v) { return '-'; }
    $t = strtotime($v);
    return date('H:i', $t) === '00:00' ? date('d/m/Y', $t) : date('d/m/Y H:i', $t);
};
$itemSchedule = static function (array $item) use ($dt) {
    $start = strtotime((string) $item['start_at']);
    $end = strtotime((string) $item['end_at']);
    if (!$start || !$end) { return '-'; }
    if (in_array(strtoupper((string) ($item['duration_unit'] ?? '')), ['DAY', 'FULL_DAY', 'NIGHT'], true)) {
        if (date('H:i:s', $end) === '00:00:00' && date('Y-m-d', $end) > date('Y-m-d', $start)) { $end--; }
        $startLabel = date('d/m/Y', $start);
        $endLabel = date('d/m/Y', $end);
        return $startLabel . ($endLabel !== $startLabel ? ' - ' . $endLabel : '');
    }
    return $dt($item['start_at']) . ' - ' . $dt($item['end_at']);
};
$map = [
    'CONFIRMED' => 'badge-info', 'ONGOING' => 'badge-info', 'PLANNED' => 'badge-info', 'IN_PROGRESS' => 'badge-info',
    'PAID' => 'badge-ok', 'COMPLETED' => 'badge-ok', 'ACTIVE' => 'badge-ok', 'VERIFIED' => 'badge-ok',
    'GOOD' => 'badge-ok', 'RESERVED' => 'badge-info', 'HELD' => 'badge-warn',
    'PENDING' => 'badge-warn', 'UNPAID' => 'badge-warn', 'PARTIAL' => 'badge-warn', 'REPORTED' => 'badge-warn',
    'REQUIRED' => 'badge-warn', 'MINOR_DAMAGE' => 'badge-warn', 'INVOICED' => 'badge-info', 'WAIVED' => 'badge-off',
    'CANCELLED' => 'badge-danger', 'REFUNDED' => 'badge-danger', 'VOID' => 'badge-danger', 'FAILED' => 'badge-danger',
    'REJECTED' => 'badge-danger', 'SUSPENDED' => 'badge-danger', 'BLOCKED' => 'badge-danger', 'LOCKED' => 'badge-danger',
    'DAMAGED' => 'badge-danger', 'MISSING' => 'badge-danger',
];
$badge = static fn ($s) => $map[$s] ?? 'badge-off';
$nowLocal = date('Y-m-d\TH:i');
$days = max(1, (int) ceil((strtotime($bk['end_at']) - strtotime($bk['start_at'])) / 86400));
$base = site_url('backoffice/bookings/' . $seg);
$closedStatus = in_array($bk['status'], ['CANCELLED', 'EXPIRED'], true);

$activeAssign = 0;
foreach ($assignments as $a) {
    if (in_array($a['status'], ['PLANNED', 'IN_PROGRESS'], true)) { $activeAssign++; }
}
$hasPickup = $hasReturn = false;
foreach ($handovers as $h) {
    $hasPickup = $hasPickup || $h['handover_type'] === 'PICKUP';
    $hasReturn = $hasReturn || $h['handover_type'] === 'RETURN';
}
$activeItems = array_values(array_filter($items, static fn ($i) => $i['status'] !== 'CANCELLED'));
$fulfillmentLabels = [
    'SELF_PICKUP' => 'Ambil sendiri',
    'DELIVERY' => 'Diantar',
    'ONSITE' => 'Jasa onsite',
    'SERVICE' => 'Jasa onsite',
];
?>

<div class="page-head">
    <div>
        <a href="<?= site_url('backoffice/bookings') ?>" class="muted">&larr; Daftar booking</a>
        <h1 style="margin-top:4px;"><?= esc($bk['invoice_no']) ?></h1>
        <p class="page-description">Lihat status booking, ringkasan customer, keuangan, dan tindak lanjut operasional di halaman ini.</p>
        <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;">
            <span class="badge <?= esc($badge($bk['status']), 'attr') ?>"><?= esc($bk['status']) ?></span>
            <?php if ($canFinanceView): ?>
            <span class="badge <?= esc($badge($bk['payment_status']), 'attr') ?>"><?= esc($bk['payment_status']) ?></span>
            <?php endif; ?>
            <span class="badge badge-off"><?= esc($bk['booking_source']) ?></span>
            <?php if ($branch): ?><span class="badge badge-off"><?= esc($branch['branch_name']) ?></span><?php endif; ?>
        </div>
    </div>

    <div class="quick">
        <?php if ($canViewInvoice): ?>
        <a href="<?= esc($invoiceUrl, 'attr') ?>" target="_blank" rel="noopener" class="btn btn-ghost">Cetak invoice</a>
        <?php endif; ?>

        <?php if ($rescheduleUrl): ?>
        <a href="<?= esc($rescheduleUrl, 'attr') ?>" class="btn btn-ghost">Reschedule</a>
        <?php endif; ?>

        <?php if ($can['confirm']): ?>
        <form method="post" action="<?= esc($base . '/confirm', 'attr') ?>" class="inline"
            onsubmit="return confirm('Konfirmasi booking ini?')">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-primary">Confirm</button>
        </form>
        <?php endif; ?>

        <?php if ($can['cancel']): ?>
        <form method="post" action="<?= esc($base . '/cancel', 'attr') ?>" class="inline"
            onsubmit="return askCancel(this, <?= (float) $bk['paid_total'] > 0 ? 'true' : 'false' ?>)">
            <?= csrf_field() ?>
            <input type="hidden" name="reason" value="">
            <input type="hidden" name="allow_paid" value="1">
            <button type="submit" class="btn btn-ghost btn-danger">Cancel booking</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php
// Hitung langkah alur & panduan aksi berikutnya untuk admin
$hasPendingPay = false;
foreach ($payments as $p) {
    if ($p['status'] === 'PENDING') {
        $hasPendingPay = true;
        break;
    }
}
$depPendingAmt = (float) ($depSummary['pending'] ?? 0);
$depStatusVal  = (string) ($depSummary['status'] ?? 'NONE');
$pendingItemPickups = count(array_filter($itemProgress, static fn ($state) => !$state['picked_up']));
$pendingItemReturns = count(array_filter($itemProgress, static fn ($state) => $state['picked_up'] && !$state['returned']));

$stepState = static function (int $idx) use ($bk, $hasPickup, $hasReturn, $closedStatus): string {
    if ($closedStatus) {
        return $idx === 1 ? 'done' : 'off';
    }
    $st = $bk['status'];
    if ($st === 'PENDING') {
        return $idx === 1 ? 'current' : 'todo';
    }
    if ($st === 'CONFIRMED') {
        if ($idx === 1) return 'done';
        return $idx === 2 ? 'current' : 'todo';
    }
    if ($st === 'ONGOING') {
        if ($idx <= 2) return 'done';
        return $idx === 3 ? 'current' : 'todo';
    }
    if ($st === 'COMPLETED') {
        return 'done';
    }
    return 'todo';
};

// Tentukan satu panduan aksi utama ("Apa yang harus dilakukan sekarang?")
$nextTitle = '';
$nextDesc  = '';
$nextTone  = 'info'; // info | warn | ok | danger
$nextActions = []; // [['label' => ..., 'type' => 'tab'|'submit', 'target' => ..., 'class' => ...]]

if ($bk['status'] === 'EXPIRED') {
    $nextTone  = 'danger';
    $nextTitle = 'Booking Kedaluwarsa (EXPIRED)';
    $nextDesc  = 'Batas waktu pembayaran sudah lewat. Unit sudah dilepas kembali dan tidak perlu tindakan operasional.';
} elseif ($bk['status'] === 'CANCELLED') {
    $nextTone = 'danger';
    if ($canFinanceView && (float) $bk['paid_total'] > 0) {
        $nextTitle = 'Booking Dibatalkan — Perlu Refund';
        $nextDesc  = 'Terdapat pembayaran ' . $rp($bk['paid_total']) . ' yang belum dikembalikan. Buka tab Pembayaran untuk mencatat refund.';
        if ($can['refund']) {
            $nextActions[] = ['label' => 'Buka Tab Pembayaran', 'type' => 'tab', 'target' => 'payments', 'class' => 'btn-primary'];
        }
    } else {
        $nextTitle = 'Booking Dibatalkan (CANCELLED)';
        $nextDesc  = 'Booking ini telah dibatalkan dan alokasi unit sudah dilepas.';
    }
} elseif ($bk['status'] === 'PENDING') {
    if ($activeAlloc === 0) {
        $nextTone  = 'danger';
        $nextTitle = 'Alokasi Unit Kosong — Tidak Bisa Dikonfirmasi';
        $nextDesc  = 'Semua alokasi unit sudah dilepas. Batalkan booking atau buat booking baru.';
    } elseif ($hasPendingPay && $can['verify']) {
        $nextTone  = 'warn';
        $nextTitle = 'Langkah Berikutnya: Verifikasi Pembayaran';
        $nextDesc  = 'Ada transaksi pembayaran berstatus PENDING yang perlu diverifikasi di tab Pembayaran sebelum atau saat konfirmasi.';
        $nextActions[] = ['label' => 'Verifikasi di Tab Pembayaran', 'type' => 'tab', 'target' => 'payments', 'class' => 'btn-primary'];
    } elseif ((float) $bk['paid_total'] <= 0 && (float) $bk['balance_due'] > 0) {
        $nextTone  = 'warn';
        $nextTitle = 'Langkah Berikutnya: Tunggu / Catat Pembayaran & Konfirmasi';
        $nextDesc  = 'Sisa tagihan ' . $rp($bk['balance_due']) . ' (hold berakhir ' . ($bk['expires_at'] ? $dt($bk['expires_at']) : '-') . '). Catat pembayaran jika customer bayar manual, lalu klik Confirm.';
        if ($can['pay']) {
            $nextActions[] = ['label' => 'Catat Pembayaran', 'type' => 'tab', 'target' => 'payments', 'class' => 'btn-primary'];
        }
    } else {
        $nextTone  = 'info';
        $nextTitle = 'Langkah Berikutnya: Konfirmasi Booking';
        $nextDesc  = 'Pembayaran sudah masuk. Klik tombol Confirm di kanan atas untuk mengunci booking dan lanjut ke tahap operasional.';
    }
} elseif ($bk['status'] === 'CONFIRMED') {
    $nextTone = 'info';
    if ($activeAssign === 0) {
        $nextTitle = 'Langkah Berikutnya: Tugaskan Petugas & Serah Terima (Pickup)';
        $nextDesc  = 'Booking sudah dikonfirmasi. Tugaskan petugas di tab Penugasan (bila perlu), lalu catat Pickup di tab Handover saat unit diserahkan.';
        $nextActions[] = ['label' => 'Buka Penugasan', 'type' => 'tab', 'target' => 'assignment', 'class' => 'btn-ghost'];
        if ($can['pickup']) {
            $nextActions[] = ['label' => 'Catat Serah Terima (Pickup)', 'type' => 'tab', 'target' => 'handover', 'class' => 'btn-primary'];
        }
    } else {
        $nextTitle = 'Langkah Berikutnya: Serah Terima Pengambilan (Pickup)';
        $nextDesc  = 'Petugas sudah ditugaskan. Saat unit diambil/diantar ke customer, catat Pickup di tab Handover agar status menjadi ONGOING.';
        if ($can['pickup']) {
            $nextActions[] = ['label' => 'Catat Serah Terima (Pickup)', 'type' => 'tab', 'target' => 'handover', 'class' => 'btn-primary'];
        }
    }
} elseif ($bk['status'] === 'ONGOING') {
    $nextTone  = 'info';
    if ($pendingItemPickups > 0) {
        $nextTitle = 'Proses Per item — Masih Ada Pickup';
        $nextDesc = $pendingItemPickups . ' item belum di-pickup dan ' . $pendingItemReturns
            . ' item menunggu return. Setiap tindakan dicatat sesuai jadwal item.';
        if ($can['pickup']) {
            $nextActions[] = ['label' => 'Catat Pickup Item', 'type' => 'tab', 'target' => 'handover', 'class' => 'btn-primary'];
        }
        if ($can['return']) {
            $nextActions[] = ['label' => 'Catat Return Item', 'type' => 'tab', 'target' => 'handover', 'class' => 'btn-ghost'];
        }
    } else {
        $nextTitle = 'Sedang Berjalan (ONGOING) — Menunggu Pengembalian (Return)';
        $nextDesc  = $pendingItemReturns . ' item masih digunakan customer. Catat return masing-masing item saat dikembalikan.';
        if ($can['return']) {
            $nextActions[] = ['label' => 'Catat Pengembalian (Return)', 'type' => 'tab', 'target' => 'handover', 'class' => 'btn-primary'];
        }
    }
    if ($can['charge']) {
        $nextActions[] = ['label' => 'Tambah Biaya / Denda', 'type' => 'tab', 'target' => 'charges', 'class' => 'btn-ghost'];
    }
} elseif ($bk['status'] === 'COMPLETED') {
    if ($canFinanceView && in_array($depStatusVal, ['HELD', 'PARTIAL'], true) && $depPendingAmt > 0) {
        $nextTone  = 'warn';
        $nextTitle = 'Booking Selesai — Deposit Belum Dikembalikan';
        $nextDesc  = 'Sisa deposit sebesar ' . $rp($depPendingAmt) . ' masih ditahan. Proses pengembalian deposit melalui tab Pembayaran / Deposit.';
        $nextActions[] = ['label' => 'Lihat Tab Deposit', 'type' => 'tab', 'target' => 'deposit', 'class' => 'btn-primary'];
    } elseif ($canFinanceView && (float) $bk['balance_due'] > 0) {
        $nextTone  = 'warn';
        $nextTitle = 'Booking Selesai — Masih Ada Sisa Tagihan';
        $nextDesc  = 'Unit sudah kembali, namun masih ada sisa tagihan ' . $rp($bk['balance_due']) . '. Catat pelunasan di tab Pembayaran.';
        $nextActions[] = ['label' => 'Buka Tab Pembayaran', 'type' => 'tab', 'target' => 'payments', 'class' => 'btn-primary'];
    } else {
        $nextTone  = 'ok';
        $nextTitle = 'Semua Tahap Booking Selesai';
        $nextDesc  = 'Unit sudah dikembalikan dan seluruh tagihan serta deposit telah diselesaikan.';
    }
}
?>

<style>
.wf-box {
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: var(--radius);
    padding: 18px 20px;
    margin-bottom: 18px;
    box-shadow: var(--shadow-sm);
}
.wf-steps {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 14px;
}
.wf-step {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: var(--radius-sm);
    border: 1px solid var(--line);
    background: var(--paper);
    font-size: .84rem;
}
.wf-step.done {
    background: #F0FDF4;
    border-color: #BBF7D0;
    color: #166534;
}
.wf-step.current {
    background: var(--accent-soft);
    border-color: #C7D2FE;
    color: var(--accent);
    font-weight: 600;
}
.wf-step.off {
    opacity: .55;
}
.wf-num {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: .76rem;
    font-weight: 700;
    flex-shrink: 0;
    background: #E2E8F0;
    color: #475569;
}
.wf-step.done .wf-num {
    background: #16A34A;
    color: #fff;
}
.wf-step.current .wf-num {
    background: var(--accent);
    color: #fff;
}
.wf-step small {
    display: block;
    font-weight: 400;
    font-size: .74rem;
    opacity: .82;
}
.next-banner {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    padding: 14px 16px;
    border-radius: var(--radius-sm);
    border: 1px solid transparent;
}
.next-banner.tone-info { background: var(--info-bg); border-color: #BFDBFE; color: #1E3A8A; }
.next-banner.tone-warn { background: var(--warn-bg); border-color: #FDE68A; color: #92400E; }
.next-banner.tone-ok   { background: var(--ok-bg);   border-color: #BBF7D0; color: #14532D; }
.next-banner.tone-danger { background: var(--danger-bg); border-color: #FECACA; color: #991B1B; }
.next-banner-title { font-weight: 700; font-size: .95rem; margin-bottom: 2px; }
.next-banner-desc  { font-size: .86rem; opacity: .92; }
.next-banner-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.tab-guide {
    background: #F8FAFC;
    border: 1px solid var(--line);
    border-left: 3px solid var(--accent);
    border-radius: 8px;
    padding: 10px 14px;
    margin-bottom: 16px;
    font-size: .86rem;
    color: var(--ink-soft);
}
@media (max-width: 820px) {
    .wf-steps { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 480px) {
    .wf-steps { grid-template-columns: 1fr; }
}
</style>

<div class="wf-box">
    <div class="wf-steps">
        <?php
        $stepsMeta = [
            1 => ['1. Booking Masuk', 'Menunggu bayar / confirm'],
            2 => ['2. Dikonfirmasi', 'Siap assign & pickup'],
            3 => ['3. Berjalan (Pickup)', 'Unit sedang disewa'],
            4 => ['4. Selesai (Return)', 'Unit kembali & tutup'],
        ];
        foreach ($stepsMeta as $idx => [$sLabel, $sSub]):
            $stCls = $stepState($idx);
        ?>
        <div class="wf-step <?= esc($stCls, 'attr') ?>">
            <span class="wf-num"><?= $stCls === 'done' ? '✓' : $idx ?></span>
            <div>
                <div><?= esc($sLabel) ?></div>
                <small><?= esc($sSub) ?></small>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($nextTitle !== ''): ?>
    <div class="next-banner tone-<?= esc($nextTone, 'attr') ?>">
        <div>
            <div class="next-banner-title"><?= esc($nextTitle) ?></div>
            <div class="next-banner-desc"><?= esc($nextDesc) ?></div>
        </div>
        <?php if (!empty($nextActions)): ?>
        <div class="next-banner-actions">
            <?php foreach ($nextActions as $act): ?>
            <button type="button" class="btn btn-sm <?= esc($act['class'], 'attr') ?>"
                onclick="openBookingTab('<?= esc($act['target'], 'js') ?>')">
                <?= esc($act['label']) ?>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

<h2 class="section-heading">Ringkasan booking</h2>
<div class="detail-grid">

    <div class="panel">
        <h2 class="panel-title">Customer</h2>
        <dl class="dl">
            <dt>Nama</dt>
            <dd><?= esc($bk['customer_name_snapshot']) ?></dd>
            <dt>Telepon</dt>
            <dd><?= esc($bk['customer_phone_snapshot']) ?></dd>
            <?php if (!empty($bk['customer_email_snapshot'])): ?>
            <dt>Email</dt>
            <dd><?= esc($bk['customer_email_snapshot']) ?></dd>
            <?php endif; ?>
            <?php if ($customer && !empty($customer['customer_code'])): ?>
            <dt>Kode</dt>
            <dd><?= esc($customer['customer_code']) ?></dd>
            <?php endif; ?>
            <dt>Akun</dt>
            <dd>
                <?php if ($account): ?>
                <span class="badge <?= esc($badge($account['status']), 'attr') ?>"><?= esc($account['status']) ?></span>
                <?php else: ?>
                <span class="badge badge-off">Tanpa akun</span>
                <?php endif; ?>
            </dd>
            <dt>Identitas</dt>
            <dd>
                <?php if ($doc): ?>
                <span
                    class="badge <?= esc($badge($doc['verification_status']), 'attr') ?>"><?= esc($doc['verification_status']) ?></span>
                <?php else: ?>
                <span class="badge badge-off">Belum ada dokumen</span>
                <?php endif; ?>
            </dd>
        </dl>
    </div>

    <?php if ($canFinanceView): ?>
    <div class="panel">
        <h2 class="panel-title">Ringkasan keuangan</h2>
        <dl class="dl dl-money">
            <dt>Subtotal</dt>
            <dd><?= esc($rp($bk['subtotal'])) ?></dd>
            <?php if ((float) $bk['discount_total'] > 0): ?>
            <dt>Diskon</dt>
            <dd>- <?= esc($rp($bk['discount_total'])) ?></dd>
            <?php endif; ?>
            <?php if ((float) $bk['charge_total'] > 0): ?>
            <dt>Biaya tambahan</dt>
            <dd><?= esc($rp($bk['charge_total'])) ?></dd>
            <?php endif; ?>
            <?php if ((float) $bk['deposit_total'] > 0): ?>
            <dt>Deposit</dt>
            <dd><?= esc($rp($bk['deposit_total'])) ?></dd>
            <?php endif; ?>
            <dt class="strong">Grand total</dt>
            <dd class="strong"><?= esc($rp($bk['grand_total'])) ?></dd>
            <dt>Terbayar</dt>
            <dd><?= esc($rp($bk['paid_total'])) ?></dd>
            <dt class="strong">Sisa tagihan</dt>
            <dd class="strong <?= (float) $bk['balance_due'] > 0 && !$closedStatus ? 'text-danger' : '' ?>">
                <?= esc($rp($bk['balance_due'])) ?></dd>
        </dl>
    </div>
    <?php endif; ?>

    <div class="panel">
        <h2 class="panel-title">Ringkasan operasional</h2>
        <dl class="dl">
            <dt>Periode booking</dt>
            <dd><?= esc($dt($bk['start_at'])) ?> s/d <?= esc($dt($bk['end_at'])) ?></dd>
            <dt>Unit</dt>
            <dd><?= (int) $activeAlloc ?> teralokasi / <?= count($activeItems) ?> item</dd>
            <dt>Penugasan</dt>
            <dd><?= (int) $activeAssign ?> aktif</dd>
            <dt>Handover</dt>
            <dd>
                <span class="badge <?= $hasPickup ? 'badge-ok' : 'badge-off' ?>">Pickup
                    <?= $hasPickup ? '✓' : '–' ?></span>
                <span class="badge <?= $hasReturn ? 'badge-ok' : 'badge-off' ?>">Return
                    <?= $hasReturn ? '✓' : '–' ?></span>
            </dd>
        </dl>
    </div>

    <div class="panel" style="grid-column:1 / -1;">
        <h2 class="panel-title">Metode per item</h2>
        <?php if (!$activeItems): ?>
        <p class="muted">Belum ada item aktif.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item / jadwal</th>
                        <th>Metode</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activeItems as $item): ?>
                    <?php $method = strtoupper((string) ($item['fulfillment_method'] ?? $bk['fulfillment_method'] ?? 'SELF_PICKUP')); ?>
                    <tr>
                        <td>
                            <strong><?= esc($item['item_name_snapshot']) ?></strong>
                            <div class="muted"><?= esc($itemSchedule($item)) ?></div>
                        </td>
                        <td>
                            <span class="badge badge-off">
                                <?= esc($fulfillmentLabels[$method] ?? str_replace('_', ' ', $method)) ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<h2 class="section-heading">Rincian dan proses</h2>
<div class="panel" style="margin-top:20px;">
    <div class="tabs" role="tablist">
        <button type="button" class="tab" data-tab="items">Item &amp; unit</button>
        <?php if ($canFinanceView): ?>
        <button type="button" class="tab" data-tab="payments">Pembayaran <span
                class="tab-n"><?= count($payments) ?></span></button>
        <button type="button" class="tab" data-tab="charges">Biaya <span
                class="tab-n"><?= count($charges) ?></span></button>
        <button type="button" class="tab" data-tab="deposit">Deposit <span
                class="tab-n"><?= count($depositPayments) ?></span></button>
        <?php endif; ?>
        <button type="button" class="tab" data-tab="assignment">Penugasan <span
                class="tab-n"><?= count($assignments) ?></span></button>
        <button type="button" class="tab" data-tab="handover">Serah terima <span
                class="tab-n"><?= count($handovers) ?></span></button>
        <button type="button" class="tab" data-tab="documents">Dokumen</button>
        <button type="button" class="tab" data-tab="history">Riwayat</button>
    </div>

    <!-- ---------- Item & unit ---------- -->
    <section data-pane="items">
        <div class="tab-guide">Jadwal, status operasional, dan unit yang dialokasikan untuk setiap baris item booking.</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Jadwal item</th>
                        <th>Qty</th>
                        <?php if ($canFinanceView): ?>
                        <th>Harga</th>
                        <th>Subtotal</th>
                        <?php endif; ?>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $i): ?>
                    <tr>
                        <td><?= esc($i['item_name_snapshot']) ?></td>
                        <td><?= esc($itemSchedule($i)) ?></td>
                        <td><?= esc(rtrim(rtrim((string) $i['quantity'], '0'), '.')) ?></td>
                        <?php if ($canFinanceView): ?>
                        <td><?= esc($rp($i['unit_price'])) ?></td>
                        <td><?= esc($rp($i['subtotal'])) ?></td>
                        <?php endif; ?>
                        <?php $itemStatus = $itemProgress[(int) $i['id']]['status'] ?? $i['status']; ?>
                        <td><span class="badge <?= esc($badge($itemStatus), 'attr') ?>"><?= esc($itemStatus) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3 class="sub-title">Alokasi unit</h3>
        <?php if (empty($allocs)): ?>
        <p class="muted">Belum ada alokasi unit.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Unit</th>
                        <th>Periode</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allocs as $a): ?>
                    <tr>
                        <td><?= esc($a['item_name_snapshot']) ?></td>
                        <td><?= esc($a['resource_name'] ?? '-') ?> <span
                                class="muted"><?= esc($a['resource_code'] ?? '') ?></span></td>
                        <td><?= esc($dt($a['start_at'])) ?> <span class="muted">s/d
                                <?= esc($dt($a['end_at'])) ?></span>
                        </td>
                        <td><span
                                class="badge <?= esc($badge($a['allocation_status']), 'attr') ?>"><?= esc($a['allocation_status']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <?php if ($canFinanceView): ?>
    <!-- ---------- Pembayaran ---------- -->
    <section data-pane="payments">
        <div class="tab-guide">Catat pembayaran masuk (DP/pelunasan), verifikasi bukti bayar dari customer, atau catat refund jika ada pembatalan/kelebihan bayar.</div>
        <?php if ($legacyPaid): ?>
        <div class="alert alert-success">Pembayaran <?= esc($rp($bk['paid_total'])) ?> tercatat di booking, tetapi
            belum punya riwayat transaksi. Riwayatnya dibuat otomatis saat pembayaran atau biaya pertama dicatat.</div>
        <?php endif; ?>

        <div class="action-row">
            <?php if ($can['pay']): ?>
            <details class="form-box">
                <summary class="btn btn-primary btn-sm">+ Catat pembayaran</summary>
                <form method="post" action="<?= esc($base . '/payment', 'attr') ?>" class="form-grid">
                    <?= csrf_field() ?>
                    <input type="hidden" name="direction" value="IN">
                    <div>
                        <label>Nominal (maks <?= esc($rp($bk['balance_due'])) ?>)</label>
                        <input type="number" name="amount" min="1" max="<?= (int) $bk['balance_due'] ?>" step="1" data-rupiah
                            value="<?= (int) $bk['balance_due'] ?>" required>
                    </div>
                    <div>
                        <label>Jenis</label>
                        <select name="payment_type">
                            <?php foreach ($payTypes as $k => $v): ?><option value="<?= esc($k, 'attr') ?>">
                                <?= esc($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Metode</label>
                        <select name="method" required>
                            <?php foreach ($payMethods as $k => $v): ?><option value="<?= esc($k, 'attr') ?>">
                                <?= esc($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Waktu bayar</label>
                        <input type="datetime-local" name="paid_at" value="<?= esc($nowLocal, 'attr') ?>">
                    </div>
                    <div>
                        <label>No. referensi</label>
                        <input type="text" name="reference_no" maxlength="120">
                    </div>
                    <div>
                        <label>Catatan</label>
                        <input type="text" name="notes" maxlength="255">
                    </div>
                    <div class="full"><button type="submit" class="btn btn-primary">Simpan pembayaran</button></div>
                </form>
            </details>
            <?php endif; ?>

            <?php if ($can['refund']): ?>
            <details class="form-box">
                <summary class="btn btn-ghost btn-sm">Catat refund</summary>
                <form method="post" action="<?= esc($base . '/payment', 'attr') ?>" class="form-grid" id="refundForm"
                    onsubmit="return openRefundModal(this)">
                    <?= csrf_field() ?>
                    <input type="hidden" name="direction" value="OUT">
                    <div>
                        <label>Nominal (maks <span id="refundMaxLabel"><?= esc($rp($bk['paid_total'])) ?></span>)</label>
                        <input type="number" name="amount" min="1" max="<?= (int) $bk['paid_total'] ?>"
                            data-refund-max="<?= (int) $bk['paid_total'] ?>"
                            data-deposit-remaining="<?= (int) ($depSummary['refundable'] ?? 0) ?>" step="1" data-rupiah
                            id="refundAmount" required>
                    </div>
                    <div>
                        <label>Jenis refund</label>
                        <select name="payment_type" id="refundPaymentType">
                            <option value="REFUND">Refund umum</option>
                            <option value="DEPOSIT" <?= (float) $bk['balance_due'] > 0.009 ? 'disabled' : '' ?>>
                                Pengembalian deposit<?= (float) $bk['balance_due'] > 0.009 ? ' (lunasi sisa tagihan dahulu)' : '' ?>
                            </option>
                        </select>
                    </div>
                    <?php if ((float) $bk['balance_due'] > 0.009): ?>
                    <div class="full"><span class="hint">Deposit baru bisa dikembalikan setelah seluruh tagihan, termasuk biaya tambahan, lunas. Sisa tagihan saat ini <?= esc($rp($bk['balance_due'])) ?>.</span></div>
                    <?php endif; ?>
                    <div>
                        <label>Metode</label>
                        <select name="method" required>
                            <?php foreach ($payMethods as $k => $v): ?><option value="<?= esc($k, 'attr') ?>">
                                <?= esc($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Waktu</label>
                        <input type="datetime-local" name="paid_at" value="<?= esc($nowLocal, 'attr') ?>">
                    </div>
                    <div>
                        <label>No. referensi</label>
                        <input type="text" name="reference_no" maxlength="120">
                    </div>
                    <div class="full">
                        <label>Alasan / catatan</label>
                        <input type="text" name="notes" maxlength="255">
                    </div>
                    <div class="full"><button type="submit" class="btn btn-ghost btn-danger">Simpan refund</button>
                    </div>
                </form>
            </details>
            <?php endif; ?>
        </div>

        <?php if (empty($payments)): ?>
        <p class="muted">Belum ada transaksi pembayaran.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= esc($p['payment_no']) ?>
                            <?php if ($p['reference_no']): ?><div class="muted">Ref: <?= esc($p['reference_no']) ?>
                            </div><?php endif; ?>
                            <?php if ($p['notes']): ?><div class="muted"><?= esc($p['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($dt($p['paid_at'] ?: $p['created_at'])) ?>
                            <?php if ($p['received_by']): ?><div class="muted"><?= esc($p['received_by']) ?></div>
                            <?php endif; ?></td>
                        <td><?= esc($p['payment_type']) ?></td>
                        <td><?= esc($payMethods[$p['method']] ?? $p['method']) ?></td>
                        <td class="<?= $p['direction'] === 'OUT' ? 'text-danger' : '' ?>">
                            <?= $p['direction'] === 'OUT' ? '- ' : '' ?><?= esc($rp($p['amount'])) ?></td>
                        <td><span class="badge <?= esc($badge($p['status']), 'attr') ?>"><?= esc($p['status']) ?></span>
                        </td>
                        <td>
                            <?php if ($can['verify'] && $p['status'] === 'PENDING'): ?>
                            <div class="row-actions">
                                <?php if ($bk['payment_status'] !== 'PAID'): ?>
                                <form method="post"
                                    action="<?= esc($base . '/payment/' . $p['enc'] . '/verify', 'attr') ?>"
                                    class="inline">
                                    <?= csrf_field() ?><button class="btn btn-primary btn-sm"
                                        type="submit">Verifikasi</button>
                                </form>
                                <?php else: ?>
                                <span class="muted">Booking sudah lunas</span>
                                <?php endif; ?>
                                <form method="post"
                                    action="<?= esc($base . '/payment/' . $p['enc'] . '/reject', 'attr') ?>"
                                    class="inline" onsubmit="return confirm('Tolak pembayaran ini?')">
                                    <?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-danger"
                                        type="submit">Tolak</button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <!-- ---------- Biaya ---------- -->
    <section data-pane="charges">
        <div class="tab-guide">Tambahkan biaya tambahan di luar harga sewa awal (misalnya keterlambatan, antar-jemput, atau klaim kerusakan).</div>
        <?php if ($can['charge']): ?>
        <div class="action-row">
            <details class="form-box">
                <summary class="btn btn-primary btn-sm">+ Tambah biaya</summary>
                <form method="post" action="<?= esc($base . '/charge', 'attr') ?>" class="form-grid">
                    <?= csrf_field() ?>
                    <div class="full">
                        <label>Item yang dikenai biaya</label>
                        <select name="booking_item_id" required>
                            <option value="">Pilih item</option>
                            <?php foreach ($activeItems as $item): ?>
                            <option value="<?= esc($item['enc'], 'attr') ?>"><?= esc($item['item_name_snapshot']) ?> · <?= esc($dt($item['start_at'])) ?> s/d <?= esc($dt($item['end_at'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Jenis</label>
                        <select name="charge_type" required>
                            <?php foreach ($chargeTypes as $k => $v): ?><option value="<?= esc($k, 'attr') ?>">
                                <?= esc($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Keterangan</label>
                        <input type="text" name="description" maxlength="255" required>
                    </div>
                    <div>
                        <label>Jumlah</label>
                        <input type="number" name="quantity" min="0.01" step="0.01" value="1" required>
                    </div>
                    <div>
                        <label>Harga satuan</label>
                        <input type="number" name="unit_price" min="1" step="1" data-rupiah required>
                    </div>
                    <div class="full"><button type="submit" class="btn btn-primary">Simpan biaya</button></div>
                </form>
            </details>
        </div>
        <?php endif; ?>

        <?php if (empty($charges)): ?>
        <p class="muted">Belum ada biaya tambahan.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Qty × harga</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($charges as $c): ?>
                    <tr>
                        <td><?= esc($chargeTypes[$c['charge_type']] ?? $c['charge_type']) ?></td>
                        <td><?= esc($c['description']) ?><div class="muted"><?= esc($c['booking_item_name'] ?: 'Biaya booking lama / umum') ?></div><div class="muted"><?= esc($dt($c['created_at'])) ?></div>
                        </td>
                        <td><?= esc(rtrim(rtrim((string) $c['quantity'], '0'), '.')) ?> ×
                            <?= esc($rp($c['unit_price'])) ?></td>
                        <td><?= esc($rp($c['amount'])) ?></td>
                        <td><span class="badge <?= esc($badge($c['status']), 'attr') ?>"><?= esc($c['status']) ?></span>
                        </td>
                        <td>
                            <?php if ($can['charge'] && !in_array($c['status'], ['WAIVED', 'VOID'], true)): ?>
                            <form method="post" action="<?= esc($base . '/charge/' . $c['enc'] . '/void', 'attr') ?>"
                                class="inline" onsubmit="return confirm('Batalkan biaya ini?')">
                                <?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-danger"
                                    type="submit">Batalkan</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (!empty($damages)): ?>
        <h3 class="sub-title">Laporan kerusakan</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>Deskripsi</th>
                        <th>Estimasi</th>
                        <th>Dibebankan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($damages as $d): ?>
                    <tr>
                        <td><?= esc($conditions[$d['damage_type']] ?? $d['damage_type']) ?></td>
                        <td><?= esc($d['description']) ?></td>
                        <td><?= esc($rp($d['estimated_cost'])) ?></td>
                        <td><?= esc($rp($d['charged_amount'])) ?></td>
                        <td><span class="badge <?= esc($badge($d['status']), 'attr') ?>"><?= esc($d['status']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <!-- ---------- Deposit ---------- -->
    <section data-pane="deposit">
        <div class="tab-guide">Ringkasan uang jaminan (deposit) yang ditahan, potongan kerusakan/denda, dan riwayat pengembaliannya ke customer.</div>
        <?php
        
$ds = $depSummary ?? ['required'=>0,'held'=>0,'withheld'=>0,'refunded'=>0,'pending'=>0,'status'=>'NONE','received_at'=>null,'refunded_at'=>null];
        $depStatusLabel = [
            'NONE'     => ['badge-off',  'Tidak ada deposit'],
            'PENDING'  => ['badge-warn', 'Menunggu pembayaran deposit'],
            'HELD'     => ['badge-warn', 'Deposit diterima, belum dikembalikan'],
            'PARTIAL'  => ['badge-info', 'Dikembalikan sebagian'],
            'REFUNDED' => ['badge-ok',   'Deposit sudah dikembalikan penuh'],
        ][$ds['status']] ?? ['badge-off', $ds['status']];
        ?>
        <dl class="dl dl-money" style="max-width:480px;">
            <dt>Status deposit</dt>
            <dd><span class="badge <?= esc($depStatusLabel[0], 'attr') ?>"><?= esc($depStatusLabel[1]) ?></span></dd>
            <dt>Diwajibkan</dt>
            <dd><?= esc($rp($ds['required'])) ?></dd>
            <dt>Diterima</dt>
            <dd><?= esc($rp($ds['held'])) ?></dd>
            <?php if (!empty($ds['received_at'])): ?>
            <dt>Tanggal diterima</dt>
            <dd><?= esc($dt($ds['received_at'])) ?></dd>
            <?php endif; ?>
            <?php if ($ds['withheld'] > 0): ?>
            <dt>Dipotong (kerusakan/denda)</dt>
            <dd class="text-danger">- <?= esc($rp($ds['withheld'])) ?></dd>
            <?php endif; ?>
            <dt>Sudah dikembalikan</dt>
            <dd><?= esc($rp($ds['refunded'])) ?></dd>
            <?php if (!empty($ds['refunded_at'])): ?>
            <dt>Tanggal dikembalikan</dt>
            <dd><?= esc($dt($ds['refunded_at'])) ?></dd>
            <?php endif; ?>
            <dt class="strong">Belum dikembalikan</dt>
            <dd class="strong <?= $ds['pending'] > 0 ? 'text-danger' : '' ?>">
                <?= esc($rp($ds['pending'])) ?>
            </dd>
        </dl>

        <?php if ($ds['status'] === 'HELD' || $ds['status'] === 'PARTIAL'): ?>
        <div class="alert alert-warning" style="margin-top:10px;">
            Deposit <strong><?= esc($rp($ds['pending'])) ?></strong> belum dikembalikan ke customer.
            Catat pengembalian lewat tombol <em>Catat refund</em> di tab <strong>Pembayaran</strong> dengan
            jenis <em>Pengembalian deposit</em>.
        </div>
        <?php elseif ($ds['status'] === 'PENDING'): ?>
        <div class="alert alert-warning" style="margin-top:10px;">
            Deposit belum dibayar. Catat penerimaan deposit lewat tab <strong>Pembayaran</strong> dengan
            jenis pembayaran <em>Deposit</em>.
        </div>
        <?php elseif ($ds['status'] === 'REFUNDED'): ?>
        <div class="alert alert-success" style="margin-top:10px;">
            Deposit sudah dikembalikan
            penuh<?= !empty($ds['refunded_at']) ? ' pada <strong>' . esc($dt($ds['refunded_at'])) . '</strong>' : '' ?>.
        </div>
        <?php endif; ?>

        <h3 class="sub-title" style="margin-top:18px;">Riwayat transaksi deposit</h3>
        <?php if (empty($depositPayments)): ?>
        <p class="muted">Belum ada transaksi deposit yang tercatat.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Waktu</th>
                        <th>Arah</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Status</th>
                        <th>Petugas</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($depositPayments as $dp): ?>
                    <tr>
                        <td><?= esc($dp['payment_no']) ?>
                            <?php if (!empty($dp['reference_no'])): ?>
                            <div class="muted">Ref: <?= esc($dp['reference_no']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($dt($dp['paid_at'] ?: $dp['created_at'])) ?></td>
                        <td>
                            <?php if (strtoupper((string) $dp['direction']) === 'OUT'): ?>
                            <span class="badge badge-danger">Pengembalian</span>
                            <?php else: ?>
                            <span class="badge badge-ok">Penerimaan</span>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($payMethods[$dp['method']] ?? $dp['method']) ?></td>
                        <td class="<?= strtoupper((string) $dp['direction']) === 'OUT' ? 'text-danger' : '' ?>">
                            <?= strtoupper((string) $dp['direction']) === 'OUT' ? '- ' : '' ?>
                            <?= esc($rp($dp['amount'])) ?>
                        </td>
                        <td><span
                                class="badge <?= esc($badge($dp['status']), 'attr') ?>"><?= esc($dp['status']) ?></span>
                        </td>
                        <td><?= esc($dp['received_by'] ?? '-') ?></td>
                        <td><?= esc((string) ($dp['notes'] ?? '')) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <?php endif; ?>
    <!-- ---------- Penugasan ---------- -->
    <section data-pane="assignment">
        <div class="tab-guide">Tugaskan petugas/driver untuk item tertentu. Jadwal awal mengikuti periode item yang dipilih.</div>
        <?php if ($can['assign']): ?>
        <div class="action-row">
            <details class="form-box">
                <summary class="btn btn-primary btn-sm">+ Tugaskan petugas</summary>
                <form method="post" action="<?= esc($base . '/assign', 'attr') ?>" class="form-grid">
                    <?= csrf_field() ?>
                    <div class="full">
                        <label>Item booking</label>
                        <select name="booking_item_id" id="booking-assignment-item" required>
                            <option value="">Pilih item</option>
                            <?php foreach ($activeItems as $item): ?>
                            <option value="<?= esc($item['enc'], 'attr') ?>" data-start="<?= esc(str_replace(' ', 'T', substr((string) $item['start_at'], 0, 16)), 'attr') ?>" data-end="<?= esc(str_replace(' ', 'T', substr((string) $item['end_at'], 0, 16)), 'attr') ?>"><?= esc($item['item_name_snapshot']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Jenis tugas</label>
                        <select name="assignment_type" required>
                            <?php foreach ($assignTypes as $k => $v): ?><option value="<?= esc($k, 'attr') ?>">
                                <?= esc($v) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Petugas</label>
                        <select name="user_id" required>
                            <option value="">Pilih…</option>
                            <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= esc($u['name']) ?>
                                (<?= esc($u['role_name']) ?>)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Mulai</label>
                        <input type="datetime-local" name="start_at" id="booking-assignment-start">
                    </div>
                    <div>
                        <label>Selesai</label>
                        <input type="datetime-local" name="end_at" id="booking-assignment-end">
                    </div>
                    <div class="full">
                        <label>Catatan</label>
                        <input type="text" name="notes" maxlength="1000">
                    </div>
                    <div class="full"><button type="submit" class="btn btn-primary">Simpan penugasan</button></div>
                </form>
            </details>
        </div>
        <?php endif; ?>

        <?php if (empty($assignments)): ?>
        <p class="muted">Belum ada penugasan.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Petugas</th>
                        <th>Tugas</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $a): ?>
                    <tr>
                        <td><?= esc($a['assignee_name_snapshot']) ?>
                            <?php if ($a['notes']): ?><div class="muted"><?= esc($a['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= esc($assignTypes[$a['assignment_type']] ?? $a['assignment_type']) ?><div class="muted"><?= esc($a['booking_item_name'] ?: 'Item tidak tercatat') ?></div></td>
                        <td><?= esc($dt($a['start_at'])) ?> <span class="muted">s/d
                                <?= esc($dt($a['end_at'])) ?></span>
                        </td>
                        <td><span class="badge <?= esc($badge($a['status']), 'attr') ?>"><?= esc($a['status']) ?></span>
                        </td>
                        <td>
                            <?php if ($can['assign'] && in_array($a['status'], ['PLANNED', 'IN_PROGRESS'], true)): ?>
                            <?php $reassignUrl = site_url('backoffice/assignments/' . $a['enc'] . '/reassign'); ?>
                            <details>
                                <summary class="btn btn-ghost btn-sm">
                                    <?= empty($a['user_id']) && empty($a['resource_id']) ? 'Tugaskan petugas' : 'Edit petugas' ?>
                                </summary>
                                <form method="post" class="booking-assignment-reassign"
                                    action="<?= esc($reassignUrl, 'attr') ?>"
                                    style="min-width:260px;margin-top:8px;padding:12px;border:1px solid var(--line);border-radius:8px;background:#fff;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_to" value="booking">
                                    <label>Pengguna</label>
                                    <select name="user_id">
                                        <option value="">Pilih pengguna</option>
                                        <?php foreach ($users as $u): ?>
                                        <option value="<?= (int) $u['id'] ?>"
                                            <?= (int) $a['user_id'] === (int) $u['id'] ? 'selected' : '' ?>>
                                            <?= esc($u['name']) ?> (<?= esc($u['role_name']) ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label style="margin-top:8px;">Resource person</label>
                                    <select name="resource_id">
                                        <option value="">Pilih resource person</option>
                                        <?php foreach ($resources as $resource): ?>
                                        <option value="<?= (int) $resource['id'] ?>"
                                            <?= (int) $a['resource_id'] === (int) $resource['id'] ? 'selected' : '' ?>>
                                            <?= esc($resource['resource_name'] . ' · ' . $resource['resource_code']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-primary btn-sm" style="margin-top:10px;">
                                        Simpan petugas
                                    </button>
                                </form>
                            </details>
                            <?php endif; ?>
                            <?php if ($can['assign'] && $a['status'] === 'PLANNED' && (!empty($a['user_id']) || !empty($a['resource_id']))): ?>
                            <form method="post"
                                action="<?= esc(site_url('backoffice/assignments/' . $a['enc'] . '/status'), 'attr') ?>"
                                class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="IN_PROGRESS">
                                <input type="hidden" name="return_to" value="booking">
                                <button type="submit" class="btn btn-primary btn-sm">Mulai</button>
                            </form>
                            <?php elseif ($can['assign'] && $a['status'] === 'PLANNED'): ?>
                            <span class="muted">Tugaskan petugas sebelum mulai</span>
                            <?php elseif ($can['assign'] && $a['status'] === 'IN_PROGRESS'): ?>
                            <form method="post"
                                action="<?= esc(site_url('backoffice/assignments/' . $a['enc'] . '/status'), 'attr') ?>"
                                class="inline" onsubmit="return confirm('Tandai penugasan selesai?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="status" value="COMPLETED">
                                <input type="hidden" name="return_to" value="booking">
                                <button type="submit" class="btn btn-primary btn-sm">Selesai</button>
                            </form>
                            <?php endif; ?>
                            <?php if ($can['assign'] && in_array($a['status'], ['PLANNED', 'IN_PROGRESS'], true)): ?>
                            <form method="post" action="<?= esc($base . '/assign/' . $a['enc'] . '/cancel', 'attr') ?>"
                                class="inline" onsubmit="return confirm('Batalkan penugasan ini?')">
                                <?= csrf_field() ?><button class="btn btn-ghost btn-sm btn-danger"
                                    type="submit">Batalkan</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <!-- ---------- Handover ---------- -->
    <section data-pane="handover">
        <div class="tab-guide">Pickup dan return dicatat per item. Status booking menjadi ONGOING setelah pickup pertama, lalu COMPLETED setelah semua item aktif dikembalikan.</div>
        <?php if ($can['pickup'] || $can['return']): ?>
        <?php if ($can['pickup'] && (float) $bk['balance_due'] > 0): ?>
        <div class="alert alert-error">Masih ada sisa tagihan <?= esc($rp($bk['balance_due'])) ?>. Pastikan sudah
            disepakati sebelum serah terima.</div>
        <?php endif; ?>
        <?php if ($can['pickup'] && (!$doc || $doc['verification_status'] !== 'VERIFIED')): ?>
        <div class="alert alert-error">Identitas customer belum berstatus VERIFIED.</div>
        <?php endif; ?>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Jadwal</th><th>Progres item</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($activeItems as $item): ?>
                    <?php $itemState = $itemProgress[(int) $item['id']] ?? ['status' => $item['status'], 'picked_up' => false, 'returned' => false]; ?>
                    <?php $itemAction = (in_array($bk['status'], ['CONFIRMED', 'ONGOING'], true) && !$itemState['picked_up']) ? 'PICKUP' : (($bk['status'] === 'ONGOING' && $itemState['picked_up'] && !$itemState['returned']) ? 'RETURN' : null); ?>
                    <tr>
                        <td><?= esc($item['item_name_snapshot']) ?></td>
                        <td><?= esc($itemSchedule($item)) ?></td>
                        <td><span class="badge <?= esc($badge($itemState['status']), 'attr') ?>"><?= esc($itemState['status']) ?></span></td>
                        <td>
                            <?php if ($itemAction && ($itemAction === 'PICKUP' ? $can['pickup'] : $can['return'])): ?>
                            <a class="btn btn-primary btn-sm" href="<?= esc(site_url('backoffice/handovers/' . $seg . '?item=' . rawurlencode($item['enc'])), 'attr') ?>">Catat <?= $itemAction === 'PICKUP' ? 'pickup' : 'return' ?></a>
                            <?php else: ?><span class="muted">Belum ada tindakan</span><?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php if (empty($handovers)): ?>
        <p class="muted">Belum ada handover.</p>
        <?php else: ?>
        <?php foreach ($handovers as $h): ?>
        <div class="handover-card">
            <div class="handover-head">
                <strong><?= $h['handover_type'] === 'PICKUP' ? 'Serah terima (Pickup)' : 'Pengembalian (Return)' ?></strong>
                <span
                    class="muted"><?= esc($dt($h['actual_at'])) ?><?= $h['handled_by'] ? ' · ' . esc($h['handled_by']) : '' ?></span>
            </div>
            <?php if ($h['customer_receiver_name'] || $h['location']): ?>
            <div class="muted">
                <?= esc($h['customer_receiver_name'] ?? '') ?><?= $h['location'] ? ' · ' . esc($h['location']) : '' ?>
            </div>
            <?php endif; ?>
            <?php if ($h['notes']): ?><p style="margin:6px 0;"><?= nl2br(esc($h['notes'])) ?></p><?php endif; ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Unit</th>
                            <th>Kondisi</th>
                            <th>Catatan</th>
                            <th>Meter</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($h['details'] as $d): ?>
                        <tr>
                            <td><?= esc($d['item_name_snapshot']) ?></td>
                            <td><?= esc($d['resource_name'] ?? '-') ?></td>
                            <td><span
                                    class="badge <?= esc($badge($d['condition_status']), 'attr') ?>"><?= esc($conditions[$d['condition_status']] ?? $d['condition_status']) ?></span>
                            </td>
                            <td><?= esc((string) $d['condition_notes']) ?><?= $d['accessory_notes'] ? '<div class="muted">Aksesori: ' . esc($d['accessory_notes']) . '</div>' : '' ?>
                            </td>
                            <td><?= $d['meter_value'] !== null ? esc((string) $d['meter_value']) : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- ---------- Dokumen ---------- -->
    <section data-pane="documents">
        <div class="tab-guide">Dokumen transaksi yang terhubung dengan booking ini (invoice, surat jalan, atau dokumen pendukung lainnya).</div>
        <?php if (empty($documents)): ?>
        <p class="muted">Belum ada dokumen yang tersimpan untuk booking ini. Invoice dapat dicetak dari tombol
            “Cetak
            invoice” di atas.</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>No.</th>
                        <th>Catatan</th>
                        <th>Dibuat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $d): ?>
                    <tr>
                        <td><?= esc($d['document_type']) ?></td>
                        <td><?= esc((string) $d['document_no']) ?></td>
                        <td><?= esc((string) $d['notes']) ?></td>
                        <td><?= esc($dt($d['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>

    <!-- ---------- Riwayat ---------- -->
    <section data-pane="history">
        <div class="tab-guide">Jejak perubahan status dan aktivitas penting pada booking ini dari awal dibuat hingga selesai.</div>
        <ul class="timeline">
            <?php foreach ($timeline as $t): ?>
            <li>
                <div class="tl-time"><?= esc($dt($t['at'])) ?></div>
                <div>
                    <strong><?= esc($t['title']) ?></strong>
                    <?php if ($t['sub'] !== ''): ?><div class="muted"><?= esc($t['sub']) ?></div><?php endif; ?>
                    <div class="muted">oleh <?= esc($t['who']) ?></div>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<!-- ============ Catatan internal + audit ============ -->
<div class="grid-2" style="margin-top:20px;">
    <div class="panel">
        <h2 class="panel-title">Catatan internal</h2>
        <?php if (trim((string) $bk['internal_notes']) !== ''): ?>
        <div class="notes-box"><?= nl2br(esc($bk['internal_notes'])) ?></div>
        <?php else: ?>
        <p class="muted">Belum ada catatan.</p>
        <?php endif; ?>

        <?php if ($can['manage']): ?>
        <form method="post" action="<?= esc($base . '/note', 'attr') ?>" style="margin-top:12px;">
            <?= csrf_field() ?>
            <label for="note">Tambah catatan (tidak terlihat oleh customer)</label>
            <textarea id="note" name="note" rows="2" maxlength="1000" required></textarea>
            <div class="actions"><button type="submit" class="btn btn-ghost btn-sm">Simpan catatan</button></div>
        </form>
        <?php endif; ?>
    </div>

    <div class="panel">
        <h2 class="panel-title">Audit</h2>
        <dl class="dl">
            <dt>Dibuat</dt>
            <dd><?= esc($dt($bk['created_at'])) ?></dd>
            <dt>Dibuat oleh</dt>
            <dd><?= esc($createdBy ?: 'Customer (web)') ?></dd>
            <dt>Diubah terakhir</dt>
            <dd><?= esc($dt($bk['updated_at'])) ?></dd>
            <?php if (!empty($timeline)): ?>
            <dt>Aktivitas terakhir</dt>
            <dd><?= esc($timeline[0]['title']) ?></dd>
            <?php endif; ?>
        </dl>
    </div>
</div>

<style>
.rf-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .55);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    padding: 16px
}

.rf-overlay.show {
    display: flex
}

.rf-box {
    background: #fff;
    border-radius: 14px;
    max-width: 420px;
    width: 100%;
    padding: 24px;
    box-shadow: 0 20px 50px rgba(0, 0, 0, .25)
}

.rf-box h3 {
    margin: 0 0 8px;
    font-size: 1.1rem
}

.rf-box p {
    margin: 0;
    color: #475569;
    line-height: 1.6;
    font-size: .92rem
}

.rf-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    margin-top: 20px
}
</style>

<div class="rf-overlay" id="rfOverlay" role="dialog" aria-modal="true">
    <div class="rf-box">
        <h3 id="rfTitle">Catat refund?</h3>
        <p id="rfText"></p>
        <div class="rf-actions">
            <button type="button" class="btn btn-ghost" id="rfCancel">Batal</button>
            <button type="button" class="btn btn-primary" id="rfOk">Ya, simpan</button>
        </div>
    </div>
</div>

<script>
var rfForm = null;

var refundType = document.getElementById('refundPaymentType');
var refundAmount = document.getElementById('refundAmount');
var refundMaxLabel = document.getElementById('refundMaxLabel');

if (refundType && refundAmount && refundMaxLabel) {
    refundType.addEventListener('change', function() {
        var isDeposit = refundType.value === 'DEPOSIT';
        var maxAmount = parseInt(isDeposit ? refundAmount.dataset.depositRemaining : refundAmount.dataset.refundMax, 10) || 0;

        refundAmount.max = String(maxAmount);
        refundAmount.value = isDeposit && maxAmount > 0 ? String(maxAmount) : '';
        refundMaxLabel.textContent = 'Rp ' + maxAmount.toLocaleString('id-ID');
    });
}

function openRefundModal(form) {
    if (form.dataset.confirmed === '1') {
        return true;
    }
    rfForm = form;

    var isDeposit = form.querySelector('[name=payment_type]').value === 'DEPOSIT';
    var amount = parseInt(form.querySelector('[name=amount]').value || '0', 10);
    var rp = 'Rp ' + amount.toLocaleString('id-ID');

    document.getElementById('rfTitle').textContent = isDeposit ? 'Kembalikan deposit?' : 'Catat refund?';
    document.getElementById('rfText').textContent = isDeposit ?
        'Deposit ' + rp + ' akan dicatat sebagai sudah dikembalikan ke customer.' :
        'Refund ' + rp + ' akan dicatat dan total terbayar akan berkurang.';

    document.getElementById('rfOverlay').classList.add('show');
    return false;
}

document.getElementById('rfCancel').addEventListener('click', function() {
    document.getElementById('rfOverlay').classList.remove('show');
});

document.getElementById('rfOk').addEventListener('click', function() {
    if (!rfForm) {
        return;
    }
    rfForm.dataset.confirmed = '1';
    document.getElementById('rfOverlay').classList.remove('show');
    rfForm.submit();
});

function askCancel(form, hasPaid) {
    var msg = 'Alasan membatalkan booking ini:';
    if (hasPaid) {
        msg = 'Booking ini sudah ada pembayaran (tidak otomatis direfund).\n' + msg;
    }
    var reason = prompt(msg);
    if (reason === null) {
        return false;
    }
    reason = reason.trim();
    if (reason.length < 3) {
        alert('Alasan minimal 3 karakter.');
        return false;
    }
    form.querySelector('[name=reason]').value = reason;
    return true;
}

function openBookingTab(name) {
    var btn = document.querySelector('[data-tab="' + name + '"]');
    if (!btn) { return; }
    btn.click();
    var tablist = btn.closest('.panel');
    if (tablist) {
        tablist.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

(function() {
    var tabs = document.querySelectorAll('[data-tab]');
    var panes = document.querySelectorAll('[data-pane]');

    function show(name) {
        tabs.forEach(function(t) {
            t.classList.toggle('active', t.dataset.tab === name);
        });
        panes.forEach(function(p) {
            p.hidden = p.dataset.pane !== name;
        });
    }
    var q = new URLSearchParams(location.search).get('tab');
    var ok = Array.prototype.some.call(tabs, function(t) {
        return t.dataset.tab === q;
    });
    show(ok ? q : 'items');
    tabs.forEach(function(t) {
        t.addEventListener('click', function() {
            show(t.dataset.tab);
            history.replaceState(null, '', '?tab=' + t.dataset.tab);
        });
    });
})();
</script>
<script>
(() => {
    const item = document.getElementById('booking-assignment-item');
    const start = document.getElementById('booking-assignment-start');
    const end = document.getElementById('booking-assignment-end');
    if (!item || !start || !end) return;
    const setPeriod = () => {
        const option = item.options[item.selectedIndex];
        if (option) {
            start.value = option.dataset.start || '';
            end.value = option.dataset.end || '';
        }
    };
    item.addEventListener('change', setPeriod);
    setPeriod();
})();
</script>
<script>
document.querySelectorAll('.booking-assignment-reassign').forEach(form => {
    const user = form.querySelector('[name="user_id"]');
    const resource = form.querySelector('[name="resource_id"]');
    user.addEventListener('change', () => { if (user.value) resource.value = ''; });
    resource.addEventListener('change', () => { if (resource.value) user.value = ''; });
});
</script>
<?= $this->endSection() ?>