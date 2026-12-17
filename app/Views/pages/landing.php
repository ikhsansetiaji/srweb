<?= $this->extend('layout/app') ?>
<?= $this->section('content') ?>
<div class="landing-page">
    <section class="hero-section">
        <div class="container-lg">
            <div class="hero-grid">
                <div class="hero-copy">
                    <h1 class="hero-title">Putar lagu favoritmu langsung di kafe</h1>
                    <p class="hero-description">Scan QR di meja, cari lagu dari katalog Spotify, lalu masuk antrean. Gratis lewat antrean biasa, atau sawer agar lagumu diputar lebih dulu.</p>
                    <div class="hero-cta">
                        <a href="/song-request/request" class="btn btn-coral">Request lagu</a>
                        <a href="#how-it-works" class="btn btn-secondary-custom">Lihat cara kerja</a>
                    </div>
                    <p class="hero-proof"><span class="status-dot"></span><span>Sudah diputar di <strong>Small Space Cafe</strong>, Yogyakarta</span></p>
                </div>
                <div class="hero-visual" aria-label="Contoh tampilan antrean lagu di ponsel">
                    <div class="queue-receipt" aria-hidden="true">
                        <span class="receipt-cafe">Meja 4</span>
                        <span class="receipt-number">#08</span>
                        <span class="receipt-song">Lagu pilihanmu</span>
                        <span class="receipt-artist">Artis pilihanmu</span>
                        <span class="receipt-rule"></span>
                        <span class="receipt-priority">Prioritas · Rp 10.000</span>
                    </div>
                    <div class="phone-mockup">
                        <div class="phone-speaker"></div>
                        <div class="phone-screen">
                            <div class="phone-heading">Small Space Cafe <span>· Meja 4</span></div>
                            <div class="now-playing">
                                <span class="eyebrow">Sedang diputar</span>
                                <div class="now-track">
                                    <div class="album-art" aria-hidden="true"><span></span></div>
                                    <div class="track-copy"><strong>Lagu yang kamu suka</strong><span>Artis pilihanmu</span></div>
                                </div>
                                <div class="track-progress"><span></span></div>
                                <div class="track-time"><span>1:42</span><span>3:28</span></div>
                            </div>
                            <div class="phone-queue">
                                <div class="queue-heading">Antrean prioritas</div>
                                <div class="phone-queue-row priority-row">
                                    <span class="queue-no">#08</span><span class="queue-song">Lagu pilihanmu<small>Artis pilihanmu</small></span><span class="queue-price">Rp 10.000</span>
                                </div>
                                <div class="queue-heading regular-heading">Antrean reguler (FIFO)</div>
                                <div class="phone-queue-row"><span class="queue-no">#05</span><span class="queue-song">Request pengunjung<small>Artis</small></span><span class="queue-duration">3:12</span></div>
                                <div class="phone-queue-row"><span class="queue-no">#06</span><span class="queue-song">Request pengunjung<small>Artis</small></span><span class="queue-duration">4:05</span></div>
                                <div class="phone-queue-row"><span class="queue-no">#07</span><span class="queue-song">Request pengunjung<small>Artis</small></span><span class="queue-duration">2:48</span></div>
                            </div>
                            <div class="phone-search"><span>Cari lagu</span><button type="button" tabindex="-1">Request</button></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="how-section landing-section">
        <div class="container-lg">
            <header class="section-heading">
                <h2>Bagaimana cara kerjanya</h2>
                <p>Tiga langkah dari meja kafe sampai lagumu terdengar di speaker.</p>
            </header>
            <div class="how-grid">
                <article class="how-card">
                    <div class="how-card-top"><span class="how-number">#01</span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></div>
                    <h3>Pilih lagu</h3>
                    <p>Cari lagu favoritmu dari katalog Spotify.</p>
                </article>
                <article class="how-card">
                    <div class="how-card-top"><span class="how-number">#02</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 4 14h7l-1 7 10-12h-7l-1-6Z"/></svg></div>
                    <h3>Pilih antrean</h3>
                    <p>Masuk antrean biasa secara gratis, atau sawer lewat QRIS dan metode lain yang tersedia agar lagumu diputar lebih dulu.</p>
                </article>
                <article class="how-card">
                    <div class="how-card-top"><span class="how-number">#03</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg></div>
                    <h3>Lagu diputar</h3>
                    <p>Lagumu masuk antrean dan diputar di speaker kafe sesuai urutannya.</p>
                </article>
            </div>
        </div>
    </section>

    <section id="features" class="features-section landing-section">
        <div class="container-lg features-layout">
            <header class="features-heading">
                <h2>Untuk pengunjung dan kafe</h2>
            </header>
            <div class="feature-grid">
                <article class="feature-item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 10v4m4-8v12m4-15v18m4-14v10m4-7v4m4-8v12"/></svg><div><h3>Musik sesuai suasana</h3><p>Pengunjung ikut memilih lagu yang menemani waktu di kafe.</p></div></article>
                <article class="feature-item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m13 2-3 9h7L11 22l2-9H6l7-11Z"/></svg><div><h3>Antrean prioritas atau reguler</h3><p>Pilih request gratis atau sawer agar lagu diputar lebih dulu.</p></div></article>
                <article class="feature-item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 2v2m4-2v2M4 8h16l-1 12H5L4 8Zm0 0a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2"/></svg><div><h3>Nongkrong jadi lebih personal</h3><p>Lagu pilihan pengunjung menjadi bagian dari suasana bersama.</p></div></article>
                <article class="feature-item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2v20m5-15H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg><div><h3>Tambahan revenue untuk kafe</h3><p>Saweran dari antrean prioritas menjadi pemasukan tambahan.</p></div></article>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container-lg">
            <div class="cta-card">
                <div><h2>Lagu favoritmu belum diputar?</h2><p>Pilih lagu dan dengarkan bersama di kafe.</p></div>
                <div class="cta-action"><a href="/song-request/request" class="btn btn-cta">Request lagu</a><span>Tanpa akun, gratis lewat antrean reguler</span></div>
            </div>
        </div>
    </section>

    <section id="faq" class="faq-section landing-section">
        <div class="container-lg faq-layout">
            <header class="faq-heading"><h2>Masih punya pertanyaan?</h2><p>Beberapa hal yang sering ditanyakan pengunjung.</p></header>
            <div class="faq-list">
                <details><summary>Apakah saya harus membayar untuk request lagu?<span class="faq-plus" aria-hidden="true"></span></summary><p>Tidak. Lagu bisa masuk ke antrean reguler (FIFO) secara gratis. Saweran untuk antrean prioritas bersifat pilihan.</p></details>
                <details><summary>Apa itu antrean prioritas?<span class="faq-plus" aria-hidden="true"></span></summary><p>Antrean prioritas memungkinkan lagu diputar lebih dulu melalui saweran. Antrean reguler (FIFO) tetap berjalan sesuai urutan.</p></details>
                <details><summary>Bagaimana cara request lagu?<span class="faq-plus" aria-hidden="true"></span></summary><p>Scan QR di meja kafe, cari lagu dari katalog Spotify, lalu kirim request.</p></details>
                <details><summary>Apakah saya harus masuk terlebih dahulu?<span class="faq-plus" aria-hidden="true"></span></summary><p>Tidak. Pengunjung dapat request lagu tanpa membuat akun.</p></details>
                <details><summary>Bagaimana jika lagu yang saya cari tidak tersedia?<span class="faq-plus" aria-hidden="true"></span></summary><p>Ketersediaan lagu mengikuti katalog Spotify. Coba cari judul atau nama artis yang berbeda.</p></details>
            </div>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
