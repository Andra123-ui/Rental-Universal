<?php
/**
 * View Halaman Pembayaran Premium Midtrans Snap - Rental Universal
 * CV. OTW COMPUTER GUSAHA
 *
 * @var array $booking
 * @var array $items
 * @var array $charges
 * @var int|null $secondsLeft
 * @var string $clientKey
 * @var string $snapJsUrl
 * @var string|null $existingSnapToken
 * @var string|null $existingOrderId
 */
?>
<?= $this->extend('customer/layouts/main') ?>

<?= $this->section('content') ?>

<!-- BREADCRUMB & HEADER -->
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-2 small">
            <li class="breadcrumb-item"><a href="<?= site_url('account') ?>" class="text-decoration-none text-muted">Portal</a></li>
            <li class="breadcrumb-item"><a href="<?= site_url('account/bookings') ?>" class="text-decoration-none text-muted">Riwayat Booking</a></li>
            <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Pembayaran</li>
        </ol>
    </nav>

    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
        <div>
            <h3 class="fw-bold text-dark mb-1">Selesaikan Pembayaran</h3>
            <p class="text-muted small mb-0">Pilih metode pembayaran yang tersedia dan selesaikan transaksi sewa peralatan Anda.</p>
        </div>

        <!-- 3-Step Simple Progress Indicator -->
        <div class="step-indicator-wrapper bg-white border rounded-pill px-3 py-2 shadow-sm d-flex align-items-center gap-2">
            <span class="step-item text-success fw-medium small d-flex align-items-center gap-1">
                <i class="bi bi-check-circle-fill"></i> 1. Booking
            </span>
            <i class="bi bi-chevron-right text-muted" style="font-size: 0.75rem;"></i>
            <span class="step-item text-primary fw-bold small d-flex align-items-center gap-1">
                <span class="badge bg-primary rounded-circle p-1" style="width: 18px; height: 18px; font-size: 10px; display: inline-flex; align-items: center; justify-content: center;">2</span> 2. Pembayaran
            </span>
            <i class="bi bi-chevron-right text-muted" style="font-size: 0.75rem;"></i>
            <span class="step-item text-muted small d-flex align-items-center gap-1">
                <span class="badge bg-light text-muted rounded-circle border" style="width: 18px; height: 18px; font-size: 10px; display: inline-flex; align-items: center; justify-content: center;">3</span> 3. Konfirmasi
            </span>
        </div>
    </div>
</div>

<!-- MAIN 2-COLUMN LAYOUT -->
<div class="row g-4 pb-5 mb-4">

    <!-- ========================================================= -->
    <!-- KOLOM KIRI: PAYMENT DETAILS & EQUIPMENT (COL-LG-7/8)      -->
    <!-- ========================================================= -->
    <div class="col-lg-7 col-xl-8">

        <!-- 1. DETAIL PERALATAN RENTAL -->
        <div class="card-custom mb-4 p-0 bg-white shadow-sm border rounded-4 overflow-hidden">
            <div class="p-3 px-4 border-bottom bg-light-subtle d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <i class="bi bi-box-seam"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Daftar Peralatan Sewa</h6>
                        <small class="text-muted"><?= count($items) ?> barang dalam pesanan ini</small>
                    </div>
                </div>
                <span class="badge bg-white text-primary border font-monospace"><?= esc($booking['invoice_no']) ?></span>
            </div>

            <div class="p-3 px-4">
                <?php if (!empty($items)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($items as $idx => $it): ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-center gap-3 border-bottom-dashed">
                                <!-- Thumbnail Produk -->
                                <div class="product-thumb-container rounded-3 border bg-light flex-shrink-0 d-flex align-items-center justify-content-center overflow-hidden" style="width: 64px; height: 64px;">
                                    <?php if (!empty($it['image_path'])): ?>
                                        <img src="<?= base_url($it['image_path']) ?>" alt="<?= esc($it['item_name_snapshot']) ?>" class="w-100 h-100 object-fit-cover"
                                             onerror="this.onerror=null; this.src='https://placehold.co/128x128/eff6ff/2563eb?text=OTW';">
                                    <?php else: ?>
                                        <i class="bi bi-camera-video text-muted fs-4"></i>
                                    <?php endif; ?>
                                </div>

                                <!-- Detail Barang -->
                                <div class="flex-grow-1 min-w-0">
                                    <h6 class="fw-bold text-dark mb-1 text-truncate"><?= esc($it['item_name_snapshot']) ?></h6>
                                    <div class="text-muted small d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="badge bg-light text-dark border">Qty: <?= (int)$it['quantity'] ?> Unit</span>
                                        <span>•</span>
                                        <span>Durasi: <strong><?= esc($it['duration_value']) ?> <?= esc($it['duration_unit']) ?></strong></span>
                                        <span>•</span>
                                        <span>Tarif: <?= rupiah($it['unit_price']) ?></span>
                                    </div>
                                    <div class="text-muted small text-truncate">
                                        <i class="bi bi-calendar3 me-1 text-primary"></i>
                                        <?= date('d M Y H:i', strtotime($it['start_at'] ?? $booking['start_at'])) ?> &mdash; <?= date('d M Y H:i', strtotime($it['end_at'] ?? $booking['end_at'])) ?>
                                    </div>
                                </div>

                                <!-- Subtotal Item -->
                                <div class="text-end flex-shrink-0">
                                    <div class="fw-bold text-dark font-monospace"><?= rupiah($it['subtotal']) ?></div>
                                    <small class="text-muted">Subtotal</small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="py-3 text-center text-muted small">
                        <i class="bi bi-info-circle me-1"></i> Data rincian unit sewa tercatat pada invoice resmi.
                    </div>
                <?php endif; ?>

                <!-- Detail Pengambilan / Pengiriman -->
                <div class="mt-3 p-3 bg-light rounded-3 border d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 small">
                    <div>
                        <span class="text-muted">Metode Pengambilan:</span>
                        <strong class="text-dark ms-1 text-uppercase"><?= esc($booking['fulfillment_method'] ?? 'Ambil di Toko (Pickup)') ?></strong>
                    </div>
                    <div>
                        <span class="text-muted">Jadwal Sewa:</span>
                        <strong class="text-primary ms-1"><?= date('d M Y H:i', strtotime($booking['start_at'])) ?> &mdash; <?= date('d M Y H:i', strtotime($booking['end_at'])) ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. PEMILIHAN METODE PEMBAYARAN MIDTRANS -->
        <div class="card-custom mb-4 p-0 bg-white shadow-sm border rounded-4 overflow-hidden" id="method-card">
            <div class="p-3 px-4 border-bottom bg-light-subtle d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                        <i class="bi bi-credit-card-2-front"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Pilih Metode Pembayaran</h6>
                        <small class="text-muted">Didukung pembayaran instan & terverifikasi otomatis via Midtrans</small>
                    </div>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <i class="bi bi-shield-check me-1"></i>Aman & Terenkripsi
                </span>
            </div>

            <div class="p-3 px-4">
                <div class="d-flex flex-column gap-3" id="payment-method-group">
                    
                    <!-- KATEGORI 1: TRANSFER BANK (VIRTUAL ACCOUNT) -->
                    <label class="payment-method-box p-3 rounded-4 border d-flex align-items-start gap-3 cursor-pointer transition-all active-method" for="method-bank">
                        <div class="pt-1">
                            <input class="form-check-input mt-0 fs-5 flex-shrink-0 cursor-pointer" type="radio" name="payment_method" id="method-bank" value="BANK_TRANSFER" checked>
                        </div>
                        <div class="payment-method-icon bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                            <i class="bi bi-bank fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-dark fs-6">Transfer Bank (Virtual Account)</span>
                                <span class="badge bg-primary-subtle text-primary">Verifikasi Otomatis</span>
                            </div>
                            <p class="text-muted small mb-2">Bayar melalui Virtual Account bank pilihan Anda. Nomor VA diterbitkan otomatis tanpa perlu konfirmasi manual.</p>
                            <!-- Bank Logos / Badges -->
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <span class="badge bg-light text-dark border font-monospace">BCA VA</span>
                                <span class="badge bg-light text-dark border font-monospace">BNI VA</span>
                                <span class="badge bg-light text-dark border font-monospace">BRI VA</span>
                                <span class="badge bg-light text-dark border font-monospace">Mandiri VA</span>
                                <span class="badge bg-light text-dark border font-monospace">Permata VA</span>
                            </div>
                        </div>
                    </label>

                    <!-- KATEGORI 2: QRIS -->
                    <label class="payment-method-box p-3 rounded-4 border d-flex align-items-start gap-3 cursor-pointer transition-all" for="method-qris">
                        <div class="pt-1">
                            <input class="form-check-input mt-0 fs-5 flex-shrink-0 cursor-pointer" type="radio" name="payment_method" id="method-qris" value="QRIS">
                        </div>
                        <div class="payment-method-icon bg-success-subtle text-success rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                            <i class="bi bi-qr-code-scan fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-dark fs-6">QRIS</span>
                                <span class="badge bg-success-subtle text-success">Instan & Praktis</span>
                            </div>
                            <p class="text-muted small mb-2">Pembayaran praktis menggunakan aplikasi perbankan atau dompet digital apa pun yang mendukung QRIS nasional.</p>
                            <!-- QRIS Supported Apps -->
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <span class="badge bg-light text-dark border">GoPay</span>
                                <span class="badge bg-light text-dark border">ShopeePay</span>
                                <span class="badge bg-light text-dark border">BCA Mobile</span>
                                <span class="badge bg-light text-dark border">Livin Mandiri</span>
                                <span class="badge bg-light text-dark border">Semua QRIS</span>
                            </div>
                        </div>
                    </label>

                    <!-- KATEGORI 3: E-WALLET -->
                    <label class="payment-method-box p-3 rounded-4 border d-flex align-items-start gap-3 cursor-pointer transition-all" for="method-ewallet">
                        <div class="pt-1">
                            <input class="form-check-input mt-0 fs-5 flex-shrink-0 cursor-pointer" type="radio" name="payment_method" id="method-ewallet" value="EWALLET">
                        </div>
                        <div class="payment-method-icon bg-warning-subtle text-warning-emphasis rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px;">
                            <i class="bi bi-wallet2 fs-4"></i>
                        </div>
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fw-bold text-dark fs-6">E-Wallet</span>
                                <span class="badge bg-warning-subtle text-warning-emphasis">Langsung Terhubung</span>
                            </div>
                            <p class="text-muted small mb-2">Bayar langsung melalui aplikasi e-wallet pilihan Anda dengan konfirmasi instan di perangkat.</p>
                            <!-- E-Wallet Supported Apps -->
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <span class="badge bg-light text-dark border">GoPay</span>
                                <span class="badge bg-light text-dark border">ShopeePay</span>
                            </div>
                        </div>
                    </label>

                </div>
            </div>
        </div>

        <!-- 3. PETUNJUK PEMBAYARAN & KEAMANAN -->
        <div class="card-custom mb-4 p-4 bg-light rounded-4 border">
            <div class="d-flex align-items-start gap-3">
                <div class="text-primary fs-3">
                    <i class="bi bi-info-circle-fill"></i>
                </div>
                <div class="small text-muted">
                    <div class="fw-bold text-dark mb-1">Alur Pembayaran Seamless:</div>
                    <ul class="ps-3 mb-0">
                        <li>Pilih metode di atas, lalu tekan tombol <strong>Bayar Sekarang</strong>.</li>
                        <li>Jendela pembayaran resmi Midtrans akan muncul di layar Anda. Anda dapat memilih bank atau memindai QRIS secara langsung.</li>
                        <li>Status pembayaran akan diperbarui secara otomatis oleh server tanpa perlu konfirmasi manual atau upload struk.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. TOMBOL AKSI UTAMA DESKTOP -->
        <div class="d-flex flex-column gap-2 mb-4 d-none d-lg-flex">
            <button type="button" id="btn-pay-now"
                class="btn btn-primary w-100 d-flex justify-content-between align-items-center py-3 px-4 shadow rounded-3 fw-bold fs-6 transition-all">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-lock-fill fs-5"></i>
                    <span id="btn-pay-text">Bayar Sekarang</span>
                </span>
                <span class="font-monospace fs-5"><?= rupiah($booking['balance_due'] > 0 ? $booking['balance_due'] : $booking['grand_total']) ?></span>
            </button>

            <button type="button" id="btn-check-status" class="btn btn-outline-secondary w-100 py-2 d-none align-items-center justify-content-center gap-2 rounded-3">
                <i class="bi bi-arrow-clockwise"></i>
                <span>Periksa Status Pembayaran</span>
            </button>
        </div>

        <!-- KEMBALI -->
        <div class="text-center d-none d-lg-block">
            <a href="<?= site_url('account/bookings/' . $booking['invoice_no']) ?>"
                class="text-muted text-decoration-none small d-inline-flex align-items-center gap-1 hover-primary">
                <i class="bi bi-arrow-left"></i> Kembali ke Riwayat Pesanan
            </a>
        </div>

    </div>

    <!-- ========================================================= -->
    <!-- KOLOM KANAN: PAYMENT SUMMARY & STICKY SIDEBAR (COL-LG-5/4)-->
    <!-- ========================================================= -->
    <div class="col-lg-5 col-xl-4">
        <div class="sticky-top-summary" style="position: sticky; top: 24px;">

            <!-- A. CARD COUNTDOWN WAKTU BAYAR -->
            <?php if (!empty($secondsLeft)): ?>
            <div class="card-custom mb-3 p-3 bg-white shadow-sm border border-danger-subtle rounded-4" id="timer-container">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-danger fw-semibold d-flex align-items-center gap-1">
                        <i class="bi bi-alarm-fill"></i> Batas Waktu Bayar
                    </span>
                    <strong id="pay-timer" class="fs-4 text-danger fw-bold" style="font-variant-numeric: tabular-nums;"
                        data-left="<?= (int) $secondsLeft ?>">--:--</strong>
                </div>
                <div class="progress" style="height: 4px;">
                    <div class="progress-bar bg-danger progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%;" id="timer-progress-bar"></div>
                </div>
                <small class="text-muted d-block mt-2" style="font-size: 0.75rem;">
                    Selesaikan pembayaran sebelum batas waktu berakhir untuk mengamankan stok unit sewa Anda.
                </small>
            </div>
            <?php endif; ?>

            <!-- B. CARD RINGKASAN TAGIHAN & INVOICE -->
            <div class="card-custom mb-3 p-4 bg-white shadow-sm border rounded-4">
                <h6 class="fw-bold mb-3 d-flex align-items-center gap-2 text-dark border-bottom pb-2">
                    <i class="bi bi-receipt text-primary"></i> Rincian Tagihan
                </h6>

                <div class="d-flex justify-content-between align-items-center py-2">
                    <span class="text-muted small">No. Invoice</span>
                    <div class="d-flex align-items-center gap-1">
                        <strong class="font-monospace text-primary small"><?= esc($booking['invoice_no']) ?></strong>
                        <button type="button" class="btn btn-sm btn-link p-0 text-muted" title="Salin No. Invoice" onclick="navigator.clipboard.writeText('<?= esc($booking['invoice_no']) ?>'); alert('Nomor invoice disalin!');">
                            <i class="bi bi-copy" style="font-size: 0.8rem;"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-muted small">Status Booking</span>
                    <span id="booking-badge-container"><?= booking_status_badge($booking['status']) ?></span>
                </div>

                <div class="d-flex justify-content-between align-items-center py-1">
                    <span class="text-muted small">Status Pembayaran</span>
                    <span id="payment-badge-container"><?= payment_status_badge($booking['payment_status']) ?></span>
                </div>

                <hr class="my-3 text-muted opacity-25">

                <!-- Breakdown Biaya -->
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Subtotal Biaya Sewa</span>
                    <span class="text-dark fw-medium"><?= rupiah($booking['subtotal']) ?></span>
                </div>

                <?php if ((float)($booking['charge_total'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Biaya Tambahan / Layanan</span>
                    <span class="text-dark fw-medium">+<?= rupiah($booking['charge_total']) ?></span>
                </div>
                <?php endif; ?>

                <?php if ((float)($booking['deposit_total'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Deposit Keamanan</span>
                    <span class="text-dark fw-medium">+<?= rupiah($booking['deposit_total']) ?></span>
                </div>
                <?php endif; ?>

                <?php if ((float)($booking['discount_total'] ?? 0) > 0): ?>
                <div class="d-flex justify-content-between py-1 small text-success">
                    <span>Diskon Promosi</span>
                    <span>-<?= rupiah($booking['discount_total']) ?></span>
                </div>
                <?php endif; ?>

                <div class="p-3 bg-light rounded-3 mt-3 border">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-dark small">Total Pembayaran:</span>
                        <strong class="fs-4 text-primary fw-bold font-monospace" id="total-amount-display">
                            <?= rupiah($booking['balance_due'] > 0 ? $booking['balance_due'] : $booking['grand_total']) ?>
                        </strong>
                    </div>
                </div>
            </div>

            <!-- C. JAMINAN KEAMANAN & MIDTRANS PARTNER -->
            <div class="card-custom mb-3 p-3 bg-white shadow-sm border rounded-4 small">
                <div class="d-flex align-items-center gap-2 mb-2 text-dark fw-semibold">
                    <i class="bi bi-shield-check text-success fs-5"></i>
                    <span>Jaminan Pembayaran Resmi & Aman</span>
                </div>
                <p class="text-muted mb-2" style="font-size: 0.8rem; line-height: 1.4;">
                    Transaksi Anda diproses melalui gateway resmi berlisensi Bank Indonesia (Midtrans). Data terlindungi enkripsi 256-bit SSL.
                </p>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top text-muted" style="font-size: 0.75rem;">
                    <span><i class="bi bi-lock me-1"></i>256-Bit SSL</span>
                    <span><i class="bi bi-patch-check me-1"></i>Midtrans Verified</span>
                    <span><i class="bi bi-buildings me-1"></i>CV. OTW</span>
                </div>
            </div>

            <!-- D. BANTUAN OPERASIONAL -->
            <div class="text-center p-3 rounded-4 bg-light border small">
                <span class="text-muted d-block mb-1">Mengalami kendala saat bertransaksi?</span>
                <a href="https://wa.me/6289523586766?text=<?= urlencode('Halo Admin OTW Rental Universal, saya butuh bantuan untuk pembayaran invoice #' . $booking['invoice_no']) ?>"
                   target="_blank" rel="noopener" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-semibold">
                    <i class="bi bi-whatsapp me-1"></i> Hubungi Bantuan CS
                </a>
            </div>

        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- STICKY ACTION BAR UNTUK SMARTPHONE (MOBILE ONLY)          -->
<!-- ========================================================= -->
<div class="mobile-payment-bottom-bar d-lg-none fixed-bottom bg-white border-top shadow-lg p-3">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div>
            <span class="text-muted d-block" style="font-size: 0.75rem;">Total Tagihan</span>
            <strong class="fs-5 text-primary fw-bold font-monospace">
                <?= rupiah($booking['balance_due'] > 0 ? $booking['balance_due'] : $booking['grand_total']) ?>
            </strong>
        </div>
        <button type="button" id="btn-pay-now-mobile" class="btn btn-primary px-4 py-2 fw-bold rounded-pill shadow-sm flex-grow-1">
            <i class="bi bi-shield-lock me-1"></i> Bayar Sekarang
        </button>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL A: PEMBAYARAN BERHASIL (SUCCESS)                  -->
<!-- ======================================================= -->
<div class="modal fade" id="modalPaymentSuccess" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="mb-3">
                    <div class="mx-auto rounded-circle bg-success-subtle d-flex align-items-center justify-content-center pulse-animation" style="width: 88px; height: 88px;">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 3.2rem;"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-1">Pembayaran Berhasil!</h4>
                <p class="text-muted small mb-4">
                    Terima kasih! Pembayaran Anda telah berhasil diverifikasi oleh sistem. Booking rental Anda kini berstatus <strong>Dikonfirmasi</strong> dan sedang dipersiapkan oleh tim kami.
                </p>

                <!-- Rincian Kwitansi Singkat -->
                <div class="p-3 bg-light rounded-3 text-start small mb-4 border">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Nomor Invoice</span>
                        <strong class="font-monospace text-dark"><?= esc($booking['invoice_no']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Metode Pembayaran</span>
                        <strong class="text-dark" id="success-method">-</strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Waktu Pembayaran</span>
                        <span class="text-dark" id="success-time">-</span>
                    </div>
                    <div class="d-flex justify-content-between py-1 border-top mt-1 pt-1">
                        <span class="fw-bold text-dark">Nominal Pembayaran</span>
                        <strong class="text-success fw-bold font-monospace fs-6" id="success-amount">
                            <?= rupiah($booking['balance_due'] > 0 ? $booking['balance_due'] : $booking['grand_total']) ?>
                        </strong>
                    </div>
                    <div class="text-center mt-2">
                        <span class="badge bg-success px-3 py-1"><i class="bi bi-patch-check-fill me-1"></i>LUNAS</span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2">
                    <a href="<?= site_url('account/bookings/' . $booking['invoice_no']) ?>" class="btn btn-primary py-2 fw-semibold rounded-3">
                        <i class="bi bi-eye me-1"></i> Lihat Detail Booking
                    </a>
                    <a href="<?= site_url('account/bookings/' . $booking['invoice_no'] . '/print') ?>" target="_blank" class="btn btn-outline-secondary py-2 rounded-3">
                        <i class="bi bi-printer me-1"></i> Cetak Invoice Resmi
                    </a>
                    <a href="<?= site_url('account') ?>" class="btn btn-link text-muted py-1 small text-decoration-none">
                        Kembali ke Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL B: MENUNGGU PEMBAYARAN (PENDING)                  -->
<!-- ======================================================= -->
<div class="modal fade" id="modalPaymentPending" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="mb-3">
                    <div class="mx-auto rounded-circle bg-warning-subtle d-flex align-items-center justify-content-center" style="width: 88px; height: 88px;">
                        <i class="bi bi-hourglass-split text-warning" style="font-size: 3rem;"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-1">Menunggu Pembayaran</h4>
                <p class="text-muted small mb-4">
                    Transaksi berhasil dibuat. Silakan selesaikan pembayaran sesuai instruksi pada aplikasi bank atau dompet digital Anda.
                </p>

                <div class="p-3 bg-light rounded-3 text-start small mb-4 border">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Nomor Invoice</span>
                        <strong class="font-monospace text-dark"><?= esc($booking['invoice_no']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Total Tagihan</span>
                        <strong class="text-primary font-monospace"><?= rupiah($booking['balance_due'] > 0 ? $booking['balance_due'] : $booking['grand_total']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Status</span>
                        <span class="badge bg-warning text-dark">Menunggu Pembayaran</span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-2">
                    <button type="button" id="btn-reopen-snap" class="btn btn-primary py-2 fw-semibold rounded-3">
                        <i class="bi bi-wallet-fill me-1"></i> Lanjutkan Pembayaran
                    </button>
                    <button type="button" id="btn-modal-check-status" class="btn btn-outline-primary py-2 rounded-3">
                        <i class="bi bi-arrow-clockwise me-1"></i> Periksa Status
                    </button>
                    <a href="<?= site_url('account/bookings') ?>" class="btn btn-link text-muted py-1 small text-decoration-none">
                        Kembali ke Riwayat Booking
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL C: PEMBAYARAN TIDAK BERHASIL (FAILED)             -->
<!-- ======================================================= -->
<div class="modal fade" id="modalPaymentFailed" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="mb-3">
                    <div class="mx-auto rounded-circle bg-danger-subtle d-flex align-items-center justify-content-center" style="width: 88px; height: 88px;">
                        <i class="bi bi-x-circle-fill text-danger" style="font-size: 3.2rem;"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-1">Pembayaran Tidak Berhasil</h4>
                <p class="text-muted small mb-4" id="failed-reason-text">
                    Pembayaran belum berhasil diproses. Silakan periksa saldo atau metode pembayaran Anda lalu coba kembali.
                </p>

                <div class="d-flex flex-column gap-2">
                    <button type="button" class="btn btn-primary py-2 fw-semibold rounded-3" data-bs-dismiss="modal" onclick="triggerRetryPay()">
                        <i class="bi bi-arrow-repeat me-1"></i> Coba Bayar Kembali
                    </button>
                    <a href="<?= site_url('account/bookings/' . $booking['invoice_no']) ?>" class="btn btn-outline-secondary py-2 rounded-3">
                        Lihat Detail Invoice
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL D: WAKTU PEMBAYARAN HABIS (EXPIRED)               -->
<!-- ======================================================= -->
<div class="modal fade" id="modalPaymentExpired" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="mb-3">
                    <div class="mx-auto rounded-circle bg-secondary-subtle d-flex align-items-center justify-content-center" style="width: 88px; height: 88px;">
                        <i class="bi bi-clock-history text-secondary" style="font-size: 3.2rem;"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-1">Masa Pembayaran Berakhir</h4>
                <p class="text-muted small mb-4">
                    Batas waktu pembayaran untuk transaksi ini telah berakhir. Booking telah dibatalkan secara otomatis oleh sistem agar unit dapat disewa oleh pelanggan lain.
                </p>

                <div class="d-flex flex-column gap-2">
                    <a href="<?= site_url('katalog') ?>" class="btn btn-primary py-2 fw-semibold rounded-3">
                        <i class="bi bi-bag-plus me-1"></i> Buat Booking Baru
                    </a>
                    <a href="<?= site_url('account/bookings') ?>" class="btn btn-outline-secondary py-2 rounded-3">
                        Kembali ke Riwayat Booking
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL E: PEMBAYARAN DIBATALKAN / DITUTUP (CANCELLED)   -->
<!-- ======================================================= -->
<div class="modal fade" id="modalPaymentCancelled" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-body text-center p-4 p-md-5">
                <div class="mb-3">
                    <div class="mx-auto rounded-circle bg-warning-subtle d-flex align-items-center justify-content-center" style="width: 88px; height: 88px;">
                        <i class="bi bi-exclamation-triangle text-warning" style="font-size: 3rem;"></i>
                    </div>
                </div>
                <h4 class="fw-bold text-dark mb-1">Pembayaran Belum Diselesaikan</h4>
                <p class="text-muted small mb-4">
                    Jendela pembayaran ditutup sebelum transaksi rampung. Anda dapat melanjutkan pembayaran kapan saja sebelum batas waktu berakhir.
                </p>

                <div class="d-flex flex-column gap-2">
                    <button type="button" class="btn btn-primary py-2 fw-semibold rounded-3" data-bs-dismiss="modal" onclick="triggerRetryPay()">
                        Lanjutkan Pembayaran
                    </button>
                    <a href="<?= site_url('account/bookings/' . $booking['invoice_no']) ?>" class="btn btn-outline-secondary py-2 rounded-3">
                        Kembali ke Detail Booking
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODAL F: MEMERIKSA STATUS PEMBAYARAN (CHECKING)         -->
<!-- ======================================================= -->
<div class="modal fade" id="modalPaymentChecking" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg rounded-4 text-center p-4">
            <div class="spinner-border text-primary mx-auto mb-3" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <h6 class="fw-bold text-dark mb-1">Memeriksa Status</h6>
            <p class="text-muted small mb-0">Sedang memverifikasi ke server Midtrans...</p>
        </div>
    </div>
</div>

<!-- STYLING CSS SPESIFIK UNTUK REDESIGN PEMBAYARAN -->
<style>
.cursor-pointer { cursor: pointer; }
.transition-all { transition: all 0.25s ease-in-out; }

/* Payment Method Selection Card */
.payment-method-box {
    background-color: #ffffff;
    border: 1.5px solid #e2e8f0 !important;
    position: relative;
}
.payment-method-box:hover {
    border-color: #2563eb !important;
    background-color: #f8fafc;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
}
.payment-method-box.active-method {
    border-color: #2563eb !important;
    background-color: #eff6ff;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.12);
}

/* Border dashed between items */
.border-bottom-dashed {
    border-bottom: 1px dashed #e2e8f0;
}
.border-bottom-dashed:last-child {
    border-bottom: none;
}

/* Hover link */
.hover-primary:hover { color: #2563eb !important; }

/* Pulse animation for success checkmark */
@keyframes pulseGreen {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
    70% { transform: scale(1); box-shadow: 0 0 0 12px rgba(34, 197, 94, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
}
.pulse-animation {
    animation: pulseGreen 2s infinite ease-in-out;
}

/* Mobile sticky action bar */
.mobile-payment-bottom-bar {
    z-index: 1040;
    box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.08);
}
</style>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- MIDTRANS SNAP JS SDK RESMI -->
<script src="<?= esc($snapJsUrl) ?>" data-client-key="<?= esc($clientKey) ?>"></script>

<script>
(function() {
    'use strict';

    const invoiceNo = <?= json_encode($booking['invoice_no']) ?>;
    const snapTokenUrl = <?= json_encode(site_url('/track/' . $booking['invoice_no'] . '/payment/snap-token')) ?>;
    const checkStatusUrl = <?= json_encode(site_url('/track/' . $booking['invoice_no'] . '/payment/check-status')) ?>;
    const finishUrl = <?= json_encode(site_url('/track/' . $booking['invoice_no'] . '/payment/finish')) ?>;
    const csrfTokenName = <?= json_encode(csrf_token()) ?>;

    let isProcessing = false;
    let activeSnapToken = <?= json_encode($existingSnapToken ?? null) ?>;
    let activeOrderId = <?= json_encode($existingOrderId ?? null) ?>;
    let timerInterval = null;

    // Elements
    const payTimer = document.getElementById('pay-timer');
    const timerProgressBar = document.getElementById('timer-progress-bar');
    const btnPayNow = document.getElementById('btn-pay-now');
    const btnPayNowMobile = document.getElementById('btn-pay-now-mobile');
    const btnPayText = document.getElementById('btn-pay-text');
    const btnCheckStatus = document.getElementById('btn-check-status');
    const btnReopenSnap = document.getElementById('btn-reopen-snap');
    const btnModalCheckStatus = document.getElementById('btn-modal-check-status');

    // Modals
    const modalSuccess = new bootstrap.Modal(document.getElementById('modalPaymentSuccess'));
    const modalPending = new bootstrap.Modal(document.getElementById('modalPaymentPending'));
    const modalFailed = new bootstrap.Modal(document.getElementById('modalPaymentFailed'));
    const modalExpired = new bootstrap.Modal(document.getElementById('modalPaymentExpired'));
    const modalCancelled = new bootstrap.Modal(document.getElementById('modalPaymentCancelled'));
    const modalChecking = new bootstrap.Modal(document.getElementById('modalPaymentChecking'));

    // 1. Radio Selection Styling Effect
    const methodBoxes = document.querySelectorAll('.payment-method-box');
    methodBoxes.forEach(box => {
        const radio = box.querySelector('input[type="radio"]');
        box.addEventListener('click', () => {
            methodBoxes.forEach(b => b.classList.remove('active-method'));
            box.classList.add('active-method');
            radio.checked = true;
        });
    });

    // 2. Real-Time Countdown Timer Berbasis Database
    if (payTimer) {
        let leftSeconds = parseInt(payTimer.dataset.left, 10) || 0;
        const initialSeconds = Math.max(leftSeconds, 1);

        function updateTimerDisplay() {
            if (leftSeconds <= 0) {
                payTimer.textContent = '00:00';
                if (timerProgressBar) timerProgressBar.style.width = '0%';
                clearInterval(timerInterval);
                onTimerExpire();
                return;
            }

            const minutes = Math.floor(leftSeconds / 60);
            const seconds = leftSeconds % 60;
            payTimer.textContent = String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');

            if (timerProgressBar) {
                const percent = Math.min(100, Math.max(0, (leftSeconds / initialSeconds) * 100));
                timerProgressBar.style.width = percent + '%';
            }

            leftSeconds--;
        }

        updateTimerDisplay();
        timerInterval = setInterval(updateTimerDisplay, 1000);
    }

    function onTimerExpire() {
        // Cek status ke backend sebelum menampilkan expired
        checkPaymentStatus(false, (isPaid, paymentStatus) => {
            if (!isPaid) {
                if (btnPayNow) {
                    btnPayNow.disabled = true;
                    btnPayNow.style.opacity = '0.6';
                }
                if (btnPayNowMobile) {
                    btnPayNowMobile.disabled = true;
                    btnPayNowMobile.style.opacity = '0.6';
                }
                modalExpired.show();
            }
        });
    }

    // 3. Tombol Bayar Sekarang Click Handler (Desktop & Mobile)
    function handlePayClick(e) {
        if (e) e.preventDefault();
        if (isProcessing) return;

        const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'BANK_TRANSFER';
        requestSnapToken(selectedMethod);
    }

    if (btnPayNow) btnPayNow.addEventListener('click', handlePayClick);
    if (btnPayNowMobile) btnPayNowMobile.addEventListener('click', handlePayClick);

    // 4. Request Snap Token via AJAX
    function requestSnapToken(methodCategory) {
        isProcessing = true;
        setButtonLoading(true);

        const formData = new FormData();
        formData.append('payment_method', methodCategory);
        formData.append(csrfTokenName, getCsrfHash());

        fetch(snapTokenUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(response => {
            refreshCsrfToken(response);
            return response.json().then(data => ({ status: response.status, body: data }));
        })
        .then(({ status, body }) => {
            isProcessing = false;
            setButtonLoading(false);

            if (status === 200 && body.snap_token) {
                activeSnapToken = body.snap_token;
                activeOrderId = body.order_id;
                openMidtransSnap(body.snap_token);
            } else if (body.code === 'ALREADY_PAID') {
                showSuccessModal({
                    method: 'Midtrans Online',
                    amount: body.gross_amount || '',
                    paid_at: new Date().toLocaleString('id-ID')
                });
            } else if (body.code === 'EXPIRED') {
                modalExpired.show();
            } else {
                document.getElementById('failed-reason-text').textContent = body.message || 'Gagal memproses pembayaran ke Midtrans.';
                modalFailed.show();
            }
        })
        .catch(err => {
            isProcessing = false;
            setButtonLoading(false);
            console.error('Snap token error:', err);
            document.getElementById('failed-reason-text').textContent = 'Terjadi gangguan jaringan saat menghubungi server Midtrans.';
            modalFailed.show();
        });
    }

    // 5. Buka Midtrans Snap Popup
    function openMidtransSnap(token) {
        if (!window.snap) {
            alert('Midtrans Snap SDK gagal dimuat. Silakan periksa koneksi internet Anda.');
            return;
        }

        window.snap.pay(token, {
            onSuccess: function(result) {
                console.log('Midtrans Snap onSuccess:', result);
                notifyBackendFinish(result.order_id || activeOrderId);
            },
            onPending: function(result) {
                console.log('Midtrans Snap onPending:', result);
                showPendingState();
            },
            onError: function(result) {
                console.error('Midtrans Snap onError:', result);
                document.getElementById('failed-reason-text').textContent = result.status_message || 'Pembayaran ditolak atau terjadi kesalahan pada provider.';
                modalFailed.show();
            },
            onClose: function() {
                console.log('Customer closed Midtrans Snap popup.');
                checkPaymentStatus(false, (isPaid) => {
                    if (!isPaid) {
                        showPendingState();
                        modalCancelled.show();
                    }
                });
            }
        });
    }

    function showPendingState() {
        if (btnCheckStatus) {
            btnCheckStatus.classList.remove('d-none');
            btnCheckStatus.classList.add('d-flex');
        }
        modalPending.show();
    }

    // 6. Konfirmasi Finish ke Backend
    function notifyBackendFinish(orderId) {
        modalChecking.show();

        const formData = new FormData();
        formData.append('order_id', orderId || '');
        formData.append(csrfTokenName, getCsrfHash());

        fetch(finishUrl, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => {
            refreshCsrfToken(res);
            return res.json();
        })
        .then(data => {
            modalChecking.hide();
            if (data.is_paid || data.payment_status === 'PAID') {
                clearInterval(timerInterval);
                showSuccessModal(data.data || {});
            } else if (data.payment_status === 'PENDING') {
                modalPending.show();
            } else {
                modalChecking.hide();
            }
        })
        .catch(err => {
            modalChecking.hide();
            console.error('Finish verify error:', err);
            checkPaymentStatus(true);
        });
    }

    // 7. Cek Status Pembayaran ke Backend
    function checkPaymentStatus(showFeedback, callback) {
        if (showFeedback) modalChecking.show();

        fetch(checkStatusUrl, {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(data => {
            if (showFeedback) modalChecking.hide();

            if (data.is_paid || data.payment_status === 'PAID') {
                clearInterval(timerInterval);
                showSuccessModal(data.data || {});
                if (callback) callback(true, 'PAID');
            } else if (data.payment_status === 'EXPIRED') {
                modalExpired.show();
                if (callback) callback(false, 'EXPIRED');
            } else {
                if (showFeedback) {
                    alert('Status transaksi saat ini: ' + (data.message || 'Menunggu Pembayaran.'));
                }
                if (callback) callback(false, data.payment_status);
            }
        })
        .catch(err => {
            if (showFeedback) modalChecking.hide();
            console.error('Check status error:', err);
            if (callback) callback(false, 'ERROR');
        });
    }

    // 8. Tampilkan Modal Sukses dengan Data Nyata
    function showSuccessModal(detail) {
        if (document.getElementById('timer-container')) {
            document.getElementById('timer-container').style.display = 'none';
        }

        document.getElementById('success-method').textContent = detail.method || 'Midtrans Online';
        document.getElementById('success-time').textContent = detail.paid_at || new Date().toLocaleString('id-ID');

        modalPending.hide();
        modalCancelled.hide();
        modalFailed.hide();
        modalSuccess.show();
    }

    function setButtonLoading(loading) {
        if (loading) {
            if (btnPayNow) {
                btnPayNow.disabled = true;
                btnPayText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menghubungkan Midtrans...';
            }
            if (btnPayNowMobile) {
                btnPayNowMobile.disabled = true;
                btnPayNowMobile.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
            }
        } else {
            if (btnPayNow) {
                btnPayNow.disabled = false;
                btnPayText.textContent = 'Bayar Sekarang';
            }
            if (btnPayNowMobile) {
                btnPayNowMobile.disabled = false;
                btnPayNowMobile.innerHTML = '<i class="bi bi-shield-lock me-1"></i> Bayar Sekarang';
            }
        }
    }

    // Helper CSRF
    function refreshCsrfToken(response) {
        const token = response.headers.get('X-CSRF-TOKEN');
        const input = document.querySelector(`input[name="${csrfTokenName}"]`);
        if (token && input) input.value = token;
    }

    function getCsrfHash() {
        const input = document.querySelector(`input[name="${csrfTokenName}"]`);
        return input ? input.value : '';
    }

    // Event listeners tombol periksa status
    if (btnCheckStatus) {
        btnCheckStatus.addEventListener('click', () => checkPaymentStatus(true));
    }
    if (btnModalCheckStatus) {
        btnModalCheckStatus.addEventListener('click', () => checkPaymentStatus(true));
    }
    if (btnReopenSnap) {
        btnReopenSnap.addEventListener('click', () => {
            modalPending.hide();
            if (activeSnapToken) {
                openMidtransSnap(activeSnapToken);
            } else {
                handlePayClick();
            }
        });
    }

    window.triggerRetryPay = function() {
        setTimeout(() => {
            handlePayClick();
        }, 300);
    };

})();
</script>
<?= $this->endSection() ?>
