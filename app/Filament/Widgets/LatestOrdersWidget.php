<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrdersWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Pesanan Terbaru';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->with('user')->latest()->limit(10))
            ->columns([
                TextColumn::make('order_number')->label('No. Pesanan'),
                TextColumn::make('customer')
                    ->label('Pelanggan')
                    ->getStateUsing(fn (Order $record): string => $record->guest_name ?? $record->user?->name ?? '-'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('grand_total')->label('Total')->money('IDR', locale: 'id'),
                TextColumn::make('created_at')->label('Tanggal')->dateTime('d M Y H:i'),
            ]);
    }
}
