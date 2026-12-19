<?= $this->extend('layout/app') ?>
<?= $this->section('css') ?>
<link href="<?= base_url('assets/css/pages/superadmin-dashboard.css') ?>" rel="stylesheet">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<!-- Overlay backdrop for mobile sidebar -->
<div class="sa-overlay" id="saSidebarOverlay" onclick="closeSidebar()"></div>
<!-- Mobile Top Bar -->
<div class="sa-mobile-topbar">
    <div class="brand"><i class="fas fa-crown"></i> Superadmin Panel</div>
    <button class="sa-hamburger" onclick="openSidebar()" aria-label="Buka menu">
        <i class="fas fa-bars"></i>
    </button>
</div>
<div class="sa-wrapper">
    <!-- Sidebar (Desktop sticky + Mobile drawer) -->
    <aside class="sa-sidebar" id="saSidebar">
        <!-- Close button (mobile only) -->
        <div class="sa-sidebar-close">
            <button onclick="closeSidebar()" aria-label="Tutup menu"><i class="fas fa-times"></i></button>
        </div>
        <div class="sa-sidebar-brand">
            <div class="brand-icon"><i class="fas fa-crown"></i></div>
            <div>
                <span>Song Request<small>Superadmin Panel</small></span>
            </div>
        </div>
        <div class="sa-nav-section">Menu</div>
        <a href="#" class="sa-nav-item active" onclick="showSection('dashboard', this); closeSidebar(); return false;">
            <i class="fas fa-th-large"></i> Dashboard
        </a>
        <a href="#" class="sa-nav-item" onclick="showSection('cafes', this); closeSidebar(); return false;">
            <i class="fas fa-store"></i> Kelola Cafe
        </a>
        <a href="#" class="sa-nav-item" onclick="showSection('withdrawals', this); closeSidebar(); return false;">
            <i class="fas fa-wallet"></i> Withdrawal
            <span class="ms-auto badge-count" id="sidebar-wd-count" style="display:none"></span>
        </a>
        <a href="#" class="sa-nav-item" onclick="showSection('transactions', this); closeSidebar(); return false;">
            <i class="fas fa-receipt"></i> Transaksi
        </a>
        <?php if (!empty($is_grant_superadmin)): ?>
        <div class="sa-nav-section">Grant Superadmin</div>
        <a href="#" class="sa-nav-item" onclick="showSection('users', this); closeSidebar(); return false;">
            <i class="fas fa-users"></i> Kelola User
        </a>
        <a href="#" class="sa-nav-item" onclick="showSection('superadmins', this); closeSidebar(); return false;">
            <i class="fas fa-user-shield"></i> Kelola Superadmin
        </a>
        <?php endif; ?>
        <div class="sa-nav-section">Keamanan</div>
        <a href="#" class="sa-nav-item" onclick="revokeDevices(); return false;" title="Keluar dari semua perangkat">
            <i class="fas fa-shield-alt"></i> Cabut Perangkat
        </a>
        <div class="sa-nav-section">Akun</div>
        <a href="/auth/logout" class="sa-nav-item">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </aside>
    <!-- Main -->
    <main class="sa-main">
        <!-- ===== SECTION: DASHBOARD ===== -->
        <section id="section-dashboard">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-th-large me-2" style="color:#e53935;font-size:1.2rem"></i>Dashboard</h1>
                    <p>Ringkasan seluruh sistem Song Request</p>
                </div>
                <span class="sa-badge-live"><span class="dot"></span> Data Real-time</span>
            </div>
            <!-- Stats -->
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="sa-stat-card">
                        <div class="sa-stat-icon" style="background:#fff0f0;color:#e53935"><i class="fas fa-store"></i></div>
                        <div class="sa-stat-value" id="stat-total-cafe"><span class="sk d-block" style="height:32px;width:60px"></span></div>
                        <div class="sa-stat-label">Total Cafe</div>
                        <div class="sa-stat-sub" id="stat-total-cafe-sub">&nbsp;</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="sa-stat-card">
                        <div class="sa-stat-icon" style="background:#ecfdf5;color:#059669"><i class="fas fa-check-circle"></i></div>
                        <div class="sa-stat-value" id="stat-active-cafe"><span class="sk d-block" style="height:32px;width:60px"></span></div>
                        <div class="sa-stat-label">Cafe Aktif</div>
                        <div class="sa-stat-sub" id="stat-pending-sub">&nbsp;</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="sa-stat-card">
                        <div class="sa-stat-icon" style="background:#eff6ff;color:#2563eb"><i class="fas fa-money-bill-wave"></i></div>
                        <div class="sa-stat-value" id="stat-income"><span class="sk d-block" style="height:32px;width:100px"></span></div>
                        <div class="sa-stat-label">Total Pendapatan Sistem</div>
                        <div class="sa-stat-sub" id="stat-income-sub">&nbsp;</div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="sa-stat-card">
                        <div class="sa-stat-icon" style="background:#fff7ed;color:#d97706"><i class="fas fa-hourglass-half"></i></div>
                        <div class="sa-stat-value" id="stat-wd-pending"><span class="sk d-block" style="height:32px;width:40px"></span></div>
                        <div class="sa-stat-label">Withdrawal Pending</div>
                        <div class="sa-stat-sub"><a href="#" onclick="showSection('withdrawals'); return false;" style="color:#e53935;font-size:0.72rem">Review →</a></div>
                    </div>
                </div>
            </div>
            <!-- Quick Tables -->
            <div class="row g-3">
                <!-- Pending Cafe Verification -->
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-header">
                            <h5><i class="fas fa-clock" style="color:#d97706"></i> Menunggu Verifikasi <span class="badge-count" id="pending-cafe-count">0</span></h5>
                            <a href="#" onclick="showSection('cafes', null, 'pending'); return false;" style="font-size:0.78rem;color:#e53935;text-decoration:none">Lihat semua →</a>
                        </div>
                        <div id="quick-pending-cafes">
                            <div style="padding:20px 22px;text-align:center;color:#9ca3af;font-size:0.83rem">
                                <span class="sk d-block mb-2" style="height:48px"></span>
                                <span class="sk d-block" style="height:48px"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Pending Withdrawals -->
                <div class="col-lg-6">
                    <div class="sa-card">
                        <div class="sa-card-header">
                            <h5><i class="fas fa-wallet" style="color:#2563eb"></i> Withdrawal Pending <span class="badge-count" id="pending-wd-count">0</span></h5>
                            <a href="#" onclick="showSection('withdrawals'); return false;" style="font-size:0.78rem;color:#e53935;text-decoration:none">Lihat semua →</a>
                        </div>
                        <div id="quick-pending-wds">
                            <div style="padding:20px 22px;text-align:center;color:#9ca3af;font-size:0.83rem">
                                <span class="sk d-block mb-2" style="height:48px"></span>
                                <span class="sk d-block" style="height:48px"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ===== SECTION: CAFES ===== -->
        <section id="section-cafes" style="display:none">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-store me-2" style="color:#e53935;font-size:1.2rem"></i>Kelola Cafe</h1>
                    <p>Verifikasi dan kelola semua cafe terdaftar</p>
                </div>
                <button class="btn-sa-approve px-3 py-2 fw-bold" onclick="openCreateCafeModal()">
                    <i class="fas fa-plus-circle me-1"></i> Tambah Kafe Baru
                </button>
            </div>
            <div class="sa-tabs">
                <button class="sa-tab active" id="cafe-tab-pending" onclick="cafeSwitchTab('pending', this)">Pending <span id="tab-pending-count"></span></button>
                <button class="sa-tab" id="cafe-tab-all" onclick="cafeSwitchTab('all', this)">Semua Cafe</button>
            </div>
            <!-- Pending cafes table -->
            <div id="cafe-pane-pending" class="tab-pane active">
                <div class="sa-card">
                    <div style="overflow-x:auto">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th>Nama Cafe</th>
                                    <th>Admin</th>
                                    <th>Alamat</th>
                                    <th>Terdaftar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="pending-cafe-tbody">
                                <tr><td colspan="5" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- All cafes table -->
            <div id="cafe-pane-all" class="tab-pane">
                <div class="sa-card">
                    <div style="overflow-x:auto">
                        <table class="sa-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Nama Cafe</th>
                                    <th>Admin</th>
                                    <th>Status</th>
                                    <th>Aktif</th>
                                    <th>Payment</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="all-cafe-tbody">
                                <tr><td colspan="7" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
        <!-- ===== SECTION: WITHDRAWALS ===== -->
        <section id="section-withdrawals" style="display:none">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-wallet me-2" style="color:#e53935;font-size:1.2rem"></i>Withdrawal</h1>
                    <p>Kelola permintaan penarikan saldo dari cafe — alur: Pending → Approved → Processing → Completed</p>
                </div>
            </div>
            <!-- Filter Status Bar -->
            <div class="wd-filter-bar" id="wd-filter-bar">
                <button class="wd-filter-btn active" data-status="" onclick="setWdFilter('', this)">Semua</button>
                <button class="wd-filter-btn" data-status="pending" onclick="setWdFilter('pending', this)">Pending <span id="wd-count-pending" class="badge-count" style="margin-left:4px;font-size:0.65rem"></span></button>
                <button class="wd-filter-btn" data-status="approved" onclick="setWdFilter('approved', this)">Approved</button>
                <button class="wd-filter-btn" data-status="processing" onclick="setWdFilter('processing', this)">Processing</button>
                <button class="wd-filter-btn" data-status="completed" onclick="setWdFilter('completed', this)">Completed</button>
                <button class="wd-filter-btn" data-status="rejected" onclick="setWdFilter('rejected', this)">Rejected</button>
                <button class="wd-filter-btn" data-status="failed" onclick="setWdFilter('failed', this)">Failed</button>
            </div>
            <div class="sa-card">
                <div style="overflow-x:auto">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Cafe</th>
                                <th>Jumlah</th>
                                <th>Tujuan</th>
                                <th>Bank / Provider</th>
                                <th>No. Rekening</th>
                                <th>A/N</th>
                                <th>Status</th>
                                <th>Diajukan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="wd-tbody">
                            <tr><td colspan="10" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="wd-pagination" style="padding:14px 20px;text-align:center;border-top:1px solid #f3f4f6;display:none">
                    <button class="btn-sa-approve" id="wd-load-more" onclick="loadMoreWithdrawals()">Muat lebih banyak</button>
                </div>
            </div>
        </section>
        <!-- ===== SECTION: TRANSACTIONS ===== -->
        <section id="section-transactions" style="display:none">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-receipt me-2" style="color:#e53935;font-size:1.2rem"></i>Transaksi</h1>
                    <p>Semua transaksi pembayaran di sistem</p>
                </div>
            </div>
            <div class="sa-card">
                <div style="overflow-x:auto">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Cafe</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th>Metode</th>
                                <th>Waktu</th>
                            </tr>
                        </thead>
                        <tbody id="trx-tbody">
                            <tr><td colspan="6" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="trx-pagination" style="padding:14px 20px;text-align:center;border-top:1px solid #f3f4f6;display:none">
                    <button class="btn-sa-approve" id="trx-load-more" onclick="loadTransactions()">Muat lebih banyak</button>
                </div>
            </div>
        </section>
        <?php if (!empty($is_grant_superadmin)): ?>
        <!-- ===== SECTION: KELOLA USER (Grant Superadmin) ===== -->
        <section id="section-users" style="display:none">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-users me-2" style="color:#e53935;font-size:1.2rem"></i>Kelola User</h1>
                    <p>Daftar akun pengguna dan admin kafe (tidak termasuk superadmin)</p>
                </div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-sm-4">
                    <div class="sa-card" style="padding:16px">
                        <div class="text-muted small">Total User Terdaftar</div>
                        <div class="fw-bold" style="font-size:1.6rem" id="users-total-all">-</div>
                        <div class="text-muted" style="font-size:0.72rem">Tidak termasuk superadmin</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="sa-card" style="padding:16px">
                        <div class="text-muted small">Pengguna (role user)</div>
                        <div class="fw-bold" style="font-size:1.6rem" id="users-total-user">-</div>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="sa-card" style="padding:16px">
                        <div class="text-muted small">Admin Kafe (role admin)</div>
                        <div class="fw-bold" style="font-size:1.6rem" id="users-total-admin">-</div>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <input type="search" id="users-search" class="form-control form-control-sm" style="max-width:280px" placeholder="Cari nama, email, atau nomor HP...">
                <select id="users-role-filter" class="form-select form-select-sm" style="max-width:180px">
                    <option value="">Semua role</option>
                    <option value="user">User</option>
                    <option value="admin">Admin kafe</option>
                </select>
            </div>
            <div class="sa-card">
                <div style="overflow-x:auto">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>No. HP</th>
                                <th>Role</th>
                                <th>Kafe</th>
                                <th>Status</th>
                                <th>Terdaftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="users-tbody">
                            <tr><td colspan="9" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center p-2 small text-muted">
                    <span id="users-page-info"></span>
                    <span>
                        <button class="btn-sa-approve px-2 py-1" id="users-prev" onclick="changeUsersPage(-1)">&laquo; Sebelumnya</button>
                        <button class="btn-sa-approve px-2 py-1" id="users-next" onclick="changeUsersPage(1)">Berikutnya &raquo;</button>
                    </span>
                </div>
            </div>
        </section>
        <!-- ===== SECTION: KELOLA SUPERADMIN (Grant Superadmin) ===== -->
        <section id="section-superadmins" style="display:none">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-user-shield me-2" style="color:#e53935;font-size:1.2rem"></i>Kelola Superadmin</h1>
                    <p>Hanya Grant Superadmin (ID 1) yang dapat menambah dan menghapus superadmin</p>
                </div>
                <button class="btn-sa-approve px-3 py-2 fw-bold" onclick="openSuperadminModal()">
                    <i class="fas fa-plus-circle me-1"></i> Tambah Superadmin
                </button>
            </div>
            <div class="sa-card">
                <div style="overflow-x:auto">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>No. HP</th>
                                <th>Verified</th>
                                <th>Aktif</th>
                                <th>Login Terakhir</th>
                                <th>Dibuat</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="superadmins-tbody">
                            <tr><td colspan="10" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="alert alert-light small mt-3 mb-0">
                Superadmin selain ID 1 hanya dapat mengakses Dashboard, Kelola Cafe, Withdrawal, dan Transaksi, serta tidak dapat menambah superadmin lain.
            </div>
        </section>
        <?php endif; ?>
    </main>
</div>
<!-- Reject Modal -->
<div class="sa-modal-overlay" id="reject-modal">
    <div class="sa-modal">
        <h5 id="reject-modal-title">Tolak Pengajuan</h5>
        <p>Masukkan alasan penolakan (minimal 10 karakter)</p>
        <textarea id="reject-reason" placeholder="Contoh: Dokumen tidak lengkap, informasi tidak valid, dsb."></textarea>
        <div class="sa-modal-actions">
            <button class="btn-sa-approve" onclick="closeRejectModal()">Batal</button>
            <button class="btn-sa-reject" onclick="submitReject()">Tolak</button>
        </div>
    </div>
</div>
<!-- Fail Withdrawal Modal -->
<div class="sa-modal-overlay" id="fail-modal">
    <div class="sa-modal">
        <h5>Transfer Gagal</h5>
        <p>Catat alasan kegagalan transfer. Saldo akan dikembalikan ke kafe.</p>
        <textarea id="fail-reason" placeholder="Contoh: Nomor rekening tidak valid, rekening dibekukan, dsb."></textarea>
        <div class="sa-modal-actions">
            <button class="btn-sa-approve" onclick="closeFailModal()">Batal</button>
            <button class="btn-sa-fail" onclick="submitFail()">Catat Gagal</button>
        </div>
    </div>
</div>
<!-- Complete Withdrawal Modal -->
<div class="sa-modal-overlay" id="complete-modal">
    <div class="sa-modal" style="max-width:500px">
        <h5>Konfirmasi Transfer Selesai</h5>
        <p>Isi referensi transfer yang sudah dikirim ke kafe.</p>
        <div style="margin-bottom:14px">
            <label style="font-size:0.8rem;font-weight:700;color:#374151;display:block;margin-bottom:4px">Referensi Transfer <span style="color:#e53935">*</span></label>
            <input type="text" id="complete-ref" placeholder="Contoh: 250000000012345 / TF-20241016" style="width:100%;border:1px solid #e5e7eb;border-radius:8px;padding:8px 12px;font-size:0.85rem">
        </div>
        <div style="margin-bottom:14px">
            <label style="font-size:0.8rem;font-weight:700;color:#374151;display:block;margin-bottom:4px">Catatan (opsional)</label>
            <textarea id="complete-notes" placeholder="Catatan tambahan..." style="width:100%;border:1px solid #e5e7eb;border-radius:8px;padding:8px 12px;font-size:0.85rem;min-height:70px;resize:vertical"></textarea>
        </div>
        <div style="margin-bottom:14px">
            <label style="font-size:0.8rem;font-weight:700;color:#374151;display:block;margin-bottom:4px">Bukti Transfer (opsional)</label>
            <input type="file" id="complete-proof" accept="image/*,.pdf" style="width:100%;border:1px solid #e5e7eb;border-radius:8px;padding:6px 10px;font-size:0.83rem">
            <div style="font-size:0.72rem;color:#9ca3af;margin-top:4px">JPG, PNG, atau PDF. Maks 5MB.</div>
        </div>
        <div class="sa-modal-actions">
            <button class="btn-sa-reject" onclick="closeCompleteModal()">Batal</button>
            <button class="btn-sa-complete" id="complete-submit-btn" onclick="submitComplete()">Konfirmasi Selesai</button>
        </div>
    </div>
</div>
<!-- Withdrawal Detail Modal -->
<div class="sa-modal-overlay" id="wd-detail-modal">
    <div class="sa-modal" style="max-width:600px;max-height:90vh;overflow-y:auto">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
            <h5 style="margin:0">Detail Withdrawal</h5>
            <button onclick="closeDetailModal()" style="background:none;border:none;font-size:1.2rem;color:#9ca3af;cursor:pointer">&times;</button>
        </div>
        <div id="wd-detail-content">
            <div style="text-align:center;padding:40px;color:#9ca3af"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
        </div>
    </div>
</div>
<!-- Create Cafe Modal -->
<div class="sa-modal-overlay" id="create-cafe-modal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 9000; display: none; align-items: center; justify-content: center; overflow-y: auto;">
    <div class="sa-modal" style="background: #fff; border-radius: 16px; padding: 28px; width: 100%; max-width: 720px; max-height: 92vh; overflow-y: auto;">
        <h5 class="fw-bold mb-1" style="color:#1a1a2e"><i class="fas fa-plus-circle text-danger me-2"></i>Tambah Kafe Baru</h5>
        <p class="text-muted small mb-4">Lengkapi profil, status, pembayaran, dan pengaturan antrean kafe. ID dan waktu pembuatan diisi otomatis oleh sistem.</p>
        <form id="createCafeForm">
            <div class="row g-3">
            <div class="col-md-6 mb-1">
                <label for="new_cafe_admins" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Pilih Akun Admin Kafe</label>
                <select class="form-select form-select-sm" id="new_cafe_admins" name="admin_ids[]" multiple size="4" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;" required>
                    <option value="" disabled>Memuat akun pengguna...</option>
                </select>
                <div class="form-text text-muted small" style="font-size:0.75rem;margin-top:4px;">Pilih satu atau beberapa akun pengguna yang akan diberi akses admin kafe. Gunakan Ctrl (Windows) atau Command (Mac) untuk memilih beberapa.</div>
            </div>
            <div class="col-md-6 mb-1">
                <label for="new_cafe_name" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Nama Kafe</label>
                <input type="text" class="form-control form-control-sm" id="new_cafe_name" name="nama_kafe" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;" placeholder="Contoh: Kopi Sederhana" required>
            </div>
            <div class="col-md-6 mb-1">
                <label for="new_cafe_slug" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Slug URL (Opsional)</label>
                <input type="text" class="form-control form-control-sm" id="new_cafe_slug" name="slug" maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;" placeholder="Otomatis dari nama kafe jika dikosongkan">
                <div class="form-text">Alamat publik kafe, mis. small-space-cafe.</div>
            </div>
            <div class="col-md-6 mb-1">
                <label for="new_cafe_phone" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Nomor Telepon / WA</label>
                <input type="text" class="form-control form-control-sm" id="new_cafe_phone" name="phone_number" maxlength="20" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;" placeholder="Contoh: 08123456789">
            </div>
            <div class="col-12 mb-1">
                <label for="new_cafe_address" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Alamat Kafe</label>
                <textarea class="form-control form-control-sm" id="new_cafe_address" name="alamat" rows="2" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;resize:vertical;" placeholder="Alamat lengkap kafe..." required></textarea>
            </div>
            <div class="col-12 mb-1">
                <label for="new_cafe_desc" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Deskripsi (Opsional)</label>
                <textarea class="form-control form-control-sm" id="new_cafe_desc" name="deskripsi" rows="2" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;resize:vertical;" placeholder="Deskripsi singkat kafe..."></textarea>
            </div>
            <div class="col-md-6 mb-1">
                <label for="new_cafe_logo" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Logo Kafe (Opsional)</label>
                <input type="file" class="form-control form-control-sm" id="new_cafe_logo" name="logo" accept="image/jpeg,image/png,image/webp">
                <div class="form-text text-muted small">JPG, PNG, atau WebP; maksimal 2 MB.</div>
                <img id="new_cafe_logo_preview" alt="Pratinjau logo kafe" class="mt-2 rounded" style="display:none;width:76px;height:76px;object-fit:cover;">
            </div>
            <div class="col-md-6 mb-1">
                <label for="new_cafe_status" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Status Kafe</label>
                <select class="form-select form-select-sm" id="new_cafe_status" name="status" required onchange="toggleCafeStatusFields()">
                    <option value="pending">Menunggu persetujuan</option>
                    <option value="approved" selected>Disetujui</option>
                    <option value="rejected">Ditolak</option>
                </select>
            </div>
            <!-- Metode Pembayaran -->
            <div class="col-md-6 mb-1">
                <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Metode Pencairan</label>
                <select class="form-select form-select-sm" id="new_cafe_method" name="payment_method"
                        style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;"
                        required onchange="togglePaymentFields()">
                    <option value="bank_transfer">Transfer Bank</option>
                    <option value="e_wallet">E-Wallet</option>
                </select>
            </div>
            <div class="col-md-6 mb-1">
                <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Nama Pemilik Rekening / Akun</label>
                <input type="text" class="form-control form-control-sm" id="new_cafe_receiver" name="payment_receiver"
                       style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;"
                       placeholder="Contoh: Ahmad Ikhsan" required>
            </div>
            <!-- Field Transfer Bank -->
            <div class="col-12 mb-1" id="new_bank_group" style="display:none">
                <div class="row g-2 mb-3">
                    <div class="col-sm-6">
                        <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Nama Bank / Provider</label>
                        <input type="text" class="form-control form-control-sm" name="bank_name"
                               style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;"
                               placeholder="BCA / BRI / Mandiri...">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Nomor Rekening</label>
                        <input type="text" class="form-control form-control-sm" name="account_number"
                               style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;"
                               placeholder="Contoh: 1234567890">
                    </div>
                </div>
            </div>
            <!-- Field E-Wallet -->
            <div class="col-12 mb-1" id="new_ewallet_group" style="display:none">
                <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Nomor E-Wallet <span class="text-muted fw-normal">(GoPay / OVO / Dana)</span></label>
                <input type="text" class="form-control form-control-sm" name="ewallet_number"
                       style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;"
                       placeholder="Contoh: 0812xxxxxxxx">
            </div>
            <div class="col-12">
                <div class="form-text">Pembayaran pelanggan menggunakan gateway utama Song Request. Data di atas hanya untuk tujuan pencairan saldo kafe.</div>
            </div>
            <div class="col-12 mb-1" id="new_rejection_group" style="display:none">
                <label for="new_cafe_rejection_reason" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Alasan Penolakan</label>
                <textarea class="form-control form-control-sm" id="new_cafe_rejection_reason" name="rejection_reason" rows="2" maxlength="2000" placeholder="Jelaskan alasan penolakan..."></textarea>
            </div>
            <div class="col-md-6 mb-1" id="new_active_group">
                <input type="hidden" name="is_active" value="0">
                <label class="d-flex align-items-center gap-2 fw-bold text-success small" for="new_cafe_active" style="cursor:pointer">
                    <input type="checkbox" id="new_cafe_active" name="is_active" value="1" style="width:18px;height:18px;" checked>
                    Aktifkan kafe setelah disetujui
                </label>
            </div>
            <div class="col-md-6 mb-1">
                <input type="hidden" name="aggregate_enabled" value="0">
                <label class="d-flex align-items-center gap-2 fw-bold small" for="new_cafe_aggregate" style="cursor:pointer">
                    <input type="checkbox" id="new_cafe_aggregate" name="aggregate_enabled" value="1" style="width:18px;height:18px;">
                    Aktifkan antrean agregat
                </label>
            </div>
            <div class="col-12 mb-1" id="new_aggregate_clear_group" style="display:none">
                <input type="hidden" name="aggregate_clear_same_song" value="0">
                <label class="d-flex align-items-center gap-2 small" for="new_cafe_aggregate_clear" style="cursor:pointer">
                    <input type="checkbox" id="new_cafe_aggregate_clear" name="aggregate_clear_same_song" value="1" style="width:18px;height:18px;">
                    Selesaikan semua request lagu yang sama saat lagu diputar
                </label>
            </div>
            <div class="col-12">
                <div class="alert alert-light small mb-0">
                    <strong>ID</strong> dan <strong>created_at</strong> dibuat otomatis.
                    <strong>verified_by</strong> dan <strong>verified_at</strong> otomatis diisi ketika status bukan menunggu persetujuan.
                    <strong>updated_at</strong> diisi saat data disimpan.
                </div>
            </div>
            </div>
            <div class="sa-modal-actions">
                <button type="button" class="btn-sa-reject" onclick="closeCreateCafeModal()">Batal</button>
                <button type="submit" class="btn-sa-approve" id="submitCreateCafeBtn">Simpan Kafe</button>
            </div>
        </form>
    </div>
</div>
<!-- Danger Confirm Modal (hapus kafe / user / superadmin) -->
<div class="sa-modal-overlay" id="danger-modal" style="position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9100;display:none;align-items:center;justify-content:center;">
    <div class="sa-modal" style="background:#fff;border-radius:16px;padding:28px;width:100%;max-width:480px;">
        <h5 class="fw-bold mb-2" style="color:#b91c1c"><i class="fas fa-exclamation-triangle me-2"></i><span id="danger-title">Konfirmasi Hapus</span></h5>
        <div class="small mb-3" id="danger-message" style="color:#374151"></div>
        <label for="danger-input" class="form-label small fw-bold mb-1">Ketik <code id="danger-expected"></code> untuk melanjutkan</label>
        <input type="text" id="danger-input" class="form-control form-control-sm" autocomplete="off">
        <div class="sa-modal-actions mt-3">
            <button type="button" class="btn-sa-approve" onclick="closeDangerModal()">Batal</button>
            <button type="button" class="btn-sa-reject" id="danger-submit" disabled>Hapus Permanen</button>
        </div>
    </div>
</div>
<!-- Edit Cafe Modal -->
<div class="sa-modal-overlay" id="edit-cafe-modal" style="position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9000;display:none;align-items:center;justify-content:center;overflow-y:auto;">
    <div class="sa-modal" style="background:#fff;border-radius:16px;padding:28px;width:100%;max-width:720px;max-height:92vh;overflow-y:auto;">
        <h5 class="fw-bold mb-1" style="color:#1a1a2e"><i class="fas fa-edit text-danger me-2"></i>Edit Kafe</h5>
        <p class="text-muted small mb-4">Ubah profil, admin, status, pembayaran, dan pengaturan antrean kafe.</p>
        <form id="editCafeForm">
            <input type="hidden" id="edit_cafe_id">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="edit_cafe_admins" class="form-label fw-bold small mb-1">Akun Admin Kafe</label>
                    <select class="form-select form-select-sm" id="edit_cafe_admins" name="admin_ids[]" multiple size="4" required></select>
                    <div class="form-text small">Ctrl/Command + klik untuk memilih beberapa. Admin yang dilepas otomatis kembali menjadi user biasa bila tidak mengelola kafe lain.</div>
                </div>
                <div class="col-md-6">
                    <label for="edit_cafe_name" class="form-label fw-bold small mb-1">Nama Kafe</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_name" name="nama_kafe" maxlength="100" required>
                    <label for="edit_cafe_slug" class="form-label fw-bold small mb-1 mt-2">Slug URL</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_slug" name="slug" maxlength="120" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" required>
                </div>
                <div class="col-md-6">
                    <label for="edit_cafe_phone" class="form-label fw-bold small mb-1">Nomor Telepon / WA</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_phone" name="phone_number" maxlength="20">
                </div>
                <div class="col-md-6">
                    <label for="edit_cafe_logo" class="form-label fw-bold small mb-1">Ganti Logo (Opsional)</label>
                    <input type="file" class="form-control form-control-sm" id="edit_cafe_logo" name="logo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-12">
                    <label for="edit_cafe_address" class="form-label fw-bold small mb-1">Alamat Kafe</label>
                    <textarea class="form-control form-control-sm" id="edit_cafe_address" name="alamat" rows="2" required></textarea>
                </div>
                <div class="col-12">
                    <label for="edit_cafe_desc" class="form-label fw-bold small mb-1">Deskripsi</label>
                    <textarea class="form-control form-control-sm" id="edit_cafe_desc" name="deskripsi" rows="2"></textarea>
                </div>
                <div class="col-md-6">
                    <label for="edit_cafe_status" class="form-label fw-bold small mb-1">Status Kafe</label>
                    <select class="form-select form-select-sm" id="edit_cafe_status" name="status" required onchange="toggleEditCafeFields()">
                        <option value="pending">Menunggu persetujuan</option>
                        <option value="approved">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                    </select>
                </div>
                <div class="col-md-6" id="edit_active_group">
                    <label class="d-flex align-items-center gap-2 fw-bold text-success small mt-4" for="edit_cafe_active" style="cursor:pointer">
                        <input type="checkbox" id="edit_cafe_active" style="width:18px;height:18px;"> Kafe aktif
                    </label>
                </div>
                <div class="col-12" id="edit_rejection_group" style="display:none">
                    <label for="edit_cafe_rejection_reason" class="form-label fw-bold small mb-1">Alasan Penolakan</label>
                    <textarea class="form-control form-control-sm" id="edit_cafe_rejection_reason" name="rejection_reason" rows="2" maxlength="2000"></textarea>
                </div>
                <div class="col-md-6">
                    <label for="edit_cafe_method" class="form-label fw-bold small mb-1">Metode Pencairan</label>
                    <select class="form-select form-select-sm" id="edit_cafe_method" name="payment_method" required onchange="toggleEditCafeFields()">
                        <option value="bank_transfer">Transfer Bank</option>
                        <option value="e_wallet">E-Wallet</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="edit_cafe_receiver" class="form-label fw-bold small mb-1">Nama Pemilik Rekening / Akun</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_receiver" name="payment_receiver" maxlength="100" required>
                </div>
                <div class="col-md-6 edit-bank-field">
                    <label for="edit_cafe_bank" class="form-label fw-bold small mb-1">Nama Bank</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_bank" name="bank_name" maxlength="100">
                </div>
                <div class="col-md-6 edit-bank-field">
                    <label for="edit_cafe_account" class="form-label fw-bold small mb-1">Nomor Rekening</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_account" name="account_number" maxlength="50">
                </div>
                <div class="col-12 edit-ewallet-field" style="display:none">
                    <label for="edit_cafe_ewallet" class="form-label fw-bold small mb-1">Nomor E-Wallet</label>
                    <input type="text" class="form-control form-control-sm" id="edit_cafe_ewallet" name="ewallet_number" maxlength="20">
                </div>
                <div class="col-md-6">
                    <label class="d-flex align-items-center gap-2 fw-bold small" for="edit_cafe_aggregate" style="cursor:pointer">
                        <input type="checkbox" id="edit_cafe_aggregate" style="width:18px;height:18px;" onchange="toggleEditCafeFields()"> Aktifkan antrean agregat
                    </label>
                </div>
                <div class="col-md-6" id="edit_aggregate_clear_group">
                    <label class="d-flex align-items-center gap-2 small" for="edit_cafe_aggregate_clear" style="cursor:pointer">
                        <input type="checkbox" id="edit_cafe_aggregate_clear" style="width:18px;height:18px;"> Selesaikan semua request lagu yang sama saat diputar
                    </label>
                </div>
            </div>
            <div class="sa-modal-actions">
                <button type="button" class="btn-sa-reject" onclick="closeEditCafeModal()">Batal</button>
                <button type="submit" class="btn-sa-approve" id="submitEditCafeBtn">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php if (!empty($is_grant_superadmin)): ?>
<!-- Tambah Superadmin Modal -->
<div class="sa-modal-overlay" id="superadmin-modal" style="position:fixed;inset:0;background:rgba(0,0,0,0.45);z-index:9000;display:none;align-items:center;justify-content:center;overflow-y:auto;">
    <div class="sa-modal" style="background:#fff;border-radius:16px;padding:28px;width:100%;max-width:720px;max-height:92vh;overflow-y:auto;">
        <h5 class="fw-bold mb-1" style="color:#1a1a2e"><i class="fas fa-user-shield text-danger me-2"></i>Tambah Superadmin</h5>
        <p class="text-muted small mb-4">Kolom bertanda * wajib diisi. ID, created_at, dan updated_at dibuat otomatis bila dikosongkan.</p>
        <form id="superadminForm">
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="sa_id" class="form-label fw-bold small mb-1">id</label>
                    <input type="number" min="1" class="form-control form-control-sm" id="sa_id" name="id" placeholder="Otomatis">
                </div>
                <div class="col-md-8">
                    <label for="sa_name" class="form-label fw-bold small mb-1">name *</label>
                    <input type="text" class="form-control form-control-sm" id="sa_name" name="name" maxlength="100" required>
                </div>
                <div class="col-md-6">
                    <label for="sa_username" class="form-label fw-bold small mb-1">username</label>
                    <input type="text" class="form-control form-control-sm" id="sa_username" name="username" maxlength="50" pattern="[A-Za-z0-9_\-]+">
                </div>
                <div class="col-md-6">
                    <label for="sa_email" class="form-label fw-bold small mb-1">email *</label>
                    <input type="email" class="form-control form-control-sm" id="sa_email" name="email" maxlength="100" required>
                </div>
                <div class="col-md-6">
                    <label for="sa_password" class="form-label fw-bold small mb-1">password *</label>
                    <input type="password" class="form-control form-control-sm" id="sa_password" name="password" minlength="8" required autocomplete="new-password">
                    <div class="form-text small">Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka.</div>
                </div>
                <div class="col-md-6">
                    <label for="sa_phone" class="form-label fw-bold small mb-1">phone</label>
                    <input type="tel" class="form-control form-control-sm" id="sa_phone" name="phone" maxlength="20">
                </div>
                <div class="col-md-4">
                    <label for="sa_role" class="form-label fw-bold small mb-1">role *</label>
                    <select class="form-select form-select-sm" id="sa_role" name="role" required>
                        <option value="superadmin" selected>superadmin</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="sa_is_verified" class="form-label fw-bold small mb-1">is_verified</label>
                    <select class="form-select form-select-sm" id="sa_is_verified" name="is_verified">
                        <option value="1" selected>true</option>
                        <option value="0">false</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="sa_is_active" class="form-label fw-bold small mb-1">is_active</label>
                    <select class="form-select form-select-sm" id="sa_is_active" name="is_active">
                        <option value="1" selected>true</option>
                        <option value="0">false</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="sa_last_login" class="form-label fw-bold small mb-1">last_login</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="sa_last_login" name="last_login">
                </div>
                <div class="col-md-4">
                    <label for="sa_created_at" class="form-label fw-bold small mb-1">created_at</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="sa_created_at" name="created_at">
                </div>
                <div class="col-md-4">
                    <label for="sa_updated_at" class="form-label fw-bold small mb-1">updated_at</label>
                    <input type="datetime-local" class="form-control form-control-sm" id="sa_updated_at" name="updated_at">
                </div>
            </div>
            <div class="sa-modal-actions">
                <button type="button" class="btn-sa-reject" onclick="closeSuperadminModal()">Batal</button>
                <button type="submit" class="btn-sa-approve" id="submitSuperadminBtn">Simpan Superadmin</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<!-- Toast Container -->
<div class="sa-toast-wrap" id="toast-wrap"></div>
<?= $this->endSection() ?>
<?= $this->section('js') ?>
<script>
// ===== STATE =====
const BASE = '<?= base_url() ?>';
let rejectTarget = null; // { type: 'cafe'|'withdrawal', id }
let trxPage = 1;
let trxLoading = false;
const csrfToken = '<?= csrf_hash() ?>';
const csrfName  = '<?= csrf_token() ?>';
// ===== INIT =====
document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();
    loadPendingCafes();
});
// ===== SECTION SWITCH =====
function showSection(name, navEl, tab) {
    // hide all
    document.querySelectorAll('[id^="section-"]').forEach(s => s.style.display = 'none');
    document.getElementById('section-' + name).style.display = 'block';
    // nav highlight
    if (navEl) {
        document.querySelectorAll('.sa-nav-item').forEach(i => i.classList.remove('active'));
        navEl.classList.add('active');
    } else {
        // auto-highlight
        document.querySelectorAll('.sa-nav-item').forEach(i => {
            i.classList.remove('active');
            if (i.getAttribute('onclick') && i.getAttribute('onclick').includes("'" + name + "'")) {
                i.classList.add('active');
            }
        });
    }
    // Lazy load per section
    if (name === 'cafes') {
        loadPendingCafes();
        if (tab === 'pending') {
            cafeSwitchTab('pending', document.getElementById('cafe-tab-pending'));
        }
    }
    if (name === 'withdrawals') loadWithdrawals();
    if (name === 'transactions') { trxPage = 1; loadTransactions(true); }
    if (name === 'users' && typeof loadUsers === 'function') { usersPage = 1; loadUsers(); }
    if (name === 'superadmins' && typeof loadSuperadmins === 'function') loadSuperadmins();
}
// ===== DASHBOARD =====
async function loadDashboard() {
    try {
        // Stats come from PHP (server-side rendered)
        const totalCafe = <?= $total_cafes ?? 0 ?>;
        const activeCafe = <?= $active_cafes ?? 0 ?>;
        const pendingCafe = <?= $pending_cafes ?? 0 ?>;
        const totalIncome = <?= $total_income ?? 0 ?>;
        const totalWithdrawn = <?= $total_withdrawn ?? 0 ?>;
        const pendingWd = <?= $pending_withdrawals ?? 0 ?>;
        document.getElementById('stat-total-cafe').textContent = totalCafe;
        document.getElementById('stat-total-cafe-sub').textContent = pendingCafe + ' menunggu verifikasi';
        document.getElementById('stat-active-cafe').textContent = activeCafe;
        document.getElementById('stat-pending-sub').textContent = pendingCafe + ' pending';
        document.getElementById('stat-income').textContent = formatRp(totalIncome);
        document.getElementById('stat-income-sub').textContent = 'Ditarik: ' + formatRp(totalWithdrawn);
        document.getElementById('stat-wd-pending').textContent = pendingWd;
        if (pendingWd > 0) {
            const el = document.getElementById('sidebar-wd-count');
            el.textContent = pendingWd;
            el.style.display = 'inline';
        }
    } catch (e) {
        console.error(e);
    }
}
// ===== PENDING CAFES (Quick + Table) =====
async function loadPendingCafes() {
    try {
        const res = await fetch(BASE + 'superadmin/cafes-pending');
        const json = await res.json();
        const cafes = json.data || [];
        // Update counts
        document.getElementById('pending-cafe-count').textContent = cafes.length;
        const tabCount = document.getElementById('tab-pending-count');
        if (tabCount) tabCount.textContent = cafes.length ? '(' + cafes.length + ')' : '';
        // Quick widget (dashboard)
        const quickEl = document.getElementById('quick-pending-cafes');
        if (cafes.length === 0) {
            quickEl.innerHTML = '<div style="padding:24px;text-align:center;color:#9ca3af;font-size:0.83rem"><i class="fas fa-check-circle text-success me-2"></i>Tidak ada cafe pending</div>';
        } else {
            quickEl.innerHTML = '<div class="list-group list-group-flush">' + cafes.slice(0, 4).map(c => `
                <div class="list-group-item px-4 py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div style="font-weight:700;font-size:0.85rem;color:#1a1a2e">${esc(c.nama_kafe)}</div>
                            <div style="font-size:0.75rem;color:#6b7280">${esc(c.admin_name || '-')} &bull; ${esc(c.alamat || '')}</div>
                        </div>
                        <div style="display:flex;gap:6px;flex-shrink:0">
                            <button class="btn-sa-approve" onclick="approveCafe(${c.id}, '${esc(c.nama_kafe)}')">Approve</button>
                            <button class="btn-sa-reject" onclick="openRejectModal('cafe', ${c.id}, '${esc(c.nama_kafe)}')">Reject</button>
                        </div>
                    </div>
                </div>`).join('') + '</div>';
        }
        // Full table (cafes section)
        const tbody = document.getElementById('pending-cafe-tbody');
        if (cafes.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:28px;color:#9ca3af"><i class="fas fa-check-circle text-success me-2"></i>Tidak ada cafe pending</td></tr>';
        } else {
            tbody.innerHTML = cafes.map(c => `
                <tr id="pending-row-${c.id}">
                    <td><strong>${esc(c.nama_kafe)}</strong><br><small style="color:#9ca3af">${esc(c.slug || '')}</small></td>
                    <td>${esc(c.admin_name || '-')}<br><small style="color:#9ca3af">${esc(c.admin_email || '')}</small></td>
                    <td style="max-width:180px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${esc(c.alamat || '-')}</td>
                    <td>${formatDate(c.created_at)}</td>
                    <td>
                        <div style="display:flex;gap:6px">
                            <button class="btn-sa-approve" onclick="approveCafe(${c.id}, '${esc(c.nama_kafe)}')">Approve</button>
                            <button class="btn-sa-reject" onclick="openRejectModal('cafe', ${c.id}, '${esc(c.nama_kafe)}')">Reject</button>
                        </div>
                    </td>
                </tr>`).join('');
        }
    } catch (e) {
        console.error('Load pending cafes error:', e);
        toast('Gagal memuat data cafe', true);
    }
}
async function loadAllCafes() {
    const tbody = document.getElementById('all-cafe-tbody');
    try {
        const res = await fetch(BASE + 'superadmin/cafes', { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
        const json = await res.json();
        const cafes = json.data || [];
        if (!cafes.length) {
            tbody.innerHTML =
                '<tr><td colspan="7" style="text-align:center">Belum ada cafe</td></tr>';
            return;
        }
        cafeCache = {};
        tbody.innerHTML = cafes.map((c, i) => {
            cafeCache[c.id] = c;
            const isActive = isTrue(c.is_active);
            return `
                <tr>
                    <td>${i + 1}</td>
                    <td><strong>${esc(c.nama_kafe)}</strong></td>
                    <td>${esc(c.admin_name || '-')}</td>
                    <td>
                        <span class="s-badge ${c.status}">
                            ${c.status}
                        </span>
                    </td>
                    <td>
                        ${isActive
                            ? '<span class="s-badge active">Aktif</span>'
                            : '<span class="s-badge rejected">Tidak Aktif</span>'
                        }
                    </td>
                    <td>${esc(c.payment_method || '-')}</td>
                    <td>
                        <button
                            onclick="toggleCafeActive(${c.id}, ${isActive ? 1 : 0})"
                            class="btn-sa-${isActive ? 'reject' : 'approve'} px-2 py-1"
                            style="font-size:0.75rem"
                        >
                            ${isActive ? 'Nonaktifkan' : 'Aktifkan'}
                        </button>
                        <button onclick="openEditCafeModal(${c.id})" class="btn-sa-detail px-2 py-1" style="font-size:0.75rem" title="Edit kafe">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        <button onclick="confirmDeleteCafe(${c.id})" class="btn-sa-reject px-2 py-1" style="font-size:0.75rem" title="Hapus kafe">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    } catch (e) {
        console.error(e);
        tbody.innerHTML =
            '<tr><td colspan="7" style="text-align:center">Gagal memuat data</td></tr>';
    }
}
function cafeSwitchTab(tab, el) {
    document.querySelectorAll('.sa-tab').forEach(t => t.classList.remove('active'));
    if (el) el.classList.add('active');
    document.getElementById('cafe-pane-pending').classList.toggle('active', tab === 'pending');
    document.getElementById('cafe-pane-all').classList.toggle('active', tab === 'all');
    if (tab === 'all') loadAllCafes();
}
// ===== WITHDRAWALS =====
let wdCurrentFilter = '';
let wdPage = 1;
let wdAllLoaded = false;
function setWdFilter(status, btn) {
    wdCurrentFilter = status;
    wdPage = 1;
    wdAllLoaded = false;
    document.querySelectorAll('.wd-filter-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    loadWithdrawals(true);
}
async function loadWithdrawals(reset = false) {
    if (reset) { wdPage = 1; wdAllLoaded = false; }
    const tbody = document.getElementById('wd-tbody');
    const limitPerPage = 50;
    if (wdPage === 1) {
        tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:28px;color:#9ca3af">Memuat...</td></tr>';
    }
    try {
        const url = BASE + 'superadmin/withdrawals?page=' + wdPage + (wdCurrentFilter ? '&status=' + wdCurrentFilter : '');
        const res = await fetch(url);
        const json = await res.json();
        const wds = json.data || [];
        // Update dashboard quick widget (hanya untuk pending)
        if (!wdCurrentFilter || wdCurrentFilter === 'pending') {
            const quickEl = document.getElementById('quick-pending-wds');
            // Fetch fresh pending count
            fetch(BASE + 'superadmin/withdrawals-pending').then(r => r.json()).then(pj => {
                const pending = pj.data || [];
                document.getElementById('pending-wd-count').textContent = pending.length;
                const cntEl = document.getElementById('wd-count-pending');
                if (cntEl) cntEl.textContent = pending.length || '';
                if (pending.length === 0) {
                    quickEl.innerHTML = '<div style="padding:24px;text-align:center;color:#9ca3af;font-size:0.83rem"><i class="fas fa-check-circle text-success me-2"></i>Tidak ada withdrawal pending</div>';
                } else {
                    quickEl.innerHTML = '<div class="list-group list-group-flush">' + pending.slice(0, 4).map(w => `
                        <div class="list-group-item px-4 py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <div style="font-weight:700;font-size:0.85rem;color:#1a1a2e">${formatRp(w.amount)}</div>
                                    <div style="font-size:0.75rem;color:#6b7280">${esc(w.nama_kafe || '-')} &bull; ${esc(w.bank_name || '')} ${esc(w.account_number || '')}</div>
                                </div>
                                <div style="display:flex;gap:6px;flex-shrink:0">
                                    <button class="btn-sa-approve" onclick="approveWithdrawal(${w.id})">Approve</button>
                                    <button class="btn-sa-reject" onclick="openRejectModal('withdrawal', ${w.id}, '${esc(w.nama_kafe)}')">Reject</button>
                                </div>
                            </div>
                        </div>`).join('') + '</div>';
                }
            });
        }
        if (wds.length === 0 && wdPage === 1) {
            tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:28px;color:#9ca3af"><i class="fas fa-check-circle text-success me-2"></i>Tidak ada data withdrawal</td></tr>';
            document.getElementById('wd-pagination').style.display = 'none';
            return;
        }
        // Render rows
        const rows = wds.map((w, i) => {
            const actionBtns = buildWdActions(w);
            return `
            <tr id="wd-row-${w.id}">
                <td>${((wdPage - 1) * limitPerPage) + i + 1}</td>
                <td><strong>${esc(w.nama_kafe || '-')}</strong><br><small style="color:#9ca3af">${esc(w.admin_name || '')}</small></td>
                <td><strong>${formatRp(w.amount)}</strong></td>
                <td><span style="font-size:0.78rem">${w.destination_type === 'e_wallet' ? 'E-Wallet' : 'Bank Transfer'}</span></td>
                <td>${esc(w.bank_name || '-')}</td>
                <td style="font-family:monospace;font-size:0.82rem">${esc(w.account_number || '-')}</td>
                <td>${esc(w.account_holder || '-')}</td>
                <td><span class="s-badge ${w.status}">${wdStatusLabel(w.status)}</span></td>
                <td><span style="font-size:0.78rem;color:#6b7280">${formatDate(w.created_at)}</span></td>
                <td>
                    <div style="display:flex;gap:4px;flex-wrap:wrap">
                        ${actionBtns}
                    </div>
                </td>
            </tr>`;
        }).join('');
        if (wdPage === 1) tbody.innerHTML = rows;
        else tbody.insertAdjacentHTML('beforeend', rows);
        // Pagination
        const paginationEl = document.getElementById('wd-pagination');
        const loadMoreBtn = document.getElementById('wd-load-more');
        if (wds.length === limitPerPage) {
            wdPage++;
            paginationEl.style.display = 'block';
            loadMoreBtn.textContent = 'Muat lebih banyak';
            loadMoreBtn.disabled = false;
        } else {
            wdAllLoaded = true;
            paginationEl.style.display = wdPage > 1 ? 'block' : 'none';
            if (loadMoreBtn) { loadMoreBtn.textContent = 'Semua data sudah dimuat'; loadMoreBtn.disabled = true; }
        }
    } catch (e) {
        console.error(e);
        if (wdPage === 1) tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:28px;color:#e53935">Gagal memuat data</td></tr>';
    }
}
function loadMoreWithdrawals() {
    if (!wdAllLoaded) loadWithdrawals();
}
function wdStatusLabel(status) {
    const labels = {
        pending: 'Pending', approved: 'Approved', processing: 'Processing',
        completed: 'Completed', rejected: 'Ditolak', failed: 'Gagal',
        cancelled: 'Dibatalkan', paid: 'Paid (lama)'
    };
    return labels[status] || status;
}
function buildWdActions(w) {
    const id = w.id;
    const name = esc(w.nama_kafe || '');
    let btns = `<button class="btn-sa-detail" onclick="openWithdrawalDetail(${id})"><i class="fas fa-eye"></i></button>`;
    if (w.status === 'pending') {
        btns += `<button class="btn-sa-approve" onclick="approveWithdrawal(${id})">Approve</button>`;
        btns += `<button class="btn-sa-reject" onclick="openRejectModal('withdrawal', ${id}, '${name}')">Reject</button>`;
    } else if (w.status === 'approved') {
        btns += `<button class="btn-sa-process" onclick="markWdProcessing(${id})">Proses</button>`;
        btns += `<button class="btn-sa-complete" onclick="openCompleteModal(${id})">Selesai</button>`;
        btns += `<button class="btn-sa-reject" onclick="openRejectModal('withdrawal', ${id}, '${name}')">Reject</button>`;
    } else if (w.status === 'processing') {
        btns += `<button class="btn-sa-complete" onclick="openCompleteModal(${id})">Selesai</button>`;
        btns += `<button class="btn-sa-fail" onclick="openFailModal(${id})">Gagal</button>`;
    }
    return btns;
}
// ===== TRANSACTIONS =====
async function loadTransactions(reset = false) {
    if (trxLoading) return;
    if (reset) { trxPage = 1; document.getElementById('trx-tbody').innerHTML = ''; }
    trxLoading = true;
    const tbody = document.getElementById('trx-tbody');
    if (trxPage === 1) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:28px;color:#9ca3af">Memuat...</td></tr>';
    }
    try {
        const res = await fetch(BASE + 'superadmin/transactions?page=' + trxPage);
        const json = await res.json();
        const trxs = json.data || [];
        if (trxPage === 1 && trxs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:28px;color:#9ca3af">Belum ada transaksi</td></tr>';
            return;
        }
        const rows = trxs.map((t, i) => `
            <tr>
                <td>${((trxPage - 1) * 50) + i + 1}</td>
                <td>${esc(t.nama_kafe || '-')}</td>
                <td><strong>${formatRp(t.nominal || t.amount || 0)}</strong></td>
                <td><span class="s-badge ${t.status || ''}">${t.status || '-'}</span></td>
                <td>${esc(t.payment_method || t.method || '-')}</td>
                <td>${formatDate(t.created_at)}</td>
            </tr>`).join('');
        if (trxPage === 1) tbody.innerHTML = rows;
        else tbody.insertAdjacentHTML('beforeend', rows);
        const loadMoreBtn = document.getElementById('trx-load-more');
        const paginationEl = document.getElementById('trx-pagination');
        if (trxs.length === 50) {
            trxPage++;
            paginationEl.style.display = 'block';
            loadMoreBtn.textContent = 'Muat lebih banyak';
            loadMoreBtn.disabled = false;
        } else {
            paginationEl.style.display = trxPage > 1 ? 'block' : 'none';
            if (paginationEl.style.display === 'block') loadMoreBtn.textContent = 'Semua data sudah dimuat';
            loadMoreBtn.disabled = true;
        }
    } catch (e) {
        if (trxPage === 1) tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:28px;color:#e53935">Gagal memuat data</td></tr>';
    } finally {
        trxLoading = false;
    }
}
// ===== PENDING ADMINS =====
// ===== ACTIONS =====
async function approveCafe(id, name) {
    if (!confirm('Approve cafe "' + name + '"?')) return;
    try {
        const res = await postData('superadmin/cafe-approve', { cafe_id: id });
        const json = await res.json();
        if (json.success) {
            removeRow('pending-row-' + id);
            toast('Cafe "' + name + '" berhasil di-approve ✓');
            refreshStats();
            loadPendingCafes();
        } else {
            toast(json.message || 'Gagal approve cafe', true);
        }
    } catch (e) { toast('Error: ' + e.message, true); }
}
async function approveWithdrawal(id) {
    if (!confirm('Approve withdrawal #' + id + '?')) return;
    try {
        const res = await postData('superadmin/withdrawal-approve', { withdrawal_id: id });
        const json = await res.json();
        if (json.success) {
            removeRow('wd-row-' + id);
            toast('Withdrawal #' + id + ' berhasil di-approve ✓');
            loadWithdrawals();
        } else {
            toast(json.message || 'Gagal approve withdrawal', true);
        }
    } catch (e) { toast('Error: ' + e.message, true); }
}
// Mark processing
async function markWdProcessing(id) {
    if (!confirm('Tandai withdrawal #' + id + ' sebagai SEDANG DIPROSES?\nSilakan lakukan transfer manual setelah ini.')) return;
    try {
        const res = await postData('superadmin/withdrawal-process', { withdrawal_id: id });
        const json = await res.json();
        if (json.success) {
            toast('Withdrawal #' + id + ' ditandai Processing ✓');
            loadWithdrawals(true);
        } else {
            toast(json.message || 'Gagal', true);
        }
    } catch (e) { toast('Error: ' + e.message, true); }
}
// Complete modal
let completeTargetId = null;
function openCompleteModal(id) {
    completeTargetId = id;
    document.getElementById('complete-ref').value = '';
    document.getElementById('complete-notes').value = '';
    document.getElementById('complete-proof').value = '';
    document.getElementById('complete-modal').classList.add('show');
    setTimeout(() => document.getElementById('complete-ref').focus(), 50);
}
function closeCompleteModal() {
    document.getElementById('complete-modal').classList.remove('show');
    completeTargetId = null;
}
async function submitComplete() {
    if (!completeTargetId) return;
    const ref = document.getElementById('complete-ref').value.trim();
    if (!ref || ref.length < 3) { toast('Referensi transfer wajib diisi (minimal 3 karakter)', true); return; }
    const btn = document.getElementById('complete-submit-btn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    try {
        const formData = new FormData();
        formData.append('withdrawal_id', completeTargetId);
        formData.append('transfer_reference', ref);
        formData.append('notes', document.getElementById('complete-notes').value.trim());
        const proofFile = document.getElementById('complete-proof').files[0];
        if (proofFile) formData.append('transfer_proof', proofFile);
        formData.append(csrfName, csrfToken);
        const res = await fetch(BASE + 'superadmin/withdrawal-complete', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        });
        const json = await res.json();
        if (json.success) {
            closeCompleteModal();
            toast('Transfer berhasil dicatat. Withdrawal selesai ✓');
            loadWithdrawals(true);
        } else {
            toast(json.message || 'Gagal menyimpan', true);
        }
    } catch (e) { toast('Error: ' + e.message, true); }
    finally { btn.disabled = false; btn.textContent = 'Konfirmasi Selesai'; }
}
// Fail modal
let failTargetId = null;
function openFailModal(id) {
    failTargetId = id;
    document.getElementById('fail-reason').value = '';
    document.getElementById('fail-modal').classList.add('show');
    setTimeout(() => document.getElementById('fail-reason').focus(), 50);
}
function closeFailModal() {
    document.getElementById('fail-modal').classList.remove('show');
    failTargetId = null;
}
async function submitFail() {
    if (!failTargetId) return;
    const reason = document.getElementById('fail-reason').value.trim();
    if (reason.length < 5) { toast('Alasan kegagalan minimal 5 karakter', true); return; }
    try {
        const res = await postData('superadmin/withdrawal-fail', { withdrawal_id: failTargetId, failure_reason: reason });
        const json = await res.json();
        if (json.success) {
            closeFailModal();
            toast('Transfer dicatat gagal. Saldo dikembalikan ke kafe ✓');
            loadWithdrawals(true);
        } else { toast(json.message || 'Gagal', true); }
    } catch (e) { toast('Error: ' + e.message, true); }
}
// Detail modal
async function openWithdrawalDetail(id) {
    document.getElementById('wd-detail-modal').classList.add('show');
    document.getElementById('wd-detail-content').innerHTML = '<div style="text-align:center;padding:40px;color:#9ca3af"><i class="fas fa-spinner fa-spin fa-2x"></i></div>';
    try {
        const res = await fetch(BASE + 'superadmin/withdrawals/' + id);
        const json = await res.json();
        if (!json.success) { document.getElementById('wd-detail-content').innerHTML = '<p style="color:#e53935">Gagal memuat detail</p>'; return; }
        const w = json.data;
        const bal = w.cafe_balance || {};
        document.getElementById('wd-detail-content').innerHTML = `
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:20px">
                <div style="background:#f8fafc;border-radius:10px;padding:14px">
                    <div style="font-size:0.7rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:0.5px">Kafe</div>
                    <div style="font-size:0.95rem;font-weight:700;color:#1a1a2e;margin-top:4px">${esc(w.nama_kafe || '-')}</div>
                    <div style="font-size:0.78rem;color:#6b7280">${esc(w.admin_name || '')} · ${esc(w.admin_email || '')}</div>
                </div>
                <div style="background:#f8fafc;border-radius:10px;padding:14px">
                    <div style="font-size:0.7rem;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:0.5px">Status</div>
                    <div style="margin-top:6px"><span class="s-badge ${w.status}">${wdStatusLabel(w.status)}</span></div>
                    <div style="font-size:0.75rem;color:#6b7280;margin-top:4px">Diajukan: ${formatDate(w.created_at)}</div>
                </div>
            </div>
            <div style="background:#fff7ed;border-radius:10px;padding:14px;margin-bottom:16px;text-align:center">
                <div style="font-size:0.7rem;font-weight:700;color:#d97706;text-transform:uppercase">Jumlah Withdrawal</div>
                <div style="font-size:1.8rem;font-weight:900;color:#1a1a2e">${formatRp(w.amount)}</div>
            </div>
            <table style="width:100%;font-size:0.83rem;border-collapse:collapse;margin-bottom:16px">
                <tr style="border-bottom:1px solid #f3f4f6">
                    <td style="padding:8px 0;color:#6b7280;width:40%">Tujuan</td>
                    <td style="padding:8px 0;font-weight:600">${w.destination_type === 'e_wallet' ? 'E-Wallet' : 'Transfer Bank'}</td>
                </tr>
                <tr style="border-bottom:1px solid #f3f4f6">
                    <td style="padding:8px 0;color:#6b7280">Bank / Provider</td>
                    <td style="padding:8px 0;font-weight:600">${esc(w.bank_name || '-')}</td>
                </tr>
                <tr style="border-bottom:1px solid #f3f4f6">
                    <td style="padding:8px 0;color:#6b7280">No. Rekening / Akun</td>
                    <td style="padding:8px 0;font-weight:700;font-family:monospace">${esc(w.account_number || '-')}</td>
                </tr>
                <tr style="border-bottom:1px solid #f3f4f6">
                    <td style="padding:8px 0;color:#6b7280">Atas Nama</td>
                    <td style="padding:8px 0;font-weight:600">${esc(w.account_holder || '-')}</td>
                </tr>
                ${w.notes ? `<tr style="border-bottom:1px solid #f3f4f6"><td style="padding:8px 0;color:#6b7280">Catatan Admin</td><td style="padding:8px 0">${esc(w.notes)}</td></tr>` : ''}
                ${w.approved_by_name ? `<tr style="border-bottom:1px solid #f3f4f6"><td style="padding:8px 0;color:#6b7280">Disetujui oleh</td><td style="padding:8px 0">${esc(w.approved_by_name)} · ${formatDate(w.approved_at)}</td></tr>` : ''}
                ${w.processed_by_name ? `<tr style="border-bottom:1px solid #f3f4f6"><td style="padding:8px 0;color:#6b7280">Diproses oleh</td><td style="padding:8px 0">${esc(w.processed_by_name)} · ${formatDate(w.processed_at)}</td></tr>` : ''}
                ${w.transfer_reference ? `<tr style="border-bottom:1px solid #f3f4f6"><td style="padding:8px 0;color:#6b7280">Ref. Transfer</td><td style="padding:8px 0;font-family:monospace;font-weight:700;color:#059669">${esc(w.transfer_reference)}</td></tr>` : ''}
                ${w.rejection_reason ? `<tr style="border-bottom:1px solid #f3f4f6"><td style="padding:8px 0;color:#6b7280">Alasan Tolak</td><td style="padding:8px 0;color:#dc2626">${esc(w.rejection_reason)}</td></tr>` : ''}
                ${w.failure_reason ? `<tr style="border-bottom:1px solid #f3f4f6"><td style="padding:8px 0;color:#6b7280">Alasan Gagal</td><td style="padding:8px 0;color:#dc2626">${esc(w.failure_reason)}</td></tr>` : ''}
            </table>
            <div style="background:#f0fdf4;border-radius:10px;padding:12px;margin-bottom:16px">
                <div style="font-size:0.7rem;font-weight:700;color:#15803d;text-transform:uppercase;margin-bottom:8px">Saldo Kafe Saat Ini</div>
                <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center">
                    <div><div style="font-size:0.68rem;color:#6b7280">Tersedia</div><div style="font-weight:700;color:#1a1a2e">${formatRp(bal.available_balance || 0)}</div></div>
                    <div><div style="font-size:0.68rem;color:#6b7280">Ditahan</div><div style="font-weight:700;color:#d97706">${formatRp(bal.held_balance || 0)}</div></div>
                    <div><div style="font-size:0.68rem;color:#6b7280">Total Ditarik</div><div style="font-weight:700;color:#374151">${formatRp(bal.total_withdrawn || 0)}</div></div>
                </div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
                ${buildWdActions(w)}
                <button class="btn-sa-reject" onclick="closeDetailModal()">Tutup</button>
            </div>
        `;
    } catch (e) { document.getElementById('wd-detail-content').innerHTML = '<p style="color:#e53935">Error: ' + e.message + '</p>'; }
}
function closeDetailModal() {
    document.getElementById('wd-detail-modal').classList.remove('show');
}
// ===== REJECT MODAL =====
function openRejectModal(type, id, name) {
    rejectTarget = { type, id, name };
    document.getElementById('reject-reason').value = '';
    document.getElementById('reject-modal-title').textContent = 'Tolak: ' + name;
    document.getElementById('reject-modal').classList.add('show');
    setTimeout(() => document.getElementById('reject-reason').focus(), 50);
}
function closeRejectModal() {
    document.getElementById('reject-modal').classList.remove('show');
    rejectTarget = null;
}
async function submitReject() {
    if (!rejectTarget) return;
    const reason = document.getElementById('reject-reason').value.trim();
    if (reason.length < 10) { toast('Alasan minimal 10 karakter', true); return; }
    let endpoint, payload;
    if (rejectTarget.type === 'cafe') {
        endpoint = 'superadmin/cafe-reject'; payload = { cafe_id: rejectTarget.id, reason };
    } else {
        endpoint = 'superadmin/withdrawal-reject'; payload = { withdrawal_id: rejectTarget.id, reason };
    }
    try {
        const res = await postData(endpoint, payload);
        const json = await res.json();
        if (json.success) {
            const rowId = (rejectTarget.type === 'cafe' ? 'pending-row-' : 'wd-row-') + rejectTarget.id;
            removeRow(rowId);
            toast('Ditolak: ' + rejectTarget.name);
            closeRejectModal();
            if (rejectTarget.type === 'cafe') loadPendingCafes();
            else loadWithdrawals();
        } else {
            toast(json.message || 'Gagal menolak', true);
        }
    } catch (e) { toast('Error: ' + e.message, true); }
}
// Close modal on overlay click
document.getElementById('reject-modal').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});
// ===== HELPERS =====
async function postData(endpoint, data) {
    const body = new URLSearchParams({ ...data, [csrfName]: csrfToken });
    return fetch(BASE + endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
        body: body.toString()
    });
}
function refreshStats() {
    // Re-load from PHP by reloading the stats from CI data (already rendered server-side)
    // For live refresh without page reload, we'd need a stats API endpoint
    // For now, reload if needed
}
function removeRow(id) {
    const el = document.getElementById(id);
    if (el) { el.style.opacity = '0'; el.style.transition = 'opacity 0.3s'; setTimeout(() => el.remove(), 300); }
}
function formatRp(n) {
    if (!n && n !== 0) return '-';
    return 'Rp ' + Number(n).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function formatDate(d) {
    if (!d) return '-';
    const dt = new Date(d);
    if (isNaN(dt)) return d;
    return dt.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
function esc(s) {
    if (!s) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}
function toast(msg, isError = false) {
    const wrap = document.getElementById('toast-wrap');
    const el = document.createElement('div');
    el.className = 'sa-toast' + (isError ? ' error' : '');
    el.innerHTML = `<i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'}"></i> ${esc(msg)}`;
    wrap.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity 0.4s'; setTimeout(() => el.remove(), 400); }, 3500);
}
// ===== CREATE CAFE MODAL =====
function togglePaymentFields() {
    const method = document.getElementById('new_cafe_method').value;
    document.getElementById('new_bank_group').style.display   = method === 'bank_transfer' ? 'block' : 'none';
    document.getElementById('new_ewallet_group').style.display = method === 'e_wallet'     ? 'block' : 'none';
}
function toggleCafeStatusFields() {
    const status = document.getElementById('new_cafe_status').value;
    const active = document.getElementById('new_cafe_active');
    const activeGroup = document.getElementById('new_active_group');
    const rejectionGroup = document.getElementById('new_rejection_group');
    const rejectionReason = document.getElementById('new_cafe_rejection_reason');
    active.disabled = status !== 'approved';
    activeGroup.style.opacity = status === 'approved' ? '1' : '0.55';
    rejectionGroup.style.display = status === 'rejected' ? 'block' : 'none';
    rejectionReason.required = status === 'rejected';
}
function toggleCafeAggregateFields() {
    const enabled = document.getElementById('new_cafe_aggregate').checked;
    const clearGroup = document.getElementById('new_aggregate_clear_group');
    const clearSameSong = document.getElementById('new_cafe_aggregate_clear');
    clearGroup.style.display = enabled ? 'block' : 'none';
    clearSameSong.disabled = !enabled;
    if (!enabled) clearSameSong.checked = false;
}
function openCreateCafeModal() {
    document.getElementById('createCafeForm').reset();
    togglePaymentFields();
    toggleCafeStatusFields();
    toggleCafeAggregateFields();
    document.getElementById('create-cafe-modal').style.display = 'flex';
    loadAvailableAdmins();
}
function closeCreateCafeModal() {
    document.getElementById('create-cafe-modal').style.display = 'none';
}
async function loadAvailableAdmins() {
    const select = document.getElementById('new_cafe_admins');
    select.innerHTML = '<option value="" disabled>Memuat akun pengguna...</option>';
    try {
        const res = await fetch(BASE + 'superadmin/available-admins', {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            cache: 'no-store'
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error((json.message || ('HTTP ' + res.status)) + (json.detail ? ' - ' + json.detail : ''));
        }
        const admins = json.data || [];
        if (admins.length === 0) {
            select.innerHTML = '<option value="" disabled>(Belum ada pengguna terdaftar yang dapat dijadikan admin kafe)</option>';
            return;
        }
        const toOption = a => `<option value="${a.id}">${esc(a.name)}${a.username ? ' @' + esc(a.username) : ''} (${esc(a.email)})</option>`;
        const users = admins.filter(a => a.role !== 'admin');
        const orphanAdmins = admins.filter(a => a.role === 'admin');
        let html = '';
        if (users.length) {
            html += `<optgroup label="Pengguna terdaftar (belum admin kafe)">${users.map(toOption).join('')}</optgroup>`;
        }
        if (orphanAdmins.length) {
            html += `<optgroup label="Admin tanpa kafe">${orphanAdmins.map(toOption).join('')}</optgroup>`;
        }
        select.innerHTML = html;
    } catch(e) {
        console.error('loadAvailableAdmins:', e);
        select.innerHTML = `<option value="" disabled>Gagal memuat akun pengguna: ${esc(e.message)}</option>`;
    }
}
async function toggleCafeActive(cafeId, currentActive) {
    const label = currentActive ? 'nonaktifkan' : 'aktifkan';
    if (!confirm(`Yakin ingin ${label} kafe ini?`)) {
        return;
    }
    try {
        const res = await postData('superadmin/cafe-toggle-active', {
            cafe_id: cafeId
        });
        const json = await res.json();
        if (json.success) {
            toast(json.message);
            loadAllCafes();
        } else {
            toast(json.message || 'Gagal', true);
        }
    } catch (e) {
        console.error(e);
        toast('Terjadi kesalahan', true);
    }
}
// Handle form submit
document.getElementById('createCafeForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitCreateCafeBtn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    const formData = new FormData(this);
    formData.append(csrfName, csrfToken);
    formData.set('is_active', document.getElementById('new_cafe_active').checked ? '1' : '0');
    formData.set('aggregate_enabled', document.getElementById('new_cafe_aggregate').checked ? '1' : '0');
    formData.set('aggregate_clear_same_song', document.getElementById('new_cafe_aggregate_clear').checked ? '1' : '0');
    try {
        const res = await fetch(BASE + 'superadmin/cafe-create', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        const json = await res.json();
        if (json.success) {
            toast(json.message || 'Kafe berhasil dibuat!');
            closeCreateCafeModal();
            setTimeout(() => location.reload(), 1000);
        } else {
            const validationErrors = json.errors ? Object.values(json.errors).join(' ') : '';
            toast(validationErrors || json.message || 'Gagal menyimpan kafe', true);
        }
    } catch(e) {
        toast('Error: ' + e.message, true);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Simpan Kafe';
    }
});
document.getElementById('new_cafe_logo').addEventListener('change', function() {
    const preview = document.getElementById('new_cafe_logo_preview');
    const file = this.files && this.files[0];
    if (!file) {
        preview.removeAttribute('src');
        preview.style.display = 'none';
        return;
    }
    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
});
document.getElementById('new_cafe_aggregate').addEventListener('change', toggleCafeAggregateFields);
// Close modal on click overlay
document.getElementById('create-cafe-modal').addEventListener('click', function(e) {
    if (e.target === this) closeCreateCafeModal();
});
// ===== HELPER UMUM =====
const IS_GRANT_SUPERADMIN = <?= !empty($is_grant_superadmin) ? 'true' : 'false' ?>;
function isTrue(v) {
    return v === true || v === 1 || v === '1' || v === 't' || v === 'true';
}
async function readJson(res) {
    try { return await res.json(); }
    catch (e) { return { success: false, message: 'Respons server tidak valid (HTTP ' + res.status + ')' }; }
}
function errorText(json, fallback) {
    if (json && json.errors) return Object.values(json.errors).join(' ');
    return (json && json.message) || fallback;
}

// ===== DANGER CONFIRM MODAL =====
let dangerAction = null;
function openDangerModal({ title, message, expected, onConfirm }) {
    document.getElementById('danger-title').textContent = title;
    document.getElementById('danger-message').innerHTML = message;
    document.getElementById('danger-expected').textContent = expected;
    const input = document.getElementById('danger-input');
    const btn = document.getElementById('danger-submit');
    input.value = '';
    btn.disabled = true;
    btn.textContent = 'Hapus Permanen';
    input.oninput = () => { btn.disabled = input.value.trim() !== expected.trim(); };
    dangerAction = onConfirm;
    document.getElementById('danger-modal').style.display = 'flex';
    setTimeout(() => input.focus(), 50);
}
function closeDangerModal() {
    document.getElementById('danger-modal').style.display = 'none';
    dangerAction = null;
}
document.getElementById('danger-submit').addEventListener('click', async function() {
    if (!dangerAction) return;
    this.disabled = true;
    this.textContent = 'Menghapus...';
    const typed = document.getElementById('danger-input').value.trim();
    try {
        await dangerAction(typed);
    } finally {
        closeDangerModal();
    }
});

// ===== HAPUS KAFE =====
let cafeCache = {};
function confirmDeleteCafe(id) {
    const c = cafeCache[id];
    if (!c) return;
    openDangerModal({
        title: 'Hapus Kafe',
        message: `Kafe <strong>${esc(c.nama_kafe)}</strong> beserta seluruh request lagu, pembayaran, riwayat withdrawal, ledger keuangan, dan saldonya akan dihapus permanen. Admin kafe akan dikembalikan menjadi user biasa. Tindakan ini tidak dapat dibatalkan.`,
        expected: c.nama_kafe,
        onConfirm: async (typed) => {
            const res = await postData('superadmin/cafe-delete', { cafe_id: id, confirm_name: typed });
            const json = await readJson(res);
            if (!json.success) {
                toast(errorText(json, 'Gagal menghapus kafe'), true);
                return;
            }
            // Double check dari sisi klien: muat ulang daftar dan pastikan kafe sudah tidak ada
            await loadAllCafes();
            loadPendingCafes();
            const check = await fetch(BASE + 'superadmin/cafes/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
            if (check.status === 404 && json.verified) {
                toast(json.message);
            } else {
                toast('Peringatan: kafe tampaknya masih ada di database. Periksa log server.', true);
            }
        }
    });
}

// ===== EDIT KAFE =====
function toggleEditCafeFields() {
    const status = document.getElementById('edit_cafe_status').value;
    const method = document.getElementById('edit_cafe_method').value;
    const aggregate = document.getElementById('edit_cafe_aggregate').checked;
    document.getElementById('edit_rejection_group').style.display = status === 'rejected' ? 'block' : 'none';
    document.getElementById('edit_active_group').style.display = status === 'approved' ? 'block' : 'none';
    document.querySelectorAll('.edit-bank-field').forEach(el => el.style.display = method === 'bank_transfer' ? 'block' : 'none');
    document.querySelectorAll('.edit-ewallet-field').forEach(el => el.style.display = method === 'e_wallet' ? 'block' : 'none');
    document.getElementById('edit_aggregate_clear_group').style.display = aggregate ? 'block' : 'none';
    if (!aggregate) document.getElementById('edit_cafe_aggregate_clear').checked = false;
}
async function openEditCafeModal(id) {
    try {
        const [detailRes, availRes] = await Promise.all([
            fetch(BASE + 'superadmin/cafes/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' }),
            fetch(BASE + 'superadmin/available-admins', { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' })
        ]);
        const detail = await readJson(detailRes);
        const avail = await readJson(availRes);
        if (!detail.success) { toast(errorText(detail, 'Gagal memuat data kafe'), true); return; }
        const c = detail.data.cafe;
        const form = document.getElementById('editCafeForm');
        form.reset();
        document.getElementById('edit_cafe_id').value = c.id;
        document.getElementById('edit_cafe_name').value = c.nama_kafe || '';
        document.getElementById('edit_cafe_slug').value = c.slug || '';
        document.getElementById('edit_cafe_phone').value = c.phone_number || '';
        document.getElementById('edit_cafe_address').value = c.alamat || '';
        document.getElementById('edit_cafe_desc').value = c.deskripsi || '';
        document.getElementById('edit_cafe_status').value = c.status || 'pending';
        document.getElementById('edit_cafe_active').checked = isTrue(c.is_active);
        document.getElementById('edit_cafe_rejection_reason').value = c.rejection_reason || '';
        document.getElementById('edit_cafe_method').value = c.payment_method === 'e_wallet' ? 'e_wallet' : 'bank_transfer';
        document.getElementById('edit_cafe_receiver').value = c.payment_receiver || '';
        document.getElementById('edit_cafe_bank').value = c.bank_name || '';
        document.getElementById('edit_cafe_account').value = c.account_number || '';
        document.getElementById('edit_cafe_ewallet').value = c.ewallet_number || '';
        document.getElementById('edit_cafe_aggregate').checked = isTrue(c.aggregate_enabled);
        document.getElementById('edit_cafe_aggregate_clear').checked = isTrue(c.aggregate_clear_same_song);
        const opt = (a, selected) => `<option value="${a.id}" ${selected ? 'selected' : ''}>${esc(a.name)}${a.username ? ' @' + esc(a.username) : ''} (${esc(a.email)})</option>`;
        const current = detail.data.admins || [];
        const others = (avail.success ? avail.data : []).filter(a => !current.some(x => String(x.id) === String(a.id)));
        let html = '';
        if (current.length) html += `<optgroup label="Admin kafe saat ini">${current.map(a => opt(a, true)).join('')}</optgroup>`;
        if (others.length) html += `<optgroup label="Pengguna yang dapat ditambahkan">${others.map(a => opt(a, false)).join('')}</optgroup>`;
        document.getElementById('edit_cafe_admins').innerHTML = html || '<option value="" disabled>Tidak ada akun</option>';
        toggleEditCafeFields();
        document.getElementById('edit-cafe-modal').style.display = 'flex';
    } catch (e) {
        console.error(e);
        toast('Gagal membuka form edit: ' + e.message, true);
    }
}
function closeEditCafeModal() {
    document.getElementById('edit-cafe-modal').style.display = 'none';
}
document.getElementById('editCafeForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const id = document.getElementById('edit_cafe_id').value;
    const btn = document.getElementById('submitEditCafeBtn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    const formData = new FormData(this);
    formData.append(csrfName, csrfToken);
    formData.set('is_active', document.getElementById('edit_cafe_active').checked ? '1' : '0');
    formData.set('aggregate_enabled', document.getElementById('edit_cafe_aggregate').checked ? '1' : '0');
    formData.set('aggregate_clear_same_song', document.getElementById('edit_cafe_aggregate_clear').checked ? '1' : '0');
    try {
        const res = await fetch(BASE + 'superadmin/cafe-update/' + id, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        const json = await readJson(res);
        if (json.success) {
            toast(json.message);
            closeEditCafeModal();
            loadAllCafes();
            loadPendingCafes();
        } else {
            toast(errorText(json, 'Gagal menyimpan perubahan'), true);
        }
    } catch (err) {
        toast('Error: ' + err.message, true);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Simpan Perubahan';
    }
});
document.getElementById('edit-cafe-modal').addEventListener('click', function(e) {
    if (e.target === this) closeEditCafeModal();
});

<?php if (!empty($is_grant_superadmin)): ?>
// ===== KELOLA USER =====
let usersPage = 1;
let usersSearchTimer = null;
const userCache = {};
async function loadUsers() {
    const tbody = document.getElementById('users-tbody');
    const q = document.getElementById('users-search').value.trim();
    const role = document.getElementById('users-role-filter').value;
    const params = new URLSearchParams({ q, role, page: usersPage });
    tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>';
    try {
        const res = await fetch(BASE + 'superadmin/users?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
        const json = await readJson(res);
        if (!json.success) throw new Error(json.message || 'Gagal memuat user');
        document.getElementById('users-total-all').textContent = json.totals.all;
        document.getElementById('users-total-user').textContent = json.totals.user;
        document.getElementById('users-total-admin').textContent = json.totals.admin;
        const users = json.data || [];
        const from = users.length ? (json.page - 1) * json.limit + 1 : 0;
        document.getElementById('users-page-info').textContent = `Menampilkan ${from}-${from + users.length - (users.length ? 1 : 0)} dari ${json.filtered_total} user`;
        document.getElementById('users-prev').disabled = json.page <= 1;
        document.getElementById('users-next').disabled = json.page * json.limit >= json.filtered_total;
        if (!users.length) {
            tbody.innerHTML = '<tr><td colspan="9" style="text-align:center;padding:28px;color:#9ca3af">Tidak ada user</td></tr>';
            return;
        }
        tbody.innerHTML = users.map(u => {
            userCache[u.id] = u;
            return `
                <tr>
                    <td>${u.id}</td>
                    <td><strong>${esc(u.name)}</strong>${u.username ? `<div class="text-muted small">@${esc(u.username)}</div>` : ''}</td>
                    <td>${esc(u.email)}</td>
                    <td>${esc(u.phone || '-')}</td>
                    <td><span class="s-badge ${u.role === 'admin' ? 'approved' : 'pending'}">${u.role === 'admin' ? 'Admin kafe' : 'User'}</span></td>
                    <td>${esc(u.cafe_names || '-')}</td>
                    <td>${isTrue(u.is_active) ? '<span class="s-badge active">Aktif</span>' : '<span class="s-badge rejected">Nonaktif</span>'}</td>
                    <td>${formatDate(u.created_at)}</td>
                    <td><button class="btn-sa-reject px-2 py-1" style="font-size:0.75rem" onclick="confirmDeleteUser(${u.id})"><i class="fas fa-trash"></i> Hapus</button></td>
                </tr>`;
        }).join('');
    } catch (e) {
        console.error(e);
        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:28px;color:#b91c1c">${esc(e.message)}</td></tr>`;
    }
}
function changeUsersPage(delta) {
    usersPage = Math.max(1, usersPage + delta);
    loadUsers();
}
document.getElementById('users-search').addEventListener('input', () => {
    clearTimeout(usersSearchTimer);
    usersSearchTimer = setTimeout(() => { usersPage = 1; loadUsers(); }, 350);
});
document.getElementById('users-role-filter').addEventListener('change', () => { usersPage = 1; loadUsers(); });
function confirmDeleteUser(id) {
    const u = userCache[id];
    if (!u) return;
    openDangerModal({
        title: 'Hapus User',
        message: `Akun <strong>${esc(u.name)}</strong> (${esc(u.email)}) akan dihapus permanen. Riwayat request lagunya tetap tersimpan tanpa nama pemilik.` +
            (u.role === 'admin' ? ` Akun ini adalah admin kafe <strong>${esc(u.cafe_names || '-')}</strong>; akses adminnya akan dicabut.` : ''),
        expected: u.email,
        onConfirm: async () => {
            const res = await postData('superadmin/user-delete', { user_id: id });
            const json = await readJson(res);
            if (json.success && json.verified) {
                toast(json.message);
            } else {
                toast(errorText(json, 'Gagal menghapus user'), true);
            }
            loadUsers();
        }
    });
}

// ===== KELOLA SUPERADMIN =====
const superadminCache = {};
async function loadSuperadmins() {
    const tbody = document.getElementById('superadmins-tbody');
    tbody.innerHTML = '<tr><td colspan="10" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>';
    try {
        const res = await fetch(BASE + 'superadmin/superadmins', { headers: { 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
        const json = await readJson(res);
        if (!json.success) throw new Error(json.message || 'Gagal memuat superadmin');
        const rows = json.data || [];
        tbody.innerHTML = rows.map(s => {
            superadminCache[s.id] = s;
            const isGrant = Number(s.id) === Number(json.grant_id);
            return `
                <tr>
                    <td>${s.id}</td>
                    <td><strong>${esc(s.name)}</strong>${isGrant ? ' <span class="s-badge approved">Grant</span>' : ''}</td>
                    <td>${esc(s.username || '-')}</td>
                    <td>${esc(s.email)}</td>
                    <td>${esc(s.phone || '-')}</td>
                    <td>${isTrue(s.is_verified) ? 'Ya' : 'Tidak'}</td>
                    <td>${isTrue(s.is_active) ? '<span class="s-badge active">Aktif</span>' : '<span class="s-badge rejected">Nonaktif</span>'}</td>
                    <td>${formatDate(s.last_login)}</td>
                    <td>${formatDate(s.created_at)}</td>
                    <td>${isGrant ? '<span class="text-muted small">Tidak dapat dihapus</span>' :
                        `<button class="btn-sa-reject px-2 py-1" style="font-size:0.75rem" onclick="confirmDeleteSuperadmin(${s.id})"><i class="fas fa-trash"></i> Hapus</button>`}</td>
                </tr>`;
        }).join('') || '<tr><td colspan="10" style="text-align:center">Belum ada superadmin</td></tr>';
    } catch (e) {
        console.error(e);
        tbody.innerHTML = `<tr><td colspan="10" style="text-align:center;padding:28px;color:#b91c1c">${esc(e.message)}</td></tr>`;
    }
}
function confirmDeleteSuperadmin(id) {
    const s = superadminCache[id];
    if (!s) return;
    openDangerModal({
        title: 'Hapus Superadmin',
        message: `Akun superadmin <strong>${esc(s.name)}</strong> (${esc(s.email)}) beserta perangkat terpercayanya akan dihapus permanen.`,
        expected: s.email,
        onConfirm: async () => {
            const res = await postData('superadmin/superadmin-delete', { user_id: id });
            const json = await readJson(res);
            if (json.success && json.verified) {
                toast(json.message);
            } else {
                toast(errorText(json, 'Gagal menghapus superadmin'), true);
            }
            loadSuperadmins();
        }
    });
}
function openSuperadminModal() {
    document.getElementById('superadminForm').reset();
    document.getElementById('superadmin-modal').style.display = 'flex';
}
function closeSuperadminModal() {
    document.getElementById('superadmin-modal').style.display = 'none';
}
document.getElementById('superadminForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitSuperadminBtn');
    btn.disabled = true;
    btn.textContent = 'Menyimpan...';
    const formData = new FormData(this);
    formData.append(csrfName, csrfToken);
    try {
        const res = await fetch(BASE + 'superadmin/superadmin-create', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });
        const json = await readJson(res);
        if (json.success) {
            toast(json.message);
            closeSuperadminModal();
            loadSuperadmins();
        } else {
            toast(errorText(json, 'Gagal menambah superadmin'), true);
        }
    } catch (err) {
        toast('Error: ' + err.message, true);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Simpan Superadmin';
    }
});
document.getElementById('superadmin-modal').addEventListener('click', function(e) {
    if (e.target === this) closeSuperadminModal();
});
<?php endif; ?>
// ===== MOBILE SIDEBAR DRAWER =====
function openSidebar() {
    document.getElementById('saSidebar').classList.add('open');
    document.getElementById('saSidebarOverlay').classList.add('show');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('saSidebar').classList.remove('open');
    document.getElementById('saSidebarOverlay').classList.remove('show');
    document.body.style.overflow = '';
}
// Swipe-to-close sidebar
let _swipeStartX = 0;
document.getElementById('saSidebar').addEventListener('touchstart', function(e) {
    _swipeStartX = e.changedTouches[0].screenX;
}, { passive: true });
document.getElementById('saSidebar').addEventListener('touchend', function(e) {
    if (_swipeStartX - e.changedTouches[0].screenX > 60) closeSidebar();
}, { passive: true });
// ===== REVOKE ALL DEVICES =====
async function revokeDevices() {
    if (!confirm('Cabut semua perangkat terpercaya?\n\nAnda harus verifikasi OTP lagi di setiap perangkat untuk dapat masuk kembali.')) return;
    closeSidebar();
    try {
        const res = await fetch(BASE + 'superadmin/revoke-devices', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/json' }
        });
        const json = await res.json();
        if (json.success) {
            toast('Semua perangkat dicabut. Mengarahkan ke verifikasi...');
            setTimeout(() => { window.location.href = '/superadmin/verify-device'; }, 1500);
        } else {
            toast(json.message || 'Gagal mencabut perangkat', true);
        }
    } catch(e) {
        toast('Error: ' + e.message, true);
    }
}
</script>
<?= $this->endSection() ?>
