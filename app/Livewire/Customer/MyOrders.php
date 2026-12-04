<?php

namespace App\Livewire\Customer;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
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

    public function payNow(int $orderId, OrderService $orders): void
    {
        $order = Order::query()
            ->with('payment')
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);

        try {
            $url = $orders->getPayableCheckoutUrl($order, Auth::user());
            $this->redirect($url);
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function cancelOrder(int $orderId, OrderService $orders): void
    {
        $order = Order::query()
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);

        try {
            $orders->cancelUnpaidOrder($order, Auth::user());
            session()->flash('status', "Order {$order->order_no} cancelled and reserved stock released.");
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function reorderToCart(int $orderId, OrderService $orders): void
    {
        $order = Order::query()
            ->with(['items.product'])
            ->where('user_id', Auth::id())
            ->findOrFail($orderId);

        $result = $orders->restoreOrderItemsToCart($order, Auth::user());
        $this->dispatch('cart-updated');

        if ($result['added'] === 0) {
            session()->flash('error', "None of the items from {$order->order_no} are currently available in stock.");
            return;
        }

        $note = $result['adjusted'] > 0 || $result['skipped'] > 0
            ? ' Some items were adjusted for current stock.'
            : '';

        session()->flash('status', "Items from {$order->order_no} added to your cart.{$note}");
    }

    public function render()
    {
        $orders = Order::query()
            ->with(['items.product', 'payment', 'coupon'])
            ->where('user_id', Auth::id())
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.customer.my-orders', [
            'orders' => $orders,
        ]);
    }
}
