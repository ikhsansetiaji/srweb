<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/coffee-actions.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/pages/user-app-notice.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-lg py-5 my-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="coffee-dashboard-card">
                <div class="coffee-icon-wrapper">
                    <i class="fas fa-mobile-alt"></i>
                </div>
                <div class="coffee-badge">
                    <i class="fas fa-coffee me-1"></i> Mode Penikmat Kopi
                </div>
                <h2 class="coffee-dashboard-title">Halo, Penikmat Musik & Kopi!</h2>
                <p class="coffee-dashboard-lead">
                    Kamu terdeteksi login sebagai <strong>User</strong> melalui website. Untuk melakukan pemesanan lagu langsung dari meja kafe kamu, silakan gunakan <strong>Aplikasi Song Request Android</strong> atau scan QR code di meja kafe tujuan kamu!
                </p>
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <a href="/cafe/list" class="btn btn-coffee-primary">
                        <i class="fas fa-store me-2"></i> Cari Kafe Aktif
                    </a>
                    <a href="/auth/logout" class="btn btn-coffee-secondary">
                        <i class="fas fa-sign-out-alt me-2"></i> Keluar Sesi
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
