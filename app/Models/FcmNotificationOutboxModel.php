<?php

namespace App\Models;

use CodeIgniter\Model;

class FcmNotificationOutboxModel extends Model
{
    protected $table         = 'fcm_notification_outbox';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'idempotency_key',
        'song_request_id',
        'device_token_id',
        'title',
        'body',
        'data_json',
        'status',
        'attempt_count',
        'next_attempt_at',
        'locked_at',
        'created_at',
        'sent_at',
        'error_summary',
    ];
    protected $useTimestamps = false;

    public function enqueue(array $data): bool
    {
        $data += [
            'status'          => 'pending',
            'attempt_count'   => 0,
            'next_attempt_at' => date('Y-m-d H:i:s'),
            'created_at'      => date('Y-m-d H:i:s'),
        ];

        // Dedup eksplisit: tetap benar walaupun constraint UNIQUE(idempotency_key)
        // hilang (mis. tabel dibuat ulang manual setelah dikosongkan).
        if ($this->builder()->where('idempotency_key', $data['idempotency_key'])->countAllResults() > 0) {
            return false;
        }

        $driver = $this->db->DBDriver;
        if ($driver === 'Postgre') {
            // ON CONFLICT tanpa target tidak mensyaratkan adanya constraint UNIQUE,
            // sehingga INSERT tidak gagal bila constraint tersebut tidak ada.
            $sql = 'INSERT INTO fcm_notification_outbox '
                . '(idempotency_key, song_request_id, device_token_id, title, body, data_json, status, attempt_count, next_attempt_at, created_at) '
                . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ON CONFLICT DO NOTHING';
            $this->db->query($sql, [
                $data['idempotency_key'],
                $data['song_request_id'],
                $data['device_token_id'],
                $data['title'],
                $data['body'],
                $data['data_json'],
                $data['status'],
                $data['attempt_count'],
                $data['next_attempt_at'],
                $data['created_at'],
            ]);
            return $this->db->affectedRows() > 0;
        }

        if ($driver === 'MySQLi') {
            $this->db->table($this->table)->ignore(true)->insert($data);
            return $this->db->affectedRows() > 0;
        }

        return (bool) $this->insert($data);
    }
}
