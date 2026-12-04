<?php

namespace App\Livewire\Livestock;

use App\Models\AuditLog;
use App\Models\Cattle;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Cattle Master Registry', 'header' => 'Cattle Master Registry'])]
class CattleRegistry extends Component
{
    use WithPagination;

    public string $search = '';
    public string $unitFilter = '';
    public string $categoryFilter = '';
    public string $statusFilter = '';

    public bool $showModal = false;
    public ?int $editingCattleId = null;

    public string $tag_number = '';
    public string $name = '';
    public string $category = 'cow';
    public string $gender = 'female';
    public string $breed = 'Kedah-Kelantan (KK)';
    public string $coat_color = 'Brown';
    public string $date_of_birth = '';
    public string $birth_weight_kg = '';
    public string $current_weight_kg = '';
    public ?int $sire_id = null;
    public ?int $dam_id = null;
    public ?int $operating_unit_id = null;
    public string $status = 'active';
    public string $remarks = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        $editId = request()->integer('edit');
        if ($editId > 0 && Cattle::query()->whereKey($editId)->exists()) {
            $this->openEditModal($editId);
        }
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'unitFilter', 'categoryFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->operating_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->showModal = true;
    }

    public function openEditModal(int $cattleId): void
    {
        $cattle = Cattle::query()->findOrFail($cattleId);

        $this->editingCattleId = $cattle->id;
        $this->tag_number = $cattle->tag_number;
        $this->name = $cattle->name ?? '';
        $this->category = $cattle->category;
        $this->gender = $cattle->gender;
        $this->breed = $cattle->breed;
        $this->coat_color = $cattle->coat_color;
        $this->date_of_birth = $cattle->date_of_birth?->format('Y-m-d') ?? '';
        $this->birth_weight_kg = $cattle->birth_weight_kg !== null ? (string) $cattle->birth_weight_kg : '';
        $this->current_weight_kg = $cattle->current_weight_kg !== null ? (string) $cattle->current_weight_kg : '';
        $this->sire_id = $cattle->sire_id;
        $this->dam_id = $cattle->dam_id;
        $this->operating_unit_id = $cattle->operating_unit_id;
        $this->status = $cattle->status;
        $this->remarks = $cattle->remarks ?? '';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveCattle(): void
    {
        $existingCattle = $this->editingCattleId !== null
            ? Cattle::query()->findOrFail($this->editingCattleId)
            : null;

        $allowedStatus = $existingCattle ? $existingCattle->status : 'active';

        $validated = $this->validate([
            'tag_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('cattle', 'tag_number')->ignore($this->editingCattleId),
            ],
            'name' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::in(['bull', 'cow', 'heifer', 'steer', 'calf'])],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'breed' => ['required', 'string', 'max:100'],
            'coat_color' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'birth_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'current_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'sire_id' => ['nullable', 'integer', 'exists:cattle,id'],
            'dam_id' => ['nullable', 'integer', 'exists:cattle,id'],
            'operating_unit_id' => ['required', 'integer', 'exists:operating_units,id'],
            'status' => ['required', Rule::in([$allowedStatus])],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.in' => $existingCattle
                ? 'Manual status changes are blocked. Use official LMC, SIV, or CTV workflows to record mortalities, sales, or transfers.'
                : 'New cattle registrations must start as Active. Record transfers, sales, or mortalities via CTV, SIV, or LMC workflows.',
        ]);

        $lineageErrors = Cattle::validateLineage(
            $this->editingCattleId,
            $validated['sire_id'] ?: null,
            $validated['dam_id'] ?: null
        );

        if ($lineageErrors !== []) {
            foreach ($lineageErrors as $field => $message) {
                $this->addError($field, $message);
            }
            return;
        }

        $payload = [
            'tag_number' => strtoupper(trim($validated['tag_number'])),
            'name' => $validated['name'] ?: null,
            'category' => $validated['category'],
            'gender' => $validated['gender'],
            'breed' => $validated['breed'],
            'coat_color' => $validated['coat_color'],
            'date_of_birth' => $validated['date_of_birth'] ?: null,
            'birth_weight_kg' => $validated['birth_weight_kg'] !== '' ? $validated['birth_weight_kg'] : null,
            'current_weight_kg' => $validated['current_weight_kg'] !== '' ? $validated['current_weight_kg'] : null,
            'sire_id' => $validated['sire_id'] ?: null,
            'dam_id' => $validated['dam_id'] ?: null,
            'operating_unit_id' => $validated['operating_unit_id'],
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?: null,
        ];

        if ($this->editingCattleId === null) {
            $payload['created_by'] = Auth::id();
            $cattle = Cattle::query()->create($payload);
            AuditLog::record('cattle.created', $cattle, null, $payload);
            session()->flash('status', "Cattle {$cattle->tag_number} registered.");
        } else {
            $cattle = Cattle::query()->findOrFail($this->editingCattleId);
            $old = $cattle->only(array_keys($payload));
            $cattle->update($payload);
            AuditLog::record('cattle.updated', $cattle, $old, $payload);
            session()->flash('status', "Cattle {$cattle->tag_number} updated.");
        }

        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->editingCattleId = null;
        $this->tag_number = '';
        $this->name = '';
        $this->category = 'cow';
        $this->gender = 'female';
        $this->breed = 'Kedah-Kelantan (KK)';
        $this->coat_color = 'Brown';
        $this->date_of_birth = '';
        $this->birth_weight_kg = '';
        $this->current_weight_kg = '';
        $this->sire_id = null;
        $this->dam_id = null;
        $this->operating_unit_id = null;
        $this->status = 'active';
        $this->remarks = '';
        $this->resetValidation();
    }

    public function render()
    {
        $cattle = Cattle::query()
            ->with(['operatingUnit', 'sire', 'dam'])
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('tag_number', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('breed', 'like', $term);
                });
            })
            ->when($this->unitFilter !== '', fn ($q) => $q->where('operating_unit_id', $this->unitFilter))
            ->when($this->categoryFilter !== '', fn ($q) => $q->where('category', $this->categoryFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('id')
            ->paginate(12);

        $units = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();
        $sires = Cattle::query()->where('gender', 'male')->orderBy('tag_number')->get(['id', 'tag_number', 'name']);
        $dams = Cattle::query()->where('gender', 'female')->orderBy('tag_number')->get(['id', 'tag_number', 'name']);

        return view('livewire.livestock.cattle-registry', [
            'cattleList' => $cattle,
            'units' => $units,
            'sires' => $sires,
            'dams' => $dams,
        ]);
    }
}
