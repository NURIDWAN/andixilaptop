<?php

namespace App\Console\Commands;

use App\Enums\MarketingContentStatus;
use App\Enums\MarketingPublicationStatus;
use App\Models\MarketingContent;
use App\Services\Marketing\MarketingPublicationService;
use App\Services\Marketing\TebarApiClient;
use Illuminate\Console\Command;
use Throwable;

class SyncMarketingPublicationsCommand extends Command
{
    protected $signature = 'marketing:sync-publications';

    protected $description = 'Synchronize scheduled and processing marketing publications with Tebar API';

    public function handle(TebarApiClient $tebarClient, MarketingPublicationService $publicationService): int
    {
        if (! $tebarClient->isConfigured()) {
            return self::SUCCESS;
        }

        $contents = MarketingContent::query()
            ->whereNotNull('tebar_post_id')
            ->where(function ($query): void {
                $query->where('status', MarketingContentStatus::Scheduled)
                    ->orWhere('publication_status', MarketingPublicationStatus::Processing);
            })
            ->limit(25)
            ->get();

        foreach ($contents as $content) {
            try {
                $publicationService->syncPostStatus($content);
            } catch (Throwable $e) {
                $this->warn("Failed syncing content #{$content->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
