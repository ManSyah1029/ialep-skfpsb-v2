<?php

namespace App\Livewire\Livestock;

use App\Models\AuditLog;
use App\Models\Cattle;
use App\Models\HealthRecord;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Health & Treatment Logs', 'header' => 'Health & Treatment Monitoring'])]
class HealthRecords extends Component
{
    use WithPagination;

    public string $search = '';
    public string $typeFilter = '';
    public string $statusFilter = '';

    public bool $showModal = false;
    public ?int $editingId = null;

    public ?int $cattle_id = null;
    public ?int $operating_unit_id = null;
    public string $record_date = '';
    public string $record_type = 'routine_checkup';
    public string $diagnosis = '';
    public string $treatment_given = '';
    public string $medication_name = '';
    public string $dosage = '';
    public string $vet_or_officer_name = '';
    public string $next_follow_up_date = '';
    public string $status = 'ongoing';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->record_date = now('Asia/Kuala_Lumpur')->format('Y-m-d');
        $this->operating_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $record = HealthRecord::query()->findOrFail($id);

        $this->editingId = $record->id;
        $this->cattle_id = $record->cattle_id;
        $this->operating_unit_id = $record->operating_unit_id;
        $this->record_date = $record->record_date->format('Y-m-d');
        $this->record_type = $record->record_type;
        $this->diagnosis = $record->diagnosis;
        $this->treatment_given = $record->treatment_given;
        $this->medication_name = $record->medication_name ?? '';
        $this->dosage = $record->dosage ?? '';
        $this->vet_or_officer_name = $record->vet_or_officer_name;
        $this->next_follow_up_date = $record->next_follow_up_date?->format('Y-m-d') ?? '';
        $this->status = $record->status;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveRecord(): void
    {
        $validated = $this->validate([
            'cattle_id' => ['required', 'integer', 'exists:cattle,id'],
            'operating_unit_id' => ['required', 'integer', 'exists:operating_units,id'],
            'record_date' => ['required', 'date'],
            'record_type' => ['required', Rule::in(['vaccination', 'deworming', 'illness_treatment', 'routine_checkup'])],
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment_given' => ['required', 'string', 'max:2000'],
            'medication_name' => ['nullable', 'string', 'max:255'],
            'dosage' => ['nullable', 'string', 'max:100'],
            'vet_or_officer_name' => ['required', 'string', 'max:255'],
            'next_follow_up_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['ongoing', 'recovered'])],
        ]);

        $payload = [
            'cattle_id' => $validated['cattle_id'],
            'operating_unit_id' => $validated['operating_unit_id'],
            'record_date' => $validated['record_date'],
            'record_type' => $validated['record_type'],
            'diagnosis' => $validated['diagnosis'],
            'treatment_given' => $validated['treatment_given'],
            'medication_name' => $validated['medication_name'] ?: null,
            'dosage' => $validated['dosage'] ?: null,
            'vet_or_officer_name' => $validated['vet_or_officer_name'],
            'next_follow_up_date' => $validated['next_follow_up_date'] ?: null,
            'status' => $validated['status'],
        ];

        if ($this->editingId === null) {
            $payload['recorded_by'] = Auth::id();
            $record = HealthRecord::query()->create($payload);
            AuditLog::record('health.created', $record, null, $payload);
            session()->flash('status', 'Health treatment record logged.');
        } else {
            $record = HealthRecord::query()->findOrFail($this->editingId);
            $old = $record->only(array_keys($payload));
            $record->update($payload);
            AuditLog::record('health.updated', $record, $old, $payload);
            session()->flash('status', 'Health treatment record updated.');
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleStatus(int $id): void
    {
        $record = HealthRecord::query()->findOrFail($id);
        $old = $record->status;
        $next = $old === 'ongoing' ? 'recovered' : 'ongoing';
        $record->update(['status' => $next]);

        AuditLog::record('health.status_toggled', $record, ['status' => $old], ['status' => $next]);
        session()->flash('status', "Health record marked as {$next}.");
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->cattle_id = null;
        $this->operating_unit_id = null;
        $this->record_date = '';
        $this->record_type = 'routine_checkup';
        $this->diagnosis = '';
        $this->treatment_given = '';
        $this->medication_name = '';
        $this->dosage = '';
        $this->vet_or_officer_name = '';
        $this->next_follow_up_date = '';
        $this->status = 'ongoing';
        $this->resetValidation();
    }

    public function render()
    {
        $records = HealthRecord::query()
            ->with(['cattle', 'operatingUnit', 'recorder'])
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('diagnosis', 'like', $term)
                        ->orWhere('vet_or_officer_name', 'like', $term)
                        ->orWhereHas('cattle', fn ($c) => $c->where('tag_number', 'like', $term));
                });
            })
            ->when($this->typeFilter !== '', fn ($q) => $q->where('record_type', $this->typeFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->paginate(10);

        $cattleOptions = Cattle::query()->orderBy('tag_number')->get(['id', 'tag_number', 'name', 'status']);
        $units = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.livestock.health-records', [
            'records' => $records,
            'cattleOptions' => $cattleOptions,
            'units' => $units,
        ]);
    }
}
