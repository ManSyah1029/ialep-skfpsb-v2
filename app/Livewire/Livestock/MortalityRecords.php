<?php

namespace App\Livewire\Livestock;

use App\Models\Cattle;
use App\Models\MortalityRecord;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Mortality Records (LMC)', 'header' => 'Mortality Records (LMC)'])]
class MortalityRecords extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';

    public bool $showModal = false;
    public bool $confirmMortality = false;

    public ?int $cattle_id = null;
    public ?int $operating_unit_id = null;
    public string $date_of_death = '';
    public string $cause_of_death = '';
    public string $post_mortem_findings = '';
    public string $carcass_disposal_method = 'buried';

    /** @var array<string, string> */
    public array $organ_inspection_logs = [
        'lungs' => '',
        'liver' => '',
        'heart' => '',
        'rumen' => '',
        'intestines' => '',
        'spleen' => '',
        'kidneys' => '',
    ];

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

    public function updatedOperatingUnitId(): void
    {
        if ($this->cattle_id === null) {
            return;
        }

        $matchesUnit = Cattle::query()
            ->where('id', $this->cattle_id)
            ->where('status', 'active')
            ->when($this->operating_unit_id !== null, fn ($q) => $q->where('operating_unit_id', $this->operating_unit_id))
            ->exists();

        if (! $matchesUnit) {
            $this->cattle_id = null;
            $this->confirmMortality = false;
        }
    }

    public function openCreateModal(): void
    {
        $this->reset(['cattle_id', 'cause_of_death', 'post_mortem_findings']);
        $this->date_of_death = now('Asia/Kuala_Lumpur')->format('Y-m-d');
        $this->carcass_disposal_method = 'buried';
        $this->operating_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->organ_inspection_logs = array_fill_keys(array_keys(MortalityRecord::ORGANS), '');
        $this->resetValidation();
        $this->confirmMortality = false;
        $this->showModal = true;
    }

    public function fillRemainingOrgansAsNormal(): void
    {
        foreach (array_keys(MortalityRecord::ORGANS) as $organKey) {
            $current = trim((string) ($this->organ_inspection_logs[$organKey] ?? ''));
            if ($current === '') {
                $this->organ_inspection_logs[$organKey] = 'Normal';
                $this->resetErrorBag("organ_inspection_logs.{$organKey}");
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function validationRules(): array
    {
        $rules = [
            'cattle_id' => ['required', 'integer', 'exists:cattle,id', 'unique:mortality_records,cattle_id'],
            'operating_unit_id' => ['required', 'integer', 'exists:operating_units,id'],
            'date_of_death' => ['required', 'date'],
            'cause_of_death' => ['required', 'string', 'max:255'],
            'post_mortem_findings' => ['required', 'string', 'max:3000'],
            'carcass_disposal_method' => ['required', Rule::in(['buried', 'incinerated', 'other'])],
        ];

        foreach (array_keys(MortalityRecord::ORGANS) as $organKey) {
            $rules["organ_inspection_logs.{$organKey}"] = ['required', 'string', 'max:500'];
        }

        return $rules;
    }

    public function prepareConfirmation(): void
    {
        $this->validate($this->validationRules());
        $this->confirmMortality = true;
    }

    public function saveMortality(): void
    {
        $validated = $this->validate($this->validationRules());

        $record = MortalityRecord::registerMortality($validated, Auth::id());

        $this->confirmMortality = false;
        $this->showModal = false;
        session()->flash('status', "Mortality certificate {$record->certificate_no} recorded and animal marked deceased.");
    }

    public function approveRecord(int $recordId): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only System Administrators can approve LMC records.');
        }

        $record = MortalityRecord::query()->findOrFail($recordId);
        $record->approveBy(Auth::user());

        session()->flash('status', "Mortality certificate {$record->certificate_no} approved.");
    }

    public function render()
    {
        $records = MortalityRecord::query()
            ->with(['cattle', 'operatingUnit', 'recorder', 'approver'])
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('certificate_no', 'like', $term)
                        ->orWhere('cause_of_death', 'like', $term)
                        ->orWhereHas('cattle', fn ($c) => $c->where('tag_number', 'like', $term));
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderByDesc('date_of_death')
            ->orderByDesc('id')
            ->paginate(10);

        $eligibleCattle = Cattle::query()
            ->where('status', 'active')
            ->when($this->operating_unit_id !== null, fn ($q) => $q->where('operating_unit_id', $this->operating_unit_id))
            ->orderBy('tag_number')
            ->get(['id', 'tag_number', 'name', 'operating_unit_id']);

        $units = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();

        $selectedAnimal = $this->cattle_id
            ? Cattle::query()->with('operatingUnit')->find($this->cattle_id)
            : null;
        $selectedUnit = $this->operating_unit_id
            ? $units->firstWhere('id', $this->operating_unit_id) ?? OperatingUnit::query()->find($this->operating_unit_id)
            : null;

        return view('livewire.livestock.mortality-records', [
            'records' => $records,
            'eligibleCattle' => $eligibleCattle,
            'selectedAnimal' => $selectedAnimal,
            'selectedUnit' => $selectedUnit,
            'units' => $units,
            'organs' => MortalityRecord::ORGANS,
        ]);
    }
}
