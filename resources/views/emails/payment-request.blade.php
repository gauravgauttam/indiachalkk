<!doctype html>
<html><body style="margin:0;background:#EBE7D8;font-family:Arial,Helvetica,sans-serif;color:#1C1B17">
<table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-top:4px solid #1C1B17">
    <tr><td style="padding:28px 32px 0"><img src="{{ asset('images/brand/logo-black.png') }}" alt="India Chalk" width="140" style="display:block"></td></tr>
    <tr><td style="padding:24px 32px 8px">
        <p style="margin:0 0 12px;font-size:16px;line-height:1.6">Dear {{ $payment->name ?: 'traveller' }},</p>
        <p style="margin:0 0 20px;font-size:16px;line-height:1.6">Here is the secure link to pay for your journey with India Chalk.</p>
        <table width="100%" cellpadding="0" cellspacing="0" style="background:#EBE7D8;border:1px solid #D9D5C7">
            <tr><td style="padding:20px 22px">
                <p style="margin:0;font-size:13px;color:#5C5A52">{{ $payment->description }}</p>
                <p style="margin:6px 0 0;font-size:30px;font-weight:bold;letter-spacing:.01em">{{ $payment->formatted() }} <span style="font-size:14px;font-weight:normal;color:#5C5A52">{{ $payment->currency }}</span></p>
                <p style="margin:8px 0 0;font-size:13px;color:#5C5A52">Reference {{ $payment->reference }}@if($payment->expires_at) · link open until {{ $payment->expires_at->format('j F Y') }}@endif</p>
            </td></tr>
        </table>
    </td></tr>
    <tr><td style="padding:16px 32px 8px">
        <a href="{{ $payment->url() }}" style="display:inline-block;background:#1C1B17;color:#fff;text-decoration:none;padding:14px 26px;font-size:16px">Pay securely</a>
        <p style="font-size:13px;color:#5C5A52;line-height:1.6;margin:16px 0 0">Pay by card, UPI or netbanking through Razorpay, or with PayPal, whichever suits you. Your card details go straight to the payment provider; India Chalk never sees or stores them.</p>
    </td></tr>
    <tr><td style="padding:16px 32px 32px;font-size:14px;line-height:1.6">
        <p style="margin:0">Any questions, just reply to this email or WhatsApp us on {{ setting('phone', '+91 98192 39871') }}.</p>
        <p style="margin:12px 0 0">Warm regards,<br>The India Chalk team</p>
    </td></tr>
</table>
<p style="font-size:11px;color:#5C5A52;margin:12px 0 0">{{ setting('legal_name', 'Kamaai India Chalk Pvt. Ltd.') }} · Mumbai and Jaipur, India</p>
</td></tr></table>
</body></html>
