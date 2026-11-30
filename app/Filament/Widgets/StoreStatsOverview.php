<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\UnitStatus;
use App\Enums\WarrantyClaimStatus;
use App\Models\Order;
use App\Models\ProductUnit;
use App\Models\ProductVariant;
use App\Models\WarrantyClaim;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $paidStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Shipped->value,
            OrderStatus::Completed->value,
        ];

        $monthlyRevenue = (int) Order::query()
            ->whereIn('status', $paidStatuses)
            ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('grand_total');

        $pendingProcessCount = Order::query()
            ->whereIn('status', [OrderStatus::Paid->value, OrderStatus::Processing->value])
            ->count();

        $lowStockVariants = ProductVariant::query()
            ->where('is_active', true)
            ->whereColumn('stock_qty', '<=', 'low_stock_threshold')
            ->count();

        $availableUnits = ProductUnit::query()
            ->where('status', UnitStatus::Available->value)
            ->count();

        $openClaims = WarrantyClaim::query()
            ->whereIn('status', [
                WarrantyClaimStatus::Submitted->value,
                WarrantyClaimStatus::Received->value,
                WarrantyClaimStatus::Inspecting->value,
            ])
            ->count();

        return [
            Stat::make('Omzet Bulan Ini', 'Rp '.number_format($monthlyRevenue, 0, ',', '.'))
                ->description('Pesanan terbayar bulan berjalan')
                ->color('success'),
            Stat::make('Pesanan Perlu Diproses', (string) $pendingProcessCount)
                ->description('Status Dibayar & Diproses')
                ->color($pendingProcessCount > 0 ? 'warning' : 'gray'),
            Stat::make('Stok Varian Kritis', (string) $lowStockVariants)
                ->description("Unit bekas tersedia: {$availableUnits}")
                ->color($lowStockVariants > 0 ? 'danger' : 'success'),
            Stat::make('Klaim Garansi Aktif', (string) $openClaims)
                ->description('Menunggu pemeriksaan / penyelesaian')
                ->color($openClaims > 0 ? 'info' : 'gray'),
        ];
    }
}
