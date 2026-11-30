<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['sku'] = 'PRD-'.strtoupper(Str::random(8));

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->update([
            'sku' => 'PRD-'.str_pad((string) $this->record->id, 5, '0', STR_PAD_LEFT),
        ]);

        $this->storeProductImages();
    }

    private function storeProductImages(): void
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

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
