<?php

namespace App\Filament\Resources\ProductUnits\Schemas;

use App\Enums\StockMode;
use App\Enums\UnitGrade;
use App\Enums\UnitStatus;
use App\Models\Product;
use App\Models\ProductUnit;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Identitas Unit Bekas')
                    ->columns(2)
                    ->schema([
                        Select::make('product_id')
                            ->label('Model Produk')
                            ->relationship(
                                name: 'product',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn ($query) => $query->where('stock_mode', StockMode::PerUnit->value),
                            )
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (Set $set, mixed $state, ?ProductUnit $record): void {
                                if ($record !== null || blank($state)) {
                                    return;
                                }

                                $productName = Product::query()->whereKey($state)->value('name');
                                if (is_string($productName) && $productName !== '') {
                                    $set('slug', Str::slug($productName).'-'.strtolower(Str::random(5)));
                                }
                            })
                            ->required(),
                        TextInput::make('slug')
                            ->label('Slug Halaman Unit')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('grade')
                            ->label('Grade Kondisi')
                            ->options(UnitGrade::class)
                            ->required(),
                        Select::make('source_type')
                            ->label('Sumber Barang')
                            ->options([
                                'supplier' => 'Supplier',
                                'trade_in' => 'Trade-In Pelanggan',
                            ])
                            ->default('supplier')
                            ->required(),
                        Select::make('status')
                            ->label('Status Unit')
                            ->options(UnitStatus::class)
                            ->default(UnitStatus::Draft->value)
                            ->helperText('Unit baru dapat berstatus Tersedia setelah lulus QC lewat aksi QC.')
                            ->disableOptionWhen(function (string $value, ?ProductUnit $record): bool {
                                if ($value !== UnitStatus::Available->value) {
                                    return false;
                                }

                                return ! $record || ! $record->hasPassedQc();
                            })
                            ->required(),
                        TextInput::make('warranty_duration_months')
                            ->label('Garansi Toko (Bulan)')
                            ->numeric()
                            ->minValue(0)
                            ->default(3)
                            ->required(),
                    ]),

                Section::make('Kondisi, Harga & Kelengkapan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('battery_health_percent')
                            ->label('Kesehatan Baterai (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100),
                        TextInput::make('battery_cycle_count')
                            ->label('Siklus Baterai (Cycle Count)')
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('cost_price')
                            ->label('Harga Modal (Rp)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->default(0)
                            ->required(),
                        TextInput::make('selling_price')
                            ->label('Harga Jual (Rp)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->required(),
                        TextInput::make('weight_grams')
                            ->label('Berat Kirim (Gram)')
                            ->numeric()
                            ->minValue(100)
                            ->required(),
                        TagsInput::make('accessories_included')
                            ->label('Kelengkapan')
                            ->placeholder('Tambah kelengkapan (Charger Original, Dus, Tas)'),
                        Textarea::make('minus_notes')
                            ->label('Catatan Minus / Kondisi Fisik')
                            ->rows(3)
                            ->columnSpanFull(),
                        KeyValue::make('spec_overrides')
                            ->label('Perbedaan Spesifikasi dari Model Dasar (Mis. Upgrade RAM/SSD)')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
