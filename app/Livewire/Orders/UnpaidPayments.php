<?php

namespace App\Livewire\Orders;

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

        return view('livewire.orders.unpaid-payments', [
            'unpaidOrders' => $unpaidOrders,
            'reserveMinutes' => max(1, (int) GeneralSetting::getValue('stock_reservation_minutes', 5)),
        ]);
    }
}
