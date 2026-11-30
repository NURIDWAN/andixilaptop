<?php

namespace App\Models;

use App\Enums\MarketingPublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarketingPublication extends Model
{
    protected $fillable = [
        'marketing_content_id',
        'social_account_id',
        'marketing_content_platform_id',
        'platform',
        'status',
        'tebar_post_id',
        'tebar_target_id',
        'platform_post_id',
        'permalink',
        'error_code',
        'error_message',
        'attempt_count',
        'scheduled_at',
        'submitted_at',
        'published_at',
        'request_payload',
        'response_payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => MarketingPublicationStatus::class,
            'attempt_count' => 'integer',
            'scheduled_at' => 'datetime',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'request_payload' => 'array',
            'response_payload' => 'array',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(MarketingContent::class, 'marketing_content_id');
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class);
    }

    public function contentPlatform(): BelongsTo
    {
        return $this->belongsTo(MarketingContentPlatform::class, 'marketing_content_platform_id');
    }
}
