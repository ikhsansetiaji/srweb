<?php

namespace App\Controllers\API;

use App\Models\FcmDeviceTokenModel;
use CodeIgniter\RESTful\ResourceController;

class FcmDeviceController extends ResourceController
{
    protected $format = 'json';

    public function register()
    {
        $json = $this->request->getJSON(true) ?: [];
        $token = $json['token'] ?? $this->request->getPost('token');
        $installationId = $json['installation_id'] ?? $this->request->getPost('installation_id');

        if (!$this->validateData([
            'token'           => is_string($token) ? trim($token) : $token,
            'installation_id' => is_string($installationId) ? trim($installationId) : $installationId,
        ], [
            'token'           => 'required|string|max_length[512]',
            'installation_id' => 'required|string|max_length[128]',
        ])) {
            return $this->failValidationErrors($this->validator->getErrors());
        }
        $token = trim((string) $token);
        $installationId = trim((string) $installationId);

        $userId = $this->getAuthenticatedUserId();
        if ($userId === false) {
            return $this->failUnauthorized('Invalid API token');
        }

        try {
            $model = new FcmDeviceTokenModel();
            $deviceId = $model->register($installationId, $token, $userId);
        } catch (\Throwable $e) {
            log_message('error', 'FCM token registration failed: ' . get_class($e));
            return $this->failServerError('Token perangkat gagal disimpan');
        }

        if ($deviceId === false) {
            log_message('error', 'FCM token registration failed for installation ' . hash('sha256', $installationId));
            return $this->failServerError('Token perangkat gagal disimpan');
        }

        return $this->respond([
            'success' => true,
            'message' => 'Token perangkat berhasil diperbarui',
        ]);
    }

    private function getAuthenticatedUserId(): int|false|null
    {
        $header = $this->request->getHeaderLine('Authorization');
        if ($header === '') {
            return null;
        }

        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return false;
        }

        $userId = cache()->get('api_token_val_' . hash('sha256', $matches[1]));
        return $userId ? (int) $userId : false;
    }
}
