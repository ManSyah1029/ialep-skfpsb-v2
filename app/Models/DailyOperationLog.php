<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyOperationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'operating_unit_id',
        'log_date',
        'activity_type',
        'pasture_block',
        'driver_name',
        'vehicle_plate',
        'task_description',
        'cattle_headcount',
        'status',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'cattle_headcount' => 'integer',
        ];
    }

    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
