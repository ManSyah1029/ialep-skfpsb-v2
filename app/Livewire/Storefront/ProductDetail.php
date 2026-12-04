<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\GeneralSetting;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;
    public int $quantity = 1;
    public ?string $stockNotice = null;

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->with(['category', 'operatingUnit'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function updatedQuantity($value): void
    {
        $inCart = (int) (CartItem::forCurrentActor()->where('product_id', $this->product->id)->value('quantity') ?? 0);
        $remaining = max(0, (int) floor($this->product->available_stock) - $inCart);
        $requested = (int) $value;

        if ($remaining > 0 && $requested > $remaining) {
            $this->quantity = $remaining;
            $this->stockNotice = $this->product->stockClampedMessage($remaining);
        } else {
            $this->stockNotice = null;
        }
    }

    public function addToCart(): void
    {
        $this->stockNotice = null;

        $this->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ], [
            'quantity.required' => 'Enter a quantity of 1 or more.',
            'quantity.integer' => 'Enter a whole number.',
            'quantity.min' => 'Enter a quantity of 1 or more.',
        ]);

        $existing = CartItem::forCurrentActor()
            ->where('product_id', $this->product->id)
            ->first();

        $inCart = (int) ($existing?->quantity ?? 0);
        $available = (int) floor($this->product->available_stock);
        $remaining = max(0, $available - $inCart);

        if ($remaining === 0) {
            $this->addError('quantity', $this->product->stockLimitMessage($inCart));
            return;
        }

        if ($this->quantity > $remaining) {
            $this->quantity = $remaining;
            $this->stockNotice = $this->product->stockClampedMessage($remaining);
            return;
        }

        $newQty = $inCart + $this->quantity;

        if ($existing) {
            $existing->update(['quantity' => $newQty]);
        } else {
            CartItem::query()->create([
                'user_id' => Auth::id(),
                'session_id' => Auth::check() ? null : session()->getId(),
                'product_id' => $this->product->id,
                'quantity' => $this->quantity,
            ]);
        }

        $this->dispatch('cart-updated');
        $this->dispatch('catalog-toast', type: 'success', message: "Added {$this->quantity} x {$this->product->name} to your cart.");
        $this->quantity = 1;
    }

    public function render()
    {
        $inCart = (int) (CartItem::forCurrentActor()
            ->where('product_id', $this->product->id)
            ->value('quantity') ?? 0);
        $remainingAddable = max(0, (int) floor($this->product->available_stock) - $inCart);

        return view('livewire.storefront.product-detail', [
            'deliveryNote' => GeneralSetting::deliveryNote(),
            'inCart' => $inCart,
            'remainingAddable' => $remainingAddable,
        ])
            ->layout('layouts.storefront', ['title' => $this->product->name]);
    }
}
