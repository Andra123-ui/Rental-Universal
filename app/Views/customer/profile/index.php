<?= $this->extend('customer/layouts/main') ?>

<?= $this->section('content') ?>

<?php
$custName = trim((string) ($customer['name'] ?? ''));
$custPhone = $customerAccount['login_phone'] ?? ($customer['phone'] ?? '-');
$custEmail = $customer['email'] ?? '';
$custAddress = $customer['address'] ?? '';
$emergencyName = $customer['emergency_contact_name'] ?? '';
$emergencyPhone = $customer['emergency_contact_phone'] ?? '';
$notes = $customer['notes'] ?? '';
$photoUrl = !empty($customer['profile_photo']) ? base_url('account/profile/photo') : null;
$docStatus = $latestDocument['verification_status'] ?? 'UNVERIFIED';
?>

<style>
    /* ============================================================
       CUSTOM PROFILE STYLES (PREMIUM THEME)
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
    }

    /* Card Base */
    .profile-card {
        background: #FFFFFF;
        border: 1px solid var(--theme-border);
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
        overflow: hidden;
        transition: all 0.3s ease;
    }

    .profile-card:hover {
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.025);
    }

    .profile-card-header {
        background: var(--theme-dark);
        color: #FFFFFF;
        padding: 1.25rem 1.5rem;
        border-bottom: none;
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

    .form-floating-custom textarea.form-control {
        height: auto;
        min-height: 100px;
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
    .form-floating-custom .form-control:not(:placeholder-shown)+label {
        color: var(--theme-primary);
    }

    /* Input Readonly */
    .form-control[readonly] {
        background-color: #F1F5F9 !important;
        border-color: #CBD5E1;
        color: #475569;
        cursor: not-allowed;
    }

    /* Avatar Upload Area */
    .avatar-upload-wrapper {
        position: relative;
        width: 120px;
        height: 120px;
        margin: 0 auto;
    }

    .avatar-preview {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid #FFFFFF;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        background-color: var(--theme-bg-light);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--theme-primary);
    }

    .avatar-edit-btn {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 36px;
        height: 36px;
        background: var(--theme-dark);
        color: #FFFFFF;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 3px solid #FFFFFF;
        transition: all 0.2s;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
    }

    .avatar-edit-btn:hover {
        background: var(--theme-primary);
        transform: scale(1.1);
    }

    .avatar-edit-btn input[type="file"] {
        position: absolute;
        width: 100%;
        height: 100%;
        opacity: 0;
        cursor: pointer;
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
        border-radius: 12px;
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        transition: all 0.2s ease;
        background: #FFFFFF;
    }

    .btn-theme-outline:hover {
        background-color: var(--theme-bg-light);
        border-color: var(--theme-dark);
    }

    /* Sidebar Widgets */
    .widget-title {
        font-size: 0.85rem;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 1px;
        color: var(--theme-text-muted);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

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

    .status-unverified {
        background: #FEE2E2;
        color: #991B1B;
    }
</style>

<div class="row g-4">
    <!-- Left Column: Profile Form -->
    <div class="col-lg-8">
        <div class="profile-card">
            <div class="profile-card-header d-flex align-items-center justify-content-between">
                <h5 class="mb-0 fw-bold"><i class="bi bi-person-badge me-2"></i>Informasi Data Pribadi</h5>
                <span class="badge bg-white text-dark rounded-pill px-3">Profil Pelanggan</span>
            </div>

            <div class="card-body p-4 p-md-5">
                <form action="<?= site_url('account/profile/update') ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>

                    <!-- Foto Profil Section -->
                    <div class="text-center mb-5 pb-4 border-bottom">
                        <div class="avatar-upload-wrapper">
                            <?php if ($photoUrl): ?>
                                <img src="<?= $photoUrl ?>" alt="<?= esc($custName) ?>" class="avatar-preview">
                            <?php else: ?>
                                <div class="avatar-preview">
                                    <?= esc(strtoupper(mb_substr($custName ?: 'U', 0, 1))) ?>
                                </div>
                            <?php endif; ?>
                            <label class="avatar-edit-btn" title="Ganti Foto Profil">
                                <i class="bi bi-camera-fill"></i>
                                <input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp">
                            </label>
                        </div>
                        <div class="mt-3">
                            <h6 class="fw-bold mb-1">
                                <?= esc($custName ?: 'Pelanggan Baru') ?>
                            </h6>
                            <p class="text-muted small mb-0">Format foto: JPG, PNG, atau WEBP (Maks. 2MB)</p>
                        </div>
                    </div>

                    <!-- Form Inputs -->
                    <div class="row g-4">
                        <!-- Nomor WhatsApp -->
                        <div class="col-md-12">
                            <div class="form-floating-custom">
                                <input type="text" class="form-control" id="phone" value="<?= esc($custPhone) ?>"
                                    readonly placeholder="Nomor WhatsApp">
                                <label for="phone">Nomor WhatsApp Terverifikasi (Login)</label>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-n2 mb-3">
                                <small class="text-success"><i class="bi bi-patch-check-fill me-1"></i>Kredensial Login
                                    Aktif</small>
                                <a href="<?= site_url('account/security') ?>"
                                    class="text-decoration-none fw-semibold small"
                                    style="color: var(--theme-primary);">Ubah Nomor &rarr;</a>
                            </div>
                        </div>

                        <!-- Nama Lengkap -->
                        <div class="col-md-12">
                            <div class="form-floating-custom">
                                <input type="text" name="name" id="name"
                                    class="form-control <?= session('errors.name') ? 'is-invalid' : '' ?>"
                                    value="<?= old('name', $custName) ?>" required minlength="3" maxlength="150"
                                    placeholder="Nama Lengkap">
                                <label for="name">Nama Lengkap <span class="text-danger">*</span></label>
                                <?php if (session('errors.name')): ?>
                                    <div class="invalid-feedback">
                                        <?= session('errors.name') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="col-md-12">
                            <div class="form-floating-custom">
                                <input type="email" name="email" id="email"
                                    class="form-control <?= session('errors.email') ? 'is-invalid' : '' ?>"
                                    value="<?= old('email', $custEmail) ?>" maxlength="150" placeholder="Alamat Email">
                                <label for="email">Alamat Email</label>
                                <?php if (session('errors.email')): ?>
                                    <div class="invalid-feedback">
                                        <?= session('errors.email') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted d-block mt-n2 mb-3" style="font-size: 0.75rem;">Digunakan untuk
                                pengiriman invoice digital.</small>
                        </div>

                        <!-- Alamat Utama -->
                        <div class="col-md-12">
                            <div class="form-floating-custom">
                                <textarea name="address" id="address"
                                    class="form-control <?= session('errors.address') ? 'is-invalid' : '' ?>"
                                    maxlength="500"
                                    placeholder="Alamat Lengkap"><?= old('address', $custAddress) ?></textarea>
                                <label for="address">Alamat Lengkap Domisili</label>
                                <?php if (session('errors.address')): ?>
                                    <div class="invalid-feedback">
                                        <?= session('errors.address') ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <h6 class="fw-bold mt-5 mb-4 pb-2 border-bottom text-dark"><i class="bi bi-telephone-plus me-2"
                            style="color: var(--theme-primary);"></i>Kontak Darurat</h6>

                    <div class="row g-4 mb-4">
                        <div class="col-md-6">
                            <div class="form-floating-custom">
                                <input type="text" name="emergency_contact_name" id="emergency_contact_name"
                                    class="form-control" value="<?= old('emergency_contact_name', $emergencyName) ?>"
                                    placeholder="Nama Kontak Darurat">
                                <label for="emergency_contact_name">Nama Kontak Darurat</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-floating-custom">
                                <input type="text" name="emergency_contact_phone" id="emergency_contact_phone"
                                    class="form-control" value="<?= old('emergency_contact_phone', $emergencyPhone) ?>"
                                    placeholder="Nomor HP Kontak Darurat">
                                <label for="emergency_contact_phone">Nomor HP Kontak Darurat</label>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3 mt-5 pt-4 border-top">
                        <button type="reset" class="btn btn-theme-outline">Reset Form</button>
                        <button type="submit" class="btn btn-theme-primary">
                            <i class="bi bi-check2-circle me-2"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Verification & Security Overview -->
    <div class="col-lg-4">

        <!-- Status Identitas Widget -->
        <div class="profile-card mb-4">
            <div class="card-body p-4">
                <div class="widget-title">
                    <i class="bi bi-shield-check" style="color: var(--theme-primary);"></i> Status Identitas
                </div>

                <div class="p-4 rounded-3 mb-4"
                    style="background-color: var(--theme-bg-light); border: 1px dashed var(--theme-border);">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small fw-semibold">Status Verifikasi</span>
                        <?php if ($docStatus === 'VERIFIED'): ?>
                            <span class="status-badge status-verified"><i class="bi bi-check-circle-fill"></i>
                                Terverifikasi</span>
                        <?php else: ?>
                            <span class="status-badge status-unverified"><i class="bi bi-exclamation-circle-fill"></i> Belum
                                Verifikasi</span>
                        <?php endif; ?>
                    </div>

                    <div class="mb-2">
                        <small class="text-muted d-block" style="font-size: 0.75rem;">Tipe Dokumen</small>
                        <strong class="text-dark">
                            <?= esc($latestDocument['document_type'] ?? 'Belum ada dokumen') ?>
                        </strong>
                    </div>

                    <?php if (!empty($latestDocument['document_number'])): ?>
                        <div>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">Nomor ID</small>
                            <span class="font-monospace fw-bold text-dark">
                                <?= esc(mask_text($latestDocument['document_number'], 4, 4)) ?>
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <p class="text-muted small mb-4" style="line-height: 1.6;">
                    <i class="bi bi-info-circle me-1"></i> Dokumen identitas (KTP/SIM/Paspor) diperlukan saat menyewa
                    peralatan bernilai tinggi atau kendaraan bermotor.
                </p>

                <a href="<?= site_url('account/identity-documents') ?>" class="btn btn-theme-outline w-100">
                    Kelola Dokumen Identitas
                </a>
            </div>
        </div>

        <!-- Keamanan Akun Widget -->
        <div class="profile-card" style="background: var(--theme-dark); color: #FFFFFF;">
            <div class="card-body p-4">
                <div class="widget-title text-white-50">
                    <i class="bi bi-lock-fill" style="color: var(--theme-primary);"></i> Keamanan Akun
                </div>
                <p class="small mb-4" style="color: #94A3B8; line-height: 1.6;">
                    Pastikan akun Anda tetap aman. Kelola riwayat login, perangkat yang terhubung, dan pengaturan OTP.
                </p>
                <a href="<?= site_url('account/security') ?>" class="btn w-100 fw-bold"
                    style="background: var(--theme-primary); color: white; border-radius: 12px; padding: 0.75rem;">
                    Pengaturan Keamanan
                </a>
            </div>
        </div>

    </div>
</div>

<?= $this->endSection() ?>