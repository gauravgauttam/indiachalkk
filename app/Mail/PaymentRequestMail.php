<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your India Chalk payment link: '.$this->payment->reference,
            replyTo: [new Address(setting('email', 'contact@indiachalk.com'), 'India Chalk')],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-request');
    }
}
