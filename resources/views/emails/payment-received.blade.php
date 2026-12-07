<!doctype html>
<html><body style="margin:0;background:#EBE7D8;font-family:Arial,Helvetica,sans-serif;color:#1C1B17">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-left:4px solid #20593A">
    <tr><td style="padding:28px 32px 8px">
        <p style="margin:0;font-size:13px;color:#5C5A52">Payment received · {{ $payment->reference }}</p>
        <h1 style="margin:6px 0 0;font-size:24px">{{ $payment->formatted($payment->amount_paid ?? $payment->amount) }} {{ $payment->currency }} from {{ $payment->name ?: $payment->email }}</h1>
    </td></tr>
    <tr><td style="padding:16px 32px">
        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px">
            @foreach(['For' => $payment->description, 'Gateway' => $payment->gateway, 'Method' => $payment->method_detail, 'Transaction ID' => $payment->gateway_payment_id, 'Payer email' => $payment->payer_email, 'Lead' => $payment->lead?->reference] as $label => $value)
                @if($value)<tr><td style="color:#5C5A52;width:130px">{{ $label }}</td><td>{{ $value }}</td></tr>@endif
            @endforeach
        </table>
    </td></tr>
    <tr><td style="padding:8px 32px 32px">
        <a href="{{ route('admin.payments.show', $payment) }}" style="display:inline-block;background:#1C1B17;color:#fff;text-decoration:none;padding:12px 20px;font-size:14px">Open in admin</a>
        <p style="font-size:12px;color:#5C5A52;margin:16px 0 0">Check the settlement in the {{ $payment->gateway === 'paypal' ? 'PayPal' : 'Razorpay' }} dashboard before paying suppliers.</p>
    </td></tr>
</table>
</td></tr></table>
</body></html>
