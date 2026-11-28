<?php

namespace Modules\Shop\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Shop\Mail\Concerns\MailLocale;
use Modules\Shop\Models\Order;

class OrderStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels, MailLocale;

    public function __construct(
        public readonly Order  $order,
        public readonly string $fromStatus,
        public readonly string $toStatus,
        public readonly string $comment = '',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('shop::mail.status.subject', [
            'number' => $this->order->order_number,
            'status' => $this->mailStatusLabel($this->toStatus),
        ]));
    }

    public function content(): Content
    {
        return new Content(view: 'shop::mail.order-status-changed', with: [
            'dir'         => $this->mailDir(),
            'statusLabel' => $this->mailStatusLabel($this->toStatus),
        ]);
    }
}
