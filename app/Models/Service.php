<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'badge',
        'description',
        'price_from',
        'price_label',
        'estimated_duration',
        'warranty_label',
        'show_in_pricing_table',
        'is_cart_addon',
        'addon_prompt',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_from' => 'integer',
            'show_in_pricing_table' => 'boolean',
            'is_cart_addon' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ServiceBooking::class);
    }

    public function displayPrice(): string
    {
        if (filled($this->price_label)) {
            return (string) $this->price_label;
        }

        if ($this->price_from > 0) {
            return 'Mulai Rp'.number_format($this->price_from, 0, ',', '.');
        }

        return 'Hubungi Teknisi';
    }
}
