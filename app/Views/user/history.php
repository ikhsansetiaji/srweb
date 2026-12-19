<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="sr-page">
    <div class="sr-wrap">
        <a href="/user/dashboard" class="sr-back"><?= sr_icon('arrow-left') ?>Dashboard</a>
        <header class="sr-head">
            <div>
                <h1>Riwayat request</h1>
                <p><?= empty($requests) ? 'Belum ada request' : count($requests) . ' request, terbaru di atas' ?></p>
            </div>
            <a href="/song-request/request" class="sr-btn sr-btn-primary"><?= sr_icon('music') ?>Request lagu</a>
        </header>

        <?php if (empty($requests)): ?>
            <div class="sr-list sr-empty">
                <p>Kamu belum pernah request lagu. Pilih kafe, cari lagu, lalu masukkan ke antrean reguler secara gratis atau antrean prioritas dengan saweran.</p>
                <p><a href="/song-request/request" class="sr-btn sr-btn-quiet">Mulai request</a></p>
            </div>
        <?php else: ?>
            <div class="sr-history" role="table" aria-label="Riwayat request lagu">
                <div class="sr-history-head" role="row">
                    <span role="columnheader">Lagu</span>
                    <span role="columnheader">Kafe</span>
                    <span role="columnheader">Antrean</span>
                    <span role="columnheader" class="sr-end">Saweran</span>
                    <span role="columnheader">Status</span>
                    <span role="columnheader">Waktu request</span>
                    <span role="columnheader" class="sr-end">Aksi</span>
                </div>
                <?php foreach ($requests as $req): ?>
                    <?php
                        $st = sr_request_status($req['status'] ?? null);
                        $isPriority = ($req['queue_type'] ?? '') === 'priority';
                        $paymentNote = null;
                        if (($req['status'] ?? '') === 'cancelled' && in_array($req['payment_status'] ?? '', ['failed', 'expired'], true)) {
                            $paymentNote = $req['payment_status'] === 'failed' ? 'Pembayaran gagal' : 'Pembayaran kedaluwarsa';
                        }
                    ?>
                    <div class="sr-history-row" role="row">
                        <div class="sr-history-song" role="cell">
                            <?php if (!empty($req['thumbnail'])): ?>
                                <img class="sr-cover" src="<?= esc($req['thumbnail'], 'attr') ?>" alt="">
                            <?php else: ?>
                                <span class="sr-cover sr-cover-empty"><?= sr_icon('music') ?></span>
                            <?php endif; ?>
                            <div class="sr-row-body">
                                <p class="sr-row-title"><?= esc($req['title'] ?? 'Tanpa judul') ?></p>
                                <p class="sr-row-meta"><?= esc($req['artist'] ?? '') ?></p>
                            </div>
                        </div>
                        <div class="sr-history-cafe" role="cell"><?= esc($req['nama_kafe'] ?? '-') ?></div>
                        <div role="cell">
                            <span class="sr-tag<?= $isPriority ? ' is-priority' : '' ?>"><?= $isPriority ? 'Prioritas' : 'Reguler' ?></span>
                        </div>
                        <div class="sr-history-amount sr-mono<?= $isPriority ? '' : ' is-free' ?>" role="cell">
                            <?= $isPriority ? esc(sr_rupiah($req['nominal'] ?? 0)) : 'Gratis' ?>
                        </div>
                        <div role="cell">
                            <span class="sr-status is-<?= $st['tone'] ?>"><?= esc($st['label']) ?></span>
                            <?php if ($paymentNote): ?>
                                <span class="sr-history-sub"><?= esc($paymentNote) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="sr-history-date sr-mono" role="cell"><?= esc(sr_date($req['requested_at'] ?? null)) ?> WIB</div>
                        <div class="sr-history-action" role="cell">
                            <?php if (sr_can_retry_payment($req)): ?>
                                <a href="/payment/checkout?request_id=<?= (int) $req['id'] ?>" class="sr-btn sr-btn-primary sr-btn-sm">Lanjut bayar</a>
                            <?php else: ?>
                                <a href="<?= esc(sr_cafe_url($req, 'cafe_slug', 'cafe_id'), 'attr') ?>" class="sr-btn sr-btn-quiet sr-btn-sm">Request lagi</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
