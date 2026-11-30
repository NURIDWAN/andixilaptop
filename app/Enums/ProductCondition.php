<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ProductCondition: string implements HasLabel
{
    case New = 'new';
    case Used = 'used';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'Baru',
            self::Used => 'Bekas',
        };
    }
}
