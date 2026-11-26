<?php

namespace App\Livewire\Storefront;

use App\Models\CartItem;
use Livewire\Attributes\On;
use Livewire\Component;

class CartBadge extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->refreshCount();
    }

    #[On('cart-updated')]
    public function refreshCount(): void
    {
        $this->count = CartItem::totalCountForCurrentActor();
    }

    public function render()
    {
        return view('livewire.storefront.cart-badge');
    }
}
