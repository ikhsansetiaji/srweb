<?= $this->extend('layout/app') ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/pages/user-history.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container-lg py-5">
    <div class="history-card shadow">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="history-card-title mb-0">
                <i class="fas fa-history text-danger me-2"></i>Riwayat Request Lagu
            </h3>
            <a href="/user/dashboard" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>
        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <i class="fas fa-music"></i>
                <h5>Belum Ada Riwayat Request</h5>
                <p class="text-muted small">Anda belum melakukan request lagu apapun. Yuk, request lagu kesukaanmu di kafe terdekat!</p>
                <a href="/song-request/request" class="btn btn-danger mt-3 px-4">
                    <i class="fas fa-music me-2"></i>Request Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="history-table-container">
                <table class="table table-sr">
                    <thead>
                        <tr>
                            <th>Lagu</th>
                            <th>Kafe</th>
                            <th>Tipe Antrean</th>
                            <th>Saweran</th>
                            <th>Status</th>
                            <th>Tanggal Request</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td>
                                    <div class="song-info">
                                        <?php if (!empty($req['thumbnail'])): ?>
                                            <img src="<?= esc($req['thumbnail']) ?>" alt="thumbnail">
                                        <?php else: ?>
                                            <div style="width:40px;height:40px;border-radius:6px;background:#2a2a3e;display:flex;align-items:center;justify-content:center;">
                                                <i class="fas fa-music" style="opacity:0.3"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="song-title"><?= esc($req['title'] ?? 'Unknown') ?></div>
                                            <div class="song-artist"><?= esc($req['artist'] ?? '') ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="text-dark fw-semibold"><?= esc($req['nama_kafe'] ?? '') ?></span>
                                </td>
                                <td>
                                    <?php if ($req['queue_type'] === 'priority'): ?>
                                        <span class="badge badge-queue bg-danger bg-opacity-25 text-danger">Priority</span>
                                    <?php else: ?>
                                        <span class="badge badge-queue bg-secondary bg-opacity-25 text-white">Regular (FIFO)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="text-warning fw-semibold">
                                        <?= $req['queue_type'] === 'priority' ? 'Rp ' . number_format($req['nominal'], 2, ',', '.') : 'Gratis' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                        $statusColors = [
                                            'pending_payment' => 'warning',
                                            'waiting' => 'warning',
                                            'playing' => 'info',
                                            'done' => 'success',
                                            'cancelled' => 'secondary',
                                        ];
                                        $color = $statusColors[$req['status']] ?? 'secondary';
                                        $statusLabel = $req['status'] === 'pending_payment' ? 'Menunggu pembayaran' : ucfirst($req['status']);
                                        $canRetryPayment = $req['queue_type'] === 'priority'
                                            && in_array($req['status'], ['pending_payment', 'cancelled'], true)
                                            && (($req['payment_status'] ?? null) === null
                                                || in_array($req['payment_status'], ['pending', 'failed', 'expired'], true));
                                    ?>
                                    <span class="badge bg-<?= $color ?> badge-status"><?= esc($statusLabel) ?></span>
                                    <?php if ($req['status'] === 'cancelled' && in_array($req['payment_status'] ?? '', ['failed', 'expired'], true)): ?>
                                        <div class="small text-muted mt-1">Pembayaran <?= esc($req['payment_status']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="small opacity-75">
                                        <?= date('d M Y, H:i', strtotime($req['requested_at'])) ?> WIB
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if ($canRetryPayment): ?>
                                        <a href="/payment/checkout?request_id=<?= (int) $req['id'] ?>" class="btn-action-view">
                                            <i class="fas fa-credit-card me-1"></i>Lanjut Bayar
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= !empty($req['cafe_slug']) ? base_url(rawurlencode($req['cafe_slug'])) : '/song-request/request?cafe_id=' . (int) $req['cafe_id'] ?>" class="btn-action-view">
                                            <i class="fas fa-play me-1"></i>Request Lagi
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
