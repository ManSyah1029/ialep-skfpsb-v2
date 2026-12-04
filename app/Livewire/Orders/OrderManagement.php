<?php

namespace App\Livewire\Orders;

use App\Models\AuditLog;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Orders & Fulfillment', 'header' => 'Orders & Fulfillment'])]
class OrderManagement extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $paymentFilter = '';

    public ?int $detailOrderId = null;
    public ?int $fulfillmentErrorOrderId = null;
    public ?int $confirmFulfillmentOrderId = null;
    public string $confirmFulfillmentStatus = '';

    public bool $showRefundModal = false;
    public ?int $refundOrderId = null;
    public string $refundReason = '';

    public function mount(): void
    {
        $requestedOrderId = request()->integer('order');
        if ($requestedOrderId > 0) {
            $this->detailOrderId = $requestedOrderId;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingPaymentFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'paymentFilter']);
        $this->resetPage();
    }

    public function openDetailDrawer(int $orderId): void
    {
        $this->detailOrderId = $orderId;
        $this->fulfillmentErrorOrderId = null;
        $this->resetErrorBag('fulfillment');
    }

    public function closeDetailDrawer(): void
    {
        $this->detailOrderId = null;
    }

    public function promptFulfillmentStep(int $orderId, string $nextStatus): void
    {
        $this->fulfillmentErrorOrderId = null;
        $this->resetErrorBag('fulfillment');

        if (! in_array($nextStatus, ['confirmed', 'processing', 'dispatched', 'delivered', 'cancelled'], true)) {
            $this->fulfillmentErrorOrderId = $orderId;
            $this->addError('fulfillment', 'Invalid fulfillment status selected.');
            return;
        }

        $order = Order::query()->find($orderId);
        if (! $order) {
            $this->fulfillmentErrorOrderId = $orderId;
            $this->addError('fulfillment', 'Order not found or could not be updated.');
            return;
        }

        if (in_array($order->order_status, ['expired', 'cancelled'], true)) {
            $this->fulfillmentErrorOrderId = $order->id;
            $this->addError('fulfillment', "Order {$order->order_no} is {$order->order_status} and cannot be updated.");
            return;
        }

        if ($order->payment_method === 'stripe' && $order->payment_status === 'unpaid' && $nextStatus !== 'cancelled') {
            $this->fulfillmentErrorOrderId = $order->id;
            $this->addError('fulfillment', "Order {$order->order_no} is awaiting Stripe payment and cannot advance to " . ucfirst($nextStatus) . '.');
            return;
        }

        $this->confirmFulfillmentOrderId = $orderId;
        $this->confirmFulfillmentStatus = $nextStatus;
    }

    public function cancelFulfillmentPrompt(): void
    {
        $this->reset(['confirmFulfillmentOrderId', 'confirmFulfillmentStatus']);
    }

    public function confirmFulfillmentStep(): void
    {
        if ($this->confirmFulfillmentOrderId === null || $this->confirmFulfillmentStatus === '') {
            return;
        }

        $orderId = $this->confirmFulfillmentOrderId;
        $nextStatus = $this->confirmFulfillmentStatus;
        $this->cancelFulfillmentPrompt();

        $this->updateFulfillment($orderId, $nextStatus);
    }

    /**
     * @return array{status: string, label: string}|null
     */
    public static function nextFulfillmentStep(Order $order): ?array
    {
        if ($order->payment_method === 'stripe' && $order->payment_status === 'unpaid') {
            return null;
        }

        if (in_array($order->order_status, ['pending_payment', 'expired', 'cancelled', 'delivered'], true)) {
            return null;
        }

        return match ($order->order_status) {
            'confirmed' => ['status' => 'processing', 'label' => 'Start Processing'],
            'processing' => ['status' => 'dispatched', 'label' => 'Mark Dispatched'],
            'dispatched' => ['status' => 'delivered', 'label' => 'Mark Delivered'],
            default => null,
        };
    }

    public function updateFulfillment(int $orderId, string $nextStatus): void
    {
        $this->fulfillmentErrorOrderId = null;
        $this->resetErrorBag('fulfillment');

        if (! in_array($nextStatus, ['confirmed', 'processing', 'dispatched', 'delivered', 'cancelled'], true)) {
            $this->fulfillmentErrorOrderId = $orderId;
            $this->addError('fulfillment', 'Invalid fulfillment status selected.');
            return;
        }

        $order = Order::query()->find($orderId);
        if (! $order) {
            $this->fulfillmentErrorOrderId = $orderId;
            $this->addError('fulfillment', 'Order not found or could not be updated.');
            return;
        }

        if (in_array($order->order_status, ['expired', 'cancelled'], true)) {
            $this->fulfillmentErrorOrderId = $order->id;
            $this->addError('fulfillment', "Order {$order->order_no} is {$order->order_status} and cannot be updated.");
            return;
        }

        if ($order->payment_method === 'stripe' && $order->payment_status === 'unpaid' && $nextStatus !== 'cancelled') {
            $this->fulfillmentErrorOrderId = $order->id;
            $this->addError('fulfillment', "Order {$order->order_no} is awaiting Stripe payment and cannot advance to " . ucfirst($nextStatus) . '.');
            return;
        }

        if ($order->order_status === $nextStatus) {
            return;
        }

        $old = $order->order_status;
        $order->update(['order_status' => $nextStatus]);

        AuditLog::record('order.status_updated', $order, ['order_status' => $old], ['order_status' => $nextStatus]);
        session()->flash('status', "Order {$order->order_no} updated to {$nextStatus}.");
    }

    public function markCodPaid(int $orderId): void
    {
        $order = Order::query()->with('payment')->findOrFail($orderId);
        if ($order->payment_method !== 'cod' || $order->payment_status === 'paid') {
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

    public function openRefundModal(int $orderId): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403);
        }
        $this->refundOrderId = $orderId;
        $this->refundReason = '';
        $this->resetValidation();
        $this->showRefundModal = true;
    }

    public function processRefund(OrderService $orders): void
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, 'Only System Administrators can refund orders.');
        }

        $this->validate([
            'refundReason' => ['required', 'string', 'min:4', 'max:500'],
        ]);

        $order = Order::query()->findOrFail($this->refundOrderId);

        try {
            $orders->refundOrder($order, Auth::user(), $this->refundReason);
            $this->showRefundModal = false;
            session()->flash('status', "Order {$order->order_no} refunded.");
        } catch (InvalidArgumentException $e) {
            $this->addError('refundReason', $e->getMessage());
        }
    }

    public function render()
    {
        $orders = Order::query()
            ->with(['user', 'items', 'payment'])
            ->when($this->search !== '', function ($q) {
                $term = '%' . $this->search . '%';
                $q->where(fn ($sub) => $sub->where('order_no', 'like', $term)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('order_status', $this->statusFilter))
            ->when($this->paymentFilter !== '', fn ($q) => $q->where('payment_status', $this->paymentFilter))
            ->orderByDesc('id')
            ->paginate(10);

        $detailOrder = $this->detailOrderId
            ? Order::query()->with(['user', 'items.product', 'coupon', 'payment'])->find($this->detailOrderId)
            : null;

        $refundOrder = ($this->showRefundModal && $this->refundOrderId)
            ? Order::query()->with(['user', 'items'])->find($this->refundOrderId)
            : null;

        $confirmOrder = $this->confirmFulfillmentOrderId
            ? Order::query()->with('user')->find($this->confirmFulfillmentOrderId)
            : null;

        return view('livewire.orders.order-management', [
            'orders' => $orders,
            'detailOrder' => $detailOrder,
            'refundOrder' => $refundOrder,
            'confirmOrder' => $confirmOrder,
        ]);
    }
}
