<?php

namespace App\Filament\Resources\Promotions\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $title = 'Produk & Harga Promo';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('promo_price')
                    ->label('Harga Promo (Rp)')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp'),
                TextInput::make('stock_quota')
                    ->label('Kuota Stok Promo')
                    ->numeric()
                    ->minValue(1),
                TextInput::make('sold_count')
                    ->label('Terjual')
                    ->numeric()
                    ->default(0)
                    ->minValue(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->label('Produk')->searchable(),
                TextColumn::make('base_price')->label('Harga Normal')->money('IDR', locale: 'id'),
                TextColumn::make('pivot.promo_price')->label('Harga Promo')->money('IDR', locale: 'id'),
                TextColumn::make('pivot.stock_quota')->label('Kuota'),
                TextColumn::make('pivot.sold_count')->label('Terjual'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        TextInput::make('promo_price')->label('Harga Promo (Rp)')->numeric()->prefix('Rp'),
                        TextInput::make('stock_quota')->label('Kuota Stok')->numeric(),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
            ]);
    }
}
