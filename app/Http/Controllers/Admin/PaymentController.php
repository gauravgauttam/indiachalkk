<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\PaymentRequestMail;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Services\Payments\PaymentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/** Payment links: create one from a lead (deposit, balance, add-on), send it, track it. */
class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $payments = Payment::with('lead')
            ->when($status === 'expired', fn ($q) => $q->where('status', 'pending')->where('expires_at', '<', now()))
            ->when($status && $status !== 'expired', fn ($q) => $q->where('status', $status))
            ->when($request->query('q'), fn ($q, $s) => $q->where(fn ($w) => $w->where('reference', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('name', 'like', "%$s%")))
            ->latest()->paginate(30)->withQueryString();

        $paidThisMonth = Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())
            ->selectRaw('currency, SUM(COALESCE(amount_paid, amount)) as total')->groupBy('currency')->pluck('total', 'currency');

        return view('admin.payments.index', [
            'payments' => $payments,
            'paidThisMonth' => $paidThisMonth,
            'awaiting' => Payment::where('status', 'pending')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))->count(),
            'ready' => ['razorpay' => Payment::gatewayReady('razorpay'), 'paypal' => Payment::gatewayReady('paypal')],
        ]);
    }

    public function create(Request $request)
    {
        $lead = $request->query('lead') ? Lead::find($request->query('lead')) : null;
        $payment = new Payment([
            'lead_id' => $lead?->id,
            'name' => $lead?->name,
            'email' => $lead?->email,
            'phone' => $lead?->phone,
            'currency' => config('payments.default_currency'),
            'description' => $lead ? 'Deposit for your India journey'.($lead->itinerary ? ': '.$lead->itinerary->title : '').($lead->travel_month ? ', '.$lead->travel_month : '') : '',
            'methods' => ['razorpay', 'paypal'],
        ]);

        return view('admin.payments.form', [
            'payment' => $payment,
            'lead' => $lead,
            'ready' => ['razorpay' => Payment::gatewayReady('razorpay'), 'paypal' => Payment::gatewayReady('paypal')],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lead_id' => ['nullable', 'exists:leads,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:200'],
            'details' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:1', 'max:5000000'],
            'currency' => ['required', Rule::in(config('payments.currencies'))],
            'methods' => ['required', 'array', 'min:1'],
            'methods.*' => [Rule::in(['razorpay', 'paypal'])],
            'link_days' => ['required', 'integer', 'min:1', 'max:90'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'send' => ['nullable', 'boolean'],
        ], [
            'methods.required' => 'Choose at least one way to pay.',
        ]);

        if ($data['currency'] === 'INR' && $data['methods'] === ['paypal']) {
            return back()->withInput()->withErrors(['methods' => 'PayPal cannot take payments in rupees from abroad. Add Razorpay, or charge in another currency.']);
        }

        $payment = Payment::create([
            'lead_id' => $data['lead_id'] ?? null,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'description' => $data['description'],
            'details' => $data['details'] ?? null,
            'amount' => $data['amount'],
            'currency' => $data['currency'],
            'methods' => $data['methods'],
            'expires_at' => now()->addDays((int) $data['link_days'])->endOfDay(),
            'notes' => $data['notes'] ?? null,
            'created_by' => $request->user()->id,
        ]);
        PaymentEvent::log($payment, 'admin', 'link.created', ['by' => $request->user()->email, 'amount' => $payment->amount, 'currency' => $payment->currency], true);

        if ($payment->lead && in_array($payment->lead->status, ['new', 'contacted'], true)) {
            $payment->lead->update(['status' => 'proposal']);
        }

        $msg = 'Payment link created.';
        if ($request->boolean('send')) {
            $msg = $this->send($payment, $request) ? 'Payment link created and emailed to '.$payment->email.'.' : 'Payment link created, but the email could not be sent. Copy the link below and send it yourself.';
        }

        return redirect()->route('admin.payments.show', $payment)->with('status', $msg);
    }

    public function show(Payment $payment)
    {
        return view('admin.payments.show', ['payment' => $payment->load('lead', 'creator', 'events')]);
    }

    public function resend(Request $request, Payment $payment)
    {
        abort_unless($payment->isPayable(), 422, 'Only open links can be sent.');

        return $this->send($payment, $request)
            ? back()->with('status', 'Payment link emailed to '.$payment->email.'.')
            : back()->with('error', 'The email could not be sent. Copy the link and send it by WhatsApp or your own email.');
    }

    public function extend(Request $request, Payment $payment)
    {
        abort_unless($payment->status === 'pending', 422);
        $payment->update(['expires_at' => now()->addDays(config('payments.link_days'))->endOfDay()]);
        PaymentEvent::log($payment, 'admin', 'link.extended', ['by' => $request->user()->email, 'until' => $payment->expires_at->toDateString()], true);

        return back()->with('status', 'Link reopened until '.$payment->expires_at->format('j M Y').'.');
    }

    public function cancel(Request $request, Payment $payment)
    {
        abort_unless($payment->status === 'pending', 422);
        $payment->update(['status' => 'cancelled']);
        PaymentEvent::log($payment, 'admin', 'link.cancelled', ['by' => $request->user()->email], true);

        return back()->with('status', 'Payment link cancelled. The guest will see that it is no longer open.');
    }

    /** Bank transfers and other offline payments: owners only, with a note for the audit trail. */
    public function recordOffline(Request $request, Payment $payment, PaymentRecorder $recorder)
    {
        abort_unless($request->user()->isAdmin(), 403);
        abort_unless($payment->status === 'pending', 422);
        $data = $request->validate([
            'offline_reference' => ['required', 'string', 'max:120'],
            'offline_amount' => ['required', 'numeric', 'min:1'],
        ], ['offline_reference.required' => 'Add the bank reference or a note so the payment can be traced.']);

        PaymentEvent::log($payment, 'admin', 'offline.recorded', ['by' => $request->user()->email] + $data, true);
        $recorder->markPaid($payment, 'offline', ['payment_id' => $data['offline_reference'], 'amount' => $data['offline_amount'], 'method' => 'Bank transfer']);

        return back()->with('status', 'Recorded as paid. A receipt has been emailed to the guest.');
    }

    private function send(Payment $payment, Request $request): bool
    {
        try {
            Mail::to($payment->email, $payment->name)->send(new PaymentRequestMail($payment));
            $payment->forceFill(['emailed_at' => now()])->save();
            PaymentEvent::log($payment, 'admin', 'link.emailed', ['by' => $request->user()->email, 'to' => $payment->email], true);

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
