<div class="max-w-[1360px] mx-auto space-y-6">
    <!-- Header & Filters -->
    <div class="bg-canvas border border-hairline rounded-[14px] p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold text-ink">Users &amp; Role Assignment</h2>
                <p class="text-sm text-muted">Manage System Administrators, Farm Staff, and Commercial Customers.</p>
            </div>
            <button type="button" wire:click="openCreateModal"
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] sm:h-10 px-4 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium whitespace-nowrap shrink-0 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                </svg>
                Add User
            </button>
        </div>

        @if (session('status'))
            <div role="status" aria-live="polite"
                 class="px-4 py-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-sm font-medium text-emerald-900 dark:text-emerald-200 flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-700 dark:text-emerald-400 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="px-4 py-3 rounded-lg bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-sm font-medium text-error">
                {{ session('error') }}
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="search" wire:model.live.debounce.300ms="search"
                   placeholder="Search name, email, or phone..."
                   aria-label="Search users"
                   class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">

            <select wire:model.live="roleFilter" aria-label="Filter by role"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                <option value="">All Roles</option>
                <option value="admin">System Admin</option>
                <option value="staff">Farm Staff</option>
                <option value="customer">Customer</option>
            </select>

            <select wire:model.live="statusFilter" aria-label="Filter by status"
                    class="h-10 px-3.5 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:ring-1 focus:ring-ink focus:outline-none">
                <option value="">All Statuses</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>

        @if ($search !== '' || $roleFilter !== '' || $statusFilter !== '')
            <div class="flex justify-end">
                <button type="button" wire:click="clearFilters"
                        class="text-xs font-semibold text-primary dark:text-emerald-400 hover:underline underline-offset-4">
                    Clear filters
                </button>
            </div>
        @endif
    </div>

    <!-- Users Table -->
    <div wire:loading.class="opacity-60 pointer-events-none"
         wire:target="search,roleFilter,statusFilter,clearFilters,gotoPage,previousPage,nextPage"
         class="bg-canvas border border-hairline rounded-[14px] overflow-hidden transition-opacity duration-150">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-hairline bg-surface-soft text-xs font-semibold text-muted uppercase tracking-wider">
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Operating Unit</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline-soft text-sm">
                    @forelse ($users as $user)
                        <tr class="hover:bg-surface-soft/50">
                            <td class="px-5 py-3.5">
                                <p class="font-semibold text-ink">{{ $user->name }}</p>
                                <p class="text-xs text-muted">{{ $user->email }} @if($user->phone) &middot; {{ $user->phone }} @endif</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :tone="$user->role === 'admin' ? 'emerald' : 'neutral'" class="py-1">
                                    {{ ucfirst($user->role) }}
                                </x-status-badge>
                            </td>
                            <td class="px-5 py-3.5 text-body">
                                {{ $user->operatingUnit?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $user->is_active ? 'text-ink' : 'text-error' }}">
                                    <span class="w-2 h-2 rounded-full {{ $user->is_active ? 'bg-emerald-600 dark:bg-emerald-400' : 'bg-error' }}"></span>
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-2 whitespace-nowrap">
                                <button type="button" wire:click="openEditModal({{ $user->id }})"
                                        class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:border-ink text-xs font-medium text-ink transition-colors">
                                    Edit
                                </button>
                                @if ($user->id !== auth()->id())
                                    <button type="button"
                                            wire:click="toggleStatus({{ $user->id }})"
                                            wire:confirm="{{ $user->is_active ? 'Deactivate ' . $user->name . '?' : 'Activate ' . $user->name . '?' }}"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center px-3 py-1.5 rounded-lg border border-hairline hover:bg-surface-soft text-xs font-medium {{ $user->is_active ? 'text-error' : 'text-ink' }} transition-colors">
                                        {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-muted">
                                No users match your current search or filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-5 py-3.5 border-t border-hairline-soft">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Create / Edit Modal -->
    @if ($showModal)
        <div x-data
             x-trap.noscroll="true"
             @keydown.escape.window="$wire.set('showModal', false)"
             @click.self="$wire.set('showModal', false)"
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/45 backdrop-blur-[3px]"
             role="dialog"
             aria-modal="true"
             aria-labelledby="user-modal-title">
            <div class="w-full max-w-lg max-h-[90vh] bg-canvas border border-hairline rounded-[14px] shadow-xl flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-hairline flex items-center justify-between gap-3 flex-shrink-0">
                    <h3 id="user-modal-title" class="text-lg font-semibold text-ink">
                        {{ $editingUserId ? 'Edit User' : 'Create User' }}
                    </h3>
                    <button type="button" wire:click="$set('showModal', false)" class="min-h-[44px] min-w-[44px] -mr-2 inline-flex items-center justify-center rounded-lg text-muted hover:text-ink hover:bg-surface-soft" aria-label="Close modal">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="saveUser" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="user-name" class="block text-xs font-semibold text-ink mb-1">Full name</label>
                            <input id="user-name" type="text" wire:model="name"
                                   @error('name') aria-invalid="true" aria-describedby="user-name-error" @enderror
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('name') <p id="user-name-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="user-phone" class="block text-xs font-semibold text-ink mb-1">Phone</label>
                            <input id="user-phone" type="text" wire:model="phone"
                                   class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                            @error('phone') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="user-email" class="block text-xs font-semibold text-ink mb-1">Email address</label>
                        <input id="user-email" type="email" wire:model="email"
                               @error('email') aria-invalid="true" aria-describedby="user-email-error" @enderror
                               class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        @error('email') <p id="user-email-error" role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    @php
                        $isEditingSelf = $editingUserId !== null && $editingUserId === auth()->id();
                    @endphp
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="user-role" class="block text-xs font-semibold text-ink mb-1">Role</label>
                            <select id="user-role" wire:model="role"
                                    @disabled($isEditingSelf)
                                    class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none disabled:bg-surface-soft disabled:cursor-not-allowed">
                                <option value="admin">System Admin</option>
                                <option value="staff">Farm Staff</option>
                                <option value="customer">Customer</option>
                            </select>
                            @if ($isEditingSelf)
                                <p class="mt-1 text-xs text-muted">Self-demotion is blocked to preserve System Admin access.</p>
                            @endif
                            @error('role') <p role="alert" class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="user-unit" class="block text-xs font-semibold text-ink mb-1">Operating Unit</label>
                            <select id="user-unit" wire:model="operating_unit_id"
                                    class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                                <option value="">None / Unassigned</option>
                                @foreach ($operatingUnits as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }}</option>
                                @endforeach
                            </select>
                            @error('operating_unit_id') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="user-password" class="block text-xs font-semibold text-ink mb-1">
                            Password @if($editingUserId) <span class="font-normal text-muted">(leave blank to keep current)</span> @endif
                        </label>
                        <input id="user-password" type="password" wire:model="password"
                               class="w-full h-10 px-3 rounded-lg border border-hairline bg-canvas text-sm text-ink focus:border-ink focus:outline-none">
                        @error('password') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <label class="inline-flex items-center gap-2 text-sm text-ink {{ $isEditingSelf ? 'cursor-not-allowed opacity-75' : 'cursor-pointer' }}">
                        <input type="checkbox" wire:model="is_active" @disabled($isEditingSelf) class="rounded border-hairline text-primary">
                        <span>Account is active</span>
                    </label>
                    @error('is_active') <p role="alert" class="text-xs text-error">{{ $message }}</p> @enderror

                    </div>
                    <div class="px-6 py-4 border-t border-hairline bg-surface-soft flex items-center justify-end gap-2 flex-shrink-0">
                        <button type="button" wire:click="$set('showModal', false)"
                                class="min-h-[44px] sm:h-10 px-4 rounded-lg border border-hairline bg-canvas text-sm font-medium text-ink hover:bg-surface-soft">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="saveUser"
                                class="min-h-[44px] sm:h-10 px-5 rounded-lg bg-primary hover:bg-primary-active text-on-primary text-sm font-medium disabled:opacity-60">
                            <span wire:loading.remove wire:target="saveUser">{{ $editingUserId ? 'Update User' : 'Create User' }}</span>
                            <span wire:loading wire:target="saveUser">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
