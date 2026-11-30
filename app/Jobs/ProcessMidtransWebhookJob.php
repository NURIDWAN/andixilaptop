<?php

namespace App\Jobs;

use App\Models\PaymentWebhookLog;
use App\Services\Payment\PaymentWebhookService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessMidtransWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public readonly int $webhookLogId,
    ) {}

    public function handle(PaymentWebhookService $webhookService): void
    {
        $log = PaymentWebhookLog::query()->find($this->webhookLogId);
        if (! $log) {
            return;
        }

        $webhookService->processWebhookLog($log);
    }
}
