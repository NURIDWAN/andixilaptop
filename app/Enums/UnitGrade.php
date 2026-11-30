<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UnitGrade: string implements HasColor, HasLabel
{
    case A = 'a';
    case B = 'b';
    case C = 'c';

    public function getLabel(): string
    {
        return match ($this) {
            self::A => 'Grade A (Mulus)',
            self::B => 'Grade B (Baik)',
            self::C => 'Grade C (Fungsional)',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::A => 'success',
            self::B => 'info',
            self::C => 'warning',
        };
    }
}
