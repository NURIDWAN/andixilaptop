<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterSave(): void
    {
        $mainImage = $this->data['main_image_upload'] ?? null;
        $galleryImages = $this->data['gallery_upload'] ?? [];

        if (filled($mainImage)) {
            $this->record->addMediaFromDisk($mainImage, 'public')->toMediaCollection('main_image');
        }

        foreach ((array) $galleryImages as $galleryImage) {
            $this->record->addMediaFromDisk($galleryImage, 'public')->toMediaCollection('gallery');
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
