<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payment\PaymentWebhookService;
use Illuminate\Console\Command;
use Throwable;

class ReconcilePendingPaymentsCommand extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Cocokkan status pembayaran pending dengan API payment gateway.';

    public function handle(PaymentWebhookService $webhookService): int
    {
        $pendingPayments = Payment::query()
            ->with('order')
            ->where('status', PaymentStatus::Pending->value)
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::WaitingPayment->value))
            ->get();

        $updated = 0;
        foreach ($pendingPayments as $payment) {
            try {
                if ($webhookService->reconcilePayment($payment)) {
                    $updated++;
                }
            } catch (Throwable $e) {
                $this->warn("Failed reconciling {$payment->gateway_order_id}: {$e->getMessage()}");
            }
        }

        $this->info("Reconciled {$updated} payment(s).");

        return self::SUCCESS;
    }
}
