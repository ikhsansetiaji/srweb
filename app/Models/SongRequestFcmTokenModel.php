<?php

namespace App\Models;

use CodeIgniter\Model;

class SongRequestFcmTokenModel extends Model
{
    protected $table         = 'song_request_fcm_tokens';
    protected $primaryKey    = 'song_request_id';
    protected $returnType    = 'array';
    protected $allowedFields = ['song_request_id', 'device_token_id', 'created_at'];
    protected $useTimestamps = false;

    public function attach(int $requestId, int $deviceTokenId): bool
    {
        $existing = $this->where('song_request_id', $requestId)
            ->where('device_token_id', $deviceTokenId)
            ->first();

        if ($existing) {
            return true;
        }

        return (bool) $this->insert([
            'song_request_id' => $requestId,
            'device_token_id' => $deviceTokenId,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }
}
