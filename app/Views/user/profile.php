<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
    $parts = preg_split('/\s+/', trim((string) ($user['name'] ?? ''))) ?: [];
    $initials = strtoupper(substr($parts[0] ?? 'U', 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    $username = trim((string) ($user['username'] ?? ''));
    $userPhone = trim((string) ($user['phone'] ?? ''));
    $userWa = trim((string) ($user['phone_wa'] ?? ''));
    $isSameWa = $userWa === '' || ($userPhone !== '' && ($userPhone === $userWa || '62' . ltrim($userPhone, '0') === $userWa));
    $waEnabled = \App\Services\WhatsAppNotificationService::parseBoolean($user['wa_notif_enabled'] ?? true);
    $roleLabels = ['user' => 'Pengguna', 'admin' => 'Admin kafe', 'superadmin' => 'Superadmin'];
?>
<div class="sr-page">
    <div class="sr-wrap sr-wrap-narrow">
        <a href="/user/dashboard" class="sr-back"><?= sr_icon('arrow-left') ?>Dashboard</a>

        <div class="sr-profile-id">
            <span class="sr-avatar" aria-hidden="true" id="profileAvatar"><?= esc($initials) ?></span>
            <div>
                <h1 id="profileName"><?= esc($user['name'] ?? 'Pengguna') ?></h1>
                <p><span id="profileHandle"><?= $username !== '' ? '@' . esc($username) : esc($user['email'] ?? '') ?></span> · <?= esc($roleLabels[$user['role'] ?? 'user'] ?? 'Pengguna') ?></p>
            </div>
        </div>

        <section class="sr-stats sr-stats-3" aria-label="Ringkasan akun">
            <div class="sr-stat">
                <p class="sr-stat-label">Total request</p>
                <p class="sr-stat-value"><?= (int) $totalRequests ?></p>
            </div>
            <div class="sr-stat">
                <p class="sr-stat-label">Saweran berhasil</p>
                <p class="sr-stat-value"><?= esc(sr_rupiah($totalSpent)) ?></p>
            </div>
            <a href="/user/history" class="sr-stat<?= ((int) ($pendingPayments ?? 0)) > 0 ? ' is-key' : '' ?>">
                <p class="sr-stat-label">Menunggu pembayaran</p>
                <p class="sr-stat-value"><?= (int) ($pendingPayments ?? 0) ?></p>
            </a>
        </section>

        <form id="profileForm" class="sr-card" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="_method" value="PUT">

            <div class="sr-form-section">
                <h2>Akun</h2>
                <p>Username dan email dipakai untuk masuk ke web dan aplikasi</p>
                <div class="sr-form-grid">
                    <label class="sr-field is-wide" for="name">
                        <span class="sr-label">Nama lengkap</span>
                        <input type="text" id="name" name="name" class="sr-input" value="<?= esc($user['name'] ?? '', 'attr') ?>" maxlength="100" required autocomplete="name">
                    </label>
                    <div class="sr-field">
                        <label class="sr-label" for="username">Username</label>
                        <?php if ($username !== ''): ?>
                            <div class="sr-input-wrap sr-input-prefix">
                                <input type="text" id="username" class="sr-input" value="<?= esc($username, 'attr') ?>" readonly>
                            </div>
                            <span class="sr-hint">Username tidak dapat diubah</span>
                        <?php else: ?>
                            <div class="sr-input-wrap sr-input-prefix">
                                <input type="text" id="username" name="username" class="sr-input" maxlength="30" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="namakamu">
                            </div>
                            <span class="sr-hint" id="usernameHint">Akunmu belum punya username. Pilih sekali, tidak bisa diubah setelah disimpan</span>
                        <?php endif; ?>
                    </div>
                    <div class="sr-field">
                        <label class="sr-label" for="email">Email</label>
                        <input type="email" id="email" class="sr-input" value="<?= esc($user['email'] ?? '', 'attr') ?>" readonly>
                        <span class="sr-hint">Email tidak dapat diubah</span>
                    </div>
                </div>
            </div>

            <div class="sr-form-section">
                <h2>Kontak dan WhatsApp</h2>
                <p>Notifikasi status request dikirim ke nomor WhatsApp</p>
                <label class="sr-field" for="phone">
                    <span class="sr-label">Nomor HP</span>
                    <input type="tel" id="phone" name="phone" class="sr-input" value="<?= esc($userPhone, 'attr') ?>" placeholder="08xxxxxxxxxx" maxlength="20" autocomplete="tel">
                </label>
                <div class="sr-field">
                    <label class="sr-check" for="is_wa_same">
                        <input type="checkbox" id="is_wa_same" name="is_wa_same" value="1" <?= $isSameWa ? 'checked' : '' ?>>
                        <span>Nomor WhatsApp sama dengan nomor HP</span>
                    </label>
                    <div id="profileWaSeparate" class="sr-subfield" <?= $isSameWa ? 'hidden' : '' ?>>
                        <label class="sr-label" for="phone_wa">Nomor WhatsApp</label>
                        <input type="tel" class="sr-input" id="phone_wa" name="phone_wa" value="<?= esc($userWa, 'attr') ?>" placeholder="08xxxxxxxxxx" maxlength="20">
                    </div>
                    <label class="sr-check" for="wa_notif_enabled">
                        <input type="checkbox" id="wa_notif_enabled" name="wa_notif_enabled" value="1" <?= $waEnabled ? 'checked' : '' ?>>
                        <span>Kirim notifikasi lewat WhatsApp<small>Saat pembayaran berhasil atau gagal, lagu masuk antrean, mulai diputar, dan selesai</small></span>
                    </label>
                </div>
            </div>

            <div class="sr-form-actions">
                <a href="/user/dashboard" class="sr-btn sr-btn-quiet">Batal</a>
                <button type="submit" class="sr-btn sr-btn-primary" id="submitBtn">Simpan perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<script>
(function () {
    const isWaSame = document.getElementById('is_wa_same');
    const waSeparate = document.getElementById('profileWaSeparate');
    const phoneWa = document.getElementById('phone_wa');
    isWaSame.addEventListener('change', function () {
        waSeparate.hidden = this.checked;
        if (!this.checked) phoneWa.focus();
    });

    const usernameInput = document.querySelector('#username[name="username"]');
    if (usernameInput) {
        usernameInput.addEventListener('input', function () {
            this.value = this.value.toLowerCase().replace(/\s+/g, '');
        });
    }

    const form = document.getElementById('profileForm');
    const submitBtn = document.getElementById('submitBtn');
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const nameValue = document.getElementById('name').value.trim();
        if (!nameValue) {
            showAlert('Nama lengkap wajib diisi', 'danger');
            return;
        }
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan…';
        try {
            const response = await fetch('/user/profile', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (response.ok && data.success) {
                showAlert(data.message || 'Profil berhasil diperbarui', 'success');
                document.getElementById('profileName').textContent = nameValue;
                const parts = nameValue.split(/\s+/);
                document.getElementById('profileAvatar').textContent =
                    (parts[0].charAt(0) + (parts.length > 1 ? parts[1].charAt(0) : '')).toUpperCase();
                if (data.username && usernameInput) {
                    document.getElementById('profileHandle').textContent = '@' + data.username;
                    usernameInput.value = data.username;
                    usernameInput.readOnly = true;
                    usernameInput.removeAttribute('name');
                    document.getElementById('usernameHint').textContent = 'Username tidak dapat diubah';
                }
            } else {
                let message = data.message || 'Profil belum dapat disimpan';
                if (data.errors && Object.keys(data.errors).length > 0) {
                    message = Object.values(data.errors).join('<br>');
                }
                showAlert(message, 'danger');
            }
        } catch (error) {
            showAlert('Koneksi bermasalah: ' + error.message, 'danger');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan perubahan';
        }
    });
})();
</script>
<?= $this->endSection() ?>
