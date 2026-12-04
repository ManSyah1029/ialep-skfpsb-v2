<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'provider',
        'stripe_session_id',
        'stripe_payment_intent_id',
        'amount',
        'currency',
        'status',
        'refund_id',
        'refund_reason',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payload' => 'array',
        ];
    }

    public function getCheckoutUrlAttribute(): ?string
    {
        $url = $this->payload['checkout_url'] ?? null;

        return is_string($url) && $url !== '' ? $url : null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
