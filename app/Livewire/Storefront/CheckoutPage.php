<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\GeneralSetting;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.storefront', ['title' => 'Checkout'])]
class CheckoutPage extends Component
{
    public ?int $selectedAddressId = null;
    public string $payment_method = 'stripe';
    public string $notes = '';
    public ?string $checkoutError = null;

    public bool $showInlineAddressForm = false;
    public string $recipient_name = '';
    public string $phone = '';
    public string $address_line_1 = '';
    public string $address_line_2 = '';
    public string $city = '';
    public string $state = 'Sabah';
    public string $postal_code = '';

    public function mount(): void
    {
        $user = Auth::user();
        $default = CustomerAddress::query()
            ->where('user_id', $user?->id)
            ->orderByDesc('is_default')
            ->first();

        $this->selectedAddressId = $default?->id;
        $this->recipient_name = $user?->name ?? '';
        $this->phone = $user?->phone ?? '';
        $this->city = '';
        $this->showInlineAddressForm = $default === null;
    }

    /**
     * @return array<string, mixed>
     */
    private function addressValidationRules(): array
    {
        return CustomerAddress::validationRules();
    }

    /**
     * @return array<string, string>
     */
    private function addressValidationMessages(): array
    {
        return CustomerAddress::validationMessages();
    }

    public function saveInlineAddress(): CustomerAddress
    {
        try {
            $validated = $this->validate(
                $this->addressValidationRules(),
                $this->addressValidationMessages()
            );
        } catch (ValidationException $e) {
            $firstField = (string) (array_key_first($e->errors()) ?? 'recipient_name');
            $this->dispatch('checkout-validation-failed', field: $firstField);
            throw $e;
        }

        $hasAny = CustomerAddress::query()->where('user_id', Auth::id())->exists();
        $address = CustomerAddress::query()->create(array_merge($validated, [
            'user_id' => Auth::id(),
            'is_default' => ! $hasAny,
        ]));

        $this->selectedAddressId = $address->id;
        $this->showInlineAddressForm = false;
        $this->reset(['address_line_1', 'address_line_2', 'postal_code', 'city']);

        return $address;
    }

    public function placeOrder(OrderService $orders): void
    {
        $this->checkoutError = null;

        if ($this->showInlineAddressForm) {
            $this->saveInlineAddress();
        }

        try {
            $this->validate([
                'selectedAddressId' => ['required', 'integer', Rule::exists('customer_addresses', 'id')->where('user_id', Auth::id())],
                'payment_method' => ['required', Rule::in(['stripe', 'cod'])],
                'notes' => ['nullable', 'string', 'max:1000'],
            ]);
        } catch (ValidationException $e) {
            $firstField = (string) (array_key_first($e->errors()) ?? 'selectedAddressId');
            $this->dispatch('checkout-validation-failed', field: $firstField);
            throw $e;
        }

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
            $this->redirect($result['checkout_url']);
        } catch (InvalidArgumentException $e) {
            $this->checkoutError = $e->getMessage();
            session()->flash('error', $e->getMessage());
            $this->dispatch('checkout-validation-failed', field: 'checkout-error-banner');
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
        $reserveMinutes = max(1, (int) GeneralSetting::getValue('stock_reservation_minutes', 5));

        return view('livewire.storefront.checkout-page', [
            'items' => $items,
            'addresses' => $addresses,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'coupon' => $coupon,
            'totalWeight' => CartItem::weightSummary($items),
            'deliveryNote' => GeneralSetting::deliveryNote(),
            'reserveMinutes' => $reserveMinutes,
        ]);
    }
}
