<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Inventory\StockReservationService;
use App\Services\Notification\TransactionalMailService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ManualPaymentService
{
    public function __construct(
        private readonly StockReservationService $stockReservationService,
        private readonly TransactionalMailService $transactionalMailService,
    ) {}

    /**
     * Store or replace the customer's manual payment proof image.
     */
    public function uploadProof(Order $order, UploadedFile $file, ?string $senderName = null): Payment
    {
        $path = $file->store("payment-proofs/{$order->order_number}", 'public');

        if (! is_string($path) || $path === '') {
            throw new DomainException('Gagal menyimpan file bukti pembayaran.');
        }

        try {
            return DB::transaction(function () use ($order, $path, $senderName): Payment {
                $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
                if ($lockedOrder->status !== OrderStatus::WaitingPayment) {
                    throw new DomainException('Bukti pembayaran hanya dapat diunggah untuk pesanan yang menunggu pembayaran.');
                }

                $payment = $lockedOrder->payments()->lockForUpdate()->latest('id')->first();
                if (! $payment || $payment->gateway !== 'manual' || $payment->status !== PaymentStatus::Pending) {
                    throw new DomainException('Pesanan ini tidak menggunakan pembayaran transfer manual yang aktif.');
                }

                $oldPath = $payment->proof_path;

                $payment->update([
                    'proof_path' => $path,
                    'proof_uploaded_at' => now(),
                    'sender_name' => filled($senderName) ? trim($senderName) : $payment->sender_name,
                    'rejection_reason' => null,
                ]);

                if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $path) {
                    Storage::disk('public')->delete($oldPath);
                }

                return $payment->fresh();
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    /**
     * Confirm a manual transfer payment and transition the order to Paid.
     */
    public function confirmPayment(Order $order, ?User $actor = null): void
    {
        $paidOrder = DB::transaction(function () use ($order, $actor): Order {
            $lockedOrder = Order::query()->lockForUpdate()->with('items')->findOrFail($order->id);
            if ($lockedOrder->status !== OrderStatus::WaitingPayment) {
                throw new DomainException('Pesanan tidak dalam status menunggu pembayaran.');
            }

            $payment = $lockedOrder->payments()->lockForUpdate()->latest('id')->first();
            if (! $payment || $payment->gateway !== 'manual' || $payment->status !== PaymentStatus::Pending) {
                throw new DomainException('Pembayaran manual tidak ditemukan atau sudah diproses.');
            }

            $now = now();

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $payment->paid_at ?? $now,
                'verified_by' => $actor?->id,
                'verified_at' => $now,
                'rejection_reason' => null,
            ]);

            $lockedOrder->update([
                'status' => OrderStatus::Paid,
                'paid_at' => $now,
            ]);

            OrderStatusHistory::query()->create([
                'order_id' => $lockedOrder->id,
                'actor_id' => $actor?->id,
                'from_status' => OrderStatus::WaitingPayment,
                'to_status' => OrderStatus::Paid,
                'notes' => 'Pembayaran transfer manual dikonfirmasi oleh admin',
                'created_at' => $now,
            ]);

            $this->stockReservationService->markUnitsAsSold($lockedOrder);

            foreach ($lockedOrder->items as $item) {
                Product::query()->whereKey($item->product_id)->increment('sales_count', $item->quantity);
            }

            return $lockedOrder->fresh(['items', 'user']);
        });

        $this->transactionalMailService->sendOrderPaid($paidOrder);
    }

    /**
     * Reject a submitted manual payment proof so the customer can re-upload.
     */
    public function rejectProof(Order $order, string $reason, ?User $actor = null): void
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('Alasan penolakan wajib diisi.');
        }

        DB::transaction(function () use ($order, $trimmedReason, $actor): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($lockedOrder->status !== OrderStatus::WaitingPayment) {
                throw new DomainException('Pesanan tidak dalam status menunggu pembayaran.');
            }

            $payment = $lockedOrder->payments()->lockForUpdate()->latest('id')->first();
            if (! $payment || $payment->gateway !== 'manual' || $payment->status !== PaymentStatus::Pending) {
                throw new DomainException('Pembayaran manual tidak ditemukan atau sudah diproses.');
            }

            $payment->update([
                'verified_by' => $actor?->id,
                'verified_at' => now(),
                'rejection_reason' => $trimmedReason,
            ]);
        });
    }
}
