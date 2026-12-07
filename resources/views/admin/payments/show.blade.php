@extends('admin.layout')
@section('title', $payment->reference)
@section('crumb')<a href="{{ route('admin.payments.index') }}">Payments</a> / {{ $payment->reference }}@endsection

@section('content')
<h1>{{ $payment->formatted() }} <span style="font-size:18px;color:var(--soft)">{{ $payment->currency }}</span></h1>
<p style="color:var(--soft);margin-top:-6px">{{ $payment->description }} · <span class="pill {{ $payment->isExpired() ? 'expired' : $payment->status }}">{{ $payment->statusLabel() }}</span></p>

<div class="form-grid">
    <div>
        @if($payment->status === 'pending')
            <div class="panel">
                <h2>Payment link</h2>
                <div class="f" style="margin-bottom:10px"><div class="prefix"><input type="text" readonly value="{{ $payment->url() }}" id="pay-url" onclick="this.select()" aria-label="Payment link"><button class="btn ghost sm" type="button" onclick="navigator.clipboard.writeText(document.getElementById('pay-url').value).then(()=>this.textContent='Copied')">Copy</button></div></div>
                <p class="help" style="color:var(--soft);font-size:13px;margin:0">
                    @if($payment->emailed_at)Emailed {{ $payment->emailed_at->diffForHumans() }}.@else Not emailed yet.@endif
                    @if($payment->viewed_at) Guest opened it {{ $payment->viewed_at->diffForHumans() }}.@endif
                    @if($payment->expires_at) {{ $payment->isExpired() ? 'Expired' : 'Open until' }} {{ $payment->expires_at->format('j M Y') }}.@endif
                </p>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px">
                    @if($payment->isPayable())
                        <form method="post" action="{{ route('admin.payments.resend', $payment) }}">@csrf<button class="btn sm">{{ $payment->emailed_at ? 'Email again' : 'Email to guest' }}</button></form>
                        @if($payment->phone)<a class="btn ghost sm" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $payment->phone) }}?text={{ rawurlencode('Hello '.($payment->name ?: '').', here is the secure link to pay for your India Chalk journey ('.$payment->formatted().' '.$payment->currency.'): '.$payment->url()) }}">Send on WhatsApp</a>@endif
                    @else
                        <form method="post" action="{{ route('admin.payments.extend', $payment) }}">@csrf<button class="btn sm">Reopen for {{ config('payments.link_days') }} days</button></form>
                    @endif
                    <a class="btn ghost sm" href="{{ $payment->url() }}" target="_blank">Preview guest page</a>
                    <form method="post" action="{{ route('admin.payments.cancel', $payment) }}" onsubmit="return confirm('Cancel this payment link? The guest will no longer be able to pay with it.')">@csrf<button class="btn danger sm">Cancel link</button></form>
                </div>
            </div>
        @endif

        <div class="panel">
            <h2>Details</h2>
            <dl class="dl">
                <dt>Guest</dt><dd>{{ $payment->name }} · <a href="mailto:{{ $payment->email }}">{{ $payment->email }}</a>@if($payment->phone) · {{ $payment->phone }}@endif</dd>
                @if($payment->lead)<dt>Lead</dt><dd><a href="{{ route('admin.leads.show', $payment->lead) }}">{{ $payment->lead->reference }}</a> ({{ \App\Models\Lead::STATUSES[$payment->lead->status] ?? $payment->lead->status }})</dd>@endif
                @if($payment->details)<dt>Shown to guest</dt><dd style="white-space:pre-line">{{ $payment->details }}</dd>@endif
                <dt>Ways to pay</dt><dd>{{ collect($payment->methods)->map(fn ($m) => \App\Models\Payment::GATEWAYS[$m] ?? $m)->implode(', ') }}@if($payment->status === 'pending' && empty($payment->availableMethods())) <span class="pill draft">none is set up for {{ $payment->currency }}: guest sees bank details only</span>@endif</dd>
                @if($payment->status === 'paid' || $payment->status === 'refunded')
                    <dt>Paid</dt><dd>{{ $payment->formatted($payment->amount_paid ?? $payment->amount) }} {{ $payment->currency }} on {{ $payment->paid_at?->format('j M Y, H:i') }}</dd>
                    <dt>Through</dt><dd>{{ \App\Models\Payment::GATEWAYS[$payment->gateway] ?? $payment->gateway }}@if($payment->method_detail) ({{ $payment->method_detail }})@endif</dd>
                    @if($payment->gateway_payment_id)<dt>Transaction</dt><dd><code>{{ $payment->gateway_payment_id }}</code></dd>@endif
                    @if($payment->payer_email)<dt>Payer</dt><dd>{{ $payment->payer_email }}</dd>@endif
                @endif
                <dt>Created</dt><dd>{{ $payment->created_at->format('j M Y, H:i') }}@if($payment->creator) by {{ $payment->creator->name }}@endif</dd>
                @if($payment->notes)<dt>Internal note</dt><dd style="white-space:pre-line">{{ $payment->notes }}</dd>@endif
            </dl>
        </div>

        <div class="panel">
            <h2>History</h2>
            <table class="list" style="border:0">
                <tbody>
                @forelse($payment->events as $e)
                    <tr>
                        <td style="white-space:nowrap;color:var(--soft);font-size:13px">{{ $e->created_at->format('j M, H:i') }}</td>
                        <td>{{ ucfirst($e->gateway) }}: {{ str_replace(['.', '_'], ' ', $e->event) }}@unless($e->verified) <span class="pill draft">not verified</span>@endunless
                            @if(! empty($e->payload['error']))<br><span style="color:var(--red);font-size:13px">{{ $e->payload['error'] }}</span>@endif
                            @if(! empty($e->payload['by']))<br><span style="color:var(--soft);font-size:13px">{{ $e->payload['by'] }}</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td>No activity yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="form-side">
        @if($payment->status === 'pending' && auth()->user()->isAdmin())
            <form class="panel" method="post" action="{{ route('admin.payments.offline', $payment) }}">
                @csrf
                <h2>Paid another way?</h2>
                <p style="color:var(--soft);font-size:13px;margin-top:-6px">Record a bank transfer once it has reached the account. The guest gets a receipt.</p>
                <div class="f"><label for="offline_amount">Amount received ({{ $payment->currency }})</label><input type="number" step="0.01" id="offline_amount" name="offline_amount" value="{{ old('offline_amount', $payment->amount) }}" required></div>
                <div class="f"><label for="offline_reference">Bank reference or note</label><input type="text" id="offline_reference" name="offline_reference" value="{{ old('offline_reference') }}" required placeholder="e.g. SWIFT UTR 1234…"></div>
                <button class="btn ghost" type="submit" style="width:100%;justify-content:center">Record as paid</button>
            </form>
        @endif
        <div class="panel">
            <h2>Good to know</h2>
            <p style="font-size:13px;color:var(--soft);margin:0">A payment is marked paid only after Razorpay or PayPal confirms it, either on the guest’s screen or by webhook, so a closed browser tab doesn’t lose a payment. Refunds are made in the gateway dashboard; the webhook then marks the link refunded here.</p>
        </div>
    </div>
</div>
@endsection
