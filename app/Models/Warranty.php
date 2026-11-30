<?php

namespace App\Models;

use App\Enums\WarrantyStatus;
use App\Enums\WarrantyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Warranty extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'serial_number',
        'order_id',
        'order_item_id',
        'product_id',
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
            'warranty_type' => WarrantyType::class,
            'duration_months' => 'integer',
            'starts_at' => 'date',
            'ends_at' => 'date',
            'status' => WarrantyStatus::class,
        ];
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
