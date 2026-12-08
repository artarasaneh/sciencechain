<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Mail\Concerns\MailLocale;
use Modules\Shop\Models\Order;

class OrderShippedMail extends Mailable
{
    use Queueable, SerializesModels, MailLocale;

    /**
     * @param  Order   $order
     * @param  string  $comment  یادداشت مدیر برای همین ارسال (۲۰۲۶-۱۲-۰۸)؛ ایمیل جدای «تغییر وضعیت» دیگر فرستاده نمی‌شود.
     */
    public function __construct(
        public readonly Order  $order,
        public readonly string $comment = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('shop::mail.shipped.subject', ['number' => $this->order->order_number]));
    }

    public function content(): Content
    {
        return new Content(view: 'shop::mail.order-shipped', with: ['dir' => $this->mailDir()]);
    }
}
