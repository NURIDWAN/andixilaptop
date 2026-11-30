<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\OrderItem;
use App\Services\Order\OrderFulfillmentService;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Item Pesanan & Nomor Seri';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product_name_snapshot')->label('Produk'),
                TextColumn::make('variant_name_snapshot')->label('Varian / Unit'),
                TextColumn::make('sku_snapshot')->label('SKU'),
                TextColumn::make('quantity')->label('Qty'),
                TextColumn::make('unit_price')->label('Harga')->money('IDR', locale: 'id'),
                TextColumn::make('subtotal')->label('Subtotal')->money('IDR', locale: 'id'),
                IconColumn::make('is_laptop')->label('Laptop')->boolean(),
                TextColumn::make('serial_number')
                    ->label('Nomor Seri')
                    ->placeholder('Belum diisi')
                    ->copyable(),
            ])
            ->recordActions([
                Action::make('assignSerial')
                    ->label('Input SN')
                    ->icon('heroicon-o-qr-code')
                    ->form(fn (OrderItem $record): array => [
                        TextInput::make('serial_number')
                            ->label('Nomor Seri (Scan / Ketik)')
                            ->default($record->serial_number)
                            ->required($record->is_laptop),
                    ])
                    ->action(function (OrderItem $record, array $data, OrderFulfillmentService $fulfillmentService): void {
                        try {
                            $fulfillmentService->assignSerialNumbers(
                                $record->order,
                                [$record->id => (string) ($data['serial_number'] ?? '')],
                            );

                            Notification::make()
                                ->title('Nomor seri tersimpan')
                                ->success()
                                ->send();
                        } catch (DomainException $e) {
                            Notification::make()
                                ->title('Gagal menyimpan nomor seri')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
