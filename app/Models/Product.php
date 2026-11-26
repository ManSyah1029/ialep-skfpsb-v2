<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_category_id',
        'operating_unit_id',
        'sku',
        'name',
        'slug',
        'description',
        'unit_of_measure',
        'price',
        'stock_quantity',
        'reserved_quantity',
        'low_stock_threshold',
        'is_feed_item',
        'image_path',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock_quantity' => 'decimal:2',
            'reserved_quantity' => 'decimal:2',
            'low_stock_threshold' => 'decimal:2',
            'is_feed_item' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getAvailableStockAttribute(): float
    {
        return max(0.0, round((float) $this->stock_quantity - (float) $this->reserved_quantity, 2));
    }

    public function isLowStock(): bool
    {
        return $this->available_stock <= (float) $this->low_stock_threshold;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->orderByDesc('id');
    }

    public function feedingLogs(): HasMany
    {
        return $this->hasMany(FeedingLog::class)->orderByDesc('feeding_date');
    }
}
