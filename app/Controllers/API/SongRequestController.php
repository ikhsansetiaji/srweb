<?php
namespace App\Controllers\API;
use App\Models\FcmDeviceTokenModel;
use App\Models\SongRequestFcmTokenModel;
use App\Models\SongRequestModel;
use CodeIgniter\RESTful\ResourceController;
use Config\Database;
class SongRequestController extends ResourceController
{
    protected $requestModel;
    protected $format = 'json';
    public function __construct()
    {
        $this->requestModel = new SongRequestModel();
    }
    /**
     * Create song request
     * POST /api/v1/song-request/create
     */
    public function create()
    {
        $token = $this->getBearerToken();
        if ($this->request->getHeaderLine('Authorization') !== '' && $token === null) {
            return $this->failUnauthorized('Invalid API token');
        }
        if ($token && !$this->verifyApiToken($token)) {
            return $this->failUnauthorized('Invalid API token');
        }
        $json = $this->request->getJSON(true) ?: [];
        $queueType = $json['queue_type'] ?? $this->request->getVar('queue_type') ?? 'priority';
        $nominalRule = ($queueType === 'fifo') ? 'permit_empty|integer' : 'required|integer|greater_than[0]';
        $fcmToken = $json['fcm_token'] ?? $this->request->getVar('fcm_token');
        $installationId = $json['installation_id'] ?? $this->request->getVar('installation_id');
        $fcmToken = is_string($fcmToken) ? trim($fcmToken) : $fcmToken;
        $installationId = is_string($installationId) ? trim($installationId) : $installationId;
        $hasFcmToken = $fcmToken !== null;
        $rules = [
            'cafe_id' => 'required|integer',
            'song_id' => 'required|integer',
            'nominal' => $nominalRule,
            'queue_type' => 'permit_empty|in_list[priority,fifo]',
            'guest_name' => 'permit_empty|string|max_length[100]',
        ];
        if ($hasFcmToken) {
            $rules['fcm_token'] = 'required|string|max_length[512]';
            $rules['installation_id'] = 'required|string|max_length[128]';
        }
        $validationData = [
            'cafe_id' => $json['cafe_id'] ?? $this->request->getVar('cafe_id'),
            'song_id' => $json['song_id'] ?? $this->request->getVar('song_id'),
            'nominal' => $json['nominal'] ?? $this->request->getVar('nominal'),
            'queue_type' => $json['queue_type'] ?? $this->request->getVar('queue_type'),
            'guest_name' => $json['guest_name'] ?? $this->request->getVar('guest_name'),
            'fcm_token' => $fcmToken,
            'installation_id' => $installationId,
        ];
        if (!$this->validateData($validationData, $rules)) {
            return $this->failValidationErrors($this->validator->getErrors());
        }
        $data = [
            'cafe_id' => $validationData['cafe_id'],
            'song_id' => $validationData['song_id'],
            'nominal' => ($queueType === 'fifo') ? 0 : (int) $validationData['nominal'],
            'queue_type' => $queueType,
            'guest_name' => $validationData['guest_name'] ?: 'Anonim',
            'user_id' => $token ? $this->getUserIdFromToken($token) : null,
        ];
        $db = Database::connect();
        $db->transBegin();
        try {
            $requestId = $this->requestModel->createRequest($data);
            if (!$requestId) {
                $db->transRollback();
                return $this->fail('Request creation failed', 400);
            }

            if ($hasFcmToken) {
                $deviceId = (new FcmDeviceTokenModel())->register(
                    (string) $installationId,
                    (string) $fcmToken,
                    $data['user_id'] ? (int) $data['user_id'] : null
                );
                if ($deviceId === false || !(new SongRequestFcmTokenModel())->attach((int) $requestId, $deviceId)) {
                    $db->transRollback();
                    log_message('error', 'Failed to link FCM device to song request ' . (int) $requestId);
                    return $this->failServerError('Request atau token notifikasi gagal disimpan');
                }
            }

            $db->transComplete();
            if (!$db->transStatus()) {
                return $this->failServerError('Request gagal disimpan');
            }

            return $this->respondCreated([
                'success' => true,
                'message' => ($queueType === 'fifo')
                    ? 'Request FIFO berhasil dibuat'
                    : 'Request created successfully',
                'request_id' => $requestId,
                'queue_type' => $queueType,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'API song request creation failed: ' . get_class($e));
            return $this->failServerError('Request gagal disimpan');
        }
    }
    /**
     * Get user requests
     * GET /api/v1/user/requests
     */
    public function getUserRequests()
    {
        // Verify API token
        $token = $this->getBearerToken();
        if (!$token || !$this->verifyApiToken($token)) {
            return $this->failUnauthorized('Invalid API token');
        }
        $userId = $this->getUserIdFromToken($token);
        if (!$userId) {
            return $this->failUnauthorized('Invalid API token');
        }
        $requests = $this->requestModel->getUserRequests($userId);
        return $this->respond([
            'success' => true,
            'data' => $requests ?: [],
            'total' => count($requests)
        ]);
    }
    /**
     * Get request detail
     * GET /api/v1/song-request/(:id)
     */
    public function show($id = null)
    {
        $request = $this->requestModel->select('song_requests.*, songs.title, songs.artist, songs.duration')
            ->join('songs', 'song_requests.song_id = songs.id', 'left')
            ->find($id);
        if (!$request) {
            return $this->failNotFound('Request not found');
        }
        return $this->respond([
            'success' => true,
            'data' => $request
        ]);
    }
    /**
     * Get Bearer token from header
     */
    private function getBearerToken(): ?string
    {
        $header = $this->request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.+)/', $header, $matches)) {
            return $matches[1];
        }
        return null;
    }
    /**
     * Verify API token
     */
    private function verifyApiToken(string $token): bool
    {
        $hashedToken = hash('sha256', $token);
        $userId = cache()->get("api_token_val_{$hashedToken}");
        return !empty($userId);
    }
    /**
     * Get user ID from token
     */
    private function getUserIdFromToken(string $token): ?int
    {
        $hashedToken = hash('sha256', $token);
        $userId = cache()->get("api_token_val_{$hashedToken}");
        return $userId ? (int)$userId : null;
    }
}
