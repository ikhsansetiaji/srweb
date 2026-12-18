<?php

namespace App\Models;

use CodeIgniter\Model;

class FcmDeviceTokenModel extends Model
{
    protected $table         = 'fcm_device_tokens';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'installation_id',
        'user_id',
        'token',
        'is_active',
        'last_updated_at',
    ];
    protected $useTimestamps = false;

    public function register(string $installationId, string $token, ?int $userId): int|false
    {
        $existing = $this->where('installation_id', $installationId)->first();
        $data = [
            'installation_id' => $installationId,
            'user_id'         => $userId,
            'token'           => $token,
            'is_active'       => true,
            'last_updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            if (!$this->update((int) $existing['id'], $data)) {
                return false;
            }

            return (int) $existing['id'];
        }

        if (!$this->insert($data)) {
            return false;
        }

        return (int) $this->getInsertID();
    }

    public function deactivate(int $tokenId): bool
    {
        return (bool) $this->update($tokenId, [
            'is_active'       => false,
            'last_updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
