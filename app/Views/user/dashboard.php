<?= $this->extend('layout/app') ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/pages/user-dashboard.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-lg py-4">
    <!-- Hero -->
    <div class="user-hero">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2><i class="fas fa-coffee me-2"></i>Halo, <?= esc($user['name'] ?? 'Penikmat Musik') ?>!</h2>
                <p class="lead mb-0 text-light">Temukan kafe favorit dan request lagu kesukaanmu. Musik terbaik menunggu untuk diputar!</p>
            </div>
            <div class="col-12 col-md-4 text-md-end">
                <a href="/song-request/request" class="btn btn-danger btn-lg px-4 user-hero-cta">
                    <i class="fas fa-music me-2 "></i>Request Lagu
                </a>
            </div>
        </div>
    </div>
    <!-- Stats -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-headphones"></i></div>
                <div class="stat-value"><?= esc($totalRequests ?? 0) ?></div>
                <div class="stat-label">Total Request</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-store"></i></div>
                <div class="stat-value"><?= count($cafes) ?></div>
                <div class="stat-label">Kafe Aktif</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-star"></i></div>
                <div class="stat-value"><?= esc($priorityRequests ?? 0) ?></div>
                <div class="stat-label">Priority</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-list-ol"></i></div>
                <div class="stat-value"><?= esc($regularRequests ?? 0) ?></div>
                <div class="stat-label">Regular (FIFO)</div>
            </div>
        </div>
        <div class="col-6 col-lg">
            <a href="/user/history" class="text-decoration-none">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-wallet"></i></div>
                    <div class="stat-value"><?= esc($pendingPayments ?? 0) ?></div>
                    <div class="stat-label">Perlu Pembayaran</div>
                </div>
            </a>
        </div>
    </div>
    <div class="row g-4">
        <!-- Cafe List -->
        <div class="col-lg-7">
            <h5 class="section-title"><i class="fas fa-store me-2"></i>Pilih Kafe & Request Lagu</h5>
            <div class="row g-3">
                <?php if (empty($cafes)): ?>
                    <div class="col-12">
                        <div class="cafe-card-sr text-center py-4">
                            <i class="fas fa-mug-hot fa-2x mb-3" style="opacity:0.3"></i>
                            <p class="mb-0" style="opacity:0.5">Belum ada kafe aktif saat ini</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($cafes as $cafe): ?>
                        <?php
                            $cafeLogo = $cafe['logo'] ?? '';
                            $cafeLogoSrc = preg_match('/^https?:\\/\\//i', $cafeLogo)
                                ? $cafeLogo
                                : base_url(ltrim($cafeLogo, '/'));
                        ?>
                        <div class="col-sm-6">
                            <a href="<?= !empty($cafe['slug']) ? base_url(rawurlencode($cafe['slug'])) : '/song-request/request?cafe_id=' . (int) $cafe['id'] ?>" class="text-decoration-none">
                                <div class="cafe-card-sr">
                                    <?php if (!empty($cafe['logo'])): ?>
                                        <img src="<?= esc($cafeLogoSrc, 'attr') ?>" alt="Logo <?= esc($cafe['nama_kafe'], 'attr') ?>" style="width:48px;height:48px;object-fit:cover;border-radius:10px;margin-bottom:10px;">
                                    <?php else: ?>
                                        <div style="width:48px;height:48px;border-radius:10px;background:#F4EFEA;display:flex;align-items:center;justify-content:center;color:#2F9B45;margin-bottom:10px;">
                                            <i class="fas fa-mug-hot"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h6><i class="fas fa-mug-hot me-2" style="color:#2F9B45"></i><?= esc($cafe['nama_kafe']) ?></h6>
                                    <p class="meta mb-2"><i class="fas fa-map-marker-alt me-1"></i><?= esc($cafe['alamat']) ?></p>
                                    <span class="badge bg-danger text-white">
                                        <i class="fas fa-play-circle me-1"></i>Request Lagu
                                    </span>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <!-- Recent History -->
        <div class="col-lg-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="section-title mb-0"><i class="fas fa-history me-2"></i>Request Terakhir</h5>
                <?php if (!empty($recentRequests)): ?>
                    <a href="/user/history" class="text-danger small">Lihat Semua →</a>
                <?php endif; ?>
            </div>
            <?php if (empty($recentRequests)): ?>
                <div class="history-item justify-content-center py-4">
                    <div class="text-center" style="opacity:0.4">
                        <i class="fas fa-music fa-2x mb-2"></i>
                        <p class="mb-0 small">Belum ada riwayat request</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($recentRequests as $req): ?>
                    <div class="history-item">
                        <?php if (!empty($req['thumbnail'])): ?>
                            <img src="<?= esc($req['thumbnail']) ?>" alt="thumbnail">
                        <?php else: ?>
                            <div style="width:45px;height:45px;border-radius:8px;background:#2a2a3e;display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-music" style="opacity:0.3"></i>
                            </div>
                        <?php endif; ?>
                        <div class="info">
                            <div class="song-title"><?= esc($req['title'] ?? 'Unknown') ?></div>
                            <div class="song-meta"><?= esc($req['artist'] ?? '') ?> · <?= esc($req['nama_kafe'] ?? '') ?></div>
                        </div>
                        <?php
                            $statusColors = [
                                'pending_payment' => 'warning',
                                'waiting' => 'warning',
                                'playing' => 'info',
                                'done' => 'success',
                                'cancelled' => 'secondary',
                            ];
                            $color = $statusColors[$req['status']] ?? 'secondary';
                            $canRetryPayment = $req['queue_type'] === 'priority'
                                && in_array($req['status'], ['pending_payment', 'cancelled'], true)
                                && (($req['payment_status'] ?? null) === null
                                    || in_array($req['payment_status'], ['pending', 'failed', 'expired'], true));
                            $statusLabel = $req['status'] === 'pending_payment' ? 'Menunggu pembayaran' : ucfirst($req['status']);
                        ?>
                        <div class="text-end">
                            <span class="badge bg-<?= $color ?> badge-status"><?= esc($statusLabel) ?></span>
                            <?php if ($canRetryPayment): ?>
                                <a href="/payment/checkout?request_id=<?= (int) $req['id'] ?>" class="btn btn-sm btn-warning d-block mt-2">Lanjut Bayar</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <!-- Mobile CTA -->
    <div class="d-md-none mt-4">
        <a href="/song-request/request" class="btn btn-danger btn-lg w-100">
            <i class="fas fa-music me-2"></i>Request Lagu Sekarang
        </a>
    </div>
</div>
<?= $this->endSection() ?>
