<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Data\Payment\GatewayTransactionStatus;
use App\Data\Payment\PaymentSession;
use App\Data\Payment\RefundResult;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Spatie\Image\Image;

/**
 * RajaOngkir / Komerce QRISLY payment gateway adapter.
 *
 * Authentication: `X-API-Key` header.
 * Endpoints:
 * - POST /api/v1/qrisly/generate-qris
 * - GET /api/v1/qrisly/payment-status/{history_id}
 * Webhook verification: HMAC-SHA256 of raw JSON body against `X-Callback-Api-Key`.
 */
class QrislyPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'qrisly';
    }

    public function createTransaction(Order $order, ?string $gatewayOrderId = null): PaymentSession
    {
        $qrisId = trim((string) (Setting::getValue('qrisly_qris_id') ?: config('services.qrisly.qris_id')));
        if ($qrisId === '') {
            throw new RuntimeException('QRIS ID belum dikonfigurasi. Unggah QRIS statis di Pengaturan Toko atau isi QRISLY_QRIS_ID.');
        }

        $response = $this->client()->post('/api/v1/qrisly/generate-qris', [
            'qris_id' => is_numeric($qrisId) ? (int) $qrisId : $qrisId,
            'amount' => $order->grand_total,
            'output_type' => 'string',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat QRIS dinamis QRISLY: '.$response->body());
        }

        $body = $response->json();
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $historyId = (string) ($data['history_id'] ?? $gatewayOrderId ?? $order->order_number);

        return new PaymentSession(
            gatewayOrderId: $historyId,
            snapToken: null,
            redirectUrl: null,
            rawResponse: is_array($body) ? $body : [],
        );
    }

    /**
     * Upload a static QRIS image to QRISLY to obtain a merchant qris_id.
     *
     * @return array{qris_id: string, name: ?string, merchant_name: ?string, raw: array<string, mixed>}
     */
    public function uploadStaticQris(string $filePath, string $name): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException('File gambar QRIS tidak ditemukan.');
        }

        $tempPngBase = tempnam(sys_get_temp_dir(), 'qris_');
        if ($tempPngBase === false) {
            throw new RuntimeException('Gagal menyiapkan file sementara untuk unggah QRIS.');
        }

        $tempPngFile = $tempPngBase.'.png';
        @unlink($tempPngBase);

        try {
            Image::load($filePath)
                ->format('png')
                ->save($tempPngFile);

            $contents = file_get_contents($tempPngFile);
            if ($contents === false) {
                throw new RuntimeException('Gagal membaca file QRIS untuk diunggah.');
            }

            $response = $this->client()
                ->attach('qris_image', $contents, 'qris.png')
                ->post('/api/v1/qrisly/upload-qris', [
                    'name' => $name,
                ]);
        } finally {
            @unlink($tempPngFile);
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gagal mengunggah QRIS statis ke QRISLY: '.$response->body());
        }

        $body = $response->json();
        $payload = is_array($body['data'] ?? null) ? $body['data'] : (is_array($body) ? $body : []);
        $qrisId = trim((string) ($payload['qris_id'] ?? ''));

        if ($qrisId === '') {
            throw new RuntimeException('Respons QRISLY tidak menyertakan qris_id.');
        }

        return [
            'qris_id' => $qrisId,
            'name' => isset($payload['name']) ? (string) $payload['name'] : null,
            'merchant_name' => isset($payload['merchant_name']) ? (string) $payload['merchant_name'] : null,
            'raw' => is_array($body) ? $body : [],
        ];
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        // QRISLY signs the exact raw JSON body in the X-Callback-Api-Key header.
        // Use verifyRawWebhookSignature() from the webhook controller/service.
        return false;
    }

    public function verifyRawWebhookSignature(string $rawBody, ?string $headerSignature): bool
    {
        $callbackKey = (string) config('services.qrisly.callback_key');
        if ($callbackKey === '' || $headerSignature === null || $headerSignature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $rawBody, $callbackKey);

        return hash_equals($expected, $headerSignature);
    }

    public function fetchTransactionStatus(string $gatewayOrderId): GatewayTransactionStatus
    {
        $response = $this->client()->get("/api/v1/qrisly/payment-status/{$gatewayOrderId}");

        if (! $response->successful()) {
            throw new RuntimeException("Gagal memeriksa status transaksi QRISLY {$gatewayOrderId}: {$response->status()}");
        }

        $body = $response->json();
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $paymentStatus = (string) ($data['payment_status'] ?? $data['status'] ?? 'unpaid');
        $grossAmount = (int) round((float) ($data['original_amount'] ?? $data['amount'] ?? $data['final_amount'] ?? 0));

        return new GatewayTransactionStatus(
            gatewayOrderId: $gatewayOrderId,
            status: $this->mapStatus($paymentStatus),
            grossAmount: $grossAmount,
            paymentType: 'qris',
            rawResponse: is_array($body) ? $body : [],
        );
    }

    public function refund(Order $order, int $amount, string $reason): RefundResult
    {
        return new RefundResult(false, 'QRISLY tidak mendukung refund otomatis melalui API; lakukan pengembalian dana manual.');
    }

    private function mapStatus(string $status): PaymentStatus
    {
        return match (mb_strtolower(trim($status))) {
            'paid', 'settlement', 'success', 'completed' => PaymentStatus::Paid,
            'expired', 'expire' => PaymentStatus::Expired,
            'failed', 'cancel', 'cancelled', 'deny' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };
    }

    private function client(): PendingRequest
    {
        $apiKey = (string) config('services.qrisly.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('QRISLY_API_KEY belum dikonfigurasi.');
        }

        return Http::baseUrl((string) config('services.qrisly.base_url'))
            ->withHeaders([
                'X-API-Key' => $apiKey,
            ])
            ->acceptJson()
            ->timeout((int) config('services.qrisly.timeout', 10));
    }
}
