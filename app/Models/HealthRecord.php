<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'cattle_id',
        'operating_unit_id',
        'record_date',
        'record_type',
        'diagnosis',
        'treatment_given',
        'medication_name',
        'dosage',
        'vet_or_officer_name',
        'next_follow_up_date',
        'status',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'next_follow_up_date' => 'date',
        ];
    }

    public function cattle(): BelongsTo
    {
        return $this->belongsTo(Cattle::class);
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
