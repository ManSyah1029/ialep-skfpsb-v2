<?php

namespace App\Livewire\Orders;

use App\Models\AuditLog;
use App\Models\GeneralSetting;
use App\Models\Order;
use App\Services\OrderService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Monitor Unpaid Payments', 'header' => 'Monitor Unpaid Payments'])]
class UnpaidPayments extends Component
{
    use WithPagination;

    public ?int $confirmActionOrderId = null;
    public string $confirmActionType = '';

    public function promptAction(int $orderId, string $type): void
    {
        if (! in_array($type, ['cod_paid', 'release_hold'], true)) {
            return;
        }

        $this->confirmActionOrderId = $orderId;
        $this->confirmActionType = $type;
    }

    public function cancelActionPrompt(): void
    {
        $this->reset(['confirmActionOrderId', 'confirmActionType']);
    }

    public function confirmAction(OrderService $orders): void
    {
        $orderId = $this->confirmActionOrderId;
        $type = $this->confirmActionType;
        $this->cancelActionPrompt();

        if ($orderId === null || $type === '') {
            return;
        }

        if ($type === 'cod_paid') {
            $this->markCodPaid($orderId);
        } elseif ($type === 'release_hold') {
            $this->releaseHold($orderId, $orders);
        }
    }

    public function markCodPaid(int $orderId): void
    {
        $order = Order::query()->with('payment')->findOrFail($orderId);

        if ($order->payment_method !== 'cod' || $order->payment_status !== 'unpaid' || in_array($order->order_status, ['cancelled', 'expired'], true)) {
            session()->flash('error', "Order {$order->order_no} is not eligible for COD payment collection.");
            return;
        }

        $order->update([
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        $order->payment?->update(['status' => 'succeeded']);

        AuditLog::record('order.cod_paid', $order, ['payment_status' => 'unpaid'], ['payment_status' => 'paid']);
        session()->flash('status', "COD payment recorded for {$order->order_no}.");
    }

    public function releaseHold(int $orderId, OrderService $orders): void
    {
        $order = Order::query()->findOrFail($orderId);

        if ($order->payment_method !== 'stripe' || $order->payment_status !== 'unpaid') {
            session()->flash('error', "Order {$order->order_no} is not an unpaid Stripe hold.");
            return;
        }

        if (! $order->reservation_expires_at || $order->reservation_expires_at->isFuture()) {
            session()->flash('error', "Reservation hold for {$order->order_no} has not expired yet.");
            return;
        }

        $orders->expireStripeOrder($order, 'Manual expiry release from Unpaid Payments monitor');
        session()->flash('status', "Released expired stock hold for {$order->order_no}.");
    }

    public function runExpiryCleanup(OrderService $orders): void
    {
        $count = $orders->releaseExpiredReservations();
        session()->flash('status', "Released {$count} expired Stripe reservation(s).");
    }

    public function render()
    {
        $unpaidOrders = Order::query()
            ->with(['user', 'items', 'payment'])
            ->where('payment_status', 'unpaid')
            ->orderBy('reservation_expires_at')
            ->orderByDesc('id')
            ->paginate(12);

        $confirmActionOrder = $this->confirmActionOrderId
            ? Order::query()->with('user')->find($this->confirmActionOrderId)
            : null;

        return view('livewire.orders.unpaid-payments', [
            'unpaidOrders' => $unpaidOrders,
            'confirmActionOrder' => $confirmActionOrder,
            'reserveMinutes' => max(1, (int) GeneralSetting::getValue('stock_reservation_minutes', 5)),
        ]);
    }
}
