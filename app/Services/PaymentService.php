<?php
namespace App\Services;
use App\Models\PaymentModel;
use App\Models\SongRequestModel;
use App\Models\CafeBalanceModel;
use App\Models\FinancialLedgerModel;
use Config\Database;
class PaymentService
{
    protected $paymentModel;
    protected $requestModel;
    protected $balanceModel;
    protected $ledgerModel;
    protected $db;
    public function __construct()
    {
        $this->paymentModel = new PaymentModel();
        $this->requestModel = new SongRequestModel();
        $this->balanceModel = new CafeBalanceModel();
        $this->ledgerModel  = new FinancialLedgerModel();
        $this->db = Database::connect();
    }
    /**
     * Create payment untuk song request
     *
     * @param int $requestId
     * @param int $cafeId
     * @param array $paymentData
     * @return array
     */
    public function createPayment(int $requestId, int $cafeId, array $paymentData): array
    {
        // Verify request exists dan cafe match
        $request = $this->requestModel->find($requestId);
        if (!$request || (int)$request['cafe_id'] !== $cafeId) {
            return ['success' => false, 'message' => 'Request invalid'];
        }
        $existingPayment = $this->getPaymentByRequestId($requestId);
        if (!self::canRetryPayment($request, $existingPayment)) {
            return ['success' => false, 'message' => 'Request ini tidak dapat dibayar kembali'];
        }
        if ($request['status'] === 'cancelled'
            && !$this->requestModel->update($requestId, ['status' => 'pending_payment'])) {
            return ['success' => false, 'message' => 'Gagal mengaktifkan kembali request'];
        }
        $paymentData['request_id'] = $requestId;
        $paymentData['cafe_id'] = $cafeId;
        $paymentData['amount'] = (int) $request['nominal'];
        $paymentId = $this->paymentModel->createPayment($paymentData);
        log_message('info', 'createPayment data: ' . json_encode($paymentData) . ' result: ' . var_export($paymentId, true));
        if ($paymentId) {
            return [
                'success' => true,
                'message' => 'Payment created',
                'payment_id' => $paymentId,
                'amount' => $request['nominal']
            ];
        }
        return ['success' => false, 'message' => 'Payment creation failed'];
    }
    public static function canRetryPayment(array $request, ?array $payment): bool
    {
        return ($request['queue_type'] ?? null) === 'priority'
            && in_array($request['status'] ?? null, ['pending_payment', 'cancelled'], true)
            && ($payment === null || in_array($payment['payment_status'] ?? null, ['pending', 'failed', 'expired'], true));
    }
    /**
     * Handle webhook payment success DENGAN TRANSACTION
     * CRITICAL: IDEMPOTENT - if already processed, return success
     *
     * @param string|null $transactionId
     * @param string|null $externalReference
     * @param string $status
     * @param bool $verifiedMidtransWebhook
     * @return array
     */
    public function handlePaymentWebhook(
        ?string $transactionId,
        ?string $externalReference,
        string $status,
        bool $verifiedMidtransWebhook = false
    ): array
    {
        $this->db->transStart();
        try {
            // Cari payment by external_reference atau transaction_id (status apapun)
            $payment = null;
            if ($externalReference) {
                $payment = $this->paymentModel->where('external_reference', $externalReference)->first();
            }
            if (!$payment && $transactionId) {
                $payment = $this->paymentModel->where('transaction_id', $transactionId)->first();
            }
            if (!$payment) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Payment not found'];
            }
            // Idempotency — sudah diproses sebelumnya
            if ($payment['payment_status'] === 'success' && $status === 'success') {
                $this->db->transComplete();
                // Webhook ulang dari Midtrans: pastikan notifikasi tetap ada di outbox
                // (idempoten, tidak menggandakan bila barisnya masih ada).
                if ($verifiedMidtransWebhook) {
                    $this->dispatchPaymentSuccessPush((int) $payment['request_id']);
                }
                return [
                    'success'    => true,
                    'message'    => 'Payment already processed (idempotent)',
                    'payment_id' => $payment['id']
                ];
            }
            if ($payment['payment_status'] === 'success') {
                $this->db->transComplete();
                log_message('warning', "Ignoring non-success webhook after successful payment: {$payment['id']}");
                return [
                    'success' => true,
                    'message' => 'Payment already processed; stale status ignored',
                    'payment_id' => $payment['id'],
                ];
            }
            // Update payment status
            if (!$this->paymentModel->updatePaymentStatus($payment['id'], $status, $transactionId)) {
                $this->db->transRollback();
                return ['success' => false, 'message' => 'Failed to update payment status'];
            }
            // If success, update cafe balance (ATOMIC) + ledger + aktifkan song request ke antrean
            if ($status === 'success') {
                $cafeId = (int)$payment['cafe_id'];
                $amount = (int)$payment['amount'];
                // Atomic balance update — mencegah race condition pada webhook paralel
                $newBalance = $this->balanceModel->addBalanceAtomic($cafeId, $amount);
                if ($newBalance === false) {
                    $this->db->transRollback();
                    log_message('error', "Failed to add balance atomically for payment: {$payment['id']}");
                    return ['success' => false, 'message' => 'Failed to update cafe balance'];
                }
                // Catat ke financial ledger
                $ledgerEntry = $this->ledgerModel->recordCredit(
                    $cafeId,
                    $amount,
                    FinancialLedgerModel::TYPE_PAYMENT_INCOME,
                    $newBalance,
                    'payment',
                    (int)$payment['id'],
                    null,
                    'Pembayaran request lagu #' . $payment['request_id'] . ' berhasil'
                );
                if (!$ledgerEntry) {
                    $this->db->transRollback();
                    log_message('error', "Failed to record ledger for payment: {$payment['id']}");
                    return ['success' => false, 'message' => 'Failed to record financial ledger'];
                }
                $songRequest = $this->requestModel->find((int) $payment['request_id']);
                if (!$songRequest) {
                    $this->db->transRollback();
                    log_message('error', "Song request not found for successful payment: {$payment['id']}");
                    return ['success' => false, 'message' => 'Song request not found'];
                }
                if (in_array($songRequest['status'], ['pending_payment', 'cancelled'], true)
                    && !$this->requestModel->update((int) $payment['request_id'], ['status' => 'waiting'])) {
                    $this->db->transRollback();
                    log_message('error', "Failed to activate song request for payment: {$payment['id']}");
                    return ['success' => false, 'message' => 'Failed to activate song request'];
                }
            }
            // Jika payment gagal/expired, batalkan song_request
            if (in_array($status, ['failed', 'expired'])) {
                $this->requestModel
                    ->where('id', $payment['request_id'])
                    ->where('status', 'pending_payment')
                    ->set(['status' => 'cancelled'])
                    ->update();
            }
            $this->db->transComplete();
            if ($this->db->transStatus()) {
                log_message('info', "Payment webhook processed: Payment ID {$payment['id']}, Status: {$status}");
                // ── Notifikasi WhatsApp & Email (SETELAH transaksi DB commit) ─────
                // Kegagalan notifikasi TIDAK boleh membalikkan transaksi yang sudah selesai.
                $paymentId = (int)$payment['id'];
                $requestId = (int)$payment['request_id'];
                // 1. WhatsApp
                try {
                    /** @var \App\Services\WhatsAppNotificationService $wa */
                    $wa = service('whatsappNotification');
                    if ($status === 'success') {
                        $wa->onPaymentSuccess($paymentId);
                        if ($requestId) {
                            $wa->onRequestQueued($requestId);
                        }
                    } elseif (in_array($status, ['failed', 'expired'], true)) {
                        $wa->onPaymentFailed($paymentId, $status);
                    }
                } catch (\Throwable $waEx) {
                    log_message('error', 'WhatsApp notification error (non-critical): ' . $waEx->getMessage());
                }
                // 2. Email Notifikasi (Brevo)
                try {
                    /** @var \App\Services\NotificationEmailService $emailService */
                    $emailService = service('notificationEmail');
                    if ($status === 'success') {
                        $emailService->onPaymentSuccess($paymentId);
                        if ($requestId) {
                            $emailService->onSongRequestCreated($requestId);
                        }
                    } elseif (in_array($status, ['failed', 'expired'], true)) {
                        $emailService->onPaymentFailed($paymentId, $status);
                    }
                } catch (\Throwable $emailEx) {
                    log_message('error', 'Email payment notification error (non-critical): ' . $emailEx->getMessage());
                }
                // 3. Push FCM (Android) — di luar transaksi agar kegagalan outbox
                //    tidak membatalkan pembayaran; kehilangan baris dipulihkan oleh
                //    rekonsiliasi di worker fcm:process-outbox.
                if ($status === 'success' && $verifiedMidtransWebhook && $requestId) {
                    $this->dispatchPaymentSuccessPush($requestId);
                }
                // ── End notifikasi ────────────────────────────────────────────────
                return ['success' => true, 'message' => 'Payment processed', 'payment_id' => $paymentId];
            }
        } catch (\Exception $e) {
            $this->db->transRollback();
            log_message('error', 'Payment webhook error: ' . $e->getMessage());
        }
        return ['success' => false, 'message' => 'Payment processing failed'];
    }
    /**
     * Masukkan notifikasi "pembayaran berhasil" ke outbox FCM lalu, bila
     * FCM_INLINE_DISPATCH aktif (default), langsung kirim tanpa menunggu cron.
     * Tidak pernah melempar exception ke pemanggil.
     */
    private function dispatchPaymentSuccessPush(int $requestId): void
    {
        try {
            /** @var \App\Services\FcmPushService $fcm */
            $fcm = service('fcmPush');
            $fcm->queuePaymentSuccess($requestId);
            $inline = filter_var(env('FCM_INLINE_DISPATCH', true), FILTER_VALIDATE_BOOLEAN);
            if ($inline && $fcm->isConfigured()) {
                $fcm->processOutbox(10);
            }
        } catch (\Throwable $e) {
            log_message('error', 'FCM push dispatch error (non-critical) for request ' . $requestId . ': ' . $e->getMessage());
        }
    }
    /**
     * Verify payment menggunakan signature dari payment gateway
     *
     * @param array $payload
     * @param string $signature
     * @param string $secret
     * @return bool
     */
    public function verifySignature(array $payload, string $signature, string $secret): bool
    {
        // Example for Midtrans
        $signatureKey = hash('sha512', $payload['order_id'] . $payload['status_code'] . $payload['gross_amount'] . $secret);
        return hash_equals($signatureKey, $signature);
    }
    /**
     * Get payment dengan semua info
     *
     * @param int $paymentId
     * @return array|null
     */
    /**
     * Get payment berdasarkan request_id (jika sudah ada)
     */
    /**
     * Generate Midtrans Snap Token
     * Docs: https://docs.midtrans.com/reference/snap-api
     */
    public function generateSnapToken(int $paymentId, int $amount, int $requestId): ?string
    {
        $payment = $this->paymentModel->find($paymentId);
        if (!$payment || $payment['payment_status'] !== 'pending') {
            return null;
        }
        if (!empty($payment['snap_token'])) {
            return $payment['snap_token'];
        }
        $serverKey  = env('MIDTRANS_SERVER_KEY', getenv('MIDTRANS_SERVER_KEY'));
        $isSandbox  = !env('MIDTRANS_IS_PRODUCTION', false);
        $baseUrl    = $isSandbox
            ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            : 'https://app.midtrans.com/snap/v1/transactions';
        if (!$serverKey) {
            log_message('error', 'MIDTRANS_SERVER_KEY tidak diset di .env');
            return null;
        }
        $orderId = 'SR-' . $requestId . '-' . $paymentId . '-' . bin2hex(random_bytes(6));
        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $amount,
            ],
            'callbacks' => [
                'finish' => site_url('payment/finish'),
            ],
        ];
        $ch = curl_init($baseUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode($serverKey . ':'),
            ],
            // Fix SSL untuk Windows/XAMPP
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        if ($curlError) {
            log_message('error', "Midtrans curl error: {$curlError}");
            return null;
        }
        if ($httpCode !== 201) {
            log_message('error', "Midtrans Snap HTTP {$httpCode}: {$response}");
            return null;
        }
        log_message('info', "Midtrans Snap OK token acquired");
        $data = json_decode($response, true);
        $token = $data['token'] ?? null;
        if (!$token) {
            log_message('error', 'Midtrans Snap response did not contain a token');
            return null;
        }
        if (!$this->paymentModel->update($paymentId, [
            'external_reference' => $orderId,
            'snap_token' => $token,
            'updated_at' => date('Y-m-d H:i:s'),
        ])) {
            log_message('error', "Failed to save Midtrans Snap token for payment: {$paymentId}");
            return null;
        }
        return $token;
    }
    public function getPaymentByOrderId(string $orderId): ?array
    {
        return $this->paymentModel->where('external_reference', $orderId)->first();
    }
    public function getPaymentByRequestId(int $requestId): ?array
    {
        return $this->paymentModel->where('request_id', $requestId)->first();
    }
    public function getPaymentDetails(int $paymentId): ?array
    {
        return $this->paymentModel->getPaymentWithDetails($paymentId);
    }
    /**
     * Calculate daily income untuk cafe
     *
     * @param int $cafeId
     * @return int
     */
    public function getDailyIncome(int $cafeId): int
    {
        $payments = $this->paymentModel->getTodayPayments($cafeId);
        $total = 0;
        foreach ($payments as $payment) {
            $total += $payment['amount'];
        }
        return $total;
    }
}