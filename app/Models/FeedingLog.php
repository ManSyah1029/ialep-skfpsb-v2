<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedingLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'operating_unit_id',
        'product_id',
        'feeding_date',
        'quantity_consumed',
        'cattle_headcount',
        'pasture_or_pen',
        'remarks',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'feeding_date' => 'date',
            'quantity_consumed' => 'decimal:2',
            'cattle_headcount' => 'integer',
        ];
    }

    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
