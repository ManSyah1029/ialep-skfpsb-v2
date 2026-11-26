<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\OperatingUnit;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Operating Units', 'header' => 'Operating Units Management'])]
class OperatingUnitManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public string $typeFilter = '';

    public bool $showModal = false;
    public ?int $editingUnitId = null;

    public string $name = '';
    public string $code = '';
    public string $type = 'estate';
    public string $location = '';
    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $unitId): void
    {
        $unit = OperatingUnit::query()->findOrFail($unitId);

        $this->editingUnitId = $unit->id;
        $this->name = $unit->name;
        $this->code = $unit->code;
        $this->type = $unit->type;
        $this->location = $unit->location ?? '';
        $this->is_active = $unit->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveUnit(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('operating_units', 'code')->ignore($this->editingUnitId),
            ],
            'type' => ['required', Rule::in(['estate', 'feedlot', 'breedlot', 'warehouse', 'hq'])],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'type' => $validated['type'],
            'location' => $validated['location'] ?: null,
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingUnitId === null) {
            $unit = OperatingUnit::query()->create($payload);
            AuditLog::record('operating_unit.created', $unit, null, $payload);
            session()->flash('status', "Operating unit {$unit->name} created.");
        } else {
            $unit = OperatingUnit::query()->findOrFail($this->editingUnitId);
            $old = $unit->only(['name', 'code', 'type', 'location', 'is_active']);
            $unit->update($payload);
            AuditLog::record('operating_unit.updated', $unit, $old, $payload);
            session()->flash('status', "Operating unit {$unit->name} updated.");
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleStatus(int $unitId): void
    {
        $unit = OperatingUnit::query()->findOrFail($unitId);
        $old = $unit->is_active;
        $unit->update(['is_active' => ! $old]);

        AuditLog::record('operating_unit.status_toggled', $unit, ['is_active' => $old], ['is_active' => $unit->is_active]);

        session()->flash('status', "{$unit->name} is now " . ($unit->is_active ? 'active' : 'inactive') . '.');
    }

    private function resetForm(): void
    {
        $this->editingUnitId = null;
        $this->name = '';
        $this->code = '';
        $this->type = 'estate';
        $this->location = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $units = OperatingUnit::query()
            ->withCount('users')
            ->when($this->search !== '', function ($query) {
                $term = '%' . $this->search . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('location', 'like', $term);
                });
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.admin.operating-unit-management', [
            'units' => $units,
        ]);
    }
}
