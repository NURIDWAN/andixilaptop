<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMidtransWebhookJob;
use App\Services\Payment\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrislyWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentWebhookService $webhookService): JsonResponse
    {
        $rawBody = $request->getContent();
        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            $payload = $request->all();
        }

        $log = $webhookService->recordIncomingWebhook(
            payload: $payload,
            rawBody: $rawBody,
            signatureHeader: $request->header('X-Callback-Api-Key'),
        );

        if (! $log->signature_valid) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        ProcessMidtransWebhookJob::dispatch($log->id);

        return response()->json(['status' => 'ok']);
    }
}
