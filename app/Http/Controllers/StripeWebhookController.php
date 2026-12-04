<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;

class StripeWebhookController extends Controller
{
    public function handle(Request $request, OrderService $orders): Response
    {
        $payload = $request->getContent();
        $sigHeader = (string) $request->header('Stripe-Signature');
        $secret = (string) config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (UnexpectedValueException|SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid Stripe webhook signature.'], 400);
        }

        $type = $event->type ?? null;
        $object = $event->data->object ?? null;

        if ($type === 'checkout.session.completed' && $object) {
            $sessionPaymentStatus = $object->payment_status ?? null;
            if ($sessionPaymentStatus !== null && $sessionPaymentStatus === 'unpaid') {
                return response()->json(['received' => true]);
            }

            $payment = Payment::query()->where('stripe_session_id', $object->id)->first();
            $order = $payment?->order ?? (isset($object->metadata->order_id) ? Order::query()->find($object->metadata->order_id) : null);

            if ($order) {
                $orders->completeStripeOrder(
                    $order,
                    $object->payment_intent ?? null,
                    json_decode($payload, true) ?? []
                );
            }
        } elseif (in_array($type, ['checkout.session.expired', 'payment_intent.payment_failed'], true) && $object) {
            $payment = Payment::query()
                ->where('stripe_session_id', $object->id)
                ->orWhere('stripe_payment_intent_id', $object->id)
                ->first();

            if ($payment?->order) {
                $orders->expireStripeOrder($payment->order, "Stripe event: {$type}");
            }
        }

        return response()->json(['received' => true]);
    }
}
