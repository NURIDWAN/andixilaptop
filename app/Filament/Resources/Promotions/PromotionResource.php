<?php

namespace App\Filament\Resources\Promotions;

use App\Enums\DiscountType;
use App\Filament\Resources\Promotions\Pages\CreatePromotion;
use App\Filament\Resources\Promotions\Pages\EditPromotion;
use App\Filament\Resources\Promotions\Pages\ListPromotions;
use App\Filament\Resources\Promotions\RelationManagers\ProductsRelationManager;
use App\Models\Promotion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromotionResource extends Resource
{
    protected static ?string $model = Promotion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?string $navigationLabel = 'Promo & Flash Sale';

    protected static ?string $modelLabel = 'Promosi';

    protected static ?string $pluralModelLabel = 'Promo & Flash Sale';

    protected static string|UnitEnum|null $navigationGroup = 'Penjualan & Garansi';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Detail Promosi / Flash Sale')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Promo')
                            ->required()
                            ->placeholder('Flash Sale Akhir Bulan'),
                        Select::make('type')
                            ->label('Jenis Promo')
                            ->options([
                                'flash_sale' => 'Flash Sale (Tampil di Toko)',
                                'product_discount' => 'Diskon Produk',
                            ])
                            ->default('flash_sale')
                            ->required(),
                        Select::make('discount_type')
                            ->label('Tipe Potongan')
                            ->options(DiscountType::class)
                            ->default(DiscountType::Percentage->value)
                            ->required(),
                        TextInput::make('discount_value')
                            ->label('Nilai Potongan')
                            ->numeric()
                            ->minValue(0)
                            ->required(),
                        DateTimePicker::make('starts_at')
                            ->label('Mulai Promo'),
                        DateTimePicker::make('ends_at')
                            ->label('Berakhir Promo'),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->required(),
                        Select::make('products')
                            ->label('Produk Peserta Promo')
                            ->relationship('products', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama Promo')->searchable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'flash_sale' ? 'Flash Sale' : 'Diskon Produk'),
                TextColumn::make('discount_type')->label('Tipe')->badge(),
                TextColumn::make('discount_value')->label('Nilai')->numeric(),
                TextColumn::make('starts_at')->label('Mulai')->dateTime()->sortable(),
                TextColumn::make('ends_at')->label('Berakhir')->dateTime()->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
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

    public static function getRelations(): array
    {
        return [
            ProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromotions::route('/'),
            'create' => CreatePromotion::route('/create'),
            'edit' => EditPromotion::route('/{record}/edit'),
        ];
    }
}
