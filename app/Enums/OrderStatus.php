<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case WaitingPayment = 'waiting_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return match ($this) {
            self::WaitingPayment => 'Menunggu Pembayaran',
            self::Paid => 'Dibayar',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Returned => 'Retur',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::WaitingPayment => 'warning',
            self::Paid => 'info',
            self::Processing => 'primary',
            self::Shipped => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
            self::Returned => 'gray',
        };
    }
}
