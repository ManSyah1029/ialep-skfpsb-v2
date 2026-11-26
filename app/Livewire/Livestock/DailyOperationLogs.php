<?php

namespace App\Livewire\Livestock;

use App\Models\AuditLog;
use App\Models\DailyOperationLog;
use App\Models\OperatingUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Daily Operation Logs', 'header' => 'Daily Operation Logs'])]
class DailyOperationLogs extends Component
{
    use WithPagination;

    public string $activityTab = '';
    public string $unitFilter = '';

    public bool $showModal = false;
    public ?int $operating_unit_id = null;
    public string $log_date = '';
    public string $activity_type = 'pasture_grazing';
    public string $pasture_block = '';
    public string $driver_name = '';
    public string $vehicle_plate = '';
    public string $task_description = '';
    public string $cattle_headcount = '';
    public string $status = 'completed';

    public function updatingActivityTab(): void
    {
        $this->resetPage();
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->reset(['pasture_block', 'driver_name', 'vehicle_plate', 'task_description', 'cattle_headcount']);
        $this->log_date = now('Asia/Kuala_Lumpur')->format('Y-m-d');
        $this->activity_type = $this->activityTab !== '' ? $this->activityTab : 'pasture_grazing';
        $this->status = 'completed';
        $this->operating_unit_id = Auth::user()->operating_unit_id
            ?? OperatingUnit::query()->where('is_active', true)->value('id');
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveLog(): void
    {
        $validated = $this->validate([
            'operating_unit_id' => ['required', 'integer', 'exists:operating_units,id'],
            'log_date' => ['required', 'date'],
            'activity_type' => ['required', Rule::in(['pasture_grazing', 'driver_assignment', 'routine_task', 'herd_inspection'])],
            'pasture_block' => ['nullable', 'string', 'max:255'],
            'driver_name' => ['nullable', 'string', 'max:255'],
            'vehicle_plate' => ['nullable', 'string', 'max:50'],
            'task_description' => ['required', 'string', 'max:2000'],
            'cattle_headcount' => ['nullable', 'integer', 'min:0', 'max:50000'],
            'status' => ['required', Rule::in(['pending', 'completed'])],
        ]);

        $log = DailyOperationLog::query()->create([
            'operating_unit_id' => $validated['operating_unit_id'],
            'log_date' => $validated['log_date'],
            'activity_type' => $validated['activity_type'],
            'pasture_block' => $validated['pasture_block'] ?: null,
            'driver_name' => $validated['driver_name'] ?: null,
            'vehicle_plate' => $validated['vehicle_plate'] ? strtoupper(trim($validated['vehicle_plate'])) : null,
            'task_description' => $validated['task_description'],
            'cattle_headcount' => $validated['cattle_headcount'] !== '' ? (int) $validated['cattle_headcount'] : null,
            'status' => $validated['status'],
            'recorded_by' => Auth::id(),
        ]);

        AuditLog::record('daily_log.created', $log, null, [
            'activity_type' => $log->activity_type,
            'operating_unit_id' => $log->operating_unit_id,
        ]);

        $this->showModal = false;
        session()->flash('status', 'Daily operation log recorded.');
    }

    public function toggleStatus(int $id): void
    {
        $log = DailyOperationLog::query()->findOrFail($id);
        $next = $log->status === 'completed' ? 'pending' : 'completed';
        $log->update(['status' => $next]);

        session()->flash('status', "Operation log marked as {$next}.");
    }

    public function render()
    {
        $logs = DailyOperationLog::query()
            ->with(['operatingUnit', 'recorder'])
            ->when($this->activityTab !== '', fn ($q) => $q->where('activity_type', $this->activityTab))
            ->when($this->unitFilter !== '', fn ($q) => $q->where('operating_unit_id', $this->unitFilter))
            ->orderByDesc('log_date')
            ->orderByDesc('id')
            ->paginate(12);

        $units = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.livestock.daily-operation-logs', [
            'logs' => $logs,
            'units' => $units,
        ]);
    }
}
