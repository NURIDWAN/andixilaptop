<?php

namespace App\Filament\Resources\Products\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    protected static ?string $title = 'Varian & Stok';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Nama Varian')
                    ->required()
                    ->placeholder('16GB / 512GB / Silver'),
                TextInput::make('sku')
                    ->label('SKU Varian')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('price')
                    ->label('Harga Jual (Rp)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->required(),
                TextInput::make('compare_at_price')
                    ->label('Harga Coret (Rp)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp'),
                TextInput::make('cost_price')
                    ->label('Harga Modal (Rp)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->default(0)
                    ->required(),
                TextInput::make('weight_grams')
                    ->label('Berat (Gram)')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                TextInput::make('stock_qty')
                    ->label('Stok')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
                TextInput::make('low_stock_threshold')
                    ->label('Batas Stok Menipis')
                    ->numeric()
                    ->minValue(0)
                    ->default(2)
                    ->required(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sku')->label('SKU')->searchable(),
                TextColumn::make('name')->label('Varian')->searchable(),
                TextColumn::make('price')->label('Harga')->money('IDR', locale: 'id')->sortable(),
                TextColumn::make('weight_grams')->label('Berat (g)')->numeric(),
                TextColumn::make('stock_qty')
                    ->label('Stok')
                    ->badge()
                    ->color(fn (int $state, $record): string => $state <= $record->low_stock_threshold ? 'danger' : 'success'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
