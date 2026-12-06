<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum WarrantySource: string implements HasLabel
{
    case Product = 'product';
    case Service = 'service';

    public function getLabel(): string
    {
        return match ($this) {
            self::Product => 'Produk',
            self::Service => 'Layanan',
        };
    }
}
