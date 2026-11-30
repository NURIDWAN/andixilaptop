<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSpec extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'processor_brand',
        'processor_model',
        'ram_gb',
        'ram_type',
        'storage_gb',
        'storage_type',
        'screen_size_inch',
        'screen_resolution',
        'gpu_brand',
        'gpu_model',
        'battery_wh',
        'os',
        'weight_grams',
        'extra_specs',
    ];

    protected function casts(): array
    {
        return [
            'ram_gb' => 'integer',
            'storage_gb' => 'integer',
            'screen_size_inch' => 'float',
            'weight_grams' => 'integer',
            'extra_specs' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
