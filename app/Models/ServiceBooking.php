<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceBooking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'service_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'device_brand_model',
        'service_method',
        'issue_description',
        'estimated_cost',
        'final_cost',
        'status',
        'technician_notes',
        'scheduled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost' => 'integer',
            'final_cost' => 'integer',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class);
    }
}
