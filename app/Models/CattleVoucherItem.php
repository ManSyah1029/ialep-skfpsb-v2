<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CattleVoucherItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cattle_voucher_id',
        'cattle_id',
        'weight_at_transfer_kg',
        'condition_notes',
    ];

    protected function casts(): array
    {
        return [
            'weight_at_transfer_kg' => 'decimal:2',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(CattleVoucher::class, 'cattle_voucher_id');
    }

    public function cattle(): BelongsTo
    {
        return $this->belongsTo(Cattle::class);
    }
}
