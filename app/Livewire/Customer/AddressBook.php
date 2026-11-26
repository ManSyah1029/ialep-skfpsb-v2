<?php

namespace App\Livewire\Customer;

use App\Models\CustomerAddress;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.storefront', ['title' => 'Address Book'])]
class AddressBook extends Component
{
    public bool $showModal = false;
    public ?int $editingId = null;

    public string $recipient_name = '';
    public string $phone = '';
    public string $address_line_1 = '';
    public string $address_line_2 = '';
    public string $city = '';
    public string $state = 'Sabah';
    public string $postal_code = '';
    public bool $is_default = false;

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'recipient_name', 'phone', 'address_line_1', 'address_line_2', 'city', 'postal_code']);
        $this->state = 'Sabah';
        $this->is_default = false;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $address = CustomerAddress::query()->where('user_id', Auth::id())->findOrFail($id);

        $this->editingId = $address->id;
        $this->recipient_name = $address->recipient_name;
        $this->phone = $address->phone;
        $this->address_line_1 = $address->address_line_1;
        $this->address_line_2 = $address->address_line_2 ?? '';
        $this->city = $address->city;
        $this->state = $address->state;
        $this->postal_code = $address->postal_code;
        $this->is_default = $address->is_default;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveAddress(): void
    {
        $validated = $this->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
            'is_default' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            if ($validated['is_default']) {
                CustomerAddress::query()->where('user_id', Auth::id())->update(['is_default' => false]);
            }

            $payload = [
                'user_id' => Auth::id(),
                'recipient_name' => $validated['recipient_name'],
                'phone' => $validated['phone'],
                'address_line_1' => $validated['address_line_1'],
                'address_line_2' => $validated['address_line_2'] ?: null,
                'city' => $validated['city'],
                'state' => $validated['state'],
                'postal_code' => $validated['postal_code'],
                'is_default' => $validated['is_default'],
            ];

            if ($this->editingId === null) {
                CustomerAddress::query()->create($payload);
            } else {
                CustomerAddress::query()->where('user_id', Auth::id())->findOrFail($this->editingId)->update($payload);
            }
        });

        $this->showModal = false;
        session()->flash('status', 'Delivery address saved.');
    }

    public function setDefault(int $id): void
    {
        DB::transaction(function () use ($id): void {
            CustomerAddress::query()->where('user_id', Auth::id())->update(['is_default' => false]);
            CustomerAddress::query()->where('user_id', Auth::id())->findOrFail($id)->update(['is_default' => true]);
        });
    }

    public function deleteAddress(int $id): void
    {
        CustomerAddress::query()->where('user_id', Auth::id())->where('id', $id)->delete();
        session()->flash('status', 'Address removed.');
    }

    public function render()
    {
        $addresses = CustomerAddress::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return view('livewire.customer.address-book', [
            'addresses' => $addresses,
        ]);
    }
}
