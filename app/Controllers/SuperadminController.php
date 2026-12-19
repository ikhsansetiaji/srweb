<?php
namespace App\Controllers;
use App\Models\CafeModel;
use App\Models\UserModel;
use App\Models\WithdrawalModel;
use App\Models\PaymentModel;
use App\Models\CafeBalanceModel;
use App\Services\WithdrawalService;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
class SuperadminController extends BaseController
{
    protected $cafeModel;
    protected $userModel;
    protected $withdrawalModel;
    protected $paymentModel;
    protected $balanceModel;
    protected $withdrawalService;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->cafeModel         = new CafeModel();
        $this->userModel         = new UserModel();
        $this->withdrawalModel   = new WithdrawalModel();
        $this->paymentModel      = new PaymentModel();
        $this->balanceModel      = new CafeBalanceModel();
        $this->withdrawalService = new WithdrawalService();
    }
    private function requireSuperadmin(): bool
    {
        return session()->get('user_role') === 'superadmin';
    }
    // =========================================================================
    // DASHBOARD
    // =========================================================================
    public function dashboard()
    {
        $totalCafes         = $this->cafeModel->countAllResults();
        $activeCafes        = $this->cafeModel->where('status', 'approved')->where('is_active', true)->countAllResults();
        $pendingCafes       = $this->cafeModel->where('status', 'pending')->countAllResults();
        $totalIncome        = $this->balanceModel->getSystemTotalIncome();
        $totalWithdrawn     = $this->balanceModel->getSystemTotalWithdrawn();
        $pendingWithdrawals = $this->withdrawalModel->countPendingWithdrawals();
        $data = [
            'total_cafes'         => $totalCafes,
            'active_cafes'        => $activeCafes,
            'pending_cafes'       => $pendingCafes,
            'total_income'        => $totalIncome,
            'total_withdrawn'     => $totalWithdrawn,
            'pending_withdrawals' => $pendingWithdrawals,
            'is_grant_superadmin' => (int) session()->get('user_id') === SuperadminUserController::GRANT_SUPERADMIN_ID,
        ];
        return view('superadmin/dashboard', $data);
    }
    // =========================================================================
    // CAFE MANAGEMENT
    // =========================================================================
    public function getPendingCafes()
    {
        $cafes = $this->cafeModel->getPendingCafes();
        return $this->response->setJSON(['success' => true, 'data' => $cafes]);
    }
    public function approveCafe()
    {
        $cafeId = $this->request->getPost('cafe_id');
        if (!$cafeId) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Cafe ID required']);
        }
        if ($this->cafeModel->approveCafe($cafeId, session()->get('user_id'))) {
            return $this->response->setJSON(['success' => true, 'message' => 'Cafe approved']);
        }
        return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Approval failed']);
    }
    public function rejectCafe()
    {
        $rules = [
            'cafe_id' => 'required|integer',
            'reason'  => 'required|string|min_length[10]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }
        $cafeId = $this->request->getPost('cafe_id');
        $reason = $this->request->getPost('reason');
        if ($this->cafeModel->rejectCafe($cafeId, session()->get('user_id'), $reason)) {
            return $this->response->setJSON(['success' => true, 'message' => 'Cafe rejected']);
        }
        return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Rejection failed']);
    }
    public function getAllCafes()
    {
        $page   = $this->request->getGet('page') ?? 1;
        $limit  = 50;
        $offset = ($page - 1) * $limit;
        $cafes = $this->cafeModel->select('cafes.*, users.name as admin_name')
            ->join('users', 'cafes.admin_id = users.id', 'left')
            ->limit($limit, $offset)
            ->findAll();
        return $this->response->setJSON(['success' => true, 'data' => $cafes, 'page' => $page]);
    }
    /**
     * Daftar akun yang dapat dipilih sebagai admin kafe.
     *
     * Yang ditampilkan adalah pengguna terdaftar (role "user") yang aktif dan
     * belum terhubung ke kafe mana pun, baik melalui tabel cafe_admins maupun
     * kolom cafes.admin_id. Akun ber-role "admin" yang kafenya sudah tidak ada
     * (admin tanpa kafe) ikut ditampilkan agar dapat ditugaskan kembali.
     * Superadmin tidak pernah ditampilkan.
     */
    public function getAvailableAdmins()
    {
        try {
            $db = \Config\Database::connect();
            // ID pengguna yang sudah terhubung ke kafe (tabel pivot dan kolom lama cafes.admin_id)
            $assignedIds = [];
            foreach ($db->table('cafe_admins')->select('user_id')->get()->getResultArray() as $row) {
                $assignedIds[(int) $row['user_id']] = true;
            }
            foreach ($db->table('cafes')->select('admin_id')->where('admin_id IS NOT NULL')->get()->getResultArray() as $row) {
                $assignedIds[(int) $row['admin_id']] = true;
            }
            $candidates = $db->table('users')
                ->select('id, name, username, email, role')
                ->whereIn('role', ['user', 'admin'])
                ->where('is_active', true)
                ->orderBy('name', 'ASC')
                ->get()
                ->getResultArray();
            $admins = [];
            foreach ($candidates as $user) {
                if (isset($assignedIds[(int) $user['id']])) {
                    continue;
                }
                $admins[] = [
                    'id'    => (int) $user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email'],
                    'username' => $user['username'] ?? null,
                    'role'  => (string) $user['role'],
                ];
            }
            // Pengguna biasa ditampilkan lebih dulu, lalu admin tanpa kafe
            usort($admins, static fn (array $x, array $y): int =>
                [$x['role'] === 'admin', strtolower((string) $x['name'])]
                <=> [$y['role'] === 'admin', strtolower((string) $y['name'])]);
        } catch (\Throwable $e) {
            log_message('error', 'SuperadminController::getAvailableAdmins error: ' . $e->getMessage());
            $payload = [
                'success' => false,
                'message' => 'Gagal memuat daftar akun pengguna.',
            ];
            if (ENVIRONMENT !== 'production') {
                $payload['detail'] = $e->getMessage();
            }
            return $this->response->setStatusCode(500)->setJSON($payload);
        }
        return $this->response->setJSON(['success' => true, 'data' => $admins]);
    }
    public function createCafe()
    {
        $logoFile = $this->request->getFile('logo');
        $hasLogo = $logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE;
        $rules = [
            'nama_kafe'         => 'required|string|max_length[100]',
            'slug'              => 'permit_empty|string|max_length[120]',
            'alamat'            => 'required|string',
            'deskripsi'         => 'permit_empty|string',
            'phone_number'      => 'permit_empty|string|max_length[20]',
            'payment_receiver'  => 'required|string|max_length[100]',
            'payment_method'    => 'required|in_list[bank_transfer,e_wallet]',
            'bank_name'         => 'permit_empty|string|max_length[100]',
            'account_number'    => 'permit_empty|string|max_length[50]',
            'ewallet_number'    => 'permit_empty|string|max_length[20]',
            'status'            => 'required|in_list[pending,approved,rejected]',
            'is_active'         => 'permit_empty|in_list[0,1,on]',
            'rejection_reason'  => 'permit_empty|string|max_length[2000]',
            'aggregate_enabled' => 'permit_empty|in_list[0,1,on]',
            'aggregate_clear_same_song' => 'permit_empty|in_list[0,1,on]',
        ];
        if ($this->request->getPost('status') === 'rejected') {
            $rules['rejection_reason'] = 'required|string|max_length[2000]';
        }
        if ($hasLogo) {
            $rules['logo'] = 'uploaded[logo]|is_image[logo]|mime_in[logo,image/jpeg,image/png,image/webp]|max_size[logo,2048]';
        }
        if ($this->request->getPost('payment_method') === 'bank_transfer') {
            $rules['bank_name'] = 'required|string|max_length[100]';
            $rules['account_number'] = 'required|string|max_length[50]';
        } elseif ($this->request->getPost('payment_method') === 'e_wallet') {
            $rules['ewallet_number'] = 'required|string|max_length[20]';
        }
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }
        $slugInput = trim((string) $this->request->getPost('slug'));
        if ($slugInput !== '' && !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slugInput)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors' => ['slug' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.'],
            ]);
        }
        if (in_array($slugInput, [
            'admin', 'api', 'assets', 'auth', 'cafe', 'payment',
            'song-request', 'spotify', 'superadmin', 'user',
        ], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors' => ['slug' => 'Slug tersebut digunakan oleh halaman sistem.'],
            ]);
        }
        $postedAdminIds = $this->request->getPost('admin_ids');
        if (!is_array($postedAdminIds) || !$postedAdminIds) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors' => ['admin_ids' => 'Pilih minimal satu akun pengguna untuk dijadikan admin kafe.'],
            ]);
        }
        $adminIds = [];
        foreach ($postedAdminIds as $postedAdminId) {
            if (!is_scalar($postedAdminId) || !ctype_digit((string) $postedAdminId) || (int) $postedAdminId < 1) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'errors' => ['admin_ids' => 'Pilihan akun admin kafe tidak valid.'],
                ]);
            }
            $adminIds[] = (int) $postedAdminId;
        }
        $adminIds = array_values(array_unique($adminIds));
        if (!$adminIds) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors' => ['admin_ids' => 'Pilihan akun admin kafe tidak valid.'],
            ]);
        }
        $selectedUsers = $this->userModel->whereIn('id', $adminIds)
            ->whereIn('role', ['user', 'admin'])
            ->where('is_active', true)
            ->findAll();
        if (count($selectedUsers) !== count($adminIds)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors' => ['admin_ids' => 'Satu atau lebih akun tidak tersedia untuk dijadikan admin kafe.'],
            ]);
        }
        $db = \Config\Database::connect();
        $alreadyAssigned = $db->table('cafe_admins')
            ->whereIn('user_id', $adminIds)
            ->countAllResults() > 0
            || $db->table('cafes')
                ->whereIn('admin_id', $adminIds)
                ->countAllResults() > 0;
        if ($alreadyAssigned) {
            return $this->response->setStatusCode(409)->setJSON([
                'success' => false,
                'errors' => ['admin_ids' => 'Salah satu akun sudah ditugaskan ke kafe lain. Muat ulang pilihan akun.'],
            ]);
        }
        $adminId = $adminIds[0];
        $logoPath = null;
        if ($hasLogo) {
            $extension = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
            ][$logoFile->getMimeType()] ?? null;
            if (!$extension) {
                return $this->response->setStatusCode(422)->setJSON([
                    'success' => false,
                    'message' => 'Format logo harus JPG, PNG, atau WebP.',
                ]);
            }
            $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'cafe-logos';
            if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true) && !is_dir($uploadPath)) {
                log_message('error', 'Unable to create cafe logo upload directory: ' . $uploadPath);
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Folder penyimpanan logo tidak dapat dibuat.',
                ]);
            }
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            try {
                $logoFile->move($uploadPath, $filename);
            } catch (\Throwable $e) {
                log_message('error', 'Cafe logo upload failed: ' . $e->getMessage());
                return $this->response->setStatusCode(500)->setJSON([
                    'success' => false,
                    'message' => 'Logo kafe gagal diunggah.',
                ]);
            }
            $logoPath = 'uploads/cafe-logos/' . $filename;
        }
        $namaKafe = $this->request->getPost('nama_kafe');
        $slug = $slugInput !== '' ? $slugInput : $this->cafeModel->generateUniqueSlug($namaKafe);
        $status = (string) $this->request->getPost('status');
        $approved = $status === 'approved';
        $isActive = $approved && in_array((string) $this->request->getPost('is_active'), ['1', 'on'], true);
        $verifiedBy = $status !== 'pending' ? (int) session()->get('user_id') : null;
        $verifiedAt = $status !== 'pending' ? date('Y-m-d H:i:s') : null;
        $aggregateEnabled = in_array((string) $this->request->getPost('aggregate_enabled'), ['1', 'on'], true);
        $aggregateClearSameSong = $aggregateEnabled
            && in_array((string) $this->request->getPost('aggregate_clear_same_song'), ['1', 'on'], true);
        $db->transStart();
        try {
            $cafeData = [
                'admin_id'           => $adminId,
                'nama_kafe'          => $namaKafe,
                'logo'               => $logoPath,
                'slug'               => $slug,
                'alamat'             => $this->request->getPost('alamat'),
                'deskripsi'          => $this->request->getPost('deskripsi'),
                'phone_number'       => $this->request->getPost('phone_number'),
                'payment_receiver'   => $this->request->getPost('payment_receiver'),
                'payment_method'     => $this->request->getPost('payment_method'),
                'bank_name'          => $this->request->getPost('payment_method') === 'bank_transfer'
                    ? $this->request->getPost('bank_name')
                    : null,
                'account_number'     => $this->request->getPost('payment_method') === 'bank_transfer'
                    ? $this->request->getPost('account_number')
                    : null,
                'ewallet_number'     => $this->request->getPost('payment_method') === 'e_wallet'
                    ? $this->request->getPost('ewallet_number')
                    : null,
                'status'             => $status,
                'is_active'          => $isActive,
                'verified_by'        => $verifiedBy,
                'verified_at'        => $verifiedAt,
                'rejection_reason'   => $status === 'rejected' ? $this->request->getPost('rejection_reason') : null,
                'aggregate_enabled'  => $aggregateEnabled,
                'aggregate_clear_same_song' => $aggregateClearSameSong,
                'updated_at'         => date('Y-m-d H:i:s'),
            ];
            $cafeId = $this->cafeModel->insert($cafeData);
            if (!$cafeId) {
                $db->transRollback();
                log_message('error', 'Manual cafe creation failed while inserting cafe data: ' . json_encode($this->cafeModel->errors()));
                if ($logoPath) {
                    $savedLogoPath = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logoPath);
                    if (is_file($savedLogoPath) && !unlink($savedLogoPath)) {
                        log_message('error', 'Failed to remove uploaded logo after cafe insert failure: ' . $savedLogoPath);
                    }
                }
                return $this->response->setStatusCode(400)->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan data kafe.',
                ]);
            }
            $adminAssignments = array_map(
                static fn (int $userId): array => ['cafe_id' => $cafeId, 'user_id' => $userId],
                $adminIds
            );
            if (!$db->table('cafe_admins')->insertBatch($adminAssignments)) {
                throw new \RuntimeException('Failed assigning cafe administrators');
            }
            if (!$db->table('users')->whereIn('id', $adminIds)->update([
                'role' => 'admin',
                'is_active' => true,
                'is_verified' => true,
                'updated_at' => date('Y-m-d H:i:s'),
            ])) {
                throw new \RuntimeException('Failed promoting selected users to cafe administrators');
            }
            if ($approved && $cafeId) {
                $balanceCreated = $this->balanceModel->insert([
                    'cafe_id'           => $cafeId,
                    'available_balance' => 0,
                    'held_balance'      => 0,
                    'total_income'      => 0,
                    'total_withdrawn'   => 0,
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
                if (!$balanceCreated) {
                    throw new \RuntimeException('Failed creating initial cafe balance: ' . json_encode($this->balanceModel->errors()));
                }
            }
            $db->transComplete();
            if ($db->transStatus()) {
                if ($approved) {
                    $this->userModel->update($adminId, [
                        'is_active'  => true,
                        'is_verified'=> true,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                return $this->response->setJSON([
                    'success' => true,
                    'message' => match ($status) {
                        'approved' => $isActive ? 'Kafe berhasil dibuat dan diaktifkan!' : 'Kafe berhasil dibuat dengan status disetujui tetapi nonaktif.',
                        'rejected' => 'Kafe berhasil dibuat dengan status ditolak.',
                        default => 'Kafe berhasil dibuat dengan status menunggu persetujuan.',
                    },
                ]);
            }
            throw new \RuntimeException('Database transaction failed while creating cafe');
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Manual Cafe creation error: ' . get_class($e) . ' - ' . $e->getMessage());
        }
        if ($logoPath && is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logoPath))) {
            unlink(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $logoPath));
        }
        return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Gagal membuat kafe']);
    }
    // =========================================================================
    // CAFE DETAIL, EDIT & DELETE
    // =========================================================================
    /**
     * Status withdrawal yang masih berjalan; kafe dengan withdrawal seperti ini
     * tidak boleh dihapus agar dana yang sedang diproses tidak hilang jejaknya.
     */
    private const OPEN_WITHDRAWAL_STATUSES = ['pending', 'approved', 'processing'];

    private static function toBool($value): bool
    {
        return in_array($value, [true, 1, '1', 't', 'true', 'on'], true);
    }

    /**
     * Ambil ID admin kafe (gabungan tabel cafe_admins dan kolom cafes.admin_id).
     */
    private function getCafeAdminIds(int $cafeId, ?int $legacyAdminId = null): array
    {
        $db  = \Config\Database::connect();
        $ids = array_map(
            static fn (array $row): int => (int) $row['user_id'],
            $db->table('cafe_admins')->select('user_id')->where('cafe_id', $cafeId)->get()->getResultArray()
        );
        if ($legacyAdminId) {
            $ids[] = $legacyAdminId;
        }
        return array_values(array_unique($ids));
    }

    /**
     * Turunkan role akun menjadi "user" bila akun tersebut tidak lagi mengelola kafe mana pun.
     */
    private function demoteOrphanAdmins(array $userIds): void
    {
        if (!$userIds) {
            return;
        }
        $db = \Config\Database::connect();
        foreach ($userIds as $userId) {
            $stillAdmin = $db->table('cafe_admins')->where('user_id', $userId)->countAllResults() > 0
                || $db->table('cafes')->where('admin_id', $userId)->countAllResults() > 0;
            if (!$stillAdmin) {
                $db->table('users')
                    ->where('id', $userId)
                    ->where('role', 'admin')
                    ->update(['role' => 'user', 'updated_at' => date('Y-m-d H:i:s')]);
            }
        }
    }

    /**
     * GET /superadmin/cafes/{id} — detail kafe untuk formulir edit.
     */
    public function getCafeDetail(int $cafeId)
    {
        $cafe = $this->cafeModel->find($cafeId);
        if (!$cafe) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Kafe tidak ditemukan.']);
        }
        $adminIds = $this->getCafeAdminIds($cafeId, $cafe['admin_id'] ? (int) $cafe['admin_id'] : null);
        $admins   = $adminIds
            ? $this->userModel->select('id, name, username, email, role')->whereIn('id', $adminIds)->orderBy('name', 'ASC')->findAll()
            : [];
        return $this->response->setJSON([
            'success' => true,
            'data'    => [
                'cafe'   => $cafe,
                'admins' => $admins,
            ],
        ]);
    }

    /**
     * POST /superadmin/cafe-update/{id} — ubah data kafe beserta daftar admin kafe.
     */
    public function updateCafe(int $cafeId)
    {
        $cafe = $this->cafeModel->find($cafeId);
        if (!$cafe) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Kafe tidak ditemukan.']);
        }
        $logoFile = $this->request->getFile('logo');
        $hasLogo  = $logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE;
        $rules = [
            'nama_kafe'        => 'required|string|max_length[100]',
            'slug'             => 'required|string|max_length[120]',
            'alamat'           => 'required|string',
            'deskripsi'        => 'permit_empty|string',
            'phone_number'     => 'permit_empty|string|max_length[20]',
            'payment_receiver' => 'required|string|max_length[100]',
            'payment_method'   => 'required|in_list[bank_transfer,e_wallet]',
            'bank_name'        => 'permit_empty|string|max_length[100]',
            'account_number'   => 'permit_empty|string|max_length[50]',
            'ewallet_number'   => 'permit_empty|string|max_length[20]',
            'status'           => 'required|in_list[pending,approved,rejected]',
            'rejection_reason' => 'permit_empty|string|max_length[2000]',
        ];
        if ($this->request->getPost('status') === 'rejected') {
            $rules['rejection_reason'] = 'required|string|max_length[2000]';
        }
        if ($this->request->getPost('payment_method') === 'bank_transfer') {
            $rules['bank_name']      = 'required|string|max_length[100]';
            $rules['account_number'] = 'required|string|max_length[50]';
        } elseif ($this->request->getPost('payment_method') === 'e_wallet') {
            $rules['ewallet_number'] = 'required|string|max_length[20]';
        }
        if ($hasLogo) {
            $rules['logo'] = 'uploaded[logo]|is_image[logo]|mime_in[logo,image/jpeg,image/png,image/webp]|max_size[logo,2048]';
        }
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }

        $slug = trim((string) $this->request->getPost('slug'));
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['slug' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.']]);
        }
        if (in_array($slug, ['admin', 'api', 'assets', 'auth', 'cafe', 'payment', 'song-request', 'spotify', 'superadmin', 'user'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['slug' => 'Slug tersebut digunakan oleh halaman sistem.']]);
        }
        $db = \Config\Database::connect();
        if ($db->table('cafes')->where('slug', $slug)->where('id !=', $cafeId)->countAllResults() > 0) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['slug' => 'Slug sudah dipakai kafe lain.']]);
        }

        // ----- Validasi daftar admin kafe -----
        $postedAdminIds = $this->request->getPost('admin_ids');
        if (!is_array($postedAdminIds) || !$postedAdminIds) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['admin_ids' => 'Pilih minimal satu akun admin kafe.']]);
        }
        $adminIds = [];
        foreach ($postedAdminIds as $postedAdminId) {
            if (!is_scalar($postedAdminId) || !ctype_digit((string) $postedAdminId) || (int) $postedAdminId < 1) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['admin_ids' => 'Pilihan akun admin kafe tidak valid.']]);
            }
            $adminIds[] = (int) $postedAdminId;
        }
        $adminIds        = array_values(array_unique($adminIds));
        $currentAdminIds = $this->getCafeAdminIds($cafeId, $cafe['admin_id'] ? (int) $cafe['admin_id'] : null);
        $addedIds        = array_values(array_diff($adminIds, $currentAdminIds));
        $removedIds      = array_values(array_diff($currentAdminIds, $adminIds));
        if ($addedIds) {
            $validNew = $this->userModel->whereIn('id', $addedIds)
                ->whereIn('role', ['user', 'admin'])
                ->where('is_active', true)
                ->countAllResults();
            $assignedElsewhere = $db->table('cafe_admins')->whereIn('user_id', $addedIds)->where('cafe_id !=', $cafeId)->countAllResults()
                + $db->table('cafes')->whereIn('admin_id', $addedIds)->where('id !=', $cafeId)->countAllResults();
            if ($validNew !== count($addedIds) || $assignedElsewhere > 0) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['admin_ids' => 'Satu atau lebih akun tidak tersedia atau sudah menjadi admin kafe lain.']]);
            }
        }

        // ----- Logo baru (opsional) -----
        $newLogoPath = null;
        if ($hasLogo) {
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$logoFile->getMimeType()] ?? null;
            if (!$extension) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Format logo harus JPG, PNG, atau WebP.']);
            }
            $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'cafe-logos';
            if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true) && !is_dir($uploadPath)) {
                return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Folder penyimpanan logo tidak dapat dibuat.']);
            }
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            try {
                $logoFile->move($uploadPath, $filename);
            } catch (\Throwable $e) {
                log_message('error', 'Cafe logo upload failed (update): ' . $e->getMessage());
                return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Logo kafe gagal diunggah.']);
            }
            $newLogoPath = 'uploads/cafe-logos/' . $filename;
        }

        $status   = (string) $this->request->getPost('status');
        $approved = $status === 'approved';
        $method   = (string) $this->request->getPost('payment_method');
        $aggregateEnabled = self::toBool($this->request->getPost('aggregate_enabled'));
        $now = date('Y-m-d H:i:s');
        $updateData = [
            'admin_id'         => $adminIds[0],
            'nama_kafe'        => $this->request->getPost('nama_kafe'),
            'slug'             => $slug,
            'alamat'           => $this->request->getPost('alamat'),
            'deskripsi'        => $this->request->getPost('deskripsi'),
            'phone_number'     => $this->request->getPost('phone_number'),
            'payment_receiver' => $this->request->getPost('payment_receiver'),
            'payment_method'   => $method,
            'bank_name'        => $method === 'bank_transfer' ? $this->request->getPost('bank_name') : null,
            'account_number'   => $method === 'bank_transfer' ? $this->request->getPost('account_number') : null,
            'ewallet_number'   => $method === 'e_wallet' ? $this->request->getPost('ewallet_number') : null,
            'status'           => $status,
            'is_active'        => $approved && self::toBool($this->request->getPost('is_active')),
            'rejection_reason' => $status === 'rejected' ? $this->request->getPost('rejection_reason') : null,
            'aggregate_enabled'         => $aggregateEnabled,
            'aggregate_clear_same_song' => $aggregateEnabled && self::toBool($this->request->getPost('aggregate_clear_same_song')),
            'updated_at'       => $now,
        ];
        if ($status !== (string) $cafe['status']) {
            $updateData['verified_by'] = $status === 'pending' ? null : (int) session()->get('user_id');
            $updateData['verified_at'] = $status === 'pending' ? null : $now;
        }
        if ($newLogoPath) {
            $updateData['logo'] = $newLogoPath;
        }

        $db->transBegin();
        try {
            $db->table('cafes')->where('id', $cafeId)->update($updateData);
            if ($removedIds) {
                $db->table('cafe_admins')->where('cafe_id', $cafeId)->whereIn('user_id', $removedIds)->delete();
            }
            foreach ($addedIds as $userId) {
                $db->table('cafe_admins')->insert(['cafe_id' => $cafeId, 'user_id' => $userId]);
            }
            // Pastikan admin utama (cafes.admin_id) juga tercatat di cafe_admins
            if ($db->table('cafe_admins')->where('cafe_id', $cafeId)->where('user_id', $adminIds[0])->countAllResults() === 0) {
                $db->table('cafe_admins')->insert(['cafe_id' => $cafeId, 'user_id' => $adminIds[0]]);
            }
            $db->table('users')->whereIn('id', $adminIds)->update([
                'role' => 'admin', 'is_active' => true, 'is_verified' => true, 'updated_at' => $now,
            ]);
            if ($approved && $db->table('cafe_balances')->where('cafe_id', $cafeId)->countAllResults() === 0) {
                $db->table('cafe_balances')->insert([
                    'cafe_id' => $cafeId, 'available_balance' => 0, 'held_balance' => 0,
                    'total_income' => 0, 'total_withdrawn' => 0, 'updated_at' => $now,
                ]);
            }
            $this->demoteOrphanAdmins($removedIds);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database transaction failed while updating cafe');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Cafe update error #' . $cafeId . ': ' . $e->getMessage());
            if ($newLogoPath && is_file(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $newLogoPath))) {
                @unlink(FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $newLogoPath));
            }
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Gagal memperbarui kafe.']);
        }
        if ($newLogoPath && !empty($cafe['logo']) && str_starts_with((string) $cafe['logo'], 'uploads/cafe-logos/')) {
            $oldLogo = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $cafe['logo']);
            if (is_file($oldLogo)) {
                @unlink($oldLogo);
            }
        }
        return $this->response->setJSON(['success' => true, 'message' => 'Data kafe berhasil diperbarui.']);
    }

    /**
     * POST /superadmin/cafe-delete — hapus kafe beserta seluruh data turunannya,
     * kemudian periksa ulang ke database bahwa data benar-benar sudah tidak ada.
     */
    public function deleteCafe()
    {
        $cafeId       = (int) $this->request->getPost('cafe_id');
        $confirmation = trim((string) $this->request->getPost('confirm_name'));
        $cafe = $cafeId > 0 ? $this->cafeModel->find($cafeId) : null;
        if (!$cafe) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Kafe tidak ditemukan atau sudah dihapus.']);
        }
        if ($confirmation !== trim((string) $cafe['nama_kafe'])) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Nama kafe yang diketik tidak cocok. Penghapusan dibatalkan.']);
        }
        $db = \Config\Database::connect();
        $openWithdrawals = $db->table('withdrawals')
            ->where('cafe_id', $cafeId)
            ->whereIn('status', self::OPEN_WITHDRAWAL_STATUSES)
            ->countAllResults();
        if ($openWithdrawals > 0) {
            return $this->response->setStatusCode(409)->setJSON([
                'success' => false,
                'message' => "Kafe masih memiliki {$openWithdrawals} withdrawal yang sedang berjalan (pending/approved/processing). Selesaikan atau tolak dahulu sebelum menghapus kafe.",
            ]);
        }

        $adminIds   = $this->getCafeAdminIds($cafeId, $cafe['admin_id'] ? (int) $cafe['admin_id'] : null);
        $requestIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $db->table('song_requests')->select('id')->where('cafe_id', $cafeId)->get()->getResultArray()
        );
        // Urutan penghapusan: tabel anak dahulu, baru tabel kafe. Dilakukan eksplisit
        // agar tetap benar walaupun foreign key ON DELETE CASCADE tidak terpasang di server.
        $childDeletes = [];
        if ($requestIds) {
            foreach (['fcm_notification_outbox', 'song_request_fcm_tokens'] as $table) {
                if ($db->tableExists($table)) {
                    $childDeletes[] = [$table, 'song_request_id', $requestIds];
                }
            }
            $childDeletes[] = ['payments', 'request_id', $requestIds];
        }
        foreach (['payments', 'song_requests', 'withdrawals', 'financial_ledger', 'cafe_balances', 'cafe_admins'] as $table) {
            if ($db->tableExists($table)) {
                $childDeletes[] = [$table, 'cafe_id', $cafeId];
            }
        }

        $db->transBegin();
        try {
            foreach ($childDeletes as [$table, $column, $value]) {
                $builder = $db->table($table);
                is_array($value) ? $builder->whereIn($column, $value) : $builder->where($column, $value);
                $builder->delete();
            }
            $db->table('cafes')->where('id', $cafeId)->delete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database transaction failed while deleting cafe');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Cafe delete error #' . $cafeId . ': ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Gagal menghapus kafe: ' . $e->getMessage()]);
        }

        // ----- Double check: pastikan kafe dan data turunannya benar-benar hilang -----
        $remaining = ['cafes' => $db->table('cafes')->where('id', $cafeId)->countAllResults()];
        foreach (['song_requests', 'payments', 'withdrawals', 'cafe_balances', 'cafe_admins'] as $table) {
            if ($db->tableExists($table)) {
                $remaining[$table] = $db->table($table)->where('cafe_id', $cafeId)->countAllResults();
            }
        }
        $leftovers = array_filter($remaining);
        if ($leftovers) {
            log_message('error', 'Cafe delete verification failed #' . $cafeId . ': ' . json_encode($leftovers));
            return $this->response->setStatusCode(500)->setJSON([
                'success'   => false,
                'verified'  => false,
                'message'   => 'Penghapusan tidak tuntas, masih ada data tersisa di: ' . implode(', ', array_keys($leftovers)),
                'remaining' => $remaining,
            ]);
        }

        $this->demoteOrphanAdmins($adminIds);
        if (!empty($cafe['logo']) && str_starts_with((string) $cafe['logo'], 'uploads/cafe-logos/')) {
            $logoFile = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $cafe['logo']);
            if (is_file($logoFile)) {
                @unlink($logoFile);
            }
        }
        log_message('info', 'Cafe #' . $cafeId . ' (' . $cafe['nama_kafe'] . ') deleted by superadmin #' . session()->get('user_id'));
        return $this->response->setJSON([
            'success'   => true,
            'verified'  => true,
            'message'   => 'Kafe "' . $cafe['nama_kafe'] . '" berhasil dihapus dan sudah dipastikan tidak ada lagi di database.',
            'remaining' => $remaining,
        ]);
    }
    public function toggleCafeActive()
    {
        $cafeId        = (int)$this->request->getPost('cafe_id');
        $currentActive = (int)$this->request->getPost('current_active');
        $cafe          = $this->cafeModel->find($cafeId);
        if (!$cafe) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Kafe tidak ditemukan']);
        }
        $newActive = $currentActive ? false : true;
        $updated   = $this->cafeModel->update($cafeId, ['is_active' => $newActive, 'updated_at' => date('Y-m-d H:i:s')]);
        if (!$updated) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gagal update database', 'errors' => $this->cafeModel->errors()]);
        }
        try {
            $email = service('notificationEmail');
            $email->onCafeStatusChanged($cafeId, $newActive);
        } catch (\Throwable $e) {
            log_message('error', 'Email onCafeStatusChanged error (non-critical): ' . $e->getMessage());
        }
        $updatedCafe = $this->cafeModel->find($cafeId);
        return $this->response->setJSON([
            'success'   => true,
            'message'   => $newActive ? 'Kafe diaktifkan' : 'Kafe dinonaktifkan',
            'is_active' => $updatedCafe['is_active'],
        ]);
    }
    // =========================================================================
    // WITHDRAWAL MANAGEMENT — Dua Tahap
    // =========================================================================
    /**
     * GET /superadmin/withdrawals — daftar withdrawal dengan filter status.
     */
    public function getWithdrawals()
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $status = $this->request->getGet('status') ?? '';
        $page   = max(1, (int)($this->request->getGet('page') ?? 1));
        $limit  = 50;
        $offset = ($page - 1) * $limit;
        // Validasi status
        $validStatuses = ['', 'pending', 'approved', 'processing', 'completed', 'rejected', 'failed', 'cancelled', 'paid'];
        if (!in_array($status, $validStatuses, true)) {
            $status = '';
        }
        $withdrawals = $this->withdrawalService->getAllWithdrawals($status ?: null, $limit, $offset);
        // Mask nomor rekening di listing
        $withdrawals = array_map(fn($w) => $this->maskAccountForListing($w), $withdrawals);
        return $this->response->setJSON([
            'success' => true,
            'data'    => $withdrawals,
            'page'    => $page,
            'limit'   => $limit,
            'status'  => $status,
        ]);
    }
    /**
     * GET /superadmin/withdrawals/{id} — detail withdrawal.
     * Nomor rekening tampil lengkap hanya untuk superadmin.
     */
    public function getWithdrawalDetail(int $withdrawalId)
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $withdrawal = $this->withdrawalService->getWithdrawalDetail($withdrawalId);
        if (!$withdrawal) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Withdrawal tidak ditemukan']);
        }
        // Tambahkan info saldo cafe
        $balance = $this->balanceModel->getBalance($withdrawal['cafe_id']);
        $withdrawal['cafe_balance'] = $balance;
        return $this->response->setJSON(['success' => true, 'data' => $withdrawal]);
    }
    /**
     * GET /superadmin/withdrawals/pending — alias untuk backward compatibility.
     */
    public function getPendingWithdrawals()
    {
        $withdrawals = $this->withdrawalService->getPendingWithdrawals();
        $withdrawals = array_map(fn($w) => $this->maskAccountForListing($w), $withdrawals);
        return $this->response->setJSON(['success' => true, 'data' => $withdrawals]);
    }
    /**
     * POST /superadmin/withdrawal/approve — setujui withdrawal (Tahap A).
     * Hanya mengubah status, tidak menyelesaikan transfer.
     */
    public function approveWithdrawal()
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $withdrawalId = (int)($this->request->getPost('withdrawal_id') ?? 0);
        if (!$withdrawalId) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Withdrawal ID required']);
        }
        $result = $this->withdrawalService->approveWithdrawal($withdrawalId, (int)session()->get('user_id'));
        if ($result['success']) {
            return $this->response->setJSON($result);
        }
        return $this->response->setStatusCode(400)->setJSON($result);
    }
    /**
     * POST /superadmin/withdrawal/reject — tolak withdrawal.
     */
    public function rejectWithdrawal()
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $rules = [
            'withdrawal_id' => 'required|integer',
            'reason'        => 'required|string|min_length[10]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }
        $result = $this->withdrawalService->rejectWithdrawal(
            (int)$this->request->getPost('withdrawal_id'),
            (int)session()->get('user_id'),
            $this->request->getPost('reason')
        );
        if ($result['success']) {
            return $this->response->setJSON($result);
        }
        return $this->response->setStatusCode(400)->setJSON($result);
    }
    /**
     * POST /superadmin/withdrawal/process — tandai sedang diproses (Tahap B - mulai).
     */
    public function markWithdrawalProcessing()
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $withdrawalId = (int)($this->request->getPost('withdrawal_id') ?? 0);
        if (!$withdrawalId) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => 'Withdrawal ID required']);
        }
        $notes  = $this->request->getPost('notes') ?? null;
        $result = $this->withdrawalService->markAsProcessing(
            $withdrawalId,
            (int)session()->get('user_id'),
            $notes
        );
        if ($result['success']) {
            return $this->response->setJSON($result);
        }
        return $this->response->setStatusCode(400)->setJSON($result);
    }
    /**
     * POST /superadmin/withdrawal/complete — catat transfer selesai (Tahap B - selesai).
     */
    public function completeWithdrawal()
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $rules = [
            'withdrawal_id'      => 'required|integer',
            'transfer_reference' => 'required|string|min_length[3]|max_length[100]',
            'notes'              => 'permit_empty|string|max_length[500]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }
        // Handle upload bukti transfer jika ada
        $transferProof = null;
        $proofFile     = $this->request->getFile('transfer_proof');
        if ($proofFile && $proofFile->isValid() && !$proofFile->hasMoved()) {
            $newName = $proofFile->getRandomName();
            $proofFile->move(WRITEPATH . 'uploads/transfer_proofs', $newName);
            $transferProof = 'uploads/transfer_proofs/' . $newName;
        }
        $result = $this->withdrawalService->completeWithdrawal(
            (int)$this->request->getPost('withdrawal_id'),
            (int)session()->get('user_id'),
            $this->request->getPost('transfer_reference'),
            $transferProof,
            $this->request->getPost('notes') ?? null
        );
        if ($result['success']) {
            return $this->response->setJSON($result);
        }
        return $this->response->setStatusCode(400)->setJSON($result);
    }
    /**
     * POST /superadmin/withdrawal/fail — catat transfer gagal.
     */
    public function failWithdrawal()
    {
        if (!$this->requireSuperadmin()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }
        $rules = [
            'withdrawal_id'  => 'required|integer',
            'failure_reason' => 'required|string|min_length[5]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }
        $result = $this->withdrawalService->failWithdrawal(
            (int)$this->request->getPost('withdrawal_id'),
            (int)session()->get('user_id'),
            $this->request->getPost('failure_reason')
        );
        if ($result['success']) {
            return $this->response->setJSON($result);
        }
        return $this->response->setStatusCode(400)->setJSON($result);
    }
    /**
     * @deprecated Gunakan completeWithdrawal() sesuai alur baru.
     */
    public function markWithdrawalPaid()
    {
        log_message('warning', 'SuperadminController::markWithdrawalPaid() deprecated. Use completeWithdrawal().');
        return $this->completeWithdrawal();
    }
    // =========================================================================
    // TRANSACTIONS
    // =========================================================================
    public function getAllTransactions()
    {
        $page   = $this->request->getGet('page') ?? 1;
        $limit  = 50;
        $offset = ($page - 1) * $limit;
        $db = \Config\Database::connect();
        $payments = $db->table('payments')
            ->select('payments.*, cafes.nama_kafe, song_requests.nominal')
            ->join('cafes', 'payments.cafe_id = cafes.id', 'left')
            ->join('song_requests', 'payments.request_id = song_requests.id', 'left')
            ->orderBy('payments.created_at', 'DESC')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
        return $this->response->setJSON(['success' => true, 'data' => $payments, 'page' => $page]);
    }
    // =========================================================================
    // HELPER
    // =========================================================================
    /**
     * Masking nomor rekening untuk tampilan listing.
     * Nomor rekening lengkap hanya tersedia di endpoint detail.
     */
    private function maskAccountForListing(array $withdrawal): array
    {
        if (!empty($withdrawal['account_number']) && strlen($withdrawal['account_number']) > 4) {
            $len = strlen($withdrawal['account_number']);
            $withdrawal['account_number'] = str_repeat('*', $len - 4) . substr($withdrawal['account_number'], -4);
        }
        return $withdrawal;
    }
}
