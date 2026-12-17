<?= $this->extend('layout/app') ?>
<?= $this->section('bodyClass') ?>dashboard-body<?= $this->endSection() ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/admin-dashboard.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
$cafeRequestUrl = !empty($cafe['slug'])
    ? base_url(rawurlencode($cafe['slug']))
    : base_url('song-request/request?cafe_id=' . (int) $cafe['id']);
$cafeQrOptions = new \chillerlan\QRCode\QROptions([
    'outputType' => \chillerlan\QRCode\QRCode::OUTPUT_MARKUP_SVG,
    'scale' => 4,
    'outputBase64' => true,
]);
$cafeQrCode = (new \chillerlan\QRCode\QRCode($cafeQrOptions))->render($cafeRequestUrl);
?>
<div class="container-lg dashboard-shell">
    <header class="dashboard-header">
        <div>
            <h1><?= esc($cafe['nama_kafe']) ?></h1>
            <p>Kelola antrean dan putar lagu</p>
        </div>
        <div class="dashboard-header-actions">
            <span class="queue-total"><strong id="statTotalWaiting"><?= esc($queue_stats['waiting_requests'] ?? 0) ?></strong> di antrean</span>
            <label class="switch-label" for="aggregateSwitch">
                <input type="checkbox" role="switch" id="aggregateSwitch" <?= (\App\Services\AggregateQueueService::isEnabled($cafe['aggregate_enabled'] ?? false) ? 'checked' : '') ?> onclick="toggleAggregate(event)">
                <span>Agregat</span>
            </label>
            <label class="switch-label" for="autoPlaySwitch">
                <input type="checkbox" role="switch" id="autoPlaySwitch" checked>
                <span>Putar otomatis</span>
            </label>
        </div>
    </header>

    <section class="player-section" aria-label="Pemutar lagu">
        <div class="now-playing-status" id="nowPlayingStatus" aria-live="polite">
            <div class="now-playing-copy">
                <svg class="record-icon" id="recordIcon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <circle cx="12" cy="12" r="2"></circle>
                    <path d="M12 5a7 7 0 0 1 7 7M5 12a7 7 0 0 0 7 7"></path>
                </svg>
                <strong>Sedang diputar</strong>
                <span class="status-separator">·</span>
                <span class="current-ticket" id="currentTrackNumber">—</span>
                <span class="status-separator">·</span>
                <span class="current-queue-source" id="currentQueueSource">Belum ada lagu</span>
            </div>
            <div class="player-status-right">
                <div id="autoplayTimerDisplay" class="autoplay-timer" style="display:none;">
                    <span>Otomatis berikutnya dalam</span>
                    <span id="autoplayTimeLeft">0:00</span>
                </div>
                <?php if (session()->has('spotify_access_token')): ?>
                    <span class="connection-state"><span class="status-dot"></span>Terhubung ke Spotify</span>
                <?php else: ?>
                    <a href="/spotify/connect" class="connection-action">Hubungkan Spotify</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="player-content">
            <div class="player-media">
                <div id="spotifyPlaceholder" class="empty-player">
                    <div class="empty-note-stage" aria-hidden="true">
                        <svg class="empty-note" viewBox="0 0 64 72">
                            <path d="M39 10v42.5a11 11 0 1 1-5-9.2V22l24-6v31.5a11 11 0 1 1-5-9.2V9l-14 3.5Z"></path>
                        </svg>
                    </div>
                    <div class="empty-player-copy"><p>Belum ada lagu yang diputar</p><span>Tekan Putar lagu berikutnya untuk memulai antrean</span></div>
                </div>
                <div id="spotifyEmbedWrapper" class="np-embed" style="display:none;">
                    <iframe id="spotifyEmbed" src="" title="Pemutar Spotify" width="100%" height="152" frameborder="0"
                        allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"
                        loading="lazy"></iframe>
                </div>
                <div class="cafe-qr-card">
                    <img class="cafe-qr-image" src="<?= esc($cafeQrCode, 'attr') ?>" alt="QR code untuk request lagu di <?= esc($cafe['nama_kafe'], 'attr') ?>">
                    <div class="cafe-qr-copy">
                        <strong>Request lagu di <?= esc($cafe['nama_kafe']) ?></strong>
                        <span>Scan QR ini untuk membuka halaman request kafe.</span>
                    </div>
                </div>
            </div>
            <aside class="player-actions" aria-label="Kontrol pemutar">
                <div class="next-track-block">
                    <span class="next-track-label">Berikutnya</span>
                    <div class="next-track-receipt" id="nextTrackReceipt" aria-live="polite">
                        <span class="receipt-empty">Antrean kosong</span>
                    </div>
                </div>
                <button type="button" class="btn-play-first" id="playNextButton" onclick="playNext()">Putar lagu berikutnya</button>
                <button type="button" class="mark-done-button" id="markDoneButton" disabled>Tandai selesai</button>
                <a class="open-spotify-link" id="openSpotifyLink" href="#" target="spotify_web" rel="noopener noreferrer" hidden>
                    Buka Spotify
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M18 13v6a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h6"/></svg>
                </a>
            </aside>
        </div>
    </section>

    <section class="queue-grid" aria-label="Antrean lagu">
        <article class="dashboard-panel queue-card">
            <header class="panel-header"><h2>Antrean prioritas</h2><span id="priorityQueueBadge" class="panel-count">0</span></header>
            <div class="queue-list" id="priorityQueueList"><div class="queue-empty">Antrean kosong</div></div>
        </article>
        <article class="dashboard-panel queue-card">
            <header class="panel-header"><h2>Antrean reguler (FIFO)</h2><span id="fifoQueueBadge" class="panel-count">0</span></header>
            <div class="queue-list" id="fifoQueueList"><div class="queue-empty">Antrean kosong</div></div>
        </article>
    </section>

    <section class="dashboard-panel aggregate-panel" id="aggregateQueueSection" <?= (\App\Services\AggregateQueueService::isEnabled($cafe['aggregate_enabled'] ?? false) ? '' : 'hidden') ?>>
        <header class="panel-header aggregate-header">
            <div><h2>Ranking agregat lagu</h2></div>
            <label class="aggregate-setting" for="aggregateClearSameSongSwitch">
                <input type="checkbox" role="switch" id="aggregateClearSameSongSwitch" <?= (\App\Services\AggregateQueueService::isEnabled($cafe['aggregate_clear_same_song'] ?? false) ? 'checked' : '') ?> onchange="toggleAggregateClearSameSong(event)">
                <span>Selesaikan semua request lagu yang sama<small>Request lagu yang sama ikut selesai saat satu lagu diputar.</small></span>
            </label>
        </header>
        <div class="queue-list aggregate-list" id="aggregateQueueList"><div class="queue-empty">Memuat ringkasan agregat</div></div>
    </section>

    <section class="dashboard-panel pending-panel">
        <header class="panel-header"><h2>Menunggu pembayaran</h2><span id="pendingPaymentBadge" class="panel-count">0</span></header>
        <div class="queue-list" id="pendingPaymentList"><div class="queue-empty">Tidak ada request yang menunggu pembayaran</div></div>
    </section>

    <section class="summary-section">
        <div class="summary-grid">
            <article class="summary-card"><span>Saldo tersedia</span><strong class="summary-value is-accent" id="financeBalance">Rp <?= number_format($finance_summary['available_balance'] ?? $balance['available_balance'] ?? 0, 0, ',', '.') ?></strong><small>Bisa ditarik</small></article>
            <article class="summary-card"><span>Saldo ditahan</span><strong class="summary-value" id="financeHeldBalance">Rp <?= number_format($finance_summary['held_balance'] ?? $balance['held_balance'] ?? 0, 0, ',', '.') ?></strong><small>Menunggu penarikan</small></article>
            <article class="summary-card"><span>Pendapatan hari ini</span><strong class="summary-value" id="financeTodayIncome">Rp <?= number_format($daily_income ?? 0, 0, ',', '.') ?></strong><small>Hari ini</small></article>
            <article class="summary-card"><span>Request hari ini</span><strong class="summary-value" id="statTodayRequests"><?= esc($today_requests ?? 0) ?></strong><small>Request masuk</small></article>
        </div>
        <p class="total-income">Total pendapatan sejak awal <strong id="financeTotalIncome">Rp <?= number_format($finance_summary['total_income'] ?? 0, 0, ',', '.') ?></strong></p>
    </section>

    <section class="finance-layout">
        <article class="dashboard-panel withdrawal-panel">
            <header class="panel-header"><h2>Ajukan penarikan saldo</h2><span class="muted-status">Menunggu tinjauan</span></header>
            <form id="withdrawalRequestForm">
                <label class="form-label" for="withdrawalAmountInput">Nominal</label>
                <div class="amount-input"><span>Rp</span><input type="text" inputmode="numeric" autocomplete="off" id="withdrawalAmountInput" name="amount" placeholder="10.000" required></div>
                <label class="form-label" for="withdrawalDestinationType">Tujuan penarikan</label>
                <select class="form-control" name="destination_type" id="withdrawalDestinationType" onchange="toggleWithdrawalDestination()" required>
                    <option value="bank_transfer">Transfer bank</option>
                    <option value="e_wallet">E-wallet</option>
                </select>
                <label class="form-label" id="withdrawalProviderLabel" for="withdrawalProviderInput">Nama bank</label>
                <input type="text" class="form-control" name="bank_name" id="withdrawalProviderInput" placeholder="BCA / BRI / Mandiri" required>
                <label class="form-label" id="withdrawalAccountLabel" for="withdrawalAccountInput">Nomor rekening</label>
                <input type="text" class="form-control" name="account_number" id="withdrawalAccountInput" placeholder="1234567890" required>
                <label class="form-label" for="withdrawalHolderInput">Nama pemilik</label>
                <input type="text" class="form-control" name="account_holder" id="withdrawalHolderInput" placeholder="Nama sesuai rekening" required>
                <button type="submit" class="btn btn-coral withdrawal-submit" id="withdrawalSubmitBtn">Ajukan</button>
                <p class="withdrawal-note">Diproses setelah disetujui superadmin</p>
            </form>
        </article>
        <article class="dashboard-panel history-panel">
            <header class="history-toolbar">
                <ul class="finance-nav-pills" id="financeTabs" role="tablist">
                    <li role="presentation"><button class="nav-link active" id="pills-payments-tab" data-bs-toggle="pill" data-bs-target="#pills-payments" type="button" role="tab" aria-controls="pills-payments" aria-selected="true">Pendapatan <span id="badgePaymentsCount">0</span></button></li>
                    <li role="presentation"><button class="nav-link" id="pills-requests-tab" data-bs-toggle="pill" data-bs-target="#pills-requests" type="button" role="tab" aria-controls="pills-requests" aria-selected="false">Request lagu <span id="badgeRequestsCount">0</span></button></li>
                    <li role="presentation"><button class="nav-link" id="pills-withdrawals-tab" data-bs-toggle="pill" data-bs-target="#pills-withdrawals" type="button" role="tab" aria-controls="pills-withdrawals" aria-selected="false">Penarikan <span id="badgeWithdrawalsCount">0</span></button></li>
                </ul>
                <button class="refresh-button" onclick="refreshCurrentTab()" title="Muat ulang data tabel"><span aria-hidden="true">↻</span> Muat ulang</button>
            </header>
            <div class="tab-content" id="financeTabsContent">
                <div class="tab-pane fade show active" id="pills-payments" role="tabpanel" aria-labelledby="pills-payments-tab">
                    <div class="finance-card">
                        <div class="table-responsive"><table class="finance-table"><thead><tr><th>Tanggal</th><th>ID request</th><th>Lagu</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead><tbody id="payments-tbody"><tr><td colspan="6" class="table-message">Memuat data</td></tr></tbody></table></div>
                        <div id="payments-pagination"></div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pills-requests" role="tabpanel" aria-labelledby="pills-requests-tab">
                    <div class="finance-card">
                        <div class="table-responsive"><table class="finance-table"><thead><tr><th>Tanggal</th><th>Peminta</th><th>Lagu</th><th>Antrean</th><th>Nominal</th><th>Status</th></tr></thead><tbody id="requests-tbody"><tr><td colspan="6" class="table-message">Memuat data</td></tr></tbody></table></div>
                        <div id="requests-pagination"></div>
                    </div>
                </div>
                <div class="tab-pane fade" id="pills-withdrawals" role="tabpanel" aria-labelledby="pills-withdrawals-tab">
                    <div class="finance-card">
                        <div class="table-responsive"><table class="finance-table"><thead><tr><th>Tanggal</th><th>Jumlah</th><th>Tujuan</th><th>Bank / provider</th><th>Status</th></tr></thead><tbody id="withdrawals-tbody"><tr><td colspan="5" class="table-message">Memuat data</td></tr></tbody></table></div>
                        <div id="withdrawals-pagination"></div>
                    </div>
                </div>
            </div>
        </article>
    </section>
</div>
<script>
const defaultAlbumImage = <?= json_encode(base_url('assets/images/default-album.svg'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
const cafeId = <?= esc($cafe['id']) ?>;
const csrfToken = '<?= csrf_hash() ?>';
const csrfName  = '<?= csrf_token() ?>';
// Ensure checkbox reflects server value (fix browser preserving form state issue)
document.addEventListener('DOMContentLoaded', function() {
    const cb = document.getElementById('aggregateSwitch');
    const serverValue = <?= json_encode(\App\Services\AggregateQueueService::isEnabled($cafe['aggregate_enabled'] ?? false)) ?>;
    if (cb) cb.checked = serverValue;
    const clearSameSongSwitch = document.getElementById('aggregateClearSameSongSwitch');
    const clearSameSongValue = <?= json_encode(\App\Services\AggregateQueueService::isEnabled($cafe['aggregate_clear_same_song'] ?? false)) ?>;
    if (clearSameSongSwitch) clearSameSongSwitch.checked = clearSameSongValue;
});
let currentTrack = null;
let currentTicketNumber = 0;
let upcomingTrack = null;
let upcomingTicketNumber = 0;
let autoPlayEnabled = true;
let pollingInterval = null;
let hasPlayedOnce = false;
let isPlayingNext = false;
document.addEventListener('DOMContentLoaded', () => {
    loadFinanceData();
    const form = document.getElementById('withdrawalRequestForm');
    if (form) {
        form.addEventListener('submit', submitWithdrawalRequest);
    }
    const amountInput = document.getElementById('withdrawalAmountInput');
    if (amountInput) {
        amountInput.addEventListener('input', () => {
            const digits = amountInput.value.replace(/\D/g, '');
            amountInput.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        });
    }
    toggleWithdrawalDestination();
});
// Aggregate toggle handler (admin can enable/disable per-cafe)
async function toggleAggregateSwitch(checked) {
    const cb = document.getElementById('aggregateSwitch');
    if (!cb) return;
    const enabled = checked ? 1 : 0;
    cb.disabled = true;
    try {
        const form = new FormData();
        form.append('aggregate_enabled', enabled);
        form.append('_method', 'PUT');
        const res = await fetch(`/cafe/update/${cafeId}`, {
            method: 'POST',
            body: form,
            credentials: 'same-origin'
        });
        const data = await res.json().catch(() => null);
        if (res.ok && data && data.success) {
            // Ensure checkbox state matches what server actually stored
            if (typeof data.aggregate_enabled !== 'undefined') {
                cb.checked = !!data.aggregate_enabled;
            }
            showAlert(data.message || 'Pengaturan agregat berhasil disimpan', 'success');
        } else {
            showAlert((data && data.message) ? data.message : 'Gagal menyimpan pengaturan agregat', 'danger');
            // revert to server state if provided
            if (data && typeof data.aggregate_enabled !== 'undefined') {
                cb.checked = !!data.aggregate_enabled;
            } else {
                cb.checked = !cb.checked;
            }
        }
    } catch (err) {
        console.error(err);
        showAlert('Terjadi kesalahan saat menghubungi server', 'danger');
        cb.checked = !cb.checked;
    } finally {
        cb.disabled = false;
    }
}
function toggleAggregate(event) {
    event.preventDefault();
    toggleAggregateSwitch(event.target.checked);
}
async function toggleAggregateClearSameSong(event) {
    const cb = document.getElementById('aggregateClearSameSongSwitch');
    if (!cb) return;
    const previousValue = !event.target.checked;
    cb.disabled = true;
    try {
        const form = new FormData();
        form.append('aggregate_clear_same_song', cb.checked ? 1 : 0);
        form.append('_method', 'PUT');
        const res = await fetch(`/cafe/update/${cafeId}`, {
            method: 'POST',
            body: form,
            credentials: 'same-origin'
        });
        const data = await res.json().catch(() => null);
        if (res.ok && data && data.success) {
            if (typeof data.aggregate_clear_same_song !== 'undefined') {
                cb.checked = !!data.aggregate_clear_same_song;
            }
            showAlert(data.message || 'Pengaturan penyelesaian agregat berhasil disimpan', 'success');
        } else {
            showAlert((data && data.message) ? data.message : 'Gagal menyimpan pengaturan agregat', 'danger');
            cb.checked = typeof (data && data.aggregate_clear_same_song) !== 'undefined'
                ? !!data.aggregate_clear_same_song
                : previousValue;
        }
    } catch (err) {
        console.error(err);
        showAlert('Terjadi kesalahan saat menghubungi server', 'danger');
        cb.checked = previousValue;
    } finally {
        cb.disabled = false;
    }
}
// Autoplay duration timer
let durationTimer = null;
let durationStartTime = null;
let durationTotal = 0;
const AUTOPLAY_GRACE_SECONDS = 3;
document.getElementById('autoPlaySwitch').addEventListener('change', function() {
    autoPlayEnabled = this.checked;
    if (!autoPlayEnabled) {
        stopDurationTimer();
    } else if (currentTrack && currentTrack.duration) {
        fetchDashboardUpdates();
    }
});
// =====================
// Spotify Embed
// =====================
function showSpotifyEmbed(trackId) {
    const iframe = document.getElementById('spotifyEmbed');
    const wrapper = document.getElementById('spotifyEmbedWrapper');
    iframe.src = `https://open.spotify.com/embed/track/${trackId}?utm_source=generator&theme=0&autoplay=1`;
    wrapper.style.display = 'block';
}
function hideSpotifyEmbed() {
    const iframe = document.getElementById('spotifyEmbed');
    const wrapper = document.getElementById('spotifyEmbedWrapper');
    iframe.src = '';
    wrapper.style.display = 'none';
}
// =====================
// Duration Timer (auto-play trigger)
// =====================
function startDurationTimer(remainingSeconds, totalDuration) {
    stopDurationTimer();
    durationTotal = totalDuration;
    durationStartTime = Date.now() - (totalDuration - remainingSeconds) * 1000;
    const timerDisplay = document.getElementById('autoplayTimerDisplay');
    const timeLeftEl = document.getElementById('autoplayTimeLeft');
    timerDisplay.style.display = 'flex';
    durationTimer = setInterval(() => {
        const elapsed = Math.floor((Date.now() - durationStartTime) / 1000);
        const remaining = Math.max(0, durationTotal - elapsed);
        timeLeftEl.textContent = formatDuration(remaining);
        if (remaining <= 0) {
            stopDurationTimer();
            hasPlayedOnce = true;
            if (autoPlayEnabled) {
                const pC = parseInt(document.getElementById('priorityQueueBadge').textContent) || 0;
                const fC = parseInt(document.getElementById('fifoQueueBadge').textContent) || 0;
                if (pC > 0 || fC > 0) {
                    playNext();
                } else {
                    if (currentTrack) {
                        markDone(currentTrack.id);
                    }
                }
            }
        }
    }, 1000);
}
function stopDurationTimer() {
    clearInterval(durationTimer);
    durationTimer = null;
    document.getElementById('autoplayTimerDisplay').style.display = 'none';
}
// =====================
// Helpers
// =====================
function formatDuration(s) {
    return `${Math.floor(s/60)}:${String(s%60).padStart(2,'0')}`;
}
function formatCurrency(a) {
    if (a === null || typeof a === 'undefined' || a === '') return '-';
    const num = Number(a) || 0;
    return 'Rp ' + num.toLocaleString('id-ID', { maximumFractionDigits: 0 });
}
function escapeHtml(value) {
    if (value === null || typeof value === 'undefined') return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}
function formatDateTime(value) {
    if (!value) return '-';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return String(value);
    return date.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
function financeStatusClass(status) {
    const s = String(status || '').toLowerCase();
    switch (s) {
        case 'success':
        case 'approved':
        case 'paid':
        case 'done':
        case 'waiting':
        case 'processing':
        case 'completed':
        case 'failed':
        case 'rejected':
        case 'cancelled':
            return s;
        case 'pending':
        default:
            return 'pending';
    }
}
function financeStatusLabel(status) {
    const labels = {
        success: 'Berhasil',
        paid: 'Berhasil',
        approved: 'Berhasil',
        done: 'Berhasil',
        completed: 'Berhasil',
        pending: 'Menunggu',
        waiting: 'Menunggu',
        processing: 'Menunggu',
        failed: 'Gagal',
        rejected: 'Gagal',
        cancelled: 'Gagal'
    };
    return labels[String(status || '').toLowerCase()] || 'Menunggu';
}
function wdStatusLabel(status) {
    return financeStatusLabel(status);
}
function toggleWithdrawalDestination() {
    const type = document.getElementById('withdrawalDestinationType');
    const providerLabel = document.getElementById('withdrawalProviderLabel');
    const providerInput = document.getElementById('withdrawalProviderInput');
    const accountLabel = document.getElementById('withdrawalAccountLabel');
    if (!type || !providerLabel || !providerInput || !accountLabel) return;
    if (type.value === 'e_wallet') {
        providerLabel.textContent = 'Nama Provider E-Wallet';
        providerInput.placeholder = 'DANA / OVO / GoPay';
        accountLabel.textContent = 'Nomor E-Wallet';
    } else {
        providerLabel.textContent = 'Nama Bank';
        providerInput.placeholder = 'BCA / BRI / Mandiri';
        accountLabel.textContent = 'Nomor Rekening';
    }
}
// Pagination State
let currentPaymentsPage = 1;
let currentRequestsPage = 1;
let currentWithdrawalsPage = 1;
async function loadFinanceSummary() {
    try {
        const res = await fetch('/admin/finance/summary', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const summaryJson = await res.json().catch(() => ({ success: false }));
        if (summaryJson && summaryJson.success && summaryJson.data) {
            const sum = summaryJson.data;
            const elBal = document.getElementById('financeBalance');
            const elHeld = document.getElementById('financeHeldBalance');
            const elTot = document.getElementById('financeTotalIncome');
            if (elBal && typeof sum.available_balance !== 'undefined') elBal.textContent = formatCurrency(sum.available_balance);
            if (elHeld && typeof sum.held_balance !== 'undefined') elHeld.textContent = formatCurrency(sum.held_balance);
            if (elTot && typeof sum.total_income !== 'undefined') elTot.textContent = formatCurrency(sum.total_income);
        }
    } catch(e) {
        console.error('Failed to load finance summary:', e);
    }
}
async function loadPayments(page = 1) {
    currentPaymentsPage = page;
    const tbody = document.getElementById('payments-tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="table-message">Memuat halaman ' + page + '</td></tr>';
    try {
        const res = await fetch(`/admin/payments?page=${page}&limit=10`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json().catch(() => ({ data: [], total: 0, total_pages: 1 }));
        const rows = json.data || [];
        renderPaymentHistory(rows);
        const total = json.total || rows.length;
        const totalPages = json.total_pages || Math.ceil(total / 10) || 1;
        const badge = document.getElementById('badgePaymentsCount');
        if (badge) badge.textContent = total;
        renderPaginationControls('payments-pagination', page, totalPages, total, 'loadPayments');
    } catch(e) {
        console.error(e);
        if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Gagal memuat data pendapatan</td></tr>';
    }
}
async function loadRequests(page = 1) {
    currentRequestsPage = page;
    const tbody = document.getElementById('requests-tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="table-message">Memuat halaman ' + page + '</td></tr>';
    try {
        const res = await fetch(`/admin/requests?page=${page}&limit=10`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json().catch(() => ({ data: [], total: 0, total_pages: 1 }));
        const rows = json.data || [];
        renderRequestHistory(rows);
        const total = json.total || rows.length;
        const totalPages = json.total_pages || Math.ceil(total / 10) || 1;
        const badge = document.getElementById('badgeRequestsCount');
        if (badge) badge.textContent = total;
        renderPaginationControls('requests-pagination', page, totalPages, total, 'loadRequests');
    } catch(e) {
        console.error(e);
        if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Gagal memuat data request lagu</td></tr>';
    }
}
async function loadWithdrawals(page = 1) {
    currentWithdrawalsPage = page;
    const tbody = document.getElementById('withdrawals-tbody');
    if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="table-message">Memuat halaman ' + page + '</td></tr>';
    try {
        const res = await fetch(`/admin/withdrawals?page=${page}&limit=10`, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json().catch(() => ({ data: [], total: 0, total_pages: 1 }));
        const rows = json.data || [];
        renderWithdrawalHistory(rows);
        const total = json.total || rows.length;
        const totalPages = json.total_pages || Math.ceil(total / 10) || 1;
        const badge = document.getElementById('badgeWithdrawalsCount');
        if (badge) badge.textContent = total;
        renderPaginationControls('withdrawals-pagination', page, totalPages, total, 'loadWithdrawals');
    } catch(e) {
        console.error(e);
        if (tbody) tbody.innerHTML = '<tr><td colspan="5" class="table-message">Gagal memuat riwayat penarikan</td></tr>';
    }
}
function loadFinanceData() {
    loadFinanceSummary();
    loadPayments(1);
    loadRequests(1);
    loadWithdrawals(1);
}
function refreshCurrentTab() {
    const activeTab = document.querySelector('#financeTabs .nav-link.active');
    if (!activeTab) {
        loadFinanceData();
        return;
    }
    const tabId = activeTab.getAttribute('id');
    if (tabId === 'pills-payments-tab') {
        loadPayments(currentPaymentsPage);
    } else if (tabId === 'pills-requests-tab') {
        loadRequests(currentRequestsPage);
    } else if (tabId === 'pills-withdrawals-tab') {
        loadWithdrawals(currentWithdrawalsPage);
    }
    loadFinanceSummary();
    showAlert('Data berhasil dimuat ulang', 'info');
}
function renderPaginationControls(containerId, currentPage, totalPages, totalItems, onPageClickFnName) {
    const container = document.getElementById(containerId);
    if (!container) return;
    if (totalItems <= 0) {
        container.innerHTML = '';
        return;
    }
    const startItem = (currentPage - 1) * 10 + 1;
    const endItem   = Math.min(currentPage * 10, totalItems);
    let html = `
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
        <div class="text-muted small">
            Menampilkan <strong>${startItem} - ${endItem}</strong> dari <strong>${totalItems}</strong> data
        </div>
        <nav aria-label="Pagination">
            <ul class="pagination pagination-sm mb-0 gap-1 flex-wrap justify-content-center">
    `;
    // Prev button
    if (currentPage > 1) {
        html += `<li class="page-item"><button type="button" class="page-link" onclick="${onPageClickFnName}(${currentPage - 1})">Sebelumnya</button></li>`;
    } else {
        html += `<li class="page-item disabled"><span class="page-link">Sebelumnya</span></li>`;
    }
    // Numbered pages
    let startPage = Math.max(1, currentPage - 2);
    let endPage   = Math.min(totalPages, currentPage + 2);
    if (startPage > 1) {
        html += `<li class="page-item"><button type="button" class="page-link" onclick="${onPageClickFnName}(1)">1</button></li>`;
        if (startPage > 2) {
            html += `<li class="page-item disabled"><span class="page-link border-0">...</span></li>`;
        }
    }
    for (let p = startPage; p <= endPage; p++) {
        if (p === currentPage) {
            html += `<li class="page-item active"><span class="page-link">${p}</span></li>`;
        } else {
            html += `<li class="page-item"><button type="button" class="page-link" onclick="${onPageClickFnName}(${p})">${p}</button></li>`;
        }
    }
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            html += `<li class="page-item disabled"><span class="page-link border-0">...</span></li>`;
        }
        html += `<li class="page-item"><button type="button" class="page-link" onclick="${onPageClickFnName}(${totalPages})">${totalPages}</button></li>`;
    }
    // Next button
    if (currentPage < totalPages) {
        html += `<li class="page-item"><button type="button" class="page-link" onclick="${onPageClickFnName}(${currentPage + 1})">Berikutnya</button></li>`;
    } else {
        html += `<li class="page-item disabled"><span class="page-link">Berikutnya</span></li>`;
    }
    html += `
            </ul>
        </nav>
    </div>`;
    container.innerHTML = html;
}
function renderPaymentHistory(rows) {
    const tbody = document.getElementById('payments-tbody');
    if (!tbody) return;
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="table-message">Belum ada pendapatan</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map((row) => `
        <tr>
            <td class="mono-cell">${formatDateTime(row.created_at)}</td>
            <td class="mono-cell muted-cell">${escapeHtml(row.request_id || row.song_request_id || '-')}</td>
            <td>${escapeHtml(row.title || '-')}<br><small>${escapeHtml(row.artist || '')}</small></td>
            <td>${String(row.payment_method || '').toLowerCase() === 'midtrans_snap' ? 'Midtrans' : escapeHtml(row.payment_method || '-')}</td>
            <td class="mono-cell amount-cell">${formatCurrency(row.amount || 0)}</td>
            <td><span class="status-text ${financeStatusClass(row.payment_status)}"><i></i>${financeStatusLabel(row.payment_status)}</span></td>
        </tr>
    `).join('');
}
function renderRequestHistory(rows) {
    const tbody = document.getElementById('requests-tbody');
    if (!tbody) return;
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="table-message">Belum ada request</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map((row) => `
        <tr>
            <td class="mono-cell">${formatDateTime(row.requested_at)}</td>
            <td>${escapeHtml(row.guest_name || 'Anonim')}</td>
            <td>${escapeHtml(row.title || '-')}<br><small class="text-muted">${escapeHtml(row.artist || '')}</small></td>
            <td>${row.queue_type === 'priority' ? 'Antrean prioritas' : (row.queue_type === 'fifo' ? 'Antrean reguler (FIFO)' : '-')}</td>
            <td class="mono-cell amount-cell">${row.nominal ? formatCurrency(row.nominal) : '-'}</td>
            <td><span class="status-text ${financeStatusClass(row.status)}"><i></i>${financeStatusLabel(row.status)}</span></td>
        </tr>
    `).join('');
}
function renderWithdrawalHistory(rows) {
    const tbody = document.getElementById('withdrawals-tbody');
    if (!tbody) return;
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="table-message">Belum ada penarikan</td></tr>';
        return;
    }
    tbody.innerHTML = rows.map((row) => {
        const destType = row.destination_type === 'e_wallet' ? 'E-Wallet' : 'Transfer Bank';
        const accountNum = row.account_number_masked || row.account_number || '';
        const accInfo = accountNum ? `<br><small class="text-muted">${escapeHtml(accountNum)}${row.account_holder ? ' (' + escapeHtml(row.account_holder) + ')' : ''}</small>` : '';
        let extraMeta = '';
        if (row.status === 'completed' && row.transfer_reference) {
            extraMeta = `<div class="withdrawal-meta">Referensi: ${escapeHtml(row.transfer_reference)}</div>`;
        } else if (row.status === 'processing') {
            extraMeta = `<div class="withdrawal-meta">Sedang diproses admin</div>`;
        } else if ((row.status === 'failed' || row.status === 'rejected') && (row.failure_reason || row.notes)) {
            extraMeta = `<div class="withdrawal-meta is-error">${escapeHtml(row.failure_reason || row.notes)}</div>`;
        }
        return `
        <tr>
            <td class="mono-cell">${formatDateTime(row.created_at)}</td>
            <td class="mono-cell amount-cell">${formatCurrency(row.amount || 0)}</td>
            <td>${destType}</td>
            <td>${escapeHtml(row.bank_name || '-')}${accInfo}</td>
            <td>
                <span class="status-text ${financeStatusClass(row.status)}"><i></i>${escapeHtml(wdStatusLabel(row.status))}</span>
                ${extraMeta}
            </td>
        </tr>`;
    }).join('');
}
async function submitWithdrawalRequest(event) {
    event.preventDefault();
    const form = event.target;
    const btn = document.getElementById('withdrawalSubmitBtn');
    const formData = new FormData(form);
    const amountInput = document.getElementById('withdrawalAmountInput');
    if (amountInput) formData.set('amount', amountInput.value.replace(/\D/g, ''));
    formData.append(csrfName, csrfToken);
    btn.disabled = true;
    btn.textContent = 'Mengajukan';
    try {
        const res = await fetch('/admin/withdrawals/request', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        const json = await res.json().catch(() => ({ success: false, message: 'Respon tidak valid' }));
        if (res.ok && json.success) {
            showAlert(json.message || 'Penarikan saldo berhasil diajukan', 'success');
            form.reset();
            toggleWithdrawalDestination();
            await loadFinanceData();
        } else {
            const message = json.message || (json.errors ? Object.values(json.errors).join(', ') : 'Gagal mengajukan withdrawal');
            showAlert(message, 'danger');
        }
    } catch (e) {
        showAlert('Terjadi kesalahan: ' + e.message, 'danger');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Ajukan';
    }
}
// =====================
// Dashboard Fetch
// =====================
async function fetchDashboardUpdates() {
    try {
        const response = await fetch(`/song-request/webhook/queue/${cafeId}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (response.status === 401) {
            clearInterval(pollingInterval);
            showAlert('Sesi Anda telah berakhir. Silakan login kembali.', 'warning');
            setTimeout(() => window.location.href = '/auth/login', 2000);
            return;
        }
        const contentType = response.headers.get("content-type");
        if (!response.ok || !contentType || contentType.indexOf("application/json") === -1) {
            return;
        }
        const result = await response.json();
        if (!result.success) return;
        // Stats
        document.getElementById('statTodayRequests').textContent = result.stats.today_requests;
        document.getElementById('financeTodayIncome').textContent = formatCurrency(result.stats.daily_income);
        document.getElementById('financeBalance').textContent = formatCurrency(result.stats.available_balance);
        document.getElementById('statTotalWaiting').textContent = result.stats.total_waiting;
        renderQueueLists(result.queue);
        // Now Playing
        const newTrack = result.currently_playing;
        if (newTrack) {
            const trackChanged = !currentTrack || currentTrack.id !== newTrack.id;
            if (trackChanged) {
                currentTicketNumber = upcomingTrack && String(upcomingTrack.id) === String(newTrack.id)
                    ? upcomingTicketNumber
                    : (currentTicketNumber ? currentTicketNumber + 1 : (upcomingTicketNumber || 1));
                currentTrack = newTrack;
                hasPlayedOnce = true;
                if (newTrack.api_song_id) {
                    showSpotifyEmbed(newTrack.api_song_id);
                } else {
                    hideSpotifyEmbed();
                }
            }
            // Start or maintain duration timer for auto-play
            if (autoPlayEnabled && newTrack.duration) {
                if (trackChanged || !durationTimer) {
                    const serverTime = new Date(result.timestamp.replace(' ', 'T')).getTime();
                    const playedAt = new Date(newTrack.played_at.replace(' ', 'T')).getTime();
                    const elapsedSeconds = Math.max(0, Math.floor((serverTime - playedAt) / 1000));
                    const remainingSeconds = Math.max(0, newTrack.duration - elapsedSeconds);
                    startDurationTimer(
                        remainingSeconds + AUTOPLAY_GRACE_SECONDS,
                        newTrack.duration + AUTOPLAY_GRACE_SECONDS
                    );
                }
            } else if (!autoPlayEnabled && durationTimer) {
                stopDurationTimer();
            }
        } else {
            if (currentTrack) {
                currentTrack = null;
                hideSpotifyEmbed();
                stopDurationTimer();
            }
            // Auto play immediately if queue receives a track and player is idle
            if (autoPlayEnabled && !isPlayingNext) {
                const pC = parseInt(document.getElementById('priorityQueueBadge').textContent) || 0;
                const fC = parseInt(document.getElementById('fifoQueueBadge').textContent) || 0;
                if (pC > 0 || fC > 0) {
                    playNext();
                }
            }
        }
        updateTrackDetail();
        upcomingTicketNumber = currentTicketNumber + 1;
        renderNextTrackReceipt();
    } catch (e) {
        console.error("Dashboard update failed:", e);
    }
}
// =====================
// Now Playing Status
// =====================
function updateTrackDetail() {
    if (!currentTrack) {
        document.getElementById('spotifyPlaceholder').style.display = 'flex';
        document.getElementById('recordIcon').classList.remove('is-playing');
        document.getElementById('currentTrackNumber').textContent = '—';
        document.getElementById('currentQueueSource').textContent = 'Belum ada lagu';
        document.getElementById('currentQueueSource').classList.remove('is-priority');
        document.getElementById('markDoneButton').disabled = true;
        document.getElementById('openSpotifyLink').hidden = true;
        return;
    }
    document.getElementById('spotifyPlaceholder').style.display = 'none';
    if (currentTrack.api_song_id) {
        document.getElementById('spotifyEmbedWrapper').style.display = 'block';
    }
    const queueLabel = currentTrack.queue_type === 'priority' ? 'Antrean prioritas' : 'Antrean reguler (FIFO)';
    const number = String(currentTicketNumber || 1).padStart(2, '0');
    const source = document.getElementById('currentQueueSource');
    document.getElementById('recordIcon').classList.add('is-playing');
    document.getElementById('currentTrackNumber').textContent = `#${number}`;
    source.textContent = queueLabel;
    source.classList.toggle('is-priority', currentTrack.queue_type === 'priority');
    document.getElementById('spotifyEmbed').title = `Pemutar Spotify: ${currentTrack.title || 'Lagu'} oleh ${currentTrack.artist || 'artis tidak diketahui'}`;
    const markDoneButton = document.getElementById('markDoneButton');
    markDoneButton.disabled = false;
    markDoneButton.onclick = () => markDone(Number(currentTrack.id));
    const spotifyLink = document.getElementById('openSpotifyLink');
    if (currentTrack.spotify_url) {
        spotifyLink.href = currentTrack.spotify_url;
        spotifyLink.hidden = false;
    } else {
        spotifyLink.hidden = true;
    }
}
// =====================
// Queue Lists
// =====================
function renderQueueLists(queue) {
    const pList = document.getElementById('priorityQueueList');
    const fList = document.getElementById('fifoQueueList');
    const pendingList = document.getElementById('pendingPaymentList');
    const pItems = queue.priority || [];
    document.getElementById('priorityQueueBadge').textContent = pItems.length;
    pList.innerHTML = pItems.length === 0
        ? '<div class="queue-empty">Antrean kosong</div>'
        : pItems.map((item, i) => queueItemHTML(item, i, 'priority')).join('');
    const fItems = queue.fifo || [];
    document.getElementById('fifoQueueBadge').textContent = fItems.length;
    fList.innerHTML = fItems.length === 0
        ? '<div class="queue-empty">Antrean kosong</div>'
        : fItems.map((item, i) => queueItemHTML(item, i, 'fifo')).join('');
    const pendingItems = queue.pending_payments || [];
    document.getElementById('pendingPaymentBadge').textContent = pendingItems.length;
    pendingList.innerHTML = pendingItems.length === 0
        ? '<div class="queue-empty">Tidak ada request yang menunggu pembayaran</div>'
        : pendingItems.map((item, i) => queueItemHTML(item, i, 'pending')).join('');
    const aggregateSection = document.getElementById('aggregateQueueSection');
    const aggregateEnabled = queue.aggregate_enabled === true || queue.aggregate_enabled === 1 || queue.aggregate_enabled === '1';
    if (aggregateSection) aggregateSection.hidden = !aggregateEnabled;
    if (aggregateEnabled) renderAggregateQueue(queue.aggregates || []);
    upcomingTrack = getNextQueuedTrack(queue, aggregateEnabled);
    upcomingTicketNumber = currentTicketNumber + 1;
    renderNextTrackReceipt();
}
function getNextQueuedTrack(queue, aggregateEnabled) {
    if (aggregateEnabled && queue.aggregates && queue.aggregates.length) {
        const topAggregate = queue.aggregates[0];
        const candidates = [...(queue.priority || []), ...(queue.fifo || [])]
            .filter((item) => String(item.song_id) === String(topAggregate.song_id))
            .sort((left, right) => {
                const timeOrder = String(left.requested_at || '').localeCompare(String(right.requested_at || ''));
                return timeOrder || Number(left.id) - Number(right.id);
            });
        if (candidates.length) {
            const topDonor = [...candidates].sort((left, right) => {
                const amountOrder = Number(right.nominal || 0) - Number(left.nominal || 0);
                if (amountOrder) return amountOrder;
                const timeOrder = String(left.requested_at || '').localeCompare(String(right.requested_at || ''));
                return timeOrder || Number(left.id) - Number(right.id);
            })[0];
            return {
                ...candidates[0],
                receipt_nominal: topAggregate.total_nominal,
                receipt_request_count: topAggregate.request_count,
                receipt_is_aggregate: true,
                receipt_donor_name: topDonor.guest_name,
                receipt_donor_nominal: topDonor.nominal
            };
        }
        return {
            ...topAggregate,
            queue_type: Number(topAggregate.total_nominal) > 0 ? 'priority' : 'fifo',
            nominal: topAggregate.total_nominal,
            receipt_nominal: topAggregate.total_nominal,
            receipt_request_count: topAggregate.request_count,
            receipt_is_aggregate: true,
            receipt_donor_name: topAggregate.guest_name,
            receipt_donor_nominal: topAggregate.nominal,
            requested_at: topAggregate.first_requested_at
        };
    }
    const nextTrack = (queue.priority && queue.priority[0]) || (queue.fifo && queue.fifo[0]) || null;
    return nextTrack ? {
        ...nextTrack,
        receipt_nominal: nextTrack.nominal,
        receipt_is_aggregate: false,
        receipt_donor_name: nextTrack.guest_name
    } : null;
}
function renderNextTrackReceipt() {
    const receipt = document.getElementById('nextTrackReceipt');
    const playButton = document.getElementById('playNextButton');
    playButton.disabled = !upcomingTrack;
    if (!upcomingTrack) {
        receipt.innerHTML = '<span class="receipt-empty">Antrean kosong</span>';
        return;
    }
    const number = String(upcomingTicketNumber || 1).padStart(2, '0');
    const requestedAt = upcomingTrack.requested_at ? new Date(String(upcomingTrack.requested_at).replace(' ', 'T')) : null;
    const requestedTime = requestedAt && !Number.isNaN(requestedAt.getTime())
        ? requestedAt.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false })
        : '—';
    const priority = upcomingTrack.queue_type === 'priority';
    const isAggregate = upcomingTrack.receipt_is_aggregate === true;
    const receiptNominal = Number(upcomingTrack.receipt_nominal ?? upcomingTrack.nominal ?? 0);
    const receiptAmountLabel = isAggregate
        ? `Total saweran · ${Number(upcomingTrack.receipt_request_count) || 0} request`
        : (priority ? 'Saweran prioritas' : '');
    const donorName = String(upcomingTrack.receipt_donor_name || '').trim() || 'Anonim';
    const donorLabel = isAggregate ? 'Saweran terbesar dari' : 'Disawer oleh';
    const donorAmount = isAggregate && Number(upcomingTrack.receipt_donor_nominal) > 0
        ? ` · ${formatCurrency(upcomingTrack.receipt_donor_nominal)}`
        : '';
    const queueLabel = isAggregate ? 'Pilihan agregat' : (priority ? 'Antrean prioritas' : 'Reguler (FIFO)');
    receipt.innerHTML = `
        <div class="receipt-topline"><span class="receipt-number">#${number}</span><span class="receipt-time">${requestedTime}</span></div>
        <strong class="receipt-title">${escapeHtml(upcomingTrack.title || 'Judul tidak tersedia')}</strong>
        <span class="receipt-artist">${escapeHtml(upcomingTrack.artist || 'Artis tidak tersedia')}</span>
        ${receiptAmountLabel ? `<span class="receipt-amount-label">${escapeHtml(receiptAmountLabel)}</span><strong class="receipt-amount">${formatCurrency(receiptNominal)}</strong>` : ''}
        <span class="receipt-donor"><span>${donorLabel}</span> <strong>${escapeHtml(donorName)}</strong>${donorAmount ? `<span>${donorAmount}</span>` : ''}</span>
        <span class="receipt-divider"></span>
        <span class="receipt-source${priority || isAggregate ? ' is-priority' : ''}">${escapeHtml(queueLabel)}</span>
    `;
}
function renderAggregateQueue(aggregates) {
    const list = document.getElementById('aggregateQueueList');
    if (!list) return;
    if (!aggregates.length) {
        list.innerHTML = '<div class="queue-empty">Belum ada lagu yang menunggu</div>';
        return;
    }
    list.innerHTML = aggregates.map((item, index) => `
        <div class="queue-row">
            <span class="queue-number">#${String(index + 1).padStart(2, '0')}</span>
            <img src="${escapeHtml(item.thumbnail || defaultAlbumImage)}" alt="" width="40" height="40" onerror="this.onerror=null;this.src='${escapeHtml(defaultAlbumImage)}'">
            <div class="queue-song"><strong>${escapeHtml(item.title || 'Judul tidak tersedia')}</strong><span>${escapeHtml(item.artist || 'Artis tidak tersedia')} · ${Number(item.request_count) || 0} request</span></div>
            <span class="queue-amount">${formatCurrency(item.total_nominal)}</span>
        </div>
    `).join('');
}
function queueItemHTML(item, idx, type) {
    const queueNumber = String(idx + 1).padStart(2, '0');
    const rowClass = type === 'priority' && idx === 0 ? ' queue-row-priority' : '';
    const imageUrl = escapeHtml(item.thumbnail || defaultAlbumImage);
    const amount = (type === 'priority' && item.nominal > 0) ? `<span class="queue-amount">${formatCurrency(item.nominal)}</span>` : '';
    const meta = type === 'pending'
        ? `<span class="queue-pending"><span class="queue-amount">${formatCurrency(item.nominal || 0)}</span><span class="queue-duration">Menunggu</span></span>`
        : `<span class="queue-duration">${formatDuration(item.duration)}</span>`;
    return `
        <div class="queue-row${rowClass}">
            <span class="queue-number">#${queueNumber}</span>
            <img src="${imageUrl}" alt="" width="40" height="40" onerror="this.onerror=null;this.src='${escapeHtml(defaultAlbumImage)}'">
            <div class="queue-song"><strong>${escapeHtml(item.title || 'Judul tidak tersedia')}</strong><span>${escapeHtml(item.artist || 'Artis tidak tersedia')}</span></div>
            ${type === 'pending' ? meta : (amount || meta)}
        </div>
    `;
}
// =====================
// API Calls
// =====================
async function playNext() {
    if (isPlayingNext) return;
    isPlayingNext = true;
    try {
        const res = await fetch('/admin/play-next', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: `cafe_id=${cafeId}`
        });
        if (res.status === 401) {
            showAlert('Sesi Anda telah berakhir. Silakan login kembali.', 'warning');
            setTimeout(() => window.location.href = '/auth/login', 2000);
            return;
        }
        const contentType = res.headers.get("content-type");
        if (!res.ok || !contentType || contentType.indexOf("application/json") === -1) {
            const text = await res.text();
            console.error("Non-JSON Response from play-next:", text);
            showAlert('Gagal memutar lagu: Terjadi kesalahan server', 'danger');
            return;
        }
        const result = await res.json();
        if (result.success) {
            if (result.spotify_playback && result.spotify_playback.status) {
                if (result.spotify_playback.status === 'success') {
                    showAlert(result.spotify_playback.message, 'success');
                } else {
                    showAlert(result.spotify_playback.message, 'warning');
                }
            } else {
                showAlert('Lagu berikutnya siap diputar', 'success');
            }
            if (result.song?.api_song_id) showSpotifyEmbed(result.song.api_song_id);
            await fetchDashboardUpdates();
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (e) {
        showAlert('Gagal memutar lagu: ' + e.message, 'danger');
    } finally {
        isPlayingNext = false;
    }
}
async function markDone(requestId) {
    stopDurationTimer();
    try {
        const res = await fetch('/admin/mark-done', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: `cafe_id=${cafeId}&request_id=${requestId}`
        });
        if (res.status === 401) {
            showAlert('Sesi Anda telah berakhir. Silakan login kembali.', 'warning');
            setTimeout(() => window.location.href = '/auth/login', 2000);
            return;
        }
        const contentType = res.headers.get("content-type");
        if (!res.ok || !contentType || contentType.indexOf("application/json") === -1) {
            const text = await res.text();
            console.error("Non-JSON Response from mark-done:", text);
            showAlert('Gagal menandai selesai: Terjadi kesalahan server', 'danger');
            return;
        }
        const result = await res.json();
        if (result.success) {
            showAlert('Lagu ditandai selesai', 'success');
            currentTrack = null;
            hideSpotifyEmbed();
            await fetchDashboardUpdates();
            if (autoPlayEnabled) {
                const pC = parseInt(document.getElementById('priorityQueueBadge').textContent) || 0;
                const fC = parseInt(document.getElementById('fifoQueueBadge').textContent) || 0;
                if (pC > 0 || fC > 0) {
                    playNext();
                }
            }
        } else {
            showAlert(result.message, 'warning');
        }
    } catch (e) {
        showAlert('Terjadi kesalahan: ' + e.message, 'danger');
    }
}
// =====================
// Init
// =====================
document.addEventListener('DOMContentLoaded', () => {
    fetchDashboardUpdates();
    pollingInterval = setInterval(fetchDashboardUpdates, 3000);
});
window.onbeforeunload = () => { clearInterval(pollingInterval); stopDurationTimer(); };
</script>
<?= $this->endSection() ?>
