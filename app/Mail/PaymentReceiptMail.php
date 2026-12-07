<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Payment received, thank you ['.$this->payment->reference.']',
            replyTo: [new Address(setting('email', 'contact@indiachalk.com'), 'India Chalk')],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-receipt');
    }
}
