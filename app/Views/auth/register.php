<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="sr-page sr-auth">
    <div class="sr-auth-card is-wide sr-rise">
        <h1>Daftar akun</h1>
        <p class="sr-auth-lead">Akun dipakai untuk request lagu, melihat riwayat, dan menerima notifikasi antrean</p>
        <form id="registerForm" method="POST" action="<?= site_url('auth/register') ?>" novalidate>
            <div class="sr-form-grid-auth">
                <div class="sr-field">
                    <label class="sr-label" for="name">Nama lengkap</label>
                    <input type="text" class="sr-input" id="name" name="name" maxlength="100" required autocomplete="name">
                    <span class="sr-hint is-error" data-error-for="name"></span>
                </div>
                <div class="sr-field">
                    <label class="sr-label" for="username">Username</label>
                    <div class="sr-input-wrap sr-input-prefix">
                        <input type="text" class="sr-input" id="username" name="username" minlength="3" maxlength="30" required autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="namakamu" aria-describedby="usernameHint">
                    </div>
                    <span class="sr-hint" id="usernameHint" data-error-for="username">3-30 karakter: huruf kecil, angka, titik, atau garis bawah</span>
                </div>
            </div>
            <div class="sr-field">
                <label class="sr-label" for="email">Email</label>
                <input type="email" class="sr-input" id="email" name="email" maxlength="100" required autocomplete="email">
                <span class="sr-hint is-error" data-error-for="email"></span>
            </div>

            <div class="sr-auth-group">
                <p class="sr-auth-group-title">Kontak</p>
                <div class="sr-field">
                    <label class="sr-label" for="phone">Nomor HP</label>
                    <input type="tel" class="sr-input" id="phone" name="phone" placeholder="081234567890" maxlength="20" required autocomplete="tel">
                    <span class="sr-hint" data-error-for="phone">Untuk kontak dan notifikasi akun</span>
                </div>
                <div class="sr-field">
                    <label class="sr-check" for="is_wa_same">
                        <input type="checkbox" id="is_wa_same" name="is_wa_same" value="1" checked>
                        <span>Nomor WhatsApp sama dengan nomor HP</span>
                    </label>
                    <div id="waSeparateSection" class="sr-subfield" hidden>
                        <label class="sr-label" for="phone_wa">Nomor WhatsApp</label>
                        <input type="tel" class="sr-input" id="phone_wa" name="phone_wa" placeholder="081234567890" maxlength="20">
                    </div>
                    <label class="sr-check" for="wa_notif_enabled">
                        <input type="checkbox" id="wa_notif_enabled" name="wa_notif_enabled" value="1" checked>
                        <span>Kirim notifikasi lewat WhatsApp<small>Status antrean, pemutaran, dan pembayaran</small></span>
                    </label>
                </div>
            </div>

            <div class="sr-auth-group">
                <p class="sr-auth-group-title">Kata sandi</p>
                <div class="sr-form-grid-auth">
                    <div class="sr-field">
                        <label class="sr-label" for="password">Kata sandi</label>
                        <div class="sr-input-wrap">
                            <input type="password" class="sr-input" id="password" name="password" minlength="8" required autocomplete="new-password">
                            <button type="button" class="sr-reveal" data-reveal="password" aria-label="Tampilkan kata sandi"><?= sr_icon('eye') ?></button>
                        </div>
                    </div>
                    <div class="sr-field">
                        <label class="sr-label" for="password_confirm">Ulangi kata sandi</label>
                        <div class="sr-input-wrap">
                            <input type="password" class="sr-input" id="password_confirm" name="password_confirm" minlength="8" required autocomplete="new-password">
                            <button type="button" class="sr-reveal" data-reveal="password_confirm" aria-label="Tampilkan kata sandi"><?= sr_icon('eye') ?></button>
                        </div>
                    </div>
                </div>
                <span class="sr-hint" data-error-for="password">Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka</span>
                <span class="sr-hint is-error" data-error-for="password_confirm"></span>
            </div>

            <div class="sr-notice sr-notice-gap"><?= sr_icon('info') ?><span>Akun baru terdaftar sebagai pengguna. Akses admin kafe diberikan oleh superadmin setelah pengajuan kemitraan disetujui.</span></div>
            <button type="submit" id="registerSubmitBtn" class="sr-btn sr-btn-primary sr-btn-block">Daftar</button>
        </form>
        <p class="sr-auth-alt">Sudah punya akun? <a href="/auth/login">Masuk</a></p>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('auth/_reveal_script') ?>
<script>
(function () {
    const USERNAME_RE = /^(?!\.)(?!.*\.\.)[a-z0-9._]{3,30}(?<!\.)$/;
    const USERNAME_RULE = '3-30 karakter: huruf kecil, angka, titik, atau garis bawah';
    const form = document.getElementById('registerForm');
    const isWaSame = document.getElementById('is_wa_same');
    const waSection = document.getElementById('waSeparateSection');
    const phoneWa = document.getElementById('phone_wa');
    const phone = document.getElementById('phone');
    const usernameInput = document.getElementById('username');
    const usernameHint = document.getElementById('usernameHint');
    const defaultHints = {};
    document.querySelectorAll('[data-error-for]').forEach(el => { defaultHints[el.dataset.errorFor] = el.textContent; });

    function setHint(field, msg, state) {
        const hint = document.querySelector(`[data-error-for="${field}"]`);
        const input = document.getElementById(field);
        if (input) input.classList.toggle('is-invalid', state === 'error');
        if (!hint) return;
        hint.textContent = msg ?? defaultHints[field] ?? '';
        hint.classList.toggle('is-error', state === 'error' || (!msg && !defaultHints[field]));
        hint.classList.toggle('is-ok', state === 'ok');
    }

    isWaSame.addEventListener('change', function () {
        waSection.hidden = this.checked;
        if (this.checked) { phoneWa.value = ''; } else { phoneWa.focus(); }
    });

    // Cek ketersediaan username saat mengetik (debounce)
    let usernameTimer = null;
    let usernameState = { value: '', available: null };
    usernameInput.addEventListener('input', function () {
        const caret = this.selectionStart;
        this.value = this.value.toLowerCase().replace(/\s+/g, '');
        this.setSelectionRange(caret, caret);
        clearTimeout(usernameTimer);
        const value = this.value;
        usernameState = { value, available: null };
        if (!value) { setHint('username', null, null); return; }
        if (!USERNAME_RE.test(value)) { setHint('username', USERNAME_RULE, 'error'); return; }
        setHint('username', 'Memeriksa…', null);
        usernameTimer = setTimeout(async () => {
            try {
                const res = await fetch('<?= site_url('auth/username-available') ?>?username=' + encodeURIComponent(value), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (usernameInput.value !== value) return;
                usernameState = { value, available: !!data.available };
                setHint('username', data.available ? '@' + value + ' tersedia' : (data.message || 'Username sudah dipakai'), data.available ? 'ok' : 'error');
            } catch (e) {
                setHint('username', null, null);
            }
        }, 350);
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const same = isWaSame.checked;
        const phoneVal = phone.value.trim();
        const payload = {
            name: document.getElementById('name').value.trim(),
            username: usernameInput.value.trim().toLowerCase(),
            email: document.getElementById('email').value.trim(),
            phone: phoneVal,
            is_wa_same: same,
            phone_wa: same ? phoneVal : phoneWa.value.trim(),
            wa_notif_enabled: document.getElementById('wa_notif_enabled').checked,
            password: document.getElementById('password').value,
            password_confirm: document.getElementById('password_confirm').value
        };
        let invalid = false;
        ['name', 'email', 'phone'].forEach(f => {
            if (!payload[f]) { setHint(f, 'Wajib diisi', 'error'); invalid = true; } else { setHint(f, null, null); }
        });
        if (!USERNAME_RE.test(payload.username)) { setHint('username', USERNAME_RULE, 'error'); invalid = true; }
        else if (usernameState.value === payload.username && usernameState.available === false) { setHint('username', 'Username sudah dipakai', 'error'); invalid = true; }
        if (!payload.password) { setHint('password', 'Wajib diisi', 'error'); invalid = true; }
        if (payload.password !== payload.password_confirm) { setHint('password_confirm', 'Kata sandi tidak sama', 'error'); invalid = true; }
        else { setHint('password_confirm', '', null); }
        if (invalid) return;

        const btn = document.getElementById('registerSubmitBtn');
        btn.disabled = true;
        btn.textContent = 'Memproses…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(payload)
            });
            let data;
            try { data = await response.json(); }
            catch (parseError) { throw new Error('Respons server tidak valid (HTTP ' + response.status + ')'); }
            if (data.success) {
                showAlert(data.message || 'Registrasi berhasil', 'success');
                setTimeout(() => { window.location.href = '<?= site_url('auth/login') ?>'; }, 1200);
                return;
            }
            if (data.errors) {
                Object.entries(data.errors).forEach(([field, msg]) => setHint(field, msg, 'error'));
                showAlert(Object.values(data.errors)[0], 'danger');
            } else {
                showAlert(data.message || 'Pendaftaran gagal', 'danger');
            }
        } catch (error) {
            showAlert('Pendaftaran gagal: ' + error.message, 'danger');
        }
        btn.disabled = false;
        btn.textContent = 'Daftar';
    });
})();
</script>
<?= $this->endSection() ?>
