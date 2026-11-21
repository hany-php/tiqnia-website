<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TestNotificationMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $recipientEmail,
        public readonly string $subjectPrefix,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = trim($this->subjectPrefix) !== '' ? trim($this->subjectPrefix) : '[Tiqnia Lead]';

        return new Envelope(
            subject: $prefix.' Test Notification — SMTP & Inbox Check',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.test-notification',
            with: [
                'recipientEmail' => $this->recipientEmail,
                'sentAt' => now()->toDateTimeString(),
            ],
        );
    }
}
