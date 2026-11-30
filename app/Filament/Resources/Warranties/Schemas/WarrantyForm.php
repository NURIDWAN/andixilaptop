<?php

namespace App\Filament\Resources\Warranties\Schemas;

use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WarrantyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data Garansi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('serial_number')
                            ->label('Nomor Seri')
                            ->required(),
                        Select::make('order_id')
                            ->label('Pesanan')
                            ->relationship('order', 'id')
                            ->required(),
                        Select::make('order_item_id')
                            ->label('Item Pesanan')
                            ->relationship('orderItem', 'id')
                            ->required(),
                        Select::make('product_id')
                            ->label('Produk')
                            ->relationship('product', 'name')
                            ->required(),
                        Select::make('user_id')
                            ->label('Pemilik')
                            ->relationship('user', 'name')
                            ->default(null),
                        Select::make('warranty_type')
                            ->label('Jenis Garansi')
                            ->options(WarrantyType::class)
                            ->default('official')
                            ->required(),
                        TextInput::make('duration_months')
                            ->label('Durasi (Bulan)')
                            ->required()
                            ->numeric(),
                        TextInput::make('replaced_from_warranty_id')
                            ->label('Pengganti dari Garansi ID')
                            ->numeric()
                            ->default(null),
                        DatePicker::make('starts_at')
                            ->label('Mulai Berlaku')
                            ->required(),
                        DatePicker::make('ends_at')
                            ->label('Berakhir')
                            ->required(),
                    ]),

                Section::make('Cakupan & Status')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status Garansi')
                            ->options(WarrantyStatus::class)
                            ->default('active')
                            ->required(),
                        Textarea::make('coverage_summary')
                            ->label('Ringkasan Cakupan')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('exclusions')
                            ->label('Pengecualian')
                            ->default(null)
                            ->columnSpanFull(),
                        Textarea::make('void_reason')
                            ->label('Alasan Pembatalan')
                            ->default(null)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
