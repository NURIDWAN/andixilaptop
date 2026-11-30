<?php

namespace App\Filament\Resources\Vouchers\Schemas;

use App\Enums\DiscountType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VoucherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Detail Voucher')
                    ->columns(2)
                    ->schema([
                        TextInput::make('code')
                            ->label('Kode Voucher')
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Voucher')
                            ->required(),
                        Select::make('discount_type')
                            ->label('Tipe Diskon')
                            ->options(DiscountType::class)
                            ->default('fixed')
                            ->required(),
                        TextInput::make('discount_value')
                            ->label('Nilai Diskon')
                            ->required()
                            ->numeric(),
                        TextInput::make('max_discount_amount')
                            ->label('Maks. Potongan (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(null),
                        TextInput::make('min_order_amount')
                            ->label('Min. Belanja (Rp)')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0),
                    ]),

                Section::make('Kuota & Penjadwalan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('usage_limit')
                            ->label('Batas Penggunaan')
                            ->numeric()
                            ->default(null),
                        TextInput::make('used_count')
                            ->label('Sudah Dipakai')
                            ->required()
                            ->numeric()
                            ->default(0),
                        DateTimePicker::make('starts_at')
                            ->label('Mulai Berlaku'),
                        DateTimePicker::make('ends_at')
                            ->label('Berakhir'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->required(),
                    ]),
            ]);
    }
}
