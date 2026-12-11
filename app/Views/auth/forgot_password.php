<?= $this->extend('layout/app') ?>
<?= $this->section('content') ?>
<div class="container-lg py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-5">
                    <h2 class="fw-bold mb-3 text-center">Lupa Kata Sandi</h2>
                    <p class="text-muted text-center mb-4">Masukkan email akun Anda. Kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>
                    <?php if ($notice = session()->getFlashdata('reset_notice')): ?>
                        <div class="alert alert-info" role="status"><?= esc($notice) ?></div>
                    <?php endif; ?>
                    <form method="POST" action="/auth/forgot-password">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email terdaftar</label>
                            <input type="email" class="form-control form-control-lg" id="email" name="email" value="<?= esc(old('email') ?? '') ?>" required autocomplete="email">
                        </div>
                        <button type="submit" class="btn btn-danger btn-lg w-100 mb-3">Kirim tautan reset</button>
                        <p class="text-center mb-0"><a href="/auth/login" class="text-danger">Kembali ke login</a></p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
