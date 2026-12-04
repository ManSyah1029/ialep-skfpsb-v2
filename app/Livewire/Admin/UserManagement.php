<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\OperatingUnit;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'User Management', 'header' => 'User & RBAC Management'])]
class UserManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public string $roleFilter = '';
    public string $statusFilter = '';

    public bool $showModal = false;
    public ?int $editingUserId = null;

    public string $name = '';
    public string $email = '';
    public string $phone = '';
    public string $role = User::ROLE_STAFF;
    public ?int $operating_unit_id = null;
    public bool $is_active = true;
    public string $password = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'roleFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
        $this->role = $user->role;
        $this->operating_unit_id = $user->operating_unit_id;
        $this->is_active = $user->is_active;
        $this->password = '';
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveUser(): void
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->editingUserId),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_STAFF, User::ROLE_CUSTOMER])],
            'operating_unit_id' => ['nullable', 'exists:operating_units,id'],
            'is_active' => ['boolean'],
        ];

        if ($this->editingUserId === null) {
            $rules['password'] = ['required', 'string', Password::defaults()];
        } else {
            $rules['password'] = ['nullable', 'string', Password::defaults()];
        }

        $validated = $this->validate($rules);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'role' => $validated['role'],
            'operating_unit_id' => $validated['operating_unit_id'] ?: null,
            'is_active' => $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        if ($this->editingUserId === null) {
            $user = User::query()->create($payload);
            AuditLog::record('user.created', $user, null, [
                'role' => $user->role,
                'operating_unit_id' => $user->operating_unit_id,
                'is_active' => $user->is_active,
            ]);
            session()->flash('status', "User {$user->name} created.");
        } else {
            $user = User::query()->findOrFail($this->editingUserId);
            if ($user->id === Auth::id()) {
                if ($payload['role'] !== User::ROLE_ADMIN) {
                    $this->addError('role', 'You cannot change your own System Administrator role.');
                    return;
                }
                if (! $payload['is_active']) {
                    $this->addError('is_active', 'You cannot deactivate your own account.');
                    return;
                }
            }
            $old = $user->only(['name', 'email', 'role', 'operating_unit_id', 'is_active']);
            $user->update($payload);
            AuditLog::record('user.updated', $user, $old, $user->only(['name', 'email', 'role', 'operating_unit_id', 'is_active']));
            session()->flash('status', "User {$user->name} updated.");
        }

        $this->showModal = false;
        $this->resetForm();
    }

    public function toggleStatus(int $userId): void
    {
        $user = User::query()->findOrFail($userId);

        if ($user->id === Auth::id()) {
            session()->flash('error', 'You cannot deactivate your own account.');
            return;
        }

        $oldStatus = $user->is_active;
        $user->update(['is_active' => ! $oldStatus]);

        AuditLog::record('user.status_toggled', $user, ['is_active' => $oldStatus], ['is_active' => $user->is_active]);

        session()->flash('status', "{$user->name} is now " . ($user->is_active ? 'active' : 'inactive') . '.');
    }

    private function resetForm(): void
    {
        $this->editingUserId = null;
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->role = User::ROLE_STAFF;
        $this->operating_unit_id = null;
        $this->is_active = true;
        $this->password = '';
        $this->resetValidation();
    }

    public function render()
    {
        $users = User::query()
            ->with('operatingUnit')
            ->when($this->search !== '', function ($query) {
                $term = '%' . $this->search . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when($this->roleFilter !== '', fn ($q) => $q->where('role', $this->roleFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === '1'))
            ->orderByDesc('id')
            ->paginate(10);

        $operatingUnits = OperatingUnit::query()->where('is_active', true)->orderBy('name')->get();

        return view('livewire.admin.user-management', [
            'users' => $users,
            'operatingUnits' => $operatingUnits,
        ]);
    }
}
