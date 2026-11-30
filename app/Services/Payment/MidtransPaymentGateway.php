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

class MidtransPaymentGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'midtrans';
    }

    public function createTransaction(Order $order, ?string $gatewayOrderId = null): PaymentSession
    {
        $order->loadMissing('items', 'user');

        $resolvedGatewayOrderId = $gatewayOrderId ?: $order->order_number;
        $activeMethods = (array) Setting::getValue('active_payment_methods', []);

        $customerName = $order->guest_name
            ?? ($order->shipping_address_snapshot['recipient_name'] ?? null)
            ?? $order->user?->name
            ?? 'Pelanggan Andixi';
        $customerEmail = $order->guest_email ?? $order->user?->email ?? '';
        $customerPhone = $order->customerPhone() ?? '';

        $payload = [
            'transaction_details' => [
                'order_id' => $resolvedGatewayOrderId,
                'gross_amount' => $order->grand_total,
            ],
            'customer_details' => array_filter([
                'first_name' => $customerName,
                'email' => $customerEmail,
                'phone' => $customerPhone,
            ]),
            'callbacks' => [
                'finish' => url("/pesanan/{$order->order_number}"),
            ],
        ];

        if ($activeMethods !== []) {
            $payload['enabled_payments'] = array_values($activeMethods);
        }

        $response = $this->client()
            ->post((string) config('services.midtrans.snap_url'), $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat sesi pembayaran Midtrans: '.$response->body());
        }

        $data = $response->json();

        return new PaymentSession(
            gatewayOrderId: $resolvedGatewayOrderId,
            snapToken: $data['token'] ?? null,
            redirectUrl: $data['redirect_url'] ?? null,
            rawResponse: is_array($data) ? $data : [],
        );
    }

    public function verifyWebhookSignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        return hash_equals($expected, $signatureKey);
    }

    public function fetchTransactionStatus(string $gatewayOrderId): GatewayTransactionStatus
    {
        $apiUrl = rtrim((string) config('services.midtrans.api_url'), '/');
        $response = $this->client()->get("{$apiUrl}/{$gatewayOrderId}/status");

        if (! $response->successful()) {
            throw new RuntimeException("Gagal memeriksa status transaksi {$gatewayOrderId}: {$response->status()}");
        }

        $data = $response->json();
        $transactionStatus = (string) ($data['transaction_status'] ?? 'pending');
        $fraudStatus = isset($data['fraud_status']) ? (string) $data['fraud_status'] : null;

        return new GatewayTransactionStatus(
            gatewayOrderId: $gatewayOrderId,
            status: $this->mapStatus($transactionStatus, $fraudStatus),
            grossAmount: (int) round((float) ($data['gross_amount'] ?? 0)),
            paymentType: isset($data['payment_type']) ? (string) $data['payment_type'] : null,
            rawResponse: is_array($data) ? $data : [],
        );
    }

    public function refund(Order $order, int $amount, string $reason): RefundResult
    {
        $payment = $order->latestPayment;
        if (! $payment) {
            return new RefundResult(false, 'Data pembayaran tidak ditemukan.');
        }

        $apiUrl = rtrim((string) config('services.midtrans.api_url'), '/');
        $response = $this->client()->post("{$apiUrl}/{$payment->gateway_order_id}/refund", [
            'refund_key' => 'refund-'.$order->order_number.'-'.time(),
            'amount' => $amount,
            'reason' => $reason,
        ]);

        $data = $response->json();

        return new RefundResult(
            success: $response->successful(),
            message: $data['status_message'] ?? null,
            rawResponse: is_array($data) ? $data : [],
        );
    }

    private function mapStatus(string $transactionStatus, ?string $fraudStatus): PaymentStatus
    {
        return match ($transactionStatus) {
            'settlement' => PaymentStatus::Paid,
            'capture' => match ($fraudStatus) {
                'challenge' => PaymentStatus::Pending,
                'deny' => PaymentStatus::Failed,
                default => PaymentStatus::Paid,
            },
            'pending' => PaymentStatus::Pending,
            'expire' => PaymentStatus::Expired,
            'cancel', 'deny', 'failure' => PaymentStatus::Failed,
            'refund' => PaymentStatus::Refunded,
            'partial_refund' => PaymentStatus::PartiallyRefunded,
            default => PaymentStatus::Pending,
        };
    }

    private function client(): PendingRequest
    {
        $serverKey = (string) config('services.midtrans.server_key');

        return Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }
}
