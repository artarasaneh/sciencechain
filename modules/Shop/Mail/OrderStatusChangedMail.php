<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Models\Order;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Order  $order,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly string $comment = '',
    ) {}

    public function envelope(): Envelope
    {
        $label = Order::statusLabel($this->toStatus);
        return new Envelope(subject: "وضعیت سفارش {$this->order->order_number}: {$label}");
    }

    public function content(): Content
    {
        return new Content(view: 'shop::mail.order-status-changed');
    }
}
