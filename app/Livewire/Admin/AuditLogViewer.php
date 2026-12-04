<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Audit Trail', 'header' => 'System Audit Trail'])]
class AuditLogViewer extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $actionFilter = '';

    #[Url(except: '')]
    public string $modelFilter = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public ?int $expandedLogId = null;

    public function mount(): void
    {
        if (! Auth::user()?->isAdmin()) {
            abort(403, 'Only System Administrators can view the system audit trail.');
        }
    }

    public function updatingSearch(): void
    {
        $this->expandedLogId = null;
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->expandedLogId = null;
        $this->resetPage();
    }

    public function updatingModelFilter(): void
    {
        $this->expandedLogId = null;
        $this->resetPage();
    }

    public function updatingFrom(): void
    {
        $this->expandedLogId = null;
        $this->resetPage();
    }

    public function updatingTo(): void
    {
        $this->expandedLogId = null;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'actionFilter', 'modelFilter', 'from', 'to', 'expandedLogId']);
        $this->resetPage();
    }

    public function resetDateRange(): void
    {
        $this->reset(['from', 'to', 'expandedLogId']);
        $this->resetPage();
    }

    public function toggleExpand(int $logId): void
    {
        $this->expandedLogId = $this->expandedLogId === $logId ? null : $logId;
    }

    public function closeDetailModal(): void
    {
        $this->expandedLogId = null;
    }

    /**
     * Build a structured, human-readable side-by-side diff for old_values and new_values.
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     * @return array<int, array{key: string, old: string, new: string, state: string, isMultiline: bool}>
     */
    public function formatDiff(?array $oldValues, ?array $newValues): array
    {
        $old = $oldValues ?? [];
        $new = $newValues ?? [];

        $keys = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
        $rows = [];

        foreach ($keys as $key) {
            $hasOld = array_key_exists($key, $old);
            $hasNew = array_key_exists($key, $new);

            $oldFormatted = $hasOld ? $this->stringifyValue($old[$key]) : '';
            $newFormatted = $hasNew ? $this->stringifyValue($new[$key]) : '';

            if (! $hasOld && $hasNew) {
                $state = 'added';
            } elseif ($hasOld && ! $hasNew) {
                $state = 'removed';
            } elseif ($old[$key] !== $new[$key]) {
                $state = 'changed';
            } else {
                $state = 'unchanged';
            }

            $rows[] = [
                'key' => (string) $key,
                'old' => $hasOld ? $oldFormatted : 'Not set',
                'new' => $hasNew ? $newFormatted : 'Removed',
                'state' => $state,
                'isMultiline' => str_contains($oldFormatted, "\n") || str_contains($newFormatted, "\n"),
            ];
        }

        return $rows;
    }

    private function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            if ($value === []) {
                return '[]';
            }

            $encoded = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            return $encoded !== false ? $encoded : '[array]';
        }

        return (string) $value;
    }

    public function render()
    {
        $dateRangeInvalid = $this->from !== '' && $this->to !== '' && $this->to < $this->from;

        if ($dateRangeInvalid) {
            $logs = new LengthAwarePaginator([], 0, 15, 1, [
                'path' => request()->url(),
                'query' => request()->query(),
            ]);
        } else {
            $appTimezone = config('app.timezone', 'UTC');

            $logs = AuditLog::query()
                ->with('user:id,name,email,role')
                ->when($this->search !== '', function ($query) {
                    $term = '%' . trim($this->search) . '%';
                    $query->where(function ($sub) use ($term) {
                        $sub->where('action', 'like', $term)
                            ->orWhere('ip_address', 'like', $term)
                            ->orWhere('auditable_type', 'like', $term)
                            ->orWhere('auditable_id', 'like', $term)
                            ->orWhereHas('user', function ($u) use ($term) {
                                $u->where('name', 'like', $term)
                                    ->orWhere('email', 'like', $term);
                            });
                    });
                })
                ->when($this->actionFilter !== '', fn ($q) => $q->where('action', $this->actionFilter))
                ->when($this->modelFilter !== '', fn ($q) => $q->where('auditable_type', $this->modelFilter))
                ->when($this->from !== '', function ($q) use ($appTimezone) {
                    $start = Carbon::parse($this->from, 'Asia/Kuala_Lumpur')
                        ->startOfDay()
                        ->timezone($appTimezone);
                    $q->where('created_at', '>=', $start);
                })
                ->when($this->to !== '', function ($q) use ($appTimezone) {
                    $end = Carbon::parse($this->to, 'Asia/Kuala_Lumpur')
                        ->endOfDay()
                        ->timezone($appTimezone);
                    $q->where('created_at', '<=', $end);
                })
                ->orderByDesc('id')
                ->paginate(15);
        }

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $models = AuditLog::query()
            ->select('auditable_type')
            ->distinct()
            ->orderBy('auditable_type')
            ->pluck('auditable_type')
            ->mapWithKeys(fn (string $class) => [$class => class_basename($class)])
            ->sort();

        $inspectedLog = $this->expandedLogId
            ? AuditLog::query()->with('user:id,name,email,role')->find($this->expandedLogId)
            : null;

        return view('livewire.admin.audit-log-viewer', [
            'logs' => $logs,
            'actions' => $actions,
            'models' => $models,
            'dateRangeInvalid' => $dateRangeInvalid,
            'inspectedLog' => $inspectedLog,
        ]);
    }
}
