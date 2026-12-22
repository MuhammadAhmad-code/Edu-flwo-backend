<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'order_id',
        'gateway_driver',
        'gateway_transaction_id',
        'status',
        'amount_piasters',
        'raw_verified_payload',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_piasters' => 'integer',
            'raw_verified_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
