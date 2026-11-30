<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Order extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'order_number',
        'user_id',
        'guest_name',
        'guest_email',
        'guest_phone',
        'status',
        'fulfillment_type',
        'shipping_address_snapshot',
        'shipping_courier',
        'shipping_service',
        'shipping_etd',
        'total_weight_grams',
        'subtotal_amount',
        'discount_amount',
        'shipping_amount',
        'shipping_subsidy_amount',
        'insurance_amount',
        'packing_amount',
        'payment_fee_amount',
        'grand_total',
        'voucher_code',
        'notes',
        'admin_notes',
        'payment_expires_at',
        'paid_at',
        'shipped_at',
        'completed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'shipping_address_snapshot' => 'array',
            'total_weight_grams' => 'integer',
            'subtotal_amount' => 'integer',
            'discount_amount' => 'integer',
            'shipping_amount' => 'integer',
            'shipping_subsidy_amount' => 'integer',
            'insurance_amount' => 'integer',
            'packing_amount' => 'integer',
            'payment_fee_amount' => 'integer',
            'grand_total' => 'integer',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'admin_notes'])
            ->logOnlyDirty();
    }

    public function customerPhone(): ?string
    {
        return $this->guest_phone
            ?? $this->shipping_address_snapshot['phone']
            ?? $this->user?->phone;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('created_at');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnRequest::class);
    }
}
