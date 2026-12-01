<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<style>
    body { background: #F4EFEA; color: #34373C; }

    .user-hero {
        background: linear-gradient(135deg, #2F9B45 0%, #247B37 100%);
        border-radius: 20px;
        padding: 40px;
        color: #fff;
        position: relative;
        overflow: hidden;
        margin-bottom: 30px;
        box-shadow: 0 8px 25px rgba(47, 155, 69, 0.15);
    }
    .user-hero::before {
        content: '';
        position: absolute;
        top: -40%;
        right: -10%;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
        pointer-events: none;
    }
    .user-hero h2 { font-family: 'Poppins', sans-serif; font-weight: 700; }
    .user-hero .lead { opacity: 0.9; font-size: 1rem; }

    .stat-card {
        background: #ffffff;
        border: 1px solid rgba(47, 155, 69, 0.12);
        border-radius: 16px;
        padding: 20px;
        text-align: center;
        color: #34373C;
        transition: transform 0.2s;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
    }
    .stat-card:hover { transform: translateY(-3px); }
    .stat-card .stat-icon { font-size: 1.6rem; margin-bottom: 8px; color: #2F9B45; }
    .stat-card .stat-value { font-size: 1.5rem; font-weight: 700; color: #2F9B45; }
    .stat-card .stat-label { font-size: 0.8rem; color: #666; }

    .cafe-card-sr {
        background: #ffffff;
        border: 1px solid rgba(47, 155, 69, 0.12);
        border-radius: 16px;
        padding: 20px;
        color: #34373C;
        transition: all 0.25s;
        cursor: pointer;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
    }
    .cafe-card-sr:hover {
        border-color: #2F9B45;
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(47, 155, 69, 0.15);
    }
    .cafe-card-sr h6 { font-weight: 700; margin-bottom: 6px; color: #34373C; }
    .cafe-card-sr .meta { font-size: 0.85rem; color: #666; }

    .history-item {
        background: #ffffff;
        border: 1px solid rgba(47, 155, 69, 0.1);
        border-radius: 12px;
        padding: 14px 18px;
        color: #34373C;
        margin-bottom: 10px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.02);
    }
    .history-item img { width: 45px; height: 45px; border-radius: 8px; object-fit: cover; }
    .history-item .info { flex: 1; }
    .history-item .song-title { font-weight: 600; font-size: 0.95rem; color: #34373C; }
    .history-item .song-meta { font-size: 0.8rem; color: #666; }
    .badge-status {
        font-size: 0.7rem;
        padding: 4px 10px;
        border-radius: 50px;
    }

    .section-title {
        font-family: 'Poppins', sans-serif;
        font-weight: 700;
        color: #34373C;
        margin-bottom: 20px;
    }
    .section-title i { color: #2F9B45; }

    @media (max-width: 767.98px) {
        .user-hero {
            padding: 28px 24px;
            border-radius: 16px;
        }
        .user-hero h2 {
            font-size: 1.35rem;
        }
        .user-hero .lead {
            font-size: 0.92rem;
        }
        .user-hero-cta {
            width: 100%;
            margin-top: 18px;
        }
        .history-item {
            padding: 12px;
            gap: 10px;
        }
        .history-item .song-title,
        .history-item .song-meta {
            overflow-wrap: anywhere;
        }
    }

    @media (max-width: 575.98px) {
        .user-hero {
            padding: 22px 18px;
            margin-bottom: 22px;
        }
        .user-hero h2 {
            font-size: 1.2rem;
        }
        .stat-card {
            padding: 14px 10px;
        }
        .stat-card .stat-value {
            font-size: 1.25rem;
        }
        .stat-card .stat-label {
            font-size: 0.72rem;
        }
        .section-title {
            font-size: 1.05rem;
        }
        .history-item .badge-status {
            flex: 0 0 auto;
        }
    }
</style>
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
                            <a href="/song-request/request?cafe_id=<?= $cafe['id'] ?>" class="text-decoration-none">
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
