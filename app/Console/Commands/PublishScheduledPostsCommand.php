<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Services\Article\ArticleEditor;
use Illuminate\Console\Command;

class PublishScheduledPostsCommand extends Command
{
    protected $signature = 'posts:publish-scheduled';

    protected $description = 'Terbitkan artikel terjadwal yang telah mencapai waktu publikasi.';

    public function handle(): int
    {
        $updated = 0;
        Post::query()
            ->where('status', PostStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->select('id')
            ->chunkById(100, function ($posts) use (&$updated): void {
                foreach ($posts as $post) {
                    $updated += (int) app(ArticleEditor::class)->publishDue($post->id);
                }
            });

        $this->info("Published {$updated} scheduled post(s).");

        return self::SUCCESS;
    }
}
