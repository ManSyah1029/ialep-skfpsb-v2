<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;
    public int $quantity = 1;

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->with(['category', 'operatingUnit'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function addToCart(): void
    {
        $this->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($this->product->available_stock < $this->quantity) {
            $this->addError('quantity', "Only {$this->product->available_stock} {$this->product->unit_of_measure} available.");
            return;
        }

        $existing = CartItem::forCurrentActor()
            ->where('product_id', $this->product->id)
            ->first();

        $newQty = ($existing?->quantity ?? 0) + $this->quantity;
        if ($newQty > $this->product->available_stock) {
            $this->addError('quantity', "Cart total exceeds available stock ({$this->product->available_stock}).");
            return;
        }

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
        session()->flash('status', "Added {$this->quantity} x {$this->product->name} to your cart.");
    }

    public function render()
    {
        return view('livewire.storefront.product-detail')
            ->layout('layouts.storefront', ['title' => $this->product->name]);
    }
}
