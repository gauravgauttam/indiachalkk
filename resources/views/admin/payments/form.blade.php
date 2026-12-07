@extends('admin.layout')
@section('title', 'New payment link')
@section('crumb')<a href="{{ route('admin.payments.index') }}">Payments</a> / New link @endsection

@section('content')
<h1>New payment link</h1>
<p style="color:var(--soft);margin-top:-6px">The guest gets a private page showing exactly this amount. They can pay by card, UPI or netbanking (Razorpay) or with PayPal. Never put net or supplier rates in the description.</p>

<form method="post" action="{{ route('admin.payments.store') }}" class="form-grid">
    @csrf
    <input type="hidden" name="lead_id" value="{{ old('lead_id', $payment->lead_id) }}">
    <div>
        <div class="panel">
            <h2>Who pays</h2>
            @if($lead)<p style="margin-top:-6px;color:var(--soft)">From lead <a href="{{ route('admin.leads.show', $lead) }}">{{ $lead->reference }}</a></p>@endif
            <div class="f"><label for="name">Guest name</label><input type="text" id="name" name="name" value="{{ old('name', $payment->name) }}" required></div>
            <div class="f"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $payment->email) }}" required><p class="help">The payment link and the receipt go here.</p></div>
            <div class="f"><label for="phone">Phone <span style="color:var(--soft);font-weight:400">(optional)</span></label><input type="text" id="phone" name="phone" value="{{ old('phone', $payment->phone) }}"><p class="help">Pre-fills Razorpay checkout so UPI and OTPs are quicker.</p></div>
        </div>
        <div class="panel">
            <h2>What it’s for</h2>
            <div class="f"><label for="description">Shown to the guest</label><input type="text" id="description" name="description" maxlength="200" value="{{ old('description', $payment->description) }}" required list="desc-ideas">
                <datalist id="desc-ideas">
                    <option value="30% deposit to confirm your India journey">
                    <option value="Balance for your India journey">
                    <option value="Add-on experiences for your India journey">
                </datalist>
                <p class="help">e.g. “30% deposit: The Royal Heart of India, 12–24 March 2027, 2 guests”.</p></div>
            <div class="f"><label for="details">More detail <span style="color:var(--soft);font-weight:400">(optional)</span></label><textarea id="details" name="details" rows="4" placeholder="One line per item, e.g.&#10;Total journey price: US$9,800 for 2 guests&#10;Deposit due now: 30%&#10;Balance due 45 days before arrival">{{ old('details', $payment->details) }}</textarea></div>
        </div>
    </div>

    <div class="form-side">
        <div class="panel">
            <div class="f"><label for="amount">Amount</label>
                <div class="prefix">
                    <select name="currency" aria-label="Currency" style="width:auto;border-right:0">@foreach(config('payments.currencies') as $c)<option value="{{ $c }}" @selected(old('currency', $payment->currency) === $c)>{{ $c }}</option>@endforeach</select>
                    <input type="number" id="amount" name="amount" step="0.01" min="1" value="{{ old('amount') }}" required>
                </div>
                <p class="help">Charge in the guest’s currency. Rupee (INR) links can only be paid through Razorpay.</p>
            </div>
            <div class="f"><span class="lbl">Ways to pay</span>
                @php $methods = old('methods', $payment->methods ?? []); @endphp
                <label class="toggle" style="font-weight:400"><input type="checkbox" name="methods[]" value="razorpay" @checked(in_array('razorpay', $methods))> Card, UPI, netbanking (Razorpay) @unless($ready['razorpay'])<span class="pill draft" style="margin-left:6px">not set up</span>@endunless</label>
                <label class="toggle" style="font-weight:400;margin-top:6px"><input type="checkbox" name="methods[]" value="paypal" @checked(in_array('paypal', $methods))> PayPal @unless($ready['paypal'])<span class="pill draft" style="margin-left:6px">not set up</span>@endunless</label>
            </div>
            <div class="f"><label for="link_days">Link stays open for</label>
                <select id="link_days" name="link_days">@foreach([3, 7, 14, 30, 60] as $d)<option value="{{ $d }}" @selected((int) old('link_days', config('payments.link_days')) === $d)>{{ $d }} days</option>@endforeach</select></div>
            <div class="f"><label for="notes">Internal note <span style="color:var(--soft);font-weight:400">(not shown to the guest)</span></label><textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea></div>
            <label class="toggle" style="margin-bottom:16px"><input type="checkbox" name="send" value="1" @checked(old('send', true))> Email the link to the guest now</label>
            <button class="btn" type="submit" style="width:100%;justify-content:center">Create payment link</button>
        </div>
    </div>
</form>
@endsection
