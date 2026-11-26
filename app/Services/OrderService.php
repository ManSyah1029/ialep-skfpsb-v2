<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\GeneralSetting;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Stripe\StripeClient;

class OrderService
{
    public function __construct(
        private readonly InventoryService $inventory
    ) {}

    public function placeCodOrder(User $user, CustomerAddress $address, ?Coupon $coupon = null, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($user, $address, $coupon, $notes): Order {
            $cartItems = CartItem::query()->where('user_id', $user->id)->with('product')->get();
            if ($cartItems->isEmpty()) {
                throw new InvalidArgumentException('Your shopping cart is empty.');
            }

            [$subtotal, $discount, $total, $validCoupon] = $this->computeTotals($cartItems, $coupon);

            $order = Order::query()->create([
                'order_no' => Order::generateOrderNo(),
                'user_id' => $user->id,
                'customer_address_id' => $address->id,
                'shipping_address_snapshot' => $this->addressSnapshot($address),
                'coupon_id' => $validCoupon?->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'order_status' => 'confirmed',
                'notes' => $notes ?: null,
            ]);

            foreach ($cartItems as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name_snapshot' => $item->product->name,
                    'unit_price' => $item->product->price,
                    'quantity' => $item->quantity,
                    'line_total' => round((float) $item->product->price * $item->quantity, 2),
                ]);

                $this->inventory->deductStockDirectly($item->product, $item->quantity, $order);
            }

            Payment::query()->create([
                'order_id' => $order->id,
                'provider' => 'cod',
                'amount' => $total,
                'currency' => 'myr',
                'status' => 'pending',
            ]);

            if ($validCoupon) {
                $validCoupon->increment('used_count');
            }

            CartItem::query()->where('user_id', $user->id)->delete();

            AuditLog::record('order.placed_cod', $order, null, [
                'order_no' => $order->order_no,
                'total_amount' => $total,
            ], $user->id);

            return $order;
        });
    }

    /**
     * @return array{order: Order, checkout_url: string}
     */
    public function placeStripeOrder(User $user, CustomerAddress $address, ?Coupon $coupon = null, ?string $notes = null): array
    {
        return DB::transaction(function () use ($user, $address, $coupon, $notes): array {
            $cartItems = CartItem::query()->where('user_id', $user->id)->with('product')->get();
            if ($cartItems->isEmpty()) {
                throw new InvalidArgumentException('Your shopping cart is empty.');
            }

            [$subtotal, $discount, $total, $validCoupon] = $this->computeTotals($cartItems, $coupon);
            $reserveMinutes = max(1, (int) GeneralSetting::getValue('stock_reservation_minutes', 5));
            $expiresAt = now()->addMinutes($reserveMinutes);

            $order = Order::query()->create([
                'order_no' => Order::generateOrderNo(),
                'user_id' => $user->id,
                'customer_address_id' => $address->id,
                'shipping_address_snapshot' => $this->addressSnapshot($address),
                'coupon_id' => $validCoupon?->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'payment_method' => 'stripe',
                'payment_status' => 'unpaid',
                'order_status' => 'pending_payment',
                'reservation_expires_at' => $expiresAt,
                'notes' => $notes ?: null,
            ]);

            $lineItems = [];
            foreach ($cartItems as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'product_name_snapshot' => $item->product->name,
                    'unit_price' => $item->product->price,
                    'quantity' => $item->quantity,
                    'line_total' => round((float) $item->product->price * $item->quantity, 2),
                ]);

                $this->inventory->reserveStock($item->product, $item->quantity, $order);

                $lineItems[] = [
                    'price_data' => [
                        'currency' => 'myr',
                        'product_data' => ['name' => $item->product->name],
                        'unit_amount' => (int) round((float) $item->product->price * 100),
                    ],
                    'quantity' => $item->quantity,
                ];
            }

            $sessionId = 'cs_test_' . $order->order_no;
            $checkoutUrl = route('checkout.success', ['order' => $order->order_no]);

            $stripeSecret = config('services.stripe.secret');
            if (! empty($stripeSecret) && ! app()->runningUnitTests()) {
                $stripe = new StripeClient($stripeSecret);
                $session = $stripe->checkout->sessions->create([
                    'mode' => 'payment',
                    'payment_method_types' => ['card', 'fpx'],
                    'customer_email' => $user->email,
                    'line_items' => $lineItems,
                    'expires_at' => max(now()->addMinutes(30)->timestamp, $expiresAt->timestamp),
                    'metadata' => ['order_id' => (string) $order->id, 'order_no' => $order->order_no],
                    'success_url' => route('checkout.success', ['order' => $order->order_no]) . '?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('checkout.cancel', ['order' => $order->order_no]),
                ]);
                $sessionId = $session->id;
                $checkoutUrl = $session->url;
            }

            Payment::query()->create([
                'order_id' => $order->id,
                'provider' => 'stripe',
                'stripe_session_id' => $sessionId,
                'amount' => $total,
                'currency' => 'myr',
                'status' => 'pending',
            ]);

            CartItem::query()->where('user_id', $user->id)->delete();

            AuditLog::record('order.placed_stripe', $order, null, [
                'order_no' => $order->order_no,
                'total_amount' => $total,
                'reservation_expires_at' => $expiresAt->toIso8601String(),
            ], $user->id);

            return [
                'order' => $order,
                'checkout_url' => $checkoutUrl,
            ];
        });
    }

    public function completeStripeOrder(Order $order, ?string $paymentIntentId = null, array $payload = []): void
    {
        DB::transaction(function () use ($order, $paymentIntentId, $payload): void {
            $locked = Order::query()->where('id', $order->id)->lockForUpdate()->with(['items.product', 'coupon', 'payment'])->firstOrFail();

            if ($locked->payment_status === 'paid') {
                return;
            }

            foreach ($locked->items as $item) {
                $this->inventory->commitReservedStock($item->product, $item->quantity, $locked);
            }

            $locked->update([
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
                'paid_at' => now(),
            ]);

            if ($locked->payment) {
                $locked->payment->update([
                    'stripe_payment_intent_id' => $paymentIntentId ?? $locked->payment->stripe_payment_intent_id,
                    'status' => 'succeeded',
                    'payload' => $payload !== [] ? $payload : $locked->payment->payload,
                ]);
            }

            if ($locked->coupon) {
                $locked->coupon->increment('used_count');
            }

            AuditLog::record('order.stripe_paid', $locked, ['payment_status' => 'unpaid'], [
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
            ], $locked->user_id);
        });
    }

    public function expireStripeOrder(Order $order, string $reason = 'Reservation expired'): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $locked = Order::query()->where('id', $order->id)->lockForUpdate()->with(['items.product', 'payment'])->firstOrFail();

            if ($locked->payment_status !== 'unpaid' || $locked->payment_method !== 'stripe') {
                return;
            }

            foreach ($locked->items as $item) {
                $this->inventory->releaseReservedStock($item->product, $item->quantity, $locked, $reason);
            }

            $locked->update([
                'payment_status' => 'expired',
                'order_status' => 'expired',
            ]);

            if ($locked->payment) {
                $locked->payment->update(['status' => 'expired']);
            }

            AuditLog::record('order.reservation_expired', $locked, ['payment_status' => 'unpaid'], [
                'payment_status' => 'expired',
                'order_status' => 'expired',
                'reason' => $reason,
            ]);
        });
    }

    public function releaseExpiredReservations(): int
    {
        $expiredOrders = Order::query()
            ->where('payment_method', 'stripe')
            ->where('payment_status', 'unpaid')
            ->whereNotNull('reservation_expires_at')
            ->where('reservation_expires_at', '<=', now())
            ->get();

        $count = 0;
        foreach ($expiredOrders as $order) {
            $this->expireStripeOrder($order, 'Automatic 5-minute reservation expiry');
            $count++;
        }

        return $count;
    }

    public function refundOrder(Order $order, User $admin, string $reason): void
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Only System Administrators can process order refunds.');
        }

        DB::transaction(function () use ($order, $admin, $reason): void {
            $locked = Order::query()->where('id', $order->id)->lockForUpdate()->with('payment')->firstOrFail();

            if ($locked->payment_status !== 'paid') {
                throw new InvalidArgumentException('Only paid orders can be refunded.');
            }

            $refundId = 're_mock_' . $locked->order_no;
            $stripeSecret = config('services.stripe.secret');

            if (! empty($stripeSecret)
                && $locked->payment?->stripe_payment_intent_id
                && ! app()->runningUnitTests()) {
                $stripe = new StripeClient($stripeSecret);
                $refund = $stripe->refunds->create([
                    'payment_intent' => $locked->payment->stripe_payment_intent_id,
                    'reason' => 'requested_by_customer',
                ]);
                $refundId = $refund->id;
            }

            $locked->update([
                'payment_status' => 'refunded',
                'order_status' => 'cancelled',
            ]);

            if ($locked->payment) {
                $locked->payment->update([
                    'status' => 'refunded',
                    'refund_id' => $refundId,
                    'refund_reason' => $reason,
                ]);
            }

            AuditLog::record('order.refunded', $locked, ['payment_status' => 'paid'], [
                'payment_status' => 'refunded',
                'order_status' => 'cancelled',
                'refund_id' => $refundId,
                'reason' => $reason,
            ], $admin->id);
        });
    }

    private function computeTotals($cartItems, ?Coupon $coupon): array
    {
        $subtotal = round($cartItems->sum(fn ($i) => (float) $i->product->price * $i->quantity), 2);
        $discount = 0.0;
        $validCoupon = null;

        if ($coupon && $coupon->validateForSubtotal($subtotal) === null) {
            $discount = $coupon->calculateDiscount($subtotal);
            $validCoupon = $coupon;
        }

        $total = max(0.0, round($subtotal - $discount, 2));

        return [$subtotal, $discount, $total, $validCoupon];
    }

    /**
     * @return array<string, mixed>
     */
    private function addressSnapshot(CustomerAddress $address): array
    {
        return [
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'address_line_1' => $address->address_line_1,
            'address_line_2' => $address->address_line_2,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
        ];
    }
}
