<?php

namespace Tests\Feature;

use App\Mail\PaymentReceiptMail;
use App\Mail\PaymentReceivedMail;
use App\Mail\PaymentRequestMail;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Payment links, Razorpay and PayPal flows (gateways faked), webhooks and security checks. */
class PaymentTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'payments.razorpay.key_id' => 'rzp_test_abc',
            'payments.razorpay.key_secret' => 'rzp_secret',
            'payments.razorpay.webhook_secret' => 'rzp_whsec',
            'payments.razorpay.api' => 'https://rzp.test/v1',
            'payments.paypal.client_id' => 'pp_client',
            'payments.paypal.client_secret' => 'pp_secret',
            'payments.paypal.webhook_id' => 'WH-1',
            'payments.paypal.api' => 'https://pp.test',
        ]);
        Mail::fake();
    }

    private function payment(array $attrs = []): Payment
    {
        $lead = Lead::create(['type' => 'quote', 'name' => 'Anna Rossi', 'email' => 'anna@example.com', 'status' => 'proposal']);

        return Payment::create($attrs + [
            'lead_id' => $lead->id, 'name' => 'Anna Rossi', 'email' => 'anna@example.com',
            'description' => '30% deposit: The Royal Heart of India', 'amount' => 2940, 'currency' => 'USD',
            'methods' => ['razorpay', 'paypal'], 'expires_at' => now()->addDays(14),
        ]);
    }

    public function test_admin_creates_and_emails_a_payment_link_from_a_lead(): void
    {
        $admin = User::where('role', 'admin')->first();
        $lead = Lead::create(['type' => 'quote', 'name' => 'Anna Rossi', 'email' => 'anna@example.com', 'status' => 'contacted']);

        $this->actingAs($admin)->get('/admin/payments/create?lead='.$lead->id)->assertOk()->assertSee('anna@example.com');
        $this->actingAs($admin)->get('/admin/leads/'.$lead->id)->assertSee('Request a payment');

        $res = $this->actingAs($admin)->post('/admin/payments', [
            'lead_id' => $lead->id, 'name' => 'Anna Rossi', 'email' => 'anna@example.com',
            'description' => '30% deposit', 'amount' => '2940', 'currency' => 'USD',
            'methods' => ['razorpay', 'paypal'], 'link_days' => 14, 'send' => '1',
        ]);
        $payment = Payment::first();
        $res->assertRedirect('/admin/payments/'.$payment->id);
        Mail::assertSent(PaymentRequestMail::class, fn ($m) => $m->hasTo('anna@example.com'));
        $this->assertSame('proposal', $lead->fresh()->status);
        $this->assertNotNull($payment->emailed_at);
        $this->actingAs($admin)->get('/admin/payments')->assertOk()->assertSee($payment->reference);
        $this->actingAs($admin)->get('/admin/payments/'.$payment->id)->assertOk()->assertSee($payment->url());
    }

    public function test_paypal_only_inr_link_is_refused(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post('/admin/payments', [
            'name' => 'A', 'email' => 'a@example.com', 'description' => 'x', 'amount' => '1000', 'currency' => 'INR',
            'methods' => ['paypal'], 'link_days' => 7,
        ])->assertSessionHasErrors('methods');
        $this->assertSame(0, Payment::count());
    }

    public function test_pay_page_shows_amount_and_methods_and_is_noindex(): void
    {
        $p = $this->payment();
        $this->get('/pay/'.$p->token)->assertOk()
            ->assertSee('US$2,940')->assertSee('by card, UPI or netbanking')->assertSee('Loading PayPal')
            ->assertSee('noindex', false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertNotNull($p->fresh()->viewed_at);

        // INR hides PayPal.
        $inr = $this->payment(['currency' => 'INR', 'amount' => 150000]);
        $this->get('/pay/'.$inr->token)->assertOk()->assertSee('₹1,50,000', false)->assertDontSee('Loading PayPal');
    }

    public function test_unknown_or_malformed_tokens_404(): void
    {
        $this->get('/pay/'.str_repeat('a', 40))->assertNotFound();
        $this->get('/pay/short')->assertNotFound();
    }

    public function test_razorpay_checkout_flow_marks_paid_once(): void
    {
        $p = $this->payment();
        Http::fake([
            'rzp.test/v1/orders' => Http::response(['id' => 'order_X1', 'amount' => 294000, 'currency' => 'USD', 'status' => 'created']),
            'rzp.test/v1/payments/*' => Http::response(['id' => 'pay_P1', 'amount' => 294000, 'method' => 'card', 'email' => 'anna@example.com', 'status' => 'captured']),
        ]);

        $order = $this->postJson('/pay/'.$p->token.'/razorpay/order')->assertOk()->assertJson(['order_id' => 'order_X1', 'key' => 'rzp_test_abc', 'amount' => 294000])->json();
        Http::assertSent(fn ($r) => $r->url() === 'https://rzp.test/v1/orders' && $r['amount'] === 294000 && $r['currency'] === 'USD' && $r['notes']['payment_token'] === $p->token);

        // A forged signature is rejected.
        $this->postJson('/pay/'.$p->token.'/razorpay/verify', ['razorpay_order_id' => 'order_X1', 'razorpay_payment_id' => 'pay_P1', 'razorpay_signature' => 'nope'])->assertStatus(422);
        $this->assertSame('pending', $p->fresh()->status);

        $sig = hash_hmac('sha256', 'order_X1|pay_P1', 'rzp_secret');
        $this->postJson('/pay/'.$p->token.'/razorpay/verify', ['razorpay_order_id' => 'order_X1', 'razorpay_payment_id' => 'pay_P1', 'razorpay_signature' => $sig])
            ->assertOk()->assertJsonPath('redirect', route('pay.show', $p->token).'?done=1');

        $p->refresh();
        $this->assertSame('paid', $p->status);
        $this->assertSame('razorpay', $p->gateway);
        $this->assertSame('card', $p->method_detail);
        $this->assertSame('won', $p->lead->status);
        Mail::assertSent(PaymentReceiptMail::class, 1);
        Mail::assertSent(PaymentReceivedMail::class, 1);

        // The webhook for the same payment arrives later: nothing changes, no second email.
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_P1', 'order_id' => 'order_X1', 'amount' => 294000, 'currency' => 'USD', 'notes' => ['payment_token' => $p->token]]]]]);
        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'rzp_whsec'), 'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_1'], $body)->assertOk();
        Mail::assertSent(PaymentReceiptMail::class, 1);

        $this->get('/pay/'.$p->token)->assertSee('Thank you')->assertSee('pay_P1')->assertDontSee('Choose how to pay');
        $this->postJson('/pay/'.$p->token.'/razorpay/order')->assertStatus(409);
    }

    public function test_signature_for_an_order_from_another_link_is_rejected(): void
    {
        $p = $this->payment();
        $sig = hash_hmac('sha256', 'order_OTHER|pay_P1', 'rzp_secret');
        $this->postJson('/pay/'.$p->token.'/razorpay/verify', ['razorpay_order_id' => 'order_OTHER', 'razorpay_payment_id' => 'pay_P1', 'razorpay_signature' => $sig])->assertStatus(422);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_razorpay_webhook_alone_completes_a_payment_and_rejects_bad_signatures(): void
    {
        $p = $this->payment(['currency' => 'INR', 'amount' => 150000]);
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_W1', 'order_id' => 'order_W1', 'amount' => 15000000, 'currency' => 'INR', 'method' => 'upi', 'notes' => ['payment_token' => $p->token]]]]]);

        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'bad'], $body)->assertStatus(400);
        $this->assertSame('pending', $p->fresh()->status);

        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'rzp_whsec'), 'HTTP_X_RAZORPAY_EVENT_ID' => 'evt_9'], $body)->assertOk();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('upi', $p->fresh()->method_detail);

        // Wrong amount never marks paid.
        $q = $this->payment(['currency' => 'INR', 'amount' => 150000]);
        $bad = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_W2', 'amount' => 100, 'currency' => 'INR', 'notes' => ['payment_token' => $q->token]]]]]);
        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $bad, 'rzp_whsec')], $bad)->assertOk();
        $this->assertSame('pending', $q->fresh()->status);
    }

    public function test_paypal_create_and_capture_flow(): void
    {
        $p = $this->payment();
        Http::fake([
            'pp.test/v1/oauth2/token' => Http::response(['access_token' => 'tok', 'expires_in' => 3600]),
            'pp.test/v2/checkout/orders' => Http::response(['id' => 'PPORDER1', 'status' => 'CREATED'], 201),
            'pp.test/v2/checkout/orders/PPORDER1/capture' => Http::response([
                'id' => 'PPORDER1', 'status' => 'COMPLETED', 'payer' => ['email_address' => 'anna@paypal.test'],
                'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '2940.00']]]]]],
            ], 201),
        ]);

        $this->postJson('/pay/'.$p->token.'/paypal/order')->assertOk()->assertJson(['id' => 'PPORDER1']);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/v2/checkout/orders') && $r['purchase_units'][0]['amount']['value'] === '2940.00' && $r['purchase_units'][0]['custom_id'] === $p->token);

        // An order id that wasn't created for this link is refused.
        $this->postJson('/pay/'.$p->token.'/paypal/capture', ['order_id' => 'SOMEONE_ELSES'])->assertStatus(422);

        $this->postJson('/pay/'.$p->token.'/paypal/capture', ['order_id' => 'PPORDER1'])->assertOk()->assertJsonPath('redirect', route('pay.show', $p->token).'?done=1');
        $p->refresh();
        $this->assertSame('paid', $p->status);
        $this->assertSame('CAP1', $p->gateway_payment_id);
        $this->assertSame('anna@paypal.test', $p->payer_email);
        Mail::assertSent(PaymentReceiptMail::class, 1);
    }

    public function test_paypal_capture_with_wrong_amount_is_not_marked_paid(): void
    {
        $p = $this->payment();
        Http::fake([
            'pp.test/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'pp.test/v2/checkout/orders' => Http::response(['id' => 'PPO2', 'status' => 'CREATED'], 201),
            'pp.test/v2/checkout/orders/PPO2/capture' => Http::response(['id' => 'PPO2', 'status' => 'COMPLETED',
                'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP2', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '1.00']]]]]]], 201),
        ]);
        $this->postJson('/pay/'.$p->token.'/paypal/order')->assertOk();
        $this->postJson('/pay/'.$p->token.'/paypal/capture', ['order_id' => 'PPO2'])->assertStatus(202);
        $this->assertSame('pending', $p->fresh()->status);
    }

    public function test_paypal_webhook_is_verified_with_paypal(): void
    {
        $p = $this->payment();
        $event = ['id' => 'WH-EVT-1', 'event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => ['id' => 'CAP9', 'custom_id' => $p->token, 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '2940.00']]];

        Http::fake([
            'pp.test/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'pp.test/v1/notifications/verify-webhook-signature' => Http::sequence()->push(['verification_status' => 'FAILURE'])->push(['verification_status' => 'SUCCESS']),
        ]);

        $this->postJson('/webhooks/paypal', $event)->assertStatus(400);
        $this->assertSame('pending', $p->fresh()->status);

        $this->postJson('/webhooks/paypal', $event)->assertOk();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('paypal', $p->fresh()->gateway);
    }

    public function test_expired_and_cancelled_links_cannot_be_paid(): void
    {
        $expired = $this->payment(['expires_at' => now()->subDay()]);
        $this->get('/pay/'.$expired->token)->assertOk()->assertSee('has expired');
        $this->postJson('/pay/'.$expired->token.'/razorpay/order')->assertStatus(409);

        $cancelled = $this->payment(['status' => 'cancelled']);
        $this->get('/pay/'.$cancelled->token)->assertSee('link is closed');
        $this->postJson('/pay/'.$cancelled->token.'/paypal/order')->assertStatus(409);
    }

    public function test_offline_payment_needs_full_admin(): void
    {
        $p = $this->payment();
        $editor = User::create(['name' => 'Ed', 'email' => 'ed@example.com', 'password' => bcrypt('password-123'), 'role' => 'editor']);
        $this->actingAs($editor)->post('/admin/payments/'.$p->id.'/offline', ['offline_reference' => 'UTR1', 'offline_amount' => 2940])->assertForbidden();

        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->post('/admin/payments/'.$p->id.'/offline', ['offline_reference' => 'UTR1', 'offline_amount' => 2940])->assertRedirect();
        $this->assertSame('paid', $p->fresh()->status);
        $this->assertSame('offline', $p->fresh()->gateway);
    }
}
