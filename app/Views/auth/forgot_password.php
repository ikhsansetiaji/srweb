<?= $this->extend('layout/app') ?>
<?php helper('ui'); ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/user-pages.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="sr-page sr-auth">
    <div class="sr-auth-card sr-rise">
        <h1>Lupa kata sandi</h1>
        <p class="sr-auth-lead">Masukkan email akunmu. Kami kirim tautan untuk mengatur ulang kata sandi, berlaku 30 menit.</p>
        <?php if ($notice = session()->getFlashdata('reset_notice')): ?>
            <div class="sr-notice" role="status"><?= sr_icon('info') ?><span><?= esc($notice) ?></span></div>
        <?php endif; ?>
        <form method="POST" action="/auth/forgot-password">
            <?= csrf_field() ?>
            <div class="sr-field sr-field-last">
                <label class="sr-label" for="email">Email terdaftar</label>
                <input type="email" class="sr-input" id="email" name="email" value="<?= esc(old('email') ?? '', 'attr') ?>" required autocomplete="email">
            </div>
            <button type="submit" class="sr-btn sr-btn-primary sr-btn-block">Kirim tautan reset</button>
        </form>
        <p class="sr-auth-alt"><a href="/auth/login">Kembali ke halaman masuk</a></p>
    </div>
</div>
<?= $this->endSection() ?>
