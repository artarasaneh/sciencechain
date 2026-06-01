<?php

namespace Modules\MultiVendor\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\MultiVendor\Models\Vendor;

class VendorApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Vendor $vendor) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'فروشگاه شما تایید شد!');
    }

    public function content(): Content
    {
        return new Content(view: 'multi-vendor::mail.vendor-approved');
    }
}
