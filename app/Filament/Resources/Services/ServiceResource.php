<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static ?string $navigationLabel = 'Layanan & Tarif';

    protected static ?string $modelLabel = 'Layanan';

    protected static ?string $pluralModelLabel = 'Layanan & Tarif';

    protected static string|UnitEnum|null $navigationGroup = 'Konten & Blog';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Detail Layanan Workshop')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Nama Layanan')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('category')
                            ->label('Kategori')
                            ->options([
                                'Service Laptop' => 'Service Laptop',
                                'Service MacBook' => 'Service MacBook',
                                'Upgrade RAM & SSD' => 'Upgrade RAM & SSD',
                                'Home Service & Trade-In' => 'Home Service & Trade-In',
                            ])
                            ->default('Service Laptop')
                            ->required(),
                        TextInput::make('badge')
                            ->label('Badge Garansi / Info')
                            ->placeholder('Garansi 90 Hari'),
                        Textarea::make('description')
                            ->label('Deskripsi Layanan')
                            ->rows(3)
                            ->columnSpanFull(),
                        TextInput::make('price_from')
                            ->label('Biaya Mulai Dari (Rp)')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),
                        TextInput::make('price_label')
                            ->label('Label Harga Tampil')
                            ->placeholder('Mulai Rp250.000 / Gratis Pickup*'),
                        TextInput::make('estimated_duration')
                            ->label('Estimasi Waktu Pengerjaan')
                            ->placeholder('1 - 3 Hari Kerja'),
                        TextInput::make('warranty_label')
                            ->label('Garansi (Tabel Biaya)')
                            ->placeholder('90 Hari'),
                        TextInput::make('sort_order')
                            ->label('Urutan Tampil')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label('Tampilkan di Beranda')
                            ->default(false),
                        Toggle::make('show_in_pricing_table')
                            ->label('Tampilkan di Tabel Estimasi Biaya')
                            ->default(true),
                        Toggle::make('is_cart_addon')
                            ->label('Tampilkan sebagai Rekomendasi di Keranjang')
                            ->default(false),
                        TextInput::make('addon_prompt')
                            ->label('Teks Promosi Add-on Keranjang (Opsional)')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Layanan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->searchable(),
                TextColumn::make('price_label')
                    ->label('Harga')
                    ->formatStateUsing(fn (?string $state, Service $record): string => $state ?: $record->displayPrice()),
                TextColumn::make('estimated_duration')
                    ->label('Estimasi'),
                TextColumn::make('warranty_label')
                    ->label('Garansi'),
                IconColumn::make('is_featured')
                    ->label('Beranda')
                    ->boolean(),
                IconColumn::make('show_in_pricing_table')
                    ->label('Tabel Biaya')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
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
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
