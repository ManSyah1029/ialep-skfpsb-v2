<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class InventoryMovement extends Model
{
    use HasFactory;

    public const TYPE_STOCK_IN = 'stock_in';
    public const TYPE_ORDER_RESERVATION = 'order_reservation';
    public const TYPE_RESERVATION_RELEASE = 'reservation_release';
    public const TYPE_ORDER_DEDUCTION = 'order_deduction';
    public const TYPE_FARM_FEED = 'farm_feed_consumption';
    public const TYPE_MANUAL_ADJUSTMENT = 'manual_adjustment';

    protected $fillable = [
        'product_id',
        'operating_unit_id',
        'movement_type',
        'quantity_change',
        'balance_after',
        'reference_type',
        'reference_id',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
