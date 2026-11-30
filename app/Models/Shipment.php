<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    protected $fillable = [
        'order_id',
        'courier',
        'service',
        'tracking_number',
        'tracking_status',
        'tracking_payload',
        'shipped_at',
        'delivered_at',
        'last_tracked_at',
    ];

    protected function casts(): array
    {
        return [
            'tracking_payload' => 'array',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'last_tracked_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
