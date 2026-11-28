<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Mail\Concerns\MailLocale;
use Modules\Shop\Models\Order;

class OrderPlacedMail extends Mailable
{
    use Queueable, SerializesModels, MailLocale;

    public function __construct(public readonly Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('shop::mail.placed.subject', ['number' => $this->order->order_number]));
    }

    public function content(): Content
    {
        return new Content(view: 'shop::mail.order-placed', with: ['dir' => $this->mailDir()]);
    }
}
