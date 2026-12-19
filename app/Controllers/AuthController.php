<?php
namespace App\Controllers;
use App\Helpers\SecurityHelper;
use App\Services\AuthService;
use App\Services\NotificationEmailService;
use App\Models\UserModel;
use Config\Database;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
class AuthController extends BaseController
{
    protected $authService;
    protected $validation;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->authService = new AuthService();
        $this->validation  = service('validation');
    }
    /**
     * Show login page
     * Generate tabToken baru jika belum ada di query string
     */
    public function loginPage()
    {
        // tabToken digenerate di sisi client (JS), halaman login hanya render saja
        return view('auth/login');
    }
    public function forgotPasswordPage()
    {
        return view('auth/forgot_password');
    }
    public function sendPasswordResetLink()
    {
        $email = trim((string) $this->request->getPost('email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('reset_notice', 'Masukkan alamat email yang valid.');
        }

        if (! $this->allowPasswordResetRequest($email)) {
            return redirect()->back()->with(
                'reset_notice',
                'Jika email tersebut terdaftar, instruksi reset kata sandi akan dikirim. Silakan coba kembali nanti.'
            );
        }

        $userModel = new UserModel();
        $user = $userModel->getByEmail($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $now = date('Y-m-d H:i:s');
            $db = Database::connect();
            $db->transBegin();

            $db->table('password_reset_tokens')
                ->where('user_id', (int) $user['id'])
                ->where('used_at', null)
                ->update(['used_at' => $now]);
            $inserted = $db->table('password_reset_tokens')->insert([
                'user_id' => (int) $user['id'],
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 1800),
                'created_at' => $now,
            ]);

            if (! $inserted || ! $db->transStatus()) {
                $db->transRollback();
                log_message('error', 'Password reset token could not be stored for user ID ' . (int) $user['id']);
                return redirect()->back()->with(
                    'reset_notice',
                    'Permintaan belum dapat diproses. Silakan coba kembali nanti.'
                );
            }
            $db->transCommit();

            $resetUrl = site_url('auth/reset-password') . '?token=' . rawurlencode($token);
            $emailResult = (new NotificationEmailService())->sendPasswordResetLink($user, $resetUrl);
            if (! $emailResult['success']) {
                $db->table('password_reset_tokens')
                    ->where('token_hash', hash('sha256', $token))
                    ->where('used_at', null)
                    ->update(['used_at' => date('Y-m-d H:i:s')]);
                log_message('error', 'Password reset email delivery failed for user ID ' . (int) $user['id']);
            }
        }

        return redirect()->back()->with(
            'reset_notice',
            'Jika email tersebut terdaftar, instruksi reset kata sandi akan dikirim.'
        );
    }
    public function resetPasswordPage()
    {
        $this->response->setHeader('Referrer-Policy', 'no-referrer');
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
        return view('auth/reset_password', [
            'token' => (string) $this->request->getGet('token'),
            'errors' => [],
        ]);
    }
    public function resetPassword()
    {
        $token = trim((string) $this->request->getPost('token'));
        $password = (string) $this->request->getPost('password');
        $passwordConfirm = (string) $this->request->getPost('password_confirm');
        $errors = [];

        if (! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            $errors['token'] = 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.';
        }
        if (! SecurityHelper::isStrongPassword($password)) {
            $errors['password'] = 'Kata sandi minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, serta angka.';
        }
        if ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Konfirmasi kata sandi tidak cocok.';
        }
        if ($errors) {
            return view('auth/reset_password', ['token' => $token, 'errors' => $errors]);
        }

        $db = Database::connect();
        $now = date('Y-m-d H:i:s');
        $tokenHash = hash('sha256', $token);
        $reset = $db->table('password_reset_tokens')
            ->where('token_hash', $tokenHash)
            ->where('used_at', null)
            ->where('expires_at >', $now)
            ->get()
            ->getRowArray();

        if (! $reset) {
            return view('auth/reset_password', [
                'token' => '',
                'errors' => ['token' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $userModel = new UserModel();
        $user = $userModel->find((int) $reset['user_id']);
        if (! $user) {
            return view('auth/reset_password', [
                'token' => '',
                'errors' => ['token' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $db->transBegin();
        $claimed = $db->table('password_reset_tokens')
            ->where('id', (int) $reset['id'])
            ->where('used_at', null)
            ->where('expires_at >', $now)
            ->update(['used_at' => $now]);
        if (! $claimed || $db->affectedRows() !== 1) {
            $db->transRollback();
            return view('auth/reset_password', [
                'token' => '',
                'errors' => ['token' => 'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $updated = $userModel->update((int) $user['id'], [
            'password' => SecurityHelper::hashPassword($password),
            'updated_at' => $now,
        ]);
        if (! $updated || ! $db->transStatus()) {
            $db->transRollback();
            log_message('error', 'Password reset could not update user ID ' . (int) $user['id']);
            return view('auth/reset_password', [
                'token' => $token,
                'errors' => ['general' => 'Kata sandi belum dapat diperbarui. Silakan coba kembali.'],
            ]);
        }

        $db->table('password_reset_tokens')
            ->where('user_id', (int) $user['id'])
            ->where('used_at', null)
            ->update(['used_at' => $now]);
        if (! $db->transStatus()) {
            $db->transRollback();
            log_message('error', 'Password reset tokens could not be invalidated for user ID ' . (int) $user['id']);
            return view('auth/reset_password', [
                'token' => $token,
                'errors' => ['general' => 'Kata sandi belum dapat diperbarui. Silakan coba kembali.'],
            ]);
        }
        $db->transCommit();

        $emailResult = (new NotificationEmailService())->sendPasswordChangedNotification($user);
        $notice = $emailResult['success']
            ? 'Kata sandi berhasil diubah. Pemberitahuan telah dikirim ke email Anda.'
            : 'Kata sandi berhasil diubah, tetapi email pemberitahuan gagal dikirim. Silakan hubungi dukungan.';
        if (! $emailResult['success']) {
            log_message('error', 'Password changed notification failed for user ID ' . (int) $user['id']);
        }
        return redirect()->to('/auth/login')->with('reset_notice', $notice);
    }
    private function allowPasswordResetRequest(string $email): bool
    {
        $ip = (string) $this->request->getIPAddress();
        $key = 'password_reset_limit_' . hash('sha256', strtolower($email) . '|' . $ip);
        $cache = cache();
        $attempts = (int) ($cache->get($key) ?? 0);
        if ($attempts >= 3) {
            return false;
        }
        $cache->save($key, $attempts + 1, 900);
        return true;
    }
    /**
     * Handle login request
     */
    public function login()
    {
        // Terima "login" (username atau email); "email" tetap diterima untuk kompatibilitas lama
        try {
            $json = $this->request->getJSON(true);
        } catch (\Throwable $e) {
            $json = null;
        }
        $json = is_array($json) ? $json : [];
        $identifier = '';
        foreach (['login', 'username', 'email'] as $field) {
            $value = trim((string) ($this->request->getPost($field) ?? $json[$field] ?? ''));
            if ($value !== '') {
                $identifier = $value;
                break;
            }
        }
        $password   = (string) ($this->request->getPost('password') ?? $json['password'] ?? '');
        $errors = [];
        if ($identifier === '') {
            $errors['login'] = 'Username atau email wajib diisi';
        } elseif (strlen($identifier) > 100) {
            $errors['login'] = 'Username atau email terlalu panjang';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi';
        }
        if ($errors) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors'  => $errors,
            ]);
        }
        $result = $this->authService->login($identifier, $password);
        if ($result['success']) {
            // Regenerate session ID untuk mencegah session fixation attacks
            session()->regenerate(true);
            // Simpan data user ke standard session
            session()->set([
                'user_id'    => $result['user']['id'],
                'user_name'  => $result['user']['name'],
                'user_username' => $result['user']['username'] ?? null,
                'user_email' => $result['user']['email'],
                'user_role'  => $result['user']['role'],
                'logged_in'  => true,
            ]);
            return $this->response->setJSON([
                'success'  => true,
                'message'  => 'Login berhasil',
                'redirect' => $this->redirectByRole($result['user']['role'])
            ]);
        }
        return $this->response->setStatusCode(401)->setJSON([
            'success' => false,
            'message' => $result['message']
        ]);
    }
    /**
     * Show register page
     */
    public function registerPage()
    {
        return view('auth/register');
    }
    /**
     * Handle register request
     */
    public function register()
    {
        $rules = [
            'name'             => 'required|string|max_length[100]',
            'username'         => 'required|string|min_length[3]|max_length[30]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'password'         => 'required|min_length[8]',
            'password_confirm' => 'required|matches[password]',
            'phone'            => 'required|string|min_length[9]|max_length[20]',
            'phone_wa'         => 'permit_empty|string|max_length[20]',
            'is_wa_same'       => 'permit_empty',
            'wa_notif_enabled' => 'permit_empty',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors'  => $this->validator->getErrors()
            ]);
        }
        $name           = $this->request->getPost('name');
        $username       = $this->request->getPost('username');
        $email          = $this->request->getPost('email');
        $password       = $this->request->getPost('password');
        $phone          = $this->request->getPost('phone');
        $phoneWa        = $this->request->getPost('phone_wa');
        $isWaSame       = $this->request->getPost('is_wa_same');
        $waNotifEnabled = $this->request->getPost('wa_notif_enabled');
        if (!$name || !$email || !$password) {
            $json           = $this->request->getJSON(true);
            $name           = $json['name']             ?? $name;
            $username       = $json['username']         ?? $username;
            $email          = $json['email']            ?? $email;
            $password       = $json['password']         ?? $password;
            $phone          = $json['phone']            ?? $phone;
            $phoneWa        = $json['phone_wa']         ?? $phoneWa;
            $isWaSame       = $json['is_wa_same']       ?? $isWaSame;
            $waNotifEnabled = $json['wa_notif_enabled'] ?? $waNotifEnabled;
        }
        // Tentukan nomor WhatsApp berdasarkan konfirmasi pengguna
        $isSame = filter_var($isWaSame ?? true, FILTER_VALIDATE_BOOLEAN);
        $finalPhoneWa = ($isSame || empty($phoneWa)) ? $phone : $phoneWa;
        $fonnteService = new \App\Services\FonnteService();
        $normalizedPhoneWa = $fonnteService->normalizePhone($finalPhoneWa) ?: $finalPhoneWa;
        $registerData = [
            'name'             => $name,
            'username'         => $username,
            'email'            => $email,
            'password'         => $password,
            'role'             => 'user',
            'phone'            => $phone,
            'phone_wa'         => $normalizedPhoneWa,
            'wa_notif_enabled' => \App\Services\WhatsAppNotificationService::parseBoolean($waNotifEnabled ?? true),
        ];
        $result = $this->authService->register($registerData);
        if ($result['success']) {
            return $this->response->setJSON([
                'success'  => true,
                'message'  => $result['message'],
                'redirect' => '/auth/login'
            ]);
        }
        return $this->response->setStatusCode(isset($result['errors']) ? 422 : 400)->setJSON([
            'success' => false,
            'message' => $result['message'],
            'errors'  => $result['errors'] ?? null,
        ]);
    }
    /**
     * Cek ketersediaan username (dipakai form pendaftaran web dan aplikasi)
     * GET /auth/username-available?username=...
     */
    public function usernameAvailable()
    {
        $username = \App\Models\UserModel::normalizeUsername($this->request->getGet('username'));
        if (!\App\Models\UserModel::isValidUsername($username)) {
            return $this->response->setJSON([
                'success'   => true,
                'available' => false,
                'message'   => 'Username 3-30 karakter, hanya huruf kecil, angka, titik, atau garis bawah',
            ]);
        }
        $taken = (new UserModel())->isUsernameTaken($username);
        return $this->response->setJSON([
            'success'   => true,
            'available' => !$taken,
            'username'  => $username,
            'message'   => $taken ? 'Username sudah dipakai' : 'Username tersedia',
        ]);
    }
    /**
     * Handle logout
     */
    public function logout()
    {
        session()->destroy();
        return redirect()->to('/auth/login')->with('info', 'Anda telah berhasil logout.');
    }
    /**
     * Show user dashboard screen (redirects to UserController)
     */
    public function userDashboard()
    {
        return redirect()->to('/user/dashboard');
    }
    /**
     * Redirect by user role
     */
    private function redirectByRole(string $role): string
    {
        return match ($role) {
            'admin'      => '/admin/dashboard',
            'superadmin' => '/superadmin/dashboard',
            default      => '/user/dashboard',
        };
    }
}