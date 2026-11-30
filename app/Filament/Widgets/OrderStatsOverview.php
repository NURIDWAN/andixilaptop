<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $activeStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Shipped->value,
        ];

        $total = Order::query()->count();
        $active = Order::query()->whereIn('status', $activeStatuses)->count();
        $revenue = (int) Order::query()
            ->whereIn('status', [
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::Shipped->value,
                OrderStatus::Completed->value,
            ])
            ->sum('grand_total');

        return [
            Stat::make('Total Pesanan', number_format($total, 0, ',', '.'))
                ->description('Semua pesanan')
                ->color('info'),
            Stat::make('Pesanan Aktif', number_format($active, 0, ',', '.'))
                ->description('Dibayar, diproses, atau dikirim')
                ->color($active > 0 ? 'warning' : 'gray'),
            Stat::make('Total Nilai Pesanan', 'Rp '.number_format($revenue, 0, ',', '.'))
                ->description('Pesanan yang sudah dibayar')
                ->color('success'),
        ];
    }
}
