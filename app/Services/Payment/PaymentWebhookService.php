<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGateway;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Services\Inventory\StockReservationService;
use App\Services\Notification\TransactionalMailService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentWebhookService
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly StockReservationService $stockReservationService,
        private readonly TransactionalMailService $transactionalMailService,
    ) {}

    /**
     * Record raw webhook payload and verify signature synchronously.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordIncomingWebhook(
        array $payload,
        ?string $rawBody = null,
        ?string $signatureHeader = null,
    ): PaymentWebhookLog {
        $signatureValid = $this->gateway instanceof QrislyPaymentGateway
            ? $this->gateway->verifyRawWebhookSignature((string) $rawBody, $signatureHeader)
            : $this->gateway->verifyWebhookSignature($payload);

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $gatewayOrderId = $payload['order_id']
            ?? $payload['history_id']
            ?? $data['history_id']
            ?? $payload['transaction_id']
            ?? $data['transaction_id']
            ?? null;
        $eventId = $payload['transaction_id']
            ?? $data['transaction_id']
            ?? $payload['history_id']
            ?? $data['history_id']
            ?? null;

        return PaymentWebhookLog::query()->create([
            'gateway' => $this->gateway->name(),
            'gateway_order_id' => $gatewayOrderId !== null ? (string) $gatewayOrderId : null,
            'event_id' => $eventId !== null ? (string) $eventId : null,
            'signature_valid' => $signatureValid,
            'processed' => false,
            'payload' => $payload,
            'received_at' => now(),
        ]);
    }

    /**
     * Process a verified webhook log idempotently with gateway re-verification.
     */
    public function processWebhookLog(PaymentWebhookLog $webhookLog): void
    {
        if (! $webhookLog->signature_valid) {
            $webhookLog->update(['processing_error' => 'Invalid webhook signature']);

            return;
        }

        if ($webhookLog->processed) {
            return;
        }

        $gatewayOrderId = $webhookLog->gateway_order_id;
        if (! $gatewayOrderId) {
            $webhookLog->update(['processing_error' => 'Missing gateway_order_id']);

            return;
        }

        try {
            $verifiedStatus = $this->gateway->fetchTransactionStatus($gatewayOrderId);

            DB::transaction(function () use ($webhookLog, $gatewayOrderId, $verifiedStatus): void {
                $payment = Payment::query()
                    ->lockForUpdate()
                    ->where('gateway_order_id', $gatewayOrderId)
                    ->first();

                if (! $payment) {
                    $webhookLog->update(['processing_error' => "Payment {$gatewayOrderId} not found"]);

                    return;
                }

                $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

                $expectedAmount = $this->resolveExpectedAmount($order, $payment);
                if ($verifiedStatus->grossAmount !== $expectedAmount) {
                    Log::warning('Payment webhook gross amount mismatch', [
                        'order_number' => $order->order_number,
                        'expected' => $expectedAmount,
                        'received' => $verifiedStatus->grossAmount,
                    ]);
                    $webhookLog->update(['processing_error' => 'Gross amount mismatch']);

                    return;
                }

                // Idempotency: if payment already paid and incoming status is paid, do nothing.
                if ($payment->status === PaymentStatus::Paid && $verifiedStatus->status === PaymentStatus::Paid) {
                    $webhookLog->update(['processed' => true, 'processing_error' => null]);

                    return;
                }

                $payment->update([
                    'status' => $verifiedStatus->status,
                    'payment_method' => $verifiedStatus->paymentType ?? $payment->payment_method,
                    'paid_at' => $verifiedStatus->status === PaymentStatus::Paid ? ($payment->paid_at ?? now()) : $payment->paid_at,
                    'raw_response' => $verifiedStatus->rawResponse,
                ]);

                $this->applyOrderTransition($order, $verifiedStatus->status);

                $webhookLog->update([
                    'processed' => true,
                    'processing_error' => null,
                ]);
            });
        } catch (Throwable $e) {
            $webhookLog->update(['processing_error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function applyOrderTransition(Order $order, PaymentStatus $paymentStatus): void
    {
        if ($paymentStatus === PaymentStatus::Paid && $order->status === OrderStatus::WaitingPayment) {
            $fromStatus = $order->status;
            $order->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => OrderStatus::Paid,
                'notes' => 'Pembayaran terkonfirmasi via payment gateway',
                'created_at' => now(),
            ]);

            $this->stockReservationService->markUnitsAsSold($order);

            foreach ($order->items as $item) {
                Product::query()->whereKey($item->product_id)->increment('sales_count', $item->quantity);
            }

            $this->transactionalMailService->sendOrderPaid($order->fresh(['items', 'user']));

            return;
        }

        if (in_array($paymentStatus, [PaymentStatus::Expired, PaymentStatus::Failed], true)
            && $order->status === OrderStatus::WaitingPayment) {
            $fromStatus = $order->status;
            $reason = $paymentStatus === PaymentStatus::Expired
                ? 'Pesanan dibatalkan otomatis karena pembayaran kedaluwarsa'
                : 'Pesanan dibatalkan karena pembayaran gagal';
            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => OrderStatus::Cancelled,
                'notes' => $reason,
                'created_at' => now(),
            ]);

            $this->stockReservationService->releaseOrderReservations($order, $paymentStatus->value);

            $this->transactionalMailService->sendOrderCancelled($order->fresh(['items', 'user']), $reason);
        }
    }

    public function reconcilePayment(Payment $payment): bool
    {
        $status = $this->gateway->fetchTransactionStatus($payment->gateway_order_id);
        if ($status->status === PaymentStatus::Pending) {
            return false;
        }

        return DB::transaction(function () use ($payment, $status): bool {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status !== PaymentStatus::Pending) {
                return false;
            }

            $order = $lockedPayment->order()->lockForUpdate()->firstOrFail();
            $expectedAmount = $this->resolveExpectedAmount($order, $lockedPayment);
            if ($status->grossAmount !== $expectedAmount) {
                return false;
            }

            $lockedPayment->update([
                'status' => $status->status,
                'payment_method' => $status->paymentType ?? $lockedPayment->payment_method,
                'paid_at' => $status->status === PaymentStatus::Paid ? ($lockedPayment->paid_at ?? now()) : $lockedPayment->paid_at,
                'raw_response' => $status->rawResponse,
            ]);

            $this->applyOrderTransition($order, $status->status);

            return true;
        });
    }

    public function resolveExpectedAmount(Order $order, Payment $payment): int
    {
        if ($payment->gateway === 'qrisly') {
            $raw = is_array($payment->raw_response) ? $payment->raw_response : [];
            $data = is_array($raw['data'] ?? null) ? $raw['data'] : $raw;
            $finalAmount = isset($data['final_amount']) ? (int) $data['final_amount'] : null;

            if ($finalAmount !== null && $finalAmount >= $order->grand_total) {
                return $finalAmount;
            }
        }

        return $order->grand_total;
    }
}
