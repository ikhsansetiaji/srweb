<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
    $latest = $recentRequests[0] ?? null;
    $firstName = trim(explode(' ', trim((string) ($user['name'] ?? '')))[0] ?? '');
?>
<div class="sr-page">
    <div class="sr-wrap">
        <header class="sr-head sr-rise">
            <div>
                <h1>Dashboard</h1>
                <p><?= $firstName !== '' ? esc($firstName) . ', pilih kafe lalu request lagu untuk diputar di speaker kafe' : 'Pilih kafe lalu request lagu untuk diputar di speaker kafe' ?></p>
            </div>
            <a href="/song-request/request" class="sr-btn sr-btn-primary"><?= sr_icon('music') ?>Request lagu</a>
        </header>

        <div class="sr-dash">
            <section class="sr-night sr-rise" aria-label="Request terakhir">
                <?php if ($latest): ?>
                    <?php
                        $status = sr_request_status($latest['status'] ?? null);
                        $canRetry = sr_can_retry_payment($latest);
                    ?>
                    <p class="sr-night-label">Request terakhir</p>
                    <div class="sr-night-track">
                        <?php if (!empty($latest['thumbnail'])): ?>
                            <img class="sr-cover" src="<?= esc($latest['thumbnail'], 'attr') ?>" alt="">
                        <?php else: ?>
                            <span class="sr-cover sr-cover-empty"><?= sr_icon('disc') ?></span>
                        <?php endif; ?>
                        <div>
                            <h2 class="sr-night-title"><?= esc($latest['title'] ?? 'Tanpa judul') ?></h2>
                            <p class="sr-night-meta"><?= esc($latest['artist'] ?? '') ?><?= !empty($latest['nama_kafe']) ? ' · ' . esc($latest['nama_kafe']) : '' ?></p>
                            <span class="sr-status is-<?= $status['tone'] ?>"><?= esc($status['label']) ?></span>
                        </div>
                    </div>
                    <div class="sr-night-foot">
                        <span class="sr-mono"><?= ($latest['queue_type'] ?? '') === 'priority' ? 'Antrean prioritas · ' . sr_rupiah($latest['nominal'] ?? 0) : 'Antrean reguler (FIFO)' ?> · <?= esc(sr_date($latest['requested_at'] ?? null)) ?></span>
                        <?php if ($canRetry): ?>
                            <a href="/payment/checkout?request_id=<?= (int) $latest['id'] ?>" class="sr-btn sr-btn-light sr-btn-sm"><?= sr_icon('credit-card') ?>Lanjut bayar</a>
                        <?php else: ?>
                            <a href="<?= esc(sr_cafe_url($latest, 'cafe_slug', 'cafe_id'), 'attr') ?>" class="sr-btn sr-btn-light sr-btn-sm"><?= sr_icon('rotate') ?>Request lagi di kafe ini</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <p class="sr-night-label">Request terakhir</p>
                    <div class="sr-night-empty">
                        <h2>Belum ada lagu yang kamu request</h2>
                        <p>Scan QR di meja kafe atau pilih kafe di bawah. Request reguler gratis dan diputar sesuai urutan, saweran membuat lagumu masuk antrean prioritas.</p>
                    </div>
                    <div class="sr-night-foot">
                        <span class="sr-mono">Antrean reguler (FIFO) · Gratis</span>
                        <a href="/song-request/request" class="sr-btn sr-btn-light sr-btn-sm"><?= sr_icon('music') ?>Request lagu pertama</a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="sr-stats sr-rise" aria-label="Ringkasan request">
                <div class="sr-stat">
                    <p class="sr-stat-label">Total request</p>
                    <p class="sr-stat-value"><?= (int) ($totalRequests ?? 0) ?></p>
                    <p class="sr-stat-note">Tidak termasuk yang dibatalkan</p>
                </div>
                <a href="/user/history" class="sr-stat<?= ((int) ($pendingPayments ?? 0)) > 0 ? ' is-key' : '' ?>">
                    <p class="sr-stat-label">Menunggu pembayaran</p>
                    <p class="sr-stat-value"><?= (int) ($pendingPayments ?? 0) ?></p>
                    <p class="sr-stat-note"><?= ((int) ($pendingPayments ?? 0)) > 0 ? 'Buka riwayat untuk melanjutkan' : 'Tidak ada tagihan' ?></p>
                </a>
                <div class="sr-stat">
                    <p class="sr-stat-label">Antrean prioritas</p>
                    <p class="sr-stat-value"><?= (int) ($priorityRequests ?? 0) ?></p>
                </div>
                <div class="sr-stat">
                    <p class="sr-stat-label">Antrean reguler (FIFO)</p>
                    <p class="sr-stat-value"><?= (int) ($regularRequests ?? 0) ?></p>
                </div>
            </section>
        </div>

        <div class="sr-dash-lower">
            <section aria-labelledby="cafeHeading">
                <div class="sr-section-head">
                    <h2 id="cafeHeading">Pilih kafe</h2>
                    <span class="sr-count"><?= count($cafes) ?> kafe aktif</span>
                </div>
                <?php if (empty($cafes)): ?>
                    <div class="sr-list sr-empty">
                        <p>Belum ada kafe aktif saat ini</p>
                    </div>
                <?php else: ?>
                    <div class="sr-cafes">
                        <?php foreach ($cafes as $cafe): ?>
                            <?php
                                $cafeLogo = $cafe['logo'] ?? '';
                                $cafeLogoSrc = preg_match('/^https?:\\/\\//i', $cafeLogo) ? $cafeLogo : base_url(ltrim($cafeLogo, '/'));
                            ?>
                            <a href="<?= esc(sr_cafe_url($cafe), 'attr') ?>" class="sr-cafe">
                                <?php if (!empty($cafe['logo'])): ?>
                                    <img class="sr-cafe-logo" src="<?= esc($cafeLogoSrc, 'attr') ?>" alt="">
                                <?php else: ?>
                                    <span class="sr-cafe-logo sr-cover-empty"><?= sr_icon('coffee') ?></span>
                                <?php endif; ?>
                                <span class="sr-cafe-body">
                                    <span class="sr-cafe-name d-block"><?= esc($cafe['nama_kafe']) ?></span>
                                    <span class="sr-cafe-addr d-block"><?= esc($cafe['alamat']) ?></span>
                                </span>
                                <?= sr_icon('chevron-right') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section aria-labelledby="recentHeading">
                <div class="sr-section-head">
                    <h2 id="recentHeading">Request terbaru</h2>
                    <?php if (!empty($recentRequests)): ?>
                        <a href="/user/history" class="sr-link">Lihat semua<?= sr_icon('arrow-right') ?></a>
                    <?php endif; ?>
                </div>
                <div class="sr-list">
                    <?php if (empty($recentRequests)): ?>
                        <div class="sr-empty"><p>Riwayat request akan muncul di sini</p></div>
                    <?php else: ?>
                        <?php foreach ($recentRequests as $req): ?>
                            <?php $st = sr_request_status($req['status'] ?? null); ?>
                            <div class="sr-row">
                                <?php if (!empty($req['thumbnail'])): ?>
                                    <img class="sr-cover" src="<?= esc($req['thumbnail'], 'attr') ?>" alt="">
                                <?php else: ?>
                                    <span class="sr-cover sr-cover-empty"><?= sr_icon('music') ?></span>
                                <?php endif; ?>
                                <div class="sr-row-body">
                                    <p class="sr-row-title"><?= esc($req['title'] ?? 'Tanpa judul') ?></p>
                                    <p class="sr-row-meta"><?= esc($req['artist'] ?? '') ?><?= !empty($req['nama_kafe']) ? ' · ' . esc($req['nama_kafe']) : '' ?></p>
                                </div>
                                <div class="sr-row-end">
                                    <span class="sr-status is-<?= $st['tone'] ?>"><?= esc($st['label']) ?></span>
                                    <?php if (sr_can_retry_payment($req)): ?>
                                        <a href="/payment/checkout?request_id=<?= (int) $req['id'] ?>" class="sr-link">Lanjut bayar<?= sr_icon('arrow-right') ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
