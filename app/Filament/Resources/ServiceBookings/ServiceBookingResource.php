<?php

namespace App\Filament\Resources\ServiceBookings;

use App\Filament\Resources\ServiceBookings\Pages\CreateServiceBooking;
use App\Filament\Resources\ServiceBookings\Pages\EditServiceBooking;
use App\Filament\Resources\ServiceBookings\Pages\ListServiceBookings;
use App\Models\ServiceBooking;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ServiceBookingResource extends Resource
{
    protected static ?string $model = ServiceBooking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Booking Service';

    protected static ?string $modelLabel = 'Booking Service';

    protected static ?string $pluralModelLabel = 'Booking Service';

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan & Garansi';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Data Pelanggan & Perangkat')
                    ->columns(2)
                    ->schema([
                        TextInput::make('booking_code')
                            ->label('Kode Booking')
                            ->default(fn (): string => 'SRV-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4)))
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('service_id')
                            ->label('Jenis Layanan')
                            ->relationship('service', 'title')
                            ->searchable()
                            ->preload(),
                        TextInput::make('customer_name')
                            ->label('Nama Pelanggan')
                            ->required(),
                        TextInput::make('customer_phone')
                            ->label('WhatsApp / Telepon')
                            ->required(),
                        TextInput::make('customer_email')
                            ->label('Email')
                            ->email(),
                        TextInput::make('device_brand_model')
                            ->label('Merek & Model Perangkat')
                            ->required(),
                        Select::make('service_method')
                            ->label('Metode Layanan')
                            ->options([
                                'workshop' => 'Datang ke Workshop',
                                'pickup' => 'Pickup Kurir',
                                'home_service' => 'Home Service',
                            ])
                            ->default('workshop')
                            ->required(),
                        Select::make('status')
                            ->label('Status Pengerjaan')
                            ->options([
                                'pending' => 'Menunggu Konfirmasi',
                                'confirmed' => 'Dijadwalkan',
                                'diagnosing' => 'Proses Diagnosa',
                                'in_progress' => 'Sedang Dikerjakan',
                                'completed' => 'Selesai',
                                'cancelled' => 'Dibatalkan',
                            ])
                            ->default('pending')
                            ->required(),
                        Textarea::make('issue_description')
                            ->label('Keluhan / Permintaan')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Estimasi Biaya & Catatan Teknisi')
                    ->columns(2)
                    ->schema([
                        TextInput::make('estimated_cost')
                            ->label('Estimasi Biaya (Rp)')
                            ->numeric()
                            ->prefix('Rp'),
                        TextInput::make('final_cost')
                            ->label('Biaya Akhir (Rp)')
                            ->numeric()
                            ->prefix('Rp'),
                        DateTimePicker::make('scheduled_at')
                            ->label('Jadwal Kedatangan / Pickup'),
                        DateTimePicker::make('completed_at')
                            ->label('Waktu Selesai'),
                        Textarea::make('technician_notes')
                            ->label('Catatan Teknisi')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('booking_code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Pelanggan')
                    ->searchable(),
                TextColumn::make('customer_phone')
                    ->label('WhatsApp')
                    ->searchable(),
                TextColumn::make('device_brand_model')
                    ->label('Perangkat')
                    ->searchable(),
                TextColumn::make('service.title')
                    ->label('Layanan')
                    ->placeholder('-'),
                TextColumn::make('service_method')
                    ->label('Metode')
                    ->badge(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Masuk')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Menunggu Konfirmasi',
                        'confirmed' => 'Dijadwalkan',
                        'diagnosing' => 'Proses Diagnosa',
                        'in_progress' => 'Sedang Dikerjakan',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ]),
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

    public static function getPages(): array
    {
        return [
            'index' => ListServiceBookings::route('/'),
            'create' => CreateServiceBooking::route('/create'),
            'edit' => EditServiceBooking::route('/{record}/edit'),
        ];
    }
}
