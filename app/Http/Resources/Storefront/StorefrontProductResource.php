<?php

namespace App\Http\Resources\Storefront;

use App\Enums\StockMode;
use App\Enums\UnitStatus;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class StorefrontProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $media = $this->relationLoaded('media')
                    ? $this->media
                    : collect();
        $imageUrls = $media
            ->filter(fn ($item): bool => in_array($item->collection_name, ['main_image', 'gallery'], true))
            ->sortBy(fn ($item): int => $item->collection_name === 'main_image' ? 0 : 1)
            ->map(fn ($item): string => $item->getUrl())
            ->values()
            ->all();
        $variants = $this->relationLoaded('variants')
            ? $this->variants->where('is_active', true)->values()
            : collect();
        $units = $this->relationLoaded('units')
            ? $this->units->where('status', UnitStatus::Available)->values()
            : collect();

        $totalStock = $this->stock_mode === StockMode::PerUnit
            ? $units->count()
            : (int) $variants->sum('stock_qty');

        $minPrice = $this->base_price;
        if ($this->stock_mode === StockMode::PerUnit && $units->isNotEmpty()) {
            $minPrice = (int) $units->min('selling_price');
        } elseif ($variants->isNotEmpty()) {
            $minPrice = (int) $variants->min('price');
        }

        $reviewsCount = $this->relationLoaded('reviews')
            ? $this->reviews->where('is_approved', true)->count()
            : (int) ($this->reviews_count ?? 0);
        $ratingAvg = $this->relationLoaded('reviews') && $reviewsCount > 0
            ? round((float) $this->reviews->where('is_approved', true)->avg('rating'), 1)
            : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'stock_mode' => $this->stock_mode->value,
            'condition' => $this->condition->value,
            'condition_label' => $this->condition->getLabel(),
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'short_description' => $this->short_description,
            'description' => $this->description,
            'suitable_for' => $this->suitable_for,
            'is_laptop' => $this->is_laptop,
            'warranty_type' => $this->warranty_type->value,
            'warranty_type_label' => $this->warranty_type->getLabel(),
            'warranty_duration_months' => $this->warranty_duration_months,
            'base_price' => $minPrice,
            'compare_at_price' => $this->compare_at_price,
            'is_featured' => $this->is_featured,
            'sales_count' => $this->sales_count,
            'total_stock' => $totalStock,
            'rating_avg' => $ratingAvg,
            'reviews_count' => $reviewsCount,
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'images' => $imageUrls,
            'brand' => $this->relationLoaded('brand') && $this->brand ? [
                'id' => $this->brand->id,
                'name' => $this->brand->name,
                'slug' => $this->brand->slug,
            ] : null,
            'category' => $this->relationLoaded('category') && $this->category ? [
                'id' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ] : null,
            'spec' => $this->relationLoaded('spec') && $this->spec ? [
                'processor_brand' => $this->spec->processor_brand,
                'processor_model' => $this->spec->processor_model,
                'ram_gb' => $this->spec->ram_gb,
                'ram_type' => $this->spec->ram_type,
                'storage_gb' => $this->spec->storage_gb,
                'storage_type' => $this->spec->storage_type,
                'screen_size_inch' => $this->spec->screen_size_inch,
                'screen_resolution' => $this->spec->screen_resolution,
                'gpu_brand' => $this->spec->gpu_brand,
                'gpu_model' => $this->spec->gpu_model,
                'battery_wh' => $this->spec->battery_wh,
                'os' => $this->spec->os,
                'weight_grams' => $this->spec->weight_grams,
                'extra_specs' => $this->spec->extra_specs,
            ] : null,
            'variants' => $variants->map(static fn ($v): array => [
                'id' => $v->id,
                'sku' => $v->sku,
                'name' => $v->name,
                'price' => $v->price,
                'compare_at_price' => $v->compare_at_price,
                'weight_grams' => $v->weight_grams,
                'stock_qty' => $v->stock_qty,
            ])->all(),
            'units' => $units->map(static fn ($u): array => [
                'id' => $u->id,
                'unit_code' => $u->unit_code,
                'slug' => $u->slug,
                'grade' => $u->grade->value,
                'grade_label' => $u->grade->getLabel(),
                'battery_health_percent' => $u->battery_health_percent,
                'battery_cycle_count' => $u->battery_cycle_count,
                'accessories_included' => $u->accessories_included ?? [],
                'minus_notes' => $u->minus_notes,
                'spec_overrides' => $u->spec_overrides ?? [],
                'selling_price' => $u->selling_price,
                'weight_grams' => $u->weight_grams,
                'warranty_duration_months' => $u->warranty_duration_months,
                'status' => $u->status->value,
                'status_label' => $u->status->getLabel(),
                'qc_passed' => $u->hasPassedQc(),
                'latest_qc' => $u->relationLoaded('latestQcResult') && $u->latestQcResult ? [
                    'checklist' => $u->latestQcResult->checklist,
                    'passed' => $u->latestQcResult->passed,
                    'notes' => $u->latestQcResult->notes,
                    'checked_at' => $u->latestQcResult->checked_at?->format('d M Y'),
                ] : null,
            ])->all(),
        ];
    }
}
