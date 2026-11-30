<?php

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\UnitStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

class ProductFilterService
{
    /**
     * Build catalog query with eager loading and spec filters (EC-01..EC-05, UN-10).
     *
     * @param  array<string, mixed>  $filters
     */
    public function buildQuery(array $filters): Builder
    {
        $query = Product::query()
            ->with([
                'brand:id,name,slug',
                'category:id,name,slug',
                'spec',
                'variants' => fn ($q) => $q->where('is_active', true),
                'units' => fn ($q) => $q->where('status', UnitStatus::Available->value),
            ])
            ->whereIn('status', [ProductStatus::Published->value, ProductStatus::OutOfStock->value]);

        if (filled($filters['search'] ?? null)) {
            $term = trim((string) $filters['search']);
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('sku', 'like', "%{$term}%")
                    ->orWhereHas('brand', fn (Builder $b) => $b->where('name', 'like', "%{$term}%"))
                    ->orWhereHas('spec', fn (Builder $s) => $s->where('processor_model', 'like', "%{$term}%")
                        ->orWhere('gpu_model', 'like', "%{$term}%"));
            });
        }

        if (filled($filters['category'] ?? null)) {
            $slug = (string) $filters['category'];
            $query->whereHas('category', fn (Builder $q) => $q->where('slug', $slug));
        }

        if (filled($filters['brand'] ?? null)) {
            $brands = is_array($filters['brand']) ? $filters['brand'] : explode(',', (string) $filters['brand']);
            $query->whereHas('brand', fn (Builder $q) => $q->whereIn('slug', $brands));
        }

        if (filled($filters['condition'] ?? null)) {
            $query->where('condition', (string) $filters['condition']);
        }

        if (filled($filters['min_price'] ?? null)) {
            $query->where('base_price', '>=', (int) $filters['min_price']);
        }

        if (filled($filters['max_price'] ?? null)) {
            $query->where('base_price', '<=', (int) $filters['max_price']);
        }

        if (filled($filters['processor_brand'] ?? null)) {
            $query->whereHas('spec', fn (Builder $q) => $q->where('processor_brand', (string) $filters['processor_brand']));
        }

        if (filled($filters['ram_gb'] ?? null)) {
            $query->whereHas('spec', fn (Builder $q) => $q->where('ram_gb', '>=', (int) $filters['ram_gb']));
        }

        if (filled($filters['storage_gb'] ?? null)) {
            $query->whereHas('spec', fn (Builder $q) => $q->where('storage_gb', '>=', (int) $filters['storage_gb']));
        }

        if (filled($filters['gpu_brand'] ?? null)) {
            $query->whereHas('spec', fn (Builder $q) => $q->where('gpu_brand', (string) $filters['gpu_brand']));
        }

        if (filled($filters['screen_size'] ?? null)) {
            $query->whereHas('spec', fn (Builder $q) => $q->where('screen_size_inch', (float) $filters['screen_size']));
        }

        if (filled($filters['grade'] ?? null)) {
            $query->whereHas('units', fn (Builder $q) => $q->where('grade', (string) $filters['grade'])
                ->where('status', UnitStatus::Available->value));
        }

        if (filled($filters['min_battery_health'] ?? null)) {
            $query->whereHas('units', fn (Builder $q) => $q->where('battery_health_percent', '>=', (int) $filters['min_battery_health'])
                ->where('status', UnitStatus::Available->value));
        }

        if (! empty($filters['in_stock'])) {
            $query->where(function (Builder $q): void {
                $q->where(function (Builder $qtyQ): void {
                    $qtyQ->where('stock_mode', StockMode::Quantity->value)
                        ->whereHas('variants', fn (Builder $v) => $v->where('is_active', true)->where('stock_qty', '>', 0));
                })->orWhere(function (Builder $unitQ): void {
                    $unitQ->where('stock_mode', StockMode::PerUnit->value)
                        ->whereHas('units', fn (Builder $u) => $u->where('status', UnitStatus::Available->value));
                });
            });
        }

        $sort = (string) ($filters['sort'] ?? 'latest');
        match ($sort) {
            'price_asc' => $query->orderBy('base_price', 'asc'),
            'price_desc' => $query->orderBy('base_price', 'desc'),
            'bestselling' => $query->orderByDesc('sales_count'),
            default => $query->orderByDesc('created_at'),
        };

        return $query;
    }
}
