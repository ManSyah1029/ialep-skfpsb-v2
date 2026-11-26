<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\GeneralSetting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'General Settings', 'header' => 'General Settings'])]
class GeneralSettings extends Component
{
    public string $company_name = '';
    public string $company_address = '';
    public string $company_phone = '';
    public int $default_low_stock_threshold = 50;
    public int $stock_reservation_minutes = 5;

    public function mount(): void
    {
        $this->company_name = (string) GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.');
        $this->company_address = (string) GeneralSetting::getValue('company_address', 'Kota Kinabalu, Sabah, Malaysia');
        $this->company_phone = (string) GeneralSetting::getValue('company_phone', '+60 88-000 000');
        $this->default_low_stock_threshold = (int) GeneralSetting::getValue('default_low_stock_threshold', 50);
        $this->stock_reservation_minutes = (int) GeneralSetting::getValue('stock_reservation_minutes', 5);
    }

    public function saveSettings(): void
    {
        $validated = $this->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_address' => ['required', 'string', 'max:500'],
            'company_phone' => ['required', 'string', 'max:50'],
            'default_low_stock_threshold' => ['required', 'integer', 'min:1', 'max:100000'],
            'stock_reservation_minutes' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $entries = [
            'company_name' => [$validated['company_name'], 'company', 'Registered company name'],
            'company_address' => [$validated['company_address'], 'company', 'Official company address'],
            'company_phone' => [$validated['company_phone'], 'company', 'Primary contact phone'],
            'default_low_stock_threshold' => [$validated['default_low_stock_threshold'], 'inventory', 'Default minimum stock threshold for low-stock alerts'],
            'stock_reservation_minutes' => [$validated['stock_reservation_minutes'], 'payment', 'Checkout stock reservation hold window in minutes'],
        ];

        $lastSetting = null;
        foreach ($entries as $key => [$value, $group, $description]) {
            $lastSetting = GeneralSetting::setValue($key, $value, $group, $description);
        }

        if ($lastSetting) {
            AuditLog::record('settings.updated', $lastSetting, null, $validated);
        }

        session()->flash('status', 'General settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.general-settings');
    }
}
