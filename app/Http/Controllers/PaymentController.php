<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Payments\PaymentRecorder;
use App\Services\Payments\PayPal;
use App\Services\Payments\Razorpay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * The guest-facing payment page: /pay/{token}. Payments always follow a quote
 * (journeys are priced on request), so every link is created in the admin for
 * one guest and one amount; nothing here lets a visitor change the amount.
 */
class PaymentController extends Controller
{
    private function find(string $token): Payment
    {
        abort_unless(preg_match('/^[a-z0-9]{40}$/', $token), 404);

        return Payment::with('lead')->where('token', $token)->firstOrFail();
    }

    public function show(string $token)
    {
        $payment = $this->find($token);
        if (! $payment->viewed_at) {
            $payment->forceFill(['viewed_at' => now()])->save();
        }

        $this->seo()->set('Pay '.$payment->reference, null, null, $payment->url(), true);

        return response()->view('pages.pay', [
            'payment' => $payment,
            'methods' => $payment->availableMethods(),
            'testMode' => Payment::testMode(),
        ])->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function razorpayOrder(string $token, Razorpay $rzp): JsonResponse
    {
        $payment = $this->payable($token, 'razorpay');
        try {
            $order = $rzp->createOrder($payment);
        } catch (\Throwable $e) {
            Log::warning($e->getMessage(), ['payment' => $payment->reference]);
            PaymentEvent::log($payment, 'razorpay', 'order.failed', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'We couldn’t start the card payment. Please try again in a minute, or use another option below.'], 502);
        }
        PaymentEvent::log($payment, 'razorpay', 'order.created', $order, true, $order['id']);
        $payment->forceFill(['gateway_order_id' => $order['id']])->save();

        return response()->json([
            'key' => $rzp->keyId(),
            'order_id' => $order['id'],
            'amount' => $order['amount'],
            'currency' => $order['currency'],
            'name' => setting('site_name', 'India Chalk'),
            'description' => mb_substr($payment->description, 0, 250),
            'image' => asset('images/brand/icon-512.png'),
            'prefill' => array_filter(['name' => $payment->name, 'email' => $payment->email, 'contact' => $payment->phone]),
            'notes' => ['reference' => $payment->reference],
        ]);
    }

    public function razorpayVerify(Request $request, string $token, Razorpay $rzp, PaymentRecorder $recorder): JsonResponse
    {
        $payment = $this->find($token);
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string', 'max:64'],
            'razorpay_payment_id' => ['required', 'string', 'max:64'],
            'razorpay_signature' => ['required', 'string', 'max:128'],
        ]);

        // The order must be one we created for this link, and the signature must match.
        $ours = PaymentEvent::where('payment_id', $payment->id)->where('event', 'order.created')->where('external_id', $data['razorpay_order_id'])->exists();
        $valid = $ours && $rzp->verifyCheckout($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);
        PaymentEvent::log($payment, 'razorpay', $valid ? 'checkout.verified' : 'checkout.rejected', $data, $valid, $data['razorpay_payment_id']);

        if (! $valid) {
            return response()->json(['message' => 'We couldn’t confirm this payment. If money has left your account, don’t pay again: write to us with reference '.$payment->reference.' and we’ll check it straight away.'], 422);
        }

        $details = $rzp->fetchPayment($data['razorpay_payment_id']) ?? [];
        $recorder->markPaid($payment, 'razorpay', [
            'order_id' => $data['razorpay_order_id'],
            'payment_id' => $data['razorpay_payment_id'],
            'payer_email' => $details['email'] ?? null,
            'method' => $details['method'] ?? null,
            'amount' => isset($details['amount']) ? $details['amount'] / 100 : null,
        ]);

        return response()->json(['redirect' => route('pay.show', $token).'?done=1']);
    }

    public function paypalOrder(string $token, PayPal $paypal): JsonResponse
    {
        $payment = $this->payable($token, 'paypal');
        try {
            $order = $paypal->createOrder($payment);
        } catch (\Throwable $e) {
            Log::warning($e->getMessage(), ['payment' => $payment->reference]);
            PaymentEvent::log($payment, 'paypal', 'order.failed', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'PayPal is not responding right now. Please try again in a minute, or pay by card above.'], 502);
        }
        PaymentEvent::log($payment, 'paypal', 'order.created', ['id' => $order['id'], 'status' => $order['status'] ?? null], true, $order['id']);

        return response()->json(['id' => $order['id']]);
    }

    public function paypalCapture(Request $request, string $token, PayPal $paypal, PaymentRecorder $recorder): JsonResponse
    {
        $payment = $this->find($token);
        $orderId = (string) $request->validate(['order_id' => ['required', 'string', 'max:64']])['order_id'];

        if (! PaymentEvent::where('payment_id', $payment->id)->where('event', 'order.created')->where('external_id', $orderId)->exists()) {
            return response()->json(['message' => 'This PayPal order does not belong to this payment link.'], 422);
        }
        if ($payment->status === 'paid') {
            return response()->json(['redirect' => route('pay.show', $token).'?done=1']);
        }

        try {
            $order = $paypal->captureOrder($orderId);
        } catch (\Throwable $e) {
            PaymentEvent::log($payment, 'paypal', 'capture.failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            $declined = str_contains($e->getMessage(), 'INSTRUMENT_DECLINED');

            return response()->json([
                'message' => $declined ? 'PayPal declined that card or account. Choose another way to pay in the PayPal window.' : 'PayPal couldn’t complete the payment. You have not been charged. Please try again.',
                'retry' => $declined,
            ], 422);
        }

        $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? [];
        $ok = ($order['status'] ?? '') === 'COMPLETED'
            && ($capture['status'] ?? '') === 'COMPLETED'
            && strtoupper($capture['amount']['currency_code'] ?? '') === $payment->currency
            && abs((float) ($capture['amount']['value'] ?? 0) - (float) $payment->amount) < 0.01;

        PaymentEvent::log($payment, 'paypal', $ok ? 'capture.completed' : 'capture.mismatch', ['order' => $orderId, 'status' => $order['status'] ?? null, 'capture' => $capture], $ok, $capture['id'] ?? null);

        if (! $ok) {
            // e.g. PENDING (an eCheck or a review). The webhook will finish it when PayPal clears it.
            return response()->json(['message' => 'PayPal has received your payment but hasn’t cleared it yet. We’ll email your receipt as soon as it does; there is no need to pay again.', 'redirect' => route('pay.show', $token).'?pending=1'], 202);
        }

        $recorder->markPaid($payment, 'paypal', [
            'order_id' => $orderId,
            'payment_id' => $capture['id'] ?? null,
            'payer_email' => $order['payer']['email_address'] ?? null,
            'method' => 'PayPal',
            'amount' => $capture['amount']['value'] ?? null,
        ]);

        return response()->json(['redirect' => route('pay.show', $token).'?done=1']);
    }

    private function payable(string $token, string $gateway): Payment
    {
        $payment = $this->find($token);
        abort_unless($payment->isPayable(), 409, 'This payment link is no longer open.');
        abort_unless(in_array($gateway, $payment->availableMethods(), true), 404);

        return $payment;
    }
}
