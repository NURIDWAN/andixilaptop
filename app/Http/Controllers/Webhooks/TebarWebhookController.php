<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\MarketingContent;
use App\Models\SocialAccount;
use App\Models\TebarWebhookLog;
use App\Services\Marketing\MarketingPublicationService;
use App\Services\Marketing\TebarApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class TebarWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        TebarApiClient $tebarClient,
        MarketingPublicationService $publicationService,
    ): JsonResponse {
        $rawBody = $request->getContent();
        $signatureHeader = $request->header('X-Tebar-Signature')
            ?? $request->header('X-Signature')
            ?? $request->header('Tebar-Signature');

        $secretConfigured = $tebarClient->resolveWebhookSecret() !== '';
        $signatureValid = $secretConfigured
            ? $tebarClient->verifyWebhookSignature($rawBody, $signatureHeader)
            : true;

        $payload = $request->all();
        $event = (string) ($payload['event'] ?? $payload['type'] ?? '');
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $tebarPostId = isset($data['post_id']) ? (string) $data['post_id'] : (isset($data['id']) && str_starts_with($event, 'post.') ? (string) $data['id'] : null);
        $tebarAccountId = isset($data['account_id']) ? (string) $data['account_id'] : (isset($data['id']) && str_starts_with($event, 'account.') ? (string) $data['id'] : null);

        $alreadyProcessed = TebarWebhookLog::query()
            ->where('processed', true)
            ->where('event', $event !== '' ? $event : null)
            ->where('tebar_post_id', $tebarPostId)
            ->where('tebar_account_id', $tebarAccountId)
            ->where('received_at', '>=', now()->subMinutes(5))
            ->exists();

        $log = TebarWebhookLog::query()->create([
            'event' => $event !== '' ? $event : null,
            'tebar_post_id' => $tebarPostId,
            'tebar_account_id' => $tebarAccountId,
            'signature_valid' => $signatureValid,
            'processed' => false,
            'payload' => $payload,
            'received_at' => now(),
        ]);

        if (! $signatureValid) {
            $log->update(['processing_error' => 'Invalid webhook signature']);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        if ($alreadyProcessed) {
            $log->update(['processed' => true, 'processing_error' => 'Duplicate event ignored (idempotent)']);

            return response()->json(['status' => 'ok', 'duplicate' => true]);
        }

        try {
            if (str_starts_with($event, 'post.') && $tebarPostId !== null) {
                $content = MarketingContent::query()->where('tebar_post_id', $tebarPostId)->first();
                if ($content) {
                    $publicationService->syncPostStatus($content);
                }
            } elseif (str_starts_with($event, 'account.') && $tebarAccountId !== null) {
                $account = SocialAccount::query()->where('external_id', $tebarAccountId)->first();
                if ($account) {
                    $newStatus = match ($event) {
                        'account.expired' => 'expired',
                        'account.disconnected' => 'disconnected',
                        default => 'active',
                    };
                    $account->update([
                        'status' => $newStatus,
                        'expired_at' => $newStatus === 'expired' ? now() : ($newStatus === 'active' ? null : $account->expired_at),
                        'last_synced_at' => now(),
                    ]);
                }
            }

            $log->update(['processed' => true]);
        } catch (Throwable $e) {
            $log->update(['processing_error' => $e->getMessage()]);
        }

        return response()->json(['status' => 'ok']);
    }
}
