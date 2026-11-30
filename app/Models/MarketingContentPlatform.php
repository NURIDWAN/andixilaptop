<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingContentPlatform extends Model
{
    protected $fillable = [
        'marketing_content_id',
        'social_account_id',
        'platform',
        'custom_caption',
        'custom_hashtags',
        'media_ids',
        'options',
    ];

    protected function casts(): array
    {
        return [
            'media_ids' => 'array',
            'options' => 'array',
        ];
    }

    public function effectiveCaption(MarketingContent $fallbackContent): string
    {
        $caption = filled($this->custom_caption) ? trim((string) $this->custom_caption) : trim((string) $fallbackContent->caption);
        $hashtags = filled($this->custom_hashtags) ? trim((string) $this->custom_hashtags) : trim((string) $fallbackContent->hashtags);

        if ($caption === '') {
            return $hashtags;
        }

        if ($hashtags === '') {
            return $caption;
        }

        return $caption."\n\n".$hashtags;
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(MarketingContent::class, 'marketing_content_id');
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }
}
