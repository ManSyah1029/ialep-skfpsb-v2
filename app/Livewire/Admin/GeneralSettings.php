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
    public string $company_email = '';
    public string $delivery_note = '';
    public string $delivery_coverage = '';
    public string $operating_hours = '';
    public string $delivery_lead_time = '';
    public string $return_policy_summary = '';
    public int $default_low_stock_threshold = 50;
    public int $stock_reservation_minutes = 5;

    public function mount(): void
    {
        $this->company_name = (string) GeneralSetting::getValue('company_name', 'Sawit Kinabalu Farm Products Sdn. Bhd.');
        $this->company_address = (string) GeneralSetting::getValue('company_address', 'Kota Kinabalu, Sabah, Malaysia');
        $this->company_phone = GeneralSetting::supportPhone();
        $this->company_email = GeneralSetting::supportEmail();
        $this->delivery_note = (string) GeneralSetting::getValue('delivery_note', '');
        $this->delivery_coverage = GeneralSetting::deliveryCoverage();
        $this->operating_hours = GeneralSetting::operatingHours();
        $this->delivery_lead_time = GeneralSetting::deliveryLeadTime();
        $this->return_policy_summary = GeneralSetting::returnPolicySummary();
        $this->default_low_stock_threshold = (int) GeneralSetting::getValue('default_low_stock_threshold', 50);
        $this->stock_reservation_minutes = (int) GeneralSetting::getValue('stock_reservation_minutes', 5);
    }

    public function saveSettings(): void
    {
        $validated = $this->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_address' => ['required', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'delivery_note' => ['nullable', 'string', 'max:200'],
            'delivery_coverage' => ['nullable', 'string', 'max:300'],
            'operating_hours' => ['nullable', 'string', 'max:150'],
            'delivery_lead_time' => ['nullable', 'string', 'max:300'],
            'return_policy_summary' => ['nullable', 'string', 'max:300'],
            'default_low_stock_threshold' => ['required', 'integer', 'min:1', 'max:100000'],
            'stock_reservation_minutes' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $entries = [
            'company_name' => [$validated['company_name'], 'company', 'Registered company name'],
            'company_address' => [$validated['company_address'], 'company', 'Official company address'],
            'company_phone' => [trim($validated['company_phone']), 'company', 'Primary contact phone'],
            'company_email' => [trim($validated['company_email']), 'company', 'Customer support email'],
            'delivery_note' => [trim($validated['delivery_note']), 'storefront', 'Delivery terms shown on product, cart, and checkout pages'],
            'delivery_coverage' => [trim($validated['delivery_coverage']), 'storefront', 'Sabah delivery coverage areas shown in footer'],
            'operating_hours' => [trim($validated['operating_hours']), 'storefront', 'Customer support operating hours'],
            'delivery_lead_time' => [trim($validated['delivery_lead_time']), 'storefront', 'Estimated dispatch and delivery lead time'],
            'return_policy_summary' => [trim($validated['return_policy_summary']), 'storefront', 'Damaged/short-delivery return and refund summary'],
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
