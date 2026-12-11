<?= $this->extend('layout/app') ?>
<?= $this->section('content') ?>
<div class="container-lg py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-5">
                    <h2 class="fw-bold mb-3 text-center">Atur Ulang Kata Sandi</h2>
                    <p class="text-muted text-center mb-4">Buat kata sandi baru untuk akun Anda.</p>
                    <?php foreach (($errors ?? []) as $error): ?>
                        <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
                    <?php endforeach; ?>
                    <?php if (!empty($token)): ?>
                        <form method="POST" action="/auth/reset-password">
                            <?= csrf_field() ?>
                            <input type="hidden" name="token" value="<?= esc($token) ?>">
                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">Kata sandi baru</label>
                                <input type="password" class="form-control form-control-lg" id="password" name="password" required minlength="8" autocomplete="new-password">
                                <small class="form-text text-muted">Minimal 8 karakter, dengan huruf besar, huruf kecil, dan angka.</small>
                            </div>
                            <div class="mb-4">
                                <label for="password_confirm" class="form-label fw-semibold">Konfirmasi kata sandi</label>
                                <input type="password" class="form-control form-control-lg" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password">
                            </div>
                            <button type="submit" class="btn btn-danger btn-lg w-100">Simpan kata sandi baru</button>
                        </form>
                    <?php else: ?>
                        <p class="text-center mb-0"><a href="/auth/forgot-password" class="text-danger">Minta tautan reset baru</a></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
