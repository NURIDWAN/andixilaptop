<?php

namespace App\Services\Marketing;

use App\Enums\MarketingContentStatus;
use App\Enums\MarketingPublicationStatus;
use App\Models\MarketingContent;
use App\Models\MarketingPublication;
use App\Models\SocialAccount;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MarketingPublicationService
{
    public const MAX_RETRIES = 3;

    public function __construct(
        private readonly TebarApiClient $tebarClient,
        private readonly MarketingContentService $contentService,
    ) {}

    /**
     * Sync connected social media accounts from Tebar API (/v1/accounts).
     */
    public function syncSocialAccounts(): int
    {
        $accounts = $this->tebarClient->listAccounts();
        $count = 0;

        foreach ($accounts as $item) {
            $externalId = (string) ($item['id'] ?? '');
            if ($externalId === '') {
                continue;
            }

            SocialAccount::query()->updateOrCreate(
                ['external_id' => $externalId],
                [
                    'provider' => 'tebar',
                    'profile_id' => isset($item['profile_id']) ? (string) $item['profile_id'] : null,
                    'platform' => (string) ($item['platform'] ?? 'unknown'),
                    'username' => isset($item['username']) ? Str::limit((string) $item['username'], 120, '') : null,
                    'display_name' => isset($item['display_name']) ? Str::limit((string) $item['display_name'], 150, '') : null,
                    'avatar_url' => isset($item['avatar_url']) ? (string) $item['avatar_url'] : null,
                    'status' => (string) ($item['status'] ?? 'active'),
                    'expired_reason' => isset($item['expired_reason']) ? Str::limit((string) $item['expired_reason'], 255, '') : null,
                    'expired_at' => filled($item['expired_at'] ?? null) ? Carbon::parse((string) $item['expired_at']) : null,
                    'token_expires_at' => filled($item['token_expires_at'] ?? null) ? Carbon::parse((string) $item['token_expires_at']) : null,
                    'permission_issues' => is_array($item['permission_issues'] ?? null) ? $item['permission_issues'] : null,
                    'raw_payload' => $item,
                    'last_synced_at' => now(),
                ],
            );

            $count++;
        }

        return $count;
    }

    /**
     * Schedule or immediately publish a content item via Tebar API.
     */
    public function scheduleOrPublish(
        MarketingContent $content,
        bool $publishNow = false,
        ?User $actor = null,
    ): MarketingContent {
        $this->contentService->validateForPlatforms($content);

        if (! $publishNow && ($content->scheduled_at === null || $content->scheduled_at->isPast())) {
            throw new DomainException('Waktu jadwal harus berada di masa depan.');
        }

        DB::transaction(function () use ($content): void {
            $locked = MarketingContent::query()->lockForUpdate()->with('platforms')->findOrFail($content->id);
            if ($locked->publication_status === MarketingPublicationStatus::Processing) {
                throw new DomainException('Konten sedang dalam proses publikasi.');
            }

            if ($locked->publication_status === MarketingPublicationStatus::Success && filled($locked->tebar_post_id)) {
                throw new DomainException('Konten sudah berhasil dipublikasikan ke Tebar.');
            }

            $locked->update([
                'publication_status' => MarketingPublicationStatus::Processing,
                'last_error' => null,
            ]);

            foreach ($locked->platforms as $platformRecord) {
                MarketingPublication::query()->updateOrCreate(
                    [
                        'marketing_content_id' => $locked->id,
                        'social_account_id' => $platformRecord->social_account_id,
                    ],
                    [
                        'marketing_content_platform_id' => $platformRecord->id,
                        'platform' => $platformRecord->platform,
                        'status' => MarketingPublicationStatus::Processing,
                        'scheduled_at' => $locked->scheduled_at,
                    ],
                );
            }
        });

        $content->refresh()->load(['media', 'platforms.socialAccount']);

        try {
            $mediaMap = $this->ensureMediaUploaded($content);
            $allTebarMediaIds = array_values($mediaMap);

            $payload = [
                'content' => $content->fullCaption(),
                'media_ids' => $allTebarMediaIds,
                'targets' => $content->platforms->map(static function ($platform) use ($content, $mediaMap): array {
                    $target = [
                        'account_id' => $platform->socialAccount->external_id,
                        'content' => $platform->effectiveCaption($content),
                    ];

                    if (is_array($platform->media_ids) && $platform->media_ids !== []) {
                        $targetMediaIds = array_values(array_filter(array_map(
                            static fn ($localId): ?string => $mediaMap[(int) $localId] ?? null,
                            $platform->media_ids,
                        )));
                        if ($targetMediaIds !== []) {
                            $target['media_ids'] = $targetMediaIds;
                        }
                    }

                    if (is_array($platform->options) && $platform->options !== []) {
                        $target['options'] = $platform->options;
                    }

                    return $target;
                })->values()->all(),
            ];

            if (! $publishNow && $content->scheduled_at !== null) {
                $payload['scheduled_at'] = $content->scheduled_at->toIso8601String();
            }

            if (filled($content->tebar_post_id) && ! $publishNow) {
                $response = $this->tebarClient->updatePost((string) $content->tebar_post_id, $payload);
            } else {
                $response = $this->tebarClient->createPost($payload);
            }

            $this->applyTebarPostResponse($content, $response, $payload, $publishNow, $actor, true);

            return $content->fresh(['media', 'platforms.socialAccount', 'publications.socialAccount', 'activityLogs.actor']);
        } catch (Throwable $e) {
            DB::transaction(function () use ($content, $e, $actor): void {
                $content->update([
                    'publication_status' => MarketingPublicationStatus::Failed,
                    'last_error' => $e->getMessage(),
                ]);

                $content->publications()
                    ->where('status', MarketingPublicationStatus::Processing->value)
                    ->update([
                        'status' => MarketingPublicationStatus::Failed,
                        'error_message' => $e->getMessage(),
                    ]);

                $this->contentService->logActivity(
                    content: $content,
                    action: 'publish_failed',
                    description: 'Gagal mengirim ke Tebar: '.$e->getMessage(),
                    newValue: MarketingPublicationStatus::Failed->value,
                    actor: $actor,
                );
            });

            throw $e;
        }
    }

    public function cancelSchedule(MarketingContent $content, ?User $actor = null): MarketingContent
    {
        if (filled($content->tebar_post_id)) {
            $this->tebarClient->cancelPost((string) $content->tebar_post_id);
        }

        DB::transaction(function () use ($content, $actor): void {
            $oldStatus = $content->status->value;

            $content->publications()
                ->whereIn('status', [
                    MarketingPublicationStatus::Pending->value,
                    MarketingPublicationStatus::Processing->value,
                    MarketingPublicationStatus::Submitted->value,
                ])
                ->update(['status' => MarketingPublicationStatus::Cancelled]);

            $content->update([
                'status' => MarketingContentStatus::Draft,
                'publication_status' => MarketingPublicationStatus::Cancelled,
                'scheduled_at' => null,
                'tebar_status' => 'canceled',
            ]);

            $this->contentService->logActivity(
                content: $content,
                action: 'schedule_cancelled',
                description: 'Jadwal publikasi dibatalkan dan dikembalikan ke Draft',
                oldValue: $oldStatus,
                newValue: MarketingContentStatus::Draft->value,
                actor: $actor,
            );
        });

        return $content->fresh(['media', 'platforms.socialAccount', 'publications.socialAccount', 'activityLogs.actor']);
    }

    /**
     * Safely retry failed targets with status pre-check and retry limit.
     */
    public function retryFailed(MarketingContent $content, ?User $actor = null): MarketingContent
    {
        $failedPubs = $content->publications()
            ->where('status', MarketingPublicationStatus::Failed->value)
            ->get();

        if ($failedPubs->isNotEmpty() && $failedPubs->every(fn (MarketingPublication $p): bool => $p->attempt_count >= self::MAX_RETRIES)) {
            throw new DomainException('Batas maksimal percobaan ulang ('.self::MAX_RETRIES.'x) telah tercapai.');
        }

        if (filled($content->tebar_post_id)) {
            $latest = $this->syncPostStatus($content);
            $stillFailed = $latest->publications()
                ->where('status', MarketingPublicationStatus::Failed->value)
                ->exists();

            if (! $stillFailed) {
                return $latest;
            }

            $response = $this->tebarClient->retryPost((string) $latest->tebar_post_id);
            $this->applyTebarPostResponse($latest, $response, [], true, $actor, true);

            return $latest->fresh(['media', 'platforms.socialAccount', 'publications.socialAccount', 'activityLogs.actor']);
        }

        return $this->scheduleOrPublish($content, true, $actor);
    }

    public function syncPostStatus(MarketingContent $content): MarketingContent
    {
        if (! filled($content->tebar_post_id)) {
            return $content;
        }

        $response = $this->tebarClient->getPost((string) $content->tebar_post_id);
        $this->applyTebarPostResponse($content, $response, [], $content->status === MarketingContentStatus::Published, null, false);

        return $content->fresh(['media', 'platforms.socialAccount', 'publications.socialAccount', 'activityLogs.actor']);
    }

    /**
     * @param  array<string, mixed>  $response
     * @param  array<string, mixed>  $requestPayload
     */
    public function applyTebarPostResponse(
        MarketingContent $content,
        array $response,
        array $requestPayload = [],
        bool $publishNow = false,
        ?User $actor = null,
        bool $isSubmissionAttempt = false,
    ): void {
        $tebarPostId = (string) ($response['id'] ?? $content->tebar_post_id ?? '');
        $tebarStatus = (string) ($response['status'] ?? '');
        $targets = is_array($response['targets'] ?? null) ? $response['targets'] : [];

        DB::transaction(function () use ($content, $tebarPostId, $tebarStatus, $targets, $requestPayload, $response, $publishNow, $actor, $isSubmissionAttempt): void {
            $content->loadMissing('platforms.socialAccount');

            $errors = [];
            $successCount = 0;
            $failedCount = 0;

            foreach ($targets as $target) {
                $accountUuid = (string) ($target['account_id'] ?? '');
                $platformRecord = $content->platforms->first(
                    fn ($p): bool => $p->socialAccount?->external_id === $accountUuid,
                );

                $targetStatus = (string) ($target['status'] ?? 'pending');
                $mappedStatus = match ($targetStatus) {
                    'published' => MarketingPublicationStatus::Success,
                    'failed' => MarketingPublicationStatus::Failed,
                    'canceled' => MarketingPublicationStatus::Cancelled,
                    'publishing' => MarketingPublicationStatus::Processing,
                    'pending' => $isSubmissionAttempt || $tebarStatus === 'scheduled'
                        ? MarketingPublicationStatus::Submitted
                        : MarketingPublicationStatus::Pending,
                    default => MarketingPublicationStatus::Submitted,
                };

                if ($mappedStatus === MarketingPublicationStatus::Success) {
                    $successCount++;
                } elseif ($mappedStatus === MarketingPublicationStatus::Failed) {
                    $failedCount++;
                    $errMsg = (string) ($target['error_message'] ?? $target['error_code'] ?? 'Publikasi gagal');
                    $errors[] = strtoupper((string) ($target['platform'] ?? 'platform')).': '.$errMsg;
                }

                $existingPub = MarketingPublication::query()
                    ->where('marketing_content_id', $content->id)
                    ->where('social_account_id', $platformRecord?->social_account_id)
                    ->first();

                $pub = MarketingPublication::query()->updateOrCreate(
                    [
                        'marketing_content_id' => $content->id,
                        'social_account_id' => $platformRecord?->social_account_id,
                    ],
                    [
                        'marketing_content_platform_id' => $platformRecord?->id,
                        'platform' => (string) ($target['platform'] ?? $platformRecord?->platform ?? 'unknown'),
                        'status' => $mappedStatus,
                        'tebar_post_id' => $tebarPostId !== '' ? $tebarPostId : null,
                        'tebar_target_id' => isset($target['id']) ? (string) $target['id'] : null,
                        'platform_post_id' => isset($target['platform_post_id']) ? (string) $target['platform_post_id'] : null,
                        'permalink' => isset($target['permalink']) ? (string) $target['permalink'] : null,
                        'error_code' => isset($target['error_code']) ? (string) $target['error_code'] : null,
                        'error_message' => isset($target['error_message']) ? (string) $target['error_message'] : null,
                        'scheduled_at' => $content->scheduled_at,
                        'submitted_at' => $existingPub?->submitted_at ?? ($isSubmissionAttempt ? now() : null),
                        'published_at' => filled($target['published_at'] ?? null)
                            ? Carbon::parse((string) $target['published_at'])
                            : ($mappedStatus === MarketingPublicationStatus::Success ? ($existingPub?->published_at ?? now()) : null),
                        'request_payload' => $requestPayload !== [] ? $requestPayload : ($existingPub?->request_payload),
                        'response_payload' => $response,
                    ],
                );

                if ($isSubmissionAttempt) {
                    $pub->increment('attempt_count');
                }
            }

            $overallPubStatus = match ($tebarStatus) {
                'published' => MarketingPublicationStatus::Success,
                'failed', 'partial' => MarketingPublicationStatus::Failed,
                'canceled' => MarketingPublicationStatus::Cancelled,
                'publishing' => MarketingPublicationStatus::Processing,
                'scheduled' => MarketingPublicationStatus::Submitted,
                default => ($successCount > 0 && $failedCount === 0)
                    ? MarketingPublicationStatus::Success
                    : ($failedCount > 0 ? MarketingPublicationStatus::Failed : MarketingPublicationStatus::Submitted),
            };

            $workflowStatus = match ($tebarStatus) {
                'published', 'partial' => MarketingContentStatus::Published,
                'scheduled' => MarketingContentStatus::Scheduled,
                'canceled' => MarketingContentStatus::Draft,
                default => ($publishNow && $content->status === MarketingContentStatus::Published)
                    ? MarketingContentStatus::Published
                    : ($content->scheduled_at ? MarketingContentStatus::Scheduled : MarketingContentStatus::Draft),
            };

            $oldPubStatus = $content->publication_status->value;
            $content->update([
                'status' => $workflowStatus,
                'publication_status' => $overallPubStatus,
                'tebar_post_id' => $tebarPostId !== '' ? $tebarPostId : $content->tebar_post_id,
                'tebar_status' => $tebarStatus !== '' ? $tebarStatus : $content->tebar_status,
                'published_at' => $overallPubStatus === MarketingPublicationStatus::Success
                    ? ($content->published_at ?? now())
                    : $content->published_at,
                'last_error' => $errors !== [] ? implode(' | ', $errors) : null,
            ]);

            if ($isSubmissionAttempt || $oldPubStatus !== $overallPubStatus->value) {
                $action = match ($overallPubStatus) {
                    MarketingPublicationStatus::Success => 'publish_success',
                    MarketingPublicationStatus::Failed => 'publish_failed',
                    MarketingPublicationStatus::Submitted => $publishNow ? 'publish_submitted' : 'scheduled',
                    default => 'publish_processing',
                };

                $description = match ($action) {
                    'publish_success' => 'Konten berhasil dipublikasikan melalui Tebar',
                    'publish_failed' => 'Publikasi gagal: '.($content->last_error ?: 'Periksa log target'),
                    'publish_submitted' => 'Permintaan publikasi diterima oleh Tebar (menunggu konfirmasi platform)',
                    'scheduled' => 'Konten dijadwalkan di Tebar untuk '.$content->scheduled_at?->format('d M Y H:i'),
                    default => 'Publikasi sedang diproses oleh Tebar',
                };

                $this->contentService->logActivity(
                    content: $content,
                    action: $action,
                    description: $description,
                    oldValue: $oldPubStatus,
                    newValue: $overallPubStatus->value,
                    properties: ['tebar_post_id' => $tebarPostId, 'tebar_status' => $tebarStatus],
                    actor: $actor,
                );
            }
        });
    }

    /**
     * Upload content media files to Tebar and return [local_media_id => tebar_media_id].
     *
     * @return array<int, string>
     */
    private function ensureMediaUploaded(MarketingContent $content): array
    {
        $mediaMap = [];
        $disk = Storage::disk('public');

        foreach ($content->media as $media) {
            if (filled($media->tebar_media_id)) {
                $mediaMap[$media->id] = (string) $media->tebar_media_id;

                continue;
            }

            $absolutePath = $disk->path($media->file_path);
            $uploaded = $this->tebarClient->uploadMedia(
                absolutePath: $absolutePath,
                originalName: $media->original_name ?: basename($media->file_path),
            );

            $tebarMediaId = (string) ($uploaded['id'] ?? '');
            if ($tebarMediaId === '') {
                throw new DomainException('Tebar tidak mengembalikan ID media setelah unggah.');
            }

            $media->update([
                'tebar_media_id' => $tebarMediaId,
                'tebar_status' => (string) ($uploaded['status'] ?? 'ready'),
            ]);

            $mediaMap[$media->id] = $tebarMediaId;
        }

        return $mediaMap;
    }
}
