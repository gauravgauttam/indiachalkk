<?php

namespace App\Services\Payments;

use App\Mail\PaymentReceiptMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The one place a payment becomes "paid". Called from the browser confirmation and
 * from webhooks, often both for the same payment, so it is idempotent: the first
 * call records and emails; later calls change nothing.
 */
class PaymentRecorder
{
    public function markPaid(Payment $payment, string $gateway, array $data): bool
    {
        $changed = DB::transaction(function () use ($payment, $gateway, $data) {
            $fresh = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if (! $fresh || $fresh->status === 'paid') {
                return false;
            }
            $fresh->fill([
                'status' => 'paid',
                'gateway' => $gateway,
                'gateway_order_id' => $data['order_id'] ?? $fresh->gateway_order_id,
                'gateway_payment_id' => $data['payment_id'] ?? null,
                'payer_email' => $data['payer_email'] ?? null,
                'method_detail' => $data['method'] ?? null,
                'amount_paid' => $data['amount'] ?? $fresh->amount,
                'paid_at' => now(),
            ])->save();

            // A paid link means the trip is booked.
            if ($fresh->lead && in_array($fresh->lead->status, ['new', 'contacted', 'proposal'], true)) {
                $fresh->lead->update(['status' => 'won']);
            }
            $payment->setRawAttributes($fresh->getAttributes(), true);

            return true;
        });

        if ($changed) {
            $this->notify($payment);
        }

        return $changed;
    }

    private function notify(Payment $payment): void
    {
        try {
            Mail::to($payment->email, $payment->name)->send(new PaymentReceiptMail($payment));
            Mail::to(config('payments.notify_email'))->send(new PaymentReceivedMail($payment));
        } catch (\Throwable $e) {
            // The money is recorded either way; a mail outage must not fail the payment.
            Log::error('Payment emails failed for '.$payment->reference.': '.$e->getMessage());
        }
    }
}
