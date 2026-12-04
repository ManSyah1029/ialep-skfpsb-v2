<?php

namespace App\Livewire\Livestock;

use App\Models\CalvingRecord;
use App\Models\Cattle;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Calving Records (LCC)', 'header' => 'Calving Records (LCC)'])]
class CalvingRecords extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    public bool $showModal = false;

    public ?int $dam_id = null;
    public ?int $sire_id = null;
    public ?int $operating_unit_id = null;
    public string $calving_date = '';
    public string $birth_weight_kg = '';
    public string $calving_ease = 'normal';
    public string $calf_tag_number = '';
    public string $calf_name = '';
    public string $calf_gender = 'female';
    public string $calf_breed = 'Kedah-Kelantan (KK)';
    public string $calf_coat_color = 'Brown';
    public string $remarks = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter']);
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->reset([
            'dam_id', 'sire_id', 'birth_weight_kg', 'calf_tag_number',
            'calf_name', 'remarks',
        ]);
        $this->calving_date = now('Asia/Kuala_Lumpur')->format('Y-m-d');
        $this->calving_ease = 'normal';
        $this->calf_gender = 'female';
        $this->calf_breed = 'Kedah-Kelantan (KK)';
        $this->calf_coat_color = 'Brown';
        $this->operating_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveCalving(): void
    {
        $validated = $this->validate([
            'dam_id' => ['required', 'integer', 'exists:cattle,id'],
            'sire_id' => ['nullable', 'integer', 'exists:cattle,id'],
            'operating_unit_id' => ['required', 'integer', 'exists:operating_units,id'],
            'calving_date' => ['required', 'date'],
            'birth_weight_kg' => ['required', 'numeric', 'min:1', 'max:200'],
            'calving_ease' => ['required', Rule::in(['normal', 'assisted', 'difficult'])],
            'calf_tag_number' => ['required', 'string', 'max:50', 'unique:cattle,tag_number'],
            'calf_name' => ['nullable', 'string', 'max:255'],
            'calf_gender' => ['required', Rule::in(['male', 'female'])],
            'calf_breed' => ['required', 'string', 'max:100'],
            'calf_coat_color' => ['required', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $record = CalvingRecord::registerWithCalf($validated, Auth::id());

        $this->showModal = false;
        session()->flash('status', "Calving certificate {$record->certificate_no} and newborn calf {$validated['calf_tag_number']} registered.");
    }

    public function approveRecord(int $recordId): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only System Administrators can approve LCC records.');
        }

        $record = CalvingRecord::query()->findOrFail($recordId);
        $record->approveBy(Auth::user());

        session()->flash('status', "Calving certificate {$record->certificate_no} approved.");
    }

    public function render()
    {
        $records = CalvingRecord::query()
            ->with(['dam', 'sire', 'calf', 'operatingUnit', 'recorder', 'approver'])
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('certificate_no', 'like', $term)
                        ->orWhereHas('dam', fn ($d) => $d->where('tag_number', 'like', $term))
                        ->orWhereHas('calf', fn ($c) => $c->where('tag_number', 'like', $term));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('calving_date')
            ->orderByDesc('id')
            ->paginate(10);

        $dams = Cattle::query()->where('gender', 'female')->where('status', 'active')->orderBy('tag_number')->get(['id', 'tag_number', 'name']);
        $sires = Cattle::query()->where('gender', 'male')->orderBy('tag_number')->get(['id', 'tag_number', 'name']);
        $units = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.livestock.calving-records', [
            'records' => $records,
            'dams' => $dams,
            'sires' => $sires,
            'units' => $units,
        ]);
    }
}
