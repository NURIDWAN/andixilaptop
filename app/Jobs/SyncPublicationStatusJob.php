<?php

namespace App\Jobs;

use App\Models\MarketingContent;
use App\Services\Marketing\MarketingPublicationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncPublicationStatusJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [15, 60, 180];

    public function __construct(
        public readonly int $marketingContentId,
    ) {}

    public function handle(MarketingPublicationService $publicationService): void
    {
        $content = MarketingContent::query()->find($this->marketingContentId);
        if (! $content || ! filled($content->tebar_post_id)) {
            return;
        }

        $publicationService->syncPostStatus($content);
    }
}
