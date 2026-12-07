@extends('layouts.site')
@section('no_popup', '1')
@section('body_class', 'page-pay')
@section('header_light', '1')

@php
    $done = $payment->status === 'paid';
    $clearing = ! $done && request()->boolean('pending') && $payment->status === 'pending';
    $termsUrl = url('terms-and-conditions');
    $wa = preg_replace('/\D/', '', (string) setting('whatsapp'));
@endphp

@section('content')
<section class="pay">
    <div class="wrap pay__grid">
        <div class="pay__ticket">
            <div class="stamp stamp--lg pay__stamp">
                <div class="stamp__inner pay__inner">
                    <p class="pay__to">Payment to India Chalk</p>
                    <p class="pay__amount"><span>{{ $payment->formatted() }}</span> <small>{{ $payment->currency }}</small></p>
                    <p class="pay__for">{{ $payment->description }}</p>
                    @if($payment->details)
                        <ul class="pay__lines">@foreach(preg_split('/\r\n|\n/', trim($payment->details)) as $line)@if(trim($line))<li>{{ $line }}</li>@endif @endforeach</ul>
                    @endif
                    <dl class="pay__meta">
                        <div><dt>For</dt><dd>{{ $payment->name }}</dd></div>
                        <div><dt>Reference</dt><dd>{{ $payment->reference }}</dd></div>
                        @if($payment->expires_at && $payment->status === 'pending')<div><dt>Link open until</dt><dd>{{ $payment->expires_at->format('j M Y') }}</dd></div>@endif
                    </dl>
                    @if($done)
                        <div class="pay__postmark" aria-hidden="true"><span>Paid</span><small>{{ $payment->paid_at?->format('d M Y') }}</small></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="pay__panel">
            @if($testMode)<p class="pay__test">Test mode: no real money will move. Use the gateways’ test cards.</p>@endif

            @if($done)
                <h1>Thank you, {{ \Illuminate\Support\Str::of($payment->name)->before(' ') ?: 'traveller' }}.</h1>
                <p class="lede">We’ve received {{ $payment->formatted($payment->amount_paid ?? $payment->amount) }} {{ $payment->currency }}. A receipt is on its way to {{ $payment->email }}.</p>
                <dl class="pay__receipt">
                    <div><dt>Paid on</dt><dd>{{ $payment->paid_at?->format('j F Y, H:i') }} IST</dd></div>
                    <div><dt>Paid with</dt><dd>{{ $payment->gateway === 'paypal' ? 'PayPal' : ($payment->gateway === 'razorpay' ? 'Razorpay'.($payment->method_detail ? ' ('.$payment->method_detail.')' : '') : 'Bank transfer') }}</dd></div>
                    @if($payment->gateway_payment_id)<div><dt>Transaction ID</dt><dd>{{ $payment->gateway_payment_id }}</dd></div>@endif
                </dl>
                <p>Your planner will be in touch with the next steps. In the meantime, the <a class="link" href="{{ route('journal.index') }}">journal</a> has plenty to read before you travel.</p>

            @elseif($clearing)
                <h1>Your payment is being cleared</h1>
                <p class="lede">PayPal has your payment and is completing its checks. We’ll email your receipt as soon as it clears, usually within minutes. Please don’t pay again.</p>

            @elseif($payment->status === 'cancelled' || $payment->status === 'refunded')
                <h1>This payment link is closed</h1>
                <p class="lede">It has been {{ $payment->status === 'refunded' ? 'refunded' : 'cancelled' }}, so it can’t take a payment. If you weren’t expecting this, write to us quoting {{ $payment->reference }}.</p>

            @elseif($payment->isExpired())
                <h1>This payment link has expired</h1>
                <p class="lede">For your security, links stay open for a limited time. Ask us for a fresh one and we’ll send it straight away.</p>
                <p><a class="btn" href="mailto:{{ setting('email', 'contact@indiachalk.com') }}?subject={{ rawurlencode('New payment link please: '.$payment->reference) }}">Email us for a new link</a></p>

            @else
                <h1>Choose how to pay</h1>
                <p class="lede">Pick whichever is easiest for you. Your card details go straight to the payment provider; India Chalk never sees or stores them.</p>

                @if($methods)
                    <label class="consent pay__terms"><input type="checkbox" id="pay-terms" required> <span>I have read and agree to India Chalk’s <a class="link" href="{{ $termsUrl }}" target="_blank" rel="noopener">booking and cancellation terms</a>.</span></label>

                    <div class="pay__options" data-pay>
                        @if(in_array('razorpay', $methods))
                            <div class="pay__option">
                                <button class="btn pay__btn" type="button" data-pay-razorpay disabled>
                                    Pay {{ $payment->formatted() }} by card, UPI or netbanking
                                </button>
                                <p class="pay__hint">Visa, Mastercard, American Express, RuPay{{ $payment->currency === 'INR' ? ', UPI, netbanking and wallets' : '' }}. Processed by Razorpay.</p>
                            </div>
                        @endif
                        @if(count($methods) === 2)<p class="pay__or"><span>or</span></p>@endif
                        @if(in_array('paypal', $methods))
                            <div class="pay__option">
                                <div class="pay__paypal" data-pay-paypal aria-live="polite"><p class="pay__hint">Loading PayPal…</p></div>
                                <p class="pay__hint">Use your PayPal balance or pay by card through PayPal.</p>
                            </div>
                        @endif
                    </div>
                    <p class="form-msg is-error" data-pay-msg role="alert" hidden></p>
                @endif

                @if(setting('bank_details'))
                    <details class="pay__bank" @if(! $methods) open @endif>
                        <summary>Prefer a bank transfer?</summary>
                        <p style="white-space:pre-line">{{ setting('bank_details') }}</p>
                        <p class="muted">Please quote <strong>{{ $payment->reference }}</strong> as the payment reference and email us the transfer receipt. International transfer charges are paid by the sender.</p>
                    </details>
                @elseif(! $methods)
                    <p>Online payment for this link isn’t available yet. Please contact us and we’ll share bank transfer details.</p>
                @endif

                @if(setting('pay_note'))<p class="muted pay__note">{{ setting('pay_note') }}</p>@endif
            @endif

            <p class="pay__help">Questions about this payment? Email <a class="link" href="mailto:{{ setting('email', 'contact@indiachalk.com') }}?subject={{ rawurlencode('Payment '.$payment->reference) }}">{{ setting('email', 'contact@indiachalk.com') }}</a>@if($wa) or <a class="link" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hello, a question about payment '.$payment->reference) }}" target="_blank" rel="noopener">WhatsApp {{ setting('phone') }}</a>@endif.</p>
        </div>
    </div>
</section>
@endsection

@if(! $done && ! $clearing && $payment->isPayable() && $methods)
@push('scripts')
@php
    $payCfg = [
        'reference' => $payment->reference,
        'amount' => (float) $payment->amount,
        'currency' => $payment->currency,
        'razorpay' => in_array('razorpay', $methods) ? ['order' => route('pay.razorpay.order', $payment->token), 'verify' => route('pay.razorpay.verify', $payment->token)] : null,
        'paypal' => in_array('paypal', $methods) ? ['clientId' => config('payments.paypal.client_id'), 'order' => route('pay.paypal.order', $payment->token), 'capture' => route('pay.paypal.capture', $payment->token)] : null,
    ];
@endphp
<script>
    window.ICPay = {!! json_encode($payCfg, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};
</script>
<script src="{{ asset('assets/js/pay.js') }}?v=1.0" defer></script>
@endpush
@endif
