<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= $description ?? 'Song Request - Layanan Request Lagu Berbasis Saweran' ?>">
    <title><?= $title ?? 'Song Request' ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/song-request-mark.svg') ?>">
    <!-- Locally hosted vendor assets -->
    <link href="<?= base_url('assets/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/fontawesome.min.css') ?>" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= base_url('assets/css/style.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/landingbaru.css') ?>" rel="stylesheet">
    <script>
        if (window.location.search && window.location.search.indexOf('_tab_token=') !== -1) {
            try {
                var _cleanUrl = new URL(window.location.href);
                _cleanUrl.searchParams.delete('_tab_token');
                window.history.replaceState({}, document.title, _cleanUrl.pathname + (_cleanUrl.search ? _cleanUrl.search : '') + _cleanUrl.hash);
            } catch (e) {}
        }
    </script>
    <?= $this->renderSection('css') ?>
</head>
<body class="<?= trim($this->renderSection('bodyClass')) ?>">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-sr sticky-top">
        <div class="container-lg">
            <a class="navbar-brand" href="<?= base_url('/') ?>">
                <img class="brand-mark" src="<?= base_url('assets/images/song-request-mark.svg') ?>" alt="">
                <span>Song Request</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="menu-icon" aria-hidden="true"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                    <?php if (session()->has('user_id')): ?>
                        <!-- Logged in navigation -->
                        <?php if (session()->get('user_role') === 'admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/admin/dashboard">Dashboard kafe</a>
                            </li>
                        <?php elseif (session()->get('user_role') === 'superadmin'): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="/superadmin/dashboard">Superadmin</a>
                            </li>
                        <?php else: ?>
                            <!-- User menu -->
                            <li class="nav-item">
                                <a class="nav-link" href="/user/dashboard">Dashboard</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/song-request/request">Request lagu</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="/user/history">Riwayat</a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item dropdown ms-lg-2">
                            <a class="nav-link dropdown-toggle account-toggle px-2 py-2 d-inline-flex align-items-center w-100 justify-content-between justify-content-lg-start" href="javascript:void(0)" id="userProfileDropdown" role="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false">
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="account-avatar" aria-hidden="true"><?= esc(strtoupper(substr(session()->get('user_name') ?? 'A', 0, 1))) ?></span>
                                    <span><?= session()->get('user_role') === 'admin' ? 'Admin cafe' : esc(session()->get('user_name') ?? 'Akun') ?></span>
                                </span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2" aria-labelledby="userProfileDropdown" id="userProfileDropdownMenu">
                                <li>
                                    <div class="account-summary px-3 py-2 border-bottom mb-1">
                                        <div class="account-summary-name"><?= esc(session()->get('user_name') ?? 'Pengguna') ?></div>
                                        <div class="account-summary-meta"><?= session()->get('user_username') ? '@' . esc(session()->get('user_username')) : esc(session()->get('user_email') ?? '') ?></div>
                                    </div>
                                </li>
                                <li><a class="dropdown-item py-2" href="/user/profile">Profil saya</a></li>
                                <?php if (session()->get('user_role') === 'admin'): ?>
                                    <li><a class="dropdown-item py-2" href="/admin/dashboard">Dashboard kafe</a></li>
                                <?php elseif (session()->get('user_role') === 'superadmin'): ?>
                                    <li><a class="dropdown-item py-2" href="/superadmin/dashboard">Dashboard superadmin</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li><a class="dropdown-item py-2 text-danger" href="/auth/logout">Keluar</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- Guest navigation -->
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#partnerModal">Jadi partner</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/auth/login">Masuk</a>
                        </li>
                        <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                            <a class="btn btn-coral btn-sm px-4 py-2" href="/song-request/request">Request lagu</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>
    <!-- Main Content -->
    <main>
        <?= $this->renderSection('content') ?>
    </main>
    <!-- Footer -->
    <footer class="footer-sr">
        <div class="container-lg">
            <div class="row gy-4">
                <!-- Brand -->
                <div class="col-lg-5">
                    <div class="footer-brand">
                        <h4>
                            <img class="brand-mark me-2" src="<?= base_url('assets/images/song-request-mark.svg') ?>" alt="">Song Request
                        </h4>
                        <p>Pilih lagu favoritmu, masuk antrean, dan dengarkan bersama di Small Space Cafe.</p>
                    </div>
                </div>
                <!-- Navigasi -->
                <div class="col-md-3">
                    <h6>Navigasi</h6>
                    <ul class="footer-links">
                        <li><a href="<?= base_url('/') ?>">Beranda</a></li>
                        <li><a href="<?= base_url('/#how-it-works') ?>">Cara kerja</a></li>
                        <li><a href="<?= base_url('/#features') ?>">Keunggulan</a></li>
                        <li><a href="<?= base_url('/song-request/request') ?>">Request lagu</a></li>
                    </ul>
                </div>
                <!-- Kontak -->
                <div class="col-md-4">
                    <h6>Hubungi kami</h6>
                    <ul class="footer-links">
                        <li><a href="mailto:ahmadikhsansetiaji@gmail.com">ahmadikhsansetiaji@gmail.com</a></li>
                        <li>Yogyakarta, Indonesia</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p class="mb-0">
                    &copy; 2026 Song Request, Small Space Cafe. Seluruh hak cipta dilindungi.
                </p>
            </div>
        </div>
    </footer>
    <script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
    <!-- Global Helpers -->
    <script src="<?= base_url('assets/js/helpers.js') ?>"></script>
    <!-- Custom JS -->
    <script src="<?= base_url('assets/js/script.js') ?>"></script>
    <script src="<?= base_url('assets/js/landing.js') ?>"></script>
    <!-- Automatic Flash Message Toasts -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (session()->has('success')): ?>
            showAlert(<?= json_encode(session()->get('success')) ?>, 'success');
        <?php endif; ?>
        <?php if (session()->has('error')): ?>
            showAlert(<?= json_encode(session()->get('error')) ?>, 'danger');
        <?php endif; ?>
        <?php if (session()->has('warning')): ?>
            showAlert(<?= json_encode(session()->get('warning')) ?>, 'warning');
        <?php endif; ?>
        <?php if (session()->has('info')): ?>
            showAlert(<?= json_encode(session()->get('info')) ?>, 'info');
        <?php endif; ?>
    });
    </script>
    <?php
    $partnerEmailSubject = rawurlencode('Pendaftaran partner kafe - Song Request');
    $partnerEmailBody = rawurlencode(implode("\n", [
        'Halo Tim Song Request,',
        '',
        'Saya ingin mendaftarkan kafe saya sebagai partner. Berikut data kami:',
        '',
        '=== DATA KAFE ===',
        '- Nama kafe:',
        '- Alamat URL yang diminta (songreq.app/...), huruf kecil, angka, tanda hubung:',
        '- Alamat lengkap:',
        '- Kota/kabupaten:',
        '- Deskripsi singkat kafe:',
        '- Nomor telepon kafe:',
        '- Instagram atau tautan Google Maps:',
        '- Logo kafe: dilampirkan (PNG/JPG/WebP, maks 2 MB)',
        '',
        '=== AKUN ADMIN KAFE ===',
        '(Admin wajib sudah mendaftar akun pengguna di Song Request)',
        '- Nama lengkap:',
        '- Username akun Song Request:',
        '- Email akun Song Request:',
        '- Nomor WhatsApp:',
        '- Username admin tambahan (opsional):',
        '',
        '=== INFORMASI PENCAIRAN ===',
        '- Nama penerima dana (sesuai rekening):',
        '- Metode pencairan (Transfer bank / E-wallet):',
        '- Jika transfer bank, nama bank dan nomor rekening:',
        '- Jika e-wallet, nama e-wallet dan nomor e-wallet:',
        '',
        'Mohon informasi langkah selanjutnya. Terima kasih.',
    ]));
    ?>
    <!-- Modal Partner -->
    <div class="modal fade" id="partnerModal" tabindex="-1" aria-labelledby="partnerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content partner-modal">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title" id="partnerModalLabel">
                        Jadi partner Song Request
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body pt-3 text-start">
                    <p class="text-muted small mb-4">Bergabunglah untuk menghadirkan request lagu dan antrean yang tertib di kafe.</p>
                    <ul class="partner-benefits">
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><span><strong>Bagi hasil saweran.</strong> Tambahan pendapatan dari antrean prioritas.</span></li>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><span><strong>Antrean reguler (FIFO).</strong> Request gratis tetap berjalan sesuai urutan.</span></li>
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><span><strong>Terhubung ke Spotify.</strong> Kelola antrean dan pemutaran dari dashboard.</span></li>
                    </ul>
                    <div class="partner-steps">
                        <p class="partner-steps-title">Sebelum mengirim email</p>
                        <ol>
                            <li>Daftarkan akun pengguna untuk calon admin kafe di <a href="<?= site_url('auth/register') ?>">halaman daftar</a>, lalu catat username-nya.</li>
                            <li>Siapkan data kafe: nama, alamat URL yang diminta, alamat lengkap, kota, deskripsi, telepon, dan Instagram atau Google Maps.</li>
                            <li>Siapkan data pencairan: nama penerima, metode, serta nama bank dan nomor rekening atau nama dan nomor e-wallet.</li>
                            <li>Lampirkan logo kafe (PNG, JPG, atau WebP, maksimal 2 MB).</li>
                        </ol>
                        <p class="partner-steps-note">Template email sudah berisi semua kolom di atas. Superadmin akan menautkan kafe ke akun admin berdasarkan username yang Anda kirim.</p>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-secondary-custom" data-bs-dismiss="modal">Batal</button>
                    <a href="mailto:ahmadikhsansetiaji@gmail.com?subject=<?= $partnerEmailSubject ?>&amp;body=<?= $partnerEmailBody ?>" class="btn btn-coral px-4" id="confirmPartnerMailBtn">
                        Kirim email kemitraan
                    </a>
                </div>
            </div>
        </div>
    </div>
    <!-- Mobile Dropdown Helper -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const userDropdown = document.getElementById('userProfileDropdown');
        const userMenu = document.getElementById('userProfileDropdownMenu');
        if (userDropdown && userMenu) {
            userDropdown.addEventListener('click', function(e) {
                if (window.innerWidth < 992) {
                    e.preventDefault();
                    e.stopPropagation();
                    const isShown = userMenu.classList.contains('show');
                    if (isShown) {
                        userMenu.classList.remove('show');
                        this.setAttribute('aria-expanded', 'false');
                    } else {
                        userMenu.classList.add('show');
                        this.setAttribute('aria-expanded', 'true');
                    }
                }
            });
            document.addEventListener('click', function(e) {
                if (!e.target.closest('#userProfileDropdown') && !e.target.closest('#userProfileDropdownMenu')) {
                    if (userMenu.classList.contains('show')) {
                        userMenu.classList.remove('show');
                        if (userDropdown) userDropdown.setAttribute('aria-expanded', 'false');
                    }
                }
            });
        }
    });
    </script>
    <?= $this->renderSection('js') ?>
</body>
</html>

<!--//public/assets/css/landingbaru.css-->