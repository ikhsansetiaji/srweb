<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<link href="<?= base_url('assets/css/pages/user-profile.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="container-lg py-5">
    <div class="profile-container">
        <div class="profile-card shadow">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <span class="fs-5 fw-bold text-dark"><i class="fas fa-id-card text-danger me-2"></i>Profil Pengguna</span>
                <a href="/user/dashboard" class="btn btn-outline-dark btn-sm rounded-pill px-3">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>

            <!-- Profile Header -->
            <div class="profile-header">
                <?php 
                    $initials = '';
                    if (!empty($user['name'])) {
                        $parts = explode(' ', $user['name']);
                        $initials = strtoupper(substr($parts[0], 0, 1) . (count($parts) > 1 ? substr($parts[1], 0, 1) : ''));
                    } else {
                        $initials = 'U';
                    }
                ?>
                <div class="profile-avatar">
                    <?= esc($initials) ?>
                </div>
                <div class="profile-info">
                    <h3><?= esc($user['name'] ?? 'Penikmat Musik') ?></h3>
                    <div class="role-badge">
                        <i class="fas fa-user-check me-1"></i><?= ucfirst(esc($user['role'] ?? 'user')) ?>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-row">
                <div class="stat-box">
                    <div class="value"><?= esc($totalRequests) ?></div>
                    <div class="label">Total Request Lagu</div>
                </div>
                <div class="stat-box">
                    <div class="value">Rp <?= number_format($totalSpent, 2, ',', '.') ?></div>
                    <div class="label">Pembayaran Berhasil</div>
                </div>
                <a href="/user/history" class="stat-box text-decoration-none">
                    <div class="value"><?= esc($pendingPayments ?? 0) ?></div>
                    <div class="label">Perlu Pembayaran</div>
                </a>
            </div>

            <!-- Form Edit -->
            <form id="profileForm">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="PUT">

                <div class="form-group-sr">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" class="form-control-sr" value="<?= esc($user['name'] ?? '') ?>" required>
                </div>

                <div class="form-group-sr">
                    <label for="username">Username</label>
                    <input type="text" id="username" class="form-control-sr" value="<?= esc($user['username'] ?? '-') ?>" disabled>
                </div>

                <div class="form-group-sr">
                    <label for="email">Alamat Email</label>
                    <input type="email" id="email" class="form-control-sr" value="<?= esc($user['email'] ?? '') ?>" disabled>
                    <small class="text-muted mt-1 d-block"><i class="fas fa-info-circle me-1"></i>Email dan Username tidak dapat diubah.</small>
                </div>

                <!-- Nomor HP & WhatsApp -->
                <div class="form-group-sr">
                    <label for="phone">Nomor Handphone (HP)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border"><i class="fas fa-phone-alt text-danger"></i></span>
                        <input type="tel" id="phone" name="phone" class="form-control form-control-lg border-start-0" value="<?= esc($user['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
                    </div>
                    <small class="text-muted mt-1 d-block">Nomor kontak utama akun Anda.</small>
                </div>

                <?php 
                    $userPhone = trim((string)($user['phone'] ?? ''));
                    $userWa = trim((string)($user['phone_wa'] ?? ''));
                    $isSameWa = empty($userWa) || ($userPhone !== '' && ($userPhone === $userWa || '62'.ltrim($userPhone, '0') === $userWa));
                    $waEnabled = \App\Services\WhatsAppNotificationService::parseBoolean($user['wa_notif_enabled'] ?? true);
                ?>

                <div class="p-3 mb-4 rounded-3 border bg-light">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="fw-bold text-dark">
                            <i class="fab fa-whatsapp text-success me-1"></i> Notifikasi WhatsApp
                        </div>
                        <?php if (!empty($userWa)): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 small">
                                <i class="fas fa-check-circle me-1"></i> Terhubung
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="is_wa_same" name="is_wa_same" value="1" <?= $isSameWa ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="is_wa_same">
                            Nomor WhatsApp sama dengan Nomor HP di atas
                        </label>
                    </div>

                    <div id="profileWaSeparate" style="<?= $isSameWa ? 'display: none;' : '' ?>" class="mt-2 pt-2 border-top">
                        <label for="phone_wa" class="form-label small fw-bold text-dark">Nomor WhatsApp Khusus</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white"><i class="fab fa-whatsapp text-success"></i></span>
                            <input type="tel" class="form-control" id="phone_wa" name="phone_wa" value="<?= esc($userWa) ?>" placeholder="Contoh: 081234567890">
                        </div>
                        <small class="text-muted d-block mt-1">Gunakan nomor ini khusus untuk pengiriman pesan WhatsApp.</small>
                    </div>

                    <div class="form-check form-switch mt-3 pt-2 border-top">
                        <input class="form-check-input" type="checkbox" id="wa_notif_enabled" name="wa_notif_enabled" value="1" <?= $waEnabled ? 'checked' : '' ?>>
                        <label class="form-check-label small text-dark fw-semibold" for="wa_notif_enabled">
                            Aktifkan notifikasi otomatis via WhatsApp
                        </label>
                        <div class="text-muted small">Menerima update saat pembayaran berhasil/gagal, lagu masuk antrean, mulai diputar, dan selesai diputar.</div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 flex-wrap profile-actions">
                    <button type="button" class="btn btn-outline-danger rounded-pill px-4" id="testEmailBtn">
                        <i class="fas fa-paper-plane me-2"></i>Kirim Email Percobaan
                    </button>
                    <button type="submit" class="btn-save-profile" id="submitBtn">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('js') ?>
<script>
// Toggle separate WA input in profile
const isWaSameProfile = document.getElementById('is_wa_same');
const profileWaSeparate = document.getElementById('profileWaSeparate');
const phoneWaProfile = document.getElementById('phone_wa');

if (isWaSameProfile && profileWaSeparate) {
    isWaSameProfile.addEventListener('change', function() {
        if (this.checked) {
            profileWaSeparate.style.display = 'none';
        } else {
            profileWaSeparate.style.display = 'block';
            if (phoneWaProfile) phoneWaProfile.focus();
        }
    });
}

document.getElementById('profileForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    const nameInput = document.getElementById('name').value;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
    
    try {
        const formData = new FormData(this);
        
        const response = await fetch('/user/profile', {
            method: 'POST', // standard POST to support FormData + spoofed PUT
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });
        
        const data = await response.json();
        
        if (response.ok && data.success) {
            showAlert(data.message || 'Profil berhasil disimpan!', 'success');
            // Update the display name in the page header
            document.querySelector('.profile-info h3').textContent = nameInput;
            
            // Generate new avatar initials
            const parts = nameInput.trim().split(' ');
            const initials = (parts[0].charAt(0) + (parts.length > 1 ? parts[1].charAt(0) : '')).toUpperCase();
            document.querySelector('.profile-avatar').textContent = initials;
            
            // Also update navbar if present
            const navUser = document.querySelector('.dropdown-toggle');
            if (navUser) {
                navUser.innerHTML = `<i class="fas fa-user-circle me-1"></i>${nameInput}`;
            }
        } else {
            let errMsg = data.message || 'Terjadi kesalahan saat menyimpan profil';
            if (data.errors && Object.keys(data.errors).length > 0) {
                errMsg = Object.values(data.errors).join('<br>');
            }
            showAlert(errMsg, 'danger');
        }
    } catch (error) {
        showAlert('Koneksi bermasalah: ' + error.message, 'danger');
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-save"></i> Simpan Perubahan';
    }
});

document.getElementById('testEmailBtn').addEventListener('click', async function() {
    const button = this;
    const csrfTokenName = '<?= csrf_token() ?>';
    const csrfTokenInput = document.querySelector(`input[name="${csrfTokenName}"]`);
    const formData = new FormData();

    if (csrfTokenInput) {
        formData.append(csrfTokenName, csrfTokenInput.value);
    }

    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Mengirim...';

    try {
        const response = await fetch('/user/email-test', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        const data = await response.json();

        if (response.ok && data.success) {
            showAlert(data.message || 'Email percobaan berhasil dikirim', 'success');
        } else {
            showAlert(data.message || 'Gagal mengirim email percobaan', 'danger');
        }
    } catch (error) {
        showAlert('Koneksi bermasalah: ' + error.message, 'danger');
    } finally {
        button.disabled = false;
        button.innerHTML = '<i class="fas fa-paper-plane me-2"></i>Kirim Email Percobaan';
    }
});
</script>
<?= $this->endSection() ?>
