<?php

namespace App\Models;

use App\Enums\MarketingContentStatus;
use App\Enums\MarketingPublicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MarketingContent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'author_id',
        'title',
        'category',
        'idea_description',
        'caption',
        'hashtags',
        'status',
        'publication_status',
        'target_date',
        'scheduled_at',
        'published_at',
        'tebar_post_id',
        'tebar_status',
        'last_error',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => MarketingContentStatus::class,
            'publication_status' => MarketingPublicationStatus::class,
            'target_date' => 'datetime',
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'sort_order' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(MarketingContentMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function platforms(): HasMany
    {
        return $this->hasMany(MarketingContentPlatform::class);
    }

    public function publications(): HasMany
    {
        return $this->hasMany(MarketingPublication::class)->latest('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(MarketingActivityLog::class)->latest('created_at')->latest('id');
    }

    public function fullCaption(): string
    {
        $caption = trim((string) $this->caption);
        $hashtags = trim((string) $this->hashtags);

        if ($caption === '') {
            return $hashtags;
        }

        if ($hashtags === '') {
            return $caption;
        }

        return $caption."\n\n".$hashtags;
    }
}
