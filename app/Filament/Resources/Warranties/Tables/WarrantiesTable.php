<?php

namespace App\Filament\Resources\Warranties\Tables;

use App\Enums\WarrantySource;
use App\Models\Warranty;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WarrantiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['product', 'service', 'serviceBooking', 'user']))
            ->columns([
                TextColumn::make('warranty_code')
                    ->label('ID Garansi')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('source_type')
                    ->label('Sumber')
                    ->badge()
                    ->sortable(),
                TextColumn::make('item_name')
                    ->label('Produk / Layanan')
                    ->state(fn (Warranty $record): string => $record->itemLabel())
                    ->searchable(query: function ($query, string $search): void {
                        $query->whereHas('product', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('service', fn ($q) => $q->where('title', 'like', "%{$search}%"));
                    }),
                TextColumn::make('user.name')
                    ->label('Pemilik')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('warranty_type')
                    ->label('Jenis')
                    ->badge()
                    ->searchable(),
                TextColumn::make('duration_months')
                    ->label('Durasi (Bln)')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('generated_at')
                    ->label('Tanggal Generate')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('starts_at')
                    ->label('Mulai')
                    ->date()
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Berakhir')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('source_type')
                    ->label('Sumber Garansi')
                    ->options(WarrantySource::class),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
