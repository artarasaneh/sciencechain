<?php

namespace Modules\ShopAnalytics\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\ShopAnalytics\Models\AbandonedCart;

class AbandonedCartMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly AbandonedCart $cart) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'سبد خرید شما منتظر است!');
    }

    public function content(): Content
    {
        return new Content(view: 'shop-analytics::admin.mail.abandoned-cart');
    }
}
