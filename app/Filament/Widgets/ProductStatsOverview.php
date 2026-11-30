<?php

namespace App\Filament\Widgets;

use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = Product::query()->count();
        $published = Product::query()->where('status', ProductStatus::Published->value)->count();
        $inventory = (int) ProductVariant::query()->sum('stock_qty');

        return [
            Stat::make('Total Produk', number_format($total, 0, ',', '.'))
                ->description('Termasuk produk draft')
                ->color('info'),
            Stat::make('Produk Terbit', number_format($published, 0, ',', '.'))
                ->description('Tampil di katalog publik')
                ->color('success'),
            Stat::make('Total Inventaris', number_format($inventory, 0, ',', '.'))
                ->description('Jumlah stok seluruh varian')
                ->color($inventory > 0 ? 'primary' : 'warning'),
        ];
    }
}
