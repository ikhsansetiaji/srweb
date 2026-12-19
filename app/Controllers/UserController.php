<?php
namespace App\Controllers;
use App\Models\SongRequestModel;
use App\Models\CafeModel;
use App\Models\UserModel;
use App\Models\PaymentModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
class UserController extends BaseController
{
    protected $requestModel;
    protected $cafeModel;
    protected $userModel;
    protected $paymentModel;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->requestModel = new SongRequestModel();
        $this->cafeModel = new CafeModel();
        $this->userModel = new UserModel();
        $this->paymentModel = new PaymentModel();
    }
    /**
     * User dashboard — daftar cafe + riwayat terbaru
     */
    public function dashboard()
    {
        $userId = session()->get('user_id');
        $cafes = $this->cafeModel->getActiveCafes();
        // Get 5 recent requests
        $recentRequests = $this->requestModel
            ->select('song_requests.*, songs.title, songs.artist, songs.thumbnail, cafes.nama_kafe, cafes.slug AS cafe_slug, payments.payment_status')
            ->join('songs', 'song_requests.song_id = songs.id', 'left')
            ->join('cafes', 'song_requests.cafe_id = cafes.id', 'left')
            ->join('payments', 'payments.request_id = song_requests.id', 'left')
            ->where('song_requests.user_id', $userId)
            ->orderBy('song_requests.requested_at', 'DESC')
            ->limit(5)
            ->find();
        $totalRequests = $this->requestModel
            ->where('user_id', $userId)
            ->where('status !=', 'cancelled')
            ->countAllResults();
        $priorityRequests = $this->requestModel
            ->where('user_id', $userId)
            ->where('queue_type', 'priority')
            ->where('status !=', 'cancelled')
            ->countAllResults();
        $regularRequests = $this->requestModel
            ->where('user_id', $userId)
            ->where('queue_type', 'fifo')
            ->where('status !=', 'cancelled')
            ->countAllResults();
        $pendingPayments = $this->countActionablePayments((int) $userId);
        $user = $this->userModel->find($userId);
        return view('user/dashboard', [
            'cafes' => $cafes,
            'recentRequests' => $recentRequests ?: [],
            'totalRequests' => $totalRequests,
            'priorityRequests' => $priorityRequests,
            'regularRequests' => $regularRequests,
            'pendingPayments' => $pendingPayments,
            'user' => $user,
        ]);
    }
    /**
     * Full request history
     */
    public function history()
    {
        $userId = session()->get('user_id');
        $requests = $this->requestModel
            ->select('song_requests.*, songs.title, songs.artist, songs.thumbnail, cafes.nama_kafe, cafes.slug AS cafe_slug, payments.payment_status')
            ->join('songs', 'song_requests.song_id = songs.id', 'left')
            ->join('cafes', 'song_requests.cafe_id = cafes.id', 'left')
            ->join('payments', 'payments.request_id = song_requests.id', 'left')
            ->where('song_requests.user_id', $userId)
            ->orderBy('song_requests.requested_at', 'DESC')
            ->findAll();
        return view('user/history', [
            'requests' => $requests ?: [],
        ]);
    }
    /**
     * Profile page
     */
    public function profile()
    {
        $userId = session()->get('user_id');
        $user = $this->userModel->find($userId);
        // Stats
        $totalRequests = $this->requestModel
            ->where('user_id', $userId)
            ->where('status !=', 'cancelled')
            ->countAllResults();
        $totalSpent = $this->paymentModel
            ->selectSum('payments.amount', 'total')
            ->join('song_requests', 'song_requests.id = payments.request_id')
            ->where('song_requests.user_id', $userId)
            ->where('payments.payment_status', 'success')
            ->first();
        $pendingPayments = $this->countActionablePayments((int) $userId);
        return view('user/profile', [
            'user' => $user,
            'totalRequests' => $totalRequests,
            'totalSpent' => (int)($totalSpent['total'] ?? 0),
            'pendingPayments' => $pendingPayments,
        ]);
    }
    private function countActionablePayments(int $userId): int
    {
        return $this->requestModel
            ->select('song_requests.id')
            ->join('payments', 'payments.request_id = song_requests.id', 'left')
            ->where('song_requests.user_id', $userId)
            ->groupStart()
                ->where('song_requests.status', 'pending_payment')
                ->orGroupStart()
                    ->where('song_requests.status', 'cancelled')
                    ->whereIn('payments.payment_status', ['failed', 'expired'])
                ->groupEnd()
            ->groupEnd()
            ->countAllResults();
    }
    /**
     * Update profile (name only)
     */
    public function updateProfile()
    {
        $userId = session()->get('user_id');
        $rules = [
            'name'             => 'required|string|max_length[100]',
            'phone'            => 'permit_empty|string|max_length[20]',
            'phone_wa'         => 'permit_empty|string|max_length[20]',
            'is_wa_same'       => 'permit_empty',
            'wa_notif_enabled' => 'permit_empty',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'errors' => $this->validator->getErrors()
            ]);
        }
        $name           = $this->request->getVar('name');
        $phone          = $this->request->getVar('phone');
        $phoneWa        = $this->request->getVar('phone_wa');
        $isWaSame       = $this->request->getVar('is_wa_same');
        $waNotifEnabled = $this->request->getVar('wa_notif_enabled');
        $isSame = filter_var($isWaSame ?? true, FILTER_VALIDATE_BOOLEAN);
        $finalPhoneWa = ($isSame || empty($phoneWa)) ? $phone : $phoneWa;
        $fonnteService = new \App\Services\FonnteService();
        $normalizedPhoneWa = !empty($finalPhoneWa) ? ($fonnteService->normalizePhone($finalPhoneWa) ?: $finalPhoneWa) : null;
        // Username hanya dapat diisi satu kali oleh akun lama yang belum memilikinya
        $currentUser = $this->userModel->find($userId);
        $newUsername = null;
        if ($currentUser && empty($currentUser['username'])) {
            $postedUsername = UserModel::normalizeUsername($this->request->getVar('username'));
            if ($postedUsername !== '') {
                if (!UserModel::isValidUsername($postedUsername)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success' => false,
                        'errors'  => ['username' => 'Username 3-30 karakter, hanya huruf kecil, angka, titik, atau garis bawah'],
                    ]);
                }
                if ($this->userModel->isUsernameTaken($postedUsername, (int) $userId)) {
                    return $this->response->setStatusCode(422)->setJSON([
                        'success' => false,
                        'errors'  => ['username' => 'Username sudah dipakai'],
                    ]);
                }
                $newUsername = $postedUsername;
            }
        }
        $updateData = [
            'name'             => $name,
            'phone'            => $phone ?: null,
            'phone_wa'         => $normalizedPhoneWa,
            'wa_notif_enabled' => \App\Services\WhatsAppNotificationService::parseBoolean($waNotifEnabled ?? false),
            'updated_at'       => date('Y-m-d H:i:s'),
        ];
        if ($newUsername !== null) {
            $updateData['username'] = $newUsername;
        }
        if ($this->userModel->update($userId, $updateData)) {
            // Update session name
            session()->set('user_name', $name);
            if ($newUsername !== null) {
                session()->set('user_username', $newUsername);
            }
            return $this->response->setJSON([
                'success'  => true,
                'message'  => 'Profil berhasil diperbarui',
                'username' => $newUsername ?? ($currentUser['username'] ?? null),
            ]);
        }
        return $this->response->setStatusCode(400)->setJSON([
            'success' => false,
            'message' => 'Gagal memperbarui profil'
        ]);
    }
}
