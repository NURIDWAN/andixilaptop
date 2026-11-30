<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentWebhookLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'gateway',
        'gateway_order_id',
        'event_id',
        'signature_valid',
        'processed',
        'processing_error',
        'payload',
        'received_at',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'processed' => 'boolean',
            'payload' => 'array',
            'received_at' => 'datetime',
        ];
    }
}
