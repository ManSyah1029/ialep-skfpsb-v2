<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CalvingRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'certificate_no',
        'dam_id',
        'sire_id',
        'calf_id',
        'operating_unit_id',
        'calving_date',
        'birth_weight_kg',
        'calving_ease',
        'remarks',
        'recorded_by',
        'approved_by',
        'approved_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'calving_date' => 'date',
            'birth_weight_kg' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function dam(): BelongsTo
    {
        return $this->belongsTo(Cattle::class, 'dam_id');
    }

    public function sire(): BelongsTo
    {
        return $this->belongsTo(Cattle::class, 'sire_id');
    }

    public function calf(): BelongsTo
    {
        return $this->belongsTo(Cattle::class, 'calf_id');
    }

    public function operatingUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function generateCertificateNo(?int $year = null): string
    {
        $year = $year ?? (int) now()->format('Y');
        $prefix = "LCC-{$year}-";

        $latest = static::query()
            ->where('certificate_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('certificate_no');

        $nextSeq = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Atomically register a newborn calf and create its Livestock Calving Certificate (LCC).
     *
     * @param  array<string, mixed>  $data
     */
    public static function registerWithCalf(array $data, int $userId): self
    {
        return DB::transaction(function () use ($data, $userId): self {
            $dam = Cattle::query()->lockForUpdate()->findOrFail($data['dam_id']);
            if ($dam->gender !== 'female') {
                throw new InvalidArgumentException('Selected dam must be female.');
            }

            if (! empty($data['sire_id'])) {
                $sire = Cattle::query()->findOrFail($data['sire_id']);
                if ($sire->gender !== 'male') {
                    throw new InvalidArgumentException('Selected sire must be male.');
                }
            }

            $calf = Cattle::query()->create([
                'tag_number' => strtoupper(trim($data['calf_tag_number'])),
                'name' => $data['calf_name'] ?: null,
                'category' => 'calf',
                'gender' => $data['calf_gender'],
                'breed' => $data['calf_breed'],
                'coat_color' => $data['calf_coat_color'],
                'date_of_birth' => $data['calving_date'],
                'birth_weight_kg' => $data['birth_weight_kg'],
                'current_weight_kg' => $data['birth_weight_kg'],
                'sire_id' => $data['sire_id'] ?: null,
                'dam_id' => $dam->id,
                'operating_unit_id' => $data['operating_unit_id'],
                'status' => 'active',
                'remarks' => $data['remarks'] ?: null,
                'created_by' => $userId,
            ]);

            $record = static::query()->create([
                'certificate_no' => static::generateCertificateNo((int) date('Y', strtotime($data['calving_date']))),
                'dam_id' => $dam->id,
                'sire_id' => $data['sire_id'] ?: null,
                'calf_id' => $calf->id,
                'operating_unit_id' => $data['operating_unit_id'],
                'calving_date' => $data['calving_date'],
                'birth_weight_kg' => $data['birth_weight_kg'],
                'calving_ease' => $data['calving_ease'],
                'remarks' => $data['remarks'] ?: null,
                'recorded_by' => $userId,
                'status' => 'pending',
            ]);

            AuditLog::record('calving.registered', $record, null, [
                'certificate_no' => $record->certificate_no,
                'calf_id' => $calf->id,
                'calf_tag' => $calf->tag_number,
                'dam_id' => $dam->id,
            ], $userId);

            return $record;
        });
    }

    public function approveBy(User $approver): void
    {
        if (! $approver->isAdmin()) {
            throw new AuthorizationException('Only System Administrators can approve LCC records.');
        }

        if ($this->status === 'approved') {
            return;
        }

        $this->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('calving.approved', $this, ['status' => 'pending'], [
            'status' => 'approved',
            'approved_by' => $approver->id,
        ], $approver->id);
    }
}
