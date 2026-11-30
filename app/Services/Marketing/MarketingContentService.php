<?php

namespace App\Services\Marketing;

use App\Enums\MarketingContentStatus;
use App\Enums\MarketingPublicationStatus;
use App\Models\MarketingActivityLog;
use App\Models\MarketingContent;
use App\Models\MarketingContentMedia;
use App\Models\SocialAccount;
use App\Models\User;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MarketingContentService
{
    /**
     * @param  array{
     *   title: string,
     *   category?: ?string,
     *   idea_description?: ?string,
     *   caption?: ?string,
     *   hashtags?: ?string,
     *   status?: string,
     *   target_date?: ?string,
     *   scheduled_at?: ?string,
     *   social_account_ids?: list<int>,
     *   platform_configs?: array<int|string, array{custom_caption?: ?string, custom_hashtags?: ?string, media_ids?: list<int>}>,
     *   media_files?: list<array{file_path: string, original_name?: ?string, mime_type?: ?string, media_type?: string, size_bytes?: ?int}>,
     * }  $data
     */
    public function create(array $data, ?User $actor = null): MarketingContent
    {
        return DB::transaction(function () use ($data, $actor): MarketingContent {
            $status = MarketingContentStatus::tryFrom((string) ($data['status'] ?? 'idea'))
                ?? MarketingContentStatus::Idea;

            $nextOrder = (int) (MarketingContent::query()
                ->where('status', $status->value)
                ->max('sort_order') ?? -1) + 1;

            $content = MarketingContent::query()->create([
                'author_id' => $actor?->id,
                'title' => trim((string) $data['title']),
                'category' => filled($data['category'] ?? null) ? trim((string) $data['category']) : null,
                'idea_description' => $data['idea_description'] ?? null,
                'caption' => $data['caption'] ?? null,
                'hashtags' => $data['hashtags'] ?? null,
                'status' => $status,
                'publication_status' => MarketingPublicationStatus::Pending,
                'target_date' => filled($data['target_date'] ?? null) ? Carbon::parse((string) $data['target_date']) : null,
                'scheduled_at' => filled($data['scheduled_at'] ?? null) ? Carbon::parse((string) $data['scheduled_at']) : null,
                'sort_order' => $nextOrder,
            ]);

            $this->attachMediaFiles($content, $data['media_files'] ?? []);
            $this->syncPlatforms($content, $data['social_account_ids'] ?? [], $data['platform_configs'] ?? []);

            $this->logActivity(
                content: $content,
                action: 'created',
                description: "Konten dibuat di kolom {$status->getLabel()}",
                oldValue: null,
                newValue: $status->value,
                properties: ['status' => $status->value],
                actor: $actor,
            );

            return $content->load(['media', 'platforms.socialAccount', 'publications', 'activityLogs.actor']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(MarketingContent $content, array $data, ?User $actor = null): MarketingContent
    {
        return DB::transaction(function () use ($content, $data, $actor): MarketingContent {
            $oldStatus = $content->status;
            $oldSchedule = $content->scheduled_at?->toIso8601String();

            $newStatus = isset($data['status'])
                ? (MarketingContentStatus::tryFrom((string) $data['status']) ?? $oldStatus)
                : $oldStatus;

            $newSchedule = array_key_exists('scheduled_at', $data)
                ? (filled($data['scheduled_at']) ? Carbon::parse((string) $data['scheduled_at']) : null)
                : $content->scheduled_at;

            $content->update([
                'title' => isset($data['title']) ? trim((string) $data['title']) : $content->title,
                'category' => array_key_exists('category', $data)
                    ? (filled($data['category']) ? trim((string) $data['category']) : null)
                    : $content->category,
                'idea_description' => array_key_exists('idea_description', $data) ? $data['idea_description'] : $content->idea_description,
                'caption' => array_key_exists('caption', $data) ? $data['caption'] : $content->caption,
                'hashtags' => array_key_exists('hashtags', $data) ? $data['hashtags'] : $content->hashtags,
                'status' => $newStatus,
                'target_date' => array_key_exists('target_date', $data)
                    ? (filled($data['target_date']) ? Carbon::parse((string) $data['target_date']) : null)
                    : $content->target_date,
                'scheduled_at' => $newSchedule,
            ]);

            if (! empty($data['media_files'])) {
                $this->attachMediaFiles($content, (array) $data['media_files']);
            }

            if (array_key_exists('social_account_ids', $data)) {
                $this->syncPlatforms(
                    $content,
                    (array) $data['social_account_ids'],
                    (array) ($data['platform_configs'] ?? []),
                );
            }

            if ($oldStatus !== $newStatus) {
                $this->logActivity(
                    content: $content,
                    action: 'status_changed',
                    description: "Status berubah dari {$oldStatus->getLabel()} ke {$newStatus->getLabel()}",
                    oldValue: $oldStatus->value,
                    newValue: $newStatus->value,
                    properties: ['from' => $oldStatus->value, 'to' => $newStatus->value],
                    actor: $actor,
                );
            } elseif ($oldSchedule !== $newSchedule?->toIso8601String()) {
                $this->logActivity(
                    content: $content,
                    action: 'schedule_updated',
                    description: $newSchedule
                        ? 'Jadwal diperbarui ke '.$newSchedule->format('d M Y H:i')
                        : 'Jadwal publikasi dihapus',
                    oldValue: $oldSchedule,
                    newValue: $newSchedule?->toIso8601String(),
                    actor: $actor,
                );
            } else {
                $this->logActivity(
                    content: $content,
                    action: 'updated',
                    description: 'Detail konten diperbarui',
                    actor: $actor,
                );
            }

            return $content->fresh(['media', 'platforms.socialAccount', 'publications', 'activityLogs.actor']);
        });
    }

    /**
     * Validate and apply Kanban drag-and-drop / reorder transitions atomically.
     */
    public function reorderAndMove(
        MarketingContent $content,
        MarketingContentStatus $targetStatus,
        ?int $targetPosition = null,
        ?User $actor = null,
        bool $allowManualPublishTransition = false,
    ): MarketingContent {
        return DB::transaction(function () use ($content, $targetStatus, $targetPosition, $actor, $allowManualPublishTransition): MarketingContent {
            $locked = MarketingContent::query()->lockForUpdate()->findOrFail($content->id);
            $oldStatus = $locked->status;

            if ($oldStatus !== $targetStatus) {
                if ($oldStatus === MarketingContentStatus::Published) {
                    throw new DomainException('Konten yang sudah Published tidak dapat dipindahkan kembali secara manual. Gunakan fitur Duplikasi.');
                }

                if ($targetStatus === MarketingContentStatus::Published && ! $allowManualPublishTransition) {
                    throw new DomainException('Status Published tidak dapat diatur lewat drag & drop. Gunakan tombol Publikasikan Sekarang agar status dikonfirmasi dari Tebar.');
                }

                if ($targetStatus === MarketingContentStatus::Scheduled) {
                    if ($locked->scheduled_at === null) {
                        throw new DomainException('Atur tanggal & jam publikasi terlebih dahulu sebelum memindahkan ke Schedule.');
                    }
                    $this->validateForPlatforms($locked);
                }
            }

            $columnItems = MarketingContent::query()
                ->where('status', $targetStatus->value)
                ->where('id', '!=', $locked->id)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->values();

            $insertAt = $targetPosition !== null
                ? max(0, min($targetPosition, $columnItems->count()))
                : $columnItems->count();

            $orderedIds = $columnItems->pluck('id')->all();
            array_splice($orderedIds, $insertAt, 0, [$locked->id]);

            $locked->update(['status' => $targetStatus]);

            foreach ($orderedIds as $index => $id) {
                MarketingContent::query()
                    ->whereKey($id)
                    ->update(['sort_order' => $index]);
            }

            if ($oldStatus !== $targetStatus) {
                $oldItems = MarketingContent::query()
                    ->where('status', $oldStatus->value)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('id');

                foreach ($oldItems as $index => $id) {
                    MarketingContent::query()
                        ->whereKey($id)
                        ->update(['sort_order' => $index]);
                }

                $this->logActivity(
                    content: $locked,
                    action: 'status_changed',
                    description: "Dipindahkan dari {$oldStatus->getLabel()} ke {$targetStatus->getLabel()}",
                    oldValue: $oldStatus->value,
                    newValue: $targetStatus->value,
                    properties: ['from' => $oldStatus->value, 'to' => $targetStatus->value],
                    actor: $actor,
                );
            } else {
                $this->logActivity(
                    content: $locked,
                    action: 'reordered',
                    description: "Urutan di kolom {$targetStatus->getLabel()} diperbarui",
                    newValue: (string) $insertAt,
                    actor: $actor,
                );
            }

            return $locked->fresh(['media', 'platforms.socialAccount', 'publications', 'activityLogs.actor']);
        });
    }

    public function moveToStatus(
        MarketingContent $content,
        MarketingContentStatus $targetStatus,
        ?User $actor = null,
    ): MarketingContent {
        return $this->reorderAndMove($content, $targetStatus, null, $actor);
    }

    public function duplicate(MarketingContent $content, ?User $actor = null): MarketingContent
    {
        return DB::transaction(function () use ($content, $actor): MarketingContent {
            $content->loadMissing(['media', 'platforms']);

            $nextOrder = (int) (MarketingContent::query()
                ->where('status', MarketingContentStatus::Draft->value)
                ->max('sort_order') ?? -1) + 1;

            $copy = MarketingContent::query()->create([
                'author_id' => $actor?->id ?? $content->author_id,
                'title' => $content->title.' (Salinan)',
                'category' => $content->category,
                'idea_description' => $content->idea_description,
                'caption' => $content->caption,
                'hashtags' => $content->hashtags,
                'status' => MarketingContentStatus::Draft,
                'publication_status' => MarketingPublicationStatus::Pending,
                'target_date' => $content->target_date,
                'scheduled_at' => null,
                'sort_order' => $nextOrder,
            ]);

            $mediaMap = [];
            foreach ($content->media as $media) {
                $newMedia = $copy->media()->create([
                    'file_path' => $media->file_path,
                    'original_name' => $media->original_name,
                    'mime_type' => $media->mime_type,
                    'media_type' => $media->media_type,
                    'size_bytes' => $media->size_bytes,
                    'sort_order' => $media->sort_order,
                ]);
                $mediaMap[$media->id] = $newMedia->id;
            }

            foreach ($content->platforms as $platform) {
                $mappedMediaIds = null;
                if (is_array($platform->media_ids) && $platform->media_ids !== []) {
                    $mappedMediaIds = array_values(array_filter(array_map(
                        static fn ($id): ?int => $mediaMap[(int) $id] ?? null,
                        $platform->media_ids,
                    )));
                }

                $copy->platforms()->create([
                    'social_account_id' => $platform->social_account_id,
                    'platform' => $platform->platform,
                    'custom_caption' => $platform->custom_caption,
                    'custom_hashtags' => $platform->custom_hashtags,
                    'media_ids' => $mappedMediaIds,
                    'options' => $platform->options,
                ]);
            }

            $this->logActivity(
                content: $copy,
                action: 'duplicated',
                description: "Diduplikasi dari konten #{$content->id} ({$content->title})",
                oldValue: (string) $content->id,
                newValue: (string) $copy->id,
                actor: $actor,
            );

            return $copy->load(['media', 'platforms.socialAccount', 'publications', 'activityLogs.actor']);
        });
    }

    public function removeMedia(MarketingContentMedia $media, ?User $actor = null): void
    {
        $content = $media->content;
        $isShared = MarketingContentMedia::query()
            ->where('file_path', $media->file_path)
            ->where('id', '!=', $media->id)
            ->exists();

        if (! $isShared) {
            Storage::disk('public')->delete($media->file_path);
        }

        $media->delete();

        if ($content) {
            $this->logActivity(
                content: $content,
                action: 'media_removed',
                description: 'Media dihapus dari konten',
                actor: $actor,
            );
        }
    }

    public function validateForPlatforms(MarketingContent $content): void
    {
        $content->loadMissing(['platforms.socialAccount', 'media']);

        if ($content->platforms->isEmpty()) {
            throw new DomainException('Pilih minimal satu akun platform media sosial terlebih dahulu.');
        }

        foreach ($content->platforms as $target) {
            $platform = strtolower($target->platform);
            $effectiveCaption = $target->effectiveCaption($content);

            $targetMedia = (is_array($target->media_ids) && $target->media_ids !== [])
                ? $content->media->whereIn('id', array_map('intval', $target->media_ids))
                : $content->media;

            $hasMedia = $targetMedia->isNotEmpty();
            $hasVideo = $targetMedia->contains(fn (MarketingContentMedia $m): bool => $m->media_type === 'video');

            if ($effectiveCaption === '' && ! $hasMedia) {
                throw new DomainException("Platform {$platform} wajib memiliki caption atau minimal satu media.");
            }

            if (mb_strlen($effectiveCaption) > 5000) {
                throw new DomainException("Panjang caption + hashtag untuk {$platform} maksimal 5.000 karakter.");
            }

            if ($platform === 'instagram' && ! $hasMedia) {
                throw new DomainException('Instagram mewajibkan minimal 1 gambar atau video.');
            }

            if ($platform === 'instagram' && mb_strlen($effectiveCaption) > 2200) {
                throw new DomainException('Caption Instagram maksimal 2.200 karakter.');
            }

            if ($platform === 'tiktok' && ! $hasVideo) {
                throw new DomainException('TikTok mewajibkan minimal 1 file video.');
            }

            if ($platform === 'youtube' && ! $hasVideo) {
                throw new DomainException('YouTube mewajibkan minimal 1 file video.');
            }

            if ($platform === 'x' && mb_strlen($effectiveCaption) > 280) {
                throw new DomainException('Caption X (Twitter) maksimal 280 karakter.');
            }
        }
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function logActivity(
        MarketingContent $content,
        string $action,
        string $description,
        ?string $oldValue = null,
        ?string $newValue = null,
        array $properties = [],
        ?User $actor = null,
    ): void {
        MarketingActivityLog::query()->create([
            'marketing_content_id' => $content->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'description' => $description,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'properties' => $properties !== [] ? $properties : null,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  list<int|string>  $accountIds
     * @param  array<int|string, array<string, mixed>>  $platformConfigs
     */
    private function syncPlatforms(MarketingContent $content, array $accountIds, array $platformConfigs = []): void
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($accountIds))));

        $content->platforms()->delete();

        if ($ids === []) {
            return;
        }

        $accounts = SocialAccount::query()->whereIn('id', $ids)->get();
        foreach ($accounts as $account) {
            $cfg = $platformConfigs[$account->id] ?? $platformConfigs[(string) $account->id] ?? [];
            $mediaIds = isset($cfg['media_ids']) && is_array($cfg['media_ids'])
                ? array_values(array_unique(array_map('intval', array_filter($cfg['media_ids']))))
                : null;

            $content->platforms()->create([
                'social_account_id' => $account->id,
                'platform' => $account->platform,
                'custom_caption' => filled($cfg['custom_caption'] ?? null) ? trim((string) $cfg['custom_caption']) : null,
                'custom_hashtags' => filled($cfg['custom_hashtags'] ?? null) ? trim((string) $cfg['custom_hashtags']) : null,
                'media_ids' => ($mediaIds !== null && $mediaIds !== []) ? $mediaIds : null,
                'options' => is_array($cfg['options'] ?? null) ? $cfg['options'] : null,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $files
     */
    private function attachMediaFiles(MarketingContent $content, array $files): void
    {
        $nextOrder = (int) ($content->media()->max('sort_order') ?? 0);

        foreach ($files as $file) {
            $path = (string) ($file['file_path'] ?? '');
            if ($path === '') {
                continue;
            }

            $mime = (string) ($file['mime_type'] ?? '');
            $mediaType = $file['media_type'] ?? (str_starts_with($mime, 'video/') ? 'video' : 'image');

            $content->media()->create([
                'file_path' => $path,
                'original_name' => $file['original_name'] ?? basename($path),
                'mime_type' => $mime ?: null,
                'media_type' => $mediaType,
                'size_bytes' => isset($file['size_bytes']) ? (int) $file['size_bytes'] : null,
                'sort_order' => ++$nextOrder,
            ]);
        }
    }
}
