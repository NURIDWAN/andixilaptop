<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MarketingContentMedia extends Model
{
    protected $table = 'marketing_content_media';

    protected $fillable = [
        'marketing_content_id',
        'file_path',
        'original_name',
        'mime_type',
        'media_type',
        'size_bytes',
        'tebar_media_id',
        'tebar_status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(MarketingContent::class, 'marketing_content_id');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }
}
