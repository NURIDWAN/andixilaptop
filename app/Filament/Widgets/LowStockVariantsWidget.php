<?php

namespace App\Filament\Widgets;

use App\Models\ProductVariant;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LowStockVariantsWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Peringatan Stok Varian Menipis';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProductVariant::query()
                    ->with('product')
                    ->where('is_active', true)
                    ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
                    ->orderBy('stock_qty')
            )
            ->columns([
                TextColumn::make('product.name')->label('Produk')->searchable(),
                TextColumn::make('name')->label('Varian'),
                TextColumn::make('sku')->label('SKU'),
                TextColumn::make('stock_qty')
                    ->label('Sisa Stok')
                    ->badge()
                    ->color('danger'),
                TextColumn::make('low_stock_threshold')->label('Ambang Batas'),
            ]);
    }
}
