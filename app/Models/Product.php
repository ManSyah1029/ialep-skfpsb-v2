<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    public const STORAGE_TYPES = [
        'ambient' => 'Keep dry at room temperature',
        'chilled' => 'Keep chilled',
        'frozen' => 'Keep frozen',
    ];

    protected $fillable = [
        'product_category_id',
        'operating_unit_id',
        'sku',
        'name',
        'slug',
        'description',
        'unit_of_measure',
        'net_weight_kg',
        'storage_type',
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
            'net_weight_kg' => 'decimal:3',
            'price' => 'decimal:2',
            'stock_quantity' => 'decimal:2',
            'reserved_quantity' => 'decimal:2',
            'low_stock_threshold' => 'decimal:2',
            'is_feed_item' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        return self::resolveImageUrl($this->image_path);
    }

    public static function resolveImageUrl(?string $path): ?string
    {
        $normalized = ltrim(trim((string) $path), '/');

        if ($normalized === '') {
            return null;
        }

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return $normalized;
        }

        if (is_file(public_path($normalized))) {
            return asset($normalized);
        }

        if (Storage::disk('public')->exists($normalized)) {
            return asset('storage/' . $normalized);
        }

        return null;
    }

    public function getAvailableStockAttribute(): float
    {
        return max(0.0, round((float) $this->stock_quantity - (float) $this->reserved_quantity, 2));
    }

    public function isLowStock(): bool
    {
        return $this->available_stock <= (float) $this->low_stock_threshold;
    }

    public function getPricePerKgAttribute(): ?float
    {
        $weight = (float) $this->net_weight_kg;

        return $weight > 0 ? round((float) $this->price / $weight, 2) : null;
    }

    /**
     * Avoid repeating "RM X/kg" when the product is already sold per 1kg pack or per kg.
     */
    public function getShowPricePerKgAttribute(): bool
    {
        if ($this->price_per_kg === null) {
            return false;
        }

        $weight = (float) $this->net_weight_kg;
        $unit = strtolower(trim((string) $this->unit_of_measure));

        return abs($weight - 1.0) > 0.0001 && $unit !== 'kg';
    }

    /**
     * What one unit of the price buys, e.g. "50kg bag", "2 kg pack", or "kg".
     */
    public function getPackLabelAttribute(): string
    {
        $unit = trim((string) $this->unit_of_measure);
        $weight = (float) $this->net_weight_kg;

        if ($weight <= 0 || strtolower($unit) === 'kg' || preg_match('/\d/', $unit)) {
            return $unit;
        }

        return self::formatWeight($weight) . ' ' . $unit;
    }

    public function getStockLabelAttribute(): string
    {
        if ($this->available_stock < 1) {
            return 'Out of stock';
        }

        $count = number_format(floor($this->available_stock)) . (strtolower(trim((string) $this->unit_of_measure)) === 'kg' ? ' kg' : '');

        return $this->isLowStock() ? "Low stock: {$count} left" : "{$count} in stock";
    }

    /**
     * Tells the customer why the quantity was refused and what they can still add.
     */
    public function stockLimitMessage(int $alreadyInCart = 0): string
    {
        $available = (int) floor($this->available_stock);

        if ($available < 1) {
            return "{$this->name} is out of stock.";
        }

        if ($alreadyInCart === 0) {
            return "Only {$available} in stock for {$this->name}. Lower the quantity and try again.";
        }

        $remaining = max(0, $available - $alreadyInCart);

        return $remaining === 0
            ? "Your cart already has all {$available} in stock for {$this->name}."
            : "Your cart already has {$alreadyInCart} of the {$available} in stock for {$this->name}. You can add up to {$remaining} more.";
    }

    public function stockClampedMessage(int $clampedQty): string
    {
        $unit = trim((string) $this->unit_of_measure);
        $unitLabel = strtolower($unit) === 'kg'
            ? 'kg'
            : ($unit !== '' ? Str::plural($unit, $clampedQty) : Str::plural('unit', $clampedQty));

        return "Adjusted to {$clampedQty} {$unitLabel} (maximum stock available).";
    }

    public static function formatWeight(float $kg): string
    {
        $decimals = strlen(rtrim(substr(number_format($kg, 3, '.', ''), -3), '0'));

        return number_format($kg, $decimals) . ' kg';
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
