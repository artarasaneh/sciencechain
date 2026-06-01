<?php

namespace Modules\ShopAnalytics\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeeklyReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly array $data) {}

    public function envelope(): Envelope
    {
        $from = $this->data['from']->format('Y/m/d');
        $to   = $this->data['to']->format('Y/m/d');

        return new Envelope(subject: "گزارش هفتگی فروشگاه — {$from} تا {$to}");
    }

    public function content(): Content
    {
        return new Content(
            view: 'shop-analytics::admin.mail.weekly-report',
            with: $this->data
        );
    }
}
