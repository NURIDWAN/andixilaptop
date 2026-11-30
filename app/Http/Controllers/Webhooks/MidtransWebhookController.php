<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMidtransWebhookJob;
use App\Services\Payment\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentWebhookService $webhookService): JsonResponse
    {
        $payload = $request->all();
        $log = $webhookService->recordIncomingWebhook($payload);

        if (! $log->signature_valid) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        ProcessMidtransWebhookJob::dispatch($log->id);

        return response()->json(['status' => 'ok']);
    }
}
