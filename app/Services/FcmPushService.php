<?php

namespace App\Services;

use App\Models\FcmDeviceTokenModel;
use App\Models\FcmNotificationOutboxModel;
use Config\Database;
use RuntimeException;

class FcmPushService
{
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const MAX_ATTEMPTS = 5;

    private string $projectId;
    private string $clientEmail;
    private string $privateKey;

    public function __construct()
    {
        $this->projectId = trim((string) env('FCM_PROJECT_ID', getenv('FCM_PROJECT_ID') ?: ''));
        $this->clientEmail = trim((string) env('FCM_CLIENT_EMAIL', getenv('FCM_CLIENT_EMAIL') ?: ''));
        $this->privateKey = str_replace(
            '\\n',
            "\n",
            trim((string) env('FCM_PRIVATE_KEY', getenv('FCM_PRIVATE_KEY') ?: ''))
        );
    }

    public function isConfigured(): bool
    {
        return $this->projectId !== '' && $this->clientEmail !== '' && $this->privateKey !== '';
    }

    public function queuePaymentSuccess(int $requestId): int
    {
        $db = Database::connect();
        $devices = $db->table('song_request_fcm_tokens')
            ->select('song_request_fcm_tokens.device_token_id')
            ->join('fcm_device_tokens', 'fcm_device_tokens.id = song_request_fcm_tokens.device_token_id')
            ->where('song_request_fcm_tokens.song_request_id', $requestId)
            ->where('fcm_device_tokens.is_active', true)
            ->get()
            ->getResultArray();

        $outbox = new FcmNotificationOutboxModel();
        $queued = 0;
        foreach ($devices as $device) {
            if ($this->enqueuePaymentSuccess($outbox, $requestId, (int) $device['device_token_id'])) {
                $queued++;
            }
        }

        return $queued;
    }

    /**
     * Rekonsiliasi outbox terhadap sumber kebenaran (tabel payments).
     *
     * Outbox hanya berisi turunan dari pembayaran yang sukses. Bila baris outbox
     * hilang (tabel dikosongkan, enqueue gagal setelah commit, dsb.), notifikasi
     * untuk pembayaran sukses dalam jendela waktu terakhir dibuat ulang. Kunci
     * idempotensi yang sama menjamin tidak ada duplikasi bila baris masih ada.
     */
    public function reconcilePaymentSuccess(int $windowMinutes): int
    {
        if ($windowMinutes <= 0) {
            return 0;
        }

        $since = date('Y-m-d H:i:s', time() - ($windowMinutes * 60));
        $rows = Database::connect()->query(
            "SELECT p.request_id, t.device_token_id
               FROM payments p
               JOIN song_request_fcm_tokens t ON t.song_request_id = p.request_id
               JOIN fcm_device_tokens d ON d.id = t.device_token_id AND d.is_active = TRUE
              WHERE p.payment_status = 'success'
                AND COALESCE(p.paid_at, p.updated_at) >= ?
                AND NOT EXISTS (
                    SELECT 1 FROM fcm_notification_outbox o
                     WHERE o.song_request_id = p.request_id
                       AND o.device_token_id = t.device_token_id
                )
              LIMIT 200",
            [$since]
        )->getResultArray();

        $outbox = new FcmNotificationOutboxModel();
        $queued = 0;
        foreach ($rows as $row) {
            if ($this->enqueuePaymentSuccess($outbox, (int) $row['request_id'], (int) $row['device_token_id'])) {
                $queued++;
            }
        }
        if ($queued > 0) {
            log_message('info', "FCM outbox reconciliation re-queued {$queued} notification(s)");
        }

        return $queued;
    }

    private function enqueuePaymentSuccess(FcmNotificationOutboxModel $outbox, int $requestId, int $deviceId): bool
    {
        return $outbox->enqueue([
            'idempotency_key' => "payment_success:request:{$requestId}:device:{$deviceId}",
            'song_request_id' => $requestId,
            'device_token_id' => $deviceId,
            'title'            => 'Pembayaran berhasil',
            'body'             => 'Request lagu Anda sudah masuk ke antrean.',
            'data_json'        => json_encode([
                'event'      => 'payment_success',
                'request_id' => (string) $requestId,
            ], JSON_THROW_ON_ERROR),
        ]);
    }

    public function processOutbox(int $limit = 20): array
    {
        $stats = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'retried' => 0, 'reconciled' => 0];
        if (!$this->isConfigured()) {
            throw new RuntimeException('FCM service account is not configured');
        }
        if (!function_exists('curl_init') || !function_exists('openssl_sign')) {
            throw new RuntimeException('FCM worker requires the PHP cURL and OpenSSL extensions');
        }

        $db = Database::connect();
        $outbox = new FcmNotificationOutboxModel();
        $devices = new FcmDeviceTokenModel();
        $now = date('Y-m-d H:i:s');

        try {
            $stats['reconciled'] = $this->reconcilePaymentSuccess((int) env('FCM_RECONCILE_MINUTES', 30));
        } catch (\Throwable $e) {
            $stats['reconciled'] = 0;
            log_message('error', 'FCM outbox reconciliation failed: ' . $e->getMessage());
        }

        $outbox->builder()
            ->where('status', 'processing')
            ->where('attempt_count >=', self::MAX_ATTEMPTS)
            ->where('locked_at <', date('Y-m-d H:i:s', time() - 300))
            ->update([
                'status'        => 'failed',
                'locked_at'     => null,
                'error_summary' => 'Worker stopped while processing after the retry limit',
            ]);
        $outbox->builder()
            ->where('status', 'processing')
            ->where('locked_at <', date('Y-m-d H:i:s', time() - 300))
            ->update(['status' => 'pending', 'locked_at' => null]);

        $jobs = $outbox->where('status', 'pending')
            ->where('next_attempt_at <=', $now)
            ->where('attempt_count <', self::MAX_ATTEMPTS)
            ->orderBy('id', 'ASC')
            ->findAll(max(1, min($limit, 100)));

        foreach ($jobs as $job) {
            $attempt = (int) $job['attempt_count'] + 1;
            $claimed = $outbox->builder()
                ->where('id', (int) $job['id'])
                ->where('status', 'pending')
                ->update([
                    'status'        => 'processing',
                    'locked_at'     => $now,
                    'attempt_count' => $attempt,
                ]);
            if (!$claimed || $db->affectedRows() !== 1) {
                continue;
            }

            $stats['processed']++;
            $device = $devices->find((int) $job['device_token_id']);
            if (!$device || !$this->isActive($device['is_active'])) {
                $this->finishJob($outbox, (int) $job['id'], 'skipped', 'Device token is inactive');
                continue;
            }

            try {
                $result = $this->sendMessage($device['token'], $job);
            } catch (\Throwable $e) {
                $result = [
                    'success'      => false,
                    'unregistered' => false,
                    'retryable'    => true,
                    'error'        => 'FCM transport or authentication error',
                ];
                log_message('error', 'FCM delivery error for outbox ' . (int) $job['id'] . ': ' . get_class($e));
            }

            if ($result['success']) {
                $this->finishJob($outbox, (int) $job['id'], 'sent', null, $now);
                $stats['sent']++;
                continue;
            }

            log_message(
                'warning',
                'FCM delivery failed for outbox ' . (int) $job['id'] . ': ' . (string) ($result['error'] ?? 'unknown error')
            );

            if ($result['unregistered']) {
                if (!$devices->deactivate((int) $device['id'])) {
                    throw new RuntimeException('Unable to deactivate unregistered FCM device token');
                }
                $this->finishJob($outbox, (int) $job['id'], 'failed', 'FCM reported an unregistered device token');
                log_message('warning', 'FCM deactivated unregistered device token id ' . (int) $device['id']);
                $stats['failed']++;
                continue;
            }

            $error = (string) ($result['error'] ?? 'FCM delivery failed');
            if (!empty($result['retryable']) && $attempt < self::MAX_ATTEMPTS) {
                $delay = min(3600, 60 * (2 ** ($attempt - 1)));
                if (!$outbox->update((int) $job['id'], [
                    'status'          => 'pending',
                    'locked_at'       => null,
                    'next_attempt_at' => date('Y-m-d H:i:s', time() + $delay),
                    'error_summary'   => $error,
                ])) {
                    throw new RuntimeException('Unable to reschedule FCM outbox delivery');
                }
                $stats['retried']++;
                continue;
            }

            $this->finishJob($outbox, (int) $job['id'], 'failed', $error);
            $stats['failed']++;
        }

        return $stats;
    }

    public static function isUnregisteredResponse(array $response): bool
    {
        $error = is_array($response['error'] ?? null) ? $response['error'] : [];
        if (($error['status'] ?? '') === 'UNREGISTERED') {
            return true;
        }

        $details = is_array($error['details'] ?? null) ? $error['details'] : [];
        foreach ($details as $detail) {
            if (is_array($detail) && ($detail['errorCode'] ?? '') === 'UNREGISTERED') {
                return true;
            }
        }

        return false;
    }

    private function sendMessage(string $deviceToken, array $job): array
    {
        $accessToken = $this->getAccessToken();
        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($this->projectId) . '/messages:send';
        $payload = [
            'message' => [
                'token' => $deviceToken,
                'notification' => [
                    'title' => $job['title'],
                    'body'  => $job['body'],
                ],
                'data' => json_decode((string) $job['data_json'], true, 512, JSON_THROW_ON_ERROR),
            ],
        ];
        [$status, $response] = $this->requestJson($url, [
            'Authorization: Bearer ' . $accessToken,
        ], $payload);

        if ($status >= 200 && $status < 300) {
            return ['success' => true];
        }

        $unregistered = self::isUnregisteredResponse($response);
        $errorStatus = (string) ($response['error']['status'] ?? 'FCM_ERROR');
        return [
            'success'      => false,
            'unregistered' => $unregistered,
            'retryable'    => $status === 401 || $status === 403 || $status === 429 || $status >= 500,
            'error'        => 'FCM response ' . $status . ' (' . substr($errorStatus, 0, 50) . ')',
        ];
    }

    private function getAccessToken(): string
    {
        $cacheKey = 'fcm_access_token_' . hash('sha256', $this->projectId . $this->clientEmail);
        $cached = cache()->get($cacheKey);
        if (is_array($cached) && !empty($cached['token']) && (int) $cached['expires_at'] > time() + 30) {
            return $cached['token'];
        }

        $now = time();
        $jwtHeader = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $jwtClaims = $this->base64UrlEncode(json_encode([
            'iss'   => $this->clientEmail,
            'scope' => self::SCOPE,
            'aud'   => self::TOKEN_ENDPOINT,
            'iat'   => $now,
            'exp'   => $now + 3600,
        ], JSON_THROW_ON_ERROR));
        $unsignedJwt = $jwtHeader . '.' . $jwtClaims;
        $privateKey = openssl_pkey_get_private($this->privateKey);
        if ($privateKey === false || !openssl_sign($unsignedJwt, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Unable to sign FCM service account assertion');
        }

        $assertion = $unsignedJwt . '.' . $this->base64UrlEncode($signature);
        [$status, $response] = $this->requestForm(self::TOKEN_ENDPOINT, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $assertion,
        ]);
        if ($status < 200 || $status >= 300 || empty($response['access_token'])) {
            throw new RuntimeException('Google OAuth token request failed with HTTP ' . $status);
        }

        $expiresIn = max(60, (int) ($response['expires_in'] ?? 3600) - 60);
        $entry = [
            'token'      => (string) $response['access_token'],
            'expires_at' => $now + $expiresIn,
        ];
        cache()->save($cacheKey, $entry, $expiresIn);
        return $entry['token'];
    }

    private function requestJson(string $url, array $headers, array $payload): array
    {
        $headers[] = 'Content-Type: application/json';
        return $this->request($url, $headers, json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function requestForm(string $url, array $payload): array
    {
        return $this->request($url, ['Content-Type: application/x-www-form-urlencoded'], http_build_query($payload));
    }

    private function request(string $url, array $headers, string $body): array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            $error = curl_error($curl);
            curl_close($curl);
            throw new RuntimeException('FCM HTTP transport failed: ' . $error);
        }

        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $decoded = json_decode((string) $body, true);
        return [$status, is_array($decoded) ? $decoded : []];
    }

    private function finishJob(
        FcmNotificationOutboxModel $outbox,
        int $jobId,
        string $status,
        ?string $error,
        ?string $sentAt = null
    ): void {
        if (!$outbox->update($jobId, [
            'status'        => $status,
            'locked_at'     => null,
            'sent_at'       => $sentAt,
            'error_summary' => $error,
        ])) {
            throw new RuntimeException('Unable to update FCM outbox delivery status');
        }
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function isActive(mixed $value): bool
    {
        return $value === true || $value === 1
            || in_array(strtolower((string) $value), ['1', 't', 'true', 'yes', 'on'], true);
    }
}
