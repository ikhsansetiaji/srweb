<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/coffee-actions.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/pages/admin-no-cafe.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-lg status-container my-5">
    <?php
    $statusType = $status ?? 'no_registered';
    ?>

    <?php if ($statusType === 'pending'): ?>
        <!-- PENDING SCREEN -->
        <div class="status-card">
            <div class="status-icon-wrapper icon-pending">
                <i class="fas fa-hourglass-half"></i>
            </div>
            <div class="coffee-badge">
                <i class="fas fa-mug-hot me-1"></i> Sedang Diseduh
            </div>
            <h2 class="status-title title-pending">Kafe Sedang Ditinjau</h2>
            <p class="status-lead">
                Registrasi kafe <strong><?= esc($cafe['nama_kafe']) ?></strong> sedang diperiksa oleh Superadmin. Mohon tunggu proses verifikasi selesai (maksimal 1x24 jam) sebelum Anda dapat menerima request lagu dan saweran.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="/auth/logout" class="btn btn-coffee-secondary">
                    <i class="fas fa-sign-out-alt me-2"></i> Keluar
                </a>
            </div>
        </div>

    <?php elseif ($statusType === 'rejected'): ?>
        <!-- REJECTED SCREEN -->
        <div class="status-card">
            <div class="status-icon-wrapper icon-rejected">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="coffee-badge">
                <i class="fas fa-fire me-1"></i> Roast Terlalu Panas
            </div>
            <h2 class="status-title title-rejected">Registrasi Kafe Ditolak</h2>
            <p class="status-lead">
                Mohon maaf, pendaftaran kafe <strong><?= esc($cafe['nama_kafe']) ?></strong> belum disetujui oleh Superadmin karena alasan berikut:
            </p>
            
            <div class="rejection-box">
                <div class="rejection-label"><i class="fas fa-info-circle me-1"></i> Alasan Penolakan:</div>
                <div class="rejection-text"><?= esc($cafe['rejection_reason'] ?: 'Data tidak valid atau kurang lengkap.') ?></div>
            </div>

            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <a href="mailto:ahmadikhsansetiaji@gmail.com?subject=Tanya%20Status%20Penolakan%20Kafe&body=Halo%20Superadmin,%0d%0a%0d%0aAkun%20saya%20terkait%20kafe%20<?= esc($cafe['nama_kafe']) ?>%20ditolak.%20Mohon%20bantuan%20detailnya.%20Terima%20kasih!" class="btn btn-coffee-primary">
                    <i class="fas fa-envelope me-2"></i> Hubungi Superadmin
                </a>
                <a href="/auth/logout" class="btn btn-coffee-secondary">
                    <i class="fas fa-sign-out-alt me-2"></i> Keluar
                </a>
            </div>
        </div>

    <?php else: ?>
        <!-- NO REGISTERED SCREEN -->
        <div class="status-card">
            <div class="status-icon-wrapper icon-no-cafe">
                <i class="fas fa-store-slash"></i>
            </div>
            <div class="coffee-badge">
                <i class="fas fa-mug-hot me-1"></i> Mulai Bisnis Anda
            </div>
            <h2 class="status-title title-no-cafe">Kafe Belum Terdaftar</h2>
            <p class="status-lead">
                Akun Admin Kafe Anda telah terdaftar. Saat ini, pembuatan kafe diproses secara manual oleh Superadmin berdasarkan data kemitraan email. Kafe Anda akan otomatis muncul di sini setelah didaftarkan dan diaktifkan oleh Superadmin.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="mailto:ahmadikhsansetiaji@gmail.com?subject=Pertanyaan%20Status%20Pendaftaran%20Kafe" class="btn btn-coffee-primary">
                    <i class="fas fa-envelope me-2"></i> Hubungi Superadmin
                </a>
                <a href="/auth/logout" class="btn btn-coffee-secondary">
                    <i class="fas fa-sign-out-alt me-2"></i> Keluar
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
