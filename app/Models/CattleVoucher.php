<?php

namespace App\Models;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use LogicException;

class CattleVoucher extends Model
{
    use HasFactory;

    public const TYPE_CTV = 'CTV';
    public const TYPE_SIV = 'SIV';
    public const TYPE_RECEIVAL = 'RECEIVAL';

    public const STATUS_ISSUED = 'issued';
    public const STATUS_VERIFIED = 'verified';
    public const STATUS_WITNESSED = 'witnessed';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'voucher_no',
        'voucher_type',
        'live_cattle_request_id',
        'source_unit_id',
        'destination_unit_id',
        'external_party_name',
        'external_party_contact',
        'dispatch_at',
        'received_at',
        'vehicle_plate',
        'driver_name',
        'driver_phone',
        'remarks',
        'supporting_document_path',
        'workflow_status',
        'is_locked',
        'issued_by',
        'issued_at',
        'verified_by',
        'verified_at',
        'witnessed_by',
        'witnessed_at',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'dispatch_at' => 'datetime',
            'received_at' => 'datetime',
            'issued_at' => 'datetime',
            'verified_at' => 'datetime',
            'witnessed_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_locked' => 'boolean',
        ];
    }

    public function sourceUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class, 'source_unit_id');
    }

    public function destinationUnit(): BelongsTo
    {
        return $this->belongsTo(OperatingUnit::class, 'destination_unit_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CattleVoucherItem::class);
    }

    public function cattle(): BelongsToMany
    {
        return $this->belongsToMany(Cattle::class, 'cattle_voucher_items')
            ->withPivot(['weight_at_transfer_kg', 'condition_notes'])
            ->withTimestamps();
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function witness(): BelongsTo
    {
        return $this->belongsTo(User::class, 'witnessed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function liveCattleRequest(): BelongsTo
    {
        return $this->belongsTo(LiveCattleRequest::class, 'live_cattle_request_id');
    }

    public function typeLabel(): string
    {
        return match ($this->voucher_type) {
            self::TYPE_CTV => 'Cattle Transfer Voucher (CTV)',
            self::TYPE_SIV => 'Sales Issue Voucher (SIV)',
            self::TYPE_RECEIVAL => 'Cattle Receival Form (CRF)',
            default => $this->voucher_type,
        };
    }

    public static function prefixForType(string $type): string
    {
        return match ($type) {
            self::TYPE_CTV => 'CTV',
            self::TYPE_SIV => 'SIV',
            self::TYPE_RECEIVAL => 'CRF',
            default => 'VCH',
        };
    }

    public static function generateVoucherNo(string $type, ?int $year = null): string
    {
        $year = $year ?? (int) now()->format('Y');
        $prefix = static::prefixForType($type) . "-{$year}-";

        $latest = static::query()
            ->where('voucher_no', 'like', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('voucher_no');

        $nextSeq = $latest ? ((int) substr($latest, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Atomically create a voucher and link its cattle items.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $items
     */
    public static function createWithItems(array $data, array $items, int $userId): self
    {
        return DB::transaction(function () use ($data, $items, $userId): self {
            if ($items === []) {
                throw new LogicException('At least one cattle record must be attached to a voucher.');
            }

            $voucher = static::query()->create([
                'voucher_no' => static::generateVoucherNo($data['voucher_type']),
                'voucher_type' => $data['voucher_type'],
                'live_cattle_request_id' => $data['live_cattle_request_id'] ?? null,
                'source_unit_id' => $data['source_unit_id'] ?? null,
                'destination_unit_id' => $data['destination_unit_id'] ?? null,
                'external_party_name' => $data['external_party_name'] ?? null,
                'external_party_contact' => $data['external_party_contact'] ?? null,
                'dispatch_at' => $data['dispatch_at'] ?? null,
                'received_at' => $data['received_at'] ?? null,
                'vehicle_plate' => strtoupper(trim($data['vehicle_plate'])),
                'driver_name' => $data['driver_name'],
                'driver_phone' => $data['driver_phone'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'supporting_document_path' => $data['supporting_document_path'] ?? null,
                'workflow_status' => self::STATUS_ISSUED,
                'is_locked' => false,
                'issued_by' => $userId,
                'issued_at' => now(),
            ]);

            foreach ($items as $item) {
                $voucher->items()->create([
                    'cattle_id' => $item['cattle_id'],
                    'weight_at_transfer_kg' => $item['weight_at_transfer_kg'] ?? null,
                    'condition_notes' => $item['condition_notes'] ?? null,
                ]);
            }

            AuditLog::record('voucher.issued', $voucher, null, array_filter([
                'voucher_no' => $voucher->voucher_no,
                'voucher_type' => $voucher->voucher_type,
                'cattle_count' => count($items),
                'live_cattle_request_id' => $voucher->live_cattle_request_id,
            ], fn ($v) => $v !== null), $userId);

            return $voucher;
        });
    }

    public function assertUnlocked(): void
    {
        if ($this->is_locked || $this->workflow_status === self::STATUS_APPROVED) {
            throw new LogicException("Voucher {$this->voucher_no} is approved and locked against modifications.");
        }
    }

    public function verifyBy(User $user): void
    {
        if (! $user->isAdmin() && ! $user->isStaff()) {
            throw new AuthorizationException('Unauthorized to verify vouchers.');
        }

        $this->assertUnlocked();

        if ($this->workflow_status !== self::STATUS_ISSUED) {
            throw new LogicException('Only issued vouchers can be verified.');
        }

        $this->update([
            'workflow_status' => self::STATUS_VERIFIED,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        AuditLog::record('voucher.verified', $this, ['workflow_status' => self::STATUS_ISSUED], [
            'workflow_status' => self::STATUS_VERIFIED,
            'verified_by' => $user->id,
        ], $user->id);
    }

    public function witnessBy(User $user): void
    {
        if (! $user->isAdmin() && ! $user->isStaff()) {
            throw new AuthorizationException('Unauthorized to witness vouchers.');
        }

        $this->assertUnlocked();

        if ($this->workflow_status !== self::STATUS_VERIFIED) {
            throw new LogicException('Only verified vouchers can be witnessed.');
        }

        $this->update([
            'workflow_status' => self::STATUS_WITNESSED,
            'witnessed_by' => $user->id,
            'witnessed_at' => now(),
        ]);

        AuditLog::record('voucher.witnessed', $this, ['workflow_status' => self::STATUS_VERIFIED], [
            'workflow_status' => self::STATUS_WITNESSED,
            'witnessed_by' => $user->id,
        ], $user->id);
    }

    public function approveBy(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new AuthorizationException('Only System Administrators can perform final voucher approval.');
        }

        $this->assertUnlocked();

        if ($this->workflow_status !== self::STATUS_WITNESSED) {
            throw new LogicException('Only witnessed vouchers can be approved.');
        }

        DB::transaction(function () use ($user): void {
            $lockedVoucher = static::query()->lockForUpdate()->with('items.cattle')->findOrFail($this->id);
            $lockedVoucher->assertUnlocked();

            $now = now();
            $receivedAt = $lockedVoucher->received_at ?? $now;

            foreach ($lockedVoucher->items as $item) {
                $cattle = Cattle::query()->lockForUpdate()->findOrFail($item->cattle_id);

                if ($lockedVoucher->voucher_type === self::TYPE_CTV) {
                    $cattle->update([
                        'operating_unit_id' => $lockedVoucher->destination_unit_id,
                        'status' => 'active',
                    ]);
                } elseif ($lockedVoucher->voucher_type === self::TYPE_SIV) {
                    $cattle->update([
                        'status' => 'sold',
                    ]);
                } elseif ($lockedVoucher->voucher_type === self::TYPE_RECEIVAL) {
                    $cattle->update([
                        'operating_unit_id' => $lockedVoucher->destination_unit_id,
                        'status' => 'active',
                    ]);
                }
            }

            $lockedVoucher->update([
                'workflow_status' => self::STATUS_APPROVED,
                'is_locked' => true,
                'approved_by' => $user->id,
                'approved_at' => $now,
                'received_at' => in_array($lockedVoucher->voucher_type, [self::TYPE_CTV, self::TYPE_RECEIVAL], true)
                    ? $receivedAt
                    : $lockedVoucher->received_at,
            ]);

            AuditLog::record('voucher.approved', $lockedVoucher, ['workflow_status' => self::STATUS_WITNESSED], [
                'workflow_status' => self::STATUS_APPROVED,
                'is_locked' => true,
                'approved_by' => $user->id,
                'voucher_type' => $lockedVoucher->voucher_type,
            ], $user->id);

            if ($lockedVoucher->voucher_type === self::TYPE_SIV && $lockedVoucher->live_cattle_request_id !== null) {
                $linkedRequest = LiveCattleRequest::query()
                    ->lockForUpdate()
                    ->find($lockedVoucher->live_cattle_request_id);

                if ($linkedRequest && $linkedRequest->status !== 'completed') {
                    $oldRequestStatus = $linkedRequest->status;
                    $linkedRequest->update(['status' => 'completed']);

                    AuditLog::record('live_cattle_request.completed', $linkedRequest, [
                        'status' => $oldRequestStatus,
                    ], [
                        'status' => 'completed',
                        'cattle_voucher_id' => $lockedVoucher->id,
                        'voucher_no' => $lockedVoucher->voucher_no,
                    ], $user->id);
                }
            }
        });

        $this->refresh();
    }

    public function rejectBy(User $user, string $reason): void
    {
        if (! $user->isAdmin()) {
            throw new AuthorizationException('Only System Administrators can reject vouchers.');
        }

        $this->assertUnlocked();

        if ($this->workflow_status === self::STATUS_REJECTED) {
            return;
        }

        $oldStatus = $this->workflow_status;

        $this->update([
            'workflow_status' => self::STATUS_REJECTED,
            'rejection_reason' => trim($reason),
        ]);

        AuditLog::record('voucher.rejected', $this, ['workflow_status' => $oldStatus], [
            'workflow_status' => self::STATUS_REJECTED,
            'rejection_reason' => trim($reason),
        ], $user->id);
    }

    public function delete(): ?bool
    {
        $this->assertUnlocked();

        return parent::delete();
    }
}
