<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Models\Product;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $navigationLabel = 'Produk';

    protected static string|UnitEnum|null $navigationGroup = 'Katalog & Stok';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::query()->where('status', 'published')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku', 'slug', 'brand.name', 'category.name'];
    }

    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Informasi Produk')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')->label('Nama Produk'),
                        TextEntry::make('sku')->label('SKU'),
                        TextEntry::make('brand.name')->label('Merek'),
                        TextEntry::make('category.name')->label('Kategori'),
                        TextEntry::make('status')->label('Status')->badge(),
                        TextEntry::make('condition')->label('Kondisi')->badge(),
                        TextEntry::make('stock_mode')->label('Mode Stok')->badge(),
                        TextEntry::make('warranty_type')->label('Garansi')->badge(),
                        TextEntry::make('base_price')->label('Harga')->money('IDR', locale: 'id'),
                        TextEntry::make('compare_at_price')->label('Harga Pembanding')->money('IDR', locale: 'id'),
                        TextEntry::make('sales_count')->label('Jumlah Terjual'),
                        TextEntry::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
                        TextEntry::make('updated_at')->label('Diperbarui')->dateTime('d M Y H:i'),
                        TextEntry::make('short_description')->label('Deskripsi Singkat')->columnSpanFull(),
                        TextEntry::make('description')->label('Deskripsi')->html()->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            VariantsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
