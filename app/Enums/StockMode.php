<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StockMode: string implements HasLabel
{
    case Quantity = 'quantity';
    case PerUnit = 'per_unit';

    public function getLabel(): string
    {
        return match ($this) {
            self::Quantity => 'Jumlah (Varian)',
            self::PerUnit => 'Per Unit (Nomor Seri)',
        };
    }
}
