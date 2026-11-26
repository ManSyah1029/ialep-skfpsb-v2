<?php

namespace App\Livewire\Profile;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class ManageProfile extends Component
{
    public string $name = '';
    public string $email = '';
    public string $phone = '';

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->phone = $user->phone ?? '';
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $old = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
        ]);

        AuditLog::record('user.profile_updated', $user, $old, [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ]);

        session()->flash('profile_status', 'Profile details updated.');
    }

    public function updatePassword(): void
    {
        $user = Auth::user();

        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($this->password),
        ]);

        AuditLog::record('user.password_updated', $user);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        session()->flash('password_status', 'Password updated successfully.');
    }

    public function render()
    {
        $layout = Auth::user()->isCustomer() ? 'layouts.storefront' : 'layouts.app';

        return view('livewire.profile.manage-profile')
            ->layout($layout, [
                'title' => 'My Profile',
                'header' => 'Profile Management',
            ]);
    }
}
