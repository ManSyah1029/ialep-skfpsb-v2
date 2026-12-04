<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\GeneralSetting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.storefront', ['title' => 'Shopping Cart'])]
class ShoppingCart extends Component
{
    public string $couponCode = '';
    public ?int $appliedCouponId = null;
    public ?string $couponError = null;
    public ?string $couponSuccess = null;

    /**
     * @var array<int, string>
     */
    public array $stockNotices = [];

    public function mount(): void
    {
        $this->appliedCouponId = session('applied_coupon_id');
        if ($this->appliedCouponId) {
            $coupon = Coupon::query()->find($this->appliedCouponId);
            if ($coupon) {
                $this->couponCode = $coupon->code;
            }
        }
    }

    public function increment(int $cartItemId): void
    {
        $item = CartItem::forCurrentActor()->with('product')->findOrFail($cartItemId);
        $maxStock = max(0, (int) floor($item->product->available_stock));

        if ($maxStock < 1) {
            $this->stockNotices[$cartItemId] = "{$item->product->name} is currently out of stock.";
            return;
        }

        if ($item->quantity + 1 > $maxStock) {
            if ($item->quantity > $maxStock) {
                $item->update(['quantity' => $maxStock]);
                $this->dispatch('cart-updated');
            }
            $this->stockNotices[$cartItemId] = $item->product->stockClampedMessage($maxStock);
            $this->dispatch('sync-cart-qty', id: $cartItemId, qty: $maxStock);
            return;
        }

        unset($this->stockNotices[$cartItemId]);
        $item->increment('quantity');
        $this->dispatch('cart-updated');
    }

    public function decrement(int $cartItemId): void
    {
        $item = CartItem::forCurrentActor()->findOrFail($cartItemId);
        unset($this->stockNotices[$cartItemId]);

        if ($item->quantity <= 1) {
            $item->delete();
        } else {
            $item->decrement('quantity');
        }

        $this->dispatch('cart-updated');
    }

    public function removeItem(int $cartItemId): void
    {
        unset($this->stockNotices[$cartItemId]);
        CartItem::forCurrentActor()->where('id', $cartItemId)->delete();
        $this->dispatch('cart-updated');
    }

    public function updateQuantity(int $cartItemId, int $qty): void
    {
        $item = CartItem::forCurrentActor()->with('product')->findOrFail($cartItemId);
        unset($this->stockNotices[$cartItemId]);
        $maxStock = max(0, (int) floor($item->product->available_stock));

        if ($qty < 1) {
            $msg = "Minimum quantity is 1. Use Remove to delete {$item->product->name} from your cart.";
            $this->stockNotices[$cartItemId] = $msg;
            session()->flash('error', $msg);
            $this->dispatch('sync-cart-qty', id: $cartItemId, qty: $item->quantity);
            return;
        }

        if ($maxStock < 1) {
            $this->stockNotices[$cartItemId] = "{$item->product->name} is currently out of stock.";
            $this->dispatch('sync-cart-qty', id: $cartItemId, qty: $item->quantity);
            return;
        }

        if ($qty > $maxStock) {
            $item->update(['quantity' => $maxStock]);
            $this->stockNotices[$cartItemId] = $item->product->stockClampedMessage($maxStock);
            $this->dispatch('cart-updated');
            $this->dispatch('sync-cart-qty', id: $cartItemId, qty: $maxStock);
            return;
        }

        $item->update(['quantity' => $qty]);
        $this->dispatch('cart-updated');
    }

    public function applyCoupon(): void
    {
        $this->couponError = null;
        $this->couponSuccess = null;

        $code = strtoupper(trim($this->couponCode));
        if ($code === '') {
            $this->couponError = 'Please enter a coupon code.';
            return;
        }

        $coupon = Coupon::query()->where('code', $code)->first();
        if (! $coupon) {
            $this->appliedCouponId = null;
            session()->forget('applied_coupon_id');
            $this->couponError = 'Coupon code not found.';
            return;
        }

        $subtotal = $this->calculateSubtotal();
        $error = $coupon->validateForSubtotal($subtotal);
        if ($error !== null) {
            $this->appliedCouponId = null;
            session()->forget('applied_coupon_id');
            $this->couponError = $error;
            return;
        }

        $this->appliedCouponId = $coupon->id;
        session(['applied_coupon_id' => $coupon->id]);
        $this->couponSuccess = "Coupon {$coupon->code} applied.";
    }

    public function removeCoupon(): void
    {
        $this->appliedCouponId = null;
        $this->couponCode = '';
        $this->couponError = null;
        $this->couponSuccess = null;
        session()->forget('applied_coupon_id');
    }

    private function calculateSubtotal(): float
    {
        $items = CartItem::forCurrentActor()->with('product')->get();
        return round($items->sum(fn ($i) => (float) $i->product->price * $i->quantity), 2);
    }

    public function render()
    {
        $items = CartItem::forCurrentActor()->with('product.category')->get();
        $subtotal = round($items->sum(fn ($i) => (float) $i->product->price * $i->quantity), 2);

        $discount = 0.0;
        $appliedCoupon = $this->appliedCouponId ? Coupon::query()->find($this->appliedCouponId) : null;
        if ($appliedCoupon) {
            $validationError = $appliedCoupon->validateForSubtotal($subtotal);
            if ($validationError === null) {
                $discount = $appliedCoupon->calculateDiscount($subtotal);
            } else {
                $this->couponError = "Coupon {$appliedCoupon->code} was removed: {$validationError}";
                $this->couponSuccess = null;
                $appliedCoupon = null;
                $this->appliedCouponId = null;
                session()->forget('applied_coupon_id');
            }
        }

        $total = max(0.0, round($subtotal - $discount, 2));

        return view('livewire.storefront.shopping-cart', [
            'items' => $items,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'appliedCoupon' => $appliedCoupon,
            'totalWeight' => CartItem::weightSummary($items),
            'deliveryNote' => GeneralSetting::deliveryNote(),
            'reserveMinutes' => max(1, (int) GeneralSetting::getValue('stock_reservation_minutes', 5)),
        ]);
    }
}
