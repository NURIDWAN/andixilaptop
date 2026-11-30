<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MarketingContentStatus: string implements HasColor, HasLabel
{
    case Idea = 'idea';
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function getLabel(): string
    {
        return match ($this) {
            self::Idea => 'Ide',
            self::Draft => 'Draft',
            self::Scheduled => 'Schedule',
            self::Published => 'Publish',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Idea => 'gray',
            self::Draft => 'warning',
            self::Scheduled => 'info',
            self::Published => 'success',
        };
    }
}
