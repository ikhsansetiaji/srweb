<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="sr-page sr-auth">
    <div class="sr-auth-card sr-rise">
        <h1>Masuk</h1>
        <p class="sr-auth-lead">Gunakan username atau email akun Song Request</p>
        <?php if ($notice = session()->getFlashdata('reset_notice')): ?>
            <div class="sr-notice" role="status"><?= sr_icon('info') ?><span><?= esc($notice) ?></span></div>
        <?php endif; ?>
        <form id="loginForm" method="POST" action="/auth/login" novalidate>
            <div class="sr-field">
                <label class="sr-label" for="login">Username atau email</label>
                <input type="text" class="sr-input" id="login" name="login" required autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="100">
                <span class="sr-hint is-error" data-error-for="login"></span>
            </div>
            <div class="sr-field">
                <label class="sr-label" for="password">Kata sandi</label>
                <div class="sr-input-wrap">
                    <input type="password" class="sr-input" id="password" name="password" required autocomplete="current-password">
                    <button type="button" class="sr-reveal" data-reveal="password" aria-label="Tampilkan kata sandi"><?= sr_icon('eye') ?></button>
                </div>
                <span class="sr-hint is-error" data-error-for="password"></span>
            </div>
            <div class="sr-auth-row">
                <span></span>
                <a href="/auth/forgot-password">Lupa kata sandi</a>
            </div>
            <button type="submit" class="sr-btn sr-btn-primary sr-btn-block" id="loginBtn">Masuk</button>
        </form>
        <p class="sr-auth-alt">Belum punya akun? <a href="/auth/register">Daftar</a></p>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('auth/_reveal_script') ?>
<script>
(function () {
    const form = document.getElementById('loginForm');
    const btn = document.getElementById('loginBtn');
    const setError = (field, msg) => {
        const input = document.getElementById(field);
        const hint = document.querySelector(`[data-error-for="${field}"]`);
        if (input) input.classList.toggle('is-invalid', !!msg);
        if (hint) hint.textContent = msg || '';
    };
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const login = document.getElementById('login').value.trim();
        const password = document.getElementById('password').value;
        setError('login', login ? '' : 'Username atau email wajib diisi');
        setError('password', password ? '' : 'Kata sandi wajib diisi');
        if (!login || !password) return;
        btn.disabled = true;
        btn.textContent = 'Memproses…';
        try {
            const response = await fetch('/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ login, password })
            });
            const data = await response.json();
            if (data.success) {
                window.location.href = data.redirect;
                return;
            }
            if (data.errors) {
                Object.entries(data.errors).forEach(([field, msg]) => setError(field, msg));
            } else {
                showAlert(data.message || 'Gagal masuk', 'danger');
            }
        } catch (error) {
            showAlert('Terjadi kesalahan: ' + error.message, 'danger');
        }
        btn.disabled = false;
        btn.textContent = 'Masuk';
    });
})();
</script>
<?= $this->endSection() ?>
