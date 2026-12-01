<?php

namespace App\Livewire\Logistics;

use App\Models\Cattle;
use App\Models\CattleVoucher;
use App\Models\LiveCattleRequest;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Transfer & Logistics Hub', 'header' => 'Digital Transfer & Logistics'])]
class VoucherHub extends Component
{
    use WithFileUploads, WithPagination;

    #[Url]
    public string $typeTab = '';
    public string $statusFilter = '';
    public string $search = '';

    public bool $showModal = false;
    public int $step = 1;

    public string $voucher_type = CattleVoucher::TYPE_CTV;
    public ?int $live_cattle_request_id = null;
    public ?string $linkedRequestNo = null;
    public bool $lockVoucherType = false;
    public ?int $source_unit_id = null;
    public ?int $destination_unit_id = null;
    public string $external_party_name = '';
    public string $external_party_contact = '';
    public string $dispatch_at = '';
    public string $vehicle_plate = '';
    public string $driver_name = '';
    public string $driver_phone = '';
    public string $remarks = '';
    public $supporting_document = null;

    /** @var array<int, int|string> */
    public array $selectedCattleIds = [];

    /** @var array<int, array{weight_at_transfer_kg: string, condition_notes: string}> */
    public array $itemMeta = [];

    public function mount(): void
    {
        $fromRequestId = request()->integer('from_request');
        if ($fromRequestId > 0) {
            $this->prefillFromLiveCattleRequest($fromRequestId);
        }
    }

    public function prefillFromLiveCattleRequest(int $requestId): void
    {
        $req = LiveCattleRequest::query()
            ->with(['user', 'cattle', 'voucher'])
            ->find($requestId);

        if (! $req || $req->status !== 'approved') {
            return;
        }

        if ($req->voucher) {
            session()->flash('status', "Request {$req->request_no} is already linked to {$req->voucher->voucher_no}.");
            $this->redirectRoute('logistics.vouchers.show', $req->voucher);

            return;
        }

        $this->reset([
            'destination_unit_id', 'vehicle_plate', 'driver_name', 'driver_phone',
            'supporting_document', 'selectedCattleIds', 'itemMeta',
        ]);

        $this->typeTab = CattleVoucher::TYPE_SIV;
        $this->voucher_type = CattleVoucher::TYPE_SIV;
        $this->lockVoucherType = true;
        $this->live_cattle_request_id = $req->id;
        $this->linkedRequestNo = $req->request_no;

        $this->external_party_name = $req->user?->name ?? '';
        $contactParts = array_filter([
            $req->user?->phone ? trim($req->user->phone) : null,
            $req->user?->email ? trim($req->user->email) : null,
        ]);
        $this->external_party_contact = Str::limit(implode(' / ', $contactParts), 100, '');

        if ($req->cattle && $req->cattle->status === 'active') {
            $this->source_unit_id = $req->cattle->operating_unit_id;
            $this->selectedCattleIds = [$req->cattle->id];
            $this->itemMeta[$req->cattle->id] = [
                'weight_at_transfer_kg' => $req->cattle->current_weight_kg !== null
                    ? (string) $req->cattle->current_weight_kg
                    : '',
                'condition_notes' => '',
            ];
        } else {
            $this->source_unit_id = Auth::user()->operating_unit_id
                ?? OperatingUnit::query()->where('is_active', true)->value('id');
        }

        $this->dispatch_at = now('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i');
        $this->remarks = "Converted from {$req->request_no}"
            . ($req->quoted_price ? ' (Quoted RM ' . number_format((float) $req->quoted_price, 2) . ')' : '')
            . '.';

        $this->resetValidation();
        $this->step = 1;
        $this->showModal = true;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeTab(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['typeTab', 'statusFilter', 'search']);
        $this->resetPage();
    }

    public function updatedSourceUnitId(): void
    {
        $this->selectedCattleIds = [];
        $this->itemMeta = [];
    }

    public function updatedVoucherType(): void
    {
        if ($this->lockVoucherType) {
            $this->voucher_type = CattleVoucher::TYPE_SIV;

            return;
        }

        $this->selectedCattleIds = [];
        $this->itemMeta = [];
        $this->resetValidation();
    }

    public function openCreateModal(): void
    {
        $this->reset([
            'destination_unit_id', 'external_party_name', 'external_party_contact',
            'vehicle_plate', 'driver_name', 'driver_phone', 'remarks',
            'supporting_document', 'selectedCattleIds', 'itemMeta',
            'live_cattle_request_id', 'linkedRequestNo',
        ]);
        $this->lockVoucherType = false;
        $this->voucher_type = in_array($this->typeTab, ['CTV', 'SIV', 'RECEIVAL'], true)
            ? $this->typeTab
            : CattleVoucher::TYPE_CTV;
        $this->source_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->dispatch_at = now('Asia/Kuala_Lumpur')->format('Y-m-d\TH:i');
        $this->resetValidation();
        $this->step = 1;
        $this->showModal = true;
    }

    /**
     * @return array<string, mixed>
     */
    protected function step1Rules(): array
    {
        return [
            'voucher_type' => ['required', Rule::in([CattleVoucher::TYPE_CTV, CattleVoucher::TYPE_SIV, CattleVoucher::TYPE_RECEIVAL])],
            'source_unit_id' => [
                Rule::requiredIf(fn () => in_array($this->voucher_type, [CattleVoucher::TYPE_CTV, CattleVoucher::TYPE_SIV], true)),
                'nullable',
                'integer',
                'exists:operating_units,id',
            ],
            'destination_unit_id' => [
                Rule::requiredIf(fn () => in_array($this->voucher_type, [CattleVoucher::TYPE_CTV, CattleVoucher::TYPE_RECEIVAL], true)),
                'nullable',
                'integer',
                'exists:operating_units,id',
            ],
            'external_party_name' => [
                Rule::requiredIf(fn () => $this->voucher_type === CattleVoucher::TYPE_SIV),
                'nullable',
                'string',
                'max:255',
            ],
            'external_party_contact' => ['nullable', 'string', 'max:100'],
            'dispatch_at' => ['nullable', 'date'],
            'vehicle_plate' => ['required', 'string', 'max:50'],
            'driver_name' => ['required', 'string', 'max:255'],
            'driver_phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function nextStep(): void
    {
        $validated = $this->validate($this->step1Rules());

        if ($this->voucher_type === CattleVoucher::TYPE_CTV
            && $validated['source_unit_id'] === $validated['destination_unit_id']) {
            $this->step = 1;
            $this->addError('destination_unit_id', 'Destination unit must differ from source unit for a CTV.');
            return;
        }

        $this->step = 2;
    }

    public function createVoucher(): void
    {
        if ($this->lockVoucherType) {
            $this->voucher_type = CattleVoucher::TYPE_SIV;
        }

        $rules = array_merge($this->step1Rules(), [
            'live_cattle_request_id' => ['nullable', 'integer', 'exists:live_cattle_requests,id'],
            'remarks' => ['nullable', 'string', 'max:1500'],
            'supporting_document' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'selectedCattleIds' => ['required', 'array', 'min:1'],
            'selectedCattleIds.*' => ['integer', 'exists:cattle,id'],
        ]);

        $step1Fields = array_keys($this->step1Rules());

        try {
            $validated = $this->validate($rules);
        } catch (ValidationException $e) {
            if (count(array_intersect(array_keys($e->errors()), $step1Fields)) > 0) {
                $this->step = 1;
            }
            throw $e;
        }

        if ($this->voucher_type === CattleVoucher::TYPE_CTV
            && $validated['source_unit_id'] === $validated['destination_unit_id']) {
            $this->step = 1;
            $this->addError('destination_unit_id', 'Destination unit must differ from source unit for a CTV.');
            return;
        }

        $docPath = null;
        if ($this->supporting_document) {
            $docPath = $this->supporting_document->store('vouchers', 'public');
        }

        $items = [];
        foreach ($validated['selectedCattleIds'] as $cattleId) {
            $id = (int) $cattleId;
            $meta = $this->itemMeta[$id] ?? [];
            $items[] = [
                'cattle_id' => $id,
                'weight_at_transfer_kg' => isset($meta['weight_at_transfer_kg']) && $meta['weight_at_transfer_kg'] !== ''
                    ? (float) $meta['weight_at_transfer_kg']
                    : null,
                'condition_notes' => $meta['condition_notes'] ?? null,
            ];
        }

        $voucher = CattleVoucher::createWithItems([
            'voucher_type' => $validated['voucher_type'],
            'live_cattle_request_id' => $validated['live_cattle_request_id'] ?? null,
            'source_unit_id' => $validated['source_unit_id'] ?: null,
            'destination_unit_id' => $validated['destination_unit_id'] ?: null,
            'external_party_name' => $validated['external_party_name'] ?: null,
            'external_party_contact' => $validated['external_party_contact'] ?: null,
            'dispatch_at' => $validated['dispatch_at'] ?: null,
            'vehicle_plate' => $validated['vehicle_plate'],
            'driver_name' => $validated['driver_name'],
            'driver_phone' => $validated['driver_phone'] ?: null,
            'remarks' => $validated['remarks'] ?: null,
            'supporting_document_path' => $docPath,
        ], $items, Auth::id());

        $this->reset(['live_cattle_request_id', 'linkedRequestNo', 'lockVoucherType']);
        $this->showModal = false;
        session()->flash('status', "Voucher {$voucher->voucher_no} issued with " . count($items) . ' cattle.');
    }

    public function render()
    {
        $vouchers = CattleVoucher::query()
            ->with(['sourceUnit', 'destinationUnit', 'issuer'])
            ->withCount('items')
            ->when($this->typeTab !== '', fn ($q) => $q->where('voucher_type', $this->typeTab))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('workflow_status', $this->statusFilter))
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('voucher_no', 'like', $term)
                        ->orWhere('vehicle_plate', 'like', $term)
                        ->orWhere('driver_name', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(10);

        $units = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();

        $availableCattle = Cattle::query()
            ->where('status', 'active')
            ->when(
                $this->source_unit_id && in_array($this->voucher_type, [CattleVoucher::TYPE_CTV, CattleVoucher::TYPE_SIV], true),
                fn ($q) => $q->where('operating_unit_id', $this->source_unit_id)
            )
            ->orderBy('tag_number')
            ->get(['id', 'tag_number', 'name', 'category', 'breed', 'current_weight_kg']);

        return view('livewire.logistics.voucher-hub', [
            'vouchers' => $vouchers,
            'units' => $units,
            'availableCattle' => $availableCattle,
        ]);
    }
}
