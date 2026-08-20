<?php

namespace Modules\ArtMentor\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable برای ارسال نتیجه فرم تماس builder
 */
class FormSubmissionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param string $subject  موضوع ایمیل
     * @param array  $fields   فیلدهای ارسال‌شده (label => value)
     */
    public function __construct(
        public string $subject,
        public array  $fields,
    ) {}

    /**
     * Envelope ایمیل (موضوع)
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * محتوای ایمیل از view
     */
    public function content(): Content
    {
        return new Content(
            view: 'artmentor::emails.form-submission',
        );
    }
}
