<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UnitQcResult extends Model
{
    protected $fillable = [
        'product_unit_id',
        'checked_by',
        'checklist',
        'passed',
        'notes',
        'checked_at',
    ];

    protected function casts(): array
    {
        return [
            'checklist' => 'array',
            'passed' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function productUnit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
