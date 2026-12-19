<?php
namespace App\Models;
use CodeIgniter\Model;
use App\Helpers\SecurityHelper;
class UserModel extends Model
{
    protected $table = 'users';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $allowedFields = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'phone',
        'phone_wa',
        'wa_notif_enabled',
        'is_verified',
        'is_active',
        'last_login',
        'created_at',
        'updated_at'
    ];
    protected $useTimestamps = false;
    protected $validationRules = [
        'name'             => 'required|string|max_length[100]',
        'email'            => 'required|valid_email|is_unique[users.email,id,{id}]',
        'username'         => 'permit_empty|string|max_length[50]|is_unique[users.username,id,{id}]',
        'password'         => 'required|string|min_length[8]',
        'role'             => 'required|in_list[user,admin,superadmin]',
        'phone'            => 'permit_empty|string|max_length[20]',
        'phone_wa'         => 'permit_empty|string|max_length[20]',
        'wa_notif_enabled' => 'permit_empty',
    ];
    protected $validationMessages = [];
    protected $skipValidation = false;
    protected $cleanValidationRules = true;
    /**
     * Register new user dengan security
     *
     * @param array $data
     * @return array|false
     */
    public function register(array $data)
    {
        $data['password'] = SecurityHelper::hashPassword($data['password']);
        $data['role'] = 'user';
        $data['is_active'] = true;
        $data['is_verified'] = true;
        $data['created_at'] = date('Y-m-d H:i:s');
        if ($this->insert($data)) {
            return ['success' => true, 'id' => $this->insertID];
        }
        return false;
    }
    /**
     * Pola username: 3-30 karakter, huruf kecil, angka, titik, atau garis bawah.
     * Tidak boleh diawali/diakhiri titik dan tidak boleh mengandung dua titik berurutan.
     */
    public const USERNAME_PATTERN = '/\A(?!\.)(?!.*\.\.)[a-z0-9._]{3,30}(?<!\.)\z/';

    /**
     * Normalisasi username (trim + huruf kecil) agar keunikan tidak bergantung pada kapitalisasi.
     */
    public static function normalizeUsername(?string $username): string
    {
        return strtolower(trim((string) $username));
    }

    /**
     * Validasi format username yang sudah dinormalisasi.
     */
    public static function isValidUsername(string $username): bool
    {
        return (bool) preg_match(self::USERNAME_PATTERN, $username);
    }

    /**
     * Cek apakah username sudah dipakai akun lain (tidak peka huruf besar/kecil).
     */
    public function isUsernameTaken(string $username, ?int $exceptUserId = null): bool
    {
        $builder = $this->db->table($this->table)
            ->where('LOWER(username)', self::normalizeUsername($username));
        if ($exceptUserId !== null) {
            $builder->where('id !=', $exceptUserId);
        }
        return $builder->countAllResults() > 0;
    }

    /**
     * Cari user berdasarkan email atau username.
     * Identifier yang mengandung "@" diperlakukan sebagai email, selain itu sebagai username.
     */
    public function findByLogin(string $identifier): ?array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            return null;
        }
        if (str_contains($identifier, '@')) {
            return $this->where('LOWER(email)', strtolower($identifier))->first();
        }
        return $this->where('LOWER(username)', self::normalizeUsername($identifier))->first();
    }

    /**
     * Verifikasi password berdasarkan email atau username.
     *
     * @param string $identifier Email atau username
     * @param string $password
     * @return array|null
     */
    public function verifyPassword(string $identifier, string $password): ?array
    {
        $user = $this->findByLogin($identifier);
        if (!$user) {
            return null;
        }
        if (!SecurityHelper::verifyPassword($password, $user['password'])) {
            return null;
        }
        return $user;
    }
    /**
     * Get user by email safely
     *
     * @param string $email
     * @return array|null
     */
    public function getByEmail(string $email): ?array
    {
        return $this->where('email', $email)->first();
    }
    /**
     * Update last login timestamp
     *
     * @param int $userId
     * @return bool
     */
    public function updateLastLogin(int $userId): bool
    {
        return $this->update($userId, [
            'last_login' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
    /**
     * Check if user has specific role
     *
     * @param int $userId
     * @param string $role
     * @return bool
     */
    public function hasRole(int $userId, string $role): bool
    {
        $user = $this->find($userId);
        return $user && $user['role'] === $role;
    }
    /**
     * Deactivate user (soft delete alternative)
     *
     * @param int $userId
     * @return bool
     */
    public function deactivate(int $userId): bool
    {
        return $this->update($userId, [
            'is_active' => false,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}