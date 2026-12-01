<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LiveCattleRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_no',
        'user_id',
        'cattle_id',
        'requested_category',
        'quantity',
        'preferred_delivery_date',
        'customer_notes',
        'quoted_price',
        'status',
        'reviewed_by',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'preferred_delivery_date' => 'date',
            'quoted_price' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cattle(): BelongsTo
    {
        return $this->belongsTo(Cattle::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function voucher(): HasOne
    {
        return $this->hasOne(CattleVoucher::class, 'live_cattle_request_id')->latestOfMany();
    }

    public static function generateRequestNo(?int $year = null): string
    {
        $year = $year ?? (int) now()->format('Y');
        $prefix = "LCR-{$year}-";

        $latest = static::query()
            ->where('request_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->value('request_no');

        $nextSeq = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
