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
        <a href="#" class="sa-nav-item" onclick="showSection('pending-admins', this); closeSidebar(); return false;">
            <i class="fas fa-user-clock"></i> Verifikasi Admin
            <span class="ms-auto badge-count" id="sidebar-admin-count" style="display:none"></span>
        </a>
        <a href="#" class="sa-nav-item" onclick="showSection('withdrawals', this); closeSidebar(); return false;">
            <i class="fas fa-wallet"></i> Withdrawal
            <span class="ms-auto badge-count" id="sidebar-wd-count" style="display:none"></span>
        </a>
        <a href="#" class="sa-nav-item" onclick="showSection('transactions', this); closeSidebar(); return false;">
            <i class="fas fa-receipt"></i> Transaksi
        </a>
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
                <div class="col-sm-6 col-xl-3">
                    <div class="sa-stat-card">
                        <div class="sa-stat-icon" style="background:#faf5ff;color:#7c3aed"><i class="fas fa-user-clock"></i></div>
                        <div class="sa-stat-value" id="stat-admin-pending">-</div>
                        <div class="sa-stat-label">Admin Pending</div>
                        <div class="sa-stat-sub"><a href="#" onclick="showSection('pending-admins'); return false;" style="color:#e53935;font-size:0.72rem">Verifikasi →</a></div>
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
                <!-- Pending Admin Kafe -->
                <div class="col-lg-6 mt-3">
                    <div class="sa-card">
                        <div class="sa-card-header">
                            <h5><i class="fas fa-user-clock" style="color:#7c3aed"></i> Pendaftaran Admin Kafe <span class="badge-count" id="quick-admin-pending-count">0</span></h5>
                            <a href="#" onclick="showSection('pending-admins'); return false;" style="font-size:0.78rem;color:#e53935;text-decoration:none">Lihat semua →</a>
                        </div>
                        <div id="quick-pending-admins">
                            <div style="padding:20px 22px;text-align:center;color:#9ca3af;font-size:0.83rem">
                                <span class="sk d-block mb-2" style="height:48px"></span>
                                <span class="sk d-block" style="height:48px"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <!-- ===== SECTION: PENDING ADMINS ===== -->
        <section id="section-pending-admins" style="display:none">
            <div class="sa-page-header">
                <div>
                    <h1><i class="fas fa-user-clock me-2" style="color:#7c3aed;font-size:1.2rem"></i>Verifikasi Admin Kafe</h1>
                    <p>Aktivasi akun admin kafe yang baru mendaftar</p>
                </div>
            </div>
            <div class="sa-card">
                <div style="overflow-x:auto">
                    <table class="sa-table">
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Daftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="pending-admins-tbody">
                            <tr><td colspan="4" style="text-align:center;padding:28px;color:#9ca3af">Memuat data...</td></tr>
                        </tbody>
                    </table>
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
                <label for="new_cafe_admin" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Pilih User Admin Kafe</label>
                <select class="form-select form-select-sm" id="new_cafe_admin" name="admin_id" style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;" required>
                    <option value="">Memuat admin...</option>
                </select>
                <div class="form-text text-muted small" style="font-size:0.75rem;margin-top:4px;">Hanya menampilkan akun Admin yang belum memiliki kafe.</div>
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
                <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Metode Pembayaran</label>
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
            <div class="col-12 mb-1">
                <label for="new_cafe_qris" class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">Data / URL QRIS (Opsional)</label>
                <textarea class="form-control form-control-sm" id="new_cafe_qris" name="payment_qris" rows="2" placeholder="Masukkan URL atau data QRIS kafe jika tersedia"></textarea>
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
            <!-- Payment Gate Token (Midtrans dsb) -->
            <div class="col-12 mb-1">
                <label class="form-label fw-bold small mb-1" style="display:block;text-align:left;color:#374151">
                    Payment Gate Token <span class="text-muted fw-normal">(Midtrans / opsional)</span>
                </label>
                <input type="password" class="form-control form-control-sm" name="payment_gate_token" autocomplete="new-password"
                       style="width:100%;padding:6px;border:1px solid #e5e7eb;border-radius:6px;font-size:0.85rem;"
                       placeholder="SB-Mid-server-xxxxxxx atau kosongkan">
                <div class="form-text" style="font-size:0.72rem;color:#9ca3af;margin-top:3px;">
                    Isi jika kafe ini menggunakan Midtrans sendiri. Kosongkan jika pakai gateway utama sistem.
                </div>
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
    loadPendingAdmins();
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
    if (name === 'pending-admins') loadPendingAdmins();
    if (name === 'cafes') {
        loadPendingCafes();
        if (tab === 'pending') {
            cafeSwitchTab('pending', document.getElementById('cafe-tab-pending'));
        }
    }
    if (name === 'withdrawals') loadWithdrawals();
    if (name === 'transactions') { trxPage = 1; loadTransactions(true); }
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
        const res = await fetch(BASE + 'superadmin/cafes');
        const json = await res.json();
        const cafes = json.data || [];
        if (!cafes.length) {
            tbody.innerHTML =
                '<tr><td colspan="7" style="text-align:center">Belum ada cafe</td></tr>';
            return;
        }
        tbody.innerHTML = cafes.map((c, i) => {
            const isActive = c.is_active === 't';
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
async function loadPendingAdmins() {
    try {
        const res  = await fetch(BASE + 'superadmin/pending-admins');
        const json = await res.json();
        const admins = json.data || [];
        // Stat card & sidebar badge
        document.getElementById('stat-admin-pending').textContent = admins.length;
        const sideEl = document.getElementById('sidebar-admin-count');
        const quickCount = document.getElementById('quick-admin-pending-count');
        if (admins.length > 0) { sideEl.textContent = admins.length; sideEl.style.display = 'inline'; }
        if (quickCount) quickCount.textContent = admins.length;
        // Quick widget
        const quickEl = document.getElementById('quick-pending-admins');
        if (admins.length === 0) {
            if (quickEl) quickEl.innerHTML = '<div style="padding:24px;text-align:center;color:#9ca3af;font-size:0.83rem"><i class="fas fa-check-circle text-success me-2"></i>Tidak ada pendaftaran admin baru</div>';
        } else if (quickEl) {
            quickEl.innerHTML = '<div class="list-group list-group-flush">' + admins.slice(0, 4).map(a => `
                <div class="list-group-item px-4 py-3">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div style="font-weight:700;font-size:0.85rem;color:#1a1a2e">${esc(a.name)}</div>
                            <div style="font-size:0.75rem;color:#6b7280">${esc(a.email)}</div>
                        </div>
                        <div style="display:flex;gap:6px;flex-shrink:0">
                            <button class="btn-sa-approve" onclick="approveAdmin(${a.id}, '${esc(a.name)}')">Aktifkan</button>
                            <button class="btn-sa-reject" onclick="openRejectModal('admin', ${a.id}, '${esc(a.name)}')">Tolak</button>
                        </div>
                    </div>
                </div>`).join('') + '</div>';
        }
        // Full table
        const tbody = document.getElementById('pending-admins-tbody');
        if (!tbody) return;
        if (admins.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:28px;color:#9ca3af"><i class="fas fa-check-circle text-success me-2"></i>Tidak ada pendaftaran admin baru</td></tr>';
            return;
        }
        tbody.innerHTML = admins.map(a => `
            <tr id="admin-row-${a.id}">
                <td><strong>${esc(a.name)}</strong></td>
                <td>${esc(a.email)}</td>
                <td>${formatDate(a.created_at)}</td>
                <td>
                    <div style="display:flex;gap:6px">
                        <button class="btn-sa-approve" onclick="approveAdmin(${a.id}, '${esc(a.name)}')">Aktifkan</button>
                        <button class="btn-sa-reject" onclick="openRejectModal('admin', ${a.id}, '${esc(a.name)}')">Tolak</button>
                    </div>
                </td>
            </tr>`).join('');
    } catch(e) { console.error(e); }
}
async function approveAdmin(id, name) {
    if (!confirm('Aktifkan akun admin "' + name + '"?')) return;
    try {
        const res  = await postData('superadmin/admin-approve', { user_id: id });
        const json = await res.json();
        if (json.success) {
            removeRow('admin-row-' + id);
            toast('Admin "' + name + '" berhasil diaktifkan ✓');
            loadPendingAdmins();
        } else { toast(json.message || 'Gagal', true); }
    } catch(e) { toast('Error: ' + e.message, true); }
}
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
    } else if (rejectTarget.type === 'admin') {
        endpoint = 'superadmin/admin-reject'; payload = { user_id: rejectTarget.id, reason };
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
            else if (rejectTarget.type === 'admin') loadPendingAdmins();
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
    const select = document.getElementById('new_cafe_admin');
    select.innerHTML = '<option value="">Memuat admin...</option>';
    try {
        const res = await fetch(BASE + 'superadmin/available-admins');
        const json = await res.json();
        const admins = json.data || [];
        if (admins.length === 0) {
            select.innerHTML = '<option value="">(Tidak ada admin kosong)</option>';
            return;
        }
        select.innerHTML = '<option value="">-- Pilih Akun Admin --</option>' + 
            admins.map(a => `<option value="${a.id}">${esc(a.name)} (${esc(a.email)})</option>`).join('');
    } catch(e) {
        select.innerHTML = '<option value="">Gagal memuat admin</option>';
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
