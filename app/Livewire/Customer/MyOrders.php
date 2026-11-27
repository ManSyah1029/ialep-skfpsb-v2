<?php

namespace App\Livewire\Customer;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.storefront', ['title' => 'My Orders'])]
class MyOrders extends Component
{
    use WithPagination;

    public ?int $selectedOrderId = null;

    public function viewOrder(int $orderId): void
    {
        $this->selectedOrderId = $this->selectedOrderId === $orderId ? null : $orderId;
    }

    public function render()
    {
        $orders = Order::query()
            ->with(['items.product', 'payment'])
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.customer.my-orders', [
            'orders' => $orders,
        ]);
    }
}
