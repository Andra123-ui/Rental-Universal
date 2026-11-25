<?= $this->extend('customer/layouts/main') ?>

<?= $this->section('content') ?>

<style>
    /* ============================================================
       CUSTOM IDENTITY DOCUMENT STYLES (PREMIUM THEME)
    ============================================================ */
    :root {
        --theme-dark: #1E293B;
        /* Dark Slate */
        --theme-primary: #10B981;
        /* Emerald Green */
        --theme-primary-hover: #059669;
        --theme-bg-light: #F8FAFC;
        --theme-border: #E2E8F0;
        --theme-text-muted: #64748B;
        --theme-danger: #EF4444;
        --theme-warning: #F59E0B;
    }

    /* Card Base */
    .doc-card {
        background: #FFFFFF;
        border: 1px solid var(--theme-border);
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
        overflow: hidden;
        transition: all 0.3s ease;
        margin-bottom: 1.5rem;
    }

    .doc-card:hover {
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.025);
    }

    .doc-card-header {
        background: var(--theme-dark);
        color: #FFFFFF;
        padding: 1.25rem 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    /* List Item Document */
    .doc-item {
        border: 1px solid var(--theme-border);
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        background: var(--theme-bg-light);
        transition: all 0.2s ease;
        position: relative;
        overflow: hidden;
    }

    .doc-item:hover {
        border-color: var(--theme-primary);
        background: #FFFFFF;
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.08);
    }

    /* Badge untuk Tipe Dokumen */
    .badge-doc-type {
        background: var(--theme-dark);
        color: #fff;
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
        border-radius: 6px;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    /* Status Verifikasi */
    .status-badge {
        padding: 0.4rem 0.8rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    .status-verified {
        background: #D1FAE5;
        color: #065F46;
    }

    .status-pending {
        background: #FEF3C7;
        color: #92400E;
    }

    .status-rejected {
        background: #FEE2E2;
        color: #991B1B;
    }

    /* Form Controls (Floating Label Style) */
    .form-floating-custom {
        position: relative;
        margin-bottom: 1.25rem;
    }

    .form-floating-custom .form-control,
    .form-floating-custom .form-select {
        height: 56px;
        border-radius: 12px;
        border: 1.5px solid var(--theme-border);
        padding: 1rem 1rem;
        font-size: 0.95rem;
        background-color: var(--theme-bg-light);
        transition: all 0.2s ease;
        box-shadow: none;
    }

    .form-floating-custom .form-control:focus,
    .form-floating-custom .form-select:focus {
        border-color: var(--theme-primary);
        background-color: #FFFFFF;
        box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.1);
    }

    .form-floating-custom label {
        position: absolute;
        top: -10px;
        left: 12px;
        background: #FFFFFF;
        padding: 0 6px;
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--theme-text-muted);
        z-index: 2;
        letter-spacing: 0.5px;
        text-transform: uppercase;
    }

    .form-floating-custom .form-control:focus+label,
    .form-floating-custom .form-select:focus+label {
        color: var(--theme-primary);
    }

    /* Buttons */
    .btn-theme-primary {
        background-color: var(--theme-primary);
        color: #FFFFFF;
        border-radius: 12px;
        padding: 0.75rem 2rem;
        font-weight: 600;
        border: none;
        transition: all 0.3s ease;
    }

    .btn-theme-primary:hover {
        background-color: var(--theme-primary-hover);
        color: #FFFFFF;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    }

    .btn-theme-outline {
        border: 1.5px solid var(--theme-border);
        color: var(--theme-dark);
        border-radius: 8px;
        padding: 0.5rem 1rem;
        font-weight: 600;
        font-size: 0.85rem;
        transition: all 0.2s ease;
        background: #FFFFFF;
    }

    .btn-theme-outline:hover {
        background-color: var(--theme-bg-light);
        border-color: var(--theme-dark);
    }

    /* Empty State */
    .empty-state-custom {
        text-align: center;
        padding: 3rem 1.5rem;
        background: var(--theme-bg-light);
        border: 1px dashed var(--theme-border);
        border-radius: 12px;
    }

    .empty-state-custom i {
        font-size: 3.5rem;
        color: #CBD5E1;
        margin-bottom: 1rem;
        display: block;
    }
</style>

<div class="row g-4">
    <!-- Left Column: Upload Form & Existing Documents -->
    <div class="col-lg-8">

        <!-- 1. Existing Documents List -->
        <div class="doc-card">
            <div class="doc-card-header">
                <h5 class="mb-0 fw-bold"><i class="bi bi-folder-check me-2"></i>Dokumen Identitas Tersimpan</h5>
                <span class="badge bg-white text-dark rounded-pill px-3">
                    <?= count($documents) ?> Berkas
                </span>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($documents)): ?>
                    <?php foreach ($documents as $doc): ?>
                        <div class="doc-item">
                            <div
                                class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-3">
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge-doc-type">
                                        <?= esc($doc['document_type']) ?>
                                    </span>
                                    <span class="font-monospace fw-bold fs-5 text-dark">
                                        <?= esc(mask_text($doc['document_number'], 4, 4)) ?>
                                    </span>
                                </div>
                                <div>
                                    <?php
                                    $statusClass = 'status-pending';
                                    if ($doc['verification_status'] === 'VERIFIED')
                                        $statusClass = 'status-verified';
                                    if ($doc['verification_status'] === 'REJECTED')
                                        $statusClass = 'status-rejected';
                                    ?>
                                    <span class="status-badge <?= $statusClass ?>">
                                        <i class="bi bi-shield-check"></i>
                                        <?= esc($doc['verification_status']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="row g-2 small text-muted mb-3 p-3 rounded" style="background: rgba(0,0,0,0.02);">
                                <div class="col-sm-6">
                                    <i class="bi bi-calendar-event me-1 text-primary"></i> Masa Berlaku:
                                    <strong class="text-dark">
                                        <?= !empty($doc['expires_at']) ? format_date_short($doc['expires_at']) : 'Seumur Hidup' ?>
                                    </strong>
                                </div>
                                <div class="col-sm-6">
                                    <i class="bi bi-clock-history me-1 text-primary"></i> Diunggah:
                                    <span class="text-dark">
                                        <?= format_datetime($doc['created_at']) ?>
                                    </span>
                                </div>
                            </div>

                            <?php if ($doc['verification_status'] === 'REJECTED' && !empty($doc['reject_reason'])): ?>
                                <div class="alert alert-danger p-3 small mb-3 d-flex align-items-start gap-2 border-0 shadow-sm"
                                    style="background: #FEF2F2; color: #991B1B; border-radius: 8px;">
                                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                                    <div>
                                        <strong>Ditolak:</strong>
                                        <?= esc($doc['reject_reason']) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($doc['notes'])): ?>
                                <div class="small text-muted mb-3 fst-italic">
                                    <i class="bi bi-chat-left-text me-1"></i> Catatan:
                                    <?= esc($doc['notes']) ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex align-items-center gap-2 pt-3 border-top border-light">
                                <a href="<?= site_url('account/identity-documents/file/' . $doc['id']) ?>" target="_blank"
                                    class="btn btn-theme-outline d-inline-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-text text-primary"></i> Lihat File
                                </a>

                                <form action="<?= site_url('account/identity-documents/delete/' . $doc['id']) ?>" method="post"
                                    class="ms-auto"
                                    onsubmit="return confirm('Apakah Anda yakin ingin menghapus dokumen ini? Tindakan ini tidak dapat dibatalkan.')">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-2"
                                        style="border-radius: 8px;">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state-custom">
                        <i class="bi bi-folder-x"></i>
                        <h5 class="fw-bold mb-2 text-dark">Belum Ada Dokumen</h5>
                        <p class="text-muted small mb-0">Silakan unggah foto KTP, SIM, atau Paspor menggunakan formulir di
                            bawah ini untuk memulai verifikasi.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2. Form Upload / Ganti Dokumen -->
        <div class="doc-card">
            <div class="doc-card-header">
                <h5 class="mb-0 fw-bold"><i class="bi bi-cloud-arrow-up me-2"></i>Unggah Dokumen Baru</h5>
            </div>
            <div class="card-body p-4 p-md-5">
                <form action="<?= site_url('account/identity-documents/upload') ?>" method="post"
                    enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <div class="row g-4">
                        <!-- Jenis Dokumen -->
                        <div class="col-md-6">
                            <div class="form-floating-custom">
                                <select name="document_type" id="document_type"
                                    class="form-select <?= session('errors.document_type') ? 'is-invalid' : '' ?>"
                                    required>
                                    <option value="" disabled <?= old('document_type') ? '' : 'selected' ?>>Pilih Dokumen
                                    </option>
                                    <?php foreach ($docTypes as $key => $lbl): ?>
                                        <option value="<?= esc($key) ?>" <?= old('document_type') === $key ? 'selected' : '' ?>
                                            >
                                            <?= esc($lbl) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <label for="document_type">Jenis Dokumen <span class="text-danger">*</span></label>
                                <?php if (session('errors.document_type')): ?>
                                    <div class="invalid-feedback d-block">
                                        <?= session('errors.document_type') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Nomor Identitas -->
                        <div class="col-md-6">
                            <div class="form-floating-custom">
                                <input type="text" name="document_number" id="document_number"
                                    class="form-control <?= session('errors.document_number') ? 'is-invalid' : '' ?>"
                                    value="<?= old('document_number') ?>" required minlength="5" maxlength="100"
                                    placeholder="Nomor Identitas">
                                <label for="document_number">Nomor Identitas <span class="text-danger">*</span></label>
                                <?php if (session('errors.document_number')): ?>
                                    <div class="invalid-feedback d-block">
                                        <?= session('errors.document_number') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Masa Berlaku -->
                        <div class="col-md-6">
                            <div class="form-floating-custom">
                                <input type="date" name="expires_at" id="expires_at" class="form-control"
                                    value="<?= old('expires_at') ?>" placeholder="Masa Berlaku">
                                <label for="expires_at">Masa Berlaku (Opsional)</label>
                            </div>
                        </div>

                        <!-- Upload File -->
                        <div class="col-md-6">
                            <div class="form-floating-custom">
                                <input type="file" name="doc_file" id="doc_file"
                                    class="form-control <?= session('errors.doc_file') ? 'is-invalid' : '' ?>"
                                    accept="image/jpeg,image/png,image/webp,application/pdf" required
                                    style="padding-top: 1.2rem;">
                                <label for="doc_file">File Dokumen (JPG/PNG/PDF) <span
                                        class="text-danger">*</span></label>
                                <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">Maksimal ukuran file:
                                    4 MB.</small>
                                <?php if (session('errors.doc_file')): ?>
                                    <div class="invalid-feedback d-block">
                                        <?= session('errors.doc_file') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="col-12">
                            <div class="form-floating-custom">
                                <input type="text" name="document_notes" id="document_notes" class="form-control"
                                    value="<?= old('document_notes') ?>" maxlength="255" placeholder="Catatan Tambahan">
                                <label for="document_notes">Catatan Tambahan (Opsional)</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                        <button type="submit" class="btn btn-theme-primary">
                            <i class="bi bi-upload me-2"></i> Kirim Dokumen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Security Notice & Help -->
    <div class="col-lg-4">

        <!-- Security Notice -->
        <div class="doc-card p-4" style="background: var(--theme-dark); color: #FFFFFF;">
            <h6 class="fw-bold mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock-fill" style="color: var(--theme-primary); font-size: 1.2rem;"></i>
                <span>Privasi Terjamin</span>
            </h6>
            <p class="small mb-3" style="color: #94A3B8; line-height: 1.6;">
                Keamanan data Anda adalah prioritas utama kami:
            </p>
            <ul class="ps-3 small mb-0" style="color: #CBD5E1; font-size: 0.825rem; line-height: 1.8;">
                <li class="mb-2">Dokumen disimpan di *private server* (tidak dapat diakses publik).</li>
                <li class="mb-2">Nomor identitas disamarkan (*masked*) di tampilan antarmuka.</li>
                <li class="mb-2">Hanya staf verifikasi berwenang yang dapat melihat file asli.</li>
                <li>Dokumen murni digunakan untuk syarat serah-terima unit sewa.</li>
            </ul>
        </div>

        <!-- Help Card -->
        <div class="doc-card p-4">
            <h6 class="fw-bold mb-3 d-flex align-items-center gap-2 text-dark">
                <i class="bi bi-headset" style="color: var(--theme-primary); font-size: 1.2rem;"></i>
                <span>Butuh Bantuan?</span>
            </h6>
            <p class="text-muted small mb-4" style="line-height: 1.6;">
                Jika verifikasi identitas Anda membutuhkan percepatan (mendesak) sebelum jadwal rental, silakan hubungi
                tim CS kami.
            </p>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $business['phone'] ?? '') ?>?text=Halo%20Rental%20Universal,%20saya%20ingin%20menanyakan%20status%20verifikasi%20identitas%20saya."
                target="_blank" rel="noopener"
                class="btn w-100 fw-bold d-flex align-items-center justify-content-center gap-2"
                style="background: #E8F5E9; color: #2E7D32; border-radius: 12px; padding: 0.75rem;">
                <i class="bi bi-whatsapp fs-5"></i> Hubungi Tim Verifikasi
            </a>
        </div>

    </div>
</div>

<?= $this->endSection() ?>