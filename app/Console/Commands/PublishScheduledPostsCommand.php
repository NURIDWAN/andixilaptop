<?php

namespace App\Console\Commands;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\Console\Command;

class PublishScheduledPostsCommand extends Command
{
    protected $signature = 'posts:publish-scheduled';

    protected $description = 'Terbitkan artikel terjadwal yang telah mencapai waktu publikasi.';

    public function handle(): int
    {
        $updated = Post::query()
            ->where('status', PostStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update(['status' => PostStatus::Published->value]);

        $this->info("Published {$updated} scheduled post(s).");

        return self::SUCCESS;
    }
}
