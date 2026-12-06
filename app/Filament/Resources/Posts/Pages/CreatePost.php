<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Services\Article\ArticleAccess;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return app(ArticleAccess::class)->validateSave(auth()->user(), $data);
    }

    protected function afterCreate(): void
    {
        $rawFeaturedImage = $this->data['featured_image_upload'] ?? null;
        $featuredImage = is_array($rawFeaturedImage) ? Arr::first($rawFeaturedImage) : $rawFeaturedImage;

        if (is_string($featuredImage) && filled($featuredImage) && Storage::disk('public')->exists($featuredImage)) {
            $this->record->addMediaFromDisk($featuredImage, 'public')->toMediaCollection('featured_image');
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
