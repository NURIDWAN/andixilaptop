<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WarrantyClaimStatus: string implements HasColor, HasLabel
{
    case Submitted = 'submitted';
    case Received = 'received';
    case Inspecting = 'inspecting';
    case RepairedOrReplaced = 'repaired_or_replaced';
    case Completed = 'completed';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::Received => 'Diterima',
            self::Inspecting => 'Diperiksa',
            self::RepairedOrReplaced => 'Diperbaiki / Diganti',
            self::Completed => 'Selesai',
            self::Rejected => 'Ditolak',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Submitted => 'warning',
            self::Received => 'info',
            self::Inspecting => 'primary',
            self::RepairedOrReplaced => 'info',
            self::Completed => 'success',
            self::Rejected => 'danger',
        };
    }
}
