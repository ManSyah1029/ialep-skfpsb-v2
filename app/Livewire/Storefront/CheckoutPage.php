<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\GeneralSetting;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.storefront', ['title' => 'Checkout'])]
class CheckoutPage extends Component
{
    public ?int $selectedAddressId = null;
    public string $payment_method = 'stripe';
    public string $notes = '';

    public bool $showInlineAddressForm = false;
    public string $recipient_name = '';
    public string $phone = '';
    public string $address_line_1 = '';
    public string $address_line_2 = '';
    public string $city = 'Tawau';
    public string $state = 'Sabah';
    public string $postal_code = '';

    public function mount(): void
    {
        $default = CustomerAddress::query()
            ->where('user_id', Auth::id())
            ->orderByDesc('is_default')
            ->first();

        $this->selectedAddressId = $default?->id;
        $this->recipient_name = Auth::user()?->name ?? '';
        $this->showInlineAddressForm = $default === null;
    }

    public function saveInlineAddress(): CustomerAddress
    {
        $validated = $this->validate([
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:20'],
        ]);

        $hasAny = CustomerAddress::query()->where('user_id', Auth::id())->exists();
        $address = CustomerAddress::query()->create(array_merge($validated, [
            'user_id' => Auth::id(),
            'is_default' => ! $hasAny,
        ]));

        $this->selectedAddressId = $address->id;
        $this->showInlineAddressForm = false;
        $this->reset(['address_line_1', 'address_line_2', 'postal_code']);

        return $address;
    }

    public function placeOrder(OrderService $orders): void
    {
        if (! $this->selectedAddressId && $this->showInlineAddressForm) {
            $this->saveInlineAddress();
        }

        $this->validate([
            'selectedAddressId' => ['required', 'integer', Rule::exists('customer_addresses', 'id')->where('user_id', Auth::id())],
            'payment_method' => ['required', Rule::in(['stripe', 'cod'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $address = CustomerAddress::query()->where('user_id', Auth::id())->findOrFail($this->selectedAddressId);
        $couponId = session('applied_coupon_id');
        $coupon = $couponId ? Coupon::query()->find($couponId) : null;

        try {
            if ($this->payment_method === 'cod') {
                $order = $orders->placeCodOrder(Auth::user(), $address, $coupon, $this->notes);
                session()->forget('applied_coupon_id');
                $this->dispatch('cart-updated');
                $this->redirectRoute('checkout.success', ['order' => $order->order_no]);
                return;
            }

            $result = $orders->placeStripeOrder(Auth::user(), $address, $coupon, $this->notes);
            session()->forget('applied_coupon_id');
            $this->dispatch('cart-updated');
            $this->redirect($result['checkout_url']);
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $items = CartItem::query()->where('user_id', Auth::id())->with('product')->get();
        $addresses = CustomerAddress::query()->where('user_id', Auth::id())->orderByDesc('is_default')->get();

        $subtotal = round($items->sum(fn ($i) => (float) $i->product->price * $i->quantity), 2);
        $coupon = session('applied_coupon_id') ? Coupon::query()->find(session('applied_coupon_id')) : null;
        $discount = ($coupon && $coupon->validateForSubtotal($subtotal) === null)
            ? $coupon->calculateDiscount($subtotal)
            : 0.0;
        $total = max(0.0, round($subtotal - $discount, 2));
        $reserveMinutes = (int) GeneralSetting::getValue('stock_reservation_minutes', 5);

        return view('livewire.storefront.checkout-page', [
            'items' => $items,
            'addresses' => $addresses,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'coupon' => $coupon,
            'reserveMinutes' => $reserveMinutes,
        ]);
    }
}
