<?php

namespace App\Jobs;

use App\Models\MarketingContent;
use App\Models\User;
use App\Services\Marketing\MarketingPublicationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PublishMarketingContentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $marketingContentId,
        public readonly bool $publishNow = true,
        public readonly ?int $actorId = null,
    ) {}

    public function handle(MarketingPublicationService $publicationService): void
    {
        $content = MarketingContent::query()->find($this->marketingContentId);
        if (! $content) {
            return;
        }

        $actor = $this->actorId ? User::query()->find($this->actorId) : null;
        $publicationService->scheduleOrPublish($content, $this->publishNow, $actor);
    }
}
