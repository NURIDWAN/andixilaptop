<?php

namespace App\Models;

use App\Enums\ProductCondition;
use App\Enums\ProductStatus;
use App\Enums\StockMode;
use App\Enums\WarrantyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity, Searchable, SoftDeletes;

    protected $fillable = [
        'brand_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'stock_mode',
        'condition',
        'status',
        'discontinued_redirect_url',
        'short_description',
        'description',
        'suitable_for',
        'is_laptop',
        'warranty_type',
        'warranty_duration_months',
        'base_price',
        'compare_at_price',
        'is_featured',
        'sales_count',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'stock_mode' => StockMode::class,
            'condition' => ProductCondition::class,
            'status' => ProductStatus::class,
            'is_laptop' => 'boolean',
            'warranty_type' => WarrantyType::class,
            'warranty_duration_months' => 'integer',
            'base_price' => 'integer',
            'compare_at_price' => 'integer',
            'is_featured' => 'boolean',
            'sales_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'status', 'stock_mode', 'base_price'])
            ->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('main_image')->singleFile();
        $this->addMediaCollection('gallery');
    }

    public function toSearchableArray(): array
    {
        $this->loadMissing(['brand', 'category', 'spec']);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'sku' => $this->sku,
            'brand' => $this->brand?->name,
            'category' => $this->category?->name,
            'processor' => $this->spec?->processor_model,
            'gpu' => $this->spec?->gpu_model,
        ];
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function spec(): HasOne
    {
        return $this->hasOne(ProductSpec::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function promotions(): BelongsToMany
    {
        return $this->belongsToMany(Promotion::class, 'promotion_product')
            ->withPivot(['promo_price', 'stock_quota', 'sold_count']);
    }

    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_related', 'product_id', 'related_product_id')
            ->withPivot(['sort_order']);
    }
}
