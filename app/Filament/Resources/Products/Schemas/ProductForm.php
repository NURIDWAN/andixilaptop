<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\WarrantyType;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informasi Utama')
                    ->columns(2)
                    ->schema([
                        Select::make('brand_id')
                            ->label('Merek')
                            ->relationship('brand', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('name')
                            ->label('Nama Produk')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug((string) $state))),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('sku')
                            ->label('ID / SKU Produk')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Dibuat otomatis saat disimpan'),
                        Select::make('stock_mode')
                            ->label('Mode Stok')
                            ->options(StockMode::class)
                            ->default(StockMode::Quantity->value)
                            ->required(),
                        Select::make('condition')
                            ->label('Kondisi')
                            ->options(ProductCondition::class)
                            ->default(ProductCondition::New->value)
                            ->required(),
                        Select::make('status')
                            ->label('Status Tayang')
                            ->options(ProductStatus::class)
                            ->default(ProductStatus::Draft->value)
                            ->required(),
                        TextInput::make('base_price')
                            ->label('Harga Dasar (Rp)')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp'),
                        TextInput::make('compare_at_price')
                            ->label('Harga Coret (Rp)')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->default(null),
                        Select::make('warranty_type')
                            ->label('Jenis Garansi')
                            ->options(WarrantyType::class)
                            ->default(WarrantyType::Official->value)
                            ->required(),
                        TextInput::make('warranty_duration_months')
                            ->label('Durasi Garansi (Bulan)')
                            ->required()
                            ->numeric()
                            ->minValue(0)
                            ->default(12),
                        TextInput::make('discontinued_redirect_url')
                            ->label('URL Pengalihan 301 (Jika Dihentikan)')
                            ->url()
                            ->default(null)
                            ->columnSpanFull(),
                        Grid::make(2)
                            ->schema([
                                Toggle::make('is_laptop')
                                    ->label('Produk Laptop (Wajib Nomor Seri & Asuransi)')
                                    ->default(true),
                                Toggle::make('is_featured')
                                    ->label('Produk Unggulan'),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Foto Produk')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('main_image_upload')
                            ->label('Foto Utama')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->maxFiles(1)
                            ->maxSize(5120),
                        FileUpload::make('gallery_upload')
                            ->label('Galeri Foto')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(10)
                            ->maxSize(5120),
                    ]),

                Section::make('Deskripsi & Konten E-E-A-T')
                    ->schema([
                        Textarea::make('short_description')
                            ->label('Ringkasan Singkat')
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('suitable_for')
                            ->label('Cocok Untuk Siapa')
                            ->rows(2)
                            ->columnSpanFull(),
                        RichEditor::make('description')
                            ->label('Deskripsi Lengkap')
                            ->columnSpanFull(),
                        Select::make('relatedProducts')
                            ->label('Produk Terkait & Aksesori Cocok (EC-08)')
                            ->relationship('relatedProducts', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),

                Section::make('Spesifikasi Terstruktur (EC-02 / AI-02)')
                    ->relationship('spec')
                    ->columns(3)
                    ->schema([
                        TextInput::make('processor_brand')
                            ->label('Merek Prosesor')
                            ->placeholder('Intel / AMD / Apple'),
                        TextInput::make('processor_model')
                            ->label('Model Prosesor')
                            ->placeholder('Core i5-1335U'),
                        TextInput::make('ram_gb')
                            ->label('RAM (GB)')
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('ram_type')
                            ->label('Tipe RAM')
                            ->placeholder('DDR4 / DDR5 / LPDDR5'),
                        TextInput::make('storage_gb')
                            ->label('Penyimpanan (GB)')
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('storage_type')
                            ->label('Tipe Penyimpanan')
                            ->placeholder('NVMe SSD'),
                        TextInput::make('screen_size_inch')
                            ->label('Ukuran Layar (Inci)')
                            ->numeric()
                            ->step(0.1),
                        TextInput::make('screen_resolution')
                            ->label('Resolusi Layar')
                            ->placeholder('1920x1080 FHD IPS'),
                        TextInput::make('gpu_brand')
                            ->label('Merek GPU')
                            ->placeholder('Intel / NVIDIA / AMD'),
                        TextInput::make('gpu_model')
                            ->label('Model GPU'),
                        TextInput::make('battery_wh')
                            ->label('Kapasitas Baterai')
                            ->placeholder('50Wh'),
                        TextInput::make('os')
                            ->label('Sistem Operasi')
                            ->placeholder('Windows 11 Home'),
                        TextInput::make('weight_grams')
                            ->label('Berat Unit (Gram)')
                            ->numeric()
                            ->minValue(1),
                    ]),

                Section::make('Pengaturan SEO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('Meta Title')
                            ->maxLength(255),
                        TextInput::make('seo_description')
                            ->label('Meta Description')
                            ->maxLength(500),
                    ]),
            ]);
    }
}
