<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="sr-page sr-auth">
    <div class="sr-auth-card sr-rise">
        <h1>Atur ulang kata sandi</h1>
        <p class="sr-auth-lead">Buat kata sandi baru untuk akunmu</p>
        <?php foreach (($errors ?? []) as $error): ?>
            <div class="sr-notice is-error" role="alert"><?= sr_icon('info') ?><span><?= esc($error) ?></span></div>
        <?php endforeach; ?>
        <?php if (!empty($token)): ?>
            <form method="POST" action="/auth/reset-password">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= esc($token, 'attr') ?>">
                <div class="sr-field">
                    <label class="sr-label" for="password">Kata sandi baru</label>
                    <div class="sr-input-wrap">
                        <input type="password" class="sr-input" id="password" name="password" required minlength="8" autocomplete="new-password">
                        <button type="button" class="sr-reveal" data-reveal="password" aria-label="Tampilkan kata sandi"><?= sr_icon('eye') ?></button>
                    </div>
                    <span class="sr-hint">Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka</span>
                </div>
                <div class="sr-field sr-field-last">
                    <label class="sr-label" for="password_confirm">Ulangi kata sandi baru</label>
                    <div class="sr-input-wrap">
                        <input type="password" class="sr-input" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
                        <button type="button" class="sr-reveal" data-reveal="password_confirm" aria-label="Tampilkan kata sandi"><?= sr_icon('eye') ?></button>
                    </div>
                </div>
                <button type="submit" class="sr-btn sr-btn-primary sr-btn-block">Simpan kata sandi baru</button>
            </form>
        <?php else: ?>
            <p class="sr-auth-alt"><a href="/auth/forgot-password">Minta tautan reset baru</a></p>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<?= $this->include('auth/_reveal_script') ?>
<?= $this->endSection() ?>
