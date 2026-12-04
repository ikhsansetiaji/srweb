<?= $this->extend('layout/app') ?>

<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/device-verification.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="vd-wrap">
    <div class="vd-card">
        <!-- Header -->
        <div class="vd-header">
            <div class="vd-shield-icon">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1>Verifikasi Perangkat</h1>
            <p>Kami mendeteksi login dari perangkat baru.<br>Konfirmasi identitas Anda untuk melanjutkan.</p>
        </div>

        <!-- Body -->
        <div class="vd-body">
            <!-- Device info -->
            <div class="vd-device-info">
                <i class="fas fa-laptop"></i>
                <span id="deviceInfoText">
                    <strong>Perangkat baru terdeteksi.</strong><br>
                    Verifikasi diperlukan untuk keamanan akun superadmin Anda.
                </span>
            </div>

            <!-- Email target -->
            <div class="vd-email-badge">
                <div class="label">OTP akan dikirim ke</div>
                <div class="email"><i class="fas fa-envelope me-2" style="opacity:.6"></i><?= esc($userEmail) ?></div>
            </div>

            <!-- Alert -->
            <div class="vd-alert" id="vdAlert"></div>

            <!-- Step 1: Kirim OTP -->
            <div id="step1">
                <button class="btn-send-otp" id="btnSendOtp" onclick="sendOtp()">
                    <i class="fas fa-paper-plane"></i> Kirim Kode OTP ke Email
                </button>
            </div>

            <!-- Step 2: Masukkan OTP -->
            <div class="otp-section" id="step2">
                <p class="otp-label">Masukkan 6 digit kode OTP yang dikirim ke email Anda:</p>
                <div class="otp-inputs" id="otpInputs">
                    <input type="text" class="otp-digit" id="d0" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="one-time-code">
                    <input type="text" class="otp-digit" id="d1" maxlength="1" inputmode="numeric" pattern="[0-9]">
                    <input type="text" class="otp-digit" id="d2" maxlength="1" inputmode="numeric" pattern="[0-9]">
                    <input type="text" class="otp-digit" id="d3" maxlength="1" inputmode="numeric" pattern="[0-9]">
                    <input type="text" class="otp-digit" id="d4" maxlength="1" inputmode="numeric" pattern="[0-9]">
                    <input type="text" class="otp-digit" id="d5" maxlength="1" inputmode="numeric" pattern="[0-9]">
                </div>

                <div class="otp-timer" id="otpTimer">
                    OTP berlaku selama <span id="timerCount">10:00</span>
                </div>

                <!-- Trust device checkbox -->
                <div class="trust-check">
                    <input type="checkbox" id="trustDevice" checked>
                    <label for="trustDevice">
                        <strong>Percayai perangkat ini</strong> selama 30 hari<br>
                        Saya tidak perlu verifikasi lagi di perangkat ini
                    </label>
                </div>

                <button class="btn-verify-otp" id="btnVerifyOtp" onclick="verifyOtp()" disabled>
                    <i class="fas fa-check-circle"></i> Verifikasi & Masuk
                </button>

                <div class="otp-resend">
                    <button id="btnResend" onclick="resendOtp()" class="">
                        <i class="fas fa-redo me-1"></i>Kirim ulang OTP
                        <span id="resendTimer"></span>
                    </button>
                </div>

                <div class="security-tip">
                    <i class="fas fa-exclamation-triangle fa-sm"></i>
                    <p>Jangan berikan kode OTP ini kepada siapapun termasuk tim support. OTP berlaku 10 menit.</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="vd-footer">
            <a href="/auth/logout"><i class="fas fa-sign-out-alt me-1"></i>Batal & Keluar</a>
        </div>
    </div>
</div>

<script>
(function () {
    // Deteksi device info
    const ua = navigator.userAgent;
    let deviceType = 'Desktop';
    if (/Mobile|Android|iPhone/.test(ua)) deviceType = 'Mobile';
    else if (/iPad|Tablet/.test(ua)) deviceType = 'Tablet';
    document.getElementById('deviceInfoText').innerHTML =
        `<strong>${deviceType} baru terdeteksi.</strong><br>` +
        `Browser: ${detectBrowser(ua)} · Verifikasi diperlukan untuk keamanan.`;

    function detectBrowser(ua) {
        if (ua.includes('Chrome') && !ua.includes('Edg')) return 'Chrome';
        if (ua.includes('Firefox')) return 'Firefox';
        if (ua.includes('Safari') && !ua.includes('Chrome')) return 'Safari';
        if (ua.includes('Edg')) return 'Edge';
        return 'Browser Lain';
    }

    // OTP digit auto-focus
    const digits = document.querySelectorAll('.otp-digit');
    digits.forEach((el, i) => {
        el.addEventListener('input', function (e) {
            this.value = this.value.replace(/[^0-9]/g, '');
            this.classList.toggle('filled', this.value !== '');
            if (this.value && i < 5) digits[i + 1].focus();
            checkOtpComplete();
        });
        el.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !this.value && i > 0) {
                digits[i - 1].focus();
                digits[i - 1].value = '';
                digits[i - 1].classList.remove('filled');
                checkOtpComplete();
            }
        });
        el.addEventListener('paste', function (e) {
            e.preventDefault();
            const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
            if (text.length === 6) {
                digits.forEach((d, idx) => {
                    d.value = text[idx] || '';
                    d.classList.toggle('filled', !!d.value);
                });
                digits[5].focus();
                checkOtpComplete();
            }
        });
    });

    function checkOtpComplete() {
        const otp = getOtp();
        document.getElementById('btnVerifyOtp').disabled = otp.length < 6;
    }

    // Timer countdown
    let timerInterval = null;
    window.startTimer = function (seconds) {
        clearInterval(timerInterval);
        const el = document.getElementById('timerCount');
        const resendBtn = document.getElementById('btnResend');
        const resendTimer = document.getElementById('resendTimer');
        let remaining = seconds;

        timerInterval = setInterval(() => {
            const m = Math.floor(remaining / 60).toString().padStart(2, '0');
            const s = (remaining % 60).toString().padStart(2, '0');
            el.textContent = `${m}:${s}`;

            // Enable resend after 60s
            if (remaining <= (seconds - 60)) {
                resendBtn.classList.add('active');
                resendBtn.textContent = 'Kirim ulang OTP';
            } else {
                const wait = seconds - 60 - (seconds - remaining);
                resendTimer.textContent = ` (${wait}s)`;
            }

            remaining--;
            if (remaining < 0) {
                clearInterval(timerInterval);
                el.textContent = '00:00';
                el.style.color = '#f87171';
                showAlert('Kode OTP sudah expired. Minta kode baru.', 'error');
            }
        }, 1000);
    };

    window.getOtp = function () {
        return Array.from(digits).map(d => d.value).join('');
    };

    window.showAlert = function (msg, type) {
        const el = document.getElementById('vdAlert');
        el.className = `vd-alert show ${type}`;
        el.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle'}"></i> ${msg}`;
        setTimeout(() => el.classList.remove('show'), 6000);
    };

    window.sendOtp = async function () {
        const btn = document.getElementById('btnSendOtp');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';

        try {
            const res = await fetch('/superadmin/send-otp', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' }
            });
            const data = await res.json();

            if (data.success) {
                showAlert(data.message, 'success');
                document.getElementById('step1').style.display = 'none';
                const step2 = document.getElementById('step2');
                step2.classList.add('show');
                startTimer(600); // 10 menit
                digits[0].focus();
            } else {
                showAlert(data.message || 'Gagal mengirim OTP.', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Kode OTP ke Email';
            }
        } catch (err) {
            showAlert('Terjadi kesalahan. Coba lagi.', 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Kode OTP ke Email';
        }
    };

    window.resendOtp = async function () {
        const btn = document.getElementById('btnResend');
        if (!btn.classList.contains('active')) return;
        btn.classList.remove('active');
        digits.forEach(d => { d.value = ''; d.classList.remove('filled', 'error'); });
        document.getElementById('btnVerifyOtp').disabled = true;

        try {
            const res = await fetch('/superadmin/send-otp', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' }
            });
            const data = await res.json();
            showAlert(data.message || (data.success ? 'OTP baru terkirim.' : 'Gagal.'), data.success ? 'success' : 'error');
            if (data.success) {
                startTimer(600);
                digits[0].focus();
            }
        } catch {
            showAlert('Gagal mengirim ulang OTP.', 'error');
        }
    };

    window.verifyOtp = async function () {
        const otp  = getOtp();
        const trust = document.getElementById('trustDevice').checked;
        const btn  = document.getElementById('btnVerifyOtp');

        if (otp.length < 6) return;

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memverifikasi...';

        try {
            const res = await fetch('/superadmin/verify-otp', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' },
                body: JSON.stringify({ otp, trust_device: trust }),
            });
            const data = await res.json();

            if (data.success) {
                showAlert('✓ Verifikasi berhasil! Mengarahkan...', 'success');
                clearInterval(timerInterval);
                setTimeout(() => { window.location.href = data.redirect || '/superadmin/dashboard'; }, 1200);
            } else {
                digits.forEach(d => d.classList.add('error'));
                setTimeout(() => digits.forEach(d => d.classList.remove('error')), 500);
                showAlert(data.message || 'OTP salah.', 'error');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Verifikasi & Masuk';
                digits[0].focus();
                digits.forEach(d => { d.value = ''; d.classList.remove('filled'); });
            }
        } catch (err) {
            showAlert('Terjadi kesalahan: ' + err.message, 'error');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-circle"></i> Verifikasi & Masuk';
        }
    };
})();
</script>

<?= $this->endSection() ?>
