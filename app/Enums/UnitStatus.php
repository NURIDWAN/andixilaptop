<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UnitStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Qc = 'qc';
    case Available = 'available';
    case Reserved = 'reserved';
    case Sold = 'sold';
    case Service = 'service';
    case Returned = 'returned';
    case NotForSale = 'not_for_sale';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Qc => 'QC',
            self::Available => 'Tersedia',
            self::Reserved => 'Direservasi',
            self::Sold => 'Terjual',
            self::Service => 'Servis',
            self::Returned => 'Retur',
            self::NotForSale => 'Tidak Dijual',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Qc => 'info',
            self::Available => 'success',
            self::Reserved => 'warning',
            self::Sold => 'primary',
            self::Service => 'info',
            self::Returned => 'danger',
            self::NotForSale => 'gray',
        };
    }
}
