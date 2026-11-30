<?php

namespace App\Filament\Resources\ProductUnits\Pages;

use App\Filament\Resources\ProductUnits\ProductUnitResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateProductUnit extends CreateRecord
{
    protected static string $resource = ProductUnitResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $productId = (string) ($data['product_id'] ?? '0');
        $suffix = strtoupper(Str::random(6));

        $data['unit_code'] = $data['unit_code'] ?? "UNIT-{$productId}-{$suffix}";
        $data['serial_number'] = $data['serial_number'] ?? "{$productId}-{$suffix}";

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->update([
            'unit_code' => "UNIT-{$this->record->product_id}-{$this->record->id}",
            'serial_number' => "{$this->record->product_id}-{$this->record->id}",
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
