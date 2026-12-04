<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\CustomerAddress;
use App\Models\GeneralSetting;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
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

            $subtotalSen = (int) round($subtotal * 100);
            $discountSen = (int) round($discount * 100);
            $totalSen = (int) round($total * 100);

            $order->load('items');
            $stripeCouponId = null;
            $stripeSecret = config('services.stripe.secret');

            if (! empty($stripeSecret) && ! app()->runningUnitTests()) {
                $stripe = $this->makeStripeClient($stripeSecret);

                if ($discountSen > 0) {
                    $stripeCoupon = $stripe->coupons->create([
                        'amount_off' => min($discountSen, $subtotalSen),
                        'currency' => 'myr',
                        'duration' => 'once',
                        'name' => $validCoupon ? "Coupon {$validCoupon->code}" : 'Order Discount',
                    ]);
                    $stripeCouponId = $stripeCoupon->id;
                }

                $sessionParams = $this->buildStripeSessionPayload($order, $user, $stripeCouponId, $lineItems);
                $session = $stripe->checkout->sessions->create($sessionParams);
                $sessionId = $session->id;
                $checkoutUrl = $session->url;
            } else {
                $stripeCouponId = $discountSen > 0 ? ('cpn_test_' . $order->order_no) : null;
                $sessionParams = $this->buildStripeSessionPayload($order, $user, $stripeCouponId, $lineItems);
                $sessionId = 'cs_test_' . $order->order_no;
                $checkoutUrl = str_replace('{CHECKOUT_SESSION_ID}', $sessionId, $sessionParams['success_url']);
            }

            Payment::query()->create([
                'order_id' => $order->id,
                'provider' => 'stripe',
                'stripe_session_id' => $sessionId,
                'amount' => $total,
                'currency' => 'myr',
                'status' => 'pending',
                'payload' => [
                    'checkout_url' => $checkoutUrl,
                    'stripe_coupon_id' => $stripeCouponId,
                    'subtotal_sen' => $subtotalSen,
                    'discount_sen' => $discountSen,
                    'total_sen' => $totalSen,
                    'success_url' => $sessionParams['success_url'],
                    'cancel_url' => $sessionParams['cancel_url'],
                    'discounts' => $sessionParams['discounts'] ?? [],
                ],
            ]);

            AuditLog::record('order.placed_stripe', $order, null, [
                'order_no' => $order->order_no,
                'total_amount' => $total,
                'discount_amount' => $discount,
                'reservation_expires_at' => $expiresAt->toIso8601String(),
            ], $user->id);

            return [
                'order' => $order,
                'checkout_url' => $checkoutUrl,
            ];
        });
    }

    /**
     * Build a Stripe Checkout Session payload with valid URLs and any applied order discount.
     *
     * @param  array<int, array<string, mixed>>|null  $lineItems
     * @return array<string, mixed>
     */
    public function buildStripeSessionPayload(Order $order, User $user, ?string $stripeCouponId = null, ?array $lineItems = null): array
    {
        if ($lineItems === null) {
            $order->loadMissing('items');
            $lineItems = $order->items->map(fn ($item): array => [
                'price_data' => [
                    'currency' => 'myr',
                    'product_data' => ['name' => $item->product_name_snapshot],
                    'unit_amount' => (int) round((float) $item->unit_price * 100),
                ],
                'quantity' => $item->quantity,
            ])->all();
        }

        $successBase = route('checkout.success', ['order' => $order->order_no]);
        $separator = str_contains($successBase, '?') ? '&' : '?';
        $successUrl = $successBase . $separator . 'session_id={CHECKOUT_SESSION_ID}';

        $payload = [
            'mode' => 'payment',
            'payment_method_types' => ['card', 'fpx'],
            'customer_email' => $user->email,
            'line_items' => $lineItems,
            'expires_at' => max(
                now()->addMinutes(30)->timestamp,
                ($order->reservation_expires_at ?? now()->addMinutes(5))->timestamp
            ),
            'metadata' => [
                'order_id' => (string) $order->id,
                'order_no' => $order->order_no,
                'subtotal_sen' => (string) ((int) round((float) $order->subtotal * 100)),
                'discount_sen' => (string) ((int) round((float) $order->discount_amount * 100)),
                'total_sen' => (string) ((int) round((float) $order->total_amount * 100)),
            ],
            'success_url' => $successUrl,
            'cancel_url' => route('checkout.cancel', ['order' => $order->order_no]),
        ];

        if ($stripeCouponId !== null && $stripeCouponId !== '') {
            $payload['discounts'] = [['coupon' => $stripeCouponId]];
        }

        return $payload;
    }

    public function completeStripeOrder(Order $order, ?string $paymentIntentId = null, array $payload = []): void
    {
        DB::transaction(function () use ($order, $paymentIntentId, $payload): void {
            $locked = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->with(['items.product', 'coupon', 'payment'])
                ->firstOrFail();

            if (in_array($locked->payment_status, ['paid', 'refunded'], true)) {
                return;
            }

            $reservationAlreadyReleased = in_array($locked->order_status, ['expired', 'cancelled'], true)
                || $locked->payment_status === 'expired';

            $existingPayload = $locked->payment?->payload ?? [];
            $mergedPayload = $payload !== [] ? array_merge($existingPayload, $payload) : $existingPayload;

            if ($reservationAlreadyReleased) {
                $productIds = $locked->items->pluck('product_id')->unique()->sort()->values()->all();
                $lockedProducts = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $canFulfill = true;
                foreach ($locked->items as $item) {
                    $product = $lockedProducts->get($item->product_id);
                    if (! $product || $product->available_stock < $item->quantity) {
                        $canFulfill = false;
                        break;
                    }
                }

                if (! $canFulfill) {
                    $refundId = 're_auto_expired_' . $locked->order_no;
                    $stripeSecret = config('services.stripe.secret');

                    if (! empty($stripeSecret) && $paymentIntentId && ! app()->runningUnitTests()) {
                        $refund = $this->makeStripeClient($stripeSecret)->refunds->create([
                            'payment_intent' => $paymentIntentId,
                            'reason' => 'duplicate',
                        ]);
                        $refundId = $refund->id;
                    }

                    $oldPaymentStatus = $locked->payment_status;
                    $oldOrderStatus = $locked->order_status;

                    $locked->update([
                        'payment_status' => 'refunded',
                        'order_status' => 'expired',
                    ]);

                    if ($locked->payment) {
                        $locked->payment->update([
                            'stripe_payment_intent_id' => $paymentIntentId ?? $locked->payment->stripe_payment_intent_id,
                            'status' => 'refunded',
                            'refund_id' => $refundId,
                            'refund_reason' => 'Automatic refund: payment completed after reservation expired and stock was sold.',
                            'payload' => $mergedPayload,
                        ]);
                    }

                    AuditLog::record('order.stripe_late_payment_refunded', $locked, [
                        'payment_status' => $oldPaymentStatus,
                        'order_status' => $oldOrderStatus,
                    ], [
                        'payment_status' => 'refunded',
                        'order_status' => 'expired',
                        'refund_id' => $refundId,
                        'payment_intent_id' => $paymentIntentId,
                    ], $locked->user_id);

                    return;
                }

                foreach ($locked->items as $item) {
                    $this->inventory->deductStockDirectly($lockedProducts->get($item->product_id), $item->quantity, $locked);
                }
            } else {
                foreach ($locked->items as $item) {
                    $this->inventory->commitReservedStock($item->product, $item->quantity, $locked);
                }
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
                    'payload' => $mergedPayload,
                ]);
            }

            if ($locked->coupon) {
                $locked->coupon->increment('used_count');
            }

            CartItem::query()->where('user_id', $locked->user_id)->delete();

            AuditLog::record(
                $reservationAlreadyReleased ? 'order.stripe_late_payment_recovered' : 'order.stripe_paid',
                $locked,
                ['payment_status' => 'unpaid'],
                ['payment_status' => 'paid', 'order_status' => 'confirmed'],
                $locked->user_id
            );
        });
    }

    public function cancelUnpaidOrder(Order $order, User $actor, string $reason = 'Cancelled by customer'): void
    {
        if ($order->user_id !== $actor->id && ! $actor->isAdmin() && ! $actor->isStaff()) {
            throw new AuthorizationException('You are not authorized to cancel this order.');
        }

        DB::transaction(function () use ($order, $actor, $reason): void {
            $locked = Order::query()->where('id', $order->id)->lockForUpdate()->with(['items.product', 'payment'])->firstOrFail();

            if ($locked->payment_method !== 'stripe' || $locked->payment_status !== 'unpaid' || $locked->order_status !== 'pending_payment') {
                throw new InvalidArgumentException('Only awaiting unpaid online orders can be cancelled.');
            }

            foreach ($locked->items as $item) {
                $this->inventory->releaseReservedStock($item->product, $item->quantity, $locked, $reason);
            }

            $locked->update([
                'payment_status' => 'expired',
                'order_status' => 'cancelled',
            ]);

            if ($locked->payment) {
                $locked->payment->update(['status' => 'expired']);
            }

            AuditLog::record('order.cancelled_unpaid', $locked, [
                'payment_status' => 'unpaid',
                'order_status' => 'pending_payment',
            ], [
                'payment_status' => 'expired',
                'order_status' => 'cancelled',
                'reason' => $reason,
            ], $actor->id);
        });
    }

    /**
     * @return array{added: int, adjusted: int, skipped: int}
     */
    public function restoreOrderItemsToCart(Order $order, User $user): array
    {
        if ($order->user_id !== $user->id) {
            throw new AuthorizationException('You are not authorized to access this order.');
        }

        return DB::transaction(function () use ($order, $user): array {
            $order->loadMissing(['items.product']);
            $added = 0;
            $adjusted = 0;
            $skipped = 0;
            $isCumulativeReorder = in_array($order->order_status, ['confirmed', 'processing', 'dispatched', 'delivered'], true);

            foreach ($order->items as $item) {
                $product = $item->product;
                if (! $product || ! $product->is_active || $product->available_stock < 1) {
                    $skipped++;
                    continue;
                }

                $available = (int) floor($product->available_stock);
                $existing = CartItem::query()
                    ->where('user_id', $user->id)
                    ->where('product_id', $product->id)
                    ->lockForUpdate()
                    ->first();

                if (! $existing) {
                    $targetQty = min($item->quantity, $available);
                    CartItem::query()->create([
                        'user_id' => $user->id,
                        'session_id' => null,
                        'product_id' => $product->id,
                        'quantity' => $targetQty,
                    ]);
                    $added++;
                    if ($targetQty < $item->quantity) {
                        $adjusted++;
                    }
                    continue;
                }

                $desired = $isCumulativeReorder
                    ? ($existing->quantity + $item->quantity)
                    : max($existing->quantity, $item->quantity);
                $targetQty = min($desired, $available);

                if ($targetQty !== $existing->quantity) {
                    $existing->update(['quantity' => $targetQty]);
                }

                $added++;
                if ($targetQty < $desired) {
                    $adjusted++;
                }
            }

            return ['added' => $added, 'adjusted' => $adjusted, 'skipped' => $skipped];
        });
    }

    public function getPayableCheckoutUrl(Order $order, User $user): string
    {
        if ($order->user_id !== $user->id) {
            throw new AuthorizationException('You are not authorized to pay for this order.');
        }

        if ($order->payment_method !== 'stripe' || $order->payment_status !== 'unpaid' || $order->order_status !== 'pending_payment') {
            throw new InvalidArgumentException('This order is no longer awaiting online payment.');
        }

        if ($order->reservation_expires_at && $order->reservation_expires_at->isPast()) {
            $this->expireStripeOrder($order, 'Reservation expired before payment resume');
            throw new InvalidArgumentException('This stock reservation has expired. Put items back in your cart to place a new order.');
        }

        return $order->payment?->checkout_url
            ?? route('checkout.success', ['order' => $order->order_no]);
    }

    protected function makeStripeClient(string $secret): StripeClient
    {
        return new StripeClient($secret);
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
