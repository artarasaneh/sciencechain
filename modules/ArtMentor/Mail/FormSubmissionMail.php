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
    // ⚠️ 🐛 باگ واقعی و قدیمی (از قبل از این سشن) — پارامتر سازنده اینجا
    // قبلاً `public string $subject` بود، دقیقاً هم‌نام با پراپرتی
    // `$subject`ی خودِ `Illuminate\Mail\Mailable` (که بدون type اعلام
    // شده). PHP override کردن یک پراپرتی بدون-type با نسخه‌ی type‌دار رو
    // ممنوع می‌کنه — نتیجه: یک FatalError واقعی («Type of ...::$subject
    // must not be defined») روی *هر* ارسال واقعی این فرم، همیشه، بدون
    // استثنا. تغییر نام به mailSubject این تصادم رو کامل رفع می‌کنه.
    public function __construct(
        public string $mailSubject,
        public array  $fields,
    ) {}

    /**
     * Envelope ایمیل (موضوع)
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject,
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
