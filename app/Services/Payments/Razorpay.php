<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay Standard Checkout (cards, UPI, netbanking, wallets).
 * Flow: server creates an Order → browser opens checkout.js with the order id →
 * browser returns {order_id, payment_id, signature} → server verifies the HMAC
 * → the payment.captured / order.paid webhook confirms it again server-to-server.
 * Docs: https://razorpay.com/docs/payments/payment-gateway/web-integration/standard/
 */
class Razorpay
{
    private array $c;

    public function __construct()
    {
        $this->c = config('payments.razorpay');
    }

    public function keyId(): string
    {
        return (string) $this->c['key_id'];
    }

    /** @return array Razorpay order (id, amount, currency, status …) */
    public function createOrder(Payment $payment): array
    {
        $res = Http::withBasicAuth($this->c['key_id'], $this->c['key_secret'])
            ->acceptJson()->timeout(20)
            ->post(rtrim($this->c['api'], '/').'/orders', [
                'amount' => $payment->minorAmount(),
                'currency' => $payment->currency,
                'receipt' => $payment->reference,
                'notes' => ['payment_token' => $payment->token, 'reference' => $payment->reference, 'lead' => $payment->lead?->reference],
            ]);

        if (! $res->successful() || ! $res->json('id')) {
            throw new RuntimeException('Razorpay order failed: '.($res->json('error.description') ?? $res->status()));
        }

        return $res->json();
    }

    /** Checks the signature checkout.js returns: HMAC-SHA256(order_id|payment_id, key_secret). */
    public function verifyCheckout(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) $this->c['key_secret']);

        return $signature !== '' && hash_equals($expected, $signature);
    }

    /** Webhooks are signed with the separate webhook secret over the raw request body. */
    public function verifyWebhook(string $rawBody, string $signature): bool
    {
        if (! $this->c['webhook_secret'] || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, (string) $this->c['webhook_secret']), $signature);
    }

    /** Fetch a payment to read its method and status (used after checkout verification). */
    public function fetchPayment(string $paymentId): ?array
    {
        $res = Http::withBasicAuth($this->c['key_id'], $this->c['key_secret'])->acceptJson()->timeout(20)
            ->get(rtrim($this->c['api'], '/').'/payments/'.rawurlencode($paymentId));

        return $res->successful() ? $res->json() : null;
    }
}
