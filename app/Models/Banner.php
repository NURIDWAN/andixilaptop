<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Banner extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'title',
        'subtitle',
        'badge',
        'cta_label',
        'cta_url',
        'secondary_cta_label',
        'secondary_cta_url',
        'trust_text',
        'image_path',
        'position',
        'sort_order',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile();
    }

    public function resolveImageUrl(): ?string
    {
        if (filled($this->image_path)) {
            $path = (string) $this->image_path;
            if (Str::startsWith($path, ['http://', 'https://', '/'])) {
                return $path;
            }

            return Storage::disk('public')->url($path);
        }

        $mediaUrl = $this->getFirstMediaUrl('image');

        return $mediaUrl !== '' ? $mediaUrl : null;
    }
}
