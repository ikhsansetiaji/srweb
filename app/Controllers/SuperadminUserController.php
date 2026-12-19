<?php
namespace App\Controllers;

use App\Helpers\SecurityHelper;

/**
 * Kelola User & Kelola Superadmin.
 *
 * Seluruh endpoint di controller ini hanya boleh diakses oleh Grant Superadmin
 * (superadmin dengan id = 1). Superadmin lain hanya memiliki akses ke dashboard,
 * kelola kafe, withdrawal, dan transaksi.
 */
class SuperadminUserController extends BaseController
{
    public const GRANT_SUPERADMIN_ID = 1;

    private function isGrantSuperadmin(): bool
    {
        return session()->get('user_role') === 'superadmin'
            && (int) session()->get('user_id') === self::GRANT_SUPERADMIN_ID;
    }

    private function forbidden()
    {
        return $this->response->setStatusCode(403)->setJSON([
            'success' => false,
            'message' => 'Akses ditolak. Fitur ini hanya untuk Grant Superadmin (ID 1).',
        ]);
    }

    private function db()
    {
        return \Config\Database::connect();
    }

    // =========================================================================
    // KELOLA USER (role user & admin kafe)
    // =========================================================================

    /**
     * GET /superadmin/users?q=&role=&page= — daftar user (tanpa superadmin) dan totalnya.
     */
    public function index()
    {
        if (!$this->isGrantSuperadmin()) {
            return $this->forbidden();
        }
        $db     = $this->db();
        $q      = trim((string) $this->request->getGet('q'));
        $role   = (string) $this->request->getGet('role');
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));
        $limit  = 50;

        $builder = $db->table('users u')
            ->select('u.id, u.name, u.username, u.email, u.phone, u.role, u.is_verified, u.is_active, u.last_login, u.created_at')
            ->select("(SELECT STRING_AGG(c.nama_kafe, ', ') FROM cafes c WHERE c.id IN (SELECT ca.cafe_id FROM cafe_admins ca WHERE ca.user_id = u.id) OR c.admin_id = u.id) AS cafe_names", false)
            ->whereIn('u.role', ['user', 'admin']);
        if (in_array($role, ['user', 'admin'], true)) {
            $builder->where('u.role', $role);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('u.name', $q, 'both', null, true)
                ->orLike('u.email', $q, 'both', null, true)
                ->orLike('u.phone', $q, 'both', null, true)
                ->groupEnd();
        }
        $filteredTotal = (clone $builder)->countAllResults(false);
        $users = $builder->orderBy('u.created_at', 'DESC')
            ->limit($limit, ($page - 1) * $limit)
            ->get()
            ->getResultArray();

        $totals = [
            'all'   => $db->table('users')->whereIn('role', ['user', 'admin'])->countAllResults(),
            'user'  => $db->table('users')->where('role', 'user')->countAllResults(),
            'admin' => $db->table('users')->where('role', 'admin')->countAllResults(),
        ];

        return $this->response->setJSON([
            'success'        => true,
            'data'           => $users,
            'totals'         => $totals,
            'filtered_total' => $filteredTotal,
            'page'           => $page,
            'limit'          => $limit,
        ]);
    }

    /**
     * POST /superadmin/user-delete — hapus user (bukan superadmin) lalu verifikasi penghapusan.
     */
    public function delete()
    {
        if (!$this->isGrantSuperadmin()) {
            return $this->forbidden();
        }
        $db     = $this->db();
        $userId = (int) $this->request->getPost('user_id');
        $user   = $userId > 0 ? $db->table('users')->where('id', $userId)->get()->getRowArray() : null;
        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'User tidak ditemukan atau sudah dihapus.']);
        }
        if ($user['role'] === 'superadmin') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Akun superadmin dihapus melalui menu Kelola Superadmin.']);
        }

        // Kolom cafes.admin_id memakai ON DELETE CASCADE; jika user ini admin utama sebuah kafe,
        // menghapusnya akan ikut menghapus kafe. Karena itu admin utama dialihkan ke admin lain
        // kafe tersebut, atau penghapusan ditolak bila tidak ada admin pengganti.
        $primaryCafes = $db->table('cafes')->select('id, nama_kafe')->where('admin_id', $userId)->get()->getResultArray();
        $reassign = [];
        foreach ($primaryCafes as $cafe) {
            $replacement = $db->table('cafe_admins')
                ->select('user_id')
                ->where('cafe_id', $cafe['id'])
                ->where('user_id !=', $userId)
                ->orderBy('created_at', 'ASC')
                ->get(1)
                ->getRowArray();
            if (!$replacement) {
                return $this->response->setStatusCode(409)->setJSON([
                    'success' => false,
                    'message' => 'User ini satu-satunya admin kafe "' . $cafe['nama_kafe'] . '". Tambahkan admin lain melalui Edit Kafe atau hapus kafe tersebut terlebih dahulu.',
                ]);
            }
            $reassign[(int) $cafe['id']] = (int) $replacement['user_id'];
        }

        $db->transBegin();
        try {
            foreach ($reassign as $cafeId => $newAdminId) {
                $db->table('cafes')->where('id', $cafeId)->update(['admin_id' => $newAdminId, 'updated_at' => date('Y-m-d H:i:s')]);
            }
            $db->table('cafe_admins')->where('user_id', $userId)->delete();
            $db->table('users')->where('id', $userId)->delete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database transaction failed while deleting user');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'User delete error #' . $userId . ': ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Gagal menghapus user: ' . $e->getMessage()]);
        }

        $stillExists = $db->table('users')->where('id', $userId)->countAllResults() > 0;
        if ($stillExists) {
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'verified' => false, 'message' => 'User masih ada di database setelah proses hapus.']);
        }
        log_message('info', 'User #' . $userId . ' (' . $user['email'] . ') deleted by superadmin #' . session()->get('user_id'));
        return $this->response->setJSON([
            'success'  => true,
            'verified' => true,
            'message'  => 'User "' . $user['name'] . '" berhasil dihapus dan sudah dipastikan tidak ada lagi di database.',
        ]);
    }

    // =========================================================================
    // KELOLA SUPERADMIN (hanya Grant Superadmin ID 1)
    // =========================================================================

    /**
     * GET /superadmin/superadmins — daftar akun superadmin.
     */
    public function superadmins()
    {
        if (!$this->isGrantSuperadmin()) {
            return $this->forbidden();
        }
        $rows = $this->db()->table('users')
            ->select('id, name, username, email, phone, role, is_verified, is_active, last_login, created_at, updated_at')
            ->where('role', 'superadmin')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        return $this->response->setJSON(['success' => true, 'data' => $rows, 'grant_id' => self::GRANT_SUPERADMIN_ID]);
    }

    /**
     * Ubah nilai input datetime-local (Y-m-d\TH:i) menjadi format timestamp database.
     */
    private static function normalizeDateTime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime(str_replace('T', ' ', $value));
        return $ts === false ? false : date('Y-m-d H:i:s', $ts);
    }

    /**
     * POST /superadmin/superadmin-create — tambah superadmin baru.
     * Field: id, name, username, email, password, role, is_verified, is_active,
     *        last_login, created_at, updated_at, phone.
     */
    public function createSuperadmin()
    {
        if (!$this->isGrantSuperadmin()) {
            return $this->forbidden();
        }
        $rules = [
            'id'          => 'permit_empty|is_natural_no_zero',
            'name'        => 'required|string|max_length[100]',
            'username'    => 'permit_empty|string|max_length[30]',
            'email'       => 'required|valid_email|max_length[100]',
            'password'    => 'required|min_length[8]',
            'role'        => 'required|in_list[superadmin]',
            'is_verified' => 'permit_empty|in_list[0,1]',
            'is_active'   => 'permit_empty|in_list[0,1]',
            'last_login'  => 'permit_empty|string',
            'created_at'  => 'permit_empty|string',
            'updated_at'  => 'permit_empty|string',
            'phone'       => 'permit_empty|string|max_length[20]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }
        $post = $this->request->getPost();
        $password = (string) $post['password'];
        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/\d/', $password)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['password' => 'Password harus mengandung huruf besar, huruf kecil, dan angka.']]);
        }

        $db = $this->db();
        $explicitId = trim((string) ($post['id'] ?? '')) !== '' ? (int) $post['id'] : null;
        if ($explicitId !== null && $db->table('users')->where('id', $explicitId)->countAllResults() > 0) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['id' => 'ID ' . $explicitId . ' sudah dipakai akun lain.']]);
        }
        $email = strtolower(trim((string) $post['email']));
        if ((int) ($db->query('SELECT COUNT(*) AS n FROM users WHERE LOWER(email) = ?', [$email])->getRow()->n ?? 0) > 0) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['email' => 'Email sudah terdaftar.']]);
        }
        $username = \App\Models\UserModel::normalizeUsername($post['username'] ?? '');
        if ($username !== '' && !\App\Models\UserModel::isValidUsername($username)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['username' => 'Username 3-30 karakter, hanya huruf kecil, angka, titik, atau garis bawah.']]);
        }
        if ($username !== '' && (new \App\Models\UserModel())->isUsernameTaken($username)) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => ['username' => 'Username sudah dipakai.']]);
        }

        $dates = [];
        foreach (['last_login', 'created_at', 'updated_at'] as $field) {
            $dates[$field] = self::normalizeDateTime($post[$field] ?? null);
            if ($dates[$field] === false) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'errors' => [$field => 'Format tanggal ' . $field . ' tidak valid.']]);
            }
        }
        $now = date('Y-m-d H:i:s');

        $data = [
            'name'        => trim((string) $post['name']),
            'username'    => $username !== '' ? $username : null,
            'email'       => $email,
            'password'    => SecurityHelper::hashPassword($password),
            'role'        => 'superadmin',
            'is_verified' => ($post['is_verified'] ?? '1') === '1',
            'is_active'   => ($post['is_active'] ?? '1') === '1',
            'last_login'  => $dates['last_login'],
            'created_at'  => $dates['created_at'] ?? $now,
            'updated_at'  => $dates['updated_at'] ?? $now,
            'phone'       => trim((string) ($post['phone'] ?? '')) ?: null,
        ];
        if ($explicitId !== null) {
            $data['id'] = $explicitId;
        }

        try {
            $db->table('users')->insert($data);
            $newId = $explicitId ?? (int) $db->insertID();
            if ($explicitId !== null && $db->DBDriver === 'Postgre') {
                // Sinkronkan sequence agar id otomatis berikutnya tidak bentrok dengan id manual
                $db->query("SELECT setval(pg_get_serial_sequence('users', 'id'), GREATEST((SELECT MAX(id) FROM users), 1))");
            }
        } catch (\Throwable $e) {
            log_message('error', 'Create superadmin error: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Gagal menambah superadmin: ' . $e->getMessage()]);
        }

        $created = $db->table('users')->select('id, role')->where('id', $newId)->get()->getRowArray();
        if (!$created || $created['role'] !== 'superadmin') {
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Superadmin gagal diverifikasi setelah disimpan.']);
        }
        log_message('info', 'Superadmin #' . $newId . ' (' . $email . ') created by grant superadmin #' . session()->get('user_id'));
        return $this->response->setJSON(['success' => true, 'message' => 'Superadmin "' . $data['name'] . '" (ID ' . $newId . ') berhasil ditambahkan.', 'id' => $newId]);
    }

    /**
     * POST /superadmin/superadmin-delete — hapus superadmin selain ID 1.
     */
    public function deleteSuperadmin()
    {
        if (!$this->isGrantSuperadmin()) {
            return $this->forbidden();
        }
        $db     = $this->db();
        $userId = (int) $this->request->getPost('user_id');
        if ($userId === self::GRANT_SUPERADMIN_ID) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Grant Superadmin (ID 1) tidak dapat dihapus.']);
        }
        $user = $userId > 0 ? $db->table('users')->where('id', $userId)->get()->getRowArray() : null;
        if (!$user || $user['role'] !== 'superadmin') {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Superadmin tidak ditemukan atau sudah dihapus.']);
        }

        $db->transBegin();
        try {
            // Tabel perangkat & OTP superadmin tidak memiliki foreign key, jadi dibersihkan manual.
            foreach (['superadmin_device_tokens', 'superadmin_otp_codes'] as $table) {
                if ($db->tableExists($table)) {
                    $db->table($table)->where('user_id', $userId)->delete();
                }
            }
            $db->table('users')->where('id', $userId)->delete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Database transaction failed while deleting superadmin');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Delete superadmin error #' . $userId . ': ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'message' => 'Gagal menghapus superadmin: ' . $e->getMessage()]);
        }

        if ($db->table('users')->where('id', $userId)->countAllResults() > 0) {
            return $this->response->setStatusCode(500)->setJSON(['success' => false, 'verified' => false, 'message' => 'Superadmin masih ada di database setelah proses hapus.']);
        }
        log_message('info', 'Superadmin #' . $userId . ' deleted by grant superadmin #' . session()->get('user_id'));
        return $this->response->setJSON([
            'success'  => true,
            'verified' => true,
            'message'  => 'Superadmin "' . $user['name'] . '" berhasil dihapus dan sudah dipastikan tidak ada lagi di database.',
        ]);
    }
}
