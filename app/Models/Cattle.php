<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Cattle extends Model
{
    use HasFactory;

    public const MIN_MARKET_WEIGHT_KG = 150.0;

    protected $table = 'cattle';

    protected $fillable = [
        'tag_number',
        'name',
        'category',
        'gender',
        'breed',
        'coat_color',
        'date_of_birth',
        'birth_weight_kg',
        'current_weight_kg',
        'sire_id',
        'dam_id',
        'operating_unit_id',
        'status',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'birth_weight_kg' => 'decimal:2',
            'current_weight_kg' => 'decimal:2',
        ];
    }

    /**
     * Exclude calves and underage/lightweight animals below market weight from public sale listings.
     */
    public function scopeMarketReady(Builder $query): Builder
    {
        return $query
            ->where('status', 'active')
            ->where('category', '!=', 'calf')
            ->where(function (Builder $q): void {
                $q->whereNull('current_weight_kg')
                    ->orWhere('current_weight_kg', '>=', self::MIN_MARKET_WEIGHT_KG);
            });
    }

    /**
     * Age in years and months, e.g. "2 yr 3 mo", or null when no birth date is recorded.
     */
    public function getAgeLabelAttribute(): ?string
    {
        if (! $this->date_of_birth || $this->date_of_birth->isFuture()) {
            return null;
        }

        $months = (int) $this->date_of_birth->diffInMonths(now());
        $years = intdiv($months, 12);
        $rest = $months % 12;

        return match (true) {
            $months < 1 => 'Under 1 mo',
            $years === 0 => "{$rest} mo",
            $rest === 0 => "{$years} yr",
            default => "{$years} yr {$rest} mo",
        };
    }

    public function getLineageLabelAttribute(): string
    {
        if (! $this->sire && ! $this->dam) {
            return 'Foundation stock';
        }

        $parts = [];
        if ($this->sire) {
            $parts[] = "Sire: {$this->sire->tag_number}";
        }
        if ($this->dam) {
            $parts[] = "Dam: {$this->dam->tag_number}";
        }

        return implode(' / ', $parts);
    }

    public function sire(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sire_id');
    }

    public function dam(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dam_id');
    }

    public function offspringAsSire(): HasMany
    {
        return $this->hasMany(self::class, 'sire_id');
    }

    public function offspringAsDam(): HasMany
    {
        return $this->hasMany(self::class, 'dam_id');
    }

    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function healthRecords(): HasMany
    {
        return $this->hasMany(HealthRecord::class)->orderByDesc('record_date');
    }

    public function mortalityRecord(): HasOne
    {
        return $this->hasOne(MortalityRecord::class);
    }

    public function calvingAsDam(): HasMany
    {
        return $this->hasMany(CalvingRecord::class, 'dam_id')->orderByDesc('calving_date');
    }

    public function calvingAsSire(): HasMany
    {
        return $this->hasMany(CalvingRecord::class, 'sire_id')->orderByDesc('calving_date');
    }

    public function calvingAsCalf(): HasOne
    {
        return $this->hasOne(CalvingRecord::class, 'calf_id');
    }

    public function voucherItems(): HasMany
    {
        return $this->hasMany(CattleVoucherItem::class)->latest('id');
    }

    /**
     * Validate sire and dam lineage rules to prevent invalid or circular references.
     *
     * @return array<string, string>
     */
    public static function validateLineage(?int $cattleId, ?int $sireId, ?int $damId): array
    {
        $errors = [];

        if ($cattleId !== null) {
            if ($sireId !== null && $sireId === $cattleId) {
                $errors['sire_id'] = 'An animal cannot be its own sire.';
            }
            if ($damId !== null && $damId === $cattleId) {
                $errors['dam_id'] = 'An animal cannot be its own dam.';
            }
        }

        if ($sireId !== null && $damId !== null && $sireId === $damId) {
            $errors['dam_id'] = 'Sire and dam cannot be the same animal.';
        }

        if ($sireId !== null) {
            $sire = static::query()->select(['id', 'gender', 'sire_id', 'dam_id'])->find($sireId);
            if (! $sire) {
                $errors['sire_id'] = 'Selected sire was not found.';
            } elseif ($sire->gender !== 'male') {
                $errors['sire_id'] = 'Sire must be male.';
            } elseif ($cattleId !== null && static::hasAncestor($sireId, $cattleId)) {
                $errors['sire_id'] = 'Circular lineage detected in sire ancestry.';
            }
        }

        if ($damId !== null) {
            $dam = static::query()->select(['id', 'gender', 'sire_id', 'dam_id'])->find($damId);
            if (! $dam) {
                $errors['dam_id'] = 'Selected dam was not found.';
            } elseif ($dam->gender !== 'female') {
                $errors['dam_id'] = 'Dam must be female.';
            } elseif ($cattleId !== null && static::hasAncestor($damId, $cattleId)) {
                $errors['dam_id'] = 'Circular lineage detected in dam ancestry.';
            }
        }

        return $errors;
    }

    protected static function hasAncestor(int $startId, int $targetAncestorId): bool
    {
        $visited = [];
        $queue = [$startId];

        while ($queue !== []) {
            $currentId = array_shift($queue);
            if ($currentId === $targetAncestorId) {
                return true;
            }
            if (isset($visited[$currentId])) {
                continue;
            }
            $visited[$currentId] = true;

            $node = static::query()->select(['id', 'sire_id', 'dam_id'])->find($currentId);
            if (! $node) {
                continue;
            }
            if ($node->sire_id !== null) {
                $queue[] = $node->sire_id;
            }
            if ($node->dam_id !== null) {
                $queue[] = $node->dam_id;
            }
        }

        return false;
    }
}
