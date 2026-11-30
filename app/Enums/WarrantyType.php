<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum WarrantyType: string implements HasLabel
{
    case Official = 'official';
    case Store = 'store';

    public function getLabel(): string
    {
        return match ($this) {
            self::Official => 'Garansi Resmi Distributor',
            self::Store => 'Garansi Toko',
        };
    }
}
