<?php

namespace App\Mail;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Paid: '.$this->payment->formatted().' from '.($this->payment->name ?: $this->payment->email).' ['.$this->payment->reference.']',
            replyTo: [new Address($this->payment->email, (string) $this->payment->name)],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.payment-received');
    }
}
