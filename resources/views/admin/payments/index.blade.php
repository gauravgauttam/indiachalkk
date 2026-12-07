@extends('admin.layout')
@section('title', 'Payments')
@section('crumb', 'Payments')
@section('actions')<a class="btn sm" href="{{ route('admin.payments.create') }}">New payment link</a>@endsection

@section('content')
<h1>Payments</h1>

@unless($ready['razorpay'] || $ready['paypal'])
    <div class="flash error">Online payments are not switched on yet. Add your Razorpay and/or PayPal keys to the server’s <code>.env</code> file (see README → Payments). Until then, links show your bank details only.</div>
@endunless

<div class="kpis">
    <div class="kpi"><span>Links awaiting payment</span><b>{{ $awaiting }}</b></div>
    <div class="kpi"><span>Received this month</span><b style="font-size:24px">@forelse($paidThisMonth as $cur => $total){{ \App\Models\Payment::SYMBOLS[$cur] ?? $cur }}{{ number_format($total) }}@if(! $loop->last)<br>@endif @empty — @endforelse</b></div>
    <div class="kpi"><span>Gateways</span><b style="font-size:16px;font-family:inherit;line-height:1.5">Razorpay {{ $ready['razorpay'] ? 'on' : 'off' }}<br>PayPal {{ $ready['paypal'] ? 'on' : 'off' }}@if(\App\Models\Payment::testMode()) <span class="pill pending">test mode</span>@endif</b></div>
</div>

<div class="toolbar">
    <form method="get">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Name, email or reference" aria-label="Search payments">
        <select name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">Every status</option>
            @foreach(\App\Models\Payment::STATUSES + ['expired' => 'Link expired'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn ghost">Search</button>
    </form>
</div>

@if($payments->isEmpty())
    <div class="panel"><p style="margin:0">No payment links yet. Open a lead and choose <strong>Request a payment</strong>, or create one here. The guest gets an email with a secure link to pay by card, UPI, netbanking or PayPal.</p></div>
@else
<table class="list">
    <thead><tr><th>Reference</th><th>Guest</th><th>For</th><th>Amount</th><th>Status</th><th>Created</th></tr></thead>
    <tbody>
    @foreach($payments as $p)
        <tr>
            <td><a class="title" href="{{ route('admin.payments.show', $p) }}">{{ $p->reference }}</a>@if($p->lead)<br><span style="color:var(--soft);font-size:13px">{{ $p->lead->reference }}</span>@endif</td>
            <td>{{ $p->name }}<br><span style="color:var(--soft);font-size:13px">{{ $p->email }}</span></td>
            <td>{{ \Illuminate\Support\Str::limit($p->description, 60) }}</td>
            <td style="white-space:nowrap">{{ $p->formatted() }} <span style="color:var(--soft);font-size:12px">{{ $p->currency }}</span></td>
            <td><span class="pill {{ $p->isExpired() ? 'expired' : $p->status }}">{{ $p->statusLabel() }}</span>@if($p->status === 'paid')<br><span style="color:var(--soft);font-size:12px">{{ ucfirst($p->gateway) }}, {{ $p->paid_at?->format('j M') }}</span>@elseif($p->viewed_at)<br><span style="color:var(--soft);font-size:12px">opened {{ $p->viewed_at->diffForHumans() }}</span>@endif</td>
            <td title="{{ $p->created_at }}">{{ $p->created_at->diffForHumans() }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $payments->links('admin.partials.pager') }}
@endif
@endsection
