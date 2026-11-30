<?php

namespace App\Filament\Resources\ProductUnits\Tables;

use App\Enums\UnitGrade;
use App\Enums\UnitStatus;
use App\Models\ProductUnit;
use App\Services\Inventory\UnitQcService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class ProductUnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Model')
                    ->searchable(),
                TextColumn::make('serial_number')
                    ->label('Referensi Unit')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('grade')
                    ->label('Grade')
                    ->badge(),
                TextColumn::make('battery_health_percent')
                    ->label('Baterai')
                    ->suffix('%')
                    ->sortable(),
                TextColumn::make('selling_price')
                    ->label('Harga Jual')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                IconColumn::make('qc_passed')
                    ->label('Lulus QC')
                    ->state(fn (ProductUnit $record): bool => $record->hasPassedQc())
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(UnitStatus::class),
                SelectFilter::make('grade')
                    ->label('Grade')
                    ->options(UnitGrade::class),
            ])
            ->recordActions([
                Action::make('recordQc')
                    ->label('Input QC')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('info')
                    ->form([
                        Toggle::make('screen')->label('Layar Normal')->default(true),
                        Toggle::make('keyboard')->label('Keyboard Normal')->default(true),
                        Toggle::make('trackpad')->label('Trackpad Normal')->default(true),
                        Toggle::make('ports')->label('Semua Port Normal')->default(true),
                        Toggle::make('camera')->label('Kamera & Mic Normal')->default(true),
                        Toggle::make('wifi')->label('Wi-Fi & Bluetooth Normal')->default(true),
                        Toggle::make('battery')->label('Baterai Sehat')->default(true),
                        Toggle::make('ssd_health')->label('Kesehatan SSD Baik')->default(true),
                        Toggle::make('passed')->label('Lulus QC Keseluruhan')->default(true),
                        Toggle::make('publish_if_passed')->label('Ubah Status Menjadi Tersedia Jika Lulus')->default(true),
                        Textarea::make('notes')->label('Catatan QC')->rows(3),
                    ])
                    ->action(function (ProductUnit $record, array $data, UnitQcService $qcService): void {
                        $checklist = [
                            'screen' => (bool) ($data['screen'] ?? false),
                            'keyboard' => (bool) ($data['keyboard'] ?? false),
                            'trackpad' => (bool) ($data['trackpad'] ?? false),
                            'ports' => (bool) ($data['ports'] ?? false),
                            'camera' => (bool) ($data['camera'] ?? false),
                            'wifi' => (bool) ($data['wifi'] ?? false),
                            'battery' => (bool) ($data['battery'] ?? false),
                            'ssd_health' => (bool) ($data['ssd_health'] ?? false),
                        ];

                        $user = Auth::user();
                        if (! $user) {
                            return;
                        }

                        $qcService->recordQc(
                            unit: $record,
                            checker: $user,
                            checklist: $checklist,
                            passed: (bool) ($data['passed'] ?? false),
                            notes: $data['notes'] ?? null,
                            publishIfPassed: (bool) ($data['publish_if_passed'] ?? true),
                        );

                        Notification::make()
                            ->title('Hasil QC berhasil disimpan')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
