<?php

namespace App\Models;

use App\Enums\UnitGrade;
use App\Enums\UnitStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class ProductUnit extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, LogsActivity;

    protected $fillable = [
        'product_id',
        'unit_code',
        'serial_number',
        'slug',
        'grade',
        'battery_health_percent',
        'battery_cycle_count',
        'accessories_included',
        'minus_notes',
        'spec_overrides',
        'source_type',
        'cost_price',
        'selling_price',
        'weight_grams',
        'warranty_duration_months',
        'status',
        'reserved_until',
        'reserved_token',
    ];

    protected function casts(): array
    {
        return [
            'grade' => UnitGrade::class,
            'battery_health_percent' => 'integer',
            'battery_cycle_count' => 'integer',
            'accessories_included' => 'array',
            'spec_overrides' => 'array',
            'cost_price' => 'integer',
            'selling_price' => 'integer',
            'weight_grams' => 'integer',
            'warranty_duration_months' => 'integer',
            'status' => UnitStatus::class,
            'reserved_until' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'selling_price', 'grade'])
            ->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
    }

    public function hasPassedQc(): bool
    {
        return $this->qcResults()->where('passed', true)->exists();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function qcResults(): HasMany
    {
        return $this->hasMany(UnitQcResult::class)->latest('checked_at');
    }

    public function latestQcResult(): HasOne
    {
        return $this->hasOne(UnitQcResult::class)->latestOfMany('checked_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(UnitStatusHistory::class)->latest('created_at');
    }
}
