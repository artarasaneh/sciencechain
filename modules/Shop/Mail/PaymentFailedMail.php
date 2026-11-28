<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Mail\Concerns\MailLocale;
use Modules\Shop\Models\Payment;

class PaymentFailedMail extends Mailable
{
    use Queueable, SerializesModels, MailLocale;

    public function __construct(
        public readonly Payment $payment,
        public readonly string  $reason = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('shop::mail.payment_failed.subject'));
    }

    public function content(): Content
    {
        return new Content(view: 'shop::mail.payment-failed', with: ['dir' => $this->mailDir()]);
    }
}
