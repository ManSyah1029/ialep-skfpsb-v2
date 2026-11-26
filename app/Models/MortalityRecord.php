<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MortalityRecord extends Model
{
    use HasFactory;

    public const ORGANS = [
        'lungs' => 'Lungs',
        'liver' => 'Liver',
        'heart' => 'Heart',
        'rumen' => 'Stomach / Rumen',
        'intestines' => 'Intestines',
        'spleen' => 'Spleen',
        'kidneys' => 'Kidneys',
    ];

    protected $fillable = [
        'certificate_no',
        'cattle_id',
        'operating_unit_id',
        'date_of_death',
        'cause_of_death',
        'post_mortem_findings',
        'organ_inspection_logs',
        'carcass_disposal_method',
        'recorded_by',
        'approved_by',
        'approved_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'date_of_death' => 'date',
            'organ_inspection_logs' => 'array',
            'approved_at' => 'datetime',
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

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public static function generateCertificateNo(?int $year = null): string
    {
        $year = $year ?? (int) now()->format('Y');
        $prefix = "LMC-{$year}-";

        $latest = static::query()
            ->where('certificate_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('certificate_no');

        $nextSeq = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Atomically create a Livestock Mortality Certificate (LMC) and mark the animal deceased.
     *
     * @param  array<string, mixed>  $data
     */
    public static function registerMortality(array $data, int $userId): self
    {
        return DB::transaction(function () use ($data, $userId): self {
            $cattle = Cattle::query()->lockForUpdate()->findOrFail($data['cattle_id']);

            if ($cattle->status === 'deceased' || static::query()->where('cattle_id', $cattle->id)->exists()) {
                throw new InvalidArgumentException('This animal already has a mortality record or is marked deceased.');
            }

            $oldStatus = $cattle->status;
            $cattle->update(['status' => 'deceased']);

            $record = static::query()->create([
                'certificate_no' => static::generateCertificateNo((int) date('Y', strtotime($data['date_of_death']))),
                'cattle_id' => $cattle->id,
                'operating_unit_id' => $data['operating_unit_id'] ?? $cattle->operating_unit_id,
                'date_of_death' => $data['date_of_death'],
                'cause_of_death' => $data['cause_of_death'],
                'post_mortem_findings' => $data['post_mortem_findings'],
                'organ_inspection_logs' => $data['organ_inspection_logs'],
                'carcass_disposal_method' => $data['carcass_disposal_method'],
                'recorded_by' => $userId,
                'status' => 'pending',
            ]);

            AuditLog::record('mortality.registered', $record, ['cattle_status' => $oldStatus], [
                'certificate_no' => $record->certificate_no,
                'cattle_id' => $cattle->id,
                'cattle_status' => 'deceased',
            ], $userId);

            return $record;
        });
    }

    public function approveBy(User $approver): void
    {
        if (! $approver->isAdmin()) {
            throw new AuthorizationException('Only System Administrators can approve LMC records.');
        }

        if ($this->status === 'approved') {
            return;
        }

        $this->update([
            'status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        AuditLog::record('mortality.approved', $this, ['status' => 'pending'], [
            'status' => 'approved',
            'approved_by' => $approver->id,
        ], $approver->id);
    }
}
