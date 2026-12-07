<!doctype html>
<html><body style="margin:0;background:#EBE7D8;font-family:Arial,Helvetica,sans-serif;color:#1C1B17">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-top:4px solid #20593A">
    <tr><td style="padding:28px 32px 0"><img src="{{ asset('images/brand/logo-black.png') }}" alt="India Chalk" width="140" style="display:block"></td></tr>
    <tr><td style="padding:24px 32px 8px">
        <h1 style="margin:0 0 12px;font-size:24px">Payment received. Thank you.</h1>
        <p style="margin:0 0 20px;font-size:16px;line-height:1.6">Dear {{ $payment->name ?: 'traveller' }}, we have received your payment. Keep this email as your receipt.</p>
        <table width="100%" cellpadding="8" cellspacing="0" style="font-size:14px;border-top:1px solid #D9D5C7">
            <tr><td style="color:#5C5A52;width:150px;border-bottom:1px solid #D9D5C7">Amount</td><td style="border-bottom:1px solid #D9D5C7"><strong>{{ $payment->formatted($payment->amount_paid ?? $payment->amount) }} {{ $payment->currency }}</strong></td></tr>
            <tr><td style="color:#5C5A52;border-bottom:1px solid #D9D5C7">For</td><td style="border-bottom:1px solid #D9D5C7">{{ $payment->description }}</td></tr>
            <tr><td style="color:#5C5A52;border-bottom:1px solid #D9D5C7">Paid on</td><td style="border-bottom:1px solid #D9D5C7">{{ optional($payment->paid_at)->format('j F Y, H:i') }} IST</td></tr>
            <tr><td style="color:#5C5A52;border-bottom:1px solid #D9D5C7">Paid with</td><td style="border-bottom:1px solid #D9D5C7">{{ $payment->gateway === 'paypal' ? 'PayPal' : ($payment->gateway === 'razorpay' ? 'Razorpay'.($payment->method_detail ? ' ('.$payment->method_detail.')' : '') : 'Bank transfer') }}</td></tr>
            <tr><td style="color:#5C5A52;border-bottom:1px solid #D9D5C7">Our reference</td><td style="border-bottom:1px solid #D9D5C7">{{ $payment->reference }}</td></tr>
            @if($payment->gateway_payment_id)<tr><td style="color:#5C5A52;border-bottom:1px solid #D9D5C7">Transaction ID</td><td style="border-bottom:1px solid #D9D5C7">{{ $payment->gateway_payment_id }}</td></tr>@endif
        </table>
    </td></tr>
    <tr><td style="padding:16px 32px 32px;font-size:14px;line-height:1.6">
        <p style="margin:0">Your planner will be in touch with the next steps. Questions? Reply to this email or WhatsApp {{ setting('phone', '+91 98192 39871') }}.</p>
        <p style="margin:12px 0 0">Warm regards,<br>The India Chalk team</p>
    </td></tr>
</table>
<p style="font-size:11px;color:#5C5A52;margin:12px 0 0">{{ setting('legal_name', 'Kamaai India Chalk Pvt. Ltd.') }} · Mumbai and Jaipur, India</p>
</td></tr></table>
</body></html>
