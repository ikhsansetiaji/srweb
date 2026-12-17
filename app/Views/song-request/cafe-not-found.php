<?= $this->extend('layout/app') ?>
<?= $this->section('css') ?>
<style>
    .cafe-not-found { display: grid; min-height: 55vh; place-items: center; padding: 48px 20px; text-align: center; }
    .cafe-not-found-card { max-width: 520px; padding: 40px; border: 1px solid rgba(31,27,22,.09); border-radius: 20px; background: #fdfbf7; }
    .cafe-not-found-code { margin: 0 0 12px; color: #1f7a3d; font: 500 14px 'JetBrains Mono', monospace; }
    .cafe-not-found h1 { margin: 0 0 12px; font-size: clamp(26px, 5vw, 36px); }
    .cafe-not-found p { margin: 0 0 24px; color: #5e554a; }
    .cafe-not-found-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<main class="cafe-not-found">
    <section class="cafe-not-found-card" aria-labelledby="cafeNotFoundTitle">
        <p class="cafe-not-found-code">KAFE TIDAK TERSEDIA · 404</p>
        <h1 id="cafeNotFoundTitle">Kafe ini belum bisa ditemukan</h1>
        <p>Periksa kembali tautan yang Anda buka. Kafe mungkin belum terdaftar, belum aktif, atau alamatnya sudah berubah.</p>
        <div class="cafe-not-found-actions">
            <a class="btn btn-coral" href="<?= base_url('song-request/request') ?>">Lihat daftar kafe</a>
            <a class="btn btn-secondary-custom" href="<?= base_url('/') ?>">Kembali ke beranda</a>
        </div>
    </section>
</main>
<?= $this->endSection() ?>
