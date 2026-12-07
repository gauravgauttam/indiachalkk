<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Payments\PaymentRecorder;
use App\Services\Payments\PayPal;
use App\Services\Payments\Razorpay;
use Illuminate\Http\Request;

/**
 * Server-to-server confirmations. These catch payments where the guest closed the
 * tab before our page heard back, and refunds made in the gateway dashboards.
 * Each request is verified with the gateway's own signature (CSRF is off for /webhooks/*).
 */
class WebhookController extends Controller
{
    public function razorpay(Request $request, Razorpay $rzp, PaymentRecorder $recorder)
    {
        $raw = $request->getContent();
        if (! $rzp->verifyWebhook($raw, (string) $request->header('X-Razorpay-Signature'))) {
            PaymentEvent::log(null, 'razorpay', 'webhook.rejected', ['event' => $request->input('event')]);

            return response()->json(['ok' => false], 400);
        }

        $eventId = (string) $request->header('X-Razorpay-Event-Id');
        if ($eventId && PaymentEvent::where('gateway', 'razorpay')->where('external_id', $eventId)->exists()) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        $event = (string) $request->input('event');
        $p = $request->input('payload.payment.entity', []);
        $orderId = $p['order_id'] ?? $request->input('payload.order.entity.id');
        $token = $p['notes']['payment_token'] ?? $request->input('payload.order.entity.notes.payment_token');

        $payment = ($token ? Payment::where('token', $token)->first() : null)
            ?? ($orderId ? Payment::whereHas('events', fn ($q) => $q->where('event', 'order.created')->where('external_id', $orderId))->first() : null);

        PaymentEvent::log($payment, 'razorpay', 'webhook.'.$event, $request->input('payload', []), true, $eventId ?: null);

        if ($payment && in_array($event, ['payment.captured', 'order.paid'], true)) {
            $amount = ($p['amount'] ?? $request->input('payload.order.entity.amount_paid', 0)) / 100;
            $currency = strtoupper($p['currency'] ?? $request->input('payload.order.entity.currency', ''));
            if ($currency === $payment->currency && abs($amount - (float) $payment->amount) < 0.01) {
                $recorder->markPaid($payment, 'razorpay', [
                    'order_id' => $orderId, 'payment_id' => $p['id'] ?? null,
                    'payer_email' => $p['email'] ?? null, 'method' => $p['method'] ?? null, 'amount' => $amount,
                ]);
            }
        }

        if ($payment && $event === 'refund.processed' && $payment->status === 'paid') {
            $payment->update(['status' => 'refunded']);
        }

        return response()->json(['ok' => true]);
    }

    public function paypal(Request $request, PayPal $paypal, PaymentRecorder $recorder)
    {
        $event = $request->json()->all();
        if (! $paypal->verifyWebhook($request->headers->all(), $event)) {
            PaymentEvent::log(null, 'paypal', 'webhook.rejected', ['event' => $event['event_type'] ?? null, 'id' => $event['id'] ?? null]);

            return response()->json(['ok' => false], 400);
        }

        $eventId = $event['id'] ?? null;
        if ($eventId && PaymentEvent::where('gateway', 'paypal')->where('external_id', $eventId)->exists()) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        $type = $event['event_type'] ?? '';
        $resource = $event['resource'] ?? [];
        $token = $resource['custom_id'] ?? ($resource['purchase_units'][0]['custom_id'] ?? null);
        $payment = $token ? Payment::where('token', $token)->first() : null;

        PaymentEvent::log($payment, 'paypal', 'webhook.'.$type, $resource, true, $eventId);

        if ($payment && $type === 'PAYMENT.CAPTURE.COMPLETED') {
            $value = (float) ($resource['amount']['value'] ?? 0);
            if (strtoupper($resource['amount']['currency_code'] ?? '') === $payment->currency && abs($value - (float) $payment->amount) < 0.01) {
                $recorder->markPaid($payment, 'paypal', [
                    'order_id' => $resource['supplementary_data']['related_ids']['order_id'] ?? null,
                    'payment_id' => $resource['id'] ?? null, 'method' => 'PayPal', 'amount' => $value,
                ]);
            }
        }

        if ($payment && in_array($type, ['PAYMENT.CAPTURE.REFUNDED', 'PAYMENT.CAPTURE.REVERSED'], true) && $payment->status === 'paid') {
            $payment->update(['status' => 'refunded']);
        }

        return response()->json(['ok' => true]);
    }
}
