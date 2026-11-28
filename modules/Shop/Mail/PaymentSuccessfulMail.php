<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Mail\Concerns\MailLocale;
use Modules\Shop\Models\Payment;

class PaymentSuccessfulMail extends Mailable
{
    use Queueable, SerializesModels, MailLocale;

    public function __construct(public readonly Payment $payment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('shop::mail.payment_ok.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'shop::mail.payment-successful', with: ['dir' => $this->mailDir()]);
    }
}
