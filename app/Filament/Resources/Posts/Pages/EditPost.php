<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function afterSave(): void
    {
        $rawFeaturedImage = $this->data['featured_image_upload'] ?? null;
        $featuredImage = is_array($rawFeaturedImage) ? Arr::first($rawFeaturedImage) : $rawFeaturedImage;

        if (is_string($featuredImage) && filled($featuredImage) && Storage::disk('public')->exists($featuredImage)) {
            $this->record->addMediaFromDisk($featuredImage, 'public')->toMediaCollection('featured_image');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
