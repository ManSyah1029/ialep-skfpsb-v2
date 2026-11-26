<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\Coupon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Coupon Management', 'header' => 'Promotional Coupons'])]
class CouponManagement extends Component
{
    use WithPagination;

    public bool $showModal = false;
    public ?int $editingId = null;

    public string $code = '';
    public string $discount_type = 'percentage';
    public string $discount_value = '';
    public string $min_order_amount = '0';
    public string $max_uses = '';
    public string $expires_at = '';
    public bool $is_active = true;

    public function openCreateModal(): void
    {
        $this->reset(['editingId', 'code', 'discount_value', 'max_uses', 'expires_at']);
        $this->discount_type = 'percentage';
        $this->min_order_amount = '0';
        $this->is_active = true;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function openEditModal(int $id): void
    {
        $c = Coupon::query()->findOrFail($id);
        $this->editingId = $c->id;
        $this->code = $c->code;
        $this->discount_type = $c->discount_type;
        $this->discount_value = (string) $c->discount_value;
        $this->min_order_amount = (string) $c->min_order_amount;
        $this->max_uses = $c->max_uses !== null ? (string) $c->max_uses : '';
        $this->expires_at = $c->expires_at?->format('Y-m-d\TH:i') ?? '';
        $this->is_active = $c->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function saveCoupon(): void
    {
        $validated = $this->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('coupons', 'code')->ignore($this->editingId)],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['required', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'code' => strtoupper(trim($validated['code'])),
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'min_order_amount' => $validated['min_order_amount'],
            'max_uses' => $validated['max_uses'] !== '' ? (int) $validated['max_uses'] : null,
            'expires_at' => $validated['expires_at'] ?: null,
            'is_active' => $validated['is_active'],
        ];

        if ($this->editingId === null) {
            $coupon = Coupon::query()->create($payload);
            AuditLog::record('coupon.created', $coupon, null, $payload);
            session()->flash('status', "Coupon {$coupon->code} created.");
        } else {
            $coupon = Coupon::query()->findOrFail($this->editingId);
            $coupon->update($payload);
            AuditLog::record('coupon.updated', $coupon, null, $payload);
            session()->flash('status', "Coupon {$coupon->code} updated.");
        }

        $this->showModal = false;
    }

    public function toggleStatus(int $id): void
    {
        $coupon = Coupon::query()->findOrFail($id);
        $coupon->update(['is_active' => ! $coupon->is_active]);
    }

    public function render()
    {
        return view('livewire.admin.coupon-management', [
            'coupons' => Coupon::query()->orderByDesc('id')->paginate(10),
        ]);
    }
}
