<?php

namespace App\Models;

use App\Enums\WarrantySource;
use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Warranty extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'warranty_code',
        'generated_at',
        'source_type',
        'serial_number',
        'order_id',
        'order_item_id',
        'product_id',
        'service_id',
        'service_booking_id',
        'user_id',
        'warranty_type',
        'duration_months',
        'starts_at',
        'ends_at',
        'coverage_summary',
        'exclusions',
        'status',
        'void_reason',
        'replaced_from_warranty_id',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
            'source_type' => WarrantySource::class,
            'warranty_type' => WarrantyType::class,
            'duration_months' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => WarrantyStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Warranty $warranty): void {
            if (blank($warranty->warranty_code)) {
                $warranty->warranty_code = static::generateWarrantyCode();
            }

            if ($warranty->generated_at === null) {
                $warranty->generated_at = now();
            }

            if ($warranty->source_type === null) {
                $warranty->source_type = ($warranty->service_id !== null || $warranty->service_booking_id !== null)
                    ? WarrantySource::Service
                    : WarrantySource::Product;
            }
        });
    }

    public static function generateWarrantyCode(): string
    {
        do {
            $code = 'WRN-'.now()->format('Ymd').'-'.strtoupper(Str::random(5));
        } while (static::query()->where('warranty_code', $code)->exists());

        return $code;
    }

    public function itemLabel(): string
    {
        if ($this->source_type === WarrantySource::Service) {
            return $this->service?->title
                ?? $this->serviceBooking?->device_brand_model
                ?? 'Layanan Servis Andixi Laptop';
        }

        return $this->product?->name ?? 'Perangkat Andixi Laptop';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'ends_at', 'void_reason'])
            ->logOnlyDirty();
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === WarrantyStatus::Active
            && $this->ends_at !== null
            && now()->startOfDay()->lte($this->ends_at);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function serviceBooking(): BelongsTo
    {
        return $this->belongsTo(ServiceBooking::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function replacedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_from_warranty_id');
    }
}
