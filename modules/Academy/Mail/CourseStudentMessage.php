<?php

namespace Modules\Academy\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class CourseStudentMessage extends Mailable
{
    use Queueable;

    public function __construct(
        public readonly string $courseTitle,
        public readonly string $messageTitle,
        public readonly string $messageBody,
        public readonly ?string $courseUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->messageTitle);
    }

    public function content(): Content
    {
        return new Content(view: 'academy::mail.course-student-message', text: 'academy::mail.course-student-message-text');
    }
}
