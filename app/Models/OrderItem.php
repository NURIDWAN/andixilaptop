<?php

namespace App\Models;

use App\Enums\WarrantyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'product_unit_id',
        'product_name_snapshot',
        'variant_name_snapshot',
        'sku_snapshot',
        'serial_number',
        'unit_price',
        'quantity',
        'subtotal',
        'weight_grams',
        'warranty_type',
        'warranty_duration_months',
        'is_laptop',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'subtotal' => 'integer',
            'weight_grams' => 'integer',
            'warranty_type' => WarrantyType::class,
            'warranty_duration_months' => 'integer',
            'is_laptop' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function warranty(): HasOne
    {
        return $this->hasOne(Warranty::class);
    }
}
