<?php

namespace App\Commands;

use App\Services\FcmPushService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class FcmNotifyProcess extends BaseCommand
{
    protected $group       = 'Notifications';
    protected $name        = 'fcm:process-outbox';
    protected $description = 'Kirim notifikasi push FCM yang tersimpan di outbox.';
    protected $options = [
        '--limit' => 'Maksimum notifikasi per proses (default: 20)',
    ];

    public function run(array $params)
    {
        $limit = (int) CLI::getOption('limit') ?: 20;

        try {
            $stats = service('fcmPush')->processOutbox($limit);
        } catch (\Throwable $e) {
            log_message('error', 'FCM outbox worker stopped: ' . get_class($e));
            CLI::error('FCM worker gagal: ' . $e->getMessage());
            return EXIT_ERROR;
        }

        CLI::write(sprintf(
            '[FCM Worker] reconciled=%d processed=%d sent=%d retried=%d failed=%d',
            $stats['reconciled'] ?? 0,
            $stats['processed'],
            $stats['sent'],
            $stats['retried'],
            $stats['failed']
        ), $stats['failed'] > 0 ? 'yellow' : 'green');

        return EXIT_SUCCESS;
    }
}
