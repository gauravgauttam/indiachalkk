<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * PayPal Checkout (Orders API v2) with the JS SDK buttons: PayPal balance, Pay Later
 * where offered, and guest cards. Flow: server creates the order → buyer approves in
 * the PayPal pop-up → server captures it and checks the captured amount → the
 * PAYMENT.CAPTURE.COMPLETED webhook confirms it again.
 * Docs: https://developer.paypal.com/docs/api/orders/v2/
 */
class PayPal
{
    private array $c;

    public function __construct()
    {
        $this->c = config('payments.paypal');
    }

    public function clientId(): string
    {
        return (string) $this->c['client_id'];
    }

    private function api(string $path): string
    {
        return rtrim($this->c['api'], '/').$path;
    }

    private function token(): string
    {
        return Cache::remember('paypal.token.'.md5($this->c['client_id'].$this->c['api']), 60 * 30, function () {
            $res = Http::asForm()->withBasicAuth($this->c['client_id'], $this->c['client_secret'])->timeout(20)
                ->post($this->api('/v1/oauth2/token'), ['grant_type' => 'client_credentials']);
            if (! $res->successful() || ! $res->json('access_token')) {
                throw new RuntimeException('PayPal sign-in failed ('.$res->status().'). Check PAYPAL_CLIENT_ID / PAYPAL_CLIENT_SECRET and PAYPAL_MODE.');
            }

            return $res->json('access_token');
        });
    }

    private function http()
    {
        return Http::withToken($this->token())->acceptJson()->timeout(30);
    }

    public function createOrder(Payment $payment): array
    {
        $res = $this->http()->withHeaders(['PayPal-Request-Id' => 'create-'.$payment->token.'-'.now()->timestamp])
            ->post($this->api('/v2/checkout/orders'), [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $payment->reference,
                    'custom_id' => $payment->token,
                    'invoice_id' => $payment->reference.'-'.now()->format('His'),
                    'description' => mb_substr($payment->description, 0, 127),
                    'amount' => ['currency_code' => $payment->currency, 'value' => number_format((float) $payment->amount, 2, '.', '')],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => 'India Chalk',
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                ]]],
            ]);

        if (! $res->successful() || ! $res->json('id')) {
            throw new RuntimeException('PayPal order failed: '.($res->json('details.0.description') ?? $res->json('message') ?? $res->status()));
        }

        return $res->json();
    }

    public function captureOrder(string $orderId): array
    {
        $res = $this->http()->withHeaders(['PayPal-Request-Id' => 'capture-'.$orderId])
            ->withBody('{}', 'application/json')
            ->post($this->api('/v2/checkout/orders/'.rawurlencode($orderId).'/capture'));

        // Already captured (e.g. a double click or a retry): read the order instead.
        if ($res->status() === 422 && $res->json('details.0.issue') === 'ORDER_ALREADY_CAPTURED') {
            return $this->http()->get($this->api('/v2/checkout/orders/'.rawurlencode($orderId)))->json();
        }
        if (! $res->successful()) {
            throw new RuntimeException('PayPal capture failed: '.($res->json('details.0.issue') ?? $res->json('message') ?? $res->status()));
        }

        return $res->json();
    }

    /** Asks PayPal to confirm a webhook really came from it (needs PAYPAL_WEBHOOK_ID). */
    public function verifyWebhook(array $headers, array $event): bool
    {
        if (! $this->c['webhook_id']) {
            return false;
        }
        $h = fn (string $k) => $headers[strtolower($k)][0] ?? '';

        $res = $this->http()->post($this->api('/v1/notifications/verify-webhook-signature'), [
            'auth_algo' => $h('paypal-auth-algo'),
            'cert_url' => $h('paypal-cert-url'),
            'transmission_id' => $h('paypal-transmission-id'),
            'transmission_sig' => $h('paypal-transmission-sig'),
            'transmission_time' => $h('paypal-transmission-time'),
            'webhook_id' => $this->c['webhook_id'],
            'webhook_event' => $event,
        ]);

        return $res->successful() && $res->json('verification_status') === 'SUCCESS';
    }
}
