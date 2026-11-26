<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'min_order_amount',
        'max_uses',
        'used_count',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function validateForSubtotal(float $subtotal): ?string
    {
        if (! $this->is_active) {
            return 'This coupon code is currently inactive.';
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return 'This coupon code has expired.';
        }

        if ($this->max_uses !== null && $this->used_count >= $this->max_uses) {
            return 'This coupon has reached its maximum usage limit.';
        }

        if ($subtotal < (float) $this->min_order_amount) {
            return 'Minimum order amount of RM ' . number_format((float) $this->min_order_amount, 2) . ' is required.';
        }

        return null;
    }

    public function calculateDiscount(float $subtotal): float
    {
        if ($this->discount_type === 'percentage') {
            $discount = $subtotal * ((float) $this->discount_value / 100);
        } else {
            $discount = (float) $this->discount_value;
        }

        return round(min($subtotal, max(0.0, $discount)), 2);
    }
}
